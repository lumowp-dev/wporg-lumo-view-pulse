/**
 * Admin AJAX save and toasts.
 *
 * @package LumoViewPulse
 */
(function ($) {
	'use strict';

	function toast(message, type) {
		var $el = $('#lvp-toast');
		$el.text(message).prop('hidden', false).toggleClass('is-error', type === 'error');
		setTimeout(function () {
			$el.prop('hidden', true);
		}, 2800);
	}

	function collect($form) {
		var data = {};
		$form.find('input, textarea').each(function () {
			var $el = $(this);
			var name = $el.attr('name');
			if (!name) {
				return;
			}
			if (name.slice(-2) === '[]') {
				var key = name.slice(0, -2);
				if (!data[key]) {
					data[key] = [];
				}
				if ($el.is(':checkbox') || $el.is(':radio')) {
					if ($el.is(':checked')) {
						data[key].push($el.val());
					}
				} else {
					data[key].push($el.val());
				}
				return;
			}
			if ($el.is(':checkbox')) {
				if (name.indexOf('integrations[') === 0) {
					var slug = name.slice(14, -1);
					if (!data.integrations) {
						data.integrations = {};
					}
					if ($el.attr('type') === 'hidden') {
						if (typeof data.integrations[slug] === 'undefined') {
							data.integrations[slug] = 0;
						}
						return;
					}
					data.integrations[slug] = $el.is(':checked') ? 1 : 0;
					return;
				}
				data[name] = $el.is(':checked') ? 1 : 0;
				return;
			}
			if ($el.is(':radio')) {
				if ($el.is(':checked')) {
					data[name] = $el.val();
				}
				return;
			}
			data[name] = $el.val();
		});
		['post_types', 'display_types', 'exclude_roles'].forEach(function (key) {
			if ($form.find('input[name="' + key + '[]"]').length && (!data[key] || !data[key].length)) {
				data[key] = '';
			}
		});
		return data;
	}

	function post(action, extra) {
		var payload = $.extend(
			{
				action: action,
				nonce: lumovipuAdmin.nonce
			},
			extra || {}
		);
		return $.post(lumovipuAdmin.ajax, payload);
	}

	$(function () {
		$('#lvp-save-settings').on('click', function (e) {
			e.preventDefault();
			var $form = $('#lvp-settings-form');
			if (!$form.length) {
				return;
			}
			var $btn = $(this);
			$btn.prop('disabled', true);
			post('lumovipu_save_settings', { settings: collect($form) })
				.done(function (res) {
					toast(res.success ? res.data.message : res.data.message, res.success ? 'ok' : 'error');
				})
				.fail(function () {
					toast(lumovipuAdmin.strings.error, 'error');
				})
				.always(function () {
					$btn.prop('disabled', false);
				});
		});

		$(document).on('click', '#lvp-export-csv, #lvp-export-xml', function () {
			var format = this.id === 'lvp-export-xml' ? 'xml' : 'csv';
			var period = $('input[name="lumovipu_export_period"]:checked').val() || 'total';
			var form = document.createElement('form');
			form.method = 'POST';
			form.action = lumovipuAdmin.ajax;
			['action', 'nonce', 'format', 'period'].forEach(function (name) {
				var input = document.createElement('input');
				input.type = 'hidden';
				input.name = name;
				input.value = ({ action: 'lumovipu_export', nonce: lumovipuAdmin.nonce, format: format, period: period })[name];
				form.appendChild(input);
			});
			document.body.appendChild(form);
			form.submit();
			document.body.removeChild(form);
		});

		$(document).on('click', '#lvp-test-email', function () {
			post('lumovipu_test_email', { to: $('#lvp-test-to').val() }).done(function (res) {
				toast(res.data && res.data.message ? res.data.message : lumovipuAdmin.strings.error, res.success ? 'ok' : 'error');
			});
		});

		function tool(op) {
			post('lumovipu_tools', {
				op: op,
				id: $('#lvp-tool-id').val(),
				provider: $('input[name="lumovipu_provider"]:checked').val(),
				strategy: $('input[name="lumovipu_strategy"]:checked').val()
			}).done(function (res) {
				var msg = res.data && res.data.message ? res.data.message : JSON.stringify(res.data);
				$('#lvp-import-result').text(msg);
				toast(msg, res.success ? 'ok' : 'error');
			});
		}

		$(document).on('change', '.lvp-module-card .lvp-switch-input', function () {
			$(this).closest('.lvp-module-card').toggleClass('is-on', this.checked && !this.disabled);
		});

		$('#lvp-flush').on('click', function () { tool('flush'); });
		$('#lvp-recalc').on('click', function () { tool('recalc'); });
		$('#lvp-reset-one').on('click', function () { tool('reset_one'); });
		$('#lvp-reset-all').on('click', function () { tool('reset_all'); });
		$('#lvp-import-analyse').on('click', function () { tool('import_analyse'); });
		$('#lvp-import-run').on('click', function () { tool('import_run'); });
	});
})(jQuery);
