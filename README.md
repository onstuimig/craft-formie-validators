# Formie Validators

Easy to use field validators for Formie.

## Requirements

This plugin requires Craft CMS 5.0.0 or later, Formie 3.0.0 or later and PHP 8.2.0 or later.

## Installation

You can install this plugin from the Plugin Store or with Composer.

#### From the Plugin Store

Go to the Plugin Store in your project’s Control Panel and search for “Formie Validators”. Then press “Install”.

#### With Composer

Open your terminal and run the following commands:

```bash
# go to the project directory
cd /path/to/my-project.test

# tell Composer to load the plugin
composer require onstuimig/craft-formie-validators

# tell Craft to install the plugin
./craft plugin/install formie-validators
```

## Extending

You can add your own validators by creating a validator class and registering it in a plugin or module.
The validator class needs to extend `onstuimig\FormieValidators\base\Validator`

For example

```php
<?php
namespace modules\validators;

use onstuimig\FormieValidators\base\Validator;
use verbb\formie\helpers\SchemaHelper;

class ExampleValidator extends Validator {  

    public static function getLabel(): string
    {
        return 'Example';
    }
    
    /**
     * Optionally add a rule value field to the field settings, 
     * the value of which is passed to the validate mehtods
     */
    public function getRuleValueField(): array
    {
        return SchemaHelper::textField([
            'label' => 'Expected value',
            'help' => 'Minimum value allowed for this field.',
            'required' => true
        ]);
    }
  
    /**
     * Returns whether the value is valid when submitted to the backend
     */
    public function validate(string $value, ?string $ruleValue): bool
    {  
        if ($value != $ruleValue) {
            return true;
        } else {
            return false;
        }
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
     */
    public function validateJs(): string
    {
        return <<<'JS'
            if (value != ruleValue) {
                return false;
            } else {
                return true;
            }
        JS;
    }
    
    /**
     * Returns the error message for the validator
     * The message is run through `Craft::t()` with the `formie` category to allow overrides on the project level
     */
    public function getErrorMessage(): string
    {
        return '{label} should be {ruleValue}.';
    }
}
```

Then register the validator class like this

```php  
<?php  
namespace modules;  

use onstuimig\FormieValidators\events\RegisterValidatorsEvent;
use onstuimig\FormieValidators\services\Validators;
use yii\base\Event;  
  
use modules\validators\ExampleValidator

class Module extends \yii\base\Module
{
  
    public function init()
    {
        Event::on(
            Validators::class,
            Validators::EVENT_REGISTER_VALIDATORS,
            function (RegisterValidatorsEvent $event) {
                $event->validators[] = ExampleValidator::class;
            }
        );  
    }
}
```
