<?php

namespace onstuimig\FormieValidators\validators;

use Craft;
use onstuimig\FormieValidators\base\Validator;
use verbb\formie\fields;
use verbb\formie\helpers\SchemaHelper;

class MinChars extends Validator
{
	public static function getLabel(): string
	{
		return Craft::t('formie-validators', 'Min characters');
	}

	public function getFieldTypes(): array
	{
		return array_merge(parent::getFieldTypes(), [
			fields\MultiLineText::class,
		]);
	}
	
	public function getRuleValueField(): array
	{
		return SchemaHelper::numberField([
			'label' => Craft::t('formie-validators', 'Min characters'),
			'instructions' => Craft::t('formie-validators', 'Minimum number of characters required for this field.'),
			'required' => true,
			'step' => 1,
			'number' => 'integer',
		]);
	}

	public function validate(string $value, ?string $ruleValue): bool
	{
		if (!isset($ruleValue) || !is_numeric($ruleValue)) {
			return true;
		}

		return strlen($value) >= intval($ruleValue);
	}

	public function validateJs(): string
	{
		return <<<'JS'
			if(!ruleValue || isNaN(ruleValue)) return true;
			return value.length >= parseFloat(ruleValue);
		JS;
	}

	public function getErrorMessage(): string
	{
		return Craft::t('formie-validators', '{label} must be at least {ruleValue} characters.');
	}
}
