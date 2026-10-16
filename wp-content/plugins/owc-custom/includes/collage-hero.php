<?php
defined( 'ABSPATH' ) || exit;

/**
 * Shared "contact sheet" hero: a justified collage of photos under a burgundy
 * shade, with headline copy on top. Used by Careers (page 44, event photos) and
 * Our Team (page 37, practitioner headshots).
 *
 * Rows fill edge to edge whatever each photo's aspect ratio: every tile gets
 * flex-grow = its aspect ratio (--r) and flex-basis = ratio x row height, so a
 * row stretches only a few percent (see collage-hero.css). Rows re-flow with
 * the screen width, so hand-placed ordering below is tuned for a ~1500px
 * desktop and approximate elsewhere.
 *
 * Practitioner photos are read live from the owc_practitioner featured
 * images, so new staff photos appear on their own. Photos shot too wide to read
 * at tile size use a pre-cropped copy images/collage/{attachment-id}.webp
 * (face-centred, or padded with extra background where noted).
 * OWC_COLLAGE_EXCLUDE drops default avatars and photos that don't suit.
 */

const OWC_COLLAGE_EXCLUDE = array( 869, 966, 980, 1025, 2176 );

const OWC_COLLAGE_MOVES = array(
	array( 863, -5 ),
	array( 932, -5 ),
	array( 3093, -9 ),
	array( 1000, -20 ),
	array( 2979, 7 ),
	array( 879, 3 ),
	array( 1013, 4 ),
	array( 940, -10 ),
);


const OWC_COLLAGE_SWAPS = array(
	array( 1013, 916 ),
	array( 916, 960 ),
	array( 2979, 940 ),
	array( 2979, 1000 ),
	array( 3093, 881 ),
	array( 863, 893 ),
	array( 932, 3112 ),
	array( 2979, 958 ),
	array( 879, 3239 ),
	array( 879, 2722 ),
	array( 2979, 3150 ),
);

/**
 * Practitioner photos as array( url, ratio, attachment id ), in a fixed
 * shuffled order so neighbouring tiles don't cluster one clinic's staff.
 */
