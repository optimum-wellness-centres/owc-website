<?php
defined( 'ABSPATH' ) || exit;

/**
 * Reads the provider-locator workbook into:
 *   - providers:   provider_key => { tab, last, first, clinics[], col_a, areas, modalities }
 *   - tab_backing: clinic_slug => service_name => [provider_key, …]   (deterministic, from the tab)
 *   - unresolved:  rows whose "Clinics" cell didn't match any known clinic
 *
 * "Clinics" cells are matched by scanning the raw text for known clinic
 * phrases (word-boundary safe) rather than splitting on separators — the
 * sheet mixes ", / & + and" inconsistently and sometimes buries a real
 * clinic name inside a whole sentence ("OABNR ends Sept 20/23 / Strathmore
 * starts July 25/23" still correctly resolves to just Strathmore).
 */
class OWC_Modality_Parser {

	private $config;

	public function __construct( array $config ) {
		$this->config = $config;
	}

	public function parse( $xlsx_path ) {
		$reader = new OWC_Xlsx_Reader( $xlsx_path );

		$providers   = array();
		$tab_backing = array();
		$unresolved  = array();

		foreach ( $this->config['tabs'] as $tab ) {
			if ( ! in_array( $tab, $reader->sheet_names(), true ) ) {
				$unresolved[] = array(
					'tab'   => $tab,
					'issue' => 'sheet-missing',
					'raw'   => "Expected tab '{$tab}' not found in the workbook.",
				);
				continue;
			}

			$rows = $reader->rows( $tab );
			if ( empty( $rows ) ) {
				continue;
			}

			$cols = $this->resolve_columns( array_keys( $rows[0] ) );
			if ( ! $cols['clinic'] || ! $cols['last'] ) {
				$unresolved[] = array(
					'tab'   => $tab,
					'issue' => 'columns-not-found',
					'raw'   => 'Could not find Clinics/Last Name columns on this tab — header row may have changed.',
				);
				continue;
			}

			list( $svc_name, $svc_slug ) = $this->config['tab_services'][ $tab ];

			foreach ( $rows as $row ) {
				$last  = trim( $row[ $cols['last'] ] ?? '' );
				$first = $cols['first'] ? trim( $row[ $cols['first'] ] ?? '' ) : '';
				if ( '' === $last && '' === $first ) {
					continue; // Not a real provider row.
				}

				$raw_clinics = trim( $row[ $cols['clinic'] ] ?? '' );
				$match       = $this->match_clinics( $raw_clinics );

				if ( $match['unresolved'] ) {
					$unresolved[] = array(
						'tab'      => $tab,
						'provider' => trim( "{$first} {$last}" ),
						'issue'    => 'clinic-not-recognised',
						'raw'      => $raw_clinics,
					);
					continue;
				}

				$slugs = $match['all'] ? array_values( array_unique( array_values( $this->config['clinic_aliases'] ) ) ) : $match['slugs'];
				if ( empty( $slugs ) ) {
					continue; // Blank, or matched only a recognised skip token (e.g. "CPS").
				}

				$key = $tab . '|' . mb_strtolower( $last ) . '|' . mb_strtolower( $first );
				$providers[ $key ] = array(
					'tab'        => $tab,
					'last'       => $last,
					'first'      => $first,
					'clinics'    => $slugs,
					'col_a'      => $cols['col_a'] ? trim( $row[ $cols['col_a'] ] ?? '' ) : '',
					'areas'      => $cols['areas'] ? trim( $row[ $cols['areas'] ] ?? '' ) : '',
					'modalities' => $cols['modalities'] ? trim( $row[ $cols['modalities'] ] ?? '' ) : '',
				);

				foreach ( $slugs as $slug ) {
					$tab_backing[ $slug ][ $svc_name ][] = $key;
				}
			}
		}

		return array(
			'providers'   => $providers,
			'tab_backing' => $tab_backing,
			'unresolved'  => $unresolved,
		);
	}

	/**
	 * Scan raw "Clinics" text for known phrases.
	 *
	 * @return array{slugs: string[], all: bool, unresolved: bool}
	 */
	public function match_clinics( $raw ) {
		if ( '' === trim( $raw ) ) {
			return array( 'slugs' => array(), 'all' => false, 'unresolved' => false );
		}

		if ( $this->phrase_in_text( $this->config['all_locations_token'], $raw ) ) {
			return array( 'slugs' => array(), 'all' => true, 'unresolved' => false );
		}

		$slugs = array();
		foreach ( $this->config['clinic_aliases'] as $phrase => $slug ) {
			if ( $this->phrase_in_text( $phrase, $raw ) ) {
				$slugs[ $slug ] = true;
			}
		}

		if ( ! empty( $slugs ) ) {
			return array( 'slugs' => array_keys( $slugs ), 'all' => false, 'unresolved' => false );
		}

		foreach ( $this->config['clinic_skip'] as $phrase ) {
			if ( $this->phrase_in_text( $phrase, $raw ) ) {
				return array( 'slugs' => array(), 'all' => false, 'unresolved' => false ); // recognised, intentionally ignored
			}
		}

		return array( 'slugs' => array(), 'all' => false, 'unresolved' => true );
	}

	private function phrase_in_text( $phrase, $text ) {
		return (bool) preg_match( '/\b' . preg_quote( $phrase, '/' ) . '\b/i', $text );
	}

	/**
	 * Figure out which actual header text on this tab means what — the
	 * sheets don't all use identical headers/column order.
	 */
	private function resolve_columns( array $header_keys ) {
		$find = static function ( $needle ) use ( $header_keys ) {
			foreach ( $header_keys as $h ) {
				if ( false !== stripos( $h, $needle ) ) {
					return $h;
				}
			}
			return null;
		};
		// "Clinics" needs a stricter match than the rest: column A is always
		// "Services Offered / at Clinic", which also contains "clinic".
		$find_clinic = static function () use ( $header_keys ) {
			foreach ( $header_keys as $h ) {
				if ( 0 === stripos( trim( $h ), 'clinic' ) ) {
					return $h;
				}
			}
			return null;
		};

		return array(
			'clinic'     => $find_clinic(),
			'last'       => $find( 'last name' ),
			'first'      => $find( 'first name' ),
			'areas'      => $find( 'areas of interest' ),
			'modalities' => $find( 'modalit' ),
			'col_a'      => $header_keys[0] ?? null, // "Services Offered / at Clinic" — always first.
		);
	}
}
