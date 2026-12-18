/* Carousels for [slide-anything] (owc-custom/includes/sa-slider.php). */
(function () {
	'use strict';
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function init(root) {
		var cfg = {};
		try { cfg = JSON.parse(root.getAttribute('data-owc-sa') || '{}'); } catch (e) {}
		var track = root.querySelector('.owc-sa__track');
		var items = track ? track.children : [];
		var dotsEl = root.querySelector('.owl-dots');
		var nav = root.querySelector('.owc-sa__nav');
		if (!track || !items.length) { return; }

		function perView() {
			var n = parseInt(getComputedStyle(track).getPropertyValue('--n'), 10);
			return Math.max(1, Math.min(items.length, n || 1));
		}
		function step() { return items[0].getBoundingClientRect().width || 1; }
		function maxIndex() { return Math.max(0, items.length - perView()); }
		function index() { return Math.min(maxIndex(), Math.round(track.scrollLeft / step())); }
		function atEnd() { return track.scrollLeft >= track.scrollWidth - track.clientWidth - 2; }
		function go(i) { track.scrollTo({ left: Math.max(0, Math.min(maxIndex(), i)) * step() }); }
		function next() { if (atEnd()) { if (cfg.loop) { go(0); } } else { go(index() + 1); } }
		function prev() { if (index() <= 0) { if (cfg.loop) { go(maxIndex()); } } else { go(index() - 1); } }

		var pages = 0;
		function buildDots() {
			var p = Math.ceil(items.length / perView());
			var scrollable = items.length > perView();
			if (nav) { nav.hidden = !scrollable; }
			if (!dotsEl) { return; }
			dotsEl.hidden = !scrollable;
			if (p === pages) { return; }
			pages = p;
			dotsEl.innerHTML = '';
			for (var i = 0; i < p; i++) {
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'owl-dot';
				b.setAttribute('aria-label', 'Go to slide group ' + (i + 1));
				b.appendChild(document.createElement('span'));
				b.addEventListener('click', (function (k) { return function () { go(k * perView()); }; })(i));
				dotsEl.appendChild(b);
			}
			markDot();
		}
		function markDot() {
			if (!dotsEl || !pages) { return; }
			var a = atEnd() ? pages - 1 : Math.min(pages - 1, Math.round(index() / perView()));
			for (var i = 0; i < dotsEl.children.length; i++) {
				var on = i === a;
				dotsEl.children[i].classList.toggle('active', on);
				dotsEl.children[i].setAttribute('aria-current', on ? 'true' : 'false');
			}
		}

		if (nav) {
			nav.querySelector('.owc-sa__prev').addEventListener('click', prev);
			nav.querySelector('.owc-sa__next').addEventListener('click', next);
		}
		var raf = 0;
		track.addEventListener('scroll', function () {
			if (raf) { return; }
			raf = requestAnimationFrame(function () { raf = 0; markDot(); });
		}, { passive: true });
		track.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') { e.preventDefault(); next(); }
			if (e.key === 'ArrowLeft') { e.preventDefault(); prev(); }
		});
		var rt = 0;
		window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(buildDots, 150); });
		buildDots();

		// Autoplay: off for reduced motion, paused on hover/focus, off-screen or hidden tab.
		if (!cfg.autoplay || reduce) { return; }
		var hover = false, focus = false, visible = true;
		if (cfg.hover) {
			root.addEventListener('mouseenter', function () { hover = true; });
			root.addEventListener('mouseleave', function () { hover = false; });
		}
		root.addEventListener('focusin', function () { focus = true; });
		root.addEventListener('focusout', function () { focus = false; });
		root.addEventListener('touchstart', function () { focus = true; }, { passive: true });
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (en) { visible = en[0].isIntersecting; }).observe(root);
		}
		setInterval(function () {
			if (hover || focus || !visible || document.hidden || items.length <= perView()) { return; }
			next();
		}, Math.max(2000, cfg.autoplay));
	}

	function boot() {
		var els = document.querySelectorAll('[data-owc-sa]');
		for (var i = 0; i < els.length; i++) { init(els[i]); }
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
