// Apex Motors — USD On-Road Price & Financing Calculator (Spec 02 §5.4)
(function () {
	'use strict';

	const TERMS = [24, 36, 48, 60, 72];

	function calculateFinancing(i) {
		const msrp = Math.max(0, Number(i.msrp) || 0);
		const taxRate = Math.min(30, Math.max(0, Number(i.taxRate) || 0));
		const regFee = Math.min(50000, Math.max(0, Number(i.regFee) || 0));
		const docFee = Math.min(50000, Math.max(0, Number(i.docFee) || 0));
		const tax = msrp * (taxRate / 100);
		const fees = regFee + docFee;
		const onRoad = msrp + tax + fees;

		let downPayment = i.downMode === 'amount'
			? Math.min(onRoad, Math.max(0, Number(i.downAmount) || 0))
			: onRoad * (Math.min(100, Math.max(0, Number(i.downPct) || 0)) / 100);
		downPayment = Math.min(onRoad, Math.max(0, downPayment));

		const depositCredit = i.applyDeposit ? Math.min(downPayment, Math.max(0, Number(i.depositAmount) || 0)) : 0;
		const deliveryDown = Math.max(0, downPayment - depositCredit);
		const principal = Math.max(0, onRoad - downPayment);
		const termMonths = TERMS.includes(Number(i.termMonths)) ? Number(i.termMonths) : 60;
		const apr = Math.min(25, Math.max(0, Number(i.apr) || 0));
		const r = apr / 100 / 12;

		let monthly = 0;
		let totalInterest = 0;
		if (principal > 0) {
			if (r === 0) monthly = principal / termMonths;
			else {
				const f = Math.pow(1 + r, termMonths);
				monthly = principal * ((r * f) / (f - 1));
				totalInterest = (monthly * termMonths) - principal;
			}
		}

		return {
			msrp, tax, fees, onRoad, downPayment,
			downPctEffective: onRoad > 0 ? (downPayment / onRoad) * 100 : 0,
			depositCredit, deliveryDown, principal, monthly, totalInterest,
			totalCost: downPayment + principal + totalInterest,
		};
	}

	window.ApexFinancingMath = { calculateFinancing };

	document.addEventListener('DOMContentLoaded', () => {
		const root = document.getElementById('apex-financing-calculator');
		if (!root) return;

		const UI = window.ApexUI;
		const fmt = UI ? UI.formatUsd : (v) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(v) || 0);
		const cfg = window.ApexFinancingConfig || {};
		const q = (n) => root.querySelector(`[data-calc="${n}"]`);
		const on = (el, ev, fn) => el && el.addEventListener(ev, fn);
		const [regSel, taxEl, regEl, docEl, pctEl, amtEl, termEl, aprEl, depEl] =
			['region', 'tax_rate', 'reg_fee', 'doc_fee', 'down_pct', 'down_amount', 'term', 'apr', 'apply_deposit'].map(q);
		const mOut = root.querySelector('.apex-calculator__monthly');

		const presets = new Map();
		if (Array.isArray(cfg.taxPresets)) cfg.taxPresets.forEach((p) => { if (p && p.id) presets.set(String(p.id), p); });

		const st = {
			msrp: Number(cfg.initialMsrp || root.dataset.initialMsrp || 0),
			depositAmount: Number(cfg.initialDeposit || root.dataset.initialDeposit || 0),
			taxRate: Number((taxEl && taxEl.value) || 8.25),
			regFee: Number((regEl && regEl.value) || cfg.defaultRegFee || 1250),
			docFee: Number((docEl && docEl.value) || cfg.defaultDocFee || 995),
			downMode: cfg.defaultDownPaymentMode === 'amount' ? 'amount' : 'percent',
			downPct: Number((pctEl && pctEl.value) || cfg.defaultDownPaymentPercent || 20),
			downAmount: Number((amtEl && amtEl.value) || 0),
			applyDeposit: depEl ? Boolean(depEl.checked) : true,
			termMonths: Number((termEl && termEl.value) || cfg.defaultTermMonths || 60),
			apr: Number((aprEl && aprEl.value !== '') ? aprEl.value : (cfg.defaultApr ?? 6.49)),
		};

		function render(pulse) {
			const r = calculateFinancing(st);
			if (st.downMode === 'percent' && amtEl && document.activeElement !== amtEl) amtEl.value = String(Math.round(r.downPayment));
			else if (st.downMode === 'amount' && pctEl && document.activeElement !== pctEl) pctEl.value = r.downPctEffective.toFixed(1);
			const outs = {
				msrp: fmt(r.msrp), tax: fmt(r.tax), fees: fmt(r.fees), on_road: fmt(r.onRoad),
				principal: fmt(r.principal), monthly: fmt(r.monthly), total_interest: fmt(r.totalInterest), total_cost: fmt(r.totalCost),
			};
			for (const [k, v] of Object.entries(outs)) root.querySelectorAll(`[data-calc-out="${k}"]`).forEach((el) => { el.textContent = v; });
			if (pulse && mOut) { mOut.classList.add('is-updated'); setTimeout(() => mOut.classList.remove('is-updated'), 260); }
		}

		on(regSel, 'change', () => {
			const p = presets.get(String(regSel.value));
			if (p && p.id !== 'custom') {
				st.taxRate = Number(p.taxRate || 0); st.regFee = Number(p.regFee || 0);
				if (taxEl) taxEl.value = String(st.taxRate);
				if (regEl) regEl.value = String(st.regFee);
			}
			render(false);
		});
		on(taxEl, 'input', () => { st.taxRate = Math.min(30, Math.max(0, Number(taxEl.value) || 0)); if (regSel && presets.has('custom')) regSel.value = 'custom'; render(false); });
		on(regEl, 'input', () => { st.regFee = Math.min(50000, Math.max(0, Number(regEl.value) || 0)); render(false); });
		on(docEl, 'input', () => { st.docFee = Math.min(50000, Math.max(0, Number(docEl.value) || 0)); render(false); });
		on(pctEl, 'input', () => { st.downMode = 'percent'; st.downPct = Math.min(100, Math.max(0, Number(pctEl.value) || 0)); render(false); });
		on(amtEl, 'input', () => { st.downMode = 'amount'; st.downAmount = Math.max(0, Number(amtEl.value) || 0); render(false); });
		on(termEl, 'change', () => { st.termMonths = Number(termEl.value) || 60; render(false); });
		on(aprEl, 'input', () => { st.apr = aprEl.value.trim() === '' ? 0 : Math.min(25, Math.max(0, Number(aprEl.value) || 0)); render(false); });
		on(depEl, 'change', () => { st.applyDeposit = Boolean(depEl.checked); render(false); });

		['apex:variationChanged', 'apex:variationReset'].forEach((n) => on(document, n, (ev) => {
			const d = ev.detail || {};
			if (Number(d.msrp) > 0) st.msrp = Number(d.msrp);
			if (Number(d.deposit) >= 0) st.depositAmount = Number(d.deposit);
			render(true);
		}));

		render(false);
	});
})();
