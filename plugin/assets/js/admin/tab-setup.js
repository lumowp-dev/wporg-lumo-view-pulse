/**
 * Setup tab — presets and type-card state.
 *
 * @package LumoViewPulse
 */
(function ($) {
	'use strict';

	function fmt(tpl, n) {
		return String(tpl || '%d').replace('%d', String(n));
	}

	function checkedValues(name) {
		return $('.lvp-type-card input[name="' + name + '"]:checked')
			.map(function () {
				return this.value;
			})
			.get()
			.sort();
	}

	function syncCards() {
		$('.lvp-type-card').each(function () {
			$(this).toggleClass('is-live', $(this).find('input:checked').length > 0);
		});

		var counting = checkedValues('post_types[]');
		var badges = checkedValues('display_types[]');
		var strings = (window.lumovipuAdmin && lumovipuAdmin.strings) || {};
		var $summary = $('#lvp-type-summary');
		if ($summary.length) {
			$summary.text(fmt(strings.type_count, counting.length) + ' · ' + fmt(strings.type_badge, badges.length));
		}

		$('.lvp-preset').each(function () {
			var wanted = String($(this).data('types') || '')
				.split(',')
				.filter(Boolean)
				.sort()
				.join(',');
			var same = wanted === counting.join(',') && wanted === badges.join(',');
			$(this).toggleClass('is-active', same);
		});
	}

	$(function () {
		if (!$('.lvp-type-grid').length) {
			return;
		}

		$(document).on('change', '.lvp-type-card input', syncCards);

		$(document).on('click', '.lvp-preset', function () {
			var types = String($(this).data('types') || '')
				.split(',')
				.filter(Boolean);
			$('.lvp-type-card').each(function () {
				var on = types.indexOf(String($(this).data('type'))) !== -1;
				$(this).find('input').prop('checked', on);
			});
			syncCards();
		});

		syncCards();
	});
})(jQuery);
