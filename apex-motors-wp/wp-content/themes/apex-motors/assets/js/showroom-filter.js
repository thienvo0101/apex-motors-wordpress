// Apex Motors — AJAX Showroom Filter Controller (GET /apex-motors/v1/vehicles)
(function () {
	'use strict';

	const UI = window.ApexUI;
	if (!UI) return;

	const { $, $$, on, h } = UI;
	const KEYS = ['category', 'brand', 'fuel', 'min_price', 'max_price', 'min_hp', 'max_hp', 'search', 'sort', 'page'];
	const NUMS = ['min_price', 'max_price', 'min_hp', 'max_hp', 'search', 'sort'];
	const toSet = (v) => new Set(String(v || '').split(',').map((s) => s.trim()).filter(Boolean));

	on(document, 'DOMContentLoaded', () => {
		const app = $('#apex-showroom-app');
		const form = $('#apex-filter-form');
		const grid = $('#apex-vehicle-grid');
		if (!app || !form || !grid) return;

		const chipsEl = $('#apex-active-filters');
		const countEl = $('#apex-result-count');
		const pagerEl = $('#apex-showroom-pagination');
		const def = {
			category: (app.dataset.initialCategory || '').trim(),
			brand: (app.dataset.initialBrand || '').trim(),
			fuel: (app.dataset.initialFuel || '').trim(),
		};
		const st = { ...def, min_price: '', max_price: '', min_hp: '', max_hp: '', search: '', sort: 'featured', page: 1 };
		let abortCtrl = null;
		let timer = null;

		function sync() {
			const sets = { category: toSet(st.category), brand: toSet(st.brand), fuel: toSet(st.fuel) };
			$$('input[name="category"],input[name="brand"],input[name="fuel"]', form).forEach((el) => {
				const s = sets[el.name];
				if (el.type === 'checkbox' || el.type === 'radio') {
					el.checked = el.value === '' ? !s.size : s.has(el.value);
					const pill = el.closest('.apex-filter-pill');
					if (pill) pill.classList.toggle('is-active', el.checked);
				} else el.value = st[el.name] || '';
			});
			NUMS.forEach((k) => { const el = $(`[name="${k}"]`, form); if (el) el.value = st[k] || (k === 'sort' ? 'featured' : ''); });
		}

		function read() {
			['category', 'brand', 'fuel'].forEach((k) => {
				const els = Array.from($$(`input[name="${k}"]`, form));
				if (els.length) st[k] = els.filter((i) => i.checked && i.value).map((i) => i.value).join(',');
			});
			NUMS.forEach((k) => { const el = $(`[name="${k}"]`, form); if (el) st[k] = String(el.value || '').trim(); });
			if (!st.sort) st.sort = 'featured';
			sync();
		}

		function params(withDef) {
			const p = new URLSearchParams();
			KEYS.slice(0, 8).forEach((k) => { const v = String(st[k] || '').trim(); if (withDef ? v : v !== (def[k] || "")) p.set(k, v); });
			if (st.sort && st.sort !== 'featured') p.set('sort', st.sort);
			if (st.page > 1) p.set('page', String(st.page));
			return p;
		}

		function skeletons() {
			grid.setAttribute('aria-busy', 'true');
			const frag = document.createDocumentFragment();
			for (let i = 0; i < 6; i += 1) {
				frag.appendChild(h('article', { cls: 'apex-card apex-card--skeleton', 'aria-hidden': 'true' }, [
					h('div', { cls: 'apex-card__media apex-skeleton-box' }),
					h('div', { cls: 'apex-card__body' }, [
						h('div', { cls: 'apex-skeleton-box apex-skeleton-line apex-skeleton-line--title' }),
					]),
				]));
			}
			grid.replaceChildren(frag);
		}

		function card(v) {
			const img = (v.thumbnail && v.thumbnail.url) || UI.config.placeholderImg || '';
			const msrp = (v.msrp_range && v.msrp_range.formatted) || '';
			const dep = (v.deposit && v.deposit.formatted) || '';
			const sp = v.specs || {};
			const badges = [];
			if (v.category && v.category.name) badges.push(h('span', { cls: 'apex-badge apex-badge--gold', txt: v.category.name }));
			if (v.in_stock === false || v.stock_status === 'outofstock') badges.push(h('span', { cls: 'apex-badge apex-badge--crimson', txt: 'Allocation Full' }));
			const stat = (l, val) => h('div', { cls: 'apex-card__spec-item' }, [h('span', { cls: 'apex-card__spec-label', txt: l }), h('span', { cls: 'apex-card__spec-val apex-num', txt: val })]);
			return h('article', { cls: 'apex-card' }, [
				h('div', { cls: 'apex-card__media' }, [
					h('a', { href: v.permalink || '#', 'aria-label': v.title || '' }, [h('img', { src: img, alt: (v.thumbnail && v.thumbnail.alt) || v.title || '', width: 800, height: 500, loading: 'lazy', decoding: 'async' })]),
					h('div', { cls: 'apex-card__top-left' }, badges),
					h('div', { cls: 'apex-card__actions' }, [
						h('button', { type: 'button', cls: 'apex-card__icon-btn apex-card__icon-btn--wishlist', 'aria-label': `Save ${v.title} to wishlist`, 'aria-pressed': v.is_wishlisted ? 'true' : 'false', dataset: { apexWishlistToggle: '1', productId: v.id } }, [UI.createIcon(v.is_wishlisted ? 'heart-filled' : 'heart')]),
						h('button', { type: 'button', cls: 'apex-card__icon-btn', 'aria-label': `Compare ${v.title}`, 'aria-pressed': 'false', dataset: { apexCompareToggle: '1', productId: v.id, productTitle: v.title || '', productThumb: img, productMsrp: msrp } }, [UI.createIcon('compare')]),
					]),
				]),
				h('div', { cls: 'apex-card__body' }, [
					h('div', { cls: 'apex-card__meta' }, [
						h('span', { cls: 'apex-eyebrow', txt: [v.brand && v.brand.name, v.model_year].filter(Boolean).join(' \u00B7 ') }),
						v.fuel && v.fuel.name ? h('span', { cls: 'apex-badge', txt: v.fuel.name }) : null,
					]),
					h('h3', { cls: 'apex-card__title' }, [h('a', { href: v.permalink || '#', txt: v.title || '' })]),
					h('div', { cls: 'apex-card__specs' }, [
						stat('Power', sp.horsepower ? `${sp.horsepower} HP` : '\u2014'),
						stat('0\u2013100', sp.zero_to_hundred ? `${sp.zero_to_hundred} s` : '\u2014'),
						stat('Top Speed', sp.top_speed ? `${sp.top_speed} km/h` : '\u2014'),
					]),
					h('div', { cls: 'apex-card__footer' }, [
						h('div', {}, [h('span', { cls: 'apex-card__price-label', txt: 'MSRP' }), h('span', { cls: 'apex-card__price-val apex-num', txt: msrp || 'Upon Request' })]),
						h('div', { cls: 'apex-card__deposit apex-num' }, [h('span', { cls: 'apex-card__price-label', txt: 'Deposit' }), h('span', { txt: dep })]),
					]),
					h('div', { style: { display: 'flex', gap: '0.5rem', marginTop: '1rem' } }, [
						h('a', { href: v.permalink || '#', cls: 'apex-btn apex-btn--ghost apex-btn--sm', style: { flex: '1' }, txt: 'Configure' }),
						h('button', { type: 'button', cls: 'apex-btn apex-btn--outline apex-btn--sm', txt: 'VIP Viewing', dataset: { apexVipTrigger: '1', productId: v.id, productTitle: v.title || '', variationId: '0' } }),
					]),
				]),
			]);
		}

		function renderChips() {
			if (!chipsEl) return;
			const lbls = { category: 'Type', brand: 'Brand', fuel: 'Fuel', min_price: 'Min MSRP', max_price: 'Max MSRP', min_hp: 'Min HP', max_hp: 'Max HP', search: 'Search' };
			const frag = document.createDocumentFragment();
			for (const [k, l] of Object.entries(lbls)) {
				const val = String(st[k] || '').trim();
				if (!val) continue;
				const rm = h('button', { type: 'button', cls: 'apex-filter-chip__remove', 'aria-label': `Remove ${l}`, txt: '\u00D7' });
				on(rm, 'click', () => { st[k] = ''; st.page = 1; sync(); load(); });
				const fmt = k.includes('price') ? UI.formatUsd(Number(val), 0) : k.includes('hp') ? `${val} HP` : val;
				frag.appendChild(h('span', { cls: 'apex-filter-chip' }, [h('span', { txt: `${l}: ${fmt}` }), rm]));
			}
			chipsEl.replaceChildren(frag);
		}

		function renderPager(pg) {
			if (!pagerEl) return;
			const pages = Number(pg && pg.total_pages) || 0;
			const cur = Number(pg && pg.page) || 1;
			if (pages <= 1) { pagerEl.replaceChildren(); return; }
			const frag = document.createDocumentFragment();
			const add = (txt, p, act) => {
				const b = h('button', { type: 'button', cls: act ? 'apex-pagination__btn is-active' : 'apex-pagination__btn', 'aria-current': act ? 'page' : null, txt });
				on(b, 'click', () => { st.page = p; load(); app.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
				frag.appendChild(b);
			};
			if (cur > 1) add('Prev', cur - 1, false);
			for (let i = 1; i <= pages; i += 1) add(String(i), i, i === cur);
			if (cur < pages) add('Next', cur + 1, false);
			pagerEl.replaceChildren(frag);
		}

		function resetAll() { Object.assign(st, def, { min_price: '', max_price: '', min_hp: '', max_hp: '', search: '', sort: 'featured', page: 1 }); sync(); load(); }

		async function load() {
			clearTimeout(timer);
			if (abortCtrl) abortCtrl.abort();
			abortCtrl = new AbortController();
			const { signal } = abortCtrl;
			skeletons();
			renderChips();
			const qs = params(false).toString();
			window.history.replaceState({ ...st }, '', window.location.pathname + (qs ? `?${qs}` : ''));

			try {
				const apiQs = params(true).toString();
				const res = await UI.apiFetch(`vehicles${apiQs ? `?${apiQs}` : ''}`, { signal });
				if (signal.aborted) return;
				grid.setAttribute('aria-busy', 'false');
				if (!res.ok || !res.data || !Array.isArray(res.data.items)) throw new Error('API error');
				const { items, pagination, facets } = res.data;
				const total = Number((pagination && (pagination.total_items ?? pagination.total)) || items.length);
				if (facets) {
					[['brand', facets.brands], ['fuel', facets.fuels]].forEach(([a, list]) => {
						if (Array.isArray(list)) list.forEach((f) => { const el = $(`[data-apex-facet-${a}="${f.slug}"]`, form); if (el) el.textContent = String(f.count ?? 0); });
					});
				}
				if (countEl) countEl.textContent = total ? `Showing ${items.length} of ${total} brand-new ${total === 1 ? 'allocation' : 'allocations'}` : '0 vehicles match your current filters.';
				if (!items.length) {
					const btn = h('button', { type: 'button', cls: 'apex-btn apex-btn--gold', txt: 'Reset All Filters' });
					on(btn, 'click', resetAll);
					grid.replaceChildren(h('div', { cls: 'apex-empty-state', style: { gridColumn: '1 / -1' } }, [
						h('h3', { txt: 'No allocations match your selected specifications' }),
						h('p', { txt: 'Adjust your filters to explore available inventory.', style: { margin: '0.75rem auto 1.5rem' } }),
						btn,
					]));
					renderPager({ total_pages: 0 });
					return;
				}
				const frag = document.createDocumentFragment();
				items.forEach((v) => frag.appendChild(card(v)));
				grid.replaceChildren(frag);
				renderPager(pagination || {});
				window.dispatchEvent(new CustomEvent('apex:cards-rendered'));
			} catch (err) {
				if (signal.aborted || err.name === 'AbortError') return;
				grid.setAttribute('aria-busy', 'false');
				const retry = h('button', { type: 'button', cls: 'apex-btn apex-btn--outline apex-btn--sm', style: { marginTop: '0.75rem' }, txt: 'Retry Loading Showroom' });
				on(retry, 'click', load);
				grid.replaceChildren(h('div', { cls: 'apex-alert apex-alert--danger', role: 'alert', style: { gridColumn: '1 / -1' } }, [
					h('p', { txt: 'Unable to load the showroom catalog right now.' }), retry,
				]));
				UI.toast('Could not refresh showroom catalog.', 'error');
			}
		}

		on(form, 'submit', (e) => { e.preventDefault(); st.page = 1; read(); load(); });
		on(form, 'input', (e) => {
			if (!(e.target instanceof HTMLInputElement) || !NUMS.slice(0, 5).includes(e.target.name)) return;
			if (timer) clearTimeout(timer);
			timer = setTimeout(() => { st.page = 1; read(); load(); }, 300);
		});
		on(form, 'change', (e) => {
			if (!(e.target instanceof HTMLInputElement || e.target instanceof HTMLSelectElement)) return;
			if (timer) clearTimeout(timer);
			st.page = 1; read(); load();
		});
		$$('[data-apex-filter-reset]').forEach((b) => on(b, 'click', (e) => { e.preventDefault(); resetAll(); }));

		const sp = new URLSearchParams(window.location.search);
		let hasQ = Object.values(def).some(Boolean);
		KEYS.forEach((k) => { if (!sp.has(k)) return; hasQ = true; const v = (sp.get(k) || '').trim(); st[k] = k === 'page' ? Math.max(1, parseInt(v, 10) || 1) : v; });
		sync(); renderChips();
		if (hasQ) load();
	});
})();
