/* Careers page event-photo slideshow: scroll-snap track + prev/next buttons +
   gentle autoplay (paused on hover/focus, off for reduced-motion users). */
( function () {
	var root = document.querySelector( '[data-owc-gallery]' );
	if ( ! root ) { return; }
	var track = root.querySelector( '.owc-careers-track' );
	var slides = track.children;
	if ( slides.length < 2 ) { return; }

	function step( dir ) {
		var w = slides[ 0 ].getBoundingClientRect().width + 12;
		var atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
		if ( dir > 0 && atEnd ) { track.scrollTo( { left: 0, behavior: 'smooth' } ); return; }
		track.scrollBy( { left: dir * w, behavior: 'smooth' } );
	}

	root.querySelectorAll( '[data-dir]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () { step( parseInt( b.getAttribute( 'data-dir' ), 10 ) ); } );
	} );

	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) { return; }
	var paused = false, timer = setInterval( function () { if ( ! paused ) { step( 1 ); } }, 4000 );
	[ 'mouseenter', 'focusin', 'touchstart' ].forEach( function ( e ) { root.addEventListener( e, function () { paused = true; }, { passive: true } ); } );
	[ 'mouseleave', 'focusout' ].forEach( function ( e ) { root.addEventListener( e, function () { paused = false; } ); } );
} )();
