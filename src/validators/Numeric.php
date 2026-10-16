<?php

namespace onstuimig\FormieValidators\validators;

use Craft;
use onstuimig\FormieValidators\base\Validator;
use onstuimig\FormieValidators\helpers\ValidatorHelper;
use verbb\formie\helpers\SchemaHelper;

class Numeric extends Validator
{
	public static function getLabel(): string
	{
		return Craft::t('formie-validators', 'Numeric');
	}

	public function getRuleValueField(): array
	{
		return SchemaHelper::numberField([
			'label' => Craft::t('formie-validators', 'Max Decimals'),
			'instructions' => Craft::t('formie-validators', 'Maximum number of decimals allowed for this field.'),
			'required' => false,
			'step' => 1,
			'number' => 'integer',
		]);
	}

	public function validate(string $value, ?string $ruleValue): bool
	{
		$maxDecimals = null;
		if (!empty($ruleValue)) {
			$maxDecimals = intval($ruleValue);
			if (is_nan($maxDecimals)) {
				$maxDecimals = null;
			}
		}

		if (!preg_match('/^[0-9.,]+$/', $value)) {
			return false;
		}

		$numberValue = ValidatorHelper::parseNumber($value);

		if (is_nan($numberValue) || !is_finite($numberValue)) {
			return false;
		}

		if ($maxDecimals !== null) {
			$decimals = ValidatorHelper::countDecimals($numberValue);
			if ($decimals > $maxDecimals) {
				return false;
			}
		}

		return true;
	}

	public function validateJs(): string
	{
		return  <<<'JS'
			const {parseNumber, countDecimals} = window.FormieValidatorsJs['_helpers'];
			
			let maxDecimals = null;
			if(ruleValue) {
				maxDecimals = parseInt(ruleValue);
				if(isNaN(maxDecimals)) {
					maxDecimals = null;
				}
			}

			if(!/^[0-9.,]+$/.test(value)) {
				return false;
			}

			const numberValue = parseNumber(value);

			if(Number.isNaN(numberValue) || !Number.isFinite(numberValue)) {
				return false;
			}

			if(maxDecimals !== null) {
				const decimals = window.FormieValidatorsJs['_helpers'].countDecimals(numberValue);
				if(decimals > maxDecimals) {
					return false;
				}
			}

			return true;
		JS;
	}

	public function getErrorMessage(): string
	{
		return Craft::t('formie-validators', '{label} is not a valid number.');
	}
}
