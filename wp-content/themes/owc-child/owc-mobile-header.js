/* Phone header: put the logo (linking to the home page) in the sticky Max Mega Menu bar.
   The logo is cloned from the Divi header's own logo image so there is one source of truth
   (it is hidden on phones there). Safe to run everywhere: it only acts if both exist. */
( function () {
	'use strict';

	function init() {
		var bar = document.querySelector( '#mega-menu-wrap-primary-menu .mega-menu-toggle' );
		var src = document.querySelector( '.et_pb_menu__logo img' );
		if ( ! bar || ! src || bar.querySelector( '.owc-mobile-logo' ) ) {
			return;
		}

		var url = src.getAttribute( 'data-src' ) || src.currentSrc || src.getAttribute( 'src' );
		if ( ! url || 0 === url.indexOf( 'data:' ) ) {
			return;
		}

		var link = document.createElement( 'a' );
		link.className = 'owc-mobile-logo';
		link.href = ( window.owcMobileHeader && window.owcMobileHeader.home ) || '/';
		link.setAttribute( 'aria-label', 'Optimum Wellness Centres — home' );

		var img = document.createElement( 'img' );
		img.src = url;
		img.alt = 'Optimum Wellness Centres';
		img.width = 286;
		img.height = 91;
		img.decoding = 'async';
		link.appendChild( img );

		bar.insertBefore( link, bar.firstChild );

		// When the menu opens, bring the bar to the top of the screen first. At the top of a
		// page it sits below the promo banner, so the menu panel (which fills the screen
		// under the bar and scrolls inside itself) would otherwise run off the bottom.
		if ( 'MutationObserver' in window ) {
			new MutationObserver( function () {
				if ( bar.classList.contains( 'mega-menu-open' ) ) {
					var top = bar.getBoundingClientRect().top;
					if ( top > 1 ) {
						window.scrollTo( 0, ( window.pageYOffset || 0 ) + top );
					}
				}
			} ).observe( bar, { attributes: true, attributeFilter: [ 'class' ] } );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
