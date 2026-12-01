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

	function showToast(message, isError) {
		var $toast = $('#bd-cities-toast');
		$toast.removeClass('is-error').toggleClass('is-error', !!isError).text(message).stop(true, true).fadeIn(150);
		clearTimeout($toast.data('timer'));
		$toast.data('timer', setTimeout(function () {
			$toast.fadeOut(250);
		}, 4000));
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

	function updateDistrictOptionCount(districtCode, cities) {
		var activeCount = 0;
		for (var i = 0; i < cities.length; i++) {
			if (!cities[i].hidden) {
				activeCount++;
			}
		}
		var $opt = $('#bd-district-select option[value="' + districtCode + '"]');
		if ($opt.length) {
			var baseLabel = $opt.text().replace(/\s*\(\d+\)(\s*\[.*\])?$/, '');
			var hiddenSuffix = $opt.text().indexOf('[') !== -1 ? ' ' + $opt.text().slice($opt.text().indexOf('[')) : '';
			$opt.text(baseLabel + ' (' + activeCount + ')' + hiddenSuffix);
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

	function postAjax(action, payload, onSuccess) {
		var req = $.extend({ action: action, nonce: bdCitiesAdmin.nonce }, payload);
		$.post(bdCitiesAdmin.ajaxUrl, req)
			.done(function (res) {
				if (res && res.success) {
					if (res.data && res.data.stats) {
						updateStats(res.data.stats);
					}
					if (res.data && res.data.message) {
						showToast(res.data.message, false);
					}
					if (typeof onSuccess === 'function') {
						onSuccess(res.data || {});
					}
				} else {
					var errMsg = (res && res.data && res.data.message) ? res.data.message : (i18n.errorGeneric || 'Error');
					showToast(errMsg, true);
				}
			})
			.fail(function () {
				showToast(i18n.errorGeneric || 'Error', true);
			});
	}

	function rebuildDistrictSelectors(districts) {
		if (!Array.isArray(districts)) {
			return;
		}
		var selectedVal = $('#bd-district-select').val();
		var optionsHtml = '';
		var tbodyHtml = '';

		for (var i = 0; i < districts.length; i++) {
			var d = districts[i];
			var hiddenLabel = d.hidden ? ' [' + (i18n.hiddenBadge || 'Hidden') + ']' : '';
			optionsHtml += '<option value="' + escapeHtml(d.code) + '"' + (d.code === selectedVal ? ' selected' : '') + '>' + escapeHtml(d.name) + hiddenLabel + '</option>';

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

		$('#bd-district-select').html(optionsHtml);
		$('#bd-districts-tbody').html(tbodyHtml);
	}

	$(function () {
		if ($('#bd-cities-tbody').length) {
			cacheInitialRows();
		}

		// District change loads cities.
		$('#bd-district-select').on('change', function () {
			var code = $(this).val();
			var title = $(this).find('option:selected').text().replace(/\s*\(\d+\).*$/, '');
			$('#bd-current-district-heading').text(title + ' — Cities & Areas');
			postAjax('bd_cities_get_district_cities', { district_code: code }, function (data) {
				renderCitiesTable(data.cities || []);
				updateDistrictOptionCount(code, data.cities || []);
			});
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
			});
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
			});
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
			});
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
			});
		});

		// Delete custom city.
		$('#bd-cities-tbody').on('click', '.bd-delete-city', function () {
			if (!window.confirm(i18n.confirmDeleteCity || 'Delete this city?')) {
				return;
			}
			var $tr = $(this).closest('tr');
			var districtCode = $('#bd-district-select').val();
			var originalName = $tr.attr('data-original');

			postAjax('bd_cities_delete_city', {
				district_code: districtCode,
				city_name: originalName
			}, function (data) {
				renderCitiesTable(data.cities || []);
				updateDistrictOptionCount(districtCode, data.cities || []);
			});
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
			});
		});

		// Rename district.
		$('#bd-districts-tbody').on('click', '.bd-rename-dist', function () {
			var $tr = $(this).closest('tr');
			var code = $tr.attr('data-code');
			var oldName = $tr.find('.bd-dist-name').text().trim();
			var newName = window.prompt(i18n.enterNewName || 'Enter new name:', oldName);
			if (!newName || !newName.trim() || newName.trim() === oldName) {
				return;
			}
			postAjax('bd_cities_save_district', { code: code, name: newName.trim() }, function (data) {
				rebuildDistrictSelectors(data.districts);
			});
		});

		// Toggle district visibility.
		$('#bd-districts-tbody').on('click', '.bd-toggle-dist', function () {
			var $tr = $(this).closest('tr');
			var code = $tr.attr('data-code');
			var hide = $(this).attr('data-hide');
			postAjax('bd_cities_toggle_district', { code: code, hide: hide }, function (data) {
				rebuildDistrictSelectors(data.districts);
			});
		});

		// Delete custom district.
		$('#bd-districts-tbody').on('click', '.bd-delete-dist', function () {
			if (!window.confirm(i18n.confirmDeleteDist || 'Delete this custom district?')) {
				return;
			}
			var $tr = $(this).closest('tr');
			var code = $tr.attr('data-code');
			postAjax('bd_cities_delete_district', { code: code }, function (data) {
				rebuildDistrictSelectors(data.districts);
				$('#bd-district-select').trigger('change');
			});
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

		// Save settings via AJAX.
		$('#bd-settings-form').on('submit', function (e) {
			e.preventDefault();
			var serialized = $(this).serialize();
			$.post(bdCitiesAdmin.ajaxUrl, serialized + '&action=bd_cities_save_settings&nonce=' + encodeURIComponent(bdCitiesAdmin.nonce))
				.done(function (res) {
					if (res && res.success) {
						if (res.data && res.data.stats) {
							updateStats(res.data.stats);
						}
						if (res.data && res.data.settings) {
							$('#bd-stat-mode').text(res.data.settings.mode === 'three_level' ? '3-Level' : '2-Level');
						}
						showToast(res.data.message || 'Saved', false);
					} else {
						showToast((res && res.data && res.data.message) ? res.data.message : (i18n.errorGeneric || 'Error'), true);
					}
				})
				.fail(function () {
					showToast(i18n.errorGeneric || 'Error', true);
				});
		});

		// Reset buttons.
		$('#bd-reset-custom-btn').on('click', function () {
			if (!window.confirm(i18n.confirmResetCustom || 'Reset custom locations?')) {
				return;
			}
			postAjax('bd_cities_reset_custom', { reset_settings: '0' });
		});

		$('#bd-reset-all-btn').on('click', function () {
			if (!window.confirm(i18n.confirmResetAll || 'Reset everything?')) {
				return;
			}
			postAjax('bd_cities_reset_custom', { reset_settings: '1' });
		});
	});
})(jQuery);
