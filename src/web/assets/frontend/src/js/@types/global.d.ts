import type { FormieValidator } from "../validators"

declare global {
	interface Window {
		FormieValidators: FormieValidator[]
	}
}

export {}
