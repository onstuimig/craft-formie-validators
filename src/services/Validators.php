<?php

namespace onstuimig\FormieValidators\services;

use Craft;
use craft\base\Component;
use craft\web\View;
use onstuimig\FormieValidators\base\Validator;
use onstuimig\FormieValidators\base\YiiValidator;
use onstuimig\FormieValidators\events\RegisterValidatorsEvent;
use onstuimig\FormieValidators\Plugin;
use onstuimig\FormieValidators\validators as builtIn;
use verbb\formie\base\ContainerParentField;
use verbb\formie\base\Field;
use verbb\formie\events\ModifyFieldSchemaEvent;
use verbb\formie\events\ModifyFieldSlotTagEvent;
use verbb\formie\Formie as FormiePlugin;
use verbb\formie\helpers\Html;
use verbb\formie\helpers\SchemaHelper;

class Validators extends Component
{
	public const EVENT_REGISTER_VALIDATORS = 'registerValidators';

	/** @var array<string, Validator> */
	private array $_registeredValidators = [];

	/**
	 * Get registered validators
	 *
	 * @return array<string, Validator>
	 */
	public function getRegisterdValidators(): array
	{
		if (count($this->_registeredValidators)) {
			return $this->_registeredValidators;
		}

		$builtInValidators = [
			builtIn\Iban::class,
			builtIn\MinChars::class,
			builtIn\MaxChars::class,
			builtIn\MinVal::class,
			builtIn\MaxVal::class,
			builtIn\Numeric::class,
			builtIn\Regex::class,
		];

		$event = new RegisterValidatorsEvent([
			'validators' => $builtInValidators,
		]);

		$this->trigger(self::EVENT_REGISTER_VALIDATORS, $event);

		foreach ($event->validators as $validatorClass) {
			$this->_registeredValidators[$validatorClass] = new $validatorClass();
		}

		return $this->_registeredValidators;
	}

	public function getAllowedTypes(): array
	{
		$validators = $this->getRegisterdValidators();

		$allowedTypes = [];

		foreach ($validators as $validator) {
			$allowedTypes = array_merge($allowedTypes, $validator->getFieldTypes());
		}

		return array_unique($allowedTypes);
	}

	public function getValidatorByHandle(string $handle): ?Validator
	{
		return array_find(
			$this->getRegisterdValidators(),
			fn(Validator $validator) => $validator->getHandle() === $handle
		);
	}

	public function addFieldRules(Field $field, array &$rules)
	{
		if (!empty($field->formieValidators)) {
			$fieldHandle = implode('.', $field->handlePath());

			$addDefaultValidatorRule = false;
			foreach ($field->formieValidators as $validatorHandle) {
				$validator = Plugin::getInstance()->validators->getValidatorByHandle($validatorHandle);
				if (!$validator) {
					continue;
				}

				$validatorData = $field->formieValidatorSettings[$validator->getHandle()] ?? null;

				$validatorRules = $validator->rules($validatorData);
				if (!empty($validatorRules)) {
					$rules[] = array_merge([['field:' . $fieldHandle]], $validatorRules);
				} else {
					$addDefaultValidatorRule = true;
				}
			}

			if ($addDefaultValidatorRule) {
				$rules[] = array_merge([['field:' . $fieldHandle]], [YiiValidator::class]);
			}
		}

		if ($field instanceof ContainerParentField) {
			foreach ($field->getFields() as $nestedField) {
				$this->addFieldRules($nestedField, $rules);
			}
		}
	}

