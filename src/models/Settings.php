<?php
namespace onstuimig\FormieValidators\models;

use craft\base\Model;

class Settings extends Model {

	/**
	 * @var bool Whether to parse number strings in the validators, interpreting the thousand and decimal separators.
	 */
	public $autoParseNumbers = true;

}
