// Apex Motors — Core Frontend Runtime (UI, Modals, Toasts, Gallery & Variation Bridge)
(function () {
	'use strict';

	const cfg = window.apexMotorsConfig || { wishlistIds: [], currency: {} };
	const FOCUS = 'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';
	const mState = new WeakMap();
	const modals = [];
	const $ = (s, c = document) => c.querySelector(s);
	const $$ = (s, c = document) => c.querySelectorAll(s);
	const on = (el, ev, fn, opt) => el && el.addEventListener(ev, fn, opt);

	const formatUsd = (val, dec = 2) => new Intl.NumberFormat((cfg.currency && cfg.currency.locale) || 'en-US', {
		style: 'currency', currency: (cfg.currency && cfg.currency.code) || 'USD',
		minimumFractionDigits: dec, maximumFractionDigits: dec,
	}).format(Number.isFinite(Number(val)) ? Number(val) : 0);

	function h(tag, a = {}, kids = []) {
		const el = document.createElement(tag);
		for (const [k, v] of Object.entries(a)) {
			if (v == null || v === false) continue;
			if (k === 'cls' || k === 'className') el.className = String(v);
			else if (k === 'txt' || k === 'textContent') el.textContent = String(v);
			else if (k === 'dataset') Object.entries(v).forEach(([dk, dv]) => { if (dv != null) el.dataset[dk] = String(dv); });
			else if (k === 'style') Object.assign(el.style, v);
			else el.setAttribute(k, v === true ? '' : String(v));
		}
		(Array.isArray(kids) ? kids : [kids]).forEach((c) => {
			if (c != null && c !== false) el.appendChild(c instanceof Node ? c : document.createTextNode(String(c)));
		});
		return el;
	}

	function createIcon(name, cls = '') {
		const ns = 'http://www.w3.org/2000/svg';
		const svg = document.createElementNS(ns, 'svg');
		svg.setAttribute('class', cls ? `apex-icon ${cls}` : 'apex-icon');
		svg.setAttribute('aria-hidden', 'true');
		svg.setAttribute('focusable', 'false');
		const use = document.createElementNS(ns, 'use');
		use.setAttribute('href', `#icon-${name.replace(/^icon-/, '')}`);
		svg.appendChild(use);
		return svg;
	}

	const readJson = (k, fb) => { try { const v = JSON.parse(localStorage.getItem(k) || ''); return v ?? fb; } catch (_) { return fb; } };
	const writeJson = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch (_) {} };
	const cleanIds = (a, max) => Array.from(new Set((Array.isArray(a) ? a : []).map((v) => parseInt(v, 10)).filter((n) => n > 0))).slice(0, max);

	function toast(msg, type = 'info') {
		if (!msg) return;
		let box = $('#apex-toast-region');
		if (!box) { box = h('div', { id: 'apex-toast-region', cls: 'apex-toast-stack', 'aria-live': 'polite' }); document.body.appendChild(box); }
		while (box.children.length >= 3) box.firstElementChild.remove();
		const kind = ['info', 'success', 'warning', 'error'].includes(type) ? type : 'info';
		const x = h('button', { type: 'button', cls: 'apex-toast__close', 'aria-label': 'Dismiss notification', txt: '\u00D7' });
		const node = h('div', { cls: `apex-toast apex-toast--${kind}`, role: kind === 'error' || kind === 'warning' ? 'alert' : 'status' }, [h('span', { txt: msg }), x]);
		const hide = () => node.remove();
		on(x, 'click', hide);
		box.appendChild(node);
		setTimeout(hide, 4000);
	}

	function openModal(el) {
		if (!el || el.classList.contains('is-open')) return;
		const prev = document.activeElement instanceof HTMLElement ? document.activeElement : null;
		el.removeAttribute('hidden');
		requestAnimationFrame(() => el.classList.add('is-open'));
		const onKey = (e) => {
			if (e.key === 'Escape') { e.preventDefault(); closeModal(el); return; }
			if (e.key !== 'Tab') return;
			const list = Array.from($$(FOCUS, el)).filter((n) => n.offsetParent !== null && !n.closest('[hidden]'));
			if (!list.length) { e.preventDefault(); return; }
			if (e.shiftKey && document.activeElement === list[0]) { e.preventDefault(); list[list.length - 1].focus(); }
			else if (!e.shiftKey && document.activeElement === list[list.length - 1]) { e.preventDefault(); list[0].focus(); }
		};
		mState.set(el, { prev, onKey });
		modals.push(el);
		on(document, 'keydown', onKey);
		document.body.style.overflow = 'hidden';
		const ft = $('[data-apex-autofocus]', el) || $(FOCUS, el);
		if (ft instanceof HTMLElement) setTimeout(() => ft.focus(), 40);
	}

	function closeModal(el) {
		if (!el) return;
		el.classList.remove('is-open');
		const st = mState.get(el);
		if (st) { document.removeEventListener('keydown', st.onKey); mState.delete(el); }
		const i = modals.indexOf(el);
		if (i !== -1) modals.splice(i, 1);
		if (!modals.length) document.body.style.overflow = '';
		if (el.id === 'apex-filter-sidebar') {
			const trig = $('[data-apex-drawer-open="apex-filter-sidebar"]');
			if (trig) trig.setAttribute('aria-expanded', 'false');
		} else {
			setTimeout(() => { if (!el.classList.contains('is-open')) el.setAttribute('hidden', ''); }, 220);
		}
		if (st && st.prev && document.contains(st.prev)) st.prev.focus();
	}

	async function apiFetch(path, opts = {}) {
		const base = (cfg.restUrl || '/wp-json/apex-motors/v1/').replace(/\/+$/, '/');
		const url = /^https?:\/\//i.test(path) ? path : base + path.replace(/^\/+/, '');
		const headers = Object.assign({ Accept: 'application/json' }, opts.headers || {});
		if (cfg.nonce && !headers['X-WP-Nonce']) headers['X-WP-Nonce'] = cfg.nonce;
		let body = opts.body;
		if (body && typeof body === 'object' && !(body instanceof FormData)) { headers['Content-Type'] = 'application/json'; body = JSON.stringify(body); }
		const res = await fetch(url, Object.assign({ credentials: 'same-origin' }, opts, { headers, body }));
		let data = null;
		try { data = await res.json(); } catch (_) {}
		return { ok: res.ok, status: res.status, data, headers: res.headers };
	}

	function initChrome() {
		const hdr = $('.apex-header');
		if (hdr) { const sc = () => hdr.classList.toggle('is-scrolled', window.scrollY > 24); sc(); on(window, 'scroll', sc, { passive: true }); }
		const navBtn = $('[data-apex-nav-toggle]');
		const navBox = $('#apex-mobile-nav');
		on(navBtn, 'click', () => {
			if (!navBox) return;
			const open = navBox.classList.contains('is-open');
			open ? closeModal(navBox) : openModal(navBox);
			navBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
		});
		on(document, 'click', (e) => {
			const t = e.target instanceof Element ? e.target : null;
			if (!t) return;
			const dr = t.closest('[data-apex-drawer-open]');
			if (dr) {
				const el = document.getElementById(dr.getAttribute('data-apex-drawer-open') || '');
				if (el) {
					if (el.classList.contains('is-open')) { closeModal(el); dr.setAttribute('aria-expanded', 'false'); }
					else { openModal(el); dr.setAttribute('aria-expanded', 'true'); }
				}
				return;
			}
			const cl = t.closest('[data-apex-modal-close],.apex-modal__backdrop,.apex-drawer__backdrop');
			if (cl) {
				const box = cl.closest('.apex-modal,.apex-drawer');
				if (box instanceof HTMLElement) {
					closeModal(box);
					if (box.id === 'apex-mobile-nav' && navBtn) navBtn.setAttribute('aria-expanded', 'false');
				}
			}
		});
	}

	function initPdp() {
		const img = $('[data-apex-stage-img],#apex-pdp-main-img');
		const thumbs = $$('[data-apex-gallery-thumb]');
		if (img && thumbs.length) {
			thumbs.forEach((b) => on(b, 'click', () => {
				const src = b.getAttribute('data-apex-gallery-src') || b.getAttribute('data-apex-gallery-thumb');
				if (src) img.setAttribute('src', src);
				thumbs.forEach((x) => x.classList.remove('is-active'));
				b.classList.add('is-active');
			}));
		}
		const vBtn = $('[data-apex-video-toggle]');
		const vid = $('[data-apex-stage-video]');
		if (vBtn && vid instanceof HTMLVideoElement) {
			on(vBtn, 'click', () => {
				const showing = !vid.hasAttribute('hidden');
				if (showing) { vid.pause(); vid.setAttribute('hidden', ''); vBtn.setAttribute('aria-pressed', 'false'); }
				else { vid.removeAttribute('hidden'); vid.play().catch(() => {}); vBtn.setAttribute('aria-pressed', 'true'); }
			});
		}

		const form = $('form.variations_form');
		if (!form) return;
		const msrpEl = $('[data-apex-live-msrp]');
		const depEl = $('[data-apex-live-deposit]');
		const remEl = $('[data-apex-live-remaining]');
		const badgeEl = $('[data-apex-allocation-badge]');
		const vipBtn = $('.apex-pdp-panel [data-apex-vip-trigger]');
		const fc = window.ApexFinancingConfig || {};
		const def = {
			pid: Number(form.getAttribute('data-product_id') || (vipBtn && vipBtn.getAttribute('data-product-id')) || 0),
			msrp: Number(fc.initialMsrp || 0), deposit: Number(fc.initialDeposit || 0),
			mTxt: msrpEl ? msrpEl.textContent : '', dTxt: depEl ? depEl.textContent : '', rTxt: remEl ? remEl.textContent : '',
		};

		const bind = (sel, attr, lblSel) => {
			const btns = Array.from($$(sel));
			const select = $(`select[name="attribute_${attr}"]`, form);
			if (!btns.length || !select) return;
			select.classList.add('is-swatch-hidden');
			const lbl = $(lblSel);
			const sync = (v) => btns.forEach((b) => {
				const active = b.getAttribute('data-value') === v;
				b.setAttribute('aria-checked', active ? 'true' : 'false');
				b.classList.toggle('apex-swatch--active', active);
				if (active && lbl) lbl.textContent = b.getAttribute('data-label') || b.textContent.trim();
			});
			const pick = (b) => {
				const v = b.getAttribute('data-value') || '';
				select.value = v;
				window.jQuery ? window.jQuery(select).trigger('change') : select.dispatchEvent(new Event('change', { bubbles: true }));
				sync(v);
			};
			btns.forEach((b, i) => {
				on(b, 'click', () => pick(b));
				on(b, 'keydown', (e) => {
					const dir = e.key === 'ArrowRight' || e.key === 'ArrowDown' ? 1 : e.key === 'ArrowLeft' || e.key === 'ArrowUp' ? -1 : 0;
					if (!dir) return;
					e.preventDefault();
					const n = btns[(i + dir + btns.length) % btns.length];
					n.focus(); pick(n);
				});
			});
			on(select, 'change', () => sync(select.value));
			if (select.value) sync(select.value);
		};

		bind('[data-apex-trim-swatch]', 'pa_trim', '[data-apex-active-trim-label],[data-apex-active-trim]');
		bind('[data-apex-color-swatch]', 'pa_exterior_color', '[data-apex-active-color-label],[data-apex-active-color]');

		const emit = (detail, reset) => document.dispatchEvent(new CustomEvent(reset ? 'apex:variationReset' : 'apex:variationChanged', { detail }));

		if (window.jQuery) {
			const $f = window.jQuery(form);
			$f.on('found_variation', (_e, v) => {
				if (!v || typeof v !== 'object') return;
				const msrp = Number(v.apex_msrp_amount ?? v.display_price ?? def.msrp) || 0;
				const deposit = Number(v.apex_deposit_amount ?? def.deposit) || 0;
				const remaining = Number(v.apex_remaining_balance ?? Math.max(0, msrp - deposit)) || 0;
				const inStock = Boolean(v.is_in_stock);
				if (msrpEl && msrp > 0) msrpEl.textContent = formatUsd(msrp, 0);
				if (depEl && deposit > 0) depEl.textContent = formatUsd(deposit, 2);
				if (remEl && msrp > 0) remEl.textContent = formatUsd(remaining, 2);
				if (vipBtn && v.variation_id) vipBtn.setAttribute('data-variation-id', String(v.variation_id));
				if (img && v.image && v.image.src) img.setAttribute('src', v.image.src);
				if (badgeEl) {
					badgeEl.textContent = inStock ? 'Available for Allocation' : 'Allocation Full';
					badgeEl.className = inStock ? 'apex-badge apex-badge--success' : 'apex-badge apex-badge--crimson';
				}
				const tSel = $('select[name="attribute_pa_trim"]', form);
				const cSel = $('select[name="attribute_pa_exterior_color"]', form);
				emit({ product_id: def.pid, variation_id: Number(v.variation_id || 0), msrp, deposit, remaining, trim: tSel ? tSel.value : '', color: cSel ? cSel.value : '', in_stock: inStock }, false);
			});
			$f.on('reset_data', () => {
				if (msrpEl && def.mTxt) msrpEl.textContent = def.mTxt;
				if (depEl && def.dTxt) depEl.textContent = def.dTxt;
				if (remEl && def.rTxt) remEl.textContent = def.rTxt;
				if (vipBtn) vipBtn.setAttribute('data-variation-id', '0');
				emit({ product_id: def.pid, variation_id: 0, msrp: def.msrp, deposit: def.deposit, remaining: Math.max(0, def.msrp - def.deposit), trim: '', color: '', in_stock: true }, true);
			});
		}
	}

	window.ApexUI = { config: cfg, $, $$, on, h, createEl: h, formatUsd, createIcon, readJson, writeJson, cleanIds, toast, openModal, closeModal, apiFetch };
	on(document, 'DOMContentLoaded', () => { initChrome(); initPdp(); });
})();
