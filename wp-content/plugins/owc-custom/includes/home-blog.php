<?php
defined( 'ABSPATH' ) || exit;

/**
 * Homepage blog section — [owc_home_blog].
 *
 * Replaces the stock Divi Blog module (bordered boxes, long excerpts, an
 * "Older Entries" pager that doesn't belong on a homepage) with the latest
 * posts as unboxed editorial cards: photo, category + date, title, short
 * excerpt. The heading links through to the full Blogs page (ID 40).
 *
 * Section layout is in owc-child/home.css under .owc-home-blog; the cards
 * themselves are styled in owc-child/blog-cards.css (shared with the Blogs page).
 *
 * Attributes: posts — how many to show (default 3).
 */
function owc_blog_card_image( $post_id ) {
	// Alt: the image's own alt text (Media Library), else the post title, as the
	// old site's blog module did (SEO review, Dec 2026).
	$title = trim( wp_strip_all_tags( get_the_title( $post_id ) ) );
	if ( has_post_thumbnail( $post_id ) ) {
		$alt = trim( (string) get_post_meta( get_post_thumbnail_id( $post_id ), '_wp_attachment_image_alt', true ) );
		return get_the_post_thumbnail( $post_id, 'large', array( 'loading' => 'lazy', 'alt' => '' !== $alt ? $alt : $title ) );
	}

	// Same fallback Divi's own blog module used: the first image in the post.
	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', (string) get_post_field( 'post_content', $post_id ), $m ) ) {
		return '<img src="' . esc_url( $m[1] ) . '" alt="' . esc_attr( $title ) . '" loading="lazy">';
	}

	return '';
}

/**
 * First real category name (skips "Uncategorized"), or ''.
 */
function owc_blog_post_category( $post_id ) {
	foreach ( get_the_category( $post_id ) as $term ) {
		if ( 'uncategorized' !== $term->slug ) {
			return $term->name;
		}
	}

	return '';
}

/**
 * One unboxed blog card <li> — shared by the homepage section and the
 * Blogs page grid (styles: owc-child/blog-cards.css).
 */
function owc_blog_card_html( $post ) {
	$category = owc_blog_post_category( $post->ID );
	$excerpt  = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_excerpt ? $post->post_excerpt : $post->post_content ) ), 26, '&hellip;' );

	return '<li class="owc-blog-card"><a href="' . esc_url( get_permalink( $post ) ) . '">'
		. '<span class="owc-blog-photo">' . owc_blog_card_image( $post->ID ) . '</span>'
		. '<span class="owc-blog-meta">' . ( $category ? '<span class="owc-blog-cat">' . esc_html( $category ) . '</span>' : '' )
		. '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'M j, Y', $post ) ) . '</time></span>'
		. '<span class="owc-blog-title">' . esc_html( wp_specialchars_decode( get_the_title( $post ) ) ) . '</span>'
		. ( $excerpt ? '<span class="owc-blog-excerpt">' . $excerpt . '</span>' : '' )
		. '<span class="owc-blog-more">Read article <span aria-hidden="true">&rarr;</span></span>'
		. '</a></li>';
}

function owc_home_blog_shortcode( $atts = array() ) {
	$t   = shortcode_atts( array( 'heading' => 'From the journal', 'all_label' => 'All articles', 'tag' => 'h2' ), (array) $atts );
	$tag = in_array( $t['tag'], array( 'h2', 'h3', 'h4' ), true ) ? $t['tag'] : 'h2';
	$atts = shortcode_atts( array( 'posts' => 3 ), $atts, 'owc_home_blog' );

	$posts = get_posts(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, (int) $atts['posts'] ),
			'ignore_sticky_posts' => true,
		)
	);

	if ( empty( $posts ) ) {
		return '';
	}

	$cards = '';

	foreach ( $posts as $post ) {
		$cards .= owc_blog_card_html( $post );
	}

	return '<section class="owc-home-blog">'
		. '<div class="owc-home-blog-head">'
		. '<' . $tag . ' class="owc-home-blog-heading owc-hp-h2">' . wp_kses_post( $t['heading'] ) . '</' . $tag . '>'
		. '<a class="owc-home-blog-all" href="' . esc_url( get_permalink( 40 ) ) . '">' . wp_kses_post( $t['all_label'] ) . ' <span aria-hidden="true">&rarr;</span></a>'
		. '</div>'
		. '<ul class="owc-home-blog-grid">' . $cards . '</ul>'
		. '</section>';
}
add_shortcode( 'owc_home_blog', 'owc_home_blog_shortcode' );
