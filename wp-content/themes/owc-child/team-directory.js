/**
 * Our Team directory: load a tile's hover (interior) photo only when it is
 * first needed — pointer enters, keyboard focus lands in the tile, or a touch
 * starts — instead of downloading every interior up front. The hover <img>
 * ships with a 1px placeholder src and the real URLs in data-src/data-srcset.
 */
(function () {
	function load(img) {
		if (!img || !img.dataset || !img.dataset.src) return;
		if (img.dataset.srcset) {
			img.srcset = img.dataset.srcset;
			if (img.dataset.sizes) img.sizes = img.dataset.sizes;
		}
		img.src = img.dataset.src;
		delete img.dataset.src;
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.owc-team-directory-item').forEach(function (item) {
			var hover = item.querySelector('.owc-team-directory-photo-hover');
			if (!hover) return;
			var once = function () { load(hover); };
			['pointerenter', 'focusin', 'touchstart'].forEach(function (type) {
				item.addEventListener(type, once, { once: true, passive: true });
			});
		});
	});
})();
