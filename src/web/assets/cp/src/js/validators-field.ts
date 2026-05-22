import { ready } from "./Helpers";

type VueAppElement = Element & { __vue_app__?: any };

interface SelectedValidator {
	label: string;
	value: string;
}
type FormieValidatorsValue = SelectedValidator[];

ready(async () => {
	const formElement = document.querySelector('[ref="formElem"]');

	if(!formElement) return;

	function waitForVueApp(el: VueAppElement): Promise<any> {
		return new Promise(resolve => {
			const observer = new MutationObserver(() => {
				if (el.__vue_app__) {
					observer.disconnect();
					resolve(el.__vue_app__);
				}
			});

			observer.observe(el, { attributes: true, childList: false, subtree: false });

			// In case it was already there
			if (el.__vue_app__) {
				observer.disconnect();
				resolve(el.__vue_app__);
			}
		});
	}

	const vueApp = await waitForVueApp(formElement);

	const formKit = vueApp?.config.globalProperties.$formkit ?? null;
	
	if (!formKit) return;

	function updateValidators(payload: FormieValidatorsValue) {
		const hasValidator = formKit.get('hasValidator');
		if (hasValidator) {

			let hasValidatorValue: { [key: string]: boolean } = {};
			
			for (const selectedValidator of payload) {
				hasValidatorValue[selectedValidator.value] = true;
			}

			hasValidator.input(hasValidatorValue);
		}
	}

	const watchFormKitNode = (id: string, { onAdd, onRemove }: { onAdd?: (node: any) => void; onRemove?: () => void } = {}) => {
		let currentNode: any = null;

		const check = () => {
			const node = formKit.get(id);
			if (node && !currentNode) {
				// Node was added
				currentNode = node;
				onAdd?.(node);
			} else if (!node && currentNode) {
				// Node was removed
				currentNode = null;
				onRemove?.();
			}
		}

		// Check immediately in case it already exists
		check();

		const observer = new MutationObserver(check);
		observer.observe(document.body, { childList: true, subtree: true });

		// Return cleanup function
		return () => observer.disconnect();
	}

	watchFormKitNode('formieValidators', { 
		onAdd(formieValidators) {

			updateValidators(formieValidators.value);
			formieValidators.on('commit', ({ payload }: {payload: FormieValidatorsValue}) => {
				updateValidators(payload);
			});
		
		}
	});

});
