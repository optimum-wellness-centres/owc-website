/* Service pages: keep the "On this page" bar under the sticky header and highlight the section in view. */
(function () {
	'use strict';
	var nav = document.querySelector('.owc-svc-nav');
	if (!nav) return;

	/* Divi clones the sticky header section and fixes the clone; measure whichever copy is fixed at the top. */
	function headerHeight() {
		var bottom = 0;
		document.querySelectorAll('.et-l--header .et_pb_section').forEach(function (s) {
			var cs = getComputedStyle(s);
			if (cs.position === 'fixed' || cs.position === 'sticky') {
				var r = s.getBoundingClientRect();
				if (r.top <= 1 && r.bottom > bottom) bottom = r.bottom;
			}
		});
		return Math.round(bottom);
	}
	var lastOffset = -1;
	var offsetFrame = 0;
	function setOffset() {
		offsetFrame = 0;
		var height = headerHeight();
		if (height === lastOffset) return;
		lastOffset = height;
		document.documentElement.style.setProperty('--owc-header-h', height + 'px');
	}
	function scheduleOffset() {
		if (!offsetFrame) offsetFrame = window.requestAnimationFrame(setOffset);
	}
	setOffset();
	window.addEventListener('scroll', scheduleOffset, { passive: true });
	window.addEventListener('resize', scheduleOffset);

	var links = Array.prototype.slice.call(nav.querySelectorAll('a[href^="#"]'));
	var targets = links.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); });
	if (!('IntersectionObserver' in window)) return;
	var visible = {};
	var io = new IntersectionObserver(function (entries) {
		entries.forEach(function (e) { visible[e.target.id] = e.isIntersecting; });
		var active = null;
		targets.forEach(function (t) { if (t && visible[t.id] && !active) active = t.id; });
		links.forEach(function (a) {
			var on = a.getAttribute('href') === '#' + active;
			a.classList.toggle('is-active', on);
			if (on && a.scrollIntoView && nav.matches(':hover') === false) {
				var list = a.parentNode.parentNode;
				list.scrollTo({ left: a.offsetLeft - 40, behavior: 'smooth' });
			}
		});
	}, { rootMargin: '-25% 0px -60% 0px' });
	targets.forEach(function (t) { if (t) io.observe(t); });
})();
