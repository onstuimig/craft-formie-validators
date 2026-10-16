<?php

namespace onstuimig\FormieValidators\validators;

use Craft;
use onstuimig\FormieValidators\base\Validator;
use onstuimig\FormieValidators\helpers\ValidatorHelper;
use verbb\formie\helpers\SchemaHelper;

class MaxVal extends Validator
{
	public static function getLabel(): string
	{
		return Craft::t('formie-validators', 'Max value');
	}

	public function getRuleValueField(): array
	{
		return SchemaHelper::numberField([
			'label' => Craft::t('formie-validators', 'Max value'),
			'instructions' => Craft::t('formie-validators', 'Maximum value allowed for this field.'),
			'required' => true,
			'step' => 0.01,
			'number' => 'float',
		]);
	}

	public function validate(string $value, ?string $ruleValue): bool
	{
		if (empty($ruleValue)) {
			$ruleValue = 0;
		}
		$minVal = floatval($ruleValue);

		$numberValue = ValidatorHelper::parseNumber($value);

		if (is_nan($numberValue)) {
			return false;
		}

		return $numberValue >= $minVal;
	}

	public function validateJs(): string
	{
		return  <<<'JS'
			const {parseNumber} = window.FormieValidatorsJs['_helpers'];
			
			if(!ruleValue) ruleValue = 0;
			const minVal = parseFloat(ruleValue);

			const numberValue = parseNumber(value);

			if(Number.isNaN(numberValue)) {
				return false;
			}

			return numberValue >= minVal;
		JS;
	}

	public function getErrorMessage(): string
	{
		return Craft::t('formie-validators', 'The entered value is too high.');
	}
}
