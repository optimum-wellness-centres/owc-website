/**
 * Visual Builder previews for the OWC page modules.
 *
 * Every OWC module renders on the server (PHP is the single source of the
 * markup). In the builder, this component sends the module's current settings
 * (and its child items) to admin-ajax `owc_vb_render`, which runs the same
 * shortcode the front end runs, and shows the returned HTML. So the preview is
 * exactly the live page, and updates as fields are edited.
 *
 * Child items render nothing on their own: their parent's preview includes them,
 * and they are edited from the parent's settings list (like Divi's Accordion).
 */
/* global jQuery, OWC_VB */
( function () {
	if ( ! window.React || ! window.OWC_VB ) {
		return;
	}
	var h = window.React.createElement;
	var cache = {};

	function fieldsOf( type ) {
		return ( OWC_VB.fields && OWC_VB.fields[ type ] ) || [];
	}

	function pick( type, props ) {
		var out = {};
		fieldsOf( type ).forEach( function ( f ) {
			if ( 'content' !== f && props[ f ] !== undefined && props[ f ] !== null && typeof props[ f ] !== 'object' ) {
				out[ f ] = String( props[ f ] );
			}
		} );
		return out;
	}

	/** Child items, from whatever shape the builder passes (data objects or elements). */
	function children( props, childSlug ) {
		var c = props.content;
		if ( ! Array.isArray( c ) ) {
			return null;
		}
		return c.map( function ( item ) {
			var p = ( item && item.props ) || item || {};
			var attrs = p.attrs && typeof p.attrs === 'object' ? p.attrs : p;
			var type = p.type || ( p.moduleInfo && p.moduleInfo.type ) || childSlug;
			return {
				type: type,
				attrs: pick( type, attrs ),
				content: typeof ( attrs.content !== undefined ? attrs.content : p.content ) === 'string' ? ( attrs.content !== undefined ? attrs.content : p.content ) : '',
			};
		} );
	}

	function payload( slug, props ) {
		var kids = children( props, OWC_VB.children[ slug ] );
		return {
			type: slug,
			attrs: pick( slug, props ),
			content: kids ? '' : ( typeof props.content === 'string' ? props.content : '' ),
			children: kids || [],
		};
	}

	function makeParent( slug ) {
		function M( props ) {
			window.React.Component.call( this, props );
			this.state = { html: '' };
		}
		M.prototype = Object.create( window.React.Component.prototype );
		M.prototype.constructor = M;
		M.slug = slug;
		M.prototype.load = function () {
			var self = this;
			var data = JSON.stringify( payload( slug, this.props ) );
			if ( data === this._key ) {
				return;
			}
			this._key = data;
			if ( cache[ data ] ) {
				this.setState( { html: cache[ data ] } );
				return;
			}
			jQuery.post( OWC_VB.ajaxUrl, { action: 'owc_vb_render', nonce: OWC_VB.nonce, data: data }, function ( r ) {
				if ( r && r.success ) {
					cache[ data ] = r.data;
					if ( self._key === data ) {
						self.setState( { html: r.data } );
					}
				} else if ( window.console ) {
					window.console.warn( '[OWC VB] render failed', slug, r );
				}
			} );
		};
		M.prototype.componentDidMount = function () {
			this.load();
		};
		M.prototype.componentDidUpdate = function () {
			this.load();
		};
		M.prototype.render = function () {
			return h( 'div', {
				className: 'owc-vb-preview',
				dangerouslySetInnerHTML: { __html: this.state.html || '<div style="padding:24px;opacity:.5;font:14px sans-serif">Loading preview…</div>' },
			} );
		};
		return M;
	}

	function makeChild( slug ) {
		function C( props ) {
			window.React.Component.call( this, props );
		}
		C.prototype = Object.create( window.React.Component.prototype );
		C.prototype.constructor = C;
		C.slug = slug;
		C.prototype.render = function () {
			return null;
		};
		return C;
	}

	jQuery( window ).on( 'et_builder_api_ready', function ( event, API ) {
		var mods = [];
		Object.keys( OWC_VB.fields ).forEach( function ( slug ) {
			mods.push( OWC_VB.isChild[ slug ] ? makeChild( slug ) : makeParent( slug ) );
		} );
		API.registerModules( mods );
	} );
}() );
