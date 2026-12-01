(function ($) {
	'use strict';

	if (typeof bdCitiesAdminOrder === 'undefined') {
		return;
	}

	var cities = bdCitiesAdminOrder.cities || {};

	function updateDatalist(prefix) {
		var country = $('#_' + prefix + '_country').val();
		var state = $('#_' + prefix + '_state').val();
		var $cityInput = $('#_' + prefix + '_city');
		var listId = 'bd-cities-datalist-' + prefix;

		if (!$cityInput.length) {
			return;
		}

		$('#' + listId).remove();

		if (country !== 'BD' || !state || !Array.isArray(cities[state])) {
			$cityInput.removeAttr('list');
			return;
		}

		var $datalist = $('<datalist></datalist>').attr('id', listId);
		var list = cities[state];
		for (var i = 0; i < list.length; i++) {
			$datalist.append($('<option></option>').attr('value', list[i]));
		}
		$('body').append($datalist);
		$cityInput.attr('list', listId);
	}

	$(function () {
		updateDatalist('billing');
		updateDatalist('shipping');

		$(document.body).on('change', '#_billing_country, #_billing_state', function () {
			updateDatalist('billing');
		});
		$(document.body).on('change', '#_shipping_country, #_shipping_state', function () {
			updateDatalist('shipping');
		});
	});
})(jQuery);
