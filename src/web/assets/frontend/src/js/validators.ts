import { electronicFormatIBAN, isValidIBAN } from "ibantools";
import { countDecimals, parseNumber } from "./helpers/Helpers";

window.FormieValidatorsJs = [];

window.FormieValidatorsJs['_helpers'] = {
	parseNumber,
	countDecimals
}

window.FormieValidatorsJs['iban'] = {
	electronicFormatIBAN,
	isValidIBAN
};

export interface FormieValidator {
	handle: string;
	label: string;
	ruleString?: string;
	rule?: (ruleData: RuleData) => boolean;
	message?: string;
}

interface RuleData {
	value: string;
	ruleValue?: string;
	input: HTMLInputElement;
	field: HTMLElement;
}

interface ValidationRule {
	type: string;
	value?: string|true;
}

interface ValidatorCallbackOptions {
	/** The `<input>` HTML element. */
	input: HTMLInputElement;
	/** The label text for the field, useful for error messages. */
	label: string;
	/** The outermost wrapper for the field, as a HTML element. */
	field: HTMLElement;
	/** The config for the validator class. */
	config: any;
	/** A shortcut to the translation function for the `formie` category. */
	t: (message: string, params?: { [key: string]: string }) => string;
	/** Check if a rule is applied and with what value */
	getRule: (rule: string) => false|ValidationRule;
}

(()=> {
	window.FormieValidators = [];

	document.addEventListener('formie:validator:ready', (e) => {
		const event = e as CustomEvent;
		const { validator } = event.detail;

		for (const formieValidator of window.FormieValidators) {
			if(formieValidator.ruleString) {
				formieValidator.rule = new Function('{value, ruleValue, input, field}', formieValidator.ruleString) as (ruleData: RuleData) => boolean;
			}

			validator.addValidator(formieValidator.handle, (validatorCallBackOptions: ValidatorCallbackOptions) => {
				return validatorRule(formieValidator, validatorCallBackOptions);
			}, (validatorCallBackOptions: ValidatorCallbackOptions) => {
				return validatorMessage(formieValidator, validatorCallBackOptions);
			});
		}
	});

	function validatorRule(validator: FormieValidator, validatorCallBackOptions: ValidatorCallbackOptions): boolean {
		const { input, field, getRule } = validatorCallBackOptions;

		const rule = getRule(validator.handle);
		if(rule === false) return true;
		
		if(!validator.rule) return true;

		const ruleValue = rule.value ?? true;

		// Don't validate empty fields
		if(input.value === '') return true;

		let ruleData: RuleData = {
			value: input.value,
			input,
			field
		};

		if(ruleValue !== true) {
			ruleData.ruleValue = ruleValue;
		}

		return validator.rule(ruleData);
	}

	function validatorMessage(validator: FormieValidator, validatorCallBackOptions: ValidatorCallbackOptions): string|null {
		const { label, field, input, t, getRule } = validatorCallBackOptions;

		const errorMessageOverride = field.dataset['validatorsErrorMessageOverride'] ?? '';

		let errorMessage = validator.message ?? '';
		if(errorMessageOverride) {
			errorMessage = errorMessageOverride;
		} else {
			const customErrorMessage = field.getAttribute('data-validators-custom-error-message-' + validator.handle) ?? '';
			if(customErrorMessage) {
				errorMessage = customErrorMessage;
			}
		}
		
		if(!errorMessage) {
			return null;
		}

		const rule = getRule(validator.handle);
		const ruleValue = rule ? (rule.value ?? true) : false;

		return t(errorMessage, {
			attribute: label,
			label,
			value: input.value?.trim(),
			ruleValue: typeof ruleValue === 'boolean' ? '' : ruleValue
		});
	}
})();
