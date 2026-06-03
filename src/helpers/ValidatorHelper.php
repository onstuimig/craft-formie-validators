<?php
namespace onstuimig\FormieValidators\helpers;

use onstuimig\FormieValidators\Plugin;

class ValidatorHelper
{

	/**
	 * Parse number string, interpeting the thousand and decimal separators
	 *
	 * @param string|integer|float $value
	 * @return float
	 */
	public static function parseNumber(string|int|float $value) {
		if (!is_string($value)) {
			return (float) $value;
		}

		$autoParseNumbers = Plugin::getInstance()->getSettings()->autoParseNumbers ?? true;
		if (!$autoParseNumbers) {
			return floatval($value);
		}

		$value = trim($value);

		$hasComma = str_contains($value, ',');
		$hasDot   = str_contains($value, '.');

		if ($hasComma && $hasDot) {
			$lastComma = strrpos($value, ',');
			$lastDot   = strrpos($value, '.');

			if ($lastComma > $lastDot) {
				// e.g. "1.751.250,25" — dot is thousands, comma is decimal
				$value = str_replace('.', '', $value);
				$value = str_replace(',', '.', $value);
			} else {
				// e.g. "1,751,250.25" — comma is thousands, dot is decimal
				$value = str_replace(',', '', $value);
			}

		} elseif ($hasComma) {
			$parts      = explode(',', $value);
			$isThousands = count($parts) > 2 // Fall back to decimals if there is only one separator
				&& strlen($parts[0]) <= 3
				&& count(array_filter(array_slice($parts, 1), fn($p) => strlen($p) === 3)) === count($parts) - 1;

			if ($isThousands) {
				$value = str_replace(',', '', $value);
			} else {
				$value = str_replace(',', '.', $value);
			}

		} elseif ($hasDot) {
			$parts       = explode('.', $value);
			$isThousands = count($parts) > 2 // Fall back to decimals if there is only one separator
				&& strlen($parts[0]) <= 3
				&& count(array_filter(array_slice($parts, 1), fn($p) => strlen($p) === 3)) === count($parts) - 1;

			if ($isThousands) {
				$value = str_replace('.', '', $value);
			}
			// Otherwise already a valid float string, leave as-is
		}

		return (float) $value;
	}

	/**
	 * Returns the number of decimal places in a float
	 * 
	 * @param float $value
	 * @return int
	 */
	public static function countDecimals(float $value): int {
		$str = (string) $value;

		// Handle scientific notation (e.g. "1.0E-7")
		if (str_contains($str, 'E-')) {
			[, $exp] = explode('E-', $str);
			return (int) $exp;
		}

		$parts = explode('.', $str);
		return isset($parts[1]) ? strlen($parts[1]) : 0;
	}

}
