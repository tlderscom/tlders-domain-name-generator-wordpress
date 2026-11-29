/* TLDers Domain Name Generator front end. */
(function (T) {
	'use strict';
	var cfg = window.TLDersNameGen || { i18n: {}, registerText: 'Register' };
	var t = cfg.i18n;
	var esc = T.esc;

	function chip(d) {
		var state = d.available === true ? 'free' : d.available === false ? 'taken' : 'unknown';
		var label = state === 'free' ? t.available : state === 'taken' ? t.taken : t.unknown;
		var html = '<span class="tlders-namegen__chip is-' + state + '" data-domain="' + esc(d.domain) + '">';
		if (state === 'unknown') {
			html += '<button type="button" class="tlders-namegen__check">' + esc(d.domain) + ' · ' + esc(label) + '</button>';
		} else {
			html += '<span class="tlders-namegen__domain">' + esc(d.domain) + '</span> <small>' + esc(label) + '</small>';
		}
		if (d.registrars && d.registrars.length) {
			// Several registrars to compare (TLDers Pro).
			html += ' ' + d.registrars.map(function (r) {
				return '<a class="tlders-namegen__register" href="' + esc(r.url) + '" target="_blank" rel="sponsored nofollow noopener">' + esc(r.label) + '</a>';
			}).join(' ');
		} else if (d.register) {
			html += ' <a class="tlders-namegen__register" href="' + esc(d.register) + '" target="_blank" rel="sponsored nofollow noopener">' + esc(cfg.registerText) + '</a>';
		}
		return html + '</span>';
	}

	function render(data) {
		var html = '';
		if (data.notice) html += '<p class="tlders-namegen__notice">' + esc(data.notice) + '</p>';
		html += '<label class="tlders-namegen__filter"><input type="checkbox" class="tlders-namegen__only"> ' + esc(t.onlyFree) + '</label>';
		html += '<p class="tlders-namegen__none" hidden>' + esc(t.noneFree) + '</p><ul class="tlders-namegen__list">';
		data.results.forEach(function (r) {
			html += '<li class="tlders-namegen__item">' +
				'<div class="tlders-namegen__name">' + esc(r.name) + (r.ai ? ' <span class="tlders-namegen__ai">' + esc(t.aiBadge) + '</span>' : '') + '</div>' +
				(r.reason ? '<div class="tlders-namegen__reason">' + esc(r.reason) + '</div>' : '') +
				'<div class="tlders-namegen__chips">' + r.domains.map(chip).join('') + '</div></li>';
		});
		return html + '</ul>';
	}

	function applyFilter(out) {
		var only = out.querySelector('.tlders-namegen__only');
		if (!only) return;
		var any = false;
		out.querySelectorAll('.tlders-namegen__item').forEach(function (li) {
			var free = !!li.querySelector('.is-free');
			li.hidden = only.checked && !free;
			if (free) any = true;
		});
		out.querySelector('.tlders-namegen__none').hidden = !(only.checked && !any);
	}

	document.querySelectorAll('.tlders-namegen').forEach(function (root) {
		var form = root.querySelector('form');
		var out = root.querySelector('.tlders-tool__results');

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var tlds = Array.prototype.map.call(form.querySelectorAll('input[name=tld]:checked'), function (c) { return c.value; });
			var btn = form.querySelector('[type=submit]');
			btn.disabled = true;
			out.setAttribute('aria-busy', 'true');
			out.innerHTML = '<p class="tlders-loading">' + esc(T.i18n.loading) + '</p>';
			T.api('names', { q: form.q.value, style: form.style.value, tlds: tlds.join(',') })
				.then(function (data) { out.innerHTML = render(data); applyFilter(out); root.dispatchEvent(new CustomEvent('tlders:names', { bubbles: true, detail: data })); })
				.catch(function (err) { out.innerHTML = '<p class="tlders-error" role="alert">' + esc(err.message) + '</p>'; })
				.finally(function () { btn.disabled = false; out.removeAttribute('aria-busy'); });
		});

		out.addEventListener('change', function (e) {
			if (e.target.classList.contains('tlders-namegen__only')) applyFilter(out);
		});

		// Check a domain on demand (and any other unchecked domains of the same name, up to 10).
		out.addEventListener('click', function (e) {
			var btn = e.target.closest('.tlders-namegen__check');
			if (!btn) return;
			var item = btn.closest('.tlders-namegen__item');
			var chips = Array.prototype.slice.call(item.querySelectorAll('.is-unknown')).slice(0, 10);
			chips.forEach(function (c) { var b = c.querySelector('button'); if (b) { b.disabled = true; b.textContent = c.getAttribute('data-domain') + ' · ' + t.checking; } });
			T.api('names/check', { domains: chips.map(function (c) { return c.getAttribute('data-domain'); }).join(',') })
				.then(function (data) {
					data.results.forEach(function (d) {
						var old = item.querySelector('[data-domain="' + CSS.escape(d.domain) + '"]');
						if (old) old.outerHTML = chip(d);
					});
					applyFilter(out);
					root.dispatchEvent(new CustomEvent('tlders:names', { bubbles: true, detail: data }));
				})
				.catch(function () {
					chips.forEach(function (c) { var b = c.querySelector('button'); if (b) { b.disabled = false; b.textContent = c.getAttribute('data-domain') + ' · ' + t.unknown; } });
				});
		});
	});
})(window.TLDers);
