<?php

namespace onstuimig\FormieValidators\migrations;

use Craft;
use craft\db\Migration;
use verbb\formie\records\FieldDefinitionRecord;

/**
 * Install migration.
 */
class Install extends Migration
{
	public function safeDown(): bool
	{
		if (!Craft::$app->getPlugins()->isPluginInstalled('formie')) {
			return true;
		}

		/** @var FieldDefinitionRecord[] */
		$fields = FieldDefinitionRecord::find()->all();

		foreach ($fields as $field) {
			$settings = json_decode($field->settings);

			if (!isset($settings->formieValidators) && !isset($settings->formieValidatorSettings) && !isset($settings->formieValidatorErrorMessages) && !isset($settings->formieValidatorsErrorMessageOverride)) {
				continue;
			}

			unset($settings->formieValidators, $settings->formieValidatorSettings, $settings->formieValidatorErrorMessages, $settings->formieValidatorsErrorMessageOverride);

			$field->settings = json_encode($settings);
			$field->save();
		}

		return true;
	}
}
