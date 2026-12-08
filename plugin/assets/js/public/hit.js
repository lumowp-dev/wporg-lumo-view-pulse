/**
 * Beacon / REST hit client.
 *
 * @package LumoViewPulse
 */
(function () {
	'use strict';

	if (typeof lumovipuHit === 'undefined' || !lumovipuHit.ids || !lumovipuHit.ids.length) {
		window.lumovipuQueueHit = queue;
		document.addEventListener('lumovipu:content-loaded', onLoaded);
		return;
	}

	var inFlight = {};
	var storageKey = (lumovipuHit.cookie || 'lumovipu_visit') + '_ls';

	function readSeen() {
		if (lumovipuHit.storage === 'cookieless') {
			try {
				return window.localStorage.getItem(storageKey) || '';
			} catch (e) {
				return '';
			}
		}
		var match = document.cookie.match(new RegExp('(?:^|; )' + lumovipuHit.cookie + '=([^;]*)'));
		return match ? decodeURIComponent(match[1]) : '';
	}

	function writeSeen(payload) {
		if (!lumovipuHit.consent) {
			return;
		}
		if (lumovipuHit.storage === 'cookieless') {
			try {
				window.localStorage.setItem(storageKey, payload);
			} catch (e) {}
			return;
		}
		document.cookie = lumovipuHit.cookie + '=' + encodeURIComponent(payload) + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
	}

	function sendOne(item) {
		if (!item || !item.token) {
			return;
		}
		var key = item.kind + ':' + item.id;
		if (inFlight[key]) {
			return;
		}
		inFlight[key] = true;
		var body = new URLSearchParams();
		body.set('id', String(item.id));
		body.set('kind', item.kind || 'post');
		body.set('token', item.token);
		body.set('storage', lumovipuHit.storage);
		body.set('seen', readSeen());

		function done() {
			inFlight[key] = false;
		}

		if (lumovipuHit.mode === 'beacon' && navigator.sendBeacon) {
			var blob = new Blob([body.toString()], { type: 'application/x-www-form-urlencoded' });
			navigator.sendBeacon(lumovipuHit.rest, blob);
			done();
			return;
		}
		fetch(lumovipuHit.rest, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
			body: body.toString()
		}).then(done).catch(done);
	}

	function readyToCount() {
		var seconds = parseInt(lumovipuHit.engagementSeconds, 10) || 0;
		var scroll = parseInt(lumovipuHit.engagementScroll, 10) || 0;
		if (seconds <= 0 && scroll <= 0) {
			return Promise.resolve();
		}
		return new Promise(function (resolve) {
			var start = Date.now();
			var okTime = seconds <= 0;
			var okScroll = scroll <= 0;
			function check() {
				if (!okTime && Date.now() - start >= seconds * 1000) {
					okTime = true;
				}
				if (!okScroll) {
					var doc = document.documentElement;
					var pct = ((window.scrollY + window.innerHeight) / Math.max(doc.scrollHeight, 1)) * 100;
					if (pct >= scroll) {
						okScroll = true;
					}
				}
				if (okTime && okScroll) {
					resolve();
					return;
				}
				window.requestAnimationFrame(check);
			}
			check();
		});
	}

	function run(list) {
		if (document.prerendering) {
			return;
		}
		var go = function () {
			readyToCount().then(function () {
				(list || []).forEach(sendOne);
			});
		};
		if (window.requestIdleCallback) {
			window.requestIdleCallback(go, { timeout: 2000 });
		} else {
			setTimeout(go, 50);
		}
	}

	function queue(item) {
		run([item]);
	}

	function onLoaded(ev) {
		if (ev && ev.detail && ev.detail.ids) {
			run(ev.detail.ids);
		}
	}

	window.lumovipuQueueHit = queue;
	document.addEventListener('lumovipu:content-loaded', onLoaded);
	run(lumovipuHit.ids);
	writeSeen(readSeen());
})();
