<?php
defined( 'ABSPATH' ) || exit;

/**
 * Phase 3 preview — NOT wired to `apply`, never writes anything.
 *
 * Matches each provider-locator row to the closest `owc_practitioner` post
 * by name (there is no reliable shared ID between the sheet and the CPT —
 * "Prac ID" is blank on many rows and its format varies), so the site owner
 * can eyeball how well that would work before any automated write to real
 * practitioner profiles is considered.
 */
class OWC_Practitioner_Match {

	/**
	 * @param array $providers provider_key => provider data (from OWC_Modality_Parser)
	 * @return array[] one row per sheet provider
	 */
	public function report( array $providers ) {
		$loc_id_to_slug = array();
		foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'owc_location_phone' ) ) as $loc ) {
			$loc_id_to_slug[ $loc->ID ] = $loc->post_name;
		}

		$practitioners = array();
		foreach ( get_posts( array( 'post_type' => 'owc_practitioner', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
			$loc_ids = array_map( 'intval', (array) get_post_meta( $p->ID, 'owc_location_page_id', false ) );
			$slugs   = array();
			foreach ( $loc_ids as $lid ) {
				if ( isset( $loc_id_to_slug[ $lid ] ) ) {
					$slugs[] = $loc_id_to_slug[ $lid ];
				}
			}
			$practitioners[] = array(
				'id'            => $p->ID,
				'title'         => $p->post_title,
				'norm'          => $this->norm_name( $p->post_title ),
				'norm_no_paren' => $this->norm_name( preg_replace( '/\([^)]*\)/', '', $p->post_title ) ),
				'slugs'         => $slugs,
				'modalities'    => (string) get_post_meta( $p->ID, 'owc_practitioner_modalities', true ),
			);
		}

		$rows = array();
		foreach ( $providers as $prov ) {
			$full = trim( $prov['first'] . ' ' . $prov['last'] );
			$norm = $this->norm_name( $full );
			$last_norm = $this->norm_name( $prov['last'] );

			$best = null;
			$best_score = 0;

			foreach ( $practitioners as $pr ) {
				$score = 0;
				if ( $pr['norm'] === $norm || $pr['norm_no_paren'] === $norm ) {
					$score = 100;
				} elseif ( '' !== $norm && ( false !== strpos( $pr['norm'], $norm ) || false !== strpos( $norm, $pr['norm'] ) ) ) {
					$score = 70;
				} elseif ( '' !== $last_norm && false !== strpos( $pr['norm'], $last_norm ) ) {
					$score = 35;
				}
				if ( $score > 0 && array_intersect( $pr['slugs'], $prov['clinics'] ) ) {
					$score += 15; // same clinic on both sides raises confidence
				}
				if ( $score > $best_score ) {
					$best_score = $score;
					$best = $pr;
				}
			}

			$rows[] = array(
				'sheet_provider' => $full,
				'sheet_tab'      => $prov['tab'],
				'sheet_clinics'  => $prov['clinics'],
				'sheet_text'     => trim( $prov['areas'] . ' ' . $prov['modalities'] ),
				'confidence'     => $best_score,
				'match'          => $best ? array(
					'id'                 => $best['id'],
					'title'              => $best['title'],
					'current_modalities' => $best['modalities'],
					'location_overlap'   => (bool) array_intersect( $best['slugs'], $prov['clinics'] ),
				) : null,
			);
		}

		return $rows;
	}

	public function render_text( array $rows ) {
		$out   = array();
		$out[] = 'Practitioner match preview — READ-ONLY, nothing is written.';
		$out[] = 'Maps each sheet provider to the closest owc_practitioner post by name, for review before any automated write to practitioner profiles is considered.';
		$out[] = '';

		foreach ( $rows as $r ) {
			$tag = $r['confidence'] >= 100 ? 'MATCH' : ( $r['confidence'] >= 60 ? 'LIKELY' : ( $r['confidence'] > 0 ? 'WEAK' : 'NO MATCH' ) );
			$out[] = sprintf( '[%s] %s  (%s, %s)', $tag, $r['sheet_provider'], $r['sheet_tab'], implode( ', ', $r['sheet_clinics'] ) );
			if ( $r['match'] ) {
				$out[] = sprintf(
					'    -> #%d %s%s',
					$r['match']['id'],
					$r['match']['title'],
					$r['match']['location_overlap'] ? ' [location matches]' : ' [location differs / unconfirmed]'
				);
				$out[] = '    current owc_practitioner_modalities: ' . ( $r['match']['current_modalities'] ?: '(empty)' );
			} else {
				$out[] = '    -> no candidate found in owc_practitioner';
			}
			$out[] = '    sheet text: ' . mb_strimwidth( $r['sheet_text'], 0, 160, '…' );
			$out[] = '';
		}

		return implode( "\n", $out );
	}

	private function norm_name( $name ) {
		$n = mb_strtolower( trim( $name ) );
		$n = preg_replace( '/[^a-z\s]/', '', $n );
		$n = preg_replace( '/\bdr\b/', '', $n ); // practitioner post titles are usually "Dr. First Last"
		$n = preg_replace( '/\s+/', ' ', $n );
		return trim( $n );
	}
}
