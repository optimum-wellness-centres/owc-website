/**
 * [owc_home_intro]: sliding phrase carousel (Splide), entrance fade and stat count-up.
 * Without JS (or with reduced motion) the first phrase and final numbers
 * show, fully visible.
 */
(function () {
	'use strict';

	var root = document.querySelector('.owc-intro');
	if (!root) return;
	if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

	// The box is as wide as the longest phrase, so most phrases leave blank
	// space at its right edge and the line looks left-heavy. Nudge the line
	// right by half the average blank space (desktop only; phones stack it).
	var sub = root.querySelector('.owc-intro-sub');
	function centreLine() {
		var sizer = root.querySelector('.owc-intro-sizer');
		var slides = root.querySelectorAll('.owc-intro-word:not(.splide__slide--clone)');
		if (!sub || !sizer || !slides.length) return;
		var total = 0;
		Array.prototype.forEach.call(slides, function (el) {
			var range = document.createRange();
			range.selectNodeContents(el);
			total += range.getBoundingClientRect().width;
		});
		var longest = sizer.getBoundingClientRect().width;
		sub.style.setProperty('--owc-shift', Math.max(0, (longest - total / slides.length) / 2).toFixed(1) + 'px');
	}
	if (document.fonts && document.fonts.ready) document.fonts.ready.then(centreLine);
	else centreLine();

	// Phrase: vertical Splide carousel, looping, quick swaps.
	var carousel = root.querySelector('[data-owc-words]');
	if (carousel && window.Splide) {
		new Splide(carousel, {
			type: 'loop',
			direction: 'ttb',
			height: '1.3em',
			perPage: 1,
			arrows: false,
			pagination: false,
			drag: false,
			keyboard: false,
			speed: 225,
			easing: 'cubic-bezier(0.65, 0, 0.35, 1)',
			autoplay: true,
			interval: 750,
			pauseOnHover: false,
			pauseOnFocus: false
		}).mount();
	}

	// Count-up: ease-out from 0 to the server-rendered number (thousands
	// separators and "+" suffix kept throughout).
	function countUp(el) {
		var target = parseFloat(el.getAttribute('data-count'));
		var suffix = el.getAttribute('data-suffix') || '';
		var start = null;
		function tick(ts) {
			start = start === null ? ts : start;
			var p = Math.min((ts - start) / 1300, 1);
			var n = Math.round(target * (1 - Math.pow(1 - p, 3)));
			el.textContent = n.toLocaleString('en-CA') + suffix;
			if (p < 1) requestAnimationFrame(tick);
		}
		requestAnimationFrame(tick);
	}

	// Entrance: arm (hide), then reveal once the block is on screen.
	if (!('IntersectionObserver' in window)) return;
	root.classList.add('owc-intro--armed');
	var io = new IntersectionObserver(function (entries) {
		if (!entries[0].isIntersecting) return;
		io.disconnect();
		root.classList.add('owc-intro--in');
		root.querySelectorAll('[data-count]').forEach(countUp);
	}, { threshold: 0.25 });
	io.observe(root);
})();
