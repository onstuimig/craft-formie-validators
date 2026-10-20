<?php

namespace onstuimig\FormieValidators;

use Craft;
use craft\events\DefineBehaviorsEvent;
use craft\events\DefineValueEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\web\UrlManager;
use onstuimig\FormieValidators\behaviours\FieldSettings;
use onstuimig\FormieValidators\models\Settings;
use onstuimig\FormieValidators\services\Validators;
use verbb\formie\base\Field;
use verbb\formie\controllers\FormsController;
use verbb\formie\controllers\StencilsController;
use verbb\formie\elements\Submission;
use verbb\formie\events\ModifyBrowserJsTranslationsEvent;
use verbb\formie\events\SubmissionRulesEvent;
use verbb\formie\services\Rendering;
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
	public string $schemaVersion = '2.0.0';
	public bool $hasCpSettings = true;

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
			UrlManager::class,
			UrlManager::EVENT_REGISTER_SITE_URL_RULES,
			function(RegisterUrlRulesEvent $event) {
				$event->rules['_formie-validators/<formHandle:\w+>.js'] = 'formie-validators/frontend/script';
			}
		);
	
		Event::on(
			Field::class,
			Field::EVENT_DEFINE_BEHAVIORS,
			function(DefineBehaviorsEvent $event) {
				/** @var Field|null $field */
				$field = $event->sender;

				if (!in_array(get_class($field), $this->validators->getAllowedTypes())) {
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

				if (!in_array(get_class($field), $this->validators->getAllowedTypes())) {
					return;
				}

				$event->value = array_merge(
					$event->value,
					[
						'formieValidators',
						'formieValidatorSettings',
						'formieValidatorsErrorMessageOverride',
						'formieValidatorErrorMessages',
					]
				);
			}
		);

		Event::on(
			Submission::class,
			Submission::EVENT_DEFINE_RULES,
			function(SubmissionRulesEvent $event) {
				$rules = $event->rules ?? [];

				/** @var Field $field */
				foreach ($event->submission->getFields() as $field) {
					$this->validators->addFieldRules($field, $rules);
				}

				$event->rules = $rules;
			}
		);

		Event::on(
			Rendering::class,
			Rendering::EVENT_MODIFY_BROWSER_JS_TRANSLATIONS,
			function(ModifyBrowserJsTranslationsEvent $event) {
				if (!in_array('{attribute} is invalid.', $event->strings)) {
					$event->strings[] = '{attribute} is invalid.';
				}

				// Make sure we're only adding English messages
				$currentLanguage = Craft::$app->language;
				Craft::$app->language = 'en';

				$validators = $this->validators->getRegisterdValidators();
				foreach ($validators as $validator) {
					$message = $validator->getErrorMessage() ?? '';

					if (!empty($message)) {
						$event->strings[] = $message;
					}
				}

				Craft::$app->language = $currentLanguage;
			}
		);
		
		Event::on(
			Field::class,
			Field::EVENT_MODIFY_SLOT_TAG,
			[$this->validators, 'handleFieldModifySlotTag']
		);

		Event::on(
			Field::class,
			Field::EVENT_MODIFY_FIELD_SCHEMA,
			[$this->validators, 'handleFieldModifyFieldSchema']
		);

		/* Event::on(
			FormsController::class,
			FormsController::EVENT_AFTER_ACTION,
			[$this->validators, 'handleFormsAfterAction']
		);

		Event::on(
			StencilsController::class,
			StencilsController::EVENT_AFTER_ACTION,
			[$this->validators, 'handleFormsAfterAction']
		);
 */
	}

	protected function createSettingsModel(): Settings
	{
		return new Settings();
	}

	protected function settingsHtml(): ?string
	{
		// Get and pre-validate the settings
		/** @var Settings $settings */
		$settings = $this->getSettings();
		$settings->validate();

		// Get the settings that are being defined by the config file
		$overrides = \Craft::$app->getConfig()->getConfigFromFile(strtolower($this->handle));

		return Craft::$app->getView()->renderTemplate('formie-validators/settings', [
			'settings' => $settings,
			'overrides' => array_keys($overrides),
		]);
	}
}
