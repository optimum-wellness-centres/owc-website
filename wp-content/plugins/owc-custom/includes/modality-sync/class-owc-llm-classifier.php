<?php
defined( 'ABSPATH' ) || exit;

/**
 * Derives the free-text-only services (TCM, Osteopathy, ART, Graston,
 * Assisted Stretch, Laser, Shockwave — see config.php `llm_services`) from
 * each provider's "Areas of Interest" / "Modalities" text, via one Claude
 * call per batch of providers.
 *
 * Results are cached by a hash of each provider's own text, so a provider
 * whose description hasn't changed since the last run is never re-sent —
 * keeps this at effectively zero ongoing cost after the first run.
 *
 * Deliberately conservative: the prompt instructs the model to only return
 * a service when the text clearly supports it, and any provider the model
 * can't be parsed for is simply left with no extra services (never guessed).
 */
class OWC_Llm_Classifier {

	const CHUNK_SIZE = 40;
	const ENDPOINT    = 'https://api.anthropic.com/v1/messages';
	const API_VERSION = '2023-06-01';

	private $config;
	private $cache_file;
	private $errors = array();

	public function __construct( array $config ) {
		$this->config     = $config;
		$this->cache_file = owc_modality_sync_state_dir() . 'llm-cache.json';
	}

	/**
	 * @param array $providers provider_key => provider data (from the parser)
	 * @return array provider_key => [service names] (only providers with >=1 match are present)
	 */
	public function classify( array $providers ) {
		$services = array_keys( $this->config['llm_services'] );
		$cache    = $this->load_cache();

		$to_classify = array();
		foreach ( $providers as $key => $p ) {
			$hash = $this->hash_provider( $p );
			if ( isset( $cache[ $key ] ) && $cache[ $key ]['hash'] === $hash ) {
				continue; // unchanged since last run — reuse cached result
			}
			$to_classify[ $key ] = $p;
		}

		if ( empty( $to_classify ) ) {
			return $this->collect( $providers, $cache );
		}

		if ( empty( $this->config['anthropic_key'] ) ) {
			$this->errors[] = sprintf(
				'No Anthropic API key configured — skipped free-text classification for %d provider(s). Define OWC_ANTHROPIC_API_KEY in wp-config.php to enable it.',
				count( $to_classify )
			);
			return $this->collect( $providers, $cache );
		}

		foreach ( array_chunk( $to_classify, self::CHUNK_SIZE, true ) as $chunk ) {
			$result = $this->classify_chunk( $chunk, $services );
			foreach ( $chunk as $key => $p ) {
				$cache[ $key ] = array(
					'hash'     => $this->hash_provider( $p ),
					'services' => $result[ $key ] ?? array(),
				);
			}
		}

		$this->save_cache( $cache );

		return $this->collect( $providers, $cache );
	}

	public function errors() {
		return $this->errors;
	}

	private function collect( array $providers, array $cache ) {
		$out = array();
		foreach ( $providers as $key => $p ) {
			if ( ! empty( $cache[ $key ]['services'] ) ) {
				$out[ $key ] = $cache[ $key ]['services'];
			}
		}
		return $out;
	}

	private function hash_provider( array $p ) {
		return hash( 'sha256', implode( '|', array( $p['tab'], $p['col_a'], $p['areas'], $p['modalities'] ) ) );
	}

	/**
	 * @return array provider_key => [service names], for one chunk.
	 */
	private function classify_chunk( array $chunk, array $services ) {
		$payload = array();
		foreach ( $chunk as $key => $p ) {
			$payload[] = array(
				'key'        => $key,
				'discipline' => $p['tab'],
				'label'      => $p['col_a'],
				'areas_of_interest' => $p['areas'],
				'modalities' => $p['modalities'],
			);
		}

		$system = "You classify healthcare providers into additional clinical services they offer, based on free-text notes a clinic manager wrote. "
			. 'Only choose from this exact list of services: ' . implode( ', ', $services ) . ". "
			. 'Be conservative: include a service for a provider ONLY if their text clearly and specifically indicates it (a plain mention of the modality name, or an unambiguous synonym). '
			. "If the text is vague, unrelated, or you are not confident, omit that service for that provider — do not guess. "
			. 'A provider commonly has zero, one, or a few of these; most providers will match none. '
			. 'Respond with ONLY a single JSON object mapping each input "key" to an array of matched service names (using the exact spelling from the list). '
			. 'Include every input key, using an empty array [] when nothing matches. No prose, no markdown fences, no explanation — JSON only.';

		$body = array(
			'model'      => $this->config['anthropic_model'],
			'max_tokens' => 4096,
			'temperature' => 0,
			'system'     => $system,
			'messages'   => array(
				array(
					'role'    => 'user',
					'content' => wp_json_encode( $payload ),
				),
			),
		);

		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 60,
				'headers' => array(
					'x-api-key'         => $this->config['anthropic_key'],
					'anthropic-version' => self::API_VERSION,
					'content-type'      => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			$this->errors[] = 'Anthropic API request failed: ' . $response->get_error_message();
			return array();
		}

		$code = wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );

		if ( 200 !== $code ) {
			$this->errors[] = "Anthropic API returned HTTP {$code}: " . substr( $raw, 0, 400 );
			return array();
		}

		$decoded = json_decode( $raw, true );
		$text    = $decoded['content'][0]['text'] ?? '';
		$text    = trim( preg_replace( '/^```(?:json)?|```$/m', '', $text ) );

		$parsed = json_decode( $text, true );
		if ( ! is_array( $parsed ) ) {
			$this->errors[] = 'Could not parse a JSON object from the Anthropic response for this batch — those providers were left unclassified this run.';
			return array();
		}

		// Guard against the model inventing service names.
		$clean = array();
		foreach ( $parsed as $key => $list ) {
			if ( ! is_array( $list ) ) {
				continue;
			}
			$clean[ $key ] = array_values( array_intersect( $list, $services ) );
		}

		return $clean;
	}

	private function load_cache() {
		if ( ! file_exists( $this->cache_file ) ) {
			return array();
		}
		$data = json_decode( (string) file_get_contents( $this->cache_file ), true );
		return is_array( $data ) ? $data : array();
	}

	private function save_cache( array $cache ) {
		file_put_contents( $this->cache_file, wp_json_encode( $cache, JSON_PRETTY_PRINT ) );
	}
}
