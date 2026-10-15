/**
 * Homepage hero carousel — see home-hero.php for why this is standalone
 * instead of a Divi slider.
 *
 * Two cycles per .owc-hero:
 *  - slot rotation: which of the 4 .owc-hero-slot panels is visible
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
	function activateVideo(video, reveal) {
		var revealed = false;

		function fire() {
			if (revealed) return;
			revealed = true;
			video.removeEventListener('playing', fire);
			reveal();
		}

		video.addEventListener('playing', fire);
		setTimeout(fire, 200);

		try {
			video.currentTime = 0;
		} catch (e) {
			// Ignored — some browsers throw if metadata isn't loaded yet;
			// play() below still works, it just won't seek to 0 first.
		}
		var playPromise = video.play();
		if (playPromise && playPromise.catch) playPromise.catch(function () {});
	}

	// The inactive item in a video slot ships with preload="none" (see
	// home-hero.php) so it doesn't compete with the LCP poster/critical CSS
	// on page load. Once the browser is idle post-paint, kick off its
	// download anyway — there's still ~8s before the media swap needs it.
	function idlePreload(video) {
		if (video.dataset.idlePreload) return;
		video.dataset.idlePreload = '1';

		function start() {
			video.preload = 'auto';
			video.load();
		}

		if ('requestIdleCallback' in window) {
			requestIdleCallback(start, { timeout: 4000 });
		} else {
			setTimeout(start, 2000);
		}
	}

	function initHero(hero) {
		var slots = Array.prototype.slice.call(hero.querySelectorAll('.owc-hero-slot'));
		var dots = Array.prototype.slice.call(hero.querySelectorAll('.owc-hero-dot'));
		if (!slots.length) return;

		var slotInterval = parseInt(hero.getAttribute('data-slot-interval'), 10) || 9000;
		var mediaInterval = parseInt(hero.getAttribute('data-media-interval'), 10) || 4000;
		var activeSlotIndex = 0;
		var slotTimer = null;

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
				if (item.tagName === 'VIDEO') item.pause();
			});
		}

		function startSlotMedia(index) {
			var items = slotMediaItems[index];
			if (!items.length) return;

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

		startSlotMedia(activeSlotIndex);
		startSlotRotation();
	}

	document.addEventListener('DOMContentLoaded', function () {
		Array.prototype.slice.call(document.querySelectorAll('.owc-hero')).forEach(initHero);
	});
})();
