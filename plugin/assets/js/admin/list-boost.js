/**
 * List-table boost modal.
 *
 * @package LumoViewPulse
 */
(function ($) {
	'use strict';

	var ids = [];
	var amount = 0;

	function str(key) {
		return (window.lumovipuBoost && lumovipuBoost.strings && lumovipuBoost.strings[key]) || key;
	}

	function ajaxUrl() {
		return (window.lumovipuBoost && lumovipuBoost.ajax) || (window.lumovipuAdmin && lumovipuAdmin.ajax);
	}

	function nonce() {
		return (window.lumovipuBoost && lumovipuBoost.nonce) || (window.lumovipuAdmin && lumovipuAdmin.nonce);
	}

	function openModal(nextIds, title) {
		ids = nextIds;
		amount = 0;
		$('#lvp-boost-custom, #lvp-boost-tab-custom').val('');
		$('.lvp-boost-preset').removeClass('is-active');
		var label = title || '';
		if (!label && ids.length === 1) {
			label = 'ID ' + ids[0];
		} else if (ids.length > 1) {
			label = ids.length + ' items';
		}
		$('#lvp-boost-target').text(label);
		$('#lvp-boost-modal').addClass('active').prop('hidden', false);
	}

	function closeModal() {
		$('#lvp-boost-modal').removeClass('active').prop('hidden', true);
	}

	function selectedAmount() {
		var custom = parseInt($('#lvp-boost-custom').val() || $('#lvp-boost-tab-custom').val(), 10);
		if (custom > 0) {
			return custom;
		}
		return amount;
	}

	function applyBoost($btn, extraIds) {
		var useIds = extraIds && extraIds.length ? extraIds : ids;
		var amt = selectedAmount();
		if (!useIds.length) {
			window.alert(str('need_sel'));
			return;
		}
		if (!amt) {
			window.alert(str('need_amt'));
			return;
		}
		$btn.prop('disabled', true).text(str('working'));
		$.post(ajaxUrl(), {
			action: 'lumovipu_boost_views',
			nonce: nonce(),
			ids: useIds,
			amount: amt
		}).done(function (res) {
			if (!res || !res.success) {
				window.alert((res && res.data && res.data.message) || str('error'));
				return;
			}
			(res.data.items || []).forEach(function (item) {
				$('.lvp-col-views[data-id="' + item.id + '"]').text(item.label);
				$('.lvp-boost-open[data-id="' + item.id + '"]').attr('data-total', item.total);
				$('#lvp-boost-table tr[data-id="' + item.id + '"] .lvp-boost-row-total').text(item.label);
			});
			closeModal();
			if (window.lumovipuAdmin && $('#lvp-toast').length) {
				$('#lvp-toast').text(str('done')).prop('hidden', false).removeClass('is-error');
				setTimeout(function () {
					$('#lvp-toast').prop('hidden', true);
				}, 2800);
			}
		}).fail(function () {
			window.alert(str('error'));
		}).always(function () {
			$btn.prop('disabled', false).text(str('apply'));
		});
	}

	$(function () {
		$(document).on('click', '.lvp-boost-open', function (e) {
			e.preventDefault();
			var $el = $(this);
			openModal([parseInt($el.data('id'), 10)], $el.data('title') || '');
		});

		$(document).on('click', '[data-lvp-boost-close]', function (e) {
			e.preventDefault();
			closeModal();
		});

		$(document).on('click', '.lvp-boost-preset', function () {
			$('.lvp-boost-preset').removeClass('is-active');
			$(this).addClass('is-active');
			amount = parseInt($(this).data('amount'), 10) || 0;
			$('#lvp-boost-custom, #lvp-boost-tab-custom').val('');
		});

		$(document).on('input', '#lvp-boost-custom, #lvp-boost-tab-custom', function () {
			$('.lvp-boost-preset').removeClass('is-active');
			amount = 0;
		});

		$(document).on('click', '#lvp-boost-apply', function () {
			applyBoost($(this));
		});

		$('#doaction, #doaction2').on('click', function (e) {
			var $btn = $(this);
			var $sel = $btn.siblings('select').length ? $btn.siblings('select') : $btn.prevAll('select').first();
			if ($sel.val() !== 'lumovipu_boost') {
				return;
			}
			e.preventDefault();
			var picked = [];
			$('#the-list input[name="post[]"]:checked').each(function () {
				picked.push(parseInt($(this).val(), 10));
			});
			if (!picked.length) {
				window.alert(str('need_sel'));
				return;
			}
			openModal(picked, picked.length + ' items');
		});
	});

	window.lumovipuBoostApply = applyBoost;
	window.lumovipuBoostOpen = openModal;
})(jQuery);
