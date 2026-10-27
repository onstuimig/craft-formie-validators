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
	getRule: (rule: string) => boolean|string;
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

	if(typeof window.Formie !== 'undefined' && typeof window.Formie.forms !== 'undefined') {
		for (const form of window.Formie.forms) {
			setupForm(form.$form);
		}
	}

	document.addEventListener('onFormieInit', (e) => {
		const event = e as CustomEvent;
		const $form: HTMLFormElement = event.detail.$form;

		setupForm($form);
	});

	function setupForm($form: HTMLFormElement) {
		for (const validator of window.FormieValidators) {
			initValidator(validator, $form);
		}

		document.addEventListener('FormieValidatorsAddValidator', (e) => {
			const event = e as CustomEvent;

			const validator: FormieValidator = event.detail.validator;
			initValidator(validator, $form);
		});
	}

	function initValidator(validator: FormieValidator, $form: HTMLFormElement) {
		if(validator.ruleString) {
			validator.rule = new Function('{value, ruleValue, input, field}', validator.ruleString) as (ruleData: RuleData) => boolean;
		}

		$form.formTheme.addValidator('fv-'+validator.handle, (validatorCallBackOptions: ValidatorCallbackOptions) => {
			return validatorRule(validator, validatorCallBackOptions);
		}, (validatorCallBackOptions: ValidatorCallbackOptions) => {
			return validatorMessage(validator, validatorCallBackOptions);
		});
	}

	function validatorRule(validator: FormieValidator, validatorCallBackOptions: ValidatorCallbackOptions): boolean {
		const { input, field, getRule } = validatorCallBackOptions;

		const ruleValue = getRule('fv-'+validator.handle);
		if(ruleValue === false) return true;

		if(!validator.rule) return true;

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

		const ruleValue = getRule('fv-'+validator.handle);

		return t(errorMessage, {
			attribute: label,
			label,
			value: input.value?.trim(),
			ruleValue: typeof ruleValue === 'string' ? ruleValue : ''
		});
	}
})();
