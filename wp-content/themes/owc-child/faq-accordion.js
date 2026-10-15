/**
 * FAQ accordion (homepage, [et_pb_accordion]) — lets the open item close.
 *
 * Divi's own accordion click handler (js/custom.unified.js) deliberately
 * no-ops when you click an item that's already open:
 *   if ($module.hasClass('et_pb_toggle_open') || is_accordion_toggling) {
 *       return false;
 *   }
 * so with a plain accordion there's no native way to end up with every
 * item closed — one stays open permanently. This adds exactly the
 * missing case: closing the open item. Opening a closed item is left
 * entirely to Divi's own handler.
 *
 * Ordering this relies on: this listener is bound on .et_pb_accordion
 * itself, Divi's is bound on body. During the click's bubble phase the
 * accordion's listener runs first (closer ancestor), and — only for the
 * "already open" case — calls stopPropagation() so Divi's handler never
 * runs at all. For a closed item, this does nothing and the event
 * continues bubbling up to Divi's handler exactly as before.
 */
(function () {
	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.et_pb_accordion').forEach(function (accordion) {
			accordion.addEventListener('click', function (e) {
				var title = e.target.closest('.et_pb_toggle_title');
				if (!title) return;

				var item = title.closest('.et_pb_toggle');
				if (!item || !item.classList.contains('et_pb_toggle_open')) return;

				e.preventDefault();
				e.stopPropagation();

				var content = item.querySelector(':scope > .et_pb_toggle_content');
				if (!content) return;

				if (window.jQuery) {
					window.jQuery(content).stop(true, true).slideUp(700, function () {
						item.classList.remove('et_pb_toggle_open');
						item.classList.add('et_pb_toggle_close');
					});
				} else {
					content.style.display = 'none';
					item.classList.remove('et_pb_toggle_open');
					item.classList.add('et_pb_toggle_close');
				}
			});
		});
	});
})();
