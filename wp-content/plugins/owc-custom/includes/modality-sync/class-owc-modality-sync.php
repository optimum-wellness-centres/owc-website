<?php
defined( 'ABSPATH' ) || exit;

/**
 * Orchestrates one sync run: fetch workbook -> parse -> classify free text ->
 * diff against each location's current owc_location_services -> (optionally)
 * apply the additions. Removals are NEVER applied automatically — only
 * reported, per the site owner's explicit call.
 */
class OWC_Modality_Sync {

	private $config;

	public function __construct() {
		$this->config = owc_modality_sync_config();
	}

	/**
	 * @param array $args {
	 *   @type string|null $file      Local .xlsx path to use instead of fetching Dropbox (testing).
	 *   @type bool        $apply     Actually write the additions. Default false (dry-run).
	 *   @type bool        $skip_llm  Skip the free-text classification step entirely.
	 * }
	 * @return array The full structured report (also see render_text()).
	 */
	public function run( array $args = array() ) {
		$args = array_merge( array( 'file' => null, 'apply' => false, 'skip_llm' => false ), $args );
		$report = array(
			'errors'     => array(),
			'unresolved' => array(),
			'providers'  => array(),
			'locations'  => array(), // slug => [title, adds[], flags[]]
			'applied'    => $args['apply'],
			'hash'       => null,
			'hash_changed' => null,
		);

		try {
			$workbook_path = $this->fetch_workbook( $args['file'] );
		} catch ( RuntimeException $e ) {
			$report['errors'][] = $e->getMessage();
			return $report;
		}

		$report['hash'] = hash_file( 'sha256', $workbook_path );
		$report['hash_changed'] = $this->record_hash( $report['hash'] );

		try {
			$parser = new OWC_Modality_Parser( $this->config );
			$parsed = $parser->parse( $workbook_path );
		} catch ( RuntimeException $e ) {
			$report['errors'][] = 'Could not parse workbook: ' . $e->getMessage();
			return $report;
		}

		$report['unresolved'] = $parsed['unresolved'];
		$report['providers']  = $parsed['providers']; // exposed for the (separate, read-only) practitioner-match preview
		$backing = $parsed['tab_backing']; // clinic_slug => service_name => [provider_key,...]

		if ( ! $args['skip_llm'] ) {
			$classifier    = new OWC_Llm_Classifier( $this->config );
			$llm_by_provider = $classifier->classify( $parsed['providers'] );
			foreach ( $llm_by_provider as $provider_key => $service_names ) {
				$clinics = $parsed['providers'][ $provider_key ]['clinics'] ?? array();
				foreach ( $service_names as $service_name ) {
					foreach ( $clinics as $slug ) {
						$backing[ $slug ][ $service_name ][] = $provider_key;
					}
				}
			}
			$report['errors'] = array_merge( $report['errors'], $classifier->errors() );
		}

		$managed = array(); // canonical name => slug|null
		foreach ( $this->config['tab_services'] as $pair ) {
			$managed[ $pair[0] ] = $pair[1];
		}
		foreach ( $this->config['llm_services'] as $name => $slug ) {
			$managed[ $name ] = $slug;
		}

		$locations = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => -1,
				'meta_key'    => 'owc_location_phone', // marks a real clinic page (see meta-location.php)
			)
		);

		foreach ( $locations as $location ) {
			$slug    = $location->post_name;
			$current = $this->parse_current_services( (string) get_post_meta( $location->ID, 'owc_location_services', true ) );
			$current_norm = array();
			foreach ( $current as $line ) {
				$current_norm[ $this->norm( $line['name'] ) ] = $line;
			}

			$adds  = array();
			$flags = array();

			foreach ( $managed as $name => $svc_slug ) {
				$backed_by = $backing[ $slug ][ $name ] ?? array();
				$is_present = isset( $current_norm[ $this->norm( $name ) ] );

				if ( ! empty( $backed_by ) && ! $is_present ) {
					$adds[] = array( 'name' => $name, 'slug' => $svc_slug, 'providers' => array_unique( $backed_by ) );
				} elseif ( empty( $backed_by ) && $is_present ) {
					$flags[] = array( 'name' => $current_norm[ $this->norm( $name ) ]['name'] );
				}
			}

			if ( $adds || $flags ) {
				$report['locations'][ $slug ] = array(
					'id'    => $location->ID,
					'title' => $location->post_title,
					'adds'  => $adds,
					'flags' => $flags,
				);
			}

			if ( $args['apply'] && $adds ) {
				$this->apply_additions( $location->ID, $location->post_title, $adds );
			}
		}

		return $report;
	}

	public function render_text( array $report ) {
		$out = array();

		if ( $report['errors'] ) {
			$out[] = '=== ERRORS ===';
			foreach ( $report['errors'] as $e ) {
				$out[] = '  ! ' . $e;
			}
			$out[] = '';
		}

		if ( null !== $report['hash'] ) {
			$out[] = sprintf(
				'Workbook hash: %s (%s since last run)',
				substr( $report['hash'], 0, 12 ),
				$report['hash_changed'] ? 'CHANGED' : 'unchanged'
			);
			$out[] = '';
		}

		if ( empty( $report['locations'] ) ) {
			$out[] = 'No additions or removal-flags for any location.';
		} else {
			foreach ( $report['locations'] as $slug => $loc ) {
				$out[] = "=== {$loc['title']} ({$slug}) ===";
				foreach ( $loc['adds'] as $a ) {
					$out[] = '  + ' . $a['name'] . ( $report['applied'] ? ' [applied]' : ' [would add]' );
				}
				foreach ( $loc['flags'] as $f ) {
					$out[] = '  ? ' . $f['name'] . ' — no current provider backs this; consider removing (not auto-removed)';
				}
				$out[] = '';
			}
		}

		if ( $report['unresolved'] ) {
			$out[] = '=== UNRESOLVED ROWS (need a human look) ===';
			foreach ( $report['unresolved'] as $u ) {
				$provider = $u['provider'] ?? '';
				$out[] = sprintf( '  [%s] %s — "%s" (%s)', $u['tab'], $provider, $u['raw'], $u['issue'] );
			}
			$out[] = '';
		}

		return implode( "\n", $out );
	}

	private function apply_additions( $post_id, $title, array $adds ) {
		$meta = (string) get_post_meta( $post_id, 'owc_location_services', true );
		$lines = array_filter( array_map( 'rtrim', preg_split( '/\r\n|\r|\n/', $meta ) ) );

		$log_lines = array();
		foreach ( $adds as $a ) {
			$url = $a['slug'] ? "/services/{$a['slug']}/" : '';
			$lines[] = $a['name'] . '|' . $url;
			$log_lines[] = sprintf( '%s | %s | +%s', gmdate( 'c' ), $title, $a['name'] );
		}

		update_post_meta( $post_id, 'owc_location_services', implode( "\n", $lines ) );
		file_put_contents( owc_modality_sync_state_dir() . 'sync.log', implode( "\n", $log_lines ) . "\n", FILE_APPEND );
	}

	private function parse_current_services( $meta ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $meta ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts = explode( '|', $line, 2 );
			$out[] = array( 'name' => trim( $parts[0] ), 'url' => trim( $parts[1] ?? '' ) );
		}
		return $out;
	}

	private function norm( $name ) {
		$n = mb_strtolower( trim( $name ) );
		if ( isset( $this->config['name_aliases'][ $n ] ) ) {
			$n = mb_strtolower( trim( $this->config['name_aliases'][ $n ] ) );
		}
		return $n;
	}

	private function fetch_workbook( $override_path ) {
		if ( $override_path ) {
			if ( ! file_exists( $override_path ) ) {
				throw new RuntimeException( "File not found: {$override_path}" );
			}
			return $override_path;
		}

		if ( empty( $this->config['sheet_url'] ) ) {
			throw new RuntimeException( 'No sheet_url configured — define OWC_MODALITY_SHEET_URL in wp-config.php, or pass --file for a local test.' );
		}

		$response = wp_remote_get( $this->config['sheet_url'], array( 'timeout' => 60 ) );
		if ( is_wp_error( $response ) ) {
			throw new RuntimeException( 'Dropbox fetch failed: ' . $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			throw new RuntimeException( "Dropbox fetch returned HTTP {$code}." );
		}

		$body = wp_remote_retrieve_body( $response );
		if ( strlen( $body ) < 1000 || 'PK' !== substr( $body, 0, 2 ) ) {
			throw new RuntimeException( 'Downloaded file is not a valid .xlsx (Dropbox link may have expired or changed).' );
		}

		$path = owc_modality_sync_state_dir() . 'workbook.xlsx';
		file_put_contents( $path, $body );
		return $path;
	}

	private function record_hash( $hash ) {
		$file = owc_modality_sync_state_dir() . 'last-hash.txt';
		$prev = file_exists( $file ) ? trim( (string) file_get_contents( $file ) ) : null;
		file_put_contents( $file, $hash );
		return $hash !== $prev;
	}
}
