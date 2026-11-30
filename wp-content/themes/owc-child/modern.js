/* OWC modern layer behaviour. See modern.css and owc-custom/includes/modern-shell.php. */
(function () {
	'use strict';

	var doc = document.documentElement;
	var body = document.body;

	/* Scroll state: header shadow, hide the floating button at the very top,
	   tuck the mobile bar away while scrolling down. */
	var lastY = window.scrollY;
	function onScroll() {
		var y = window.scrollY;
		body.classList.toggle('owc-scrolled', y > 8);
		body.classList.toggle('owc-at-top', y < 240);
		if (Math.abs(y - lastY) > 6) {
			body.classList.toggle('owc-scroll-down', y > lastY && y > 400);
			lastY = y;
		}
	}
	window.addEventListener('scroll', onScroll, { passive: true });
	onScroll();

	/* Phone quick bar (Call / Book a visit): the handle tucks it down to a visible
	   strip; tapping the handle or the strip brings it back. Remembered per browser. */
	var bar = document.querySelector('.owc-mobile-bar');
	var tuck = bar && bar.querySelector('[data-owc-bar-tuck]');
	if (bar && tuck) {
		var setTucked = function (on, save) {
			body.classList.toggle('owc-bar-tucked', on);
			tuck.setAttribute('aria-expanded', on ? 'false' : 'true');
			tuck.setAttribute('aria-label', on ? 'Show quick actions' : 'Hide quick actions');
			if (save) { try { localStorage.setItem('owcBarTucked', on ? '1' : '0'); } catch (e) {} }
		};
		var saved = null;
		try { saved = localStorage.getItem('owcBarTucked'); } catch (e) {}
		setTucked(saved === '1', false);
		tuck.addEventListener('click', function (e) {
			e.stopPropagation();
			var tucked = body.classList.contains('owc-bar-tucked') || body.classList.contains('owc-scroll-down');
			if (tucked) { body.classList.remove('owc-scroll-down'); setTucked(false, true); } else { setTucked(true, true); }
		});
		bar.addEventListener('click', function (e) {
			if (tuck.contains(e.target)) return; // the handle has its own toggle
			if (body.classList.contains('owc-bar-tucked') || body.classList.contains('owc-scroll-down')) {
				e.preventDefault();
				body.classList.remove('owc-scroll-down');
				setTucked(false, true);
			}
		}, true);
	}

	/* Maroon Divi slabs -> deep night bands. Detected by computed colour so it
	   works on every page without per-page CSS. */
	function isMaroon(rgb) {
		var m = rgb && rgb.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?/);
		if (!m || (m[4] !== undefined && +m[4] < 0.5)) return false;
		var r = +m[1], g = +m[2], b = +m[3];
		return r >= 60 && r <= 120 && g <= 40 && b >= 30 && b <= 90 && r > b;
	}
	function tagDark() {
		document.querySelectorAll('#main-content .et_pb_section, #main-content .et_pb_row, #main-content .et_pb_column').forEach(function (el) {
			if (/hero/i.test(el.className)) return;
			var cs = getComputedStyle(el);
			/* Leave photo/gradient backgrounds alone (service heroes sit on maroon under an image). */
			if (/url\(/.test(cs.backgroundImage)) return;
			/* Two-tone gradient backgrounds that include the maroon (e.g. the gift-card band):
			   drop the split so the dark column can stand alone as a card. */
			if (/gradient/.test(cs.backgroundImage) && /rgb\((8\d|9\d), (1\d|2\d), (5\d|6\d)\)/.test(cs.backgroundImage)) { el.classList.add('owc-split-fix'); return; }
			if (!el.classList.contains('owc-dark') && isMaroon(cs.backgroundColor)) el.classList.add('owc-dark');
		});
	}
	/* Divi defers some module CSS (including background photos) until after
	   load, so only judge colours once everything has arrived. */
	if (document.readyState === 'complete') { tagDark(); } else { window.addEventListener('load', function () { tagDark(); setTimeout(tagDark, 600); }); }

	/* Promo bar (injected by Simple Banner): stacked lines -> one line. */
	function reflowBanner() {
		var text = document.querySelector('#simple-banner .simple-banner-text');
		if (!text || text.dataset.owcReflowed) return !!text;
		text.dataset.owcReflowed = '1';
		var brs = text.querySelectorAll('br');
		brs.forEach(function (br) {
			/* Is there any visible text after this <br>, anywhere in the banner? */
			var r = document.createRange();
			r.setStartAfter(br);
			r.setEnd(text, text.childNodes.length);
			var after = r.toString().replace(/\u00a0/g, ' ').trim();
			if (after) {
				var sep = document.createElement('span');
				sep.className = 'owc-banner-sep';
				sep.textContent = '·';
				br.replaceWith(sep);
			} else {
				br.remove();
			}
		});
		return true;
	}
	if (!reflowBanner()) {
		var mo = new MutationObserver(function () { if (reflowBanner()) mo.disconnect(); });
		mo.observe(body, { childList: true, subtree: true });
		setTimeout(function () { mo.disconnect(); }, 8000);
	}

	/* Booking sheet. */
	var sheet = document.getElementById('owc-book-sheet');
	if (sheet && typeof sheet.showModal === 'function') {
		var openSheet = function (e) {
			if (e && (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey)) return;
			if (e) e.preventDefault();
			if (sheet.open) return;
			updateBadges();
			sheet.showModal();
			doc.classList.add('owc-sheet-open');
			var f = sheet.querySelector('[data-owc-book-filter]');
			if (f && window.matchMedia('(min-width: 768px)').matches) f.focus();
		};
		var closeSheet = function () { sheet.close(); };
		sheet.addEventListener('close', function () { doc.classList.remove('owc-sheet-open'); });
		sheet.addEventListener('click', function (e) { if (e.target === sheet) closeSheet(); });
		document.querySelectorAll('[data-owc-book-open]').forEach(function (b) { b.addEventListener('click', openSheet); });
		sheet.querySelectorAll('[data-owc-book-close]').forEach(function (b) { b.addEventListener('click', closeSheet); });
		/* Header "Book Online" (last top-level item) opens the sheet too; its own
		   link still works if JS fails. */
		document.querySelectorAll('.et-l--header .et-menu > li:last-child > a, .mega-menu-item a[href*="juvonno"]').forEach(function (a) {
			if (/book/i.test(a.textContent)) a.addEventListener('click', openSheet);
		});
		var filter = sheet.querySelector('[data-owc-book-filter]');
		if (filter) {
			filter.addEventListener('input', function () {
				var q = filter.value.trim().toLowerCase();
				var matches = 0;
				sheet.querySelectorAll('.owc-book-clinic').forEach(function (li) {
					li.hidden = !!q && li.dataset.name.indexOf(q) === -1;
					if (!li.hidden) matches++;
				});
				var empty = sheet.querySelector('[data-owc-book-empty]');
				if (empty) empty.hidden = matches > 0;
			});
		}
	}

	/* "Open now · until 7 PM" badges from each clinic's hours. Uses the
	   clinics' own time zone (Calgary), not the visitor's. */
	function calgaryNow() {
		try {
			var parts = new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Edmonton', weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date());
			var o = {};
			parts.forEach(function (p) { o[p.type] = p.value; });
			var days = { Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 };
			return { day: days[o.weekday], mins: (+o.hour) * 60 + (+o.minute) };
		} catch (err) {
			var d = new Date();
			return { day: d.getDay(), mins: d.getHours() * 60 + d.getMinutes() };
		}
	}
	function toMins(t) { var p = t.split(':'); return (+p[0]) * 60 + (+p[1]); }
	function fmt(t) {
		var m = toMins(t), h = Math.floor(m / 60), mm = m % 60;
		var ap = h >= 12 ? 'PM' : 'AM'; h = h % 12 || 12;
		return h + (mm ? ':' + (mm < 10 ? '0' : '') + mm : '') + ' ' + ap;
	}
	function updateBadges() {
		var now = calgaryNow();
		document.querySelectorAll('[data-hours]').forEach(function (el) {
			var badge = el.querySelector('[data-owc-open-badge]');
			if (!badge) return;
			var hours;
			try { hours = JSON.parse(el.dataset.hours); } catch (e) { return; }
			var today = hours[now.day] || hours[String(now.day)];
			var text, open = false;
			if (today && now.mins >= toMins(today[0]) && now.mins < toMins(today[1])) {
				open = true; text = 'Open now · until ' + fmt(today[1]);
			} else if (today && now.mins < toMins(today[0])) {
				text = 'Opens today ' + fmt(today[0]);
			} else {
				text = 'Closed now';
				for (var i = 1; i <= 7; i++) {
					var d = (now.day + i) % 7, h = hours[d] || hours[String(d)];
					if (h) { text = 'Opens ' + (i === 1 ? 'tomorrow' : ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][d]) + ' ' + fmt(h[0]); break; }
				}
			}
			badge.textContent = text;
			badge.classList.toggle('is-open', open);
		});
	}
	updateBadges();
	// Hidden booking dialogs and background tabs do not need minute-by-minute DOM updates.
	setInterval(function () {
		if (document.hidden) return;
		if (sheet && sheet.open || document.querySelector('[data-hours]:not(.owc-book-clinic)')) updateBadges();
	}, 60000);
	document.addEventListener('visibilitychange', function () {
		if (!document.hidden && sheet && sheet.open) updateBadges();
	});

})();

