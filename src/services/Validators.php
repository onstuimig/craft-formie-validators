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
use verbb\formie\base\Field;
use verbb\formie\base\NestedField;
use verbb\formie\events\ModifyFieldHtmlTagEvent;
use verbb\formie\helpers\Html;
use verbb\formie\helpers\SchemaHelper;
use yii\base\ActionEvent;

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
			$fieldHandle = implode('.', $field->getFullHandle());

			$addDefaultValidatorRule = false;
			foreach ($field->formieValidators as $validatorSelection) {
				$validator = Plugin::getInstance()->validators->getValidatorByHandle($validatorSelection['value']);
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

		if ($field instanceof NestedField) {
			foreach ($field->getFields() as $nestedField) {
				$this->addFieldRules($nestedField, $rules);
			}
		}
	}

	public function handleFieldModifyHtmlTag(ModifyFieldHtmlTagEvent $event)
	{
		/** @var Field */
		$field = $event->field;

		if (empty($field->formieValidators)) {
			return;
		}

		if (!in_array(get_class($field), $this->getAllowedTypes())) {
			return;
		}

		$renderOptions = [];
		if (method_exists($field, 'getRenderOptions')) {
			$renderOptions = $field->getRenderOptions();
		}
		$scriptAttributes = $renderOptions['scriptAttributes'] ?? [];

		Craft::$app->getView()->registerJsVar('FormieValidatorsSettings', Plugin::getInstance()->getSettings(), View::POS_BEGIN);

		Craft::$app->getView()->registerJs("window.FormieValidators = window.FormieValidators ?? [];", View::POS_BEGIN);
		
		$jsFileUrl = Craft::$app->getAssetManager()->getPublishedUrl('@onstuimig/FormieValidators/web/assets/frontend/dist/', true, 'validators.js');
		Craft::$app->getView()->registerJsFile($jsFileUrl, array_merge($scriptAttributes, ['position' => View::POS_END, 'async' => true]));

		if ($event->key === 'field') {
			if ($event->tag) {
				$errorMessageOverride = $field->formieValidatorsErrorMessageOverride ?? '';

				$existingValidationString = $event->tag->attributes['data-validation'] ?? $event->tag->attributes['data']['validation'] ?? null;
				$existingValidators = $existingValidationString ? explode('|', $existingValidationString) : [];
				$existingValidators = array_filter(array_map('trim', $existingValidators));

				$validators = [];
				foreach ($existingValidators as $validator) {
					$validatorDefinition = explode(':', $validator);
					$validators[trim($validatorDefinition[0])] = (!empty($validatorDefinition[1])) ? trim($validatorDefinition[1]) : true;
				}

				$customErrorMessages = [];
				foreach ($field->formieValidators as $validatorSelection) {
					$validatorHandle = $validatorSelection['value'];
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
				foreach ($validators as $validator => $value) {
					$validatorStrings[] = $validator . ($value === true ? '' : ':' . $value);
				}

				$fieldAttributes = [
					'data-validation' => implode('|', $validatorStrings),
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
	
	public function handleFormsAfterAction(ActionEvent $event)
	{
		if ($event->action->id !== 'edit') {
			return;
		}
		if (empty($event->result->variables['jsBuilderConfig']['fields'])) {
			return;
		}

		$jsFileUrl = Craft::$app->getAssetManager()->getPublishedUrl('@onstuimig/FormieValidators/web/assets/cp/dist/', true, 'validators-field.js');
		Craft::$app->getView()->registerJsFile($jsFileUrl);

		$variables = $event->result->variables;

		$variables['jsBuilderConfig']['fields'] = $this->modifyFormieFieldTypes($variables['jsBuilderConfig']['fields']);
		
		$event->result->variables = $variables;
	}


	private function modifyFormieFieldTypes(array $fieldsConfig): array
	{
		foreach ($fieldsConfig as &$fieldConfigGroup) {
			if (empty($fieldConfigGroup['fields'])) {
				continue;
			}
			
			foreach ($fieldConfigGroup['fields'] as &$fieldConfig) {
				if (empty($fieldConfig['type']) || empty($fieldConfig['schema']['fields'][0]['children'])) {
					continue;
				}

				$type = $fieldConfig['type'];

				if (!in_array($type, $this->getAllowedTypes())) {
					continue;
				}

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

				if (count($fieldConfig['schema']['tabs']) < $tabIndex) {
					$tabIndex = 1;
				}

				array_splice($fieldConfig['schema']['tabs'], $tabIndex, 0, [$tab]);
				array_splice($fieldConfig['schema']['fields'][0]['children'], $tabIndex, 0, [$fields]);
			}
		}
		
		return $fieldsConfig;
	}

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
				'if' => '$get(formieValidatorsErrorMessageOverride).value == "" && $get(hasValidator).value.' . $validatorHandle . ' == true',
				'placeholder' => $validator->getErrorMessage() ?? '',
			]);

			$validatorDataField = $validator->getRuleValueField();
			if (!empty($validatorDataField)) {
				$validatorDataField = array_merge(
					['label' => $validatorLabel],
					$validatorDataField,
					[
						'name' => $validatorHandle,
						'if' => '$get(hasValidator).value.' . $validatorHandle . ' == true',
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
			SchemaHelper::multiSelectField([
				'label' => Craft::t('formie-validators', 'Validators'),
				'help' => Craft::t('formie-validators', 'Add validators to the field.'),
				'name' => 'formieValidators',
				'options' => $formieValidatorsOptions,
			]),
			[
				'$formkit' => 'hidden',
				'value' => '',
				'id' => 'hasValidator',
				'ignore' => true,
			],
			[
				'$formkit' => 'group',
				'name' => 'formieValidatorSettings',
				'children' => $formieValidatorSettingsFields,
			],
			SchemaHelper::textField([
				'label' => Craft::t('formie-validators', 'Override Error message'),
				'help' => Craft::t('formie-validators', 'Custom error message to display when any of the validators fail.'),
				'name' => 'formieValidatorsErrorMessageOverride',
			]),
			[
				'$formkit' => 'group',
				'name' => 'formieValidatorErrorMessages',
				'children' => $formieValidatorErrorMessageFields,
			],
		];
	}
}
