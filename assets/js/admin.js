(function ($) {
	'use strict';

	if (typeof bdCitiesAdmin === 'undefined') {
		return;
	}

	var i18n = bdCitiesAdmin.i18n || {};
	var currentCities = [];

	function escapeHtml(str) {
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	function showSaving(title, text) {
		if (typeof window.Swal !== 'undefined') {
			window.Swal.fire({
				title: title || i18n.saving || 'Saving...',
				text: text || i18n.savingText || 'Please wait while your changes are being saved.',
				allowOutsideClick: false,
				allowEscapeKey: false,
				showConfirmButton: false,
				didOpen: function () {
					window.Swal.showLoading();
				}
			});
		}
	}

	function showAlert(message, isError, title) {
		var text = message || (isError ? (i18n.errorGeneric || 'Error') : (i18n.savedTitle || 'Saved!'));
		var heading = title || (isError ? (i18n.errorTitle || 'Error') : (i18n.savedTitle || 'Saved!'));

		if (typeof window.Swal !== 'undefined') {
			return window.Swal.fire({
				icon: isError ? 'error' : 'success',
				title: heading,
				text: text,
				confirmButtonText: i18n.okBtn || 'OK',
				confirmButtonColor: isError ? '#dc2626' : '#059669',
				timer: isError ? undefined : 2400,
				timerProgressBar: !isError
			});
		}

		var $toast = $('#bd-cities-toast');
		$toast.removeClass('is-error').toggleClass('is-error', !!isError).text(text).stop(true, true).fadeIn(150);
		clearTimeout($toast.data('timer'));
		$toast.data('timer', setTimeout(function () {
			$toast.fadeOut(250);
		}, 4000));
	}

	function confirmAction(text, confirmBtnText, onConfirm) {
		if (typeof window.Swal !== 'undefined') {
			window.Swal.fire({
				icon: 'warning',
				title: i18n.confirmTitle || 'Are you sure?',
				text: text,
				showCancelButton: true,
				confirmButtonText: confirmBtnText || (i18n.okBtn || 'OK'),
				cancelButtonText: i18n.cancelBtn || 'Cancel',
				confirmButtonColor: '#dc2626',
				cancelButtonColor: '#64748b',
				reverseButtons: true
			}).then(function (result) {
				if (result && result.isConfirmed && typeof onConfirm === 'function') {
					onConfirm();
				}
			});
			return;
		}

		if (window.confirm(text)) {
			if (typeof onConfirm === 'function') {
				onConfirm();
			}
		}
	}

	function promptText(title, label, defaultValue, onSubmit) {
		if (typeof window.Swal !== 'undefined') {
			window.Swal.fire({
				title: title,
				input: 'text',
				inputLabel: label,
				inputValue: defaultValue || '',
				showCancelButton: true,
				confirmButtonText: i18n.saveBtn || 'Save',
				cancelButtonText: i18n.cancelBtn || 'Cancel',
				confirmButtonColor: '#059669',
				cancelButtonColor: '#64748b',
				inputValidator: function (value) {
					if (!value || !value.trim()) {
						return i18n.nameRequired || 'Please enter a valid name.';
					}
				}
			}).then(function (result) {
				if (result && result.isConfirmed && typeof onSubmit === 'function') {
					onSubmit(String(result.value || '').trim());
				}
			});
			return;
		}

		var entered = window.prompt(label || title, defaultValue || '');
		if (entered && entered.trim() && typeof onSubmit === 'function') {
			onSubmit(entered.trim());
		}
	}

	function extractErrorMessage(xhr) {
		if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
			return xhr.responseJSON.data.message;
		}
		if (xhr && xhr.responseText) {
			try {
				var parsed = JSON.parse(xhr.responseText);
				if (parsed && parsed.data && parsed.data.message) {
					return parsed.data.message;
				}
			} catch (e) {
				// Ignore non-JSON response text.
			}
		}
		return i18n.errorGeneric || 'Something went wrong. Please try again.';
	}

	function refreshThreeLevelDistrictPicker(activeDistricts, selectedDistricts) {
		if (!activeDistricts || typeof activeDistricts !== 'object') {
			return;
		}
		var $grid = $('#bd-three-level-district-picker .bd-checkbox-grid');
		if (!$grid.length) {
			return;
		}
		var selectedMap = {};
		if (Array.isArray(selectedDistricts)) {
			for (var i = 0; i < selectedDistricts.length; i++) {
				selectedMap[String(selectedDistricts[i])] = true;
			}
		}
		var html = '';
		var codes = Object.keys(activeDistricts);
		for (var j = 0; j < codes.length; j++) {
			var code = codes[j];
			var checked = selectedMap[code] ? ' checked' : '';
			html += '<label class="bd-check-chip">' +
				'<input type="checkbox" name="settings[three_level_districts][]" value="' + escapeHtml(code) + '"' + checked + ' />' +
				'<span>' + escapeHtml(activeDistricts[code]) + '</span>' +
				'</label>';
		}
		$grid.html(html);
	}

	function handleInitialNotice() {
		var notice = bdCitiesAdmin.initialNotice;
		if (!notice || !notice.message) {
			return;
		}
		var isError = notice.type === 'error';
		var title = isError ? (i18n.errorTitle || 'Error') : (i18n.successTitle || 'Success');
		showAlert(notice.message, isError, title);

		if (window.history && typeof window.history.replaceState === 'function' && window.location.search.indexOf('bd_notice=') !== -1) {
			var cleanSearch = window.location.search
				.replace(/([?&])bd_notice=[^&]*(&|$)/, function (match, p1, p2) {
					return (p1 === '?' && p2) ? '?' : (p2 ? p1 : '');
				})
				.replace(/[?&]$/, '');
			var cleanUrl = window.location.pathname + cleanSearch + window.location.hash;
			window.history.replaceState(null, '', cleanUrl);
		}
	}

	function updateStats(stats) {
		if (!stats) {
			return;
		}
		if (typeof stats.districts !== 'undefined') {
			$('#bd-stat-districts').text(stats.districts);
		}
		if (typeof stats.cities !== 'undefined') {
			$('#bd-stat-cities').text(stats.cities);
		}
		if (typeof stats.custom_cities !== 'undefined') {
			$('#bd-stat-custom').text(stats.custom_cities);
		}
	}

	function syncDistrictComboboxDisplay() {
		var $input = $('#bd-district-combobox-input');
		var $select = $('#bd-district-select');
		if (!$input.length || !$select.length) {
			return;
		}
		var text = $select.find('option:selected').text().trim();
		$input.val(text);
	}

	function updateDistrictOptionCount(districtCode, cities) {
		var activeCount = 0;
		for (var i = 0; i < cities.length; i++) {
			if (!cities[i].hidden) {
				activeCount++;
			}
		}
		var $opt = $('#bd-district-select option[value="' + districtCode + '"]');
		if ($opt.length) {
			var baseLabel = $opt.text().replace(/\s*\(\d+\)(\s*\[.*\])?$/, '').trim();
			var hiddenSuffix = $opt.text().indexOf('[') !== -1 ? ' ' + $opt.text().slice($opt.text().indexOf('[')).trim() : '';
			$opt.text(baseLabel + ' (' + activeCount + ')' + hiddenSuffix);
			syncDistrictComboboxDisplay();
		}
	}

	function renderCitiesTable(cities) {
		currentCities = Array.isArray(cities) ? cities : [];
		var query = ($('#bd-city-search').val() || '').toLowerCase().trim();
		var filter = $('#bd-city-filter').val() || 'all';
		var $tbody = $('#bd-cities-tbody');

		var filtered = currentCities.filter(function (item) {
			if (filter === 'custom' && item.source !== 'custom') {
				return false;
			}
			if (filter === 'renamed' && !item.renamed) {
				return false;
			}
			if (filter === 'hidden' && !item.hidden) {
				return false;
			}
			if (query && item.name.toLowerCase().indexOf(query) === -1 && item.original_name.toLowerCase().indexOf(query) === -1) {
				return false;
			}
			return true;
		});

		$('#bd-visible-city-count').text(filtered.length);

		if (!filtered.length) {
			$tbody.html('<tr><td colspan="3">' + escapeHtml(i18n.noCitiesMatch || 'No cities found.') + '</td></tr>');
			return;
		}

		var rows = '';
		for (var i = 0; i < filtered.length; i++) {
			var c = filtered[i];
			var origEsc = escapeHtml(c.original_name);
			var nameEsc = escapeHtml(c.name);
			var rowCls = c.hidden ? 'is-hidden-row' : '';
			var badges = c.source === 'custom'
				? '<span class="bd-badge bd-badge-custom">' + escapeHtml(i18n.customBadge || 'Custom') + '</span>'
				: '<span class="bd-badge bd-badge-builtin">' + escapeHtml(i18n.builtinBadge || 'Built-in') + '</span>';

			if (c.renamed) {
				badges += ' <span class="bd-badge bd-badge-renamed">' + escapeHtml(i18n.renamedBadge || 'Renamed') + '</span>';
			}
			if (c.hidden) {
				badges += ' <span class="bd-badge bd-badge-hidden">' + escapeHtml(i18n.hiddenBadge || 'Hidden') + '</span>';
			}

			var actions = '<button type="button" class="button button-small bd-rename-city">' + escapeHtml(i18n.renameBtn || 'Rename') + '</button> ';
			actions += '<button type="button" class="button button-small bd-toggle-city" data-hide="' + (c.hidden ? '0' : '1') + '">' + escapeHtml(c.hidden ? (i18n.restoreBtn || 'Restore') : (i18n.hideBtn || 'Hide')) + '</button>';
			if (c.source === 'custom') {
				actions += ' <button type="button" class="button button-small bd-delete-city bd-btn-danger">' + escapeHtml(i18n.deleteBtn || 'Delete') + '</button>';
			}

			rows += '<tr data-original="' + origEsc + '" data-source="' + escapeHtml(c.source) + '" data-renamed="' + (c.renamed ? '1' : '0') + '" data-hidden="' + (c.hidden ? '1' : '0') + '" class="' + rowCls + '">';
			rows += '<td><strong class="bd-city-label">' + nameEsc + '</strong>' + (c.renamed ? ' <small class="bd-orig-note">(' + origEsc + ')</small>' : '') + '</td>';
			rows += '<td>' + badges + '</td>';
			rows += '<td class="bd-actions-cell" style="text-align:right;">' + actions + '</td>';
			rows += '</tr>';
		}

		$tbody.html(rows);
	}

	function cacheInitialRows() {
		var rows = [];
		$('#bd-cities-tbody tr[data-original]').each(function () {
			var $tr = $(this);
			rows.push({
				original_name: String($tr.attr('data-original') || ''),
				name: $tr.find('.bd-city-label').text().trim(),
				source: String($tr.attr('data-source') || 'builtin'),
				renamed: $tr.attr('data-renamed') === '1',
				hidden: $tr.attr('data-hidden') === '1'
			});
		});
		currentCities = rows;
	}

	function postAjax(action, payload, onSuccess, options) {
		var opts = options || {};
		var $btn = opts.button ? $(opts.button) : null;
		if ($btn && $btn.length) {
			$btn.prop('disabled', true);
		}
		if (!opts.silent) {
			showSaving(opts.savingTitle, opts.savingText);
		}

		var req = $.extend({ action: action, nonce: bdCitiesAdmin.nonce }, payload);
		return $.post(bdCitiesAdmin.ajaxUrl, req)
			.done(function (res) {
				if (res && res.success) {
					if (res.data && res.data.stats) {
						updateStats(res.data.stats);
					}
					if (res.data && res.data.message) {
						showAlert(res.data.message, false, opts.title || i18n.savedTitle || 'Saved!');
					} else if (!opts.silent && typeof window.Swal !== 'undefined') {
						window.Swal.close();
					}
					if (typeof onSuccess === 'function') {
						onSuccess(res.data || {});
					}
				} else {
					var errMsg = (res && res.data && res.data.message) ? res.data.message : (i18n.errorGeneric || 'Error');
					showAlert(errMsg, true, i18n.errorTitle || 'Error');
				}
			})
			.fail(function (xhr) {
				showAlert(extractErrorMessage(xhr), true, i18n.errorTitle || 'Error');
			})
			.always(function () {
				if ($btn && $btn.length) {
					$btn.prop('disabled', false);
				}
			});
	}

	function rebuildDistrictSelectors(districts) {
		if (!Array.isArray(districts)) {
			return;
		}
		var $select = $('#bd-district-select');
		var selectedVal = $select.val();
		var existingCounts = {};
		$select.find('option').each(function () {
			var match = $(this).text().match(/\((\d+)\)/);
			if (match) {
				existingCounts[$(this).val()] = match[1];
			}
		});

		var optionsHtml = '';
		var tbodyHtml = '';

		for (var i = 0; i < districts.length; i++) {
			var d = districts[i];
			var countSuffix = typeof existingCounts[d.code] !== 'undefined' ? ' (' + existingCounts[d.code] + ')' : '';
			var hiddenLabel = d.hidden ? ' [' + (i18n.hiddenBadge || 'Hidden') + ']' : '';
			optionsHtml += '<option value="' + escapeHtml(d.code) + '"' + (d.code === selectedVal ? ' selected' : '') + '>' + escapeHtml(d.name) + countSuffix + hiddenLabel + '</option>';

			var badges = '';
			if (d.source === 'custom') {
				badges += ' <span class="bd-badge bd-badge-custom">' + escapeHtml(i18n.customBadge || 'Custom') + '</span>';
			}
			if (d.hidden) {
				badges += ' <span class="bd-badge bd-badge-hidden">' + escapeHtml(i18n.hiddenBadge || 'Hidden') + '</span>';
			}

			tbodyHtml += '<tr data-code="' + escapeHtml(d.code) + '" class="' + (d.hidden ? 'is-hidden-row' : '') + '">';
			tbodyHtml += '<td><code>' + escapeHtml(d.code) + '</code></td>';
			tbodyHtml += '<td><span class="bd-dist-name">' + escapeHtml(d.name) + '</span>' + badges + '</td>';
			tbodyHtml += '<td class="bd-actions-cell">';
			tbodyHtml += '<button type="button" class="button-link bd-rename-dist">' + escapeHtml(i18n.renameBtn || 'Rename') + '</button> | ';
			tbodyHtml += '<button type="button" class="button-link bd-toggle-dist" data-hide="' + (d.hidden ? '0' : '1') + '">' + escapeHtml(d.hidden ? (i18n.restoreBtn || 'Restore') : (i18n.hideBtn || 'Hide')) + '</button>';
			if (d.source === 'custom') {
				tbodyHtml += ' | <button type="button" class="button-link bd-delete-dist bd-danger-link">' + escapeHtml(i18n.deleteBtn || 'Delete') + '</button>';
			}
			tbodyHtml += '</td></tr>';
		}

		$select.html(optionsHtml);
		$('#bd-districts-tbody').html(tbodyHtml);
		syncDistrictComboboxDisplay();
	}

	function initDistrictCombobox() {
		var $wrap = $('#bd-district-combobox');
		var $input = $('#bd-district-combobox-input');
		var $toggle = $wrap.find('.bd-combobox-toggle');
		var $list = $('#bd-district-combobox-list');
		var $select = $('#bd-district-select');

		if (!$wrap.length || !$input.length || !$list.length || !$select.length) {
			return;
		}

		var justFocused = false;

		function getOptions() {
			var opts = [];
			$select.find('option').each(function () {
				var $opt = $(this);
				var label = $opt.text().trim();
				var baseName = label.replace(/\s*\(\d+\)(\s*\[.*\])?$/, '').replace(/\s*\[.*\]$/, '').trim();
				opts.push({
					code: String($opt.val() || ''),
					label: label,
					baseName: baseName
				});
			});
			return opts;
		}

		function closeDropdown() {
			$list.hide();
			$input.attr('aria-expanded', 'false');
		}

		function commitSelection(opt) {
			$input.val(opt.label);
			closeDropdown();
			if (String($select.val()) !== opt.code) {
				$select.val(opt.code).trigger('change');
			}
		}

		function moveHighlight(delta) {
			var $items = $list.find('li:not(.is-empty)');
			if (!$items.length) {
				return;
			}
			var currentIdx = -1;
			$items.each(function (idx) {
				if ($(this).hasClass('is-highlighted')) {
					currentIdx = idx;
					return false;
				}
			});
			if (currentIdx === -1) {
				$items.each(function (idx) {
					if ($(this).hasClass('is-active')) {
						currentIdx = idx;
						return false;
					}
				});
			}
			var nextIdx = currentIdx === -1
				? (delta > 0 ? 0 : $items.length - 1)
				: (currentIdx + delta + $items.length) % $items.length;

			$items.removeClass('is-highlighted');
			var $next = $items.eq(nextIdx).addClass('is-highlighted');
			if ($next[0] && typeof $next[0].scrollIntoView === 'function') {
				$next[0].scrollIntoView({ block: 'nearest' });
			}
		}

		function renderDropdown(filterText) {
			var options = getOptions();
			var query = (filterText || '').toLowerCase().trim();
			var selectedCode = String($select.val() || '');
			var matched = options.filter(function (opt) {
				return !query
					|| opt.label.toLowerCase().indexOf(query) !== -1
					|| opt.code.toLowerCase().indexOf(query) !== -1;
			});

			$list.empty();

			if (!matched.length) {
				$list.append($('<li class="is-empty"></li>').text(i18n.noDistrictMatch || 'No matching district found.'));
			} else {
				for (var i = 0; i < matched.length; i++) {
					(function (opt, idx) {
						var $li = $('<li role="option"></li>')
							.text(opt.label)
							.attr('data-code', opt.code)
							.attr('data-label', opt.label);
						if (opt.code === selectedCode) {
							$li.addClass('is-active');
						}
						if (query && idx === 0) {
							$li.addClass('is-highlighted');
						}
						$li.on('mousedown', function (ev) {
							ev.preventDefault();
							commitSelection(opt);
						});
						$list.append($li);
					})(matched[i], i);
				}
			}

			$list.show();
			$input.attr('aria-expanded', 'true');

			if (!query) {
				var activeEl = $list.find('li.is-active')[0];
				if (activeEl && typeof activeEl.scrollIntoView === 'function') {
					activeEl.scrollIntoView({ block: 'nearest' });
				}
			}
		}

		$input.on('focus', function () {
			justFocused = true;
			if ($input.val()) {
				$input[0].select();
			}
			renderDropdown('');
		});

		$input.on('mouseup', function (ev) {
			if (justFocused) {
				justFocused = false;
				if ($input.val()) {
					ev.preventDefault();
				}
			}
		});

		$input.on('click', function () {
			if (!$list.is(':visible')) {
				renderDropdown('');
			}
		});

		$toggle.on('mousedown', function (ev) {
			ev.preventDefault();
			if ($list.is(':visible')) {
				closeDropdown();
			} else {
				$input.focus();
				renderDropdown('');
			}
		});

		$input.on('input', function () {
			justFocused = false;
			renderDropdown($input.val());
		});

		$input.on('keydown', function (ev) {
			if (ev.key === 'ArrowDown') {
				ev.preventDefault();
				if (!$list.is(':visible')) {
					renderDropdown('');
				}
				moveHighlight(1);
			} else if (ev.key === 'ArrowUp') {
				ev.preventDefault();
				if (!$list.is(':visible')) {
					renderDropdown('');
				}
				moveHighlight(-1);
			} else if (ev.key === 'Enter') {
				if ($list.is(':visible')) {
					ev.preventDefault();
					var $target = $list.find('li.is-highlighted:not(.is-empty)').first();
					if (!$target.length) {
						$target = $list.find('li:not(.is-empty)').first();
					}
					if ($target.length) {
						commitSelection({
							code: String($target.attr('data-code') || ''),
							label: String($target.attr('data-label') || '')
						});
					}
				}
			} else if (ev.key === 'Escape') {
				closeDropdown();
				syncDistrictComboboxDisplay();
			}
		});

		$input.on('blur', function () {
			setTimeout(function () {
				var typed = ($input.val() || '').toLowerCase().trim();
				if (typed) {
					var options = getOptions();
					var match = null;
					for (var i = 0; i < options.length; i++) {
						if (options[i].label.toLowerCase() === typed || options[i].baseName.toLowerCase() === typed) {
							match = options[i];
							break;
						}
					}
					if (match) {
						$input.val(match.label);
						if (String($select.val()) !== match.code) {
							$select.val(match.code).trigger('change');
						}
					} else {
						syncDistrictComboboxDisplay();
					}
				} else {
					syncDistrictComboboxDisplay();
				}
				closeDropdown();
			}, 150);
		});
	}

	$(function () {
		if ($('#bd-cities-tbody').length) {
			cacheInitialRows();
		}

		initDistrictCombobox();
		handleInitialNotice();

		// District change loads cities.
		$('#bd-district-select').on('change', function () {
			var code = $(this).val();
			var title = $(this).find('option:selected').text().replace(/\s*\(\d+\).*$/, '').trim();
			syncDistrictComboboxDisplay();
			$('#bd-current-district-heading').text(title + ' — ' + (i18n.citiesAndAreas || 'Cities & Areas'));
			postAjax('bd_cities_get_district_cities', { district_code: code }, function (data) {
				renderCitiesTable(data.cities || []);
				updateDistrictOptionCount(code, data.cities || []);
			}, { silent: true });
		});

		// Live search & filter.
		$('#bd-city-search').on('input', function () {
			renderCitiesTable(currentCities);
		});
		$('#bd-city-filter').on('change', function () {
			renderCitiesTable(currentCities);
		});

		// Add single city.
		$('#bd-add-city-form').on('submit', function (e) {
			e.preventDefault();
			var districtCode = $('#bd-district-select').val();
			var cityName = $('#bd-new-city-name').val().trim();
			if (!cityName) {
				return;
			}
			postAjax('bd_cities_add_city', { district_code: districtCode, city_name: cityName }, function (data) {
				$('#bd-new-city-name').val('').focus();
				renderCitiesTable(data.cities || []);
				updateDistrictOptionCount(districtCode, data.cities || []);
			}, { button: $(this).find('button[type="submit"]') });
		});

		// Bulk add cities.
		$('#bd-bulk-add-form').on('submit', function (e) {
			e.preventDefault();
			var districtCode = $('#bd-district-select').val();
			var text = $('#bd-bulk-cities-text').val();
			if (!text.trim()) {
				return;
			}
			postAjax('bd_cities_bulk_add_cities', { district_code: districtCode, cities_text: text }, function (data) {
				$('#bd-bulk-cities-text').val('');
				renderCitiesTable(data.cities || []);
				updateDistrictOptionCount(districtCode, data.cities || []);
			}, { button: $(this).find('button[type="submit"]') });
		});

		// Inline city rename.
		$('#bd-cities-tbody').on('click', '.bd-rename-city', function () {
			var $tr = $(this).closest('tr');
			var currentName = $tr.find('.bd-city-label').text().trim();
			var $cell = $tr.find('td').first();

			if ($cell.find('.bd-inline-edit-box').length) {
				return;
			}

			var box = '<div class="bd-inline-edit-box">' +
				'<input type="text" class="bd-inline-edit-input" value="' + escapeHtml(currentName) + '" />' +
				'<button type="button" class="button button-small button-primary bd-save-inline-city">' + escapeHtml(i18n.saveBtn || 'Save') + '</button>' +
				'<button type="button" class="button button-small bd-cancel-inline-city">' + escapeHtml(i18n.cancelBtn || 'Cancel') + '</button>' +
				'</div>';
			$cell.html(box);
			$cell.find('.bd-inline-edit-input').focus().select();
		});

		$('#bd-cities-tbody').on('click', '.bd-cancel-inline-city', function () {
			renderCitiesTable(currentCities);
		});

		$('#bd-cities-tbody').on('click', '.bd-save-inline-city', function () {
			var $tr = $(this).closest('tr');
			var districtCode = $('#bd-district-select').val();
			var originalName = $tr.attr('data-original');
			var newName = $tr.find('.bd-inline-edit-input').val().trim();
			if (!newName) {
				return;
			}
			postAjax('bd_cities_rename_city', {
				district_code: districtCode,
				original_name: originalName,
				new_name: newName
			}, function (data) {
				renderCitiesTable(data.cities || []);
				updateDistrictOptionCount(districtCode, data.cities || []);
			}, { button: this });
		});

		$('#bd-cities-tbody').on('keydown', '.bd-inline-edit-input', function (e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				$(this).closest('.bd-inline-edit-box').find('.bd-save-inline-city').trigger('click');
			} else if (e.key === 'Escape') {
				e.preventDefault();
				renderCitiesTable(currentCities);
			}
		});

		// Hide / Restore city.
		$('#bd-cities-tbody').on('click', '.bd-toggle-city', function () {
			var $tr = $(this).closest('tr');
			var districtCode = $('#bd-district-select').val();
			var originalName = $tr.attr('data-original');
			var hide = $(this).attr('data-hide');

			postAjax('bd_cities_toggle_city', {
				district_code: districtCode,
				original_name: originalName,
				hide: hide
			}, function (data) {
				renderCitiesTable(data.cities || []);
				updateDistrictOptionCount(districtCode, data.cities || []);
			}, { button: this });
		});

		// Delete custom city.
		$('#bd-cities-tbody').on('click', '.bd-delete-city', function () {
			var $btn = $(this);
			var $tr = $btn.closest('tr');
			var districtCode = $('#bd-district-select').val();
			var originalName = $tr.attr('data-original');

			confirmAction(
				i18n.confirmDeleteCity || 'Permanently delete this custom city?',
				i18n.confirmDeleteBtn || i18n.deleteBtn || 'Delete',
				function () {
					postAjax('bd_cities_delete_city', {
						district_code: districtCode,
						city_name: originalName
					}, function (data) {
						renderCitiesTable(data.cities || []);
						updateDistrictOptionCount(districtCode, data.cities || []);
					}, { button: $btn });
				}
			);
		});

		// District manager drawer toggle.
		$('#bd-toggle-district-manager').on('click', function () {
			$('#bd-district-manager-drawer').slideToggle(150);
		});

		// Add custom district.
		$('#bd-add-district-form').on('submit', function (e) {
			e.preventDefault();
			var name = $('#bd-new-district-name').val().trim();
			if (!name) {
				return;
			}
			postAjax('bd_cities_save_district', { code: '', name: name }, function (data) {
				$('#bd-new-district-name').val('');
				rebuildDistrictSelectors(data.districts);
				if (data.district && data.district.code) {
					$('#bd-district-select').val(data.district.code).trigger('change');
				}
			}, { button: $(this).find('button[type="submit"]') });
		});

		// Rename district.
		$('#bd-districts-tbody').on('click', '.bd-rename-dist', function () {
			var $tr = $(this).closest('tr');
			var code = $tr.attr('data-code');
			var oldName = $tr.find('.bd-dist-name').text().trim();

			promptText(
				i18n.renameDistrictTitle || 'Rename District',
				i18n.enterNewName || 'Enter new name:',
				oldName,
				function (newName) {
					if (!newName || newName === oldName) {
						return;
					}
					postAjax('bd_cities_save_district', { code: code, name: newName }, function (data) {
						rebuildDistrictSelectors(data.districts);
					});
				}
			);
		});

		// Toggle district visibility.
		$('#bd-districts-tbody').on('click', '.bd-toggle-dist', function () {
			var $tr = $(this).closest('tr');
			var code = $tr.attr('data-code');
			var hide = $(this).attr('data-hide');
			postAjax('bd_cities_toggle_district', { code: code, hide: hide }, function (data) {
				rebuildDistrictSelectors(data.districts);
			}, { button: this });
		});

		// Delete custom district.
		$('#bd-districts-tbody').on('click', '.bd-delete-dist', function () {
			var $btn = $(this);
			var $tr = $btn.closest('tr');
			var code = $tr.attr('data-code');

			confirmAction(
				i18n.confirmDeleteDist || 'Delete this custom district and all of its custom cities?',
				i18n.confirmDeleteBtn || i18n.deleteBtn || 'Delete',
				function () {
					postAjax('bd_cities_delete_district', { code: code }, function (data) {
						rebuildDistrictSelectors(data.districts);
						$('#bd-district-select').trigger('change');
					}, { button: $btn });
				}
			);
		});

		// Settings UI conditional blocks.
		$('input[name="settings[mode]"]').on('change', function () {
			$('.bd-mode-card').removeClass('is-selected');
			$(this).closest('.bd-mode-card').addClass('is-selected');
			if ($(this).val() === 'three_level') {
				$('#bd-three-level-options').slideDown(150);
			} else {
				$('#bd-three-level-options').slideUp(150);
			}
		});

		$('input[name="settings[three_level_scope]"]').on('change', function () {
			if ($(this).val() === 'selected') {
				$('#bd-three-level-district-picker').show();
			} else {
				$('#bd-three-level-district-picker').hide();
			}
		});

		$('input[name="settings[preset]"]').on('change', function () {
			$('.bd-preset-item').removeClass('is-selected');
			$(this).closest('.bd-preset-item').addClass('is-selected');
		});

		$('#bd-3l-select-dhaka').on('click', function () {
			$('input[name="settings[three_level_districts][]"]').each(function () {
				var v = $(this).val();
				$(this).prop('checked', v === 'BD-13' || v === 'DhakaOutside');
			});
		});
		$('#bd-3l-select-all').on('click', function () {
			$('input[name="settings[three_level_districts][]"]').prop('checked', true);
		});
		$('#bd-3l-clear').on('click', function () {
			$('input[name="settings[three_level_districts][]"]').prop('checked', false);
		});

		// Save settings via AJAX (delegated, guarded against fallback hidden action/nonce collision).
		$(document).on('submit', '#bd-settings-form', function (e) {
			e.preventDefault();
			var $form = $(this);
			if ($form.data('saving')) {
				return;
			}

			var $btn = $('#bd-save-settings-btn');
			if (!$btn.length) {
				$btn = $form.find('button[type="submit"]').first();
			}
			var originalBtnText = $btn.text() || i18n.saveSettingsBtn || 'Save Settings';

			var fields = $form.serializeArray().filter(function (item) {
				return item && typeof item.name === 'string' && item.name.indexOf('settings[') === 0;
			});
			fields.push({ name: 'action', value: 'bd_cities_save_settings' });
			fields.push({ name: 'nonce', value: bdCitiesAdmin.nonce });

			$form.data('saving', true);
			$btn.prop('disabled', true).text(i18n.saving || 'Saving...');
			showSaving();

			$.post(bdCitiesAdmin.ajaxUrl, $.param(fields))
				.done(function (res) {
					if (res && res.success) {
						var data = res.data || {};
						if (data.stats) {
							updateStats(data.stats);
						}
						if (data.settings) {
							$('#bd-stat-mode').text(
								data.settings.mode === 'three_level'
									? (i18n.modeThreeLevel || '3-Level')
									: (i18n.modeTwoLevel || '2-Level')
							);
							if (data.active_districts) {
								refreshThreeLevelDistrictPicker(data.active_districts, data.settings.three_level_districts);
							}
						}
						showAlert(data.message || 'Settings saved successfully.', false, i18n.savedTitle || 'Saved!');
					} else {
						var errMsg = (res && res.data && res.data.message) ? res.data.message : (i18n.errorGeneric || 'Error');
						showAlert(errMsg, true, i18n.errorTitle || 'Error');
					}
				})
				.fail(function (xhr) {
					showAlert(extractErrorMessage(xhr), true, i18n.errorTitle || 'Error');
				})
				.always(function () {
					$form.data('saving', false);
					$btn.prop('disabled', false).text(originalBtnText);
				});
		});

		// Reset buttons.
		$('#bd-reset-custom-btn').on('click', function () {
			var $btn = $(this);
			confirmAction(
				i18n.confirmResetCustom || 'Reset custom locations?',
				i18n.confirmResetBtn || 'Yes, Reset',
				function () {
					postAjax('bd_cities_reset_custom', { reset_settings: '0' }, null, { button: $btn });
				}
			);
		});

		$('#bd-reset-all-btn').on('click', function () {
			var $btn = $(this);
			confirmAction(
				i18n.confirmResetAll || 'Reset everything?',
				i18n.confirmResetBtn || 'Yes, Reset',
				function () {
					postAjax('bd_cities_reset_custom', { reset_settings: '1' }, function () {
						$('#bd-stat-mode').text(i18n.modeTwoLevel || '2-Level');
					}, { button: $btn });
				}
			);
		});
	});
})(jQuery);
