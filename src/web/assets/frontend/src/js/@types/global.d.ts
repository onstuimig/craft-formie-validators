import type { FormieValidator } from "../validators"

declare global {
	interface Window {
		FormieValidators: FormieValidator[];
		FormieValidatorsJs: { [key: string]: any };
		FormieValidatorsSettings: { [key: string]: any };
	}
}

export {}
