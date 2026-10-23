import type { FormieValidator } from "../validators"

declare global {
	interface Window {
		Formie?: any;
		FormieValidators: FormieValidator[];
		FormieValidatorsInit: () => void;
		FormieValidatorsJs: { [key: string]: any };
		FormieValidatorsSettings: { [key: string]: any };
	}
}

export {}
