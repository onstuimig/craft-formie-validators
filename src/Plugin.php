<?php

namespace onstuimig\FormieValidators;

use Craft;
use craft\events\DefineBehaviorsEvent;
use craft\events\DefineValueEvent;
use onstuimig\FormieValidators\behaviours\FieldSettings;
use onstuimig\FormieValidators\services\Validators;
use verbb\formie\base\Field;
use verbb\formie\controllers\FormsController;
use verbb\formie\controllers\StencilsController;
use verbb\formie\elements\Submission;
use verbb\formie\events\SubmissionRulesEvent;
use yii\base\Event;

/**
 * Formie Validators plugin
 *
 * @method static Plugin getInstance()
 * @author Onstuimig
 * @copyright Onstuimig
 * @license https://craftcms.github.io/license/ Craft License
 * @property-read Validators $validators
 */
class Plugin extends \craft\base\Plugin
{
	public static function config(): array
	{
		return [
			'components' => ['validators' => Validators::class],
		];
	}

	public function init()
	{
		parent::init();
		
		$this->attachEventHandlers();

		// Any code that creates an element query or loads Twig should be deferred until
		// after Craft is fully initialized, to avoid conflicts with other plugins/modules
		Craft::$app->onInit(function() {

		});
	}

	private function attachEventHandlers(): void
	{
		Event::on(
			Field::class,
			Field::EVENT_DEFINE_BEHAVIORS,
			function(DefineBehaviorsEvent $event) {
				/** @var Field|null $field */
				$field = $event->sender;

				if(!in_array(get_class($field), $this->validators->getAllowedTypes())) {
					return;
				}

				$event->behaviors['validators-field-settings'] = FieldSettings::class;
			}
		);

		Event::on(
			Field::class,
			Field::EVENT_DEFINE_SETTINGS_ATTRIBUTES,
			function(DefineValueEvent $event) {
				/** @var Field|null $field */
				$field = $event->sender;

				if(!in_array(get_class($field), $this->validators->getAllowedTypes())) {
					return;
				}

				$event->value = array_merge(
					$event->value,
					[
						'formieValidators',
						'formieValidatorSettings'
					]
				);
			}
		);

		Event::on(
			Submission::class,
			Submission::EVENT_DEFINE_RULES,
			function(SubmissionRulesEvent $event) {
				/** @var Field $field */
				foreach ($event->submission->getFields() as $field) {
					if(!empty($field->formieValidators)) {
						foreach($field->formieValidators as $validatorSelection) {
							$validator = $this->validators->getValidatorByHandle($validatorSelection['value']);
							if(!$validator) continue;

							$validatorData = $field->formieValidatorSettings[$validator->getHandle()] ?? null;

							$rules = $validator->rules($validatorData);
							if(!empty($rules)) {
								$event->rules[] = array_merge([['field:'.$field->handle]], $rules);
							}
						}
					}
				}
			}
		);
		
		Event::on(
			Field::class,
			Field::EVENT_MODIFY_HTML_TAG,
			[$this->validators, 'handleFieldModifyHtmlTag']
		);

		Event::on(
			FormsController::class, 
			FormsController::EVENT_AFTER_ACTION, 
			[$this->validators, 'handleFormsAfterAction']
		);

		Event::on(
			StencilsController::class, 
			StencilsController::EVENT_AFTER_ACTION, 
			[$this->validators, 'handleFormsAfterAction']
		);

	}

}
