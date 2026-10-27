import { countDecimals, parseNumber } from "./helpers/Helpers";

window.FormieValidatorsJs = window.FormieValidatorsJs || {};

window.FormieValidatorsJs['_helpers'] = {
	parseNumber,
	countDecimals
}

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
	let validators = window.FormieValidators ?? [];

	// Catch validators that are added after init
	window.FormieValidators = new Proxy(validators, {
		get: (target, property) => {
			const value = (target as any)[property];
			
			if(typeof value === 'function') {
				return function(...args: any[]) {
					const result = value.apply(target, args);
					if(property === 'push') {
						const validator = args[0] as FormieValidator;
						document.dispatchEvent(new CustomEvent('FormieValidatorsAddValidator', { detail: { validator: validator } }));
					}
					return result;
				}
			}

			return value;
		}
	});

	const formieForms: NodeListOf<HTMLFormElement> = document.querySelectorAll('form[data-formie]');
	for (const form of formieForms) {
		if(typeof form.formieValidation !== 'undefined') {
			setupValidator(form.formieValidation)
		}
	}
	
	document.addEventListener('formie:validator:ready', (e) => {
		const event = e as CustomEvent;
		const { validator } = event.detail;
		
		setupValidator(validator);			
	});

	function setupValidator(validator: any) {
		for (const formieValidator of window.FormieValidators) {
			initValidator(formieValidator, validator);
		}

		document.addEventListener('FormieValidatorsAddValidator', (e) => {
			const event = e as CustomEvent;

			const formieValidator: FormieValidator = event.detail.validator;
			initValidator(formieValidator, validator);
		});
	}

	function initValidator(formieValidator: FormieValidator, validator: any) {
		if(formieValidator.ruleString) {
			formieValidator.rule = new Function('{value, ruleValue, input, field}', formieValidator.ruleString) as (ruleData: RuleData) => boolean;
		}

		validator.addValidator('fv-'+formieValidator.handle, (validatorCallBackOptions: ValidatorCallbackOptions) => {
			return validatorRule(formieValidator, validatorCallBackOptions);
		}, (validatorCallBackOptions: ValidatorCallbackOptions) => {
			return validatorMessage(formieValidator, validatorCallBackOptions);
		});
	}

	function validatorRule(validator: FormieValidator, validatorCallBackOptions: ValidatorCallbackOptions): boolean {
		const { input, field, getRule } = validatorCallBackOptions;

		const rule = getRule('fv-'+validator.handle);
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

		const rule = getRule('fv-'+validator.handle);
		const ruleValue = rule ? (rule.value ?? true) : false;

		return t(errorMessage, {
			attribute: label,
			label,
			value: input.value?.trim(),
			ruleValue: typeof ruleValue === 'boolean' ? '' : ruleValue
		});
	}
})();
