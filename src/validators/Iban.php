<?php
namespace onstuimig\FormieValidators\validators;

use Craft;
use onstuimig\FormieValidators\base\Validator;

class Iban extends Validator {
	public static function getLabel(): string
	{
		return Craft::t('formie-validators', 'IBAN');
	}

	public function validate(string $value, ?string $ruleValue): bool
	{

		return verify_iban($value);
	}

	public function validateJs(): string
	{
		return  <<<JS
			const {electronicFormatIBAN, isValidIBAN} = window.FormieValidatorsJs['iban'];
			const iban = electronicFormatIBAN(value);
			return isValidIBAN(iban);
		JS;
	}

	public function getErrorMessage(): string
	{
		return Craft::t('formie-validators', '{attribute} is not a valid IBAN.');
	}
}
