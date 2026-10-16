<?php

namespace onstuimig\FormieValidators\events;

use yii\base\Event;

class RegisterValidatorsEvent extends Event
{
	public array $validators = [];
}
