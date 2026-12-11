<?php
defined( 'ABSPATH' ) || exit;

/**
 * "Blogs" landing page (page ID 40) — [owc_blogs_page].
 *
 * Replaces a Theme Builder photo-banner body layout + a stock Divi Blog
 * module. NOTE the old module was filtered to category 1 ("Uncategorized")
 * only, so posts filed under a real category (e.g. Naturopathic Medicine,
 * Laser Therapy) never appeared on this page. The new page lists every
 * published post.
 *
 * Layout: oversized heading, category filter chips, the newest post as a
 * large feature (unfiltered page 1 only), then a card grid with numbered
 * pagination. Filtering, searching and paging use normal links/forms — no JS.
 *
 * Cards: owc_blog_card_html() in home-blog.php. Styles: owc-child/
 * blogs.css (page) + blog-cards.css (cards).
 */

const OWC_BLOGS_PER_PAGE = 12;

function owc_blogs_filter_terms() {
	$terms = get_categories(
		array(
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_category' ) ),
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);

	return is_array( $terms ) ? $terms : array();
}

function owc_blogs_url( $topic = '', $pg = 1, $search = '' ) {
	$args = array();
	if ( $topic ) {
		$args['topic'] = $topic;
	}
	if ( $pg > 1 ) {
		$args['pg'] = $pg;
	}
	if ( '' !== $search ) {
		$args['resource'] = rawurlencode( $search );
	}

	return add_query_arg( $args, get_permalink( 40 ) );
}

function owc_blogs_page_defaults() {
	return array(
		'eyebrow'      => 'Optimum Wellness Centres',
		'title'        => 'Wellness',
		'title_em'     => 'blogs.',
		'all_label'    => 'All',
		'more'         => 'Read article',
		'empty'        => 'No articles in this topic yet.',
		'search_label' => 'Find an article',
		'placeholder'  => 'Search by topic or title',
		'button'       => 'Search',
		'empty_search' => 'No articles match your search. Try a different topic or search.',
	);
}

function owc_blogs_page_shortcode( $atts = array() ) {
	$t = shortcode_atts( owc_blogs_page_defaults(), (array) $atts );
	$topic  = isset( $_GET['topic'] ) && is_scalar( $_GET['topic'] ) ? sanitize_title( wp_unslash( $_GET['topic'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$pg     = isset( $_GET['pg'] ) && is_scalar( $_GET['pg'] ) ? max( 1, (int) $_GET['pg'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	$search = isset( $_GET['resource'] ) && is_scalar( $_GET['resource'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['resource'] ) ), 0, 120 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

	$terms = owc_blogs_filter_terms();
	$valid = wp_list_pluck( $terms, 'slug' );
	if ( $topic && ! in_array( $topic, $valid, true ) ) {
		$topic = '';
	}

	$total = (int) ( new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'category_name'       => $topic,
			's'                   => $search,
			'posts_per_page'      => 1,
			'fields'              => 'ids',
			'ignore_sticky_posts' => true,
		)
	) )->found_posts;

	// Unfiltered: page 1 = 1 feature + a full grid; later pages are full grids.
	$has_feature = ! $topic && '' === $search;
	$first_page  = OWC_BLOGS_PER_PAGE + ( $has_feature ? 1 : 0 );
	$max_pages   = $total > $first_page ? 1 + (int) ceil( ( $total - $first_page ) / OWC_BLOGS_PER_PAGE ) : 1;
	$pg          = min( $pg, $max_pages );

	$query_args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'category_name'       => $topic,
		's'                   => $search,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( 1 === $pg ) {
		$query_args['posts_per_page'] = $first_page;
	} else {
		$query_args['posts_per_page'] = OWC_BLOGS_PER_PAGE;
		$query_args['offset']         = $first_page + ( $pg - 2 ) * OWC_BLOGS_PER_PAGE;
	}

	$posts   = get_posts( $query_args );
	$feature = '';

	if ( $has_feature && 1 === $pg && $posts ) {
		$f        = array_shift( $posts );
		$category = owc_blog_post_category( $f->ID );
		$excerpt  = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $f->post_excerpt ? $f->post_excerpt : $f->post_content ) ), 42, '&hellip;' );

		$feature = '<a class="owc-blogs-feature" href="' . esc_url( get_permalink( $f ) ) . '">'
			. '<span class="owc-blogs-feature-photo">' . owc_blog_card_image( $f->ID ) . '</span>'
			. '<span class="owc-blogs-feature-body">'
			. '<span class="owc-blog-meta">' . ( $category ? '<span class="owc-blog-cat">' . esc_html( $category ) . '</span>' : '' )
			. '<time datetime="' . esc_attr( get_the_date( 'c', $f ) ) . '">' . esc_html( get_the_date( 'M j, Y', $f ) ) . '</time></span>'
			. '<span class="owc-blogs-feature-title">' . esc_html( wp_specialchars_decode( get_the_title( $f ) ) ) . '</span>'
			. '<span class="owc-blogs-feature-excerpt">' . $excerpt . '</span>'
			. '<span class="owc-blog-more">' . $t['more'] . ' <span aria-hidden="true">&rarr;</span></span>'
			. '</span></a>';
	}

	$cards = '';
	foreach ( $posts as $post ) {
		$cards .= owc_blog_card_html( $post );
	}

	// Filter chips.
	$chips = '<li><a href="' . esc_url( owc_blogs_url( '', 1, $search ) ) . '"' . ( $topic ? '' : ' aria-current="page"' ) . '>' . $t['all_label'] . '</a></li>';
	foreach ( $terms as $term ) {
		$chips .= '<li><a href="' . esc_url( owc_blogs_url( $term->slug, 1, $search ) ) . '"' . ( $topic === $term->slug ? ' aria-current="page"' : '' ) . '>'
			. esc_html( $term->name ) . '</a></li>';
	}

	// Pagination.
	$pager = '';
	if ( $max_pages > 1 ) {
		if ( $pg > 1 ) {
			$pager .= '<a class="owc-blogs-prev" href="' . esc_url( owc_blogs_url( $topic, $pg - 1, $search ) ) . '"><span aria-hidden="true">&larr;</span> Newer</a>';
		}
		$pager .= '<span class="owc-blogs-pages">';
		for ( $i = 1; $i <= $max_pages; $i++ ) {
			$pager .= $i === $pg
				? '<span class="owc-blogs-current" aria-current="page">' . $i . '</span>'
				: '<a href="' . esc_url( owc_blogs_url( $topic, $i, $search ) ) . '">' . $i . '</a>';
		}
		$pager .= '</span>';
		if ( $pg < $max_pages ) {
			$pager .= '<a class="owc-blogs-next" href="' . esc_url( owc_blogs_url( $topic, $pg + 1, $search ) ) . '">Older <span aria-hidden="true">&rarr;</span></a>';
		}
	}

	ob_start();
	?>
<div class="owc-blogs-page">

	<section class="owc-blogs-hero">
		<div class="owc-blogs-container">
			<p class="owc-blogs-eyebrow"><?php echo wp_kses_post( $t['eyebrow'] ); ?></p>
			<h1 class="owc-blogs-title"><?php echo wp_kses_post( $t['title'] ); ?> <span><?php echo wp_kses_post( $t['title_em'] ); ?></span></h1>
			<ul class="owc-blogs-chips" aria-label="Filter by topic"><?php echo $chips; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>
			<div class="owc-education-toolbar"><form action="<?php echo esc_url( get_permalink( 40 ) ); ?>" method="get" role="search" aria-label="Search wellness blogs">
				<label for="owc-blog-search"><?php echo wp_kses_post( $t['search_label'] ); ?></label><div class="owc-education-search"><input id="owc-blog-search" type="search" name="resource" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php echo esc_attr( $t['placeholder'] ); ?>"><?php if ( $topic ) : ?><input type="hidden" name="topic" value="<?php echo esc_attr( $topic ); ?>"><?php endif; ?><button type="submit"><?php echo wp_kses_post( $t['button'] ); ?></button></div>
			</form><p class="owc-education-count"><?php echo (int) $total; ?> <?php echo '' !== $search ? 'results' : 'articles'; ?><?php if ( '' !== $search ) : ?> <a href="<?php echo esc_url( owc_blogs_url( $topic ) ); ?>">Clear search</a><?php endif; ?></p></div>
		</div>
	</section>

	<section class="owc-blogs-list">
		<div class="owc-blogs-container">
			<?php echo $feature; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php if ( $cards ) : ?>
				<ul class="owc-blogs-grid"><?php echo $cards; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>
			<?php elseif ( ! $feature ) : ?>
				<p class="owc-blogs-empty"><?php echo wp_kses_post( '' !== $search ? $t['empty_search'] : $t['empty'] ); ?></p>
			<?php endif; ?>
			<?php if ( $pager ) : ?>
				<nav class="owc-blogs-pager" aria-label="Pagination"><?php echo $pager; // phpcs:ignore WordPress.Security.EscapeOutput ?></nav>
			<?php endif; ?>
		</div>
	</section>

</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'owc_blogs_page', 'owc_blogs_page_shortcode' );
