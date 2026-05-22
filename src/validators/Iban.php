<?php
namespace onstuimig\FormieValidators\validators;

use Craft;
use onstuimig\FormieValidators\base\Validator;
use Override;

class Iban extends Validator {
	public static function getLabel(): string {
		return Craft::t('formie-validators', 'IBAN');
	}
}
