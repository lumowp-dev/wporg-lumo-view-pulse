/**
 * Pulse tab loader — High-end SaaS Dashboard.
 *
 * @package LumoViewPulse
 * @version 1.4.0
 */
(function ($) {
	'use strict';

	function esc(value) {
		return $('<div/>').text(value == null ? '' : String(value)).html();
	}

	function formatNum(num) {
		return parseInt(num, 10).toLocaleString();
	}

	function getDeviceIcon(dimVal) {
		var val = (dimVal || '').toLowerCase();
		if (val.indexOf('mobile') !== -1 || val.indexOf('phone') !== -1) {
			return 'dashicons-smartphone';
		}
		if (val.indexOf('tablet') !== -1 || val.indexOf('ipad') !== -1) {
			return 'dashicons-tablet';
		}
		if (val.indexOf('bot') !== -1 || val.indexOf('crawler') !== -1) {
			return 'dashicons-admin-generic';
		}
		return 'dashicons-desktop';
	}

	function fillDims(target, rows, isDevice) {
		var $list = $(target).empty();
		if (!rows || !rows.length) {
			return false;
		}
		rows.slice(0, 6).forEach(function (row) {
			var label = row.dim_val || row.dim_value || row.value || row.key || 'Direct / Internal';
			var hits = row.hits != null ? row.hits : (row.total || 0);
			var pct = row.pct != null ? row.pct : 0;
			var icon = isDevice ? getDeviceIcon(label) : 'dashicons-admin-links';

			var itemHtml =
				'<li class="lvp-dim-item">' +
				'<div class="lvp-dim-info">' +
				'<span class="dashicons ' + icon + ' lvp-dim-icon"></span>' +
				'<span class="lvp-dim-label" title="' + esc(label) + '">' + esc(label) + '</span>' +
				'<span class="lvp-dim-pct">' + esc(pct) + '%</span>' +
				'</div>' +
				'<div class="lvp-dim-bar"><div class="lvp-dim-fill" style="width: ' + Math.max(3, pct) + '%"></div></div>' +
				'<span class="lvp-count-pill">' + esc(formatNum(hits)) + '</span>' +
				'</li>';

			$list.append(itemHtml);
		});
		return true;
	}

	$(function () {
		if (typeof lumovipuAdmin === 'undefined' || lumovipuAdmin.tab !== 'pulse') {
			return;
		}
		$.post(lumovipuAdmin.ajax, { action: 'lumovipu_pulse_stats', nonce: lumovipuAdmin.nonce }).done(function (res) {
			if (!res.success) {
				return;
			}
			var d = res.data;
			var s = lumovipuAdmin.strings || {};

			var cards = [
				{ key: 'today', label: s.today || 'Today', hint: 'Live', icon: 'dashicons-calendar-alt', tone: 'blue' },
				{ key: 'week', label: s.week || 'This week', hint: '7 days', icon: 'dashicons-chart-bar', tone: 'green' },
				{ key: 'month', label: s.month || 'This month', hint: '30 days', icon: 'dashicons-chart-line', tone: 'yellow' },
				{ key: 'total', label: s.total || 'All time', hint: 'All views', icon: 'dashicons-visibility', tone: 'brand' }
			];

			var html = '';
			cards.forEach(function (card) {
				var val = d[card.key] || 0;
				html +=
					'<div class="lvp-stat-card lvp-stat-' + card.tone + '">' +
					'<div class="lvp-stat-card-header">' +
					'<p class="lvp-stat-card-title">' + esc(card.label) + '</p>' +
					'<span class="lvp-stat-card-icon" aria-hidden="true"><span class="dashicons ' + card.icon + '"></span></span>' +
					'</div>' +
					'<p class="lvp-stat-card-value">' + esc(formatNum(val)) + '</p>' +
					'<p class="lvp-stat-card-hint">' + esc(card.hint) + '</p>' +
					'</div>';
			});
			$('#lvp-kpi-grid').html(html);

			var $tb = $('#lvp-top-table tbody').empty();
			var top = d.top || [];
			var maxHits = d.max_hits || 1;

			if (!top.length) {
				$('#lvp-top-empty').prop('hidden', false);
			} else {
				$('#lvp-top-empty').prop('hidden', true);
				top.forEach(function (row, idx) {
					var title = row.title || ('#' + (row.object_id || ''));
					var hits = row.hits || 0;
					var pct = Math.min(100, Math.round((hits / maxHits) * 100));
					var rank = idx + 1;
					var typeLabel = row.type_label || 'Post';

					var editLink = row.edit
						? '<a href="' + esc(row.edit) + '" class="lvp-top-title-link">' + esc(title) + '</a>'
						: '<span class="lvp-top-title-link">' + esc(title) + '</span>';

					var actions = '';
					if (row.edit) {
						actions += '<a href="' + esc(row.edit) + '" class="lvp-icon-action" title="Edit"><span class="dashicons dashicons-edit"></span></a>';
					}
					if (row.view) {
						actions += '<a href="' + esc(row.view) + '" target="_blank" class="lvp-icon-action" title="View"><span class="dashicons dashicons-external"></span></a>';
					}

					var rowHtml =
						'<tr>' +
						'<td class="lvp-col-num"><span class="lvp-rank">' + rank + '</span></td>' +
						'<td>' +
						'<div class="lvp-top-item">' +
						'<div class="lvp-top-item-main">' + editLink +
						'<div class="lvp-top-actions">' + actions + '</div>' +
						'</div>' +
						'<span class="lvp-type-meta">' + esc(typeLabel) + '</span>' +
						'</div>' +
						'</td>' +
						'<td class="lvp-col-share">' +
						'<div class="lvp-share"><div class="lvp-progress-track"><div class="lvp-progress-bar" style="width: ' + pct + '%"></div></div></div>' +
						'</td>' +
						'<td class="lvp-col-views">' + esc(formatNum(hits)) + '</td>' +
						'</tr>';

					$tb.append(rowHtml);
				});
			}

			var hasDevice = fillDims('#lvp-dim-device', (d.dims && d.dims.device) || [], true);
			var hasRef = fillDims('#lvp-dim-ref', (d.dims && d.dims.ref) || [], false);
			$('#lvp-dims').prop('hidden', !(hasDevice || hasRef));
		});
	});
})(jQuery);
