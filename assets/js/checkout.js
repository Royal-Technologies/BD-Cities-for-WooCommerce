(function ($) {
	'use strict';

	if (typeof bdCitiesParams === 'undefined') {
		return;
	}

	var params = bdCitiesParams;
	var citiesByDistrict = params.cities || {};
	var threeLevelCities = params.threeLevelCities || {};
	var i18n = params.i18n || {};

	function getSelectFormatStrings() {
		if (typeof wc_country_select_params === 'undefined') {
			return {};
		}
		return {
			formatMatches: function (matches) {
				if (1 === matches) {
					return wc_country_select_params.i18n_matches_1;
				}
				return wc_country_select_params.i18n_matches_n.replace('%qty%', matches);
			},
			formatNoMatches: function () {
				return i18n.noMatches || wc_country_select_params.i18n_no_matches;
			},
			formatInputTooShort: function (input, min) {
				var num = min - input.length;
				if (1 === num) {
					return wc_country_select_params.i18n_input_too_short_1;
				}
				return wc_country_select_params.i18n_input_too_short_n.replace('%qty%', num);
			}
		};
	}

	function initSelect2() {
		if (!params.enableSelect2) {
			return;
		}
		var enhancer = $.fn.selectWoo ? 'selectWoo' : ($.fn.select2 ? 'select2' : null);
		if (!enhancer) {
			return;
		}

		$('select.bd-city-select:visible').each(function () {
			var $el = $(this);
			if ($el.data('select2')) {
				$el.select2('destroy');
			}
			var args = $.extend({
				placeholderOption: 'first',
				width: '100%',
				placeholder: $el.attr('data-placeholder') || i18n.selectCity || 'Select City / Area...'
			}, getSelectFormatStrings());
			$el[enhancer](args);
		});
	}

	function cityToInput($citybox) {
		if (!$citybox.length) {
			return;
		}
		if ($citybox.is('input')) {
			$citybox.prop('disabled', false);
			return;
		}

		var name = $citybox.attr('name') || '';
		var id = $citybox.attr('id') || '';
		var placeholder = $citybox.attr('placeholder') || '';
		var val = $citybox.val() || '';

		if ($citybox.data('select2')) {
			$citybox.select2('destroy');
		}
		$citybox.closest('.woocommerce-input-wrapper, .form-row, p').find('.select2-container').remove();

		var $input = $('<input type="text" class="input-text" />')
			.attr('name', name)
			.attr('id', id)
			.attr('placeholder', placeholder)
			.val(val);

		$citybox.replaceWith($input);
	}

	function cityToSelect($citybox, districtCities) {
		if (!$citybox.length) {
			return;
		}

		var prevValue = $citybox.val() || '';

		if ($citybox.is('input')) {
			var name = $citybox.attr('name') || '';
			var id = $citybox.attr('id') || '';
			var placeholder = $citybox.attr('placeholder') || i18n.selectCity || 'Select City / Area...';
			var $select = $('<select class="city_select bd-city-select"></select>')
				.attr('name', name)
				.attr('id', id)
				.attr('data-placeholder', placeholder);
			$citybox.replaceWith($select);
			$citybox = $('#' + id);
		} else {
			$citybox.prop('disabled', false);
		}

		$citybox.empty();
		$citybox.append($('<option></option>').val('').text(i18n.selectCity || 'Select City / Area...'));

		var matchedPrev = false;
		if (Array.isArray(districtCities)) {
			for (var i = 0; i < districtCities.length; i++) {
				var cityName = String(districtCities[i]);
				if (cityName === prevValue) {
					matchedPrev = true;
				}
				$citybox.append($('<option></option>').val(cityName).text(cityName));
			}
		}

		if (matchedPrev) {
			$citybox.val(prevValue);
		} else {
			$citybox.val('');
		}

		$citybox.trigger('change');
		initSelect2();
	}

	function disableCity($citybox) {
		if (!$citybox.length) {
			return;
		}
		if ($citybox.is('select')) {
			$citybox.empty().append($('<option></option>').val('').text(i18n.selectStateFirst || 'Select District first...'));
			$citybox.val('');
		}
		$citybox.prop('disabled', true);
		initSelect2();
	}

	function syncClassicField($container, country, state) {
		if (!$container || !$container.length) {
			return;
		}

		if (params.mode === 'three_level') {
			if (params.threeLevelCityBehavior === 'autofill_text' && country === 'BD' && state && threeLevelCities[state]) {
				var $cInput = $container.find('#billing_city, #shipping_city, #calc_shipping_city');
				if ($cInput.length && $cInput.is('input')) {
					$cInput.val(threeLevelCities[state]).trigger('change');
				}
			}
			return;
		}

		if (params.mode !== 'two_level' || params.preset === 'districts_only') {
			return;
		}

		var $citybox = $container.find('#billing_city, #shipping_city, #calc_shipping_city');
		if (!$citybox.length) {
			return;
		}

		if (country === 'BD') {
			if (!state) {
				if ($citybox.is('select')) {
					disableCity($citybox);
				} else {
					cityToSelect($citybox, []);
					disableCity($('#' + $citybox.attr('id')));
				}
				return;
			}

			var list = citiesByDistrict[state];
			if (Array.isArray(list) && list.length) {
				cityToSelect($citybox, list);
			} else {
				cityToInput($citybox);
			}
		} else {
			cityToInput($citybox);
		}
	}

	function setReactInputValue(inputEl, newValue) {
		if (!inputEl) {
			return;
		}
		var descriptor = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value');
		if (descriptor && descriptor.set) {
			descriptor.set.call(inputEl, newValue);
		} else {
			inputEl.value = newValue;
		}
		inputEl.dispatchEvent(new Event('input', { bubbles: true }));
		inputEl.dispatchEvent(new Event('change', { bubbles: true }));
	}

	function getBlockFieldGroup(cityInput) {
		var id = cityInput.id || '';
		var prefix = id.indexOf('billing-') === 0 ? 'billing' : 'shipping';
		var form = cityInput.closest('.wc-block-components-address-form') || document;
		var countryEl = form.querySelector('#' + prefix + '-country') || form.querySelector('select[id$="-country"]');
		var stateEl = form.querySelector('#' + prefix + '-state') || form.querySelector('select[id$="-state"]');
		return {
			prefix: prefix,
			form: form,
			country: countryEl ? countryEl.value : 'BD',
			state: stateEl ? stateEl.value : '',
			countryEl: countryEl,
			stateEl: stateEl
		};
	}

	function renderBlockDropdown(cityInput, filterText) {
		var wrapper = cityInput.closest('.wc-block-components-address-form__city');
		if (!wrapper) {
			return;
		}

		var oldList = wrapper.querySelector('.bd-block-city-dropdown');
		if (oldList) {
			oldList.remove();
		}

		if (params.mode !== 'two_level' || params.preset === 'districts_only') {
			return;
		}

		var group = getBlockFieldGroup(cityInput);
		if (group.country !== 'BD' || !group.state || !Array.isArray(citiesByDistrict[group.state])) {
			return;
		}

		var list = citiesByDistrict[group.state];
		var query = (filterText || '').toLowerCase().trim();
		var matched = list.filter(function (c) {
			return !query || c.toLowerCase().indexOf(query) !== -1;
		});

		var ul = document.createElement('ul');
		ul.className = 'bd-block-city-dropdown';
		ul.setAttribute('role', 'listbox');

		if (!matched.length) {
			var emptyLi = document.createElement('li');
			emptyLi.className = 'is-empty';
			emptyLi.textContent = i18n.noMatches || 'No matching city or area found.';
			ul.appendChild(emptyLi);
		} else {
			var maxItems = Math.min(matched.length, 150);
			for (var i = 0; i < maxItems; i++) {
				var li = document.createElement('li');
				li.textContent = matched[i];
				if (matched[i] === cityInput.value) {
					li.className = 'is-active';
				}
				(function (val) {
					li.addEventListener('mousedown', function (ev) {
						ev.preventDefault();
						setReactInputValue(cityInput, val);
						ul.remove();
					});
				})(matched[i]);
				ul.appendChild(li);
			}
		}

		wrapper.appendChild(ul);
	}

	function enhanceBlockCheckout() {
		var blockForms = document.querySelectorAll('.wc-block-components-address-form');
		if (!blockForms.length) {
			return;
		}

		blockForms.forEach(function (form) {
			var cityInput = form.querySelector('input[id$="-city"]');
			if (!cityInput || cityInput.dataset.bdEnhanced === '1') {
				return;
			}
			cityInput.dataset.bdEnhanced = '1';

			var group = getBlockFieldGroup(cityInput);

			if (params.mode === 'two_level' && params.preset !== 'districts_only') {
				cityInput.setAttribute('autocomplete', 'off');
				cityInput.addEventListener('focus', function () {
					renderBlockDropdown(cityInput, '');
				});
				cityInput.addEventListener('input', function () {
					renderBlockDropdown(cityInput, cityInput.value);
				});
				cityInput.addEventListener('blur', function () {
					setTimeout(function () {
						var wrap = cityInput.closest('.wc-block-components-address-form__city');
						var dd = wrap ? wrap.querySelector('.bd-block-city-dropdown') : null;
						if (dd) {
							dd.remove();
						}
					}, 160);
				});
			}

			if (group.stateEl && !group.stateEl.dataset.bdBound) {
				group.stateEl.dataset.bdBound = '1';
				group.stateEl.addEventListener('change', function () {
					var updatedGroup = getBlockFieldGroup(cityInput);
					if (params.mode === 'three_level' && params.threeLevelCityBehavior === 'autofill_text') {
						if (updatedGroup.country === 'BD' && updatedGroup.state && threeLevelCities[updatedGroup.state]) {
							setReactInputValue(cityInput, threeLevelCities[updatedGroup.state]);
						}
					} else if (params.mode === 'two_level' && updatedGroup.country === 'BD') {
						var allowed = citiesByDistrict[updatedGroup.state] || [];
						if (cityInput.value && allowed.indexOf(cityInput.value) === -1) {
							setReactInputValue(cityInput, '');
						}
					}
				});
			}
		});
	}

	$(function () {
		// Classic Checkout / Edit Address / Cart Calculator.
		initSelect2();

		$(document.body).on('country_to_state_changing', function (e, country, $container) {
			var $statebox = $container.find('#billing_state, #shipping_state, #calc_shipping_state');
			var state = $statebox.val() || '';
			syncClassicField($container, country, state);
		});

		$(document.body).on('change', '#billing_state, #shipping_state, #calc_shipping_state', function () {
			var $container = $(this).closest('.woocommerce-billing-fields, .woocommerce-shipping-fields, .woocommerce-address-fields, .shipping-calculator-form, form');
			var country = $container.find('#billing_country, #shipping_country, #calc_shipping_country').val() || 'BD';
			var state = $(this).val() || '';
			syncClassicField($container, country, state);
		});

		$(document.body).on('updated_checkout updated_wc_div wc_fragments_refreshed', function () {
			initSelect2();
		});

		if ($('.cart-collaterals').length && $('#calc_shipping_state').length) {
			var calcTarget = document.querySelector('.cart-collaterals');
			if (calcTarget && window.MutationObserver) {
				var calcObserver = new MutationObserver(function () {
					initSelect2();
				});
				calcObserver.observe(calcTarget, { childList: true, subtree: true });
			}
		}

		// WooCommerce Block Checkout enhancement.
		enhanceBlockCheckout();
		if (window.MutationObserver && document.body) {
			var blockObserver = new MutationObserver(function () {
				enhanceBlockCheckout();
			});
			blockObserver.observe(document.body, { childList: true, subtree: true });
		}
	});
})(jQuery);
