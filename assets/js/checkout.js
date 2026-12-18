(function ($) {
	'use strict';

	if (typeof bdCitiesParams === 'undefined') {
		return;
	}

	var params = bdCitiesParams;
	var citiesByDistrict = params.cities || {};
	var threeLevelCities = params.threeLevelCities || {};
	var threeLevelDistricts = params.threeLevelDistricts || {};
	var i18n = params.i18n || {};

	function isCitySuggestionsEnabled() {
		if (params.preset === 'districts_only') {
			return false;
		}
		if (params.mode === 'two_level') {
			return true;
		}
		return params.mode === 'three_level' && params.threeLevelCityBehavior !== 'hide_city';
	}

	function getCitiesForState(stateCode) {
		if (!stateCode) {
			return null;
		}
		if (params.mode === 'three_level') {
			var distCode = threeLevelDistricts[stateCode] || stateCode;
			return Array.isArray(citiesByDistrict[distCode]) ? citiesByDistrict[distCode] : null;
		}
		return Array.isArray(citiesByDistrict[stateCode]) ? citiesByDistrict[stateCode] : null;
	}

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

		$('select#billing_state:visible, select#shipping_state:visible, select#calc_shipping_state:visible').each(function () {
			var $el = $(this);
			if ($el.data('select2') || $el.hasClass('select2-hidden-accessible')) {
				return;
			}
			var args = $.extend({
				placeholderOption: 'first',
				width: '100%',
				placeholder: $el.attr('data-placeholder') || i18n.searchDistrict || 'Search or select district...'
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
			if (params.threeLevelCityBehavior === 'hide_city' || params.preset === 'districts_only') {
				return;
			}

			var $cBox = $container.find('#billing_city, #shipping_city, #calc_shipping_city');
			if (!$cBox.length) {
				return;
			}

			if (country !== 'BD') {
				cityToInput($cBox);
				return;
			}

			if (state && threeLevelCities[state]) {
				if (params.threeLevelCityBehavior === 'autofill_text') {
					cityToInput($cBox);
					var $cInput = $container.find('#billing_city, #shipping_city, #calc_shipping_city');
					if ($cInput.length && $cInput.is('input')) {
						$cInput.val(threeLevelCities[state]).trigger('change');
					}
				}
				return;
			}

			if (state) {
				var list3 = getCitiesForState(state);
				if (Array.isArray(list3) && list3.length) {
					cityToSelect($cBox, list3);
				} else {
					cityToInput($cBox);
				}
			} else if ($cBox.is('select')) {
				disableCity($cBox);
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
		inputEl.dataset.bdProgrammaticInput = '1';
		try {
			inputEl.dispatchEvent(new Event('input', { bubbles: true }));
			inputEl.dispatchEvent(new Event('change', { bubbles: true }));
		} finally {
			delete inputEl.dataset.bdProgrammaticInput;
		}
	}

	function setReactSelectValue(selectEl, newValue) {
		if (!selectEl) {
			return;
		}
		var descriptor = Object.getOwnPropertyDescriptor(window.HTMLSelectElement.prototype, 'value');
		if (descriptor && descriptor.set) {
			descriptor.set.call(selectEl, newValue);
		} else {
			selectEl.value = newValue;
		}
		selectEl.dispatchEvent(new Event('change', { bubbles: true }));
	}

	function getSelectOptions(selectEl) {
		var options = [];
		if (!selectEl || !selectEl.options) {
			return options;
		}
		for (var i = 0; i < selectEl.options.length; i++) {
			var opt = selectEl.options[i];
			if (!opt || opt.value === '' || opt.disabled) {
				continue;
			}
			options.push({
				value: opt.value,
				label: (opt.textContent || opt.innerText || '').trim()
			});
		}
		return options;
	}

	function getSelectedOptionLabel(selectEl) {
		if (!selectEl || !selectEl.options || selectEl.selectedIndex < 0) {
			return '';
		}
		var opt = selectEl.options[selectEl.selectedIndex];
		if (!opt || opt.value === '') {
			return '';
		}
		return (opt.textContent || opt.innerText || '').trim();
	}

	function getBlockFormCountry(form, el) {
		var id = (el && el.id) ? el.id : '';
		var prefix = id.indexOf('billing-') === 0 ? 'billing' : 'shipping';
		var countryEl = form.querySelector('#' + prefix + '-country') || form.querySelector('select[id$="-country"]');
		return {
			countryEl: countryEl,
			country: countryEl ? countryEl.value : 'BD'
		};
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

	function moveDropdownHighlight(ul, delta) {
		if (!ul) {
			return;
		}
		var items = Array.prototype.slice.call(ul.querySelectorAll('li:not(.is-empty)'));
		if (!items.length) {
			return;
		}
		var currentIdx = -1;
		for (var i = 0; i < items.length; i++) {
			if (items[i].classList.contains('is-highlighted')) {
				currentIdx = i;
				break;
			}
		}
		if (currentIdx === -1) {
			for (var j = 0; j < items.length; j++) {
				if (items[j].classList.contains('is-active')) {
					currentIdx = j;
					break;
				}
			}
		}
		var nextIdx;
		if (currentIdx === -1) {
			nextIdx = delta > 0 ? 0 : items.length - 1;
		} else {
			nextIdx = (currentIdx + delta + items.length) % items.length;
		}
		items.forEach(function (item) {
			item.classList.remove('is-highlighted');
		});
		items[nextIdx].classList.add('is-highlighted');
		items[nextIdx].scrollIntoView({ block: 'nearest' });
	}

	function teardownBlockDistrictCombobox(stateSelect) {
		if (!stateSelect) {
			return;
		}
		stateSelect.classList.remove('bd-block-select-hidden');
		stateSelect.removeAttribute('tabindex');
		stateSelect.removeAttribute('aria-hidden');

		var container = stateSelect.closest('.wc-blocks-components-select__container') || stateSelect.parentElement;
		if (container) {
			var oldInput = container.querySelector('.bd-block-district-input');
			if (oldInput) {
				oldInput.remove();
			}
		}

		var dropdownHost = stateSelect.closest('.wc-blocks-components-select') || stateSelect.closest('.wc-block-components-address-form__state') || container;
		if (dropdownHost) {
			var oldList = dropdownHost.querySelector('.bd-block-district-dropdown');
			if (oldList) {
				oldList.remove();
			}
		}

		delete stateSelect.dataset.bdDistrictEnhanced;
	}

	function closeBlockDistrictDropdown(dropdownHost, districtInput) {
		if (dropdownHost) {
			var oldList = dropdownHost.querySelector('.bd-block-district-dropdown');
			if (oldList) {
				oldList.remove();
			}
		}
		if (districtInput) {
			districtInput.setAttribute('aria-expanded', 'false');
		}
	}

	function renderBlockDistrictDropdown(stateSelect, districtInput, dropdownHost, filterText) {
		if (!dropdownHost) {
			return;
		}

		var oldList = dropdownHost.querySelector('.bd-block-district-dropdown');
		if (oldList) {
			oldList.remove();
		}

		var options = getSelectOptions(stateSelect);
		if (!options.length) {
			districtInput.setAttribute('aria-expanded', 'false');
			return;
		}

		var query = (filterText || '').toLowerCase().trim();
		var matched = options.filter(function (opt) {
			return !query || opt.label.toLowerCase().indexOf(query) !== -1;
		});

		var ul = document.createElement('ul');
		ul.className = 'bd-block-district-dropdown';
		ul.setAttribute('role', 'listbox');

		if (!matched.length) {
			var emptyLi = document.createElement('li');
			emptyLi.className = 'is-empty';
			emptyLi.textContent = i18n.noDistrictMatches || 'No matching district found.';
			ul.appendChild(emptyLi);
		} else {
			var maxItems = Math.min(matched.length, 150);
			for (var i = 0; i < maxItems; i++) {
				var opt = matched[i];
				var li = document.createElement('li');
				li.textContent = opt.label;
				li.dataset.value = opt.value;
				li.dataset.label = opt.label;
				if (opt.value === stateSelect.value) {
					li.classList.add('is-active');
				}
				if (query && i === 0) {
					li.classList.add('is-highlighted');
				}
				(function (selectedOpt) {
					li.addEventListener('mousedown', function (ev) {
						ev.preventDefault();
						districtInput.value = selectedOpt.label;
						closeBlockDistrictDropdown(dropdownHost, districtInput);
						if (stateSelect.value !== selectedOpt.value) {
							setReactSelectValue(stateSelect, selectedOpt.value);
						}
					});
				})(opt);
				ul.appendChild(li);
			}
		}

		dropdownHost.appendChild(ul);
		districtInput.setAttribute('aria-expanded', 'true');

		var activeEl = ul.querySelector('.is-active');
		if (activeEl && !query) {
			activeEl.scrollIntoView({ block: 'nearest' });
		}
	}

	function enhanceBlockDistrictSelect(form) {
		var stateSelect = form.querySelector('select[id$="-state"]');
		if (!stateSelect) {
			return;
		}

		var countryInfo = getBlockFormCountry(form, stateSelect);
		if (countryInfo.countryEl && countryInfo.countryEl.dataset.bdCountryBound !== '1') {
			countryInfo.countryEl.dataset.bdCountryBound = '1';
			countryInfo.countryEl.addEventListener('change', function () {
				setTimeout(enhanceBlockCheckout, 20);
			});
		}

		if (!params.enableSelect2 || countryInfo.country !== 'BD') {
			teardownBlockDistrictCombobox(stateSelect);
			return;
		}

		var container = stateSelect.closest('.wc-blocks-components-select__container') || stateSelect.parentElement;
		var dropdownHost = stateSelect.closest('.wc-blocks-components-select') || stateSelect.closest('.wc-block-components-address-form__state') || container;
		if (!container || !dropdownHost) {
			return;
		}

		if (stateSelect.dataset.bdDistrictEnhanced === '1') {
			var existingInput = container.querySelector('.bd-block-district-input');
			if (existingInput && document.activeElement !== existingInput) {
				existingInput.value = getSelectedOptionLabel(stateSelect);
			}
			return;
		}

		stateSelect.dataset.bdDistrictEnhanced = '1';
		stateSelect.classList.add('bd-block-select-hidden');
		stateSelect.setAttribute('tabindex', '-1');
		stateSelect.setAttribute('aria-hidden', 'true');

		var districtInput = document.createElement('input');
		districtInput.type = 'text';
		districtInput.className = 'bd-block-district-input';
		districtInput.setAttribute('autocomplete', 'off');
		districtInput.setAttribute('role', 'combobox');
		districtInput.setAttribute('aria-autocomplete', 'list');
		districtInput.setAttribute('aria-expanded', 'false');
		districtInput.placeholder = i18n.searchDistrict || 'Search or select district...';
		districtInput.value = getSelectedOptionLabel(stateSelect);

		// Append without touching React's existing children inside container.
		container.appendChild(districtInput);

		if (stateSelect.dataset.bdFocusRedirect !== '1') {
			stateSelect.dataset.bdFocusRedirect = '1';
			stateSelect.addEventListener('focus', function () {
				if (stateSelect.dataset.bdDistrictEnhanced === '1') {
					var activeInput = container.querySelector('.bd-block-district-input');
					if (activeInput) {
						activeInput.focus();
					}
				}
			});
		}

		if (stateSelect.dataset.bdDistrictSyncBound !== '1') {
			stateSelect.dataset.bdDistrictSyncBound = '1';
			stateSelect.addEventListener('change', function () {
				var activeInput = container.querySelector('.bd-block-district-input');
				if (activeInput && document.activeElement !== activeInput) {
					activeInput.value = getSelectedOptionLabel(stateSelect);
				}
			});
		}

		var justFocused = false;

		districtInput.addEventListener('focus', function () {
			justFocused = true;
			if (districtInput.value) {
				districtInput.select();
			}
			renderBlockDistrictDropdown(stateSelect, districtInput, dropdownHost, '');
		});

		districtInput.addEventListener('mouseup', function (ev) {
			if (justFocused) {
				justFocused = false;
				if (districtInput.value) {
					ev.preventDefault();
				}
			}
		});

		districtInput.addEventListener('click', function () {
			if (!dropdownHost.querySelector('.bd-block-district-dropdown')) {
				renderBlockDistrictDropdown(stateSelect, districtInput, dropdownHost, '');
			}
		});

		districtInput.addEventListener('input', function () {
			justFocused = false;
			renderBlockDistrictDropdown(stateSelect, districtInput, dropdownHost, districtInput.value);
		});

		districtInput.addEventListener('keydown', function (ev) {
			var ul = dropdownHost.querySelector('.bd-block-district-dropdown');
			if (ev.key === 'ArrowDown') {
				ev.preventDefault();
				if (!ul) {
					renderBlockDistrictDropdown(stateSelect, districtInput, dropdownHost, '');
					ul = dropdownHost.querySelector('.bd-block-district-dropdown');
				}
				moveDropdownHighlight(ul, 1);
			} else if (ev.key === 'ArrowUp') {
				ev.preventDefault();
				if (!ul) {
					renderBlockDistrictDropdown(stateSelect, districtInput, dropdownHost, '');
					ul = dropdownHost.querySelector('.bd-block-district-dropdown');
				}
				moveDropdownHighlight(ul, -1);
			} else if (ev.key === 'Enter') {
				if (ul) {
					ev.preventDefault();
					var target = ul.querySelector('li.is-highlighted:not(.is-empty)') || ul.querySelector('li:not(.is-empty)');
					if (target) {
						districtInput.value = target.dataset.label || '';
						closeBlockDistrictDropdown(dropdownHost, districtInput);
						if (stateSelect.value !== target.dataset.value) {
							setReactSelectValue(stateSelect, target.dataset.value);
						}
					}
				}
			} else if (ev.key === 'Escape') {
				closeBlockDistrictDropdown(dropdownHost, districtInput);
				districtInput.value = getSelectedOptionLabel(stateSelect);
			}
		});

		districtInput.addEventListener('blur', function () {
			setTimeout(function () {
				var typed = (districtInput.value || '').toLowerCase().trim();
				if (typed) {
					var options = getSelectOptions(stateSelect);
					var exactMatch = null;
					for (var i = 0; i < options.length; i++) {
						if (options[i].label.toLowerCase() === typed) {
							exactMatch = options[i];
							break;
						}
					}
					if (exactMatch) {
						districtInput.value = exactMatch.label;
						if (stateSelect.value !== exactMatch.value) {
							setReactSelectValue(stateSelect, exactMatch.value);
						}
					} else {
						districtInput.value = getSelectedOptionLabel(stateSelect);
					}
				} else {
					districtInput.value = getSelectedOptionLabel(stateSelect);
				}
				closeBlockDistrictDropdown(dropdownHost, districtInput);
			}, 160);
		});
	}

	function closeBlockCityDropdown(cityInput) {
		var wrapper = cityInput ? cityInput.closest('.wc-block-components-address-form__city') : null;
		if (!wrapper) {
			return;
		}
		var oldList = wrapper.querySelector('.bd-block-city-dropdown');
		if (oldList) {
			oldList.remove();
		}
	}

	function renderBlockDropdown(cityInput, filterText) {
		var wrapper = cityInput.closest('.wc-block-components-address-form__city');
		if (!wrapper) {
			return;
		}

		closeBlockCityDropdown(cityInput);

		if (!isCitySuggestionsEnabled()) {
			return;
		}

		var group = getBlockFieldGroup(cityInput);
		if (group.country !== 'BD' || !group.state) {
			return;
		}

		var list = getCitiesForState(group.state);
		if (!Array.isArray(list) || !list.length) {
			return;
		}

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
				li.dataset.value = matched[i];
				if (matched[i] === cityInput.value) {
					li.classList.add('is-active');
				}
				if (query && i === 0) {
					li.classList.add('is-highlighted');
				}
				(function (val) {
					li.addEventListener('mousedown', function (ev) {
						ev.preventDefault();
						closeBlockCityDropdown(cityInput);
						setReactInputValue(cityInput, val);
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
			enhanceBlockDistrictSelect(form);

			var cityInput = form.querySelector('input[id$="-city"]');
			if (!cityInput || cityInput.dataset.bdEnhanced === '1') {
				return;
			}
			cityInput.dataset.bdEnhanced = '1';

			var group = getBlockFieldGroup(cityInput);

			if (isCitySuggestionsEnabled()) {
				cityInput.setAttribute('autocomplete', 'off');
				var justFocusedCity = false;

				cityInput.addEventListener('focus', function () {
					justFocusedCity = true;
					if (cityInput.value) {
						cityInput.select();
					}
					renderBlockDropdown(cityInput, '');
				});
				cityInput.addEventListener('mouseup', function (ev) {
					if (justFocusedCity) {
						justFocusedCity = false;
						if (cityInput.value) {
							ev.preventDefault();
						}
					}
				});
				cityInput.addEventListener('click', function () {
					var wrap = cityInput.closest('.wc-block-components-address-form__city');
					if (wrap && !wrap.querySelector('.bd-block-city-dropdown')) {
						renderBlockDropdown(cityInput, '');
					}
				});
				cityInput.addEventListener('input', function () {
					if (cityInput.dataset.bdProgrammaticInput === '1' || document.activeElement !== cityInput) {
						return;
					}
					justFocusedCity = false;
					renderBlockDropdown(cityInput, cityInput.value);
				});
				cityInput.addEventListener('keydown', function (ev) {
					var wrap = cityInput.closest('.wc-block-components-address-form__city');
					var ul = wrap ? wrap.querySelector('.bd-block-city-dropdown') : null;
					if (ev.key === 'ArrowDown') {
						ev.preventDefault();
						if (!ul) {
							renderBlockDropdown(cityInput, '');
							ul = wrap ? wrap.querySelector('.bd-block-city-dropdown') : null;
						}
						moveDropdownHighlight(ul, 1);
					} else if (ev.key === 'ArrowUp') {
						ev.preventDefault();
						if (!ul) {
							renderBlockDropdown(cityInput, '');
							ul = wrap ? wrap.querySelector('.bd-block-city-dropdown') : null;
						}
						moveDropdownHighlight(ul, -1);
					} else if (ev.key === 'Enter') {
						if (ul) {
							ev.preventDefault();
							var target = ul.querySelector('li.is-highlighted:not(.is-empty)') || ul.querySelector('li:not(.is-empty)');
							if (target) {
								closeBlockCityDropdown(cityInput);
								setReactInputValue(cityInput, target.dataset.value || target.textContent || '');
							}
						}
					} else if (ev.key === 'Escape') {
						closeBlockCityDropdown(cityInput);
					}
				});
				cityInput.addEventListener('blur', function () {
					setTimeout(function () {
						closeBlockCityDropdown(cityInput);
					}, 160);
				});
			}

			if (params.mode === 'three_level' && params.threeLevelCityBehavior === 'autofill_text' && group.country === 'BD' && group.state && threeLevelCities[group.state] && !cityInput.value) {
				setTimeout(function () {
					var freshGroup = getBlockFieldGroup(cityInput);
					if (freshGroup.country === 'BD' && freshGroup.state && threeLevelCities[freshGroup.state] && !cityInput.value) {
						setReactInputValue(cityInput, threeLevelCities[freshGroup.state]);
					}
				}, 50);
			}

			if (group.stateEl && !group.stateEl.dataset.bdBound) {
				group.stateEl.dataset.bdBound = '1';
				group.stateEl.addEventListener('change', function () {
					closeBlockCityDropdown(cityInput);
					if (cityInput._bdSyncTimer) {
						clearTimeout(cityInput._bdSyncTimer);
					}
					// Defer city updates until React commits the new state value to avoid stale-state reverts.
					cityInput._bdSyncTimer = setTimeout(function () {
						var updatedGroup = getBlockFieldGroup(cityInput);
						if (updatedGroup.country !== 'BD') {
							return;
						}
						if (params.mode === 'three_level') {
							if (updatedGroup.state && threeLevelCities[updatedGroup.state]) {
								if (params.threeLevelCityBehavior === 'autofill_text') {
									setReactInputValue(cityInput, threeLevelCities[updatedGroup.state]);
								}
							} else if (params.threeLevelCityBehavior !== 'hide_city') {
								var allowed3 = getCitiesForState(updatedGroup.state) || [];
								if (cityInput.value && allowed3.indexOf(cityInput.value) === -1) {
									setReactInputValue(cityInput, '');
								}
							}
						} else if (params.mode === 'two_level') {
							var allowed2 = getCitiesForState(updatedGroup.state) || [];
							if (cityInput.value && allowed2.indexOf(cityInput.value) === -1) {
								setReactInputValue(cityInput, '');
							}
						}
					}, 50);
				});
			}
		});
	}

	$(function () {
		// Classic Checkout / Edit Address / Cart Calculator.
		if (params.mode === 'three_level' && params.threeLevelCityBehavior !== 'hide_city' && params.preset !== 'districts_only') {
			$('#billing_state, #shipping_state, #calc_shipping_state').each(function () {
				var $statebox = $(this);
				var $container = $statebox.closest('.woocommerce-billing-fields, .woocommerce-shipping-fields, .woocommerce-address-fields, .shipping-calculator-form, form');
				var country = $container.find('#billing_country, #shipping_country, #calc_shipping_country').val() || 'BD';
				var state = $statebox.val() || '';
				if ($container.length && state) {
					syncClassicField($container, country, state);
				}
			});
		}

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

		$(document.body).on('updated_checkout updated_wc_div wc_fragments_refreshed country_to_state_changed', function () {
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