function owc_collage_practitioner_photos( $limit = 96 ) {
	$ids = get_posts(
		array(
			'post_type'      => 'owc_practitioner',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);

	$dir    = get_stylesheet_directory();
	$uri    = get_stylesheet_directory_uri();
	$photos = array();
	$seen   = array();
	foreach ( $ids as $id ) {
		$thumb = (int) get_post_thumbnail_id( $id );
		if ( ! $thumb || isset( $seen[ $thumb ] ) || in_array( $thumb, OWC_COLLAGE_EXCLUDE, true ) ) {
			continue;
		}
		$seen[ $thumb ] = true;

		$crop = "/images/collage/{$thumb}.webp";
		if ( file_exists( $dir . $crop ) ) {
			$size = getimagesize( $dir . $crop );
			if ( $size ) {
				$photos[] = array( $uri . $crop . '?ver=' . filemtime( $dir . $crop ), round( $size[0] / $size[1], 3 ), $thumb );
				continue;
			}
		}

		$src = wp_get_attachment_image_src( $thumb, 'medium' );
		if ( $src && $src[1] && $src[2] ) {
			$photos[] = array( $src[0], round( $src[1] / $src[2], 3 ), $thumb );
		}
	}

	mt_srand( 44 ); // fixed seed: same order every request.
	for ( $i = count( $photos ) - 1; $i > 0; $i-- ) {
		$j = mt_rand( 0, $i );
		list( $photos[ $i ], $photos[ $j ] ) = array( $photos[ $j ], $photos[ $i ] );
	}
	mt_srand();

	foreach ( OWC_COLLAGE_MOVES as $move ) {
		foreach ( $photos as $i => $p ) {
			if ( $p[2] === $move[0] ) {
				array_splice( $photos, $i, 1 );
				array_splice( $photos, max( 0, $i + $move[1] ), 0, array( $p ) );
				break;
			}
		}
	}

	foreach ( OWC_COLLAGE_SWAPS as $swap ) {
		$a = $b = null;
		foreach ( $photos as $i => $p ) {
			if ( $p[2] === $swap[0] ) {
				$a = $i;
			} elseif ( $p[2] === $swap[1] ) {
				$b = $i;
			}
		}
		if ( null !== $a && null !== $b ) {
			list( $photos[ $a ], $photos[ $b ] ) = array( $photos[ $b ], $photos[ $a ] );
		}
	}

	return array_slice( $photos, 0, $limit );
}

/**
 * Photos from a short list of attachment IDs (e.g. the event gallery) as array(
 * url, ratio, id). A handful of photos can't fill a hero, so some repeat. The
 * leftmost tile of every row sits under the darkest part of the shade, so
 * those slots are the repeats (a photo that also appears further along);
 * everything else cycles through the list once, in order. Rows are simulated
 * at $width px — the same sum flex-wrap makes — so this is exact at that
 * width and approximate at others.
 */
function owc_collage_attachment_photos( array $ids, $row = 230, $width = 1497, $rows = 5 ) {
	$base = array();
	$dir = get_stylesheet_directory();
	foreach ( $ids as $id ) {
		$rel = "/images/careers/event-{$id}-720.webp";
		if ( file_exists( $dir . $rel ) && ( $size = getimagesize( $dir . $rel ) ) ) {
			$base[] = array( get_stylesheet_directory_uri() . $rel . '?ver=' . filemtime( $dir . $rel ), round( $size[0] / $size[1], 3 ), $id );
			continue;
		}
		$src = wp_get_attachment_image_src( $id, 'medium_large' );
		if ( $src && $src[1] && $src[2] ) {
			$base[] = array( $src[0], round( $src[1] / $src[2], 3 ), $id );
		}
	}
	$n = count( $base );
	if ( ! $n ) {
		return array();
	}

	$out = array();
	$p   = 0;
	for ( $r = 0; $r < $rows; $r++ ) {
		$x     = 0;
		$first = true;
		while ( true ) {
			$item = $first ? $base[ ( $p + intdiv( $n, 2 ) ) % $n ] : $base[ $p % $n ];
			$w    = $item[1] * $row;
			if ( ! $first && $x + 3 + $w > $width ) {
				break;
			}
			if ( ! $first ) {
				$p++;
			}
			$out[] = $item;
			$x    += ( $first ? 0 : 3 ) + $w;
			$first = false;
		}
	}
	return $out;
}

/**
 * The hero section. $args: photos (from the helpers above), row (tile height
 * px), pos (object-position), class (extra class), inner (HTML for the text
 * block: eyebrow, h1, lede, actions).
 */
function owc_collage_hero_html( array $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'photos' => array(),
			'row'    => 128,
			'pos'    => 'center 4%',
			'class'  => '',
			'inner'  => '',
		)
	);

	$tiles = '';
	foreach ( $args['photos'] as $p ) {
		$tiles .= '<span class="owc-collage-tile" style="--r:' . esc_attr( $p[1] ) . '"><img class="no-lazyload" src="' . esc_url( $p[0] ) . '" alt="" width="' . (int) round( $p[1] * $args['row'] ) . '" height="' . (int) $args['row'] . '" loading="lazy" decoding="async"></span>';
	}

	return '<section class="owc-collage-hero ' . esc_attr( $args['class'] ) . '" style="--c-row:' . (int) $args['row'] . 'px;--c-pos:' . esc_attr( $args['pos'] ) . '">'
		. '<div class="owc-collage" aria-hidden="true">' . $tiles . '</div>'
		. '<div class="owc-collage-shade" aria-hidden="true"></div>'
		. '<div class="owc-collage-inner">' . $args['inner'] . '</div>'
		. '</section>';
}
