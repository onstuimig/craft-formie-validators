<?php

namespace onstuimig\FormieValidators\validators;

use Craft;
use onstuimig\FormieValidators\base\Validator;
use verbb\formie\fields;
use verbb\formie\helpers\SchemaHelper;

class Regex extends Validator
{
	public static function getLabel(): string
	{
		return Craft::t('formie-validators', 'Regex');
	}

	public function getFieldTypes(): array
	{
		return array_merge(parent::getFieldTypes(), [
			fields\MultiLineText::class,
		]);
	}

	public function getRuleValueField(): array
	{
		return SchemaHelper::textField([
			'label' => Craft::t('formie-validators', 'Regular expression'),
			'instructions' => Craft::t('formie-validators', 'The regular expression to validate against.'),
			'placeholder' => '/(.*)/',
			'required' => true,
		]);
	}

	public function validate(string $value, ?string $ruleValue): bool
	{
		return (bool) preg_match($ruleValue, $value);
	}

	public function validateJs(): string
	{
		return  <<<'JS'
			const lastSlash = ruleValue.lastIndexOf("/");
			const regexBody = ruleValue.slice(1, lastSlash);
			const regexFlags = ruleValue.slice(lastSlash + 1);

			return new RegExp(regexBody, regexFlags).test(value);
		JS;
	}

	public function getErrorMessage(): string
	{
		return Craft::t('formie-validators', '{label} is not valid.');
	}
}
