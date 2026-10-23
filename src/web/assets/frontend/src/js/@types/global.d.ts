import type { FormieValidator } from "../validators"

declare global {
	interface Window {
		Formie?: any;
		FormieValidators: FormieValidator[];
		FormieValidatorsJs: { [key: string]: any };
		FormieValidatorsSettings: { [key: string]: any };
	}
}

export {}
