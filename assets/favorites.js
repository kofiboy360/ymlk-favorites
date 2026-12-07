/* YMLK Favorites — developed by YMLK Technologies */
(function () {
	'use strict';
	var C = window.YMLKFav || {};
	var KEY = 'ymlk_favs_v1';
	var CARD = 'li.product, .uael-woo-product-wrapper, .ht-product, .woolentor-product-item, .wc-block-grid__product, .wc-block-product';
	var HEART = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 20.5s-7.2-4.4-9.3-8.9C1.3 8.4 3.3 4.8 6.9 4.8c2 0 3.4 1 4.2 2.4.8-1.4 2.2-2.4 4.2-2.4 3.6 0 5.6 3.6 4.2 6.8-2.1 4.5-7.5 8.9-7.5 8.9z"/></svg>';
	var T = C.i18n || {};

	/* ---------- storage ---------- */
	function read() {
		try {
			var d = JSON.parse(localStorage.getItem(KEY) || '{}');
			return d && Array.isArray(d.ids) ? d : { ids: [], u: '' };
		} catch (e) { return { ids: [], u: '' }; }
	}
	function write() {
		try { localStorage.setItem(KEY, JSON.stringify({ ids: ids, u: C.u || '' })); } catch (e) {}
	}
	var st = read();
	// A logged-in customer's list stays private once they log out (shared computers).
	if (!C.loggedIn && st.u) { st = { ids: [], u: '' }; }
	if (C.loggedIn && st.u && st.u !== C.u) { st = { ids: [], u: C.u }; }
	var ids = st.ids.map(Number).filter(Boolean);
	write();

	function has(id) { return ids.indexOf(+id) > -1; }

	function post(action, data) {
		var fd = new FormData();
		fd.append('action', action);
		Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); });
	}

	var saveTimer;
	function persist() {
		write();
		refresh();
		if (C.loggedIn) {
			clearTimeout(saveTimer);
			saveTimer = setTimeout(function () { post('ymlk_fav_save', { nonce: C.nonce, ids: ids.join(',') }); }, 400);
		}
	}

	function toggle(id) {
		id = +id;
		var i = ids.indexOf(id), on = i === -1;
		if (on) { ids.unshift(id); if (ids.length > C.max) { ids.length = C.max; } } else { ids.splice(i, 1); }
		persist();
		toast(on ? T.added : T.removed, on);
		return on;
	}

	/* ---------- UI ---------- */
	function refresh() {
		document.querySelectorAll('[data-yfav]').forEach(function (b) {
			var on = has(b.getAttribute('data-yfav'));
			b.classList.toggle('is-on', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
			b.setAttribute('aria-label', on ? T.remove : T.add);
			b.setAttribute('title', on ? T.remove : T.add);
			var t = b.querySelector('.yfav-single-text');
			if (t) { t.textContent = on ? T.saved : T.add; }
		});
		document.querySelectorAll('.yfav-count').forEach(function (c) {
			c.textContent = ids.length;
			if (ids.length && +C.showCount) { c.removeAttribute('hidden'); } else { c.setAttribute('hidden', ''); }
		});
	}

	var toastEl, toastTimer;
	function toast(msg, withLink) {
		if (!toastEl) {
			toastEl = document.createElement('div');
			toastEl.className = 'yfav-toast';
			toastEl.setAttribute('role', 'status');
			document.body.appendChild(toastEl);
		}
		toastEl.innerHTML = '<span>' + msg + '</span>' + (withLink ? ' <a href="' + C.pageUrl + '">' + T.view + '</a>' : '');
		toastEl.classList.add('show');
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { toastEl.classList.remove('show'); }, 2600);
	}

	function productId(card) {
		var b = card.querySelector('[data-product_id]');
		if (b) { return b.getAttribute('data-product_id'); }
		var m = (card.className || '').match(/(?:^|\s)post-(\d+)/);
		return m ? m[1] : null;
	}

	function injectHearts(root) {
		(root || document).querySelectorAll(CARD).forEach(function (card) {
			if (card.querySelector('.yfav-heart') || card.closest('.yfav-page')) { return; }
			if (card.parentElement && card.parentElement.closest(CARD)) { return; } // only the outer card
			var id = productId(card);
			if (!id) { return; }
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'yfav-heart';
			b.setAttribute('data-yfav', id);
			b.innerHTML = HEART;
			card.classList.add('yfav-host');
			card.appendChild(b);
		});
	}

	function headerIcon() {
		if (!C.headerIcon) { return; }
		document.querySelectorAll('.ast-header-account-wrap').forEach(function (acc) {
			var item = acc.closest('.ast-builder-layout-element') || acc;
			if (item.nextElementSibling && item.nextElementSibling.classList.contains('yfav-header-wrap')) { return; }
			var w = document.createElement('div');
			w.className = 'ast-builder-layout-element site-header-focus-item yfav-header-wrap';
			w.innerHTML = '<a class="yfav-header" href="' + C.pageUrl + '" aria-label="' + C.label + '" title="' + C.label + '">' + HEART + '<span class="yfav-count" hidden>0</span></a>';
			item.parentNode.insertBefore(w, item.nextSibling);
		});
	}

	/* ---------- favourites page ---------- */
	function emptyHtml() {
		return '<div class="yfav-empty">' + HEART + '<h3>Your ' + C.label.toLowerCase() + ' list is empty</h3>' +
			'<p>Tap the heart on any product to save it here for later.</p>' +
			'<a class="button yfav-shop" href="' + C.shopUrl + '">Start shopping</a></div>';
	}
	function guestNote() {
		return '<div class="yfav-note">Your ' + C.label.toLowerCase() + ' are saved on this device. ' +
			'<a href="' + C.accountUrl + '">Log in or create an account</a> to keep them on all your devices.</div>';
	}
	function renderPage() {
		var el = document.querySelector('[data-yfav-page]');
		if (!el) { return; }
		if (!ids.length) { el.innerHTML = emptyHtml(); return; }
		post('ymlk_fav_products', { ids: ids.join(',') }).then(function (r) {
			var items = (r && r.success && r.data.items) || [];
			var map = {};
			items.forEach(function (x) { map[x.id] = x.html; });
			var valid = ids.filter(function (i) { return map[i]; });
			if (valid.length !== ids.length) { ids = valid; persist(); }
			if (!valid.length) { el.innerHTML = emptyHtml(); return; }
			el.innerHTML = (C.loggedIn ? '' : guestNote()) +
				'<div class="yfav-head"><strong>' + valid.length + '</strong> saved item' + (valid.length === 1 ? '' : 's') + '</div>' +
				'<div class="yfav-list">' + valid.map(function (i) { return map[i]; }).join('') + '</div>';
		}).catch(function () {
			el.innerHTML = '<div class="yfav-empty"><p>Sorry, your list could not be loaded. Please refresh the page.</p></div>';
		});
	}

	/* ---------- events ---------- */
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-yfav]');
		if (b) {
			e.preventDefault();
			e.stopPropagation();
			var on = toggle(b.getAttribute('data-yfav'));
			b.classList.remove('pop');
			void b.offsetWidth;
			if (on) { b.classList.add('pop'); }
			return;
		}
		var r = e.target.closest('[data-yfav-remove]');
		if (r) {
			e.preventDefault();
			var id = +r.getAttribute('data-yfav-remove');
			if (has(id)) { toggle(id); }
			var row = r.closest('.yfav-item');
			if (row) { row.remove(); }
			if (!ids.length) { renderPage(); } else {
				var head = document.querySelector('.yfav-head strong');
				if (head) { head.textContent = document.querySelectorAll('.yfav-item').length; }
			}
		}
	}, true);

	// Items added to the cart from the favourites page: open the side cart (Modern Cart and similar) like elsewhere.
	if (window.jQuery) {
		window.jQuery(document.body).on('added_to_cart', function (ev, frags, hash, btn) {
			if (!btn || !btn.closest || !btn.closest('.yfav-page').length) { return; }
			setTimeout(function () {
				var open = document.querySelector('.moderncart-modal.moderncart-show, .moderncart-plugin.moderncart-show, .xoo-wsc-cart-active, body.xoo-wsc-cart-active');
				if (open) { return; }
				var t = document.querySelector('.moderncart-floating-cart-button, .xoo-wsc-basket, .wpc-floating-cart-trigger');
				if (t) { t.click(); }
			}, 500);
		});
	}

	// Another tab changed the list.
	window.addEventListener('storage', function (e) {
		if (e.key === KEY) { ids = read().ids.map(Number).filter(Boolean); refresh(); }
	});

	function scan() { injectHearts(); headerIcon(); refresh(); }

	var moTimer;
	function watch() {
		if (!window.MutationObserver) { return; }
		new MutationObserver(function () {
			clearTimeout(moTimer);
			moTimer = setTimeout(scan, 250);
		}).observe(document.body, { childList: true, subtree: true });
	}

	function init() {
		scan();
		watch();
		if (C.loggedIn) {
			post('ymlk_fav_get', { nonce: C.nonce }).then(function (r) {
				var server = (r && r.success && r.data.ids) || [];
				var merged = server.map(Number);
				ids.forEach(function (i) { if (merged.indexOf(i) < 0) { merged.push(i); } });
				var changed = merged.length !== server.length;
				ids = merged;
				write();
				refresh();
				renderPage();
				if (changed) { post('ymlk_fav_save', { nonce: C.nonce, ids: ids.join(',') }); }
			}).catch(renderPage);
		} else {
			renderPage();
		}
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();