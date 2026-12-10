(function () {
	'use strict';
	var root = document.getElementById('lg');
	if (!root) { return; }

	var d = root.dataset;
	var timer = parseInt(d.timer, 10) || 10;
	var steps = parseInt(d.steps, 10) || 1;
	var step = parseInt(d.step, 10) || 1;
	var token = d.token;
	var needTs = !!d.turnstile;
	var tsEvery = !!d.tsEvery;
	var tsToken = '';
	var remaining = timer;
	var busy = false;
	var endAt = 0;
	var iv = null;
	var adFired = {};

	var btn = document.getElementById('lg-btn');
	var countEl = document.getElementById('lg-count');
	var ringEl = document.getElementById('lg-ring');
	var errEl = document.getElementById('lg-error');
	var stepEl = document.getElementById('lg-step');
	var tsEl = document.getElementById('lg-ts');
	var CIRC = 2 * Math.PI * 44;

	ringEl.style.strokeDasharray = CIRC;

	window.lgTurnstile = function (t) { tsToken = t; refresh(); };

	function fmt(s, a, b) { return s.replace('%1$d', a).replace('%2$d', b); }

	function showError(msg) {
		errEl.textContent = msg;
		errEl.hidden = false;
	}

	function refresh() {
		var timerDone = remaining <= 0;
		var tsOk = !needTs || !!tsToken;
		btn.disabled = busy || !(timerDone && tsOk);
		if (!timerDone || !tsOk) {
			btn.textContent = d.labelWait;
		} else {
			btn.textContent = step < steps ? d.labelNext : d.labelFinal;
		}
	}

	function draw() {
		countEl.textContent = remaining;
		ringEl.style.strokeDashoffset = CIRC * (1 - (timer - remaining) / timer);
	}

	function startTimer() {
		clearInterval(iv);
		endAt = Date.now() + timer * 1000;
		remaining = timer;
		if (stepEl) { stepEl.textContent = fmt(d.labelStep, step, steps); }
		draw();
		refresh();
		iv = setInterval(function () {
			remaining = Math.max(0, Math.ceil((endAt - Date.now()) / 1000));
			draw();
			if (remaining <= 0) { clearInterval(iv); }
			refresh();
		}, 250);
	}

	// Open the ad link in a new tab. Must run synchronously inside the click handler.
	function fireAd() {
		var link = d.adLink, mode = d.adMode;
		if (!link || mode === 'none' || adFired[step]) { return; }
		if (mode === 'last' && step < steps) { return; }
		if (mode === 'not_last' && step >= steps) { return; }
		adFired[step] = true;
		try { window.open(link, '_blank', 'noopener'); } catch (e) { /* popup blocked */ }
	}

	btn.addEventListener('click', function () {
		if (btn.disabled) { return; }
		fireAd();
		busy = true;
		errEl.hidden = true;
		refresh();

		var body = new URLSearchParams();
		body.set('action', 'linkguard_step');
		body.set('slug', d.slug);
		body.set('token', token);
		if (needTs) { body.set('cf-turnstile-response', tsToken); }

		fetch(d.ajax, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				busy = false;
				if (!res || !res.success) {
					showError(res && res.data && res.data.message ? res.data.message : 'Error');
					if (needTs && window.turnstile) { tsToken = ''; window.turnstile.reset(); }
					refresh();
					return;
				}
				if (res.data.done) {
					btn.disabled = true;
					btn.textContent = d.labelRedirect;
					window.location.href = res.data.url;
					return;
				}
				if (res.data.next) {
					// Page mode: each step is its own page load.
					btn.disabled = true;
					btn.textContent = d.labelRedirect;
					window.location.href = res.data.next;
					return;
				}
				// Inline mode.
				step = res.data.step;
				token = res.data.token;
				if (needTs && tsEvery) {
					tsToken = '';
					if (window.turnstile) { window.turnstile.reset(); }
				} else {
					needTs = false;
					if (tsEl) { tsEl.hidden = true; }
				}
				startTimer();
			})
			.catch(function () {
				busy = false;
				showError('Network error. Please try again.');
				refresh();
			});
	});

	startTimer();
})();
