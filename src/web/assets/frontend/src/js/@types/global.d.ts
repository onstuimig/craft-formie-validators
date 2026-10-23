import type { FormieValidator } from "../validators"

declare global {
	interface Window {
		FormieValidators: FormieValidator[];
		FormieValidatorsInit: () => void;
		FormieValidatorsJs: { [key: string]: any };
		FormieValidatorsSettings: { [key: string]: any };
	}
}

export {}
