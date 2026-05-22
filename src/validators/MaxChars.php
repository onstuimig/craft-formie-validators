<?php
namespace onstuimig\FormieValidators\validators;

use Craft;
use onstuimig\FormieValidators\base\Validator;
use verbb\formie\helpers\SchemaHelper;

class MaxChars extends Validator
{
	public static function getLabel(): string
	{
		return Craft::t('formie-validators', 'Max characters');
	}
	
	public function getDataField(): array
	{
		return SchemaHelper::numberField([
			'label' => Craft::t('formie-validators', 'Max characters'),
			'help' => Craft::t('formie-validators', 'Maximum number of characters allowed for this field.'),
			'required' => true,
			'step' => 1,
			'number' => 'integer'
		]);
	}

	public function defineRules(mixed $data = null): array {
		return ['string', 'max' => $data];
	}

}
