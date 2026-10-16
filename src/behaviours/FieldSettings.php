<?php

namespace onstuimig\FormieValidators\behaviours;

use verbb\formie\base\Field;
use yii\base\Behavior;

/**
 * @property Field $owner
 */
class FieldSettings extends Behavior
{
	public array $formieValidators = [];
	public ?array $formieValidatorSettings = null;
	public string $formieValidatorsErrorMessageOverride = '';
	public ?array $formieValidatorErrorMessages = null;
}
