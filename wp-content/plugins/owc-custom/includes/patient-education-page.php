<?php
defined( 'ABSPATH' ) || exit;

/** Patient Education: existing published category articles, using the shared blog cards. */
function owc_patient_education_page_defaults() {
	return array(
		'tab_blogs'   => 'Blogs',
		'tab_edu'     => 'Patient Education',
		'title'       => 'Patient education',
		'intro'       => 'Practical guides to common concerns, treatment options and everyday wellbeing. Browse the resources or search for a topic you would like to understand better.',
		'search_label' => 'Find a resource',
		'placeholder' => 'Search by topic or title',
		'button'      => 'Search',
	);
}

function owc_patient_education_page_shortcode( $atts = array() ) {
	$t = shortcode_atts( owc_patient_education_page_defaults(), (array) $atts );
	$term = get_category_by_slug( 'patient-education' );
	if ( ! $term ) { return '<p>No patient education resources are available yet.</p>'; }
	$search = isset( $_GET['resource'] ) && is_scalar( $_GET['resource'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['resource'] ) ), 0, 120 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$pg = isset( $_GET['pg'] ) && is_scalar( $_GET['pg'] ) ? max( 1, (int) $_GET['pg'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	$args = array( 'post_type' => 'post', 'post_status' => 'publish', 'cat' => $term->term_id, 'posts_per_page' => 12, 'paged' => $pg, 'orderby' => 'title', 'order' => 'ASC', 'ignore_sticky_posts' => true, 's' => $search );
	$query = new WP_Query( $args );
	if ( $pg > 1 && ! $query->posts ) {
		$pg = 1;
		$args['paged'] = $pg;
		$query = new WP_Query( $args );
	}
	$base = get_permalink( 47 );
	$filtered = '' !== $search ? add_query_arg( 'resource', rawurlencode( $search ), $base ) : $base;
	$resources = $query->posts;
	$feature = '';
	// Match the Blogs page while preserving the original 12-item query and order.
	// Search results remain a straightforward grid rather than promoting a result.
	if ( '' === $search && 1 === $pg && $resources ) {
		$resource = array_shift( $resources );
		$category = owc_blog_post_category( $resource->ID );
		$excerpt = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $resource->post_excerpt ? $resource->post_excerpt : $resource->post_content ) ), 42, '…' );
		$feature = '<a class="owc-blogs-feature" href="' . esc_url( get_permalink( $resource ) ) . '">'
			. '<span class="owc-blogs-feature-photo">' . owc_blog_card_image( $resource->ID ) . '</span>'
			. '<span class="owc-blogs-feature-body">'
			. '<span class="owc-blog-meta">' . ( $category ? '<span class="owc-blog-cat">' . esc_html( $category ) . '</span>' : '' )
			. '<time datetime="' . esc_attr( get_the_date( 'c', $resource ) ) . '">' . esc_html( get_the_date( 'M j, Y', $resource ) ) . '</time></span>'
			. '<span class="owc-blogs-feature-title">' . esc_html( wp_specialchars_decode( get_the_title( $resource ) ) ) . '</span>'
			. '<span class="owc-blogs-feature-excerpt">' . esc_html( wp_specialchars_decode( $excerpt ) ) . '</span>'
			. '<span class="owc-blog-more">Read article <span aria-hidden="true">&rarr;</span></span>'
			. '</span></a>';
	}
	$cards = '';
	foreach ( $resources as $resource ) { $cards .= owc_blog_card_html( $resource ); }
	// The Divi text field remains the source of the title. Emphasize its last
	// word like the Blogs heading without splitting user-supplied HTML.
	$title = trim( $t['title'] );
	if ( false === strpos( $title, '<' ) && preg_match( '/^(.+?)\s+(\S+)$/u', $title, $parts ) ) {
		$ending = $parts[2];
		if ( 'Patient education' === $title ) { $ending .= '.'; }
		$title_html = esc_html( $parts[1] ) . ' <span>' . esc_html( $ending ) . '</span>';
	} else {
		$title_html = wp_kses_post( $title );
	}
	$pager = '';
	if ( $query->max_num_pages > 1 ) {
		for ( $i = 1; $i <= $query->max_num_pages; ++$i ) {
			$pager .= $i === $pg ? '<span class="owc-blogs-current" aria-current="page">' . $i . '</span>' : '<a href="' . esc_url( add_query_arg( 'pg', $i, $filtered ) ) . '">' . $i . '</a>';
		}
		$pager = '<nav class="owc-blogs-pager" aria-label="Patient education pages"><span class="owc-blogs-pages">' . $pager . '</span></nav>';
	}
	ob_start();
	?>
