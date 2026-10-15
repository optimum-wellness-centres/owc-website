<?php
/**
 * Template Name: OWC About
 *
 * Minimal page template for the About Us page. It is
 * essentially Divi's own page.php with the automatic <h1 class="entry-title">,
 * featured-image banner, comments and post navigation removed, so the page's
 * single H1 lives inside the [owc_about_page] output instead.
 *
 * The site header and footer still render through Divi's Theme Builder
 * (get_header() / get_footer() below trigger the TB header/footer layouts) —
 * they are untouched by this template. Everything between them is the
 * page's own post_content ([owc_about_page]).
 *
 * Width, spacing and all visual styling are handled by about-us.css,
 * scoped under .owc-about-page.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<div id="main-content">
	<main class="owc-about-page-main">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'owc-about-article' ); ?>>
				<div class="entry-content">
					<?php the_content(); ?>
				</div>
			</article>
			<?php
		endwhile;
		?>
	</main>
</div>

<?php
get_footer();
