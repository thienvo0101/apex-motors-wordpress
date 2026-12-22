// Apex Motors — Wishlist Controller & Guest-to-Account Auto-Merge
(function () {
	'use strict';

	const UI = window.ApexUI;
	if (!UI) return;

	const { $, $$, on } = UI;
	const GUEST_KEY = 'apex_guest_wishlist';
	const MAX = 50;
	const readGuest = () => UI.cleanIds(UI.readJson(GUEST_KEY, []), MAX);
	const writeGuest = (ids) => { const c = UI.cleanIds(ids, MAX); UI.writeJson(GUEST_KEY, c); return c; };

	on(document, 'DOMContentLoaded', () => {
		const loggedIn = Boolean(UI.config.isLoggedIn);
		let saved = new Set(loggedIn ? UI.cleanIds(UI.config.wishlistIds, MAX) : readGuest());
		const busy = new Set();

		function syncUi() {
			const cnt = saved.size;
			$$('[data-apex-wishlist-count]').forEach((el) => { el.textContent = String(cnt); el.toggleAttribute('hidden', !cnt); });
			$$('[data-apex-wishlist-toggle]').forEach((b) => {
				const active = saved.has(parseInt(b.getAttribute('data-product-id') || '0', 10));
				b.setAttribute('aria-pressed', active ? 'true' : 'false');
				b.classList.toggle('is-active', active);
				const u = $('svg use', b);
				if (u && /^#icon-heart/.test(u.getAttribute('href') || '')) u.setAttribute('href', active ? '#icon-heart-filled' : '#icon-heart');
			});
		}

		function dropCard(pid) {
			const card = $(`[data-apex-wishlist-card="${pid}"]`);
			if (card) card.remove();
			const grid = $('[data-apex-wishlist-grid]');
			const empty = $('[data-apex-wishlist-empty]');
			if (grid && !$('[data-apex-wishlist-card]', grid)) { grid.setAttribute('hidden', ''); if (empty) empty.removeAttribute('hidden'); }
		}

		async function mergeOnLogin() {
			if (!loggedIn) return;
			const g = readGuest();
			if (!g.length) return;
			try {
				const res = await UI.apiFetch('wishlist/toggle', { method: 'POST', body: { action: 'merge', product_ids: g } });
				if (res.ok && res.data && Array.isArray(res.data.ids)) {
					saved = new Set(UI.cleanIds(res.data.ids, MAX));
					try { localStorage.removeItem(GUEST_KEY); } catch (_) {}
					syncUi();
					if (Number(res.data.added_count || 0) > 0) UI.toast(`Synced ${res.data.added_count} saved vehicle${res.data.added_count === 1 ? '' : 's'} to your account.`, 'success');
				}
			} catch (_) {}
		}

		async function toggle(pid, btn) {
			if (pid <= 0 || busy.has(pid)) return;
			const was = saved.has(pid);
			const rmCard = btn.getAttribute('data-wishlist-remove-card') === '1';

			if (!loggedIn) {
				if (was) { saved.delete(pid); writeGuest(Array.from(saved)); syncUi(); UI.toast('Removed from wishlist.', 'info'); }
				else if (saved.size >= MAX) UI.toast('Wishlist limit reached (max 50).', 'warning');
				else { saved.add(pid); writeGuest(Array.from(saved)); syncUi(); UI.toast('Saved to wishlist. Sign in anytime to sync.', 'success'); }
				return;
			}

			busy.add(pid);
			was ? saved.delete(pid) : saved.add(pid);
			syncUi();

			try {
				const res = await UI.apiFetch('wishlist/toggle', { method: 'POST', body: { product_id: pid } });
				if (!res.ok || !res.data || !Array.isArray(res.data.ids)) throw new Error((res.data && res.data.message) || 'Could not update wishlist.');
				saved = new Set(UI.cleanIds(res.data.ids, MAX));
				syncUi();
				if (res.data.action === 'removed') { if (rmCard) dropCard(pid); UI.toast('Removed from your saved wishlist.', 'info'); }
				else UI.toast('Saved to your account wishlist.', 'success');
			} catch (err) {
				was ? saved.add(pid) : saved.delete(pid);
				syncUi();
				UI.toast((err && err.message) || 'Unable to update wishlist.', 'error');
			} finally {
				busy.delete(pid);
			}
		}

		on(document, 'click', (e) => {
			const b = e.target instanceof Element ? e.target.closest('[data-apex-wishlist-toggle]') : null;
			if (!b) return;
			e.preventDefault();
			toggle(parseInt(b.getAttribute('data-product-id') || '0', 10), b);
		});

		on(window, 'apex:cards-rendered', syncUi);
		syncUi();
		mergeOnLogin();
	});
})();
