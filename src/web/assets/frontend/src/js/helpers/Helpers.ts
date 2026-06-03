export function parseNumber(value: string|number): number
{
	if(typeof value === 'number') {
		return value;
	}

	const autoParseNumbers = window.FormieValidatorsSettings?.autoParseNumbers ?? true;
	if(!autoParseNumbers) {
		return parseFloat(value);
	}

	value = value.trim();

	const hasComma = value.includes(',');
	const hasDot   = value.includes('.');

	if (hasComma && hasDot) {
		const lastComma = value.lastIndexOf(',');
		const lastDot   = value.lastIndexOf('.');

		if (lastComma > lastDot) {
			value = value.replace(/\./g, '').replace(',', '.');
		} else {
			value = value.replace(/,/g, '');
		}
	} else if (hasComma) {
		const parts = value.split(',');
		const isThousands =
			parts.length > 2 && // Fall back to decimals if there is only one separator
			parts[0].length <= 3 &&
			parts.slice(1).every(p => p.length === 3);

		if (isThousands) {
			value = value.replace(/,/g, '');
		} else {
			value = value.replace(',', '.');
		}
	} else if (hasDot) {
		const parts = value.split('.');
		const isThousands =
			parts.length > 2 && // Fall back to decimals if there is only one separator
			parts[0].length <= 3 &&
			parts.slice(1).every(p => p.length === 3);

		if (isThousands) {
			value = value.replace(/\./g, '');
		}
	}

	return parseFloat(value);
}

export function countDecimals(value: number): number
{
	if (!isFinite(value)) return 0;
	let str = value.toString();

	// Handle scientific notation (e.g. 1e-7)
	if (str.includes('e-')) {
		const [, exp] = str.split('e-');
		return parseInt(exp, 10);
	}

	const parts = str.split('.');
	return parts[1] ? parts[1].length : 0;
}
