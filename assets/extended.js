/* Wee Builder Pro — extended elements. No dependencies. */
(function () {
	'use strict';
	var d = document;
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]),select,textarea,[tabindex]:not([tabindex="-1"])';

	function store(kind) { try { return kind === 'day' ? window.localStorage : window.sessionStorage; } catch (e) { return null; } }

	/* Dialog helper: focus trap, Escape, restore focus. */
	function trap(root, dialog, close) {
		var last = d.activeElement;
		function key(e) {
			if (e.key === 'Escape') { e.preventDefault(); close(); return; }
			if (e.key !== 'Tab') { return; }
			var list = Array.prototype.filter.call(dialog.querySelectorAll(FOCUSABLE), function (el) { return el.offsetParent !== null; });
			if (!list.length) { e.preventDefault(); dialog.focus(); return; }
			var first = list[0], end = list[list.length - 1];
			if (e.shiftKey && (d.activeElement === first || d.activeElement === dialog)) { e.preventDefault(); end.focus(); }
			else if (!e.shiftKey && d.activeElement === end) { e.preventDefault(); first.focus(); }
		}
		d.addEventListener('keydown', key);
		dialog.focus();
		return function () { d.removeEventListener('keydown', key); if (last && last.focus) { last.focus(); } };
	}

	/* Popup display conditions (devices, visitor, address). popup-conditions-078 */
	function conditionsMet(el) {
		var devs = el.getAttribute('data-devices');
		if (devs !== null) {
			var w = window.innerWidth, dev = w <= 767 ? 'mobile' : (w <= 1024 ? 'tablet' : 'desktop');
			if (devs.split(',').indexOf(dev) === -1) { return false; }
		}
		var vis = el.getAttribute('data-visitor');
		if (vis === 'new' || vis === 'returning') {
			var seen = false;
			try { seen = !!window.localStorage.getItem('wee-visited'); } catch (e) {}
			if ((vis === 'new' && seen) || (vis === 'returning' && !seen)) { return false; }
		}
		var m = el.getAttribute('data-urlmatch');
		if (m && (window.location.pathname + window.location.search).indexOf(m) === -1) { return false; }
		return true;
	}
	(function () { try { if (!window.localStorage.getItem('wee-visited')) { window.addEventListener('pagehide', function () { try { window.localStorage.setItem('wee-visited', '1'); } catch (e) {} }); window.setTimeout(function () { try { window.localStorage.setItem('wee-visited', '1'); } catch (e) {} }, 1000); } } catch (e) {} })();

	/* Popup */
	function popup(el) {
		if (!conditionsMet(el)) { return; }
		var id = el.id, again = el.getAttribute('data-again'), dialog = el.querySelector('.wee-popup__dialog'), release = null, shown = false;
		var s = store(again === 'day' || again === 'never' ? 'day' : 'session'), k = 'wee-popup-' + id;
		if (s && again !== 'always') {
			try {
				var v = s.getItem(k);
				if (v && (again !== 'day' || Date.now() - parseInt(v, 10) < 864e5)) { return; }
			} catch (e) {}
		}
		function close() {
			el.hidden = true; d.documentElement.style.overflow = '';
			if (release) { release(); release = null; }
			if (s && again !== 'always') { try { s.setItem(k, String(Date.now())); } catch (e) {} }
		}
		function open() {
			if (shown && !el.hidden) { return; }
			shown = true; el.hidden = false; d.documentElement.style.overflow = 'hidden';
			release = trap(el, dialog, close);
		}
		el.addEventListener('click', function (e) { if (e.target.closest('[data-wee-close]')) { close(); } });
		var t = el.getAttribute('data-trigger');
		if (t === 'delay') { window.setTimeout(open, 1000 * parseInt(el.getAttribute('data-delay') || '5', 10)); }
		else if (t === 'scroll') {
			var pct = parseInt(el.getAttribute('data-scroll') || '50', 10);
			var onScroll = function () {
				var h = d.documentElement.scrollHeight - window.innerHeight;
				if (h > 0 && (window.scrollY / h) * 100 >= pct) { window.removeEventListener('scroll', onScroll); open(); }
			};
			window.addEventListener('scroll', onScroll, { passive: true });
		} else if (t === 'exit') {
			d.addEventListener('mouseout', function onOut(e) { if (!e.relatedTarget && e.clientY <= 0) { d.removeEventListener('mouseout', onOut); open(); } });
		} else if (t === 'click') {
			var sel = el.getAttribute('data-selector');
			if (sel) { try { d.addEventListener('click', function (e) { var h = e.target.closest(sel); if (h) { e.preventDefault(); open(); } }); } catch (x) {} }
		}
	}

	/* Off-canvas */
	function offcanvas(el) {
		var btn = el.querySelector('.wee-offcanvas__toggle'), panel = el.querySelector('.wee-offcanvas__panel'), release = null;
		function close() { el.classList.remove('is-open'); btn.setAttribute('aria-expanded', 'false'); d.documentElement.style.overflow = ''; if (release) { release(); release = null; } }
		function open() { el.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true'); d.documentElement.style.overflow = 'hidden'; release = trap(el, panel, close); }
		btn.addEventListener('click', function () { el.classList.contains('is-open') ? close() : open(); });
		el.addEventListener('click', function (e) { if (e.target.closest('[data-wee-close]')) { close(); } });
	}

	/* Slider */
	function slider(el) {
		var track = el.querySelector('.wee-slider__track'), slides = el.querySelectorAll('.wee-slider__slide'), n = slides.length, cur = 0, dots = [], timer = null;
		function go(i) { cur = (i + n) % n; track.scrollTo({ left: slides[cur].offsetLeft - track.offsetLeft, behavior: reduce ? 'auto' : 'smooth' }); mark(); }
		function mark() { dots.forEach(function (b, i) { b.setAttribute('aria-current', i === cur ? 'true' : 'false'); }); }
		if (el.getAttribute('data-dots') === '1') {
			var wrap = d.createElement('div'); wrap.className = 'wee-slider__dots';
			Array.prototype.forEach.call(slides, function (s, i) {
				var b = d.createElement('button'); b.type = 'button'; b.className = 'wee-slider__dot'; b.setAttribute('aria-label', 'Slide ' + (i + 1));
				b.addEventListener('click', function () { go(i); }); wrap.appendChild(b); dots.push(b);
			});
			el.appendChild(wrap); mark();
		}
		el.addEventListener('click', function (e) { var a = e.target.closest('.wee-slider__arrow'); if (a) { go(cur + parseInt(a.getAttribute('data-dir'), 10)); } });
		track.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') { e.preventDefault(); go(cur + 1); } else if (e.key === 'ArrowLeft') { e.preventDefault(); go(cur - 1); } });
		var raf = null;
		track.addEventListener('scroll', function () {
			if (raf) { return; }
			raf = window.requestAnimationFrame(function () {
				raf = null;
				var w = slides[0].offsetWidth || 1, i = Math.round(track.scrollLeft / w);
				if (i !== cur && i >= 0 && i < n) { cur = i; mark(); }
			});
		}, { passive: true });
		var ms = parseInt(el.getAttribute('data-autoplay') || '0', 10);
		if (ms > 0 && n > 1 && !reduce) {
			var start = function () { stop(); timer = window.setInterval(function () { go(cur + 1); }, ms); };
			var stop = function () { if (timer) { window.clearInterval(timer); timer = null; } };
			el.addEventListener('mouseenter', stop); el.addEventListener('mouseleave', start);
			el.addEventListener('focusin', stop); el.addEventListener('focusout', start);
			start();
		}
	}

	/* Form: progressive enhancement; works without JS through admin-post. */
	function form(el) {
		var status = el.querySelector('.wee-form__status'), btn = el.querySelector('.wee-form__submit');
		el.addEventListener('submit', function (e) {
			var bad = null;
			Array.prototype.forEach.call(el.querySelectorAll('[required]'), function (f) {
				var ok = f.value.trim() !== '' && (f.type !== 'email' || /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(f.value));
				f.classList.toggle('is-invalid', !ok); f.setAttribute('aria-invalid', ok ? 'false' : 'true');
				if (!ok && !bad) { bad = f; }
			});
			if (bad) { e.preventDefault(); status.textContent = 'Please complete the highlighted fields.'; bad.focus(); return; }
			if (!window.fetch || !window.FormData) { return; }
			e.preventDefault();
			var data = new FormData(el); data.append('wee_ajax', '1'); btn.disabled = true;
			window.fetch(el.action, { method: 'POST', body: data, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (j) { status.textContent = j.message || ''; if (j.ok) { el.reset(); } })
				.catch(function () { status.textContent = 'The message could not be sent.'; })
				.then(function () { btn.disabled = false; });
		});
	}

	/* Motion effects */
	function motion() {
		var list = d.querySelectorAll('[class*="wee-fx-"]');
		if (!list.length) { return; }
		d.documentElement.classList.add('js-wee-fx');
		if (reduce || !('IntersectionObserver' in window)) { Array.prototype.forEach.call(list, function (n) { n.classList.add('is-in'); }); return; }
		var io = new IntersectionObserver(function (items) {
			items.forEach(function (it) { if (it.isIntersecting) { it.target.classList.add('is-in'); io.unobserve(it.target); } });
		}, { threshold: 0.15 });
		Array.prototype.forEach.call(list, function (n) { io.observe(n); });
	}

	function init() {
		Array.prototype.forEach.call(d.querySelectorAll('[data-wee-popup]'), popup);
		Array.prototype.forEach.call(d.querySelectorAll('[data-wee-offcanvas]'), offcanvas);
		Array.prototype.forEach.call(d.querySelectorAll('[data-wee-slider]'), slider);
		Array.prototype.forEach.call(d.querySelectorAll('[data-wee-form]'), form);
		motion();
	}
	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
