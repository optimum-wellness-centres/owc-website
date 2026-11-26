<?php
/**
 * `wp owc-divi convert <page>` — turns a code-rendered page ([owc_*_page]
 * shortcode) into ordinary Divi Builder content made of OWC modules, with the
 * SAME words: each converter reads the data the old shortcode used.
 *
 * Before writing, the page's current post_content is saved as a revision and
 * in post meta `_owc_pre_divi_content`; `wp owc-divi revert <page>` restores it.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

class OWC_Divi_Convert_Command {

	const PAGES = array(
		'faq' => 39,
	);

	/* ---------------- shortcode builders ---------------- */

	public static function enc( $v ) {
		return OWC_Divi_Shortcodes::enc( $v );
	}

	public static function sc( $tag, $attrs = array(), $content = null ) {
		return OWC_Divi_Shortcodes::sc( $tag, $attrs, $content );
	}

	/** A full-width Divi section whose CSS class is the page wrapper class. */
	public static function page_section( $class, $modules ) {
		return '[et_pb_section fb_built="1" fullwidth="on" module_class="' . $class . '" _builder_version="4.27.7" _module_preset="default" global_colors_info="{}"]'
			. implode( '', $modules ) . '[/et_pb_section]';
	}

	/* ---------------- page converters ---------------- */

	private function build_faq() {
		$items = '';
		foreach ( owc_faq_items() as $item ) {
			$items .= self::sc( 'owc_ed_faq_item', array( 'question' => $item[0] ), wp_kses_post( $item[1] ) );
		}
		return self::page_section(
			'owc-faq-page',
			array(
				self::sc( 'owc_ed_hero', array( 'eyebrow' => 'FAQ', 'title' => 'Frequently asked', 'title_em' => 'questions.', 'style' => 'owc-faq' ), '' ),
				self::sc( 'owc_ed_faq', array( 'style' => 'owc-faq' ), $items ),
				self::sc(
					'owc_ed_cta',
					array( 'eyebrow' => 'Still have a question?', 'heading' => 'We&#8217;re happy to help.', 'style' => 'owc-faq' ),
					self::sc( 'owc_ed_link', array( 'label' => 'Call 403-555-0100', 'url' => 'tel:403-555-0100' ) )
					. self::sc( 'owc_ed_link', array( 'label' => 'Email our support team', 'url' => 'mailto:support@example.org' ) )
					. self::sc( 'owc_ed_link', array( 'label' => 'Find a clinic', 'url' => get_permalink( 42 ) ) )
				),
			)
		);
	}

	/* ---------------- commands ---------------- */

	/**
	 * Convert a page to Divi content.
	 *
	 * ## OPTIONS
	 *
	 * <page>
	 * : Page key (faq, ...).
	 *
	 * [--dry-run]
	 * : Print the Divi content instead of saving it.
	 *
	 * [--force]
	 * : Rebuild even if the page was already converted.
	 */
	public function convert( $args, $assoc ) {
		list( $key ) = $args;
		if ( ! isset( self::PAGES[ $key ] ) || ! method_exists( $this, "build_{$key}" ) ) {
			WP_CLI::error( "Unknown page '$key'. Known: " . implode( ', ', array_keys( self::PAGES ) ) );
		}
		$id      = self::PAGES[ $key ];
		$post    = get_post( $id );
		$content = $this->{"build_{$key}"}();

		if ( isset( $assoc['dry-run'] ) ) {
			WP_CLI::log( $content );
			return;
		}
		$already = get_post_meta( $id, '_owc_pre_divi_content', true );
		if ( $already && ! isset( $assoc['force'] ) ) {
			WP_CLI::error( "Page $id was already converted. Use --force to rebuild from the code data (overwrites Divi edits)." );
		}
		if ( ! $already ) {
			update_post_meta( $id, '_owc_pre_divi_content', wp_slash( $post->post_content ) );
			update_post_meta( $id, '_owc_pre_divi_builder', (string) get_post_meta( $id, '_et_pb_use_builder', true ) );
		}
		wp_save_post_revision( $id );

		global $wpdb;
		$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) );
		update_post_meta( $id, '_et_pb_use_builder', 'on' );
		update_post_meta( $id, '_et_pb_built_for_post_type', 'page' );
		update_post_meta( $id, '_et_builder_version', 'VB|Divi|4.27.7' );
		update_post_meta( $id, '_et_pb_show_page_creation', 'off' );
		clean_post_cache( $id );
		$this->clear_divi_cache( $id );
		WP_CLI::success( "Page $id ($key) converted: " . strlen( $content ) . ' bytes of Divi content.' );
	}

	/**
	 * Restore a page's pre-conversion content.
	 *
	 * ## OPTIONS
	 *
	 * <page>
	 * : Page key.
	 */
	public function revert( $args ) {
		list( $key ) = $args;
		$id  = self::PAGES[ $key ] ?? 0;
		$old = $id ? get_post_meta( $id, '_owc_pre_divi_content', true ) : '';
		if ( ! $old ) {
			WP_CLI::error( 'Nothing to revert.' );
		}
		wp_save_post_revision( $id );
		global $wpdb;
		$wpdb->update( $wpdb->posts, array( 'post_content' => $old ), array( 'ID' => $id ) );
		update_post_meta( $id, '_et_pb_use_builder', get_post_meta( $id, '_owc_pre_divi_builder', true ) );
		delete_post_meta( $id, '_owc_pre_divi_content' );
		delete_post_meta( $id, '_owc_pre_divi_builder' );
		clean_post_cache( $id );
		$this->clear_divi_cache( $id );
		WP_CLI::success( "Page $id ($key) reverted." );
	}

	private function clear_divi_cache( $id ) {
		if ( class_exists( 'ET_Core_PageResource' ) ) {
			ET_Core_PageResource::remove_static_resources( $id, 'all' );
		}
		if ( function_exists( 'et_core_clear_wp_cache' ) ) {
			et_core_clear_wp_cache( $id );
		}
	}
}

WP_CLI::add_command( 'owc-divi', 'OWC_Divi_Convert_Command' );
