//#region src/js/validators.ts
(() => {
	window.FormieValidators = [], document.addEventListener("onFormieInit", (n) => {
		let r = n.detail.$form;
		for (let n of window.FormieValidators) n.ruleString && (n.rule = Function("{value, ruleValue, input, field}", n.ruleString)), r.formTheme.addValidator(n.handle, (t) => e(n, t), (e) => t(n, e));
	});
	function e(e, t) {
		let { input: n, field: r, getRule: i } = t, a = i(e.handle);
		if (a === !1 || !e.rule || n.value === "") return !0;
		let o = {
			value: n.value,
			input: n,
			field: r
		};
		return a !== !0 && (o.ruleValue = a), e.rule(o);
	}
	function t(e, t) {
		let { label: n, input: r, t: i, getRule: a } = t;
		if (!e.message) return null;
		let o = a(e.handle);
		return i(e.message, {
			attribute: n,
			label: n,
			value: r.value?.trim(),
			ruleValue: typeof o == "string" ? o : ""
		});
	}
})();
//#endregion
