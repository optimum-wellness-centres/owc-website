/**
 * Homepage hero carousel — see home-hero.php for why this is standalone
 * instead of a Divi slider.
 *
 * Two cycles per .owc-hero:
 *  - slot rotation: which of the .owc-hero-slot panels is visible
 *    (data-slot-interval, ms)
 *  - media swap: within whichever slot is active, which of its two
 *    .owc-hero-media-item elements (video or photo) is showing
 *    (data-media-interval, ms) — this is what makes a video-pair slot
 *    "swap back and forth" while it's on screen.
 *
 * Each slot's media cycle is scoped to that slot being active: it starts
 * fresh at item 0 the moment the slot becomes active, and is stopped
 * (interval cleared, any video paused) the moment the slot goes inactive.
 * An earlier version ran every slot's media timer continuously from page
 * load regardless of visibility, which caused two bugs: with
 * slot-interval an exact multiple of media-interval, a slot's own timer
 * would land on the same tick as the slot-rotation timer, so right as a
 * slot faded out it would *also* swap back to its first video — a third,
 * unwanted glimpse of it right before the next slide. It also meant a
 * hidden slot's video kept quietly playing/advancing the whole time it
 * was off-screen, so it came back from a drifted position instead of
 * its own start. Scoping the timer to "only while active, always reset
 * to item 0 on activation" removes both: nothing plays or advances
 * while a slot is hidden, and a slot's videos are shown in a fixed,
 * repeatable order every time — never a third repeat.
 */
