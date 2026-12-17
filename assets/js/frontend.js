/* Afojet AuthTick — storefront behaviour (no jQuery). */
(function () {
	'use strict';

	var cfg = window.AFWA || {};
	var t = cfg.i18n || {};

	function fmt(str, val) {
		return String(str || '').replace('%s', val);
	}

	/* ---------- AJAX with automatic nonce refresh (for cached pages) ---------- */
	function post(data, retried) {
		var body = new FormData();
		Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
		body.append('nonce', cfg.nonce || '');

		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json().catch(function () { return { success: false, data: {} }; }); })
			.then(function (res) {
				if (!res.success && res.data && res.data.code === 'bad_nonce' && !retried) {
					var fd = new FormData();
					fd.append('action', 'afwa_refresh_nonce');
					return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
						.then(function (r) { return r.json(); })
						.then(function (n) {
							if (n && n.success) { cfg.nonce = n.data.nonce; }
							return post(data, true);
						});
				}
				return res;
			});
	}

	/* ---------- Phone input (intl-tel-input when available) ---------- */
	function phoneField(input) {
		var iti = null;
		if (window.intlTelInput) {
			try {
				iti = window.intlTelInput(input, {
					initialCountry: cfg.country || 'in',
					separateDialCode: true,
					countryOrder: [cfg.country || 'in'],
					loadUtils: function () { return import(cfg.utilsUrl); }
				});
			} catch (e) { iti = null; }
		}
		return {
			number: function () {
				var n = iti ? iti.getNumber() : input.value;
				if (iti && (!n || n === '+' + (iti.getSelectedCountryData().dialCode || ''))) {
					// utils not loaded yet: build it from dial code + typed digits.
					var dial = (iti.getSelectedCountryData() || {}).dialCode || '';
					n = dial + input.value.replace(/^0+/, '');
				}
				return String(n || '').replace(/\D+/g, '');
			},
			pretty: function () {
				return iti ? '+' + this.number() : input.value;
			},
			input: input
		};
	}

	/* ---------- OTP boxes ---------- */
	function otpBoxes(wrap) {
		var boxes = Array.prototype.slice.call(wrap.querySelectorAll('.afwa-otp__box'));

		function fill(str, from) {
			var digits = String(str).replace(/\D+/g, '').split('');
			var i = from || 0;
			digits.forEach(function (d) { if (boxes[i]) { boxes[i].value = d; i++; } });
			(boxes[Math.min(i, boxes.length - 1)] || boxes[0]).focus();
			maybeSubmit();
		}

		function maybeSubmit() {
			if (value().length === boxes.length) {
				var form = wrap.closest('form');
				if (form && form.requestSubmit) { form.requestSubmit(); }
			}
		}

		boxes.forEach(function (box, i) {
			box.addEventListener('input', function () {
				wrap.classList.remove('is-error');
				var v = box.value.replace(/\D+/g, '');
				if (v.length > 1) { box.value = ''; fill(v, i); return; } // autofill of the whole code
				box.value = v;
				if (v && boxes[i + 1]) { boxes[i + 1].focus(); }
				maybeSubmit();
			});
			box.addEventListener('keydown', function (e) {
				if (e.key === 'Backspace' && !box.value && boxes[i - 1]) { boxes[i - 1].focus(); boxes[i - 1].value = ''; e.preventDefault(); }
				if (e.key === 'ArrowLeft' && boxes[i - 1]) { boxes[i - 1].focus(); e.preventDefault(); }
				if (e.key === 'ArrowRight' && boxes[i + 1]) { boxes[i + 1].focus(); e.preventDefault(); }
			});
			box.addEventListener('paste', function (e) {
				var text = (e.clipboardData || window.clipboardData).getData('text');
				if (text) { e.preventDefault(); fill(text, 0); }
			});
			box.addEventListener('focus', function () { box.select(); });
		});

		function value() { return boxes.map(function (b) { return b.value; }).join(''); }

		return {
			value: value,
			clear: function () { boxes.forEach(function (b) { b.value = ''; }); },
			focus: function () { boxes[0].focus(); },
			error: function () { wrap.classList.remove('is-error'); void wrap.offsetWidth; wrap.classList.add('is-error'); }
		};
	}

	/* ---------- One flow (login or register) ---------- */
	function flow(form, root) {
		var mode = form.getAttribute('data-afwa-flow');
		var preview = root.hasAttribute('data-afwa-preview');
		var steps = {};
		Array.prototype.forEach.call(form.querySelectorAll('[data-step]'), function (s) { steps[s.getAttribute('data-step')] = s; });
		var alertBox = form.querySelector('.afwa-alert');
		var phoneEl = form.querySelector('.afwa-phone');
		var phone = phoneEl ? phoneField(phoneEl) : null;
		var emailEl = form.querySelector('input[name="email"]');
		var via = form.getAttribute('data-afwa-via') || 'whatsapp';
		var otp = otpBoxes(form.querySelector('[data-afwa-otp]'));
		var resend = form.querySelector('[data-afwa-resend]');
		var timer = null;
		var current = 'phone';

		function show(name) {
			Object.keys(steps).forEach(function (k) { steps[k].hidden = k !== name; });
			current = name;
		}

		function alert(msg, type) {
			if (!msg) { alertBox.hidden = true; return; }
			alertBox.textContent = msg;
			alertBox.className = 'afwa-alert' + (type ? ' is-' + type : '');
			alertBox.hidden = false;
		}

		function busy(btn, on, label) {
			if (!btn) { return; }
			btn.disabled = on;
			btn.classList.toggle('is-loading', on);
			var span = btn.querySelector('span');
			if (span) {
				if (on) { btn.dataset.label = span.textContent; span.textContent = label; }
				else if (btn.dataset.label) { span.textContent = btn.dataset.label; }
			}
		}

		function countdown() {
			var left = parseInt(cfg.resendSeconds, 10) || 60;
			clearInterval(timer);
			resend.disabled = true;
			resend.textContent = fmt(t.resendIn, left);
			timer = setInterval(function () {
				left--;
				if (left <= 0) {
					clearInterval(timer);
					resend.disabled = false;
					resend.textContent = t.resend;
				} else {
					resend.textContent = fmt(t.resendIn, left);
				}
			}, 1000);
		}

		function setVia(v) {
			via = v;
			form.setAttribute('data-afwa-via', v);
			Array.prototype.forEach.call(form.querySelectorAll('[data-afwa-via-field]'), function (el) {
				el.hidden = el.getAttribute('data-afwa-via-field') !== v;
			});
			Array.prototype.forEach.call(form.querySelectorAll('[data-afwa-via-btn]'), function (b) {
				var on = b.getAttribute('data-afwa-via-btn') === v;
				b.classList.toggle('is-active', on);
				b.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			alert('');
		}
		Array.prototype.forEach.call(form.querySelectorAll('[data-afwa-via-btn]'), function (b) {
			b.addEventListener('click', function () { setVia(b.getAttribute('data-afwa-via-btn')); });
		});

		function visible(el) { return !el.closest('[hidden]'); }

		function fields() {
			var data = { mode: mode, via: via, phone: phone ? phone.number() : '' };
			['first_name', 'last_name', 'email'].forEach(function (n) {
				var el = form.querySelector('[name="' + n + '"]');
				if (el) { data[n] = el.value.trim(); }
			});
			return data;
		}

		function validatePhoneStep() {
			var ok = true;
			Array.prototype.forEach.call(steps.phone.querySelectorAll('input[required]'), function (el) {
				if (!visible(el)) { return; }
				var bad = !el.value.trim() || (el.type === 'email' && !/^\S+@\S+\.\S+$/.test(el.value));
				el.setAttribute('aria-invalid', bad ? 'true' : 'false');
				if (bad) { ok = false; }
			});
			if (!ok) { alert(t.required); return false; }
			if (via === 'email') {
				if (emailEl && !/^\S+@\S+\.\S+$/.test(emailEl.value.trim())) {
					emailEl.setAttribute('aria-invalid', 'true');
					alert(t.badEmail);
					return false;
				}
				// Optional phone on email sign-up: check only when typed.
				if (phone && visible(phone.input) && phone.input.value.trim() && phone.number().length < 8) {
					phone.input.setAttribute('aria-invalid', 'true');
					alert(t.badPhone);
					return false;
				}
				return true;
			}
			if (!phone || phone.number().length < 8) {
				if (phone) { phone.input.setAttribute('aria-invalid', 'true'); }
				alert(t.badPhone);
				return false;
			}
			return true;
		}

		function sendCode(btn) {
			if (!validatePhoneStep()) { return; }
			alert('');
			if (preview) { goCode(); return; }
			busy(btn, true, t.sending);
			post(Object.assign({ action: 'afwa_send_otp' }, fields()))
				.then(function (res) {
					busy(btn, false);
					if (res.success) { goCode(); }
					else { alert((res.data && res.data.message) || t.network); }
				})
				.catch(function () { busy(btn, false); alert(t.network); });
		}

		function goCode() {
			show('code');
			form.querySelector('[data-afwa-sentto]').textContent = via === 'email'
				? fmt(t.sentToEmail, emailEl ? emailEl.value.trim() : '')
				: fmt(t.sentTo, phone ? phone.pretty() : '');
			otp.clear();
			otp.focus();
			countdown();
		}

		function verify(btn) {
			var code = otp.value();
			if (code.length !== (parseInt(cfg.codeLength, 10) || 6)) { otp.error(); alert(t.badCode); return; }
			alert('');
			if (preview) { done('✓'); return; }
			busy(btn, true, t.verifying);
			var data = Object.assign({ action: 'afwa_verify_otp', otp: code, redirect: root.getAttribute('data-redirect') || window.location.href }, fields());
			post(data)
				.then(function (res) {
					if (res.success) {
						done(res.data.message);
						var to = res.data.redirect || window.location.href;
						setTimeout(function () {
							// Same page (e.g. My Account / checkout) → reload to show the logged-in view.
							if (to.split('#')[0] === window.location.href.split('#')[0]) { window.location.reload(); }
							else { window.location.href = to; }
						}, 900);
					} else {
						busy(btn, false);
						otp.error();
						alert((res.data && res.data.message) || t.network);
						if (res.data && (res.data.code === 'expired' || res.data.code === 'too_many_attempts')) {
							clearInterval(timer);
							resend.disabled = false;
							resend.textContent = t.resend;
						}
					}
				})
				.catch(function () { busy(btn, false); alert(t.network); });
		}

		function done(msg) {
			clearInterval(timer);
			form.querySelector('[data-afwa-done-text]').textContent = msg;
			show('done');
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var btn = steps[current] && steps[current].querySelector('.afwa-btn');
			if (current === 'phone') { sendCode(btn); }
			else if (current === 'code') { verify(btn); }
		});

		form.querySelector('[data-afwa-back]').addEventListener('click', function () {
			clearInterval(timer);
			alert('');
			show('phone');
			var first = via === 'email' ? emailEl : (phone && phone.input);
			if (first) { first.focus(); }
		});

		resend.addEventListener('click', function () {
			if (resend.disabled) { return; }
			if (preview) { countdown(); return; }
			resend.disabled = true;
			post(Object.assign({ action: 'afwa_send_otp' }, fields())).then(function (res) {
				if (res.success) { alert(res.data.message, 'success'); otp.clear(); otp.focus(); countdown(); }
				else { resend.disabled = false; alert((res.data && res.data.message) || t.network); }
			}).catch(function () { resend.disabled = false; alert(t.network); });
		});

		form.addEventListener('input', function (e) {
			if (e.target.getAttribute('aria-invalid') === 'true') { e.target.setAttribute('aria-invalid', 'false'); }
		});
	}

	/* ---------- Tabs ---------- */
	function tabs(root) {
		var list = root.querySelector('.afwa-tabs');
		if (!list) { return; }
		var btns = Array.prototype.slice.call(list.querySelectorAll('[data-afwa-tab]'));

		function select(btn, focus) {
			btns.forEach(function (b, i) {
				var on = b === btn;
				b.setAttribute('aria-selected', on ? 'true' : 'false');
				b.tabIndex = on ? 0 : -1;
				var panel = document.getElementById(b.getAttribute('aria-controls'));
				if (panel) { panel.hidden = !on; }
				if (on) { list.style.setProperty('--afwa-tab-index', i); }
			});
			if (focus) { btn.focus(); }
		}

		btns.forEach(function (btn, i) {
			btn.addEventListener('click', function () { select(btn); });
			btn.addEventListener('keydown', function (e) {
				var next = null;
				if (e.key === 'ArrowRight') { next = btns[(i + 1) % btns.length]; }
				if (e.key === 'ArrowLeft') { next = btns[(i - 1 + btns.length) % btns.length]; }
				if (next) { e.preventDefault(); select(next, true); }
			});
		});

		// "Create account" link inside a "not registered" message.
		root.addEventListener('afwa:tab', function (e) {
			var b = list.querySelector('[data-afwa-tab="' + e.detail + '"]');
			if (b) { select(b, true); }
		});
	}

	function init(root) {
		if (root.dataset.afwaReady) { return; }
		root.dataset.afwaReady = '1';
		tabs(root);
		Array.prototype.forEach.call(root.querySelectorAll('[data-afwa-flow]'), function (f) { flow(f, root); });
	}

	function boot() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-afwa]'), init);
	}

	window.AFWAInit = boot; // For page builders that inject markup later.
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	document.addEventListener('afwa:init', boot);
})();
