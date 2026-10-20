<?php

namespace onstuimig\FormieValidators\base;

use verbb\formie\fields;

abstract class Validator implements \JsonSerializable
{
	abstract public static function getLabel(): string;

	public static function getHandle(): string
	{
		return lcfirst((new \ReflectionClass(static::class))->getShortName());
	}

	final public function rules(mixed $ruleValue = null): array
	{
		$rules = $this->defineRules($ruleValue) ?? [];

		return $rules;
	}

	/**
	 * Get Field Types
	 *
	 * @return array Formie field types
	 */
	public function getFieldTypes(): array
	{
		return [
			fields\SingleLineText::class,
		];
	}

	/**
	 * Get Data Field
	 *
	 * @return ?array FormKit field schema
	 */
	public function getRuleValueField(): ?array
	{
		return null;
	}

	/**
	 * Returns whether the value is valid when submitted to the backend
	 *
	 * @param string $value
	 * @param string|null $ruleValue
	 * @return boolean
	 */
	public function validate(string $value, ?string $ruleValue): bool
	{
		return true;
	}

	/**
	 * Returns the JS validation code for the validator
	 * The following variables are available:
	 * - `value`: The value of the field
	 * - `field`: The field element
	 * - `input`: The input element
	 * - `ruleValue`: The rule value if set
	 *
	 * The return value of the JS code should be a boolean
	 *
	 * @example
	 *
	 * ```php
	 * public function validateJs(): string
	 * {
	 * 	return <<<'JS'
	 * 		if (value != ruleValue) {
	 * 			return false;
	 * 		} else {
	 * 			return true;
	 * 		}
	 * 	JS;
	 * }
	 * ```
	 *
	 * @return string
	 */
	public function validateJs(): string
	{
		return '';
	}

	/**
	 * Returns an array of JS file paths to load to be used for the validateJs method
	 * The paths are run through `Craft::getAlias()`
	 * JS files are added to the end of the body section
	 *
	 * @return string[]
	 */
	public function getExtraJsFiles(): array
	{
		return [];
	}

	
	/**
	 * Returns the error message for the validator
	 * The message is run through `Craft::t()` with the `formie` category to allow overrides on the project level
	 *
	 * @return string
	 */
	public function getErrorMessage(): string
	{
		return  '';
	}


	/**
	 * Returns the submission validation rules for the validator.
	 * Following the [Yii validation rules](https://www.yiiframework.com/doc/guide/2.0/en/input-validation#declaring-rules).
	 *
	 */
	protected function defineRules(mixed $ruleValue = null): array
	{
		return [];
	}

	public function jsonSerialize(): mixed
	{
		$ruleString = $this->validateJs();
		$ruleString = trim($ruleString);

		// Condense multiple white spaces
		$ruleString = preg_replace(array("/\s+\n/", "/\n\s+/", "/ +/"), array("\n", "\n ", " "), $ruleString);

		return [
			'handle' => static::getHandle(),
			'label' => static::getLabel(),
			'ruleString' => $ruleString,
			'message' => $this->getErrorMessage(),
		];
	}
}
