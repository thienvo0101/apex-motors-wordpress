// Apex Motors — VIP Concierge Booking Controller (POST /apex-motors/v1/vip-bookings)
(function () {
	'use strict';

	const UI = window.ApexUI;
	if (!UI) return;

	const { $, $$, on, h } = UI;
	const dateOffset = (days) => {
		const d = new Date();
		d.setDate(d.getDate() + days);
		return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
	};
	const clearErr = (f) => {
		$$('[aria-invalid="true"]', f).forEach((el) => { el.removeAttribute('aria-invalid'); el.removeAttribute('aria-describedby'); });
		$$('.apex-field-error[data-dyn-err]', f).forEach((el) => el.remove());
		const b = $('[data-apex-vip-error]', f);
		if (b) { b.textContent = ''; b.setAttribute('hidden', ''); }
	};
	const showErr = (f, msg) => {
		const b = $('[data-apex-vip-error]', f);
		if (b) { b.textContent = msg; b.removeAttribute('hidden'); } else UI.toast(msg, 'error');
	};
	const readVal = (f, names) => {
		for (const n of names) {
			const r = $(`input[type="radio"][name="${n}"]:checked`, f);
			if (r) return String(r.value || '').trim();
			const el = $(`[name="${n}"]`, f);
			if (el && el.type !== 'radio') return String(el.value || '').trim();
		}
		return '';
	};
	const bindErrs = (f, errs) => {
		const map = { name: ['client_name', 'name'], email: ['client_email', 'email'], phone: ['client_phone', 'phone'] };
		let first = null;
		for (const [k, msg] of Object.entries(errs)) {
			let inp = null;
			for (const n of (map[k] || [k])) { inp = $(`[name="${n}"]`, f); if (inp) break; }
			if (!inp) continue;
			const id = `apex-err-${k}-${Math.random().toString(36).slice(2, 6)}`;
			inp.setAttribute('aria-invalid', 'true');
			inp.setAttribute('aria-describedby', id);
			if (!first && inp instanceof HTMLElement) first = inp;
			const grp = inp.closest('.apex-form-group') || inp.parentElement;
			if (grp) grp.appendChild(h('span', { id, cls: 'apex-field-error', role: 'alert', dataset: { dynErr: '1' }, txt: String(msg) }));
		}
		if (first) first.focus();
	};

	on(document, 'DOMContentLoaded', () => {
		const modal = $('#apex-vip-modal');
		const minD = dateOffset(1);
		const maxD = dateOffset(90);

		$$('form[data-apex-vip-form] input[name="preferred_date"]').forEach((i) => {
			i.setAttribute('min', minD); i.setAttribute('max', maxD);
			if (!i.value) i.value = minD;
		});

		on(document, 'click', (e) => {
			const tr = e.target instanceof Element ? e.target.closest('[data-apex-vip-trigger]') : null;
			if (!tr || !modal) return;
			e.preventDefault();
			const f = $('form[data-apex-vip-form]', modal);
			const fields = f && $('[data-apex-vip-fields]', f);
			const ok = $('[data-apex-vip-success]', modal);
			const lbl = $('[data-apex-vip-vehicle-label]', modal);
			if (f) {
				clearErr(f);
				if (fields) fields.removeAttribute('hidden');
				const pEl = $('[name="product_id"]', f);
				const vEl = $('[name="variation_id"]', f);
				const title = tr.getAttribute('data-product-title') || '';
				if (pEl) pEl.value = tr.getAttribute('data-product-id') || '0';
				if (vEl) vEl.value = tr.getAttribute('data-variation-id') || '0';
				if (lbl) { lbl.textContent = title ? `Vehicle of Interest: ${title}` : ''; lbl.toggleAttribute('hidden', !title); }
			}
			if (ok) ok.setAttribute('hidden', '');
			UI.openModal(modal);
		});

		$$('form[data-apex-vip-form]').forEach((f) => on(f, 'submit', async (e) => {
			e.preventDefault();
			clearErr(f);
			const payload = {
				booking_type: readVal(f, ['booking_type']) || 'private_viewing',
				product_id: parseInt(readVal(f, ['product_id']) || '0', 10) || 0,
				variation_id: parseInt(readVal(f, ['variation_id']) || '0', 10) || 0,
				preferred_date: readVal(f, ['preferred_date']),
				time_slot: readVal(f, ['time_slot']),
				name: readVal(f, ['client_name', 'name']),
				email: readVal(f, ['client_email', 'email']),
				phone: readVal(f, ['client_phone', 'phone']),
				notes: readVal(f, ['notes']),
				website_url: readVal(f, ['website_url']),
			};

			const errs = {};
			if (['private_viewing', 'test_drive'].includes(payload.booking_type) && payload.product_id <= 0) errs.product_id = 'Please select a vehicle.';
			if (payload.name.length < 2) errs.name = 'Full name must be at least 2 characters.';
			if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.email)) errs.email = 'Please enter a valid email address.';
			if (!/^\+?[0-9\s\-()]{7,25}$/.test(payload.phone)) errs.phone = 'Please enter a valid phone number.';
			if (!payload.preferred_date || payload.preferred_date < minD || payload.preferred_date > maxD) errs.preferred_date = 'Date must be 1 to 90 days ahead.';
			if (!payload.time_slot) errs.time_slot = 'Please choose an available time slot.';
			if (Object.keys(errs).length) { bindErrs(f, errs); showErr(f, 'Please correct the highlighted fields.'); return; }

			const btn = $('button[type="submit"]', f);
			const prev = btn ? btn.textContent : '';
			if (btn) { btn.disabled = true; btn.textContent = 'Submitting Request...'; }

			try {
				const headers = { 'X-Apex-Nonce': UI.config.vipNonce || '' };
				if (UI.config.nonce) headers['X-WP-Nonce'] = UI.config.nonce;
				const res = await UI.apiFetch('vip-bookings', { method: 'POST', headers, body: payload });

				if (res.ok && res.status === 201 && res.data && res.data.booking) {
					const b = res.data.booking;
					const fields = $('[data-apex-vip-fields]', f);
					const ok = $('[data-apex-vip-success]', f) || (f.parentElement && $('[data-apex-vip-success]', f.parentElement));
					const ref = $('[data-apex-vip-ref]', ok || f);
					const sum = $('[data-apex-vip-summary]', ok || f);
					if (ref) ref.textContent = b.reference || '';
					if (sum) sum.textContent = `${b.preferred_date} (${b.time_slot})${b.vehicle_title ? ` \u2014 ${b.vehicle_title}` : ''}`;
					f.reset();
					const dEl = $('input[name="preferred_date"]', f);
					if (dEl) dEl.value = minD;
					if (fields) fields.setAttribute('hidden', '');
					if (ok) ok.removeAttribute('hidden');
					UI.toast(res.data.message || 'VIP appointment request submitted.', 'success');
					return;
				}

				const msg = (res.data && res.data.message) || 'Unable to submit booking request.';
				if (res.status === 422 && res.data && res.data.data && res.data.data.errors) bindErrs(f, res.data.data.errors);
				showErr(f, res.status === 429 ? 'Too many requests. Please wait a few minutes and try again.' : msg);
			} catch (_) {
				showErr(f, 'Network error while submitting your request.');
			} finally {
				if (btn) { btn.disabled = false; btn.textContent = prev; }
			}
		}));
	});
})();
