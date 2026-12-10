(function () {
	'use strict';
	var C = window.LGCFG;
	if (!C) { return; }

	var q = function (sel, root) { return (root || document).querySelector(sel); };
	var top = q('[data-lg="top"]'), bottom = q('[data-lg="bottom"]'), notice = q('[data-lg="notice"]');
	if (!top || !bottom) { return; }

	var I = C.i, step = Number(C.step), steps = Number(C.steps);
	var timer1 = Number(C.timer) * 1000, timer2 = Number(C.timer2) * 1000, gateSecs = Number(C.gate) || 0;
	var token = C.token, tsToken = '', busy = false, topDone = false;

	var gate = q('[data-lg="gate"]'), action = q('[data-lg="action"]'), stage = q('[data-lg="stage"]', top);
	var bannerT = q('[data-lg="banner-t"]', top);
	var tMsg = q('[data-lg="msg"]', top), tBtn = q('[data-lg="continue"]', top), tErr = q('[data-lg="err"]', top);
	var bMsg = q('[data-lg="bmsg"]', bottom), bStart = q('[data-lg="start"]', bottom), bNext = q('[data-lg="next"]', bottom), bErr = q('[data-lg="berr"]', bottom);

	/* ---------- helpers ---------- */
	function setBtn(btn, text) { q('.lgp-btn-t', btn).textContent = text; }
	function showErr(el, m) { el.textContent = m; el.hidden = false; }

	function Ring(root, total) {
		var fg = q('.lgp-ring-fg', root), num = q('.lgp-ring-num', root), len = 2 * Math.PI * 44;
		fg.style.strokeDasharray = len;
		fg.style.strokeDashoffset = len;
		return {
			set: function (rem) { num.textContent = Math.ceil(rem / 1000); fg.style.strokeDashoffset = len * (rem / total); },
			done: function () { root.classList.add('is-done'); fg.style.strokeDashoffset = 0; },
			run: function () { root.classList.add('is-running'); }
		};
	}

	// Counts down in real time; pauses while the tab is hidden (if enabled).
	function countdown(ms, onTick, onDone, canRun) {
		var rem = ms, last = Date.now();
		onTick(rem);
		var iv = setInterval(function () {
			var now = Date.now(), dt = now - last;
			last = now;
			if (C.pauseHidden && document.hidden) { return; }
			if (canRun && !canRun()) { return; }
			rem = Math.max(0, rem - dt);
			onTick(rem);
			if (rem <= 0) { clearInterval(iv); onDone(); }
		}, 100);
	}

	// Insert an ad snippet from its inert <template>, re-creating <script> tags so they execute.
	function mount(name) {
		var tpl = q('template[data-slot="' + name + '"]'), host = q('[data-slot-host="' + name + '"]');
		if (!tpl || !host || host.getAttribute('data-mounted')) { return; }
		host.setAttribute('data-mounted', '1');
		var frag = tpl.content.cloneNode(true);
		var scripts = frag.querySelectorAll('script');
		Array.prototype.forEach.call(scripts, function (old) {
			var n = document.createElement('script');
			Array.prototype.forEach.call(old.attributes, function (a) { n.setAttribute(a.name, a.value); });
			n.text = old.textContent;
			old.parentNode.replaceChild(n, old);
		});
		host.appendChild(frag);
		host.hidden = false;
	}

	function post(tok, withTs) {
		var body = new URLSearchParams();
		body.set('action', 'linkguard_step');
		body.set('slug', C.slug);
		body.set('token', tok);
		if (withTs) { body.set('cf-turnstile-response', tsToken); }
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: body }).then(function (r) { return r.json(); });
	}
	function errMsg(res) { return res && res.data && res.data.message ? res.data.message : I.netErr; }

	function openSponsor() {
		if (!C.adLink) { return; }
		try { window.open(C.adLink, '_blank', 'noopener'); } catch (e) { /* popup blocked */ }
	}

	var root = document.documentElement;
	function lock(on) { root.classList.toggle('lgp-lock', !!on); }

	/* ---------- top: ad gate -> timer -> continue ---------- */
	function refreshTop() {
		var needTs = !!C.turnstile, ok = topDone && (!needTs || !!tsToken);
		tBtn.disabled = busy || !ok;
		if (!topDone) { setBtn(tBtn, I.btnWait); tMsg.textContent = I.waitMsg; }
		else if (needTs && !tsToken) { setBtn(tBtn, I.btnWait); tMsg.textContent = I.verifyMsg; }
		else { setBtn(tBtn, I.btnContinue); tMsg.textContent = I.readyMsg; tBtn.classList.add('is-ready'); }
	}

	function setupTurnstile() {
		var host = q('[data-lg="ts"]', top);
		if (!C.turnstile || !host) { return; }
		var s = document.createElement('script');
		s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
		s.async = true; s.defer = true;
		s.onload = function () {
			window.turnstile.render(host, {
				sitekey: C.turnstile,
				callback: function (t) { tsToken = t; refreshTop(); },
				'expired-callback': function () { tsToken = ''; refreshTop(); }
			});
		};
		document.head.appendChild(s);
	}

	function showStage() {
		lock(false);
		top.hidden = false;
		top.classList.add('lgp-in');
		mount('top_above');
		mount('top_below');
		setupTurnstile();
		try { top.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) { /* old browser */ }

		var ring = Ring(q('[data-lg="ring-1"]', top), timer1);
		ring.run();
		var inView = true;
		if (C.requireView && 'IntersectionObserver' in window) {
			inView = false;
			new IntersectionObserver(function (e) { inView = e[0].isIntersecting; }, { threshold: 0.5 }).observe(stage);
		}
		countdown(timer1, function (rem) {
			ring.set(rem);
			if (bannerT) { bannerT.textContent = I.banner.replace('{n}', Math.ceil(rem / 1000)); }
			if (!topDone) { tMsg.textContent = inView ? I.waitMsg : I.viewMsg; }
		}, function () {
			ring.done(); topDone = true;
			if (bannerT) { bannerT.textContent = I.bannerDone; }
			refreshTop();
		}, function () { return inView; });
		refreshTop();
	}

	// Step 2 of the top flow: the "Action Required" box (only when an ad link applies to this step).
	function afterGate() {
		if (C.action && action) {
			lock(true);
			action.hidden = false;
			var ab = q('[data-lg="action-btn"]', action);
			ab.addEventListener('click', function () {
				openSponsor();
				action.hidden = true;
				showStage();
			});
		} else {
			showStage();
		}
	}

	// Step 1: unskippable ad gate in a full-screen container.
	if (gate && gateSecs > 0) {
		lock(true);
		var gBar = q('[data-lg="gate-bar"]', gate), gCnt = q('[data-lg="gate-count"]', gate), gTotal = gateSecs * 1000;
		countdown(gTotal, function (rem) {
			gCnt.textContent = Math.ceil(rem / 1000);
			gBar.style.width = (100 - (rem / gTotal) * 100) + '%';
		}, function () { gate.hidden = true; afterGate(); });
	} else {
		afterGate();
	}

	tBtn.addEventListener('click', function () {
		if (tBtn.disabled) { return; }
		busy = true; tErr.hidden = true; tBtn.classList.add('is-loading'); refreshTop();
		post(token, !!C.turnstile).then(function (res) {
			busy = false; tBtn.classList.remove('is-loading');
			if (!res || !res.success) {
				showErr(tErr, errMsg(res));
				if (C.turnstile && window.turnstile) { tsToken = ''; window.turnstile.reset(); }
				refreshTop();
				return;
			}
			token = res.data.token;
			top.classList.add('is-leaving');
			setTimeout(function () { top.hidden = true; }, 320);
			showBottom();
		}).catch(function () {
			busy = false; tBtn.classList.remove('is-loading'); showErr(tErr, I.netErr); refreshTop();
		});
	});

	/* ---------- bottom: appears after Continue; timer starts on click ---------- */
	var started = false;

	function showBottom() {
		bottom.hidden = false;
		bottom.classList.add('lgp-in');
		mount('bottom_above');
		mount('bottom_below');
		bMsg.textContent = I.startMsg;
		if (notice) {
			notice.hidden = false;
			var go = q('[data-lg="notice-go"]', notice);
			if (go) { go.addEventListener('click', function () { bottom.scrollIntoView({ behavior: 'smooth', block: 'center' }); }); }
			if ('IntersectionObserver' in window) {
				new IntersectionObserver(function (e) {
					if (e[0].isIntersecting) { notice.hidden = true; } else if (!started) { notice.hidden = false; }
				}, { threshold: 0.3 }).observe(bottom);
			}
		}
	}

	bStart.addEventListener('click', function () {
		if (busy || started) { return; }
		busy = true; bErr.hidden = true; bStart.classList.add('is-loading');
		post(token, false).then(function (res) {
			busy = false; bStart.classList.remove('is-loading');
			if (!res || !res.success) { showErr(bErr, errMsg(res)); return; }
			token = res.data.token;
			started = true;
			if (notice) { notice.hidden = true; }
			bStart.hidden = true;
			bMsg.textContent = I.countMsg;
			var ring = Ring(q('[data-lg="ring-2"]', bottom), timer2);
			ring.run();
			countdown(timer2, ring.set, function () {
				ring.done();
				bMsg.textContent = I.doneMsg;
				bNext.hidden = false;
				bNext.classList.add('is-ready');
				setBtn(bNext, I.last ? I.finalBtn : I.nextBtn);
			});
		}).catch(function () {
			busy = false; bStart.classList.remove('is-loading'); showErr(bErr, I.netErr);
		});
	});

	bNext.addEventListener('click', function () {
		if (busy) { return; }
		busy = true; bErr.hidden = true; bNext.classList.add('is-loading'); setBtn(bNext, I.loading);
		post(token, false).then(function (res) {
			if (!res || !res.success) {
				busy = false; bNext.classList.remove('is-loading'); setBtn(bNext, I.last ? I.finalBtn : I.nextBtn);
				showErr(bErr, errMsg(res));
				return;
			}
			window.location.href = res.data.done ? res.data.url : res.data.next;
		}).catch(function () {
			busy = false; bNext.classList.remove('is-loading'); setBtn(bNext, I.last ? I.finalBtn : I.nextBtn); showErr(bErr, I.netErr);
		});
	});
})();
