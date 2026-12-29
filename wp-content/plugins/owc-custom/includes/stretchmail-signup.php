<?php
/**
 * Only new, public footer signups. Gravity Forms owns each entry and its
 * notifications. StretchMail owns consent, duplicate handling and suppressions.
 */
defined( 'ABSPATH' ) || exit;

final class OWC_StretchMail_Signup {
	private const HOST    = 'clinic.example.org';
	private const URL     = 'https://mail.example.org/api/owc-newsletter';
	private const WORDING = 'owc-footer-v1';
	private const META    = '_owc_newsletter_v1';
	private const RETRY   = 'owc_stretchmail_retry';
	private const DELAYS  = array( 60, 300, 3600 );

	// Request-local only. Never infer consent from an entry merely existing.
	private static $validated_email = null;

	private static function production() {
		return 'production' === wp_get_environment_type()
			&& 'https://' . self::HOST === untrailingslashit( home_url() )
			&& self::HOST === strtolower( $_SERVER['HTTP_HOST'] ?? '' );
	}

	private static function frontend() {
		return self::production() && is_ssl() && ! is_admin() && ! wp_doing_cron()
			&& ! ( defined( 'WP_CLI' ) && WP_CLI )
			&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			&& ! GFCommon::is_preview();
	}

	public static function configure( $form ) {
		if ( ! self::frontend() || 1 !== (int) $form['id'] ) {
			return $form;
		}
		$form['enableHoneypot'] = true;
		$form['honeypotAction'] = 'spam';
		foreach ( $form['fields'] as $field ) {
			if ( 1 === (int) $field->id && 'email' === $field->type ) {
				$field->isRequired = true;
			}
		}
		return $form;
	}

	public static function terms( $tag ) {
		if ( ! self::frontend() ) {
			return $tag;
		}
		return $tag . '<p id="owc-newsletter-terms" style="color:#fff;font-size:14px;line-height:1.5;margin-bottom:12px">'
			. 'By selecting Subscribe, you agree to receive wellness tips, news and offers from Optimum Wellness Centres only. Unsubscribe anytime. '
			. '<a style="color:inherit;text-decoration:underline" href="/privacy-policy/">Privacy policy</a> · '
			. '<a style="color:inherit;text-decoration:underline" href="/contact-us/">Contact us</a></p>'
			. '<input type="hidden" name="owc_newsletter_terms" value="' . esc_attr( wp_create_nonce( self::WORDING ) ) . '">';
	}