	public function handleFieldModifySlotTag(ModifyFieldSlotTagEvent $event)
	{
		/** @var Field */
		$field = $event->field;

		if (empty($field->formieValidators)) {
			return;
		}

		if (!in_array(get_class($field), $this->getAllowedTypes())) {
			return;
		}

		$renderOptions = FormiePlugin::$plugin->getRendering()->getActiveRenderFrame()?->getRenderOptions() ?? [];
		$scriptAttributes = $renderOptions['scriptAttributes'] ?? [];

		Craft::$app->getView()->registerJsVar('FormieValidatorsSettings', Plugin::getInstance()->getSettings(), View::POS_BEGIN);

		Craft::$app->getView()->registerJs("window.FormieValidators = window.FormieValidators ?? [];", View::POS_BEGIN);
		
		$jsFileUrl = Craft::$app->getAssetManager()->getPublishedUrl('@onstuimig/FormieValidators/web/assets/frontend/dist/', true, 'validators.js');
		Craft::$app->getView()->registerJsFile($jsFileUrl, array_merge($scriptAttributes, ['position' => View::POS_END, 'async' => true]));

		if ($event->key === 'field') {
			if ($event->tag) {
				$errorMessageOverride = $field->formieValidatorsErrorMessageOverride ?? '';

				$existingValidationString = $event->tag->attributes['data-formie-validation'] ?? $event->tag->attributes['data']['validation'] ?? null;
				$existingValidators = $existingValidationString ? json_decode($existingValidationString) : [];
				$existingValidators = array_filter(array_map('trim', $existingValidators));

				$validators = [];
				foreach ($existingValidators as $validator) {
					$validatorDefinition = explode(':', $validator);
					$validators[trim($validatorDefinition[0])] = (!empty($validatorDefinition[1])) ? trim($validatorDefinition[1]) : true;
				}

				$customErrorMessages = [];
				foreach ($field->formieValidators as $validatorHandle) {
					$validators['fv-' . $validatorHandle] = $field->formieValidatorSettings[$validatorHandle] ?? true;

					$validator = $this->getValidatorByHandle($validatorHandle);

					if (!$validator) {
						continue;
					}

					// Register Separate validator JS files if specified
					$extraJsFiles = $validator->getExtraJsFiles();
					if (!empty($extraJsFiles)) {
						foreach ($extraJsFiles as $extraJsFile) {
							$extraJsPath = pathinfo($extraJsFile);
							if ($extraJsPath && !empty($extraJsPath['dirname']) && !empty($extraJsPath['basename'])) {
								$jsFileUrl = Craft::$app->getAssetManager()->getPublishedUrl($extraJsPath['dirname'], true, $extraJsPath['basename']);
								Craft::$app->getView()->registerJsFile($jsFileUrl, array_merge($scriptAttributes, ['position' => View::POS_END, 'async' => true]));
							}
						}
					}

					$validatorJson = json_encode($validator);
					Craft::$app->getView()->registerJs("window.FormieValidators.push({$validatorJson});", View::POS_END, 'formie-validators-validator-' . $validator->getHandle());

					$customErrorMessages[$validatorHandle] = $field->formieValidatorErrorMessages[$validatorHandle] ?? '';
				}

				$validatorStrings = [];
				$validatorObjects = [];
				foreach ($validators as $validator => $value) {
					$validatorStrings[] = $validator . ($value === true ? '' : ':' . $value);
					$validatorObjects[] = [
						'type' => $validator,
						'value' => $value ?? null,
					];
				}

				$fieldAttributes = [
					// 'data-formie-validation' => implode('|', $validatorStrings),
					'data-formie-validation' => json_encode($validatorObjects),
				];

				if ($errorMessageOverride) {
					$fieldAttributes['data-validators-error-message-override'] = $errorMessageOverride;
				} else {
					foreach ($customErrorMessages as $validatorHandle => $errorMessage) {
						if (empty($errorMessage)) {
							continue;
						}
						
						$fieldAttributes['data-validators-custom-error-message-' . $validatorHandle] = $errorMessage;
					}
				}

				$event->tag->attributes = Html::mergeAttributes($event->tag->attributes, $fieldAttributes);
			}
		}
	}
	
	/* public function handleFormsAfterAction(ActionEvent $event)
	{
		if($event->action->id !== 'edit') {
			return;
		}
		if(empty($event->result->variables['jsBuilderConfig']['fields'])) {
			return;
		}

		$jsFileUrl = Craft::$app->getAssetManager()->getPublishedUrl('@onstuimig/FormieValidators/web/assets/cp/dist/', true, 'validators-field.js');
		Craft::$app->getView()->registerJsFile($jsFileUrl);

		$variables = $event->result->variables;

		$variables['jsBuilderConfig']['fields'] = $this->modifyFormieFieldTypes($variables['jsBuilderConfig']['fields']);

		$event->result->variables = $variables;
	} */

	public function handleFieldModifyFieldSchema(ModifyFieldSchemaEvent $event)
	{
		/** @var Field $field */
		$field = $event->sender;

		$tabs = $event->tabs;

		$type = $field->getType();

		if (!in_array($type, $this->getAllowedTypes())) {
			return;
		}

		$fieldSchema = $this->defineValidatorsSchema($type);
		$tabLabel = Craft::t('formie-validators', 'Validators');

		$tab = [
			'handle' => 'formieValidators',
			'label' => $tabLabel,
			'content' => SchemaHelper::normalizeSchema($fieldSchema),
		];

		$tabIndex = 3;

		if (count($tabs) < $tabIndex) {
			$tabIndex = count($tabs);
		}

		array_splice($tabs, $tabIndex, 0, [$tab]);

		$event->tabs = $tabs;
	}


