// Apex Motors — 2-3 Vehicle Comparison Dock & Matrix Renderer (GET /apex-motors/v1/compare)
(function () {
	'use strict';

	const UI = window.ApexUI;
	if (!UI) return;

	const { $, $$, on, h } = UI;
	const KEY = 'apex_compare_ids';
	const META = 'apex_compare_meta';
	const MAX = 3;
	const readIds = () => UI.cleanIds(UI.readJson(KEY, []), MAX);
	const writeIds = (ids) => { const c = UI.cleanIds(ids, MAX); UI.writeJson(KEY, c); return c; };
	const saveMeta = (id, m) => {
		const map = UI.readJson(META, {});
		map[String(id)] = { title: String(m.title || `Vehicle #${id}`), thumb: String(m.thumb || UI.config.placeholderImg || ''), msrp: String(m.msrp || '') };
		UI.writeJson(META, map);
	};

	on(document, 'DOMContentLoaded', () => {
		const dock = $('#apex-compare-dock');
		const slots = dock && $('[data-apex-compare-slots]', dock);
		const goBtn = dock && $('[data-apex-compare-go]', dock);
		const page = $('#apex-compare-page');
		const root = page && $('[data-apex-compare-root]', page);
		const picker = page && $('[data-apex-compare-picker]', page);
		const addBtn = page && $('[data-apex-compare-picker-add],[data-apex-compare-add]', page);

		function syncUi() {
			const ids = readIds();
			const set = new Set(ids);
			const map = UI.readJson(META, {});
			$$('[data-apex-compare-count]').forEach((el) => { el.textContent = String(ids.length); el.toggleAttribute('hidden', !ids.length); });
			$$('[data-apex-compare-toggle]').forEach((b) => {
				const active = set.has(parseInt(b.getAttribute('data-product-id') || '0', 10));
				b.setAttribute('aria-pressed', active ? 'true' : 'false');
				b.classList.toggle('is-active', active);
			});
			if (picker) {
				Array.from(picker.options).forEach((o) => { const n = parseInt(o.value || '0', 10); o.disabled = n > 0 && set.has(n); });
				picker.disabled = ids.length >= MAX;
			}
			if (addBtn) addBtn.disabled = ids.length >= MAX;
			if (!dock || !slots) return;
			if (!ids.length) { dock.setAttribute('hidden', ''); document.body.classList.remove('has-compare-dock'); slots.replaceChildren(); return; }

			dock.removeAttribute('hidden');
			document.body.classList.add('has-compare-dock');
			const frag = document.createDocumentFragment();
			ids.forEach((id) => {
				const m = map[String(id)] || { title: `Vehicle #${id}`, thumb: UI.config.placeholderImg || '' };
				const rm = h('button', { type: 'button', cls: 'apex-compare-chip__remove', 'aria-label': `Remove ${m.title}`, txt: '\u00D7' });
				on(rm, 'click', () => removeVehicle(id));
				frag.appendChild(h('div', { cls: 'apex-compare-chip' }, [
					m.thumb ? h('img', { cls: 'apex-compare-chip__img', src: m.thumb, alt: m.title }) : null,
					h('span', { cls: 'apex-compare-chip__name', txt: m.title }), rm,
				]));
			});
			for (let i = ids.length; i < MAX; i += 1) frag.appendChild(h('div', { cls: 'apex-compare-dock__empty-slot', txt: `Slot ${i + 1} open` }));
			slots.replaceChildren(frag);
			if (goBtn) {
				const base = UI.config.compareUrl || '/compare/';
				goBtn.setAttribute('href', `${base}${base.includes('?') ? '&' : '?'}ids=${ids.join(',')}`);
				goBtn.textContent = ids.length === 1 ? 'Add 1 More (1/3)' : `Compare Now (${ids.length}/3)`;
			}
		}

		const syncUrl = (ids) => window.history.replaceState({}, '', ids.length ? `${window.location.pathname}?ids=${ids.join(',')}` : window.location.pathname);

		function addVehicle(id, m = {}) {
			const pid = parseInt(id, 10);
			if (!pid || pid <= 0) return;
			const ids = readIds();
			if (ids.includes(pid)) return;
			if (ids.length >= MAX) { UI.toast('Maximum 3 vehicles can be compared. Remove one first.', 'warning'); return; }
			ids.push(pid);
			writeIds(ids);
			if (m.title || m.thumb || m.msrp) saveMeta(pid, m);
			syncUi();
			UI.toast(`Added ${m.title || 'vehicle'} to comparison (${ids.length}/${MAX}).`, 'success');
			if (root) { syncUrl(ids); loadMatrix(ids); }
		}

		function removeVehicle(id) {
			const next = readIds().filter((n) => n !== parseInt(id, 10));
			writeIds(next); syncUi();
			if (root) { syncUrl(next); loadMatrix(next); }
		}

		function clearAll() {
			writeIds([]); syncUi();
			if (root) { syncUrl([]); loadMatrix([]); }
		}

		let request = 0, differences = false;
		async function loadMatrix(targetIds) {
			if (!root) return;
			const ticket = ++request;
			root.setAttribute("aria-busy","false");
			const ids = UI.cleanIds(targetIds, MAX);
			if (!ids.length) {
				root.replaceChildren(h('div', { cls: 'apex-empty-state' }, [
					h('h2', { txt: 'Select 2 to 3 Vehicles to Compare' }),
					h('p', { txt: 'Pick models above or click Compare on any showroom card.', style: { margin: '0.75rem auto 1.5rem' } }),
					h('a', { href: UI.config.showroomUrl || '/showroom/', cls: 'apex-btn apex-btn--gold', txt: 'Browse Showroom' }),
				]));
				return;
			}
			root.setAttribute('aria-busy', 'true');
			root.replaceChildren(h('div', { cls: 'apex-alert', txt: 'Loading comparison specifications...' }));

			try {
				const res = await UI.apiFetch(`compare?ids=${ids.join(',')}`);
				if (ticket !== request) return;
				root.setAttribute('aria-busy', 'false');
				if (!res.ok || !res.data || !Array.isArray(res.data.vehicles)) throw new Error('Compare error');
				const { vehicles, invalid_ids: bad = [], highlights = {} } = res.data;
				if (bad.length) syncUrl(writeIds(vehicles.map(v => v.id)));
				vehicles.forEach((v) => saveMeta(v.id, { title: v.title, thumb: v.thumbnail && v.thumbnail.url, msrp: v.msrp && v.msrp.formatted }));
				syncUi();
				if (!vehicles.length) { loadMatrix([]); return; }

				const isBest = (k, id) => Array.isArray(highlights[k]) && highlights[k].includes(id);
				const theadRow = h('tr', {}, [h('th', { scope: 'col', txt: 'Vehicle' })]);
				vehicles.forEach((v) => {
					const rm = h('button', { type: 'button', cls: 'apex-btn apex-btn--ghost apex-btn--sm', txt: 'Remove' });
					on(rm, 'click', () => removeVehicle(v.id));
					theadRow.appendChild(h('th', { scope: 'col' }, [h('div', { cls: 'apex-compare-col-head' }, [
						h('a', { href: v.permalink || '#' }, [h('img', { cls: 'apex-compare-col-head__img', src: (v.thumbnail && v.thumbnail.url) || UI.config.placeholderImg || '', alt: (v.thumbnail && v.thumbnail.alt) || v.title || '' })]),
						h('span', { cls: 'apex-eyebrow', txt: v.brand || '' }),
						h('h3', { style: { fontSize: '1.05rem', margin: '0' } }, [h('a', { href: v.permalink || '#', txt: v.title || '' })]), rm,
					])]));
				});

				const single = vehicles.length === 1;
				const D = '\u2014';
				const spec = (k, fmt) => (v) => (v.specs && v.specs[k] ? fmt(v.specs[k]) : D);
				const rows = [
					['Brand', (v) => v.brand || D],
					['Category', (v) => (v.category && v.category.name) || D],
					['Model Year', (v) => (v.model_year ? String(v.model_year) : D), null, true],
					['MSRP (USD)', (v) => (v.msrp && v.msrp.formatted) || D, 'msrp_min', true],
					['Reservation Deposit', (v) => (v.deposit && v.deposit.formatted) || D, null, true],
					['Engine', spec('engine', String)],
					['Horsepower', spec('horsepower', (x) => `${x} HP`), 'horsepower', true],
					['Torque', spec('torque', (x) => `${x} Nm`), 'torque', true],
					['0\u2013100 km/h', spec('zero_to_hundred', (x) => `${x} s`), 'zero_to_hundred', true],
					['Top Speed', spec('top_speed', (x) => `${x} km/h`), 'top_speed', true],
					['Transmission', spec('transmission', String)],
					['Drivetrain', spec('drivetrain', String)],
					['Curb Weight', spec('curb_weight', (x) => `${Number(x).toLocaleString('en-US')} kg`), 'curb_weight', true],
					['Fuel Type', (v) => (v.fuel && v.fuel.name) || D],
				];
				const tbody = h('tbody');
				rows.forEach(([lbl, fn, bestKey, num]) => {
					const tr = h('tr', {}, [h('th', { scope: 'row', txt: lbl })]);
					vehicles.forEach((v) => {
						const val = fn(v);
						const win = bestKey ? isBest(bestKey, v.id) : false;
						tr.appendChild(h('td', { cls: [num ? 'apex-num' : '', win ? 'is-best' : ''].filter(Boolean).join(' '), txt: val }));
					});
					if (new Set(vehicles.map(fn)).size === 1) tr.dataset.same = '1';
					tbody.appendChild(tr);
				});

				const act = h('tr', {}, [h('td', { txt: 'Actions' })]);
				vehicles.forEach((v) => act.appendChild(h('td', {}, [h('div', { style: { display: 'flex', flexDirection: 'column', gap: '0.5rem' } }, [
					h('a', { href: v.permalink || '#', cls: 'apex-btn apex-btn--primary apex-btn--sm', txt: 'Configure & Reserve' }),
					h('button', { type: 'button', cls: 'apex-btn apex-btn--outline apex-btn--sm', txt: 'Book VIP Viewing', dataset: { apexVipTrigger: '1', productId: v.id, productTitle: v.title || '', variationId: '0' } }),
				])])));
				tbody.appendChild(act);

				root.replaceChildren(h('div', { cls: 'apex-compare-wrap', tabindex: '0', role: 'region', 'aria-label': 'Vehicle specifications' }, [h('table', { cls: 'apex-compare-table' }, [h('thead', {}, [theadRow]), tbody])]));
				if (!single) {
					const toggle = h('input', { type: 'checkbox' });
					const apply = () => {
						differences = toggle.checked;
						$$('tr[data-same]', tbody).forEach(row => { row.hidden = differences; });
					};
					toggle.checked = differences;
					on(toggle, 'change', apply);
					apply();
					const copy = h('button', { type:'button', cls:'apex-btn apex-btn--outline apex-btn--sm', txt:'Copy link' });
					on(copy, 'click', async () => {
						const url = new URL(UI.config.compareUrl || location.pathname, location.href);
						url.searchParams.set('ids', vehicles.map(v => v.id).join(','));
						try {
							await navigator.clipboard.writeText(url.href);
							UI.toast('Comparison link copied.', 'success');
						} catch {
							window.prompt('Copy comparison link', url.href);
						}
					});
					root.prepend(h('div', { cls:'apex-compare-tools' }, [
						h('label', {}, [toggle, ' Show differences only']), copy
					]));
				}
				if (single) {
					root.appendChild(h('div', { cls: 'apex-compare-add-slot' }, [
						h('strong', { txt: '+ Select a 2nd Vehicle' }),
						h('span', { txt: ' Add another model to unlock best-in-class highlights. ' }),
						h('a', { href: UI.config.showroomUrl || '/showroom/', cls: 'apex-btn apex-btn--outline apex-btn--sm', txt: 'Browse Showroom' }),
					]));
				}
			} catch (_) {
				if (ticket !== request) return;
				root.setAttribute('aria-busy', 'false');
				root.replaceChildren(h('div', { cls: 'apex-alert apex-alert--danger', role: 'alert', txt: 'Unable to load comparison specifications right now.' }));
			}
		}

		on(document, 'click', (e) => {
			const b = e.target instanceof Element ? e.target.closest('[data-apex-compare-toggle]') : null;
			if (!b) return;
			e.preventDefault();
			const pid = parseInt(b.getAttribute('data-product-id') || '0', 10);
			if (pid <= 0) return;
			if (readIds().includes(pid)) { removeVehicle(pid); UI.toast('Removed vehicle from comparison.', 'info'); }
			else addVehicle(pid, { title: b.getAttribute('data-product-title') || '', thumb: b.getAttribute('data-product-thumb') || '', msrp: b.getAttribute('data-product-msrp') || '' });
		});

		$$('[data-apex-compare-clear]').forEach((b) => on(b, 'click', clearAll));
		if (addBtn && picker) {
			on(addBtn, 'click', () => {
				const opt = picker.options[picker.selectedIndex];
				const pid = parseInt(picker.value || '0', 10);
				if (pid > 0) { addVehicle(pid, { title: opt ? opt.textContent.trim() : '' }); picker.value = ''; }
			});
		}

		on(window, 'apex:cards-rendered', syncUi);

		if (root) {
			const query = new URLSearchParams(location.search);
			if (query.has('ids')) writeIds(query.get('ids').split(','));
			loadMatrix(readIds());
		}
		syncUi();
	});
})();