	public static function validate( $result, $context ) {
		self::$validated_email = null;
		if ( 'form-submit' !== $context || ! self::frontend() || 1 !== (int) $result['form']['id']
			|| 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || '1' !== ( $_POST['gform_submit'] ?? '' )
			|| '1' !== ( $_POST['is_submit_1'] ?? '' ) || ! $result['is_valid'] ) {
			return $result;
		}
		$nonce = $_POST['owc_newsletter_terms'] ?? '';
		$value = $_POST['input_1'] ?? '';
		$email = is_string( $value ) ? trim( wp_unslash( $value ) ) : '';
		foreach ( $result['form']['fields'] as $field ) {
			if ( 1 !== (int) $field->id || 'email' !== $field->type ) {
				continue;
			}
			if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, self::WORDING ) ) {
				$field->validation_message = 'Please refresh the page and submit the newsletter form again.';
			} elseif ( strlen( $email ) > 254 || ! is_email( $email ) ) {
				$field->validation_message = 'Enter a valid email address.';
			} else {
				self::$validated_email = $email;
				return $result;
			}
			$field->failed_validation = true;
			break;
		}
		$result['is_valid'] = false;
		return $result;
	}

	private static function key() {
		$path = dirname( untrailingslashit( ABSPATH ) ) . '/.newsletter-example-key';
		if ( ! is_readable( $path ) || ! is_file( $path ) ) {
			return '';
		}
		$key = trim( (string) @file_get_contents( $path ) );
		return preg_match( '/^[a-f0-9]{64}$/D', $key ) ? $key : '';
	}

	private static function body( $id, $email, $submitted, $ip, $key ) {
		return wp_json_encode(
			array(
				'email'          => $email,
				'entryId'        => (string) $id,
				'submittedAt'    => $submitted,
				'wordingVersion' => self::WORDING,
				'ipHash'         => hash_hmac( 'sha256', filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : 'unknown', $key ),
			)
		);
	}

	private static function post( $body, $key ) {
		$timestamp = (string) time();
		$response  = wp_safe_remote_post(
			self::URL,
			array(
				'timeout'             => 5,
				'redirection'         => 0,
				'sslverify'           => true,
				'limit_response_size' => 1024,
				'headers'             => array(
					'Content-Type'    => 'application/json',
					'X-OWC-Timestamp' => $timestamp,
					'X-OWC-Signature' => hash_hmac( 'sha256', $timestamp . '.' . $body, $key ),
				),
				'body'                => $body,
			)
		);
		return is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
	}

	/** Only this fixed CLI diagnostic can use the endpoint's reserved no-write ID. */
	public static function probe() {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! self::production() ) {
			return 0;
		}
		$key = self::key();
		return $key ? self::post( self::body( '0', 'owc-probe@example.test', time(), '', $key ), $key ) : 0;
	}

	// After GF has saved and checked spam, before it renders the confirmation.
	public static function saved( $entry, $form ) {
		$email = self::$validated_email;
		self::$validated_email = null;
		if ( $email && self::frontend() && 1 === (int) $form['id'] && ! empty( $form['enableHoneypot'] )
			&& $email === ( $entry['1'] ?? '' ) && 'form-submit' === GFFormDisplay::get_submission_context() ) {
			self::deliver( $entry, false );
		}
		return $entry;
	}

	public static function retry( $id ) {
		if ( ! wp_doing_cron() || ! self::production() || ! is_ssl() || ( defined( 'WP_CLI' ) && WP_CLI )
			|| ! is_int( $id ) || $id < 1 || ! class_exists( 'GFAPI' ) ) {
			return;
		}
		$entry = GFAPI::get_entry( $id );
		if ( is_array( $entry ) && $id === (int) $entry['id'] ) {
			self::deliver( $entry, true );
		}
	}

	private static function deliver( $entry, $retry ) {
		$id = (int) ( $entry['id'] ?? 0 );
		if ( $id < 1 || (string) $id !== (string) $entry['id'] || 1 !== (int) ( $entry['form_id'] ?? 0 )
			|| 'active' !== ( $entry['status'] ?? '' ) || ! is_string( $entry['1'] ?? null ) || ! is_email( $entry['1'] ) ) {
			return;
		}

		// Concurrent cron workers must not consume the same retry.
		$lock = 'owc_newsletter_lock_' . $id;
		if ( ! add_option( $lock, 1, '', false ) ) {
			return;
		}
		try {
			$state = gform_get_meta( $id, self::META );
			if ( $retry ) {
				if ( 'pending' !== ( $state['status'] ?? '' ) || time() < ( $state['due'] ?? PHP_INT_MAX ) ) {
					return;
				}
			} elseif ( false !== $state ) {
				return;
			}

			$date = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $entry['date_created'] ?? '', new DateTimeZone( 'UTC' ) );
			$age  = $date ? time() - $date->getTimestamp() : PHP_INT_MAX;
			$key  = self::key();
			if ( ! $key || $age < -30 || $age > ( $retry ? DAY_IN_SECONDS : 120 )
				|| $date->format( 'Y-m-d H:i:s' ) !== $entry['date_created'] ) {
				gform_update_meta( $id, self::META, array( 'status' => 'failed' ), 1 );
				return;
			}

			$body = self::body( $id, $entry['1'], $date->getTimestamp(), $entry['ip'] ?? '', $key );
			// A later edit to an address, date or IP is not a new signup.
			$fingerprint = hash_hmac( 'sha256', $body, $key );
			$attempt     = $retry ? (int) ( $state['attempt'] ?? 0 ) + 1 : 1;
			if ( ! $body || ( $retry && ( $attempt < 2 || $attempt > 4 || ! hash_equals( $state['fingerprint'] ?? '', $fingerprint ) ) ) ) {
				gform_update_meta( $id, self::META, array( 'status' => 'failed' ), 1 );
				return;
			}
			$state = array( 'status' => 'sending', 'attempt' => $attempt, 'wording' => self::WORDING );
			if ( ! gform_update_meta( $id, self::META, $state, 1 ) ) {
				return;
			}
			$code  = self::post( $body, $key );
			$delay = self::DELAYS[ $attempt - 1 ] ?? 0;
			$state['status'] = 202 === $code ? 'accepted' : 'failed';
			if ( $delay && $age + $delay < DAY_IN_SECONDS && ( in_array( $code, array( 0, 408, 429 ), true ) || $code >= 500 ) ) {
				$due = time() + $delay;
				if ( true === wp_schedule_single_event( $due, self::RETRY, array( $id ), true ) ) {
					$state['status']      = 'pending';
					$state['due']         = $due;
					$state['fingerprint'] = $fingerprint;
				}
			}
			gform_update_meta( $id, self::META, $state, 1 );
		} finally {
			delete_option( $lock );
		}
	}

	public static function confirmation( $message, $form, $entry ) {
		if ( ! self::frontend() || 1 !== (int) $form['id'] ) {
			return $message;
		}
		$state = empty( $entry['id'] ) ? array() : gform_get_meta( (int) $entry['id'], self::META );
		$status = $state['status'] ?? 'failed';
		if ( 'accepted' === $status || 'spam' === ( $entry['status'] ?? '' ) || empty( $entry ) ) {
			$text = 'Thanks for your interest in Optimum Wellness Centres emails. We’ll respect your email preferences.';
		} elseif ( 'pending' === $status ) {
			$text = 'Your newsletter request is saved and still being processed. You don’t need to submit it again.';
		} else {
			$text = 'We couldn’t complete your newsletter signup. Please try again later or <a href="/contact-us/">contact us</a>.';
		}
		return '<div id="gf_1" class="gform_anchor" tabindex="-1"></div><div id="gform_confirmation_wrapper_1" class="gform_confirmation_wrapper">'
			. '<div id="gform_confirmation_message_1" class="gform_confirmation_message" style="color:#fff" role="status" aria-live="polite">'
			. $text . '</div></div>';
	}

	public static function anchor( $anchor ) {
		return self::frontend() ? true : $anchor;
	}

	public static function register() {
		add_filter( 'gform_form_post_get_meta_1', array( self::class, 'configure' ) );
		add_filter( 'gform_form_tag_1', array( self::class, 'terms' ) );
		add_filter( 'gform_validation_1', array( self::class, 'validate' ), 99, 2 );
		add_filter( 'gform_entry_post_save_1', array( self::class, 'saved' ), 10, 2 );
		add_filter( 'gform_confirmation_1', array( self::class, 'confirmation' ), 10, 3 );
		add_filter( 'gform_confirmation_anchor_1', array( self::class, 'anchor' ) );
		add_action( self::RETRY, array( self::class, 'retry' ) );
	}
}
OWC_StretchMail_Signup::register();
