/**
 * Phone Country Flag for FormCraft - Frontend Engine
 *
 * Automatically detects visitor country code and attaches the international
 * country flag dropdown to FormCraft form phone and number fields.
 *
 * @package Phone_Country_Flag_For_FormCraft
 */

(function () {
	'use strict';

	var cfg = window.PCFF || window.FCPF || {};

	// Prepare keywords array for auto-detection.
	var keywords = (cfg.keywords || '')
		.split(',')
		.map(function (s) { return s.trim().toLowerCase(); })
		.filter(Boolean);

	// Prepare custom classes array.
	var customClasses = (cfg.customClass || 'phone-country-flag, fcpf-phone-flag')
		.split(',')
		.map(function (s) { return s.trim().replace(/^\./, '').toLowerCase(); })
		.filter(Boolean);

	var geoPromise = null;

	/**
	 * Detect country once per visitor (cached in localStorage for 7 days).
	 *
	 * @return {Promise<string>} 2-letter ISO country code.
	 */
	function detectCountry() {
		if (geoPromise) {
			return geoPromise;
		}

		geoPromise = new Promise(function (resolve) {
			var fallback = (cfg.defaultCountry || 'in').toLowerCase();

			// If GeoIP is disabled in settings, immediately resolve with fallback.
			if (!cfg.geoip) {
				return resolve(fallback);
			}

			// Check browser localStorage cache.
			try {
				var cached = JSON.parse(localStorage.getItem('phone_country_flag_geo') || localStorage.getItem('fcpf_geo') || 'null');
				if (cached && cached.code && (Date.now() - cached.time < 7 * 24 * 3600 * 1000)) {
					return resolve(cached.code.toLowerCase());
				}
			} catch (e) {
				// Ignore storage errors.
			}

			function saveAndResolve(code) {
				var cleanCode = (code || fallback).toLowerCase();
				try {
					var item = JSON.stringify({ code: cleanCode, time: Date.now() });
					localStorage.setItem('phone_country_flag_geo', item);
					localStorage.setItem('fcpf_geo', item);
				} catch (e) { }
				resolve(cleanCode);
			}

			// 1. Primary GeoIP lookup via ipwho.is.
			fetch('https://ipwho.is/')
				.then(function (res) { return res.json(); })
				.then(function (data) {
					if (data && data.country_code) {
						return saveAndResolve(data.country_code);
					}
					throw new Error('No country code in response');
				})
				.catch(function () {
					// 2. Secondary fallback lookup via ipapi.co.
					fetch('https://ipapi.co/json/')
						.then(function (res) { return res.json(); })
						.then(function (data) {
							if (data && data.country_code) {
								return saveAndResolve(data.country_code);
							}
							resolve(fallback);
						})
						.catch(function () {
							resolve(fallback);
						});
				});
		});

		return geoPromise;
	}

	/**
	 * Check if input matches configured keyword list.
	 *
	 * @param {HTMLInputElement} input Target input.
	 * @return {boolean}
	 */
	function matchesKeywords(input) {
		var text = [
			input.getAttribute('placeholder') || '',
			input.getAttribute('name') || '',
			input.getAttribute('id') || '',
			input.getAttribute('aria-label') || ''
		].join(' ');

		var wrap = input.closest('.form-element, .field-cover, .fc-field');
		if (wrap) {
			var label = wrap.querySelector('label, .label-text, .label, .field-title');
			if (label) {
				text += ' ' + label.textContent;
			}
		}

		text = text.toLowerCase();
		return keywords.some(function (k) {
			return text.indexOf(k) !== -1;
		});
	}

	/**
	 * Check if input or its container has any configured custom field class.
	 *
	 * @param {HTMLInputElement} input Target input.
	 * @return {boolean}
	 */
	function matchesCustomClass(input) {
		if (!customClasses.length) {
			return false;
		}

		for (var i = 0; i < customClasses.length; i++) {
			var cls = customClasses[i];
			if (input.classList.contains(cls)) {
				return true;
			}
			if (input.closest('.' + cls)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Verify if input element is text-like (eligible for telephone format).
	 *
	 * @param {HTMLInputElement} input Target input.
	 * @return {boolean}
	 */
	function isTextLike(input) {
		var t = (input.getAttribute('type') || 'text').toLowerCase();
		return t === 'text' || t === 'tel' || t === 'number';
	}

	/**
	 * Discover all candidate input fields on the page.
	 *
	 * @return {HTMLInputElement[]}
	 */
	function findInputs() {
		var found = [];

		function add(el) {
			if (!el || el.tagName !== 'INPUT' || !isTextLike(el)) {
				return;
			}
			if (el.hasAttribute('data-pcff') || el.hasAttribute('data-fcpf') || el.closest('.iti')) {
				return;
			}
			if (found.indexOf(el) === -1) {
				found.push(el);
			}
		}

		// 1. Direct discovery via Custom Field Classes (e.g. phone-country-flag or fcpf-phone-flag).
		customClasses.forEach(function (cls) {
			try {
				document.querySelectorAll('.' + cls).forEach(function (target) {
					if (target.tagName === 'INPUT') {
						add(target);
					} else {
						target.querySelectorAll('input').forEach(add);
					}
				});
			} catch (e) { }
		});

		// 2. Discovery via Custom CSS Selector (if provided in settings).
		if (cfg.selector) {
			try {
				document.querySelectorAll(cfg.selector).forEach(function (target) {
					if (target.tagName === 'INPUT') {
						add(target);
					} else {
						target.querySelectorAll('input').forEach(add);
					}
				});
			} catch (e) { }
		}

		// 3. Discovery in FormCraft forms via Keyword auto-matching or classes.
		var formcraftSelectors = '.formcraft-css input, .fc-form input, form.formcraft_form input, [data-formcraft] input';
		document.querySelectorAll(formcraftSelectors).forEach(function (input) {
			if (matchesCustomClass(input) || matchesKeywords(input)) {
				add(input);
			}
		});

		return found;
	}

	/**
	 * Display or remove error validation message under the field.
	 *
	 * @param {HTMLInputElement} input Target input.
	 * @param {string} msg Error message string (empty to clear).
	 */
	function showError(input, msg) {
		var host = input.closest('.iti') || input;
		var parent = host.parentNode;
		if (!parent) {
			return;
		}

		var err = parent.querySelector('.phone-country-flag-error, .pcff-error, .fcpf-error');
		if (!msg) {
			if (err) {
				err.remove();
			}
			input.classList.remove('phone-country-flag-invalid', 'pcff-invalid', 'fcpf-invalid');
			return;
		}

		if (!err) {
			err = document.createElement('div');
			err.className = 'phone-country-flag-error pcff-error fcpf-error';
			parent.insertBefore(err, host.nextSibling);
		}
		err.textContent = msg;
		input.classList.add('phone-country-flag-invalid', 'pcff-invalid', 'fcpf-invalid');
	}

	/**
	 * Trigger synthetic input and change events for FormCraft compatibility.
	 *
	 * @param {HTMLInputElement} input Target input.
	 */
	function triggerEvents(input) {
		['input', 'keyup', 'change'].forEach(function (name) {
			input.dispatchEvent(new Event(name, { bubbles: true }));
		});
	}

	/**
	 * Attach intl-tel-input to a single input field.
	 *
	 * @param {HTMLInputElement} input Target input.
	 */
	function initInput(input) {
		if (input.getAttribute('data-pcff') || !window.intlTelInput) {
			return;
		}
		input.setAttribute('data-pcff', '1');
		input.setAttribute('data-fcpf', '1');

		var opts = {
			separateDialCode: true,
			strictMode: false,
			countrySearch: true
		};

		if (cfg.geoip) {
			opts.initialCountry = '';
			opts.initialCountryLookup = function () {
				return detectCountry();
			};
			opts.geoIpLookup = function (success) {
				detectCountry().then(success);
			};
		} else {
			opts.initialCountry = (cfg.defaultCountry || 'in').toLowerCase();
		}

		if (cfg.preferred && cfg.preferred.length) {
			opts.countryOrder = cfg.preferred;
			opts.preferredCountries = cfg.preferred;
		}
		if (cfg.onlyCountries && cfg.onlyCountries.length) {
			opts.onlyCountries = cfg.onlyCountries;
		}

		// Ensure mobile-friendly keypad and phone autocomplete.
		input.setAttribute('type', 'tel');
		input.setAttribute('inputmode', 'tel');
		input.setAttribute('autocomplete', 'tel');

		// Sanitize live input to phone-valid characters.
		input.addEventListener('input', function () {
			var cleaned = input.value.replace(/[^0-9+\-\s()]/g, '');
			if (cleaned !== input.value) {
				input.value = cleaned;
			}
		});

		var iti = window.intlTelInput(input, opts);

		// Synchronize left padding so numbers aren't hidden behind the flag dropdown button.
		function adjustPadding() {
			var wrap = input.closest('.iti');
			if (!wrap) {
				return;
			}
			var flag = wrap.querySelector('.iti__selected-country, .iti__selected-flag');
			var width = flag ? flag.offsetWidth : 0;
			if (width < 30) {
				width = 52;
			}
			input.style.setProperty('padding-left', (width + 6) + 'px', 'important');
			input.style.setProperty('text-indent', '0', 'important');
		}

		adjustPadding();
		setTimeout(adjustPadding, 300);
		setTimeout(adjustPadding, 1000);
		input.addEventListener('focus', adjustPadding);
		window.addEventListener('resize', adjustPadding);

		// Handle country selection change.
		input.addEventListener('countrychange', function () {
			adjustPadding();
			triggerEvents(input);
			if (cfg.validate && input.value.replace(/\D/g, '').length > 4) {
				validateNumber();
			}
		});

		// Real-time phone number format validation.
		function validateNumber() {
			if (!cfg.validate) {
				return;
			}

			var val = input.value.trim();
			var digits = val.replace(/\D/g, '');
			var countryData = (typeof iti.getSelectedCountry === 'function' ? iti.getSelectedCountry() : (typeof iti.getSelectedCountryData === 'function' ? iti.getSelectedCountryData() : {})) || {};
			var dialCode = countryData.dialCode || '';

			// If empty or only contains dial code, don't flag error (FormCraft handles required rules).
			if (!val || digits === dialCode) {
				return showError(input, '');
			}

			if (typeof iti.isValidNumber === 'function') {
				var valid = iti.isValidNumber();
				if (valid === false) {
					showError(input, cfg.invalidMessage);
				} else {
					showError(input, '');
				}
			}
		}

		input.addEventListener('blur', validateNumber);
		input.addEventListener('input', function () {
			if (input.classList.contains('phone-country-flag-invalid') || input.classList.contains('fcpf-invalid')) {
				validateNumber();
			}
		});
	}

	var debounceTimer = null;

	function scanAndInit() {
		findInputs().forEach(initInput);
	}

	function requestScan() {
		clearTimeout(debounceTimer);
		debounceTimer = setTimeout(scanAndInit, 150);
	}

	function start() {
		scanAndInit();
		// FormCraft can render forms dynamically (AJAX, popups, multi-step pagination).
		if (window.MutationObserver) {
			new MutationObserver(requestScan).observe(document.body, {
				childList: true,
				subtree: true
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
