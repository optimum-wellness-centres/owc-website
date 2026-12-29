<?php
defined( 'ABSPATH' ) || exit;

/**
 * Renders the practitioners assigned to whichever location Page is
 * currently being viewed. Takes no location setting itself — it always
 * derives context from get_queried_object_id() — which is what lets one
 * shared Theme Builder layout serve every clinic page.
 *
 * Deliberately minimal on the grid itself: full-bleed photo, name, role.
 * Clicking a tile expands a full-width detail panel directly below the
 * row that tile is in — each practitioner's detail element sits right
 * after their own tile in the DOM with grid-column: 1/-1, so CSS Grid's
 * own auto-placement naturally starts a new full-width row there with no
 * JS row/column math; the element is display:none while closed so it
 * never occupies a grid cell (and never forces a row-break) except while
 * actually open. Only one panel open at a time — opening one closes any
 * other. No JS framework, no dialog/modal — just enough vanilla JS to
 * toggle classes and animate height via the grid-template-rows trick.
 */
class OWC_Practitioner_Grid_Module extends ET_Builder_Module {

	public $slug       = 'owc_practitioner_grid';
	public $vb_support = 'on';

	protected function init() {
		$this->name             = esc_html__( 'Practitioner Grid', 'owc-custom' );
		$this->plural           = esc_html__( 'Practitioner Grids', 'owc-custom' );
		$this->main_css_element = '%%order_class%%.owc-practitioner-grid';
	}

