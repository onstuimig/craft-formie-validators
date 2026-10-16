<?php

namespace onstuimig\FormieValidators\base;

use Craft;
use onstuimig\FormieValidators\Plugin;
use verbb\formie\base\Field;
use verbb\formie\elements\Submission;
use yii\validators\Validator;

class YiiValidator extends Validator
{
	/**
	 * @inheritdoc
	 */
	public function validateAttribute($model, $attribute)
	{
		/** @var Submission $submission */
		$submission = $model;
		$fieldKey = $attribute;
		if (str_starts_with($fieldKey, 'field:')) {
			$fieldKey = substr($fieldKey, 6);
		}

		$fieldParts = explode('.', $fieldKey);
		$field = $submission;
		foreach ($fieldParts as $part) {
			$field = $field->getFieldByHandle($part);
		}

		if (!$field || !($field instanceof Field) || !$field->formieValidators) {
			return;
		}

		$value = $submission->getFieldValue($fieldKey);

		$errorMessageOverride = $field->formieValidatorsErrorMessageOverride ?? '';

		$errors = [];
		foreach ($field->formieValidators as $validatorSelection) {
			$validatorHandle = $validatorSelection['value'];
			$validator = Plugin::getInstance()->validators->getValidatorByHandle($validatorHandle);
			if (!$validator) {
				continue;
			}

			// Allow overruling validator with custom rules
			if (!empty($validator->rules())) {
				continue;
			}

			$ruleValue = $field->formieValidatorSettings[$validatorHandle] ?? '';
			$customErrorMessage = $field->formieValidatorErrorMessages[$validatorHandle] ?? '';

			$valid = $validator->validate($value, $ruleValue);
			if ($valid) {
				continue;
			}

			$errorMessage = $validator->getErrorMessage();
			if (!empty($errorMessageOverride)) {
				$errorMessage = $errorMessageOverride;
			} elseif (!empty($customErrorMessage)) {
				$errorMessage = $customErrorMessage;
			}

			if (empty($errorMessage)) {
				$errorMessage = '{attribute} is invalid.';
			}

			$error = Craft::t('formie', $errorMessage, [
				'attribute' => $field->label,
				'label' => $field->label,
				'value' => $value,
				'ruleValue' => $ruleValue,
			]);

			if (!in_array($error, $errors)) {
				$errors[] = $error;
			}
		}

		foreach ($errors as $error) {
			$this->addError($model, $attribute, $error);
		}
	}
}
