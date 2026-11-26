/**
 * All-locations map on the Locations page. Marker data + Mapbox token are
 * localized as window.owcLocationsMapData by
 * owc_child_enqueue_locations_styles() in functions.php (token comes from
 * the owc_mapbox_token option — see that function for where to set it).
 * Uses Leaflet with Mapbox's raster tile endpoint for the actual basemap
 * imagery, so no separate mapping library (e.g. Mapbox GL JS) is needed.
 * Falls back to a desaturated plain OpenStreetMap layer if no token is
 * set, so the map still works (just looks dated) rather than breaking.
 */
document.addEventListener( 'DOMContentLoaded', function () {
	var el = document.getElementById( 'owc-locations-map' );
	if ( ! el || typeof L === 'undefined' ) {
		return;
	}

	var compact = el.getAttribute( 'data-compact' ) === 'true';
	function initMap() {
	var data    = window.owcLocationsMapData || {};
	var markers = data.markers || [];
	if ( ! markers.length ) {
		return;
	}

	// Full-bleed sizing in JS rather than a plain CSS 100vw: clientWidth
	// excludes the scrollbar's own width, so this doesn't leave a few px
	// of page overflow (and a permanent horizontal scrollbar) the way
	// 100vw did in most browsers. Measures the *parent's* position (not
	// the map element's own — that's being changed here, so re-reading it
	// on a later resize would measure our own previous offset instead of
	// where the content column actually is).
	function sizeFullBleed() {
		if ( compact ) { return; }
		var vw         = document.documentElement.clientWidth;
		var parentLeft = el.parentElement.getBoundingClientRect().left;
		el.style.width      = vw + 'px';
		el.style.marginLeft = -parentLeft + 'px';
	}
	sizeFullBleed();

	// attributionControl: false, then add our own below with prefix: false —
	// drops Leaflet's own "Leaflet 🇺🇦" vanity credit (not license-required;
	// Leaflet's BSD license doesn't require on-page attribution, just the
	// copyright notice already in the library file itself). The Mapbox/
	// OpenStreetMap credit added by the tile layer below stays — that one
	// *is* required by both providers' terms of service and can't be removed.
	var map = L.map( el, { scrollWheelZoom: !compact, attributionControl: false } );
	L.control.attribution( { prefix: false } ).addTo( map );

	if ( data.mapboxToken ) {
		L.tileLayer( 'https://api.mapbox.com/styles/v1/mapbox/streets-v12/tiles/{z}/{x}/{y}{r}?access_token=' + data.mapboxToken, {
			attribution: '&copy; <a href="https://www.mapbox.com/about/maps/">Mapbox</a> &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
			maxZoom: 19,
			tileSize: 512,
			zoomOffset: -1
		} ).addTo( map );
	} else {
		el.classList.add( 'owc-locations-map--filtered' );
		L.tileLayer( 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
			attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
			maxZoom: 19
		} ).addTo( map );
	}

	// Branded pin instead of Leaflet's default blue teardrop — same shape
	// convention (so it still reads as a map pin at a glance), in purple
	// per request (distinct from the site's burgundy CTAs/links — a
	// deliberate choice for map pins specifically, not a brand-wide change).
	var pinIcon = L.divIcon( {
		className: 'owc-locations-marker',
		html: '<svg width="28" height="40" viewBox="0 0 24 36" xmlns="http://www.w3.org/2000/svg"><path d="M12 0C5.4 0 0 5.4 0 12c0 9 12 24 12 24s12-15 12-24c0-6.6-5.4-12-12-12z" fill="#7D3C98"/><circle cx="12" cy="12" r="5" fill="#ffffff"/></svg>',
		iconSize: [ 28, 40 ],
		iconAnchor: [ 14, 40 ],
		popupAnchor: [ 0, -36 ]
	} );

	var bounds = [];
	markers.forEach( function ( m ) {
		var marker = L.marker( [ m.lat, m.lng ], { icon: pinIcon } ).addTo( map );
		marker.bindPopup( '<strong>' + m.name + '</strong><br><a href="' + m.url + '">View Location</a>' );
		bounds.push( [ m.lat, m.lng ] );
	} );

	map.fitBounds( bounds, { padding: [ 30, 30 ] } );

	window.addEventListener( 'resize', function () {
		sizeFullBleed();
		map.invalidateSize();
	} );
	}
	// The homepage map is far below the hero: request tiles only as it approaches view.
	// Keep the dedicated Locations page immediate.
	if ( compact && 'IntersectionObserver' in window ) {
		var observer = new IntersectionObserver( function ( entries ) {
			if ( ! entries.some( function ( entry ) { return entry.isIntersecting; } ) ) return;
			observer.disconnect();
			initMap();
		}, { rootMargin: '500px' } );
		observer.observe( el );
	} else {
		initMap();
	}
} );
