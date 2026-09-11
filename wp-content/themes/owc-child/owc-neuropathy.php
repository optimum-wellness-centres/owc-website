<?php
/**
 * Template Name: OWC Neuropathy
 *
 * Minimal page template for the Neuropathy Treatment landing page. It is
 * essentially Divi's own page.php with the automatic <h1 class="entry-title">,
 * featured-image banner, comments and post navigation removed, so the page's
 * single H1 can live inside the Gutenberg hero section instead.
 *
 * The site header and footer still render through Divi's Theme Builder
 * (get_header() / get_footer() below trigger the TB header/footer layouts) —
 * they are untouched by this template. Everything between them comes from
 * the page's own post_content as normal, editable Gutenberg blocks.
 *
 * Width, spacing and all visual styling are handled by neuropathy.css,
 * scoped under .owc-neuropathy-page.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<div id="main-content">
	<main class="owc-neuropathy-page-main">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'owc-neuropathy-article' ); ?>>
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
