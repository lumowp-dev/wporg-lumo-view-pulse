/**
 * Boost settings tab.
 *
 * @package LumoViewPulse
 */
(function ($) {
	'use strict';

	function str(key) {
		return (window.lumovipuBoost && lumovipuBoost.strings && lumovipuBoost.strings[key]) ||
			(window.lumovipuAdmin && lumovipuAdmin.strings && lumovipuAdmin.strings[key]) ||
			key;
	}

	function ajaxUrl() {
		return (window.lumovipuBoost && lumovipuBoost.ajax) || (window.lumovipuAdmin && lumovipuAdmin.ajax);
	}

	function nonce() {
		return (window.lumovipuBoost && lumovipuBoost.nonce) || (window.lumovipuAdmin && lumovipuAdmin.nonce);
	}

	function toast(message, isError) {
		var $el = $('#lvp-toast');
		if (!$el.length) {
			window.alert(message);
			return;
		}
		$el.text(message).prop('hidden', false).toggleClass('is-error', !!isError);
		setTimeout(function () {
			$el.prop('hidden', true);
		}, 2800);
	}

	function selectedIds() {
		var ids = [];
		$('#lvp-boost-table tbody input[name="lumovipu_boost_ids[]"]:checked').each(function () {
			ids.push(parseInt($(this).val(), 10));
		});
		return ids;
	}

	function amount() {
		var active = $('#lvp-boost-tab-presets .lvp-boost-preset.is-active').data('amount');
		if (active) {
			return parseInt(active, 10);
		}
		return parseInt($('#lvp-boost-tab-custom').val(), 10) || 0;
	}

	function renderRows(rows) {
		var $tb = $('#lvp-boost-table tbody').empty();
		if (!rows || !rows.length) {
			$tb.append('<tr class="lvp-boost-empty-row"><td colspan="4">' + $('<div/>').text(str('empty')).html() + '</td></tr>');
			return;
		}
		rows.forEach(function (row) {
			$tb.append(
				'<tr data-id="' + row.id + '">' +
				'<td class="lvp-col-check"><label class="lvp-switch lvp-switch-sm lvp-switch-solo"><input type="checkbox" class="lvp-switch-input" name="lumovipu_boost_ids[]" value="' + row.id + '"><span class="lvp-switch-slider"></span><span class="screen-reader-text">' + $('<div/>').text(str('select')).html() + '</span></label></td>' +
				'<td><strong>' + $('<div/>').text(row.title || ('#' + row.id)).html() + '</strong></td>' +
				'<td><span class="lvp-type-meta">' + $('<div/>').text(row.type || '').html() + '</span></td>' +
				'<td class="lvp-col-views lvp-boost-row-total">' + $('<div/>').text(row.total_label || row.total).html() + '</td>' +
				'</tr>'
			);
		});
	}

	function search() {
		$.post(ajaxUrl(), {
			action: 'lumovipu_boost_search',
			nonce: nonce(),
			q: $('#lvp-boost-q').val() || '',
			post_type: $('#lvp-boost-type').val() || ''
		}).done(function (res) {
			if (!res || !res.success) {
				toast((res && res.data && res.data.message) || str('error'), true);
				return;
			}
			renderRows(res.data.rows || []);
		}).fail(function () {
			toast(str('error'), true);
		});
	}

	$(function () {
		if (typeof lumovipuAdmin !== 'undefined' && lumovipuAdmin.tab !== 'boost') {
			return;
		}

		$('#lvp-boost-search').on('click', search);
		$('#lvp-boost-q').on('keydown', function (e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				search();
			}
		});

		$('#lvp-boost-check-all').on('change', function () {
			$('#lvp-boost-table tbody input[type="checkbox"]').prop('checked', this.checked);
		});

		$('#lvp-boost-tab-presets').on('click', '.lvp-boost-preset', function () {
			$('#lvp-boost-tab-presets .lvp-boost-preset').removeClass('is-active');
			$(this).addClass('is-active');
			$('#lvp-boost-tab-custom').val('');
		});

		$('#lvp-boost-tab-custom').on('input', function () {
			$('#lvp-boost-tab-presets .lvp-boost-preset').removeClass('is-active');
		});

		$('#lvp-boost-tab-apply').on('click', function () {
			var ids = selectedIds();
			var amt = amount();
			var $btn = $(this);
			if (!ids.length) {
				toast(str('need_sel'), true);
				return;
			}
			if (!amt) {
				toast(str('need_amt'), true);
				return;
			}
			$btn.prop('disabled', true);
			$.post(ajaxUrl(), {
				action: 'lumovipu_boost_views',
				nonce: nonce(),
				ids: ids,
				amount: amt
			}).done(function (res) {
				if (!res || !res.success) {
					toast((res && res.data && res.data.message) || str('error'), true);
					return;
				}
				(res.data.items || []).forEach(function (item) {
					$('#lvp-boost-table tr[data-id="' + item.id + '"] .lvp-boost-row-total').text(item.label);
				});
				toast(str('done'));
			}).fail(function () {
				toast(str('error'), true);
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});

		search();
	});
})(jQuery);