	public function get_fields() {
		return array(
			'no_results_text' => array(
				'label'           => esc_html__( 'Text When No Practitioners Assigned', 'owc-custom' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'default'         => '',
				'toggle_slug'     => 'main_content',
				'description'     => esc_html__( 'Leave blank to render nothing on pages with no practitioners assigned yet.', 'owc-custom' ),
			),
		);
	}

	public function render( $attrs, $content, $render_slug ) {
		$page_id = get_queried_object_id();

		if ( ! $page_id || ! function_exists( 'owc_is_location_page' ) || ! owc_is_location_page( $page_id ) ) {
			return '';
		}

		$practitioners = owc_get_practitioners_for_location( $page_id );

		if ( empty( $practitioners ) ) {
			$no_results_text = $this->props['no_results_text'];

			if ( '' === $no_results_text ) {
				return '';
			}

			return sprintf( '<p class="owc-practitioner-grid-empty">%s</p>', esc_html( $no_results_text ) );
		}

		$booking_url = get_post_meta( $page_id, 'owc_location_booking_url', true );
		$clinic_name = get_the_title( $page_id );

		ob_start();
		?>
		<h2 class="owc-practitioner-grid-heading"><?php esc_html_e( 'Our Team', 'owc-custom' ); ?></h2>
		<div class="owc-practitioner-grid">
			<?php foreach ( $practitioners as $practitioner ) : ?>
				<?php
				$credentials = get_post_meta( $practitioner->ID, 'owc_practitioner_credentials', true );
				$languages   = get_post_meta( $practitioner->ID, 'owc_practitioner_languages', true );
				$modalities  = get_post_meta( $practitioner->ID, 'owc_practitioner_modalities', true );
				$joined_date = get_post_meta( $practitioner->ID, 'owc_practitioner_joined_date', true );
				$roles       = get_the_terms( $practitioner->ID, 'owc_practitioner_role' );
				$role_names  = ( $roles && ! is_wp_error( $roles ) ) ? wp_list_pluck( $roles, 'name' ) : array();

				$location_names = owc_get_practitioner_location_names( $practitioner->ID );
				$title_text     = trim( implode( ', ', $role_names ) . ( $credentials ? ' — ' . $credentials : '' ), ' —' );
				$panel_id        = 'owc-practitioner-panel-' . $practitioner->ID;

				// Describe this clinic's listing even when the practitioner works at several clinics.
				// The shared alt-brand filter appends the organization once for either image source.
				$card_alt = get_the_title( $practitioner );
				if ( $role_names ) {
					$card_alt .= ', ' . implode( ', ', array_unique( $role_names ) );
				}
				if ( $clinic_name ) {
					$card_alt .= ' at ' . $clinic_name;
				}

				$modality_items = array();
				if ( $modalities ) {
					// Source text is comma-separated natural-language prose (e.g.
					// "...Mindfulness, and Client-Centred Approaches."), so the
					// last item often carries a leading "and " once split — strip
					// it so each line reads as a clean list item, not a sentence
					// fragment.
					$modality_items = array_filter( array_map(
						function( $item ) {
							$item = trim( $item );
							return preg_replace( '/^and\s+/i', '', $item );
						},
						explode( ',', $modalities )
					) );
				}
				?>
				<button type="button" class="owc-practitioner-tile-trigger" data-owc-panel="<?php echo esc_attr( $panel_id ); ?>" aria-labelledby="<?php echo esc_attr( $panel_id ); ?>-label" aria-expanded="false" aria-controls="<?php echo esc_attr( $panel_id ); ?>">
					<span class="owc-practitioner-photo">
						<?php
						// Pre-cropped card photo (3:4, same chest-up framing for everyone):
						// images/practitioners/{attachment id}.webp, built by
						// tools/make-practitioner-crops.py. Falls back to the WordPress image.
						$card_thumb = (int) get_post_thumbnail_id( $practitioner->ID );
						$card_rel   = '/images/practitioners/' . $card_thumb . '.webp';
						$card_path  = get_stylesheet_directory() . $card_rel;
						?>
						<?php if ( $card_thumb && file_exists( $card_path ) ) : ?>
							<?php
							$card_size = getimagesize( $card_path );
							echo '<img src="' . esc_url( get_stylesheet_directory_uri() . $card_rel . '?ver=' . filemtime( $card_path ) ) . '"'
								. ' alt="' . esc_attr( $card_alt ) . '"'
								. ( $card_size ? ' width="' . (int) $card_size[0] . '" height="' . (int) $card_size[1] . '"' : '' )
								. ' loading="lazy" decoding="async">';
							?>
						<?php elseif ( has_post_thumbnail( $practitioner->ID ) ) : ?>
							<?php
							// 'medium' (300px max) was being upscaled by CSS to fill tiles that
							// render 300-370px+ wide on desktop — visibly softer than the source
							// photo. 'large' (1024px max) plus an explicit `sizes` hint matching
							// the grid's actual column counts lets the browser pick a properly
							// sized candidate from the automatic srcset instead. Has no effect on
							// practitioners whose original upload is smaller than 'large' — WP
							// never upscales past the source file, so a few photos are still
							// capped by their own low-res original (re-upload is the only real fix
							// for those).
							echo get_the_post_thumbnail(
								$practitioner->ID,
								'large',
								array(
									'alt'                => $card_alt,
									'data-owc-alt-brand' => '1',
									'sizes'              => '(min-width: 981px) 25vw, (min-width: 640px) 33vw, 50vw',
								)
							);
							?>
						<?php else : ?>
							<span class="owc-practitioner-photo-placeholder" aria-hidden="true"></span>
						<?php endif; ?>
					</span>
					<span class="owc-practitioner-overlay" id="<?php echo esc_attr( $panel_id ); ?>-label">
						<span class="owc-practitioner-name"><?php echo esc_html( get_the_title( $practitioner ) ); ?></span>
						<?php if ( $title_text ) : ?>
							<span class="owc-practitioner-title"><?php echo esc_html( $title_text ); ?></span>
						<?php endif; ?>
					</span>
					<span class="owc-practitioner-expand" aria-hidden="true"><span class="owc-practitioner-expand-label">Bio</span><svg viewBox="0 0 16 16" width="14" height="14" focusable="false"><path d="M3 6l5 5 5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
				</button>

				<div id="<?php echo esc_attr( $panel_id ); ?>" class="owc-practitioner-panel">
					<div class="owc-practitioner-panel-inner">
						<div class="owc-practitioner-panel-content">
							<button type="button" class="owc-practitioner-panel-close" data-owc-panel="<?php echo esc_attr( $panel_id ); ?>" aria-label="<?php esc_attr_e( 'Close', 'owc-custom' ); ?>">&times;</button>

							<div class="owc-practitioner-panel-body">
								<div class="owc-practitioner-panel-header">
									<div class="owc-practitioner-panel-namewrap">
										<h3 class="owc-practitioner-panel-name"><?php echo esc_html( get_the_title( $practitioner ) ); ?></h3>

										<?php if ( $title_text ) : ?>
											<p class="owc-practitioner-panel-title"><?php echo esc_html( $title_text ); ?></p>
										<?php endif; ?>
									</div>

									<?php if ( $languages || $location_names || $joined_date ) : ?>
										<div class="owc-practitioner-panel-facts">
											<?php if ( $languages ) : ?>
												<div class="owc-practitioner-panel-fact">
													<p class="owc-practitioner-panel-label"><?php esc_html_e( 'Languages', 'owc-custom' ); ?></p>
													<p class="owc-practitioner-panel-text"><?php echo esc_html( $languages ); ?></p>
												</div>
											<?php endif; ?>

											<?php if ( $location_names ) : ?>
												<div class="owc-practitioner-panel-fact">
													<p class="owc-practitioner-panel-label"><?php esc_html_e( 'Location', 'owc-custom' ); ?></p>
													<p class="owc-practitioner-panel-text"><?php echo esc_html( $location_names ); ?></p>
												</div>
											<?php endif; ?>

											<?php if ( $joined_date ) : ?>
												<div class="owc-practitioner-panel-fact">
													<p class="owc-practitioner-panel-label"><?php esc_html_e( 'Joined Team', 'owc-custom' ); ?></p>
													<p class="owc-practitioner-panel-text"><?php echo esc_html( date_i18n( 'F Y', strtotime( $joined_date ) ) ); ?></p>
												</div>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								</div>

								<?php if ( $modality_items ) : ?>
									<div class="owc-practitioner-panel-modalities">
										<p class="owc-practitioner-panel-label"><?php esc_html_e( 'Modalities', 'owc-custom' ); ?></p>
										<ul class="owc-practitioner-panel-list">
											<?php foreach ( $modality_items as $item ) : ?>
												<li><?php echo esc_html( $item ); ?></li>
											<?php endforeach; ?>
										</ul>
									</div>
								<?php endif; ?>

								<?php if ( $practitioner->post_content ) : ?>
									<div class="owc-practitioner-panel-bio">
										<?php echo wp_kses_post( apply_filters( 'the_content', $practitioner->post_content ) ); ?>
									</div>
								<?php endif; ?>

								<?php if ( $booking_url ) : ?>
									<a class="owc-practitioner-panel-book" href="<?php echo esc_url( $booking_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Book Now', 'owc-custom' ); ?></a>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<script>
		(function() {
			var grid = document.currentScript.previousElementSibling;
			if ( ! grid || ! grid.classList.contains('owc-practitioner-grid') ) {
				return;
			}

			var openPanel = null;
			var openTrigger = null;

			// The grid's column count changes at CSS breakpoints (2/3/4), so it's
			// read live from the actual rendered grid rather than duplicated here.
			function getColumnCount() {
				var cols = getComputedStyle(grid).gridTemplateColumns.trim().split(/\s+/);
				return cols.length || 1;
			}

			// Moves the panel to sit right after the LAST tile in the clicked
			// tile's row (instead of immediately after the clicked tile itself),
			// so the rest of that row stays put instead of splitting around it —
			// the panel opens below the full row, and the practitioner's name
			// inside it is what shows which tile was clicked.
			function positionPanel(trigger, panel) {
				var tiles = Array.prototype.slice.call(grid.querySelectorAll('.owc-practitioner-tile-trigger'));
				var idx = tiles.indexOf(trigger);
				if (idx === -1) {
					return;
				}
				var cols = getColumnCount();
				var rowStart = Math.floor(idx / cols) * cols;
				var rowEndIdx = Math.min(tiles.length - 1, rowStart + cols - 1);
				var rowEndTile = tiles[rowEndIdx];
				rowEndTile.insertAdjacentElement('afterend', panel);
			}

			function closePanel(panel) {
				panel.classList.remove('is-expanded');
				var trigger = grid.querySelector('[data-owc-panel="' + panel.id + '"].owc-practitioner-tile-trigger');
				if (trigger) {
					trigger.setAttribute('aria-expanded', 'false');
				}
				// Wait for the collapse transition to finish before fully
				// removing the panel from grid layout (display:none) — closing
				// it immediately would skip the animation.
				window.setTimeout(function() {
					if (!panel.classList.contains('is-expanded')) {
						panel.classList.remove('is-open');
					}
				}, 350);
				if (openPanel === panel) {
					openPanel = null;
					openTrigger = null;
				}
			}

			function openPanelFor(trigger) {
				var panel = document.getElementById(trigger.getAttribute('data-owc-panel'));
				if (!panel) {
					return;
				}
				if (openPanel && openPanel !== panel) {
					closePanel(openPanel);
				}
				positionPanel(trigger, panel);
				panel.classList.add('is-open');
				trigger.setAttribute('aria-expanded', 'true');
				// Force layout so the browser registers the display change
				// before adding the class that animates grid-template-rows —
				// otherwise the transition is skipped and it just snaps open.
				panel.offsetHeight; // eslint-disable-line no-unused-expressions
				panel.classList.add('is-expanded');
				openPanel = panel;
				openTrigger = trigger;
				panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
			}

			// Column count (and therefore which tile ends a row) can change on
			// resize — reposition the currently open panel so it stays directly
			// under its own row instead of drifting mid-row.
			var resizeTimer = null;
			window.addEventListener('resize', function() {
				if (!openPanel || !openTrigger) {
					return;
				}
				window.clearTimeout(resizeTimer);
				resizeTimer = window.setTimeout(function() {
					positionPanel(openTrigger, openPanel);
				}, 150);
			});

			grid.querySelectorAll('.owc-practitioner-tile-trigger').forEach(function(trigger) {
				trigger.addEventListener('click', function() {
					var panel = document.getElementById(trigger.getAttribute('data-owc-panel'));
					if (panel && panel.classList.contains('is-expanded')) {
						closePanel(panel);
					} else {
						openPanelFor(trigger);
					}
				});
			});

			grid.querySelectorAll('.owc-practitioner-panel-close').forEach(function(btn) {
				btn.addEventListener('click', function() {
					var panel = document.getElementById(btn.getAttribute('data-owc-panel'));
					if (panel) {
						closePanel(panel);
					}
				});
			});
		})();
		</script>
		<?php
		return ob_get_clean();
	}
}
