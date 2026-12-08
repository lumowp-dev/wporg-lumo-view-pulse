/**
 * Refresh badge numbers on cached HTML.
 *
 * @package LumoViewPulse
 */
(function () {
	'use strict';

	if (typeof lumovipuDynamic === 'undefined') {
		return;
	}

	var nodes = document.querySelectorAll('[data-lvp-id]');
	if (!nodes.length) {
		return;
	}
	var ids = [];
	nodes.forEach(function (el) {
		ids.push(el.getAttribute('data-lvp-id'));
	});
	var url = lumovipuDynamic.rest + '?ids=' + encodeURIComponent(ids.join(',')) + '&period=' + encodeURIComponent(lumovipuDynamic.period || 'total');
	fetch(url, { credentials: 'same-origin' })
		.then(function (r) { return r.json(); })
		.then(function (data) {
			if (!data || !data.views) {
				return;
			}
			nodes.forEach(function (el) {
				var id = el.getAttribute('data-lvp-id');
				if (typeof data.views[id] === 'undefined') {
					return;
				}
				var count = el.querySelector('.lvp-badge-count');
				if (count) {
					count.textContent = data.views[id];
				}
			});
		})
		.catch(function () {});
})();
