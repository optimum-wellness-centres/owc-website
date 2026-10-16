/**
 * FAQ accordion (homepage, [et_pb_accordion]) — tap anywhere on an item to open or close it.
 *
 * Divi's own handler (js/custom.unified.js, bound on body) only reacts to the title row, and
 * deliberately does nothing when you tap the item that is already open, so one item stays
 * open for good. This replaces that behaviour for homepage accordions:
 *   - tapping anywhere on a closed item (title, padding, anywhere) opens it, and closes
 *     whichever item was open — still one at a time;
 *   - tapping anywhere on the open item (title or its text) closes it, so all can be shut;
 *   - links, buttons and form fields inside an answer keep working (no toggle), and selecting
 *     text to copy it does not toggle either.
 *
 * Ordering this relies on: the listener is bound on .et_pb_accordion itself, Divi's on body.
 * The accordion's runs first (closer ancestor) and calls stopPropagation() for every click it
 * handles, so Divi's handler never also fires and double-toggles. Uses Divi's own open/close
 * classes so its styling (the + / - icon, the open border) keeps working.
 */
(function () {
	var SPEED = 350;

	function setOpen(item, open) {
		var content = item.querySelector(':scope > .et_pb_toggle_content');
		if (!content) return;

		var done = function () {
			item.classList.toggle('et_pb_toggle_open', open);
			item.classList.toggle('et_pb_toggle_close', !open);
		};

		if (window.jQuery) {
			var $c = window.jQuery(content).stop(true, true);
			if (open) {
				done(); // switch the icon / border now, slide the text after
				$c.slideDown(SPEED);
			} else {
				$c.slideUp(SPEED, done);
			}
		} else {
			content.style.display = open ? 'block' : 'none';
			done();
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.et_pb_accordion').forEach(function (accordion) {
			accordion.addEventListener('click', function (e) {
				var item = e.target.closest('.et_pb_toggle');
				if (!item || !accordion.contains(item)) return;

				// links, buttons, fields in an answer behave normally
				if (e.target.closest('a, button, input, select, textarea, label')) return;

				// selecting text to copy it is not a tap on the item
				var sel = window.getSelection && window.getSelection();
				if (sel && !sel.isCollapsed && item.contains(sel.anchorNode)) return;

				e.preventDefault();
				e.stopPropagation();

				if (item.classList.contains('et_pb_toggle_open')) {
					setOpen(item, false);
					return;
				}

				accordion.querySelectorAll('.et_pb_toggle.et_pb_toggle_open').forEach(function (other) {
					if (other !== item) setOpen(other, false);
				});
				setOpen(item, true);
			});
		});
	});
})();
