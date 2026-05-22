<?php
namespace onstuimig\FormieValidators\base;

use verbb\formie\fields;

abstract class Validator
{
	abstract public static function getLabel(): string;

	public static function getHandle(): string
	{
		return lcfirst((new \ReflectionClass(static::class))->getShortName());
	}

	final public function rules(mixed $data = null): array
	{
		return $this->defineRules($data) ?? [];
	}

	/**
	 * Get Field Types
	 *
	 * @return array Formie field types
	 */
	public function getFieldTypes(): array
	{
		return [
			fields\SingleLineText::class
		];
	}

	/**
	 * Get Data Field
	 *
	 * @return ?array FormKit field schema
	 */
	public function getDataField(): ?array
	{
		return null;
	}

	/**
	 * Returns the submission validation rules for the validator.
	 * Following the [Yii validation rules](https://www.yiiframework.com/doc/guide/2.0/en/input-validation#declaring-rules).
	 * 
	 */
	protected function defineRules(mixed $data = null): array
	{
		return [];
	}
}
