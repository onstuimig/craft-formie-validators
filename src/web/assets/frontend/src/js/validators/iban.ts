import { electronicFormatIBAN, isValidIBAN } from "ibantools";

window.FormieValidatorsJs = window.FormieValidatorsJs || {};

window.FormieValidatorsJs['iban'] = {
	electronicFormatIBAN,
	isValidIBAN
};
