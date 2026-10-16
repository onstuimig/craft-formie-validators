<?php

namespace onstuimig\FormieValidators\migrations;

use craft\db\Migration;
use verbb\formie\records\FieldDefinitionRecord;

/**
 * m260605_142227_formie4 migration.
 */
class m260605_142227_formie4 extends Migration
{
	/**
	 * @inheritdoc
	 */
	public function safeUp(): bool
	{
		/** @var FieldDefinitionRecord[] */
		$fields = FieldDefinitionRecord::find()->all();

		foreach ($fields as $field) {
			$settings = json_decode($field->settings);

			if (!isset($settings->formieValidators) && !isset($settings->formieValidatorSettings) && !isset($settings->formieValidatorErrorMessages)) {
				continue;
			}

			$validators = $settings->formieValidators ?? [];
			if (!empty($validators) && isset($validators[0]->value)) {
				$validatorHandles = array_column($validators, 'value');

				$settings->formieValidators = $validatorHandles;
			}

			$validatorSettings = [];
			foreach ($settings->formieValidatorSettings ?? [] as $validatorHandle => $validatorSetting) {
				if ($validatorHandle === '_init') {
					continue;
				}
				$validatorSettings[$validatorHandle] = $validatorSetting;
			}
			if (empty($validatorSettings)) {
				$validatorSettings = null;
			}
			$settings->formieValidatorSettings = $validatorSettings;

			$validatorErrorMessages = [];
			foreach ($settings->formieValidatorErrorMessages ?? [] as $validatorHandle => $validatorErrorMessage) {
				if ($validatorHandle === '_init') {
					continue;
				}
				$validatorErrorMessages[$validatorHandle] = $validatorErrorMessage;
			}
			if (empty($validatorErrorMessages)) {
				$validatorErrorMessages = null;
			}
			$settings->formieValidatorErrorMessages = $validatorErrorMessages;

			$field->settings = json_encode($settings);
			$field->save();
		}

		return true;
	}

	/**
	 * @inheritdoc
	 */
	public function safeDown(): bool
	{
		echo "m260605_142227_formie4 cannot be reverted.\n";
		return false;
	}
}