	/* private function modifyFormieFieldTypes(array $fieldsConfig): array
	{
		foreach($fieldsConfig as &$fieldConfigGroup) {
			if(empty($fieldConfigGroup['fields'])) continue;

			foreach($fieldConfigGroup['fields'] as &$fieldConfig) {
				if(empty($fieldConfig['type']) || empty($fieldConfig['schema']['fields'][0]['children'])) continue;

				$type = $fieldConfig['type'];

				if(!in_array($type, $this->getAllowedTypes())) continue;

				$fieldSchema = $this->defineValidatorsSchema($type);
				$tabLabel = Craft::t('formie-validators', 'Validators');

				// Add `name` and `id` attributes automatically for every FormKit input
				SchemaHelper::setFieldAttributes($fieldSchema);

				$fields = [
					'$cmp' => 'TabPanel',
					'attrs' => [
						'data-tab-panel' => $tabLabel,
					],
					'children' => $fieldSchema,
				];

				$tab = [
					'label' => $tabLabel,
					'fields' => SchemaHelper::extractFieldsFromSchema($fieldSchema),
				];

				$tabIndex = 2;

				if(count($fieldConfig['schema']['tabs']) < $tabIndex) {
					$tabIndex = 1;
				}

				array_splice($fieldConfig['schema']['tabs'], $tabIndex, 0, [$tab]);
				array_splice($fieldConfig['schema']['fields'][0]['children'], $tabIndex, 0, [$fields]);
			}
		}

		return $fieldsConfig;
	} */

	private function defineValidatorsSchema(string $type): array
	{
		$formieValidatorsOptions = [];
		$formieValidatorSettingsFields = [];
		$formieValidatorErrorMessageFields = [];

		$registeredValidators = $this->getRegisterdValidators();

		// Sort validators by label
		usort($registeredValidators, fn($a, $b) => strcmp($a->getLabel(), $b->getLabel()));

		foreach ($registeredValidators as $validator) {
			if (!in_array($type, $validator->getFieldTypes())) {
				continue;
			}

			$validatorHandle = $validator->getHandle();
			$validatorLabel = $validator->getLabel();

			$formieValidatorsOptions[] = [
				'label' => $validatorLabel,
				'value' => $validatorHandle,
			];

			$formieValidatorErrorMessageFields[] = SchemaHelper::textField([
				'label' => Craft::t('formie-validators', '{validator}: Error message', ['validator' => $validatorLabel]),
				'name' => $validatorHandle,
				'if' => 'formieValidatorsErrorMessageOverride == "" && "' . $validatorHandle . '"in formieValidators',
				'placeholder' => $validator->getErrorMessage() ?? '',
			]);

			$validatorDataField = $validator->getRuleValueField();
			if (!empty($validatorDataField)) {
				$validatorDataField = array_merge(
					['label' => $validatorLabel],
					$validatorDataField,
					[
						'name' => $validatorHandle,
						'if' => '"' . $validatorHandle . '" in formieValidators',
					]
				);

				if ($validatorDataField['required']) {
					$validation = $validatorDataField['validation'] ?? [];
					if (!is_array($validation)) {
						$validation = explode('|', $validation);
					}
					if (!in_array('required', $validation)) {
						$validation[] = 'required';
					}
					$validatorDataField['validation'] = implode('|', $validation);
				}

				$formieValidatorSettingsFields[] = $validatorDataField;
			}
		}

		return [
			SchemaHelper::comboboxField([
				'label' => Craft::t('formie-validators', 'Validators'),
				'instructions' => Craft::t('formie-validators', 'Add validators to the field.'),
				'name' => 'formieValidators',
				'options' => $formieValidatorsOptions,
				'multiple' => true,
				'width' => 'full',
			]),
			// [
			// 	'$field' => 'hidden',
			// 	'value'    => '',
			// 	'id'       => 'hasValidator',
			// 	'ignore'   => true,
			// ],
			SchemaHelper::groupField([
				'name' => 'formieValidatorSettings',
				'children' => $formieValidatorSettingsFields,
			]),
			SchemaHelper::textField([
				'label' => Craft::t('formie-validators', 'Override Error message'),
				'instructions' => Craft::t('formie-validators', 'Custom error message to display when any of the validators fail.'),
				'name' => 'formieValidatorsErrorMessageOverride',
			]),
			SchemaHelper::groupField([
				'name' => 'formieValidatorErrorMessages',
				'children' => $formieValidatorErrorMessageFields,
			]),
		];
	}
}
