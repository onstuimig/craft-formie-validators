//#region src/js/Helpers.ts
function e(e) {
	if (document.readyState !== "loading") {
		e();
		return;
	}
	document.addEventListener("DOMContentLoaded", e);
}
//#endregion
//#region src/js/validators-field.ts
e(async () => {
	let e = document.querySelector("[ref=\"formElem\"]");
	if (!e) return;
	function t(e) {
		return new Promise((t) => {
			let n = new MutationObserver(() => {
				e.__vue_app__ && (n.disconnect(), t(e.__vue_app__));
			});
			n.observe(e, {
				attributes: !0,
				childList: !1,
				subtree: !1
			}), e.__vue_app__ && (n.disconnect(), t(e.__vue_app__));
		});
	}
	let n = (await t(e))?.config.globalProperties.$formkit ?? null;
	if (!n) return;
	function r(e) {
		let t = n.get("hasValidator");
		if (t) {
			let n = {};
			for (let t of e) n[t.value] = !0;
			t.input(n);
		}
	}
	((e, { onAdd: t, onRemove: r } = {}) => {
		let i = null, a = () => {
			let a = n.get(e);
			a && !i ? (i = a, t?.(a)) : !a && i && (i = null, r?.());
		};
		a();
		let o = new MutationObserver(a);
		return o.observe(document.body, {
			childList: !0,
			subtree: !0
		}), () => o.disconnect();
	})("formieValidators", { onAdd(e) {
		r(e.value), e.on("commit", ({ payload: e }) => {
			r(e);
		});
	} });
});
//#endregion