<div class="owc-blogs-page owc-education-page">
	<section class="owc-blogs-hero"><div class="owc-blogs-container">
		<p class="owc-blogs-eyebrow">Optimum Wellness Centres</p>
		<h1 class="owc-blogs-title"><?php echo $title_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
		<p class="owc-education-intro"><?php echo wp_kses_post( $t['intro'] ); ?></p>
		<nav class="owc-education-switch" aria-label="Learn"><ul class="owc-blogs-chips"><li><a href="<?php echo esc_url( get_permalink( 40 ) ); ?>"><?php echo wp_kses_post( $t['tab_blogs'] ); ?></a></li><li><a href="<?php echo esc_url( $base ); ?>" aria-current="page"><?php echo wp_kses_post( $t['tab_edu'] ); ?></a></li></ul></nav>
		<div class="owc-education-toolbar"><form action="<?php echo esc_url( $base ); ?>" method="get" role="search" aria-label="Search patient education">
			<label for="owc-resource-search"><?php echo wp_kses_post( $t['search_label'] ); ?></label><div class="owc-education-search"><input id="owc-resource-search" type="search" name="resource" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php echo esc_attr( $t['placeholder'] ); ?>"><button type="submit"><?php echo wp_kses_post( $t['button'] ); ?></button></div>
		</form><p class="owc-education-count"><?php echo (int) $query->found_posts; ?> <?php echo '' !== $search ? 'results' : 'resources'; ?><?php if ( '' !== $search ) : ?> <a href="<?php echo esc_url( $base ); ?>">Clear search</a><?php endif; ?></p></div>
	</div></section>
	<section class="owc-blogs-list"><div class="owc-blogs-container">
		<?php echo $feature; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ( $cards ) : ?><ul class="owc-blogs-grid"><?php echo $cards; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul><?php elseif ( ! $feature ) : ?><p class="owc-blogs-empty">No resources match your search. Try a different topic or <a href="<?php echo esc_url( $base ); ?>">browse all resources</a>.</p><?php endif; ?>
		<?php echo $pager; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div></section>
</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'owc_patient_education_page', 'owc_patient_education_page_shortcode' );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_page( 47 ) ) { return; }
	$dir = get_stylesheet_directory(); $uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'owc-blog-cards', $uri . '/blog-cards.css', array( 'owc-child-style' ), filemtime( $dir . '/blog-cards.css' ) );
	wp_enqueue_style( 'owc-blogs', $uri . '/blogs.css', array( 'owc-blog-cards' ), filemtime( $dir . '/blogs.css' ) );
	wp_enqueue_style( 'owc-education', $uri . '/patient-education.css', array( 'owc-blogs', 'owc-modern' ), filemtime( $dir . '/patient-education.css' ) );
}, 1001 );

// Use the same type-led opening as Blogs, while retaining the shared header/footer.
add_filter( 'et_theme_builder_template_layouts', function ( $layouts ) {
	if ( is_page( 47 ) ) { $layouts[ ET_THEME_BUILDER_BODY_LAYOUT_POST_TYPE ] = array( 'id' => 0, 'enabled' => false, 'override' => false ); }
	return $layouts;
}, 20 );

// A compact, keyboard-accessible dropdown rather than a second mega-menu.
add_action( 'wp_enqueue_scripts', function () {
	wp_add_inline_style( 'owc-modern', '.et-db #et-boc .et-l .et_pb_menu .et-menu-nav li.owc-learn-menu>ul.sub-menu{width:240px!important;padding:12px!important;left:0!important}.et-db #et-boc .et-l .et_pb_menu .et-menu-nav li.owc-learn-menu>ul.sub-menu>li{width:100%!important;padding:0!important}.et-db #et-boc .et-l .et_pb_menu .et-menu-nav li.owc-learn-menu>ul.sub-menu>li>a{width:auto!important;padding:12px 14px!important;line-height:1.4;color:#511439!important;white-space:normal}.et-db #et-boc .et-l .et_pb_menu .et-menu-nav li.owc-learn-menu>ul.sub-menu>li>a:hover{background:#f0e7ed!important}.et-l--header .et-menu li.owc-learn-menu:focus-within>ul{visibility:visible;opacity:1;pointer-events:auto}' );
}, 1001 );