/* Homepage hero: give every slide's text block the width of the widest one, and line the
   mission line + slide dashes up with its left edge (see homepage.css "Hero alignment"). */
(function () {
	var hero = document.querySelector('.owc-homepage .owc-hero, .owc-hero');
	if (!hero) return;
	function align() {
		var inners = hero.querySelectorAll('.owc-hero-inner');
		if (!inners.length) return;
		if (!window.matchMedia('(min-width: 768px)').matches) {
			hero.style.removeProperty('--hero-inner-w');
			hero.style.removeProperty('--hero-edge');
			return;
		}
		hero.style.removeProperty('--hero-inner-w');
		var widest = 0;
		inners.forEach(function (el) { widest = Math.max(widest, el.getBoundingClientRect().width); });
		hero.style.setProperty('--hero-inner-w', Math.ceil(widest) + 'px');
		var active = hero.querySelector('.owc-hero-slot.is-active .owc-hero-inner') || inners[0];
		var edge = active.getBoundingClientRect().left - hero.getBoundingClientRect().left;
		hero.style.setProperty('--hero-edge', edge + 'px');
	}
	align();
	window.addEventListener('load', align);
	window.addEventListener('resize', function () { clearTimeout(align.t); align.t = setTimeout(align, 120); });
	if (document.fonts && document.fonts.ready) document.fonts.ready.then(align);
	// Widgets and the scrollbar can change the panel width after window load.
	if (window.ResizeObserver) {
		var panel = hero.querySelector('.owc-hero-content');
		if (panel) new ResizeObserver(align).observe(panel);
	}
})();
