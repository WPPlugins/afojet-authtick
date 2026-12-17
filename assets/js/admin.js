/* Afojet AuthTick — admin screens. */
(function () {
	'use strict';

	var cfg = window.AFWAAdmin || {};
	var t = cfg.i18n || {};

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

	function post(action, form) {
		var body = new FormData(form);
		body.append('action', action);
		body.append('nonce', cfg.nonce);
		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body }).then(function (r) { return r.json(); });
	}

	function busy(btn, on) {
		if (!btn) { return; }
		btn.disabled = on;
		btn.classList.toggle('is-busy', on);
	}

	/* Copy shortcode */
	$$('[data-afwa-copy]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var text = btn.getAttribute('data-afwa-copy');
			var done = function () {
				var code = $('code', btn);
				var old = code.textContent;
				code.textContent = t.copied || 'Copied!';
				setTimeout(function () { code.textContent = old; }, 1400);
			};
			if (navigator.clipboard) { navigator.clipboard.writeText(text).then(done, done); } else { done(); }
		});
	});

	/* Secret fields: clear the mask on focus so a new value can be pasted */
	$$('[data-afwa-secret]').forEach(function (token) {
		token.addEventListener('focus', function () {
			if (token.value.indexOf('••••') !== -1) { token.dataset.mask = token.value; token.value = ''; }
		});
		token.addEventListener('blur', function () {
			if (!token.value && token.dataset.mask) { token.value = token.dataset.mask; }
		});
	});

	/* Connect tab: show sections for the chosen channel mode and provider */
	function syncConnect() {
		var mode = $('[data-afwa-mode]:checked');
		var prov = $('[data-afwa-provider]:checked');
		var m = mode ? mode.value : 'whatsapp';
		$$('[data-afwa-show-for]').forEach(function (el) {
			var ok = el.getAttribute('data-afwa-show-for').split(' ').indexOf(m) !== -1;
			if (ok && el.hasAttribute('data-afwa-provider-panel')) {
				ok = prov && el.getAttribute('data-afwa-provider-panel') === prov.value;
			}
			el.hidden = !ok;
		});
	}
	$$('[data-afwa-mode], [data-afwa-provider]').forEach(function (r) { r.addEventListener('change', syncConnect); });
	if ($('[data-afwa-mode]')) { syncConnect(); }

	/* Send test: label and placeholder follow the channel */
	var testVia = $('[data-afwa-test-via]');
	if (testVia) {
		var syncVia = function () {
			$$('[data-afwa-test-label]').forEach(function (l) { l.hidden = l.getAttribute('data-afwa-test-label') !== testVia.value; });
			var input = $('#afwa-test-phone');
			input.type = testVia.value === 'email' ? 'email' : 'tel';
			input.placeholder = testVia.value === 'email' ? 'you@example.com' : '+91 98765 43210';
		};
		testVia.addEventListener('change', syncVia);
		syncVia();
	}

	/* Docs accordion */
	$$('.afwa-docs .accordion-header').forEach(function (h) {
		h.setAttribute('role', 'button');
		h.setAttribute('tabindex', '0');
		h.setAttribute('aria-expanded', 'false');
		var toggle = function () {
			var open = !h.classList.contains('active');
			h.classList.toggle('active', open);
			h.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (h.nextElementSibling) { h.nextElementSibling.style.display = open ? 'block' : 'none'; }
		};
		h.addEventListener('click', toggle);
		h.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); } });
	});

	/* Appearance: live preview */
	var stage = $('[data-afwa-preview-stage]');
	if (stage) {
		var card = function () { return $('.afwa', stage); };

		$$('[data-afwa-var]').forEach(function (input) {
			var apply = function () {
				var c = card();
				if (!c) { return; }
				c.style.setProperty(input.getAttribute('data-afwa-var'), input.value + (input.getAttribute('data-unit') || ''));
				var code = input.parentNode.querySelector('code');
				if (code) { code.textContent = input.value; }
				if (input.type === 'range') { var out = $('[data-afwa-radius-out]'); if (out) { out.textContent = input.value + 'px'; } }
			};
			input.addEventListener('input', apply);
			apply();
		});

		$$('[data-afwa-preset]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var vals = btn.getAttribute('data-afwa-preset').split(',');
				var order = ['afojet_whatsapp_primary_color', 'afojet_whatsapp_secondary_color', 'afojet_whatsapp_hover_color', 'afojet_whatsapp_background_color'];
				order.forEach(function (name, i) {
					var el = $('input[name="' + name + '"]');
					if (el) { el.value = vals[i]; el.dispatchEvent(new Event('input')); }
				});
			});
		});

		$$('[data-afwa-layout]').forEach(function (radio) {
			radio.addEventListener('change', function () {
				var c = card();
				if (!c || !radio.checked) { return; }
				c.classList.toggle('afwa--split', radio.value === 'split');
				c.classList.toggle('afwa--compact', radio.value === 'compact');
				var brand = $('.afwa-brand', c);
				if (brand) { brand.hidden = radio.value !== 'split'; }
			});
		});

		$$('[data-afwa-text]').forEach(function (input) {
			var target = function () { return $(input.getAttribute('data-afwa-text'), stage); };
			var original = target() ? target().textContent : '';
			input.addEventListener('input', function () {
				var el = target();
				if (el) { el.textContent = input.value || original; }
			});
		});
	}

	/* Send test */
	var testForm = $('[data-afwa-test]');
	if (testForm) {
		testForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var btn = $('button[type="submit"]', testForm);
			var box = $('[data-afwa-test-result]');
			busy(btn, true);
			box.hidden = false;
			box.className = 'afwa-result';
			$('.afwa-result__status', box).textContent = t.sending;
			$('.afwa-console', box).textContent = '';
			post('afwa_admin_test', testForm).then(function (res) {
				busy(btn, false);
				box.classList.add(res.success ? 'is-ok' : 'is-bad');
				$('.afwa-result__status', box).textContent = (res.data && res.data.message) || '';
				$('.afwa-console', box).textContent = (res.data && res.data.response) || '';
			}).catch(function () {
				busy(btn, false);
				box.classList.add('is-bad');
				$('.afwa-result__status', box).textContent = t.network;
			});
		});
	}

})();