(function () {
	// Seeking a paused video back to 0 and calling play() doesn't put a
	// frame on screen instantly — there's a brief decode/seek gap where
	// the element still shows its last frame or the poster. Toggling
	// `is-active` (and so starting the opacity crossfade) right at that
	// moment meant the fade-in spent its first beat crossing into a
	// near-static poster frame instead of live video, which read as a
	// harder cut than before. `reveal` is only called once the browser's
	// `playing` event confirms frames are actually advancing — with a
	// short fallback timer in case that event is ever slow to fire —
	// so the crossfade always starts against real motion.
	function cancelVideoActivation(video) {
		if (video._owcCancelActivation) video._owcCancelActivation();
	}

	function activateVideo(video, reveal) {
		cancelVideoActivation(video);
		hydratePoster(video);
		video.muted = true;
		video.defaultMuted = true;
		video.playsInline = true;
		video.preload = 'auto';
		var cancelled = false;
		function cleanup() { video.removeEventListener('playing', fire); }
		function fire() {
			if (cancelled) return;
			cancelled = true;
			cleanup();
			reveal();
		}
		video._owcCancelActivation = function () { cancelled = true; cleanup(); };
		video.addEventListener('playing', fire);
		// Retain buffered playback position: seeking to zero on every activation
		// introduces an avoidable Safari decode/seek gap.
		var promise = video.play();
		if (promise && promise.catch) promise.catch(function () { cleanup(); });
	}

	// The inactive item in a video slot ships with preload="none" (see
	// home-hero.php) so it doesn't compete with the LCP poster/critical CSS
	// on page load. Once the browser is idle post-paint, kick off its
	// download anyway — there's still ~8s before the media swap needs it.
	function idlePreload(video) {
		if (video.dataset.idlePreload) return;
		video.dataset.idlePreload = '1';

		function start() {
			hydratePoster(video);
			video.preload = 'auto';
			// Never reset a clip that became active while this idle task waited.
			if (video.paused && video.networkState === 0) video.load();
		}

		if ('requestIdleCallback' in window) {
			requestIdleCallback(start, { timeout: 4000 });
		} else {
			setTimeout(start, 2000);
		}
	}

	// Videos other than the very first ship with their poster in data-poster and
	// preload="none" (see home-hero.php), so hidden slides cost nothing on page load.
	function hydratePoster(video) {
		var poster = video.getAttribute('data-poster');
		if (poster) {
			video.setAttribute('poster', poster);
			video.removeAttribute('data-poster');
		}
	}

	// Load every video in a slot ahead of time (called for the slot that comes next).
	function preloadSlotVideos(slot) {
		Array.prototype.forEach.call(slot.querySelectorAll('video'), idlePreload);
	}

	// Phones: skip the slides flagged data-mobile="skip" (the three-clips-in-one video) and
	// order the rest by data-mobile-order, so the hero is lighter and shorter there. Done in JS
	// (not PHP) because the page HTML is cached and shared between desktop and phone visitors.
	// Videos in removed slides were never downloaded (preload="none"), so nothing is wasted.
	function applyMobileLayout(hero) {
		if (!window.matchMedia || !window.matchMedia('(max-width: 767px)').matches) return;

		var allSlots = Array.prototype.slice.call(hero.querySelectorAll('.owc-hero-slot'));
		var dotsWrap = hero.querySelector('.owc-hero-dots');
		var dots = Array.prototype.slice.call(hero.querySelectorAll('.owc-hero-dot'));

		allSlots.forEach(function (slot, i) {
			if ('skip' === slot.getAttribute('data-mobile')) {
				slot.parentNode.removeChild(slot);
				if (dots[i] && dots[i].parentNode) dots[i].parentNode.removeChild(dots[i]);
			}
		});

		var kept = Array.prototype.slice.call(hero.querySelectorAll('.owc-hero-slot'));
		kept
			.slice()
			.sort(function (a, b) {
				return (parseInt(a.getAttribute('data-mobile-order'), 10) || 99) - (parseInt(b.getAttribute('data-mobile-order'), 10) || 99);
			})
			.forEach(function (slot) {
				hero.insertBefore(slot, dotsWrap || null);
			});

		// The first slide must be the one marked active (and the one whose video loaded eagerly).
		var ordered = Array.prototype.slice.call(hero.querySelectorAll('.owc-hero-slot'));
		ordered.forEach(function (slot, i) {
			slot.classList.toggle('is-active', 0 === i);
		});
	}

	function initHero(hero) {
		applyMobileLayout(hero);

		var slots = Array.prototype.slice.call(hero.querySelectorAll('.owc-hero-slot'));
		var dots = Array.prototype.slice.call(hero.querySelectorAll('.owc-hero-dot'));
		if (!slots.length) return;

		var slotInterval = parseInt(hero.getAttribute('data-slot-interval'), 10) || 9000;
		var mediaInterval = parseInt(hero.getAttribute('data-media-interval'), 10) || 4000;
		var activeSlotIndex = 0;
		var slotTimer = null;
		var paused = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
		var motionButton = hero.querySelector('[data-hero-motion]');

		var slotMediaItems = slots.map(function (slot) {
			return Array.prototype.slice.call(slot.querySelectorAll('.owc-hero-media-item'));
		});
		var slotMediaTimers = slots.map(function () {
			return null;
		});
		var slotMediaIndex = slots.map(function () {
			return 0;
		});

		function stopSlotMedia(index) {
			if (slotMediaTimers[index]) {
				clearInterval(slotMediaTimers[index]);
				slotMediaTimers[index] = null;
			}
			slotMediaItems[index].forEach(function (item) {
				if (item.tagName === 'VIDEO') { cancelVideoActivation(item); item.pause(); }
			});
		}

		function startSlotMedia(index) {
			var items = slotMediaItems[index];
			if (!items.length) return;
			if (paused) {
				items.forEach(function (item) { if (item.tagName === 'VIDEO') hydratePoster(item); });
				stopSlotMedia(index);
				return;
			}

			// Lazy loading: this slot's videos load now (play() fetches the visible one anyway),
			// and the next slot's videos are warmed up during idle time, a full slide ahead.
			items.forEach(function (item) {
				if (item.tagName === 'VIDEO') hydratePoster(item);
			});
			if (slots.length > 1) preloadSlotVideos(slots[(index + 1) % slots.length]);

			slotMediaIndex[index] = 0;
			items.forEach(function (item, i) {
				if (0 === i) {
					item.classList.add('is-active');
					if (item.tagName === 'VIDEO') activateVideo(item, function () {});
				} else {
					item.classList.remove('is-active');
					if (item.tagName === 'VIDEO') {
						item.pause();
						idlePreload(item);
					}
				}
			});

			if (items.length < 2) return;

			slotMediaTimers[index] = setInterval(function () {
				var current = slotMediaIndex[index];
				var next = (current + 1) % items.length;
				var outgoing = items[current];
				var incoming = items[next];

				function swap() {
					if (activeSlotIndex !== index || paused) return;
					outgoing.classList.remove('is-active');
					incoming.classList.add('is-active');
					if (outgoing.tagName === 'VIDEO') outgoing.pause();
				}

				// Outgoing stays fully visible until incoming is actually
				// playing, then both toggle together — otherwise there'd
				// be a brief gap with neither marked active while
				// incoming's video was still spinning up.
				if (incoming.tagName === 'VIDEO') {
					activateVideo(incoming, swap);
				} else {
					swap();
				}

				slotMediaIndex[index] = next;
			}, mediaInterval);
		}

		function goToSlot(index) {
			slots[activeSlotIndex].classList.remove('is-active');
			if (dots[activeSlotIndex]) dots[activeSlotIndex].classList.remove('is-active');
			stopSlotMedia(activeSlotIndex);

			activeSlotIndex = index;
			slots[activeSlotIndex].classList.add('is-active');
			if (dots[activeSlotIndex]) dots[activeSlotIndex].classList.add('is-active');
			startSlotMedia(activeSlotIndex);
		}

		function startSlotRotation() {
			if (slotTimer) clearInterval(slotTimer);
			if (paused) return;
			slotTimer = setInterval(function () {
				goToSlot((activeSlotIndex + 1) % slots.length);
			}, slotInterval);
		}

		dots.forEach(function (dot, index) {
			dot.addEventListener('click', function () {
				goToSlot(index);
				startSlotRotation();
			});
		});

		// Prev/next arrows and touch swipe. Both reset the auto-rotation timer, same as a dot click.
		function step(delta) {
			goToSlot((activeSlotIndex + delta + slots.length) % slots.length);
			startSlotRotation();
		}

		Array.prototype.forEach.call(hero.querySelectorAll('[data-hero-step]'), function (btn) {
			if (slots.length < 2) {
				btn.style.display = 'none';
				return;
			}
			btn.addEventListener('click', function () {
				step(parseInt(btn.getAttribute('data-hero-step'), 10));
			});
		});

		// Swipe: a mostly-horizontal drag of 50px+ changes slide; vertical drags still scroll the
		// page (the CSS sets touch-action: pan-y on the hero).
		var touchStartX = 0;
		var touchStartY = 0;
		hero.addEventListener(
			'touchstart',
			function (e) {
				if (e.touches.length !== 1) return;
				touchStartX = e.touches[0].clientX;
				touchStartY = e.touches[0].clientY;
			},
			{ passive: true }
		);
		hero.addEventListener(
			'touchend',
			function (e) {
				if (slots.length < 2 || !e.changedTouches.length) return;
				var dx = e.changedTouches[0].clientX - touchStartX;
				var dy = e.changedTouches[0].clientY - touchStartY;
				if (Math.abs(dx) >= 50 && Math.abs(dx) > Math.abs(dy) * 1.5) {
					step(dx < 0 ? 1 : -1);
				}
			},
			{ passive: true }
		);

		function updateMotionButton() {
			if (!motionButton) return;
			motionButton.textContent = paused ? 'Play motion' : 'Pause motion';
			motionButton.setAttribute('aria-label', paused ? 'Play slideshow and video' : 'Pause slideshow and video');
		}
		if (motionButton) {
			motionButton.addEventListener('click', function () {
				paused = !paused;
				if (paused) {
					if (slotTimer) clearInterval(slotTimer);
					stopSlotMedia(activeSlotIndex);
				} else {
					startSlotMedia(activeSlotIndex);
					startSlotRotation();
				}
				updateMotionButton();
			});
		}
		document.addEventListener('visibilitychange', function () {
			if (document.hidden) {
				if (slotTimer) clearInterval(slotTimer);
				stopSlotMedia(activeSlotIndex);
			} else if (!paused) {
				startSlotMedia(activeSlotIndex);
				startSlotRotation();
			}
		});
		updateMotionButton();
		startSlotMedia(activeSlotIndex);
		startSlotRotation();
	}

	// Wide layout: rotating word in the shared headline (quick vertical swap,
	// like the old intro line). Reduced motion: the first word just stays.
	function initWords(hero) {
		var box = hero.querySelector('[data-owc-hero-words]');
		if (!box) return;
		if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
		var words = Array.prototype.slice.call(box.querySelectorAll('.owc-hero-rot-word'));
		if (words.length < 2) return;
		var i = 0;
		var timer = null;
		function next() {
			var cur = words[i];
			i = (i + 1) % words.length;
			var nxt = words[i];
			nxt.classList.add('no-anim');
			nxt.classList.remove('is-leaving');
			void nxt.offsetWidth; // park it below without animating
			nxt.classList.remove('no-anim');
			cur.classList.remove('is-active');
			cur.classList.add('is-leaving');
			nxt.classList.add('is-active');
		}
		function start() { if (!timer) timer = setInterval(next, 975); }
		function stop() { clearInterval(timer); timer = null; }
		document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); else start(); });
		start();
	}

	document.addEventListener('DOMContentLoaded', function () {
		Array.prototype.slice.call(document.querySelectorAll('.owc-hero')).forEach(initWords);
	});

	document.addEventListener('DOMContentLoaded', function () {
		Array.prototype.slice.call(document.querySelectorAll('.owc-hero')).forEach(initHero);
	});
})();
