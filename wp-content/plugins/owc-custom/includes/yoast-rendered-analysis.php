<?php
/**
 * Yoast SEO analysis of the page as visitors see it.
 *
 * Yoast's SEO/readability checks read the content stored in the editor. On this
 * site much of that is Divi module settings (shortcode attributes) or comes
 * from elsewhere (clinic details, practitioners, shared service sections), so
 * Yoast saw little or no text and reported "no content", missing H1, etc. even
 * though Google sees the full page.
 *
 * On the page edit screen this fetches the page's rendered HTML (the last saved
 * version; the preview link for drafts) and hands Yoast the main content area
 * (header, footer and pop-ups left out) in place of the stored content.
 * Nothing changes on the front end.
 */

defined( 'ABSPATH' ) || exit;

function owc_yoast_rendered_enqueue( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! defined( 'WPSEO_VERSION' ) ) {
		return;
	}
	$post = get_post();
	if ( ! $post || ! in_array( $post->post_type, array( 'page', 'post', 'owc_practitioner' ), true ) || 'auto-draft' === $post->post_status ) {
		return;
	}
	$url = 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post );
	if ( ! $url ) {
		return;
	}
	$url = add_query_arg( 'owc_yoast_render', '1', $url );

	wp_register_script( 'owc-yoast-rendered', '', array( 'jquery' ), '1', true );
	wp_enqueue_script( 'owc-yoast-rendered' );
	wp_add_inline_script(
		'owc-yoast-rendered',
		'window.owcYoastRendered = ' . wp_json_encode( array( 'url' => $url ) ) . ';' . <<<'JS'
(function ($) {
	var html = null, started = false;
	function extract(doc) {
		var main = doc.querySelector('#main-content') || doc.querySelector('#et-main-area') || doc.body;
		main = main.cloneNode(true);
		main.querySelectorAll('script, style, noscript, template, svg, .owc-book-sheet, .owc-book-fab, .pum, #et-footer-nav, footer, header, .et-l--header, .et-l--footer, [aria-hidden="true"]').forEach(function (n) { n.remove(); });
		return main.innerHTML;
	}
	function start() {
		if (started || !window.YoastSEO || !YoastSEO.app || !YoastSEO.app.registerPlugin) { return; }
		started = true;
		YoastSEO.app.registerPlugin('owcRendered', { status: 'loading' });
		YoastSEO.app.registerModification('content', function (data) { return html !== null ? html : data; }, 'owcRendered', 10);
		fetch(window.owcYoastRendered.url, { credentials: 'same-origin' })
			.then(function (r) { return r.ok ? r.text() : Promise.reject(r.status); })
			.then(function (text) { html = extract(new DOMParser().parseFromString(text, 'text/html')); })
			.catch(function () { html = null; })
			.then(function () { YoastSEO.app.pluginReady('owcRendered'); YoastSEO.app.pluginReloaded && YoastSEO.app.pluginReloaded('owcRendered'); });
	}
	$(window).on('YoastSEO:ready', start);
	$(start);
}(jQuery));
JS
	);
}
add_action( 'admin_enqueue_scripts', 'owc_yoast_rendered_enqueue', 20 );
