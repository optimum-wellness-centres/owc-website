<?php
// Run in isolation: php tools/test-stretchmail-signup.php. No WP boot, HTTP, DB, or email.
if ( PHP_SAPI !== 'cli' || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
$dir = sys_get_temp_dir() . '/owc-signup-' . bin2hex( random_bytes( 8 ) );
if ( ! mkdir( $dir, 0700 ) ) {
	exit( 1 );
}
define( 'ABSPATH', $dir . '/public_html/' );
define( 'DAY_IN_SECONDS', 86400 );
$key_path = $dir . '/.newsletter-example-key';
register_shutdown_function( static function () use ( $key_path, $dir ) {
	if ( is_file( $key_path ) ) {
		unlink( $key_path );
	}
	rmdir( $dir );
} );

const HOST = 'clinic.example.org';
const META = '_owc_newsletter_v1';
$home = 'https://' . HOST;
$environment = 'production';
$admin = $cron = $preview = $lock = false;
$ssl = $schedule = true;
$code = 202;
$meta = $options = $events = $requests = $entries = $hooks = array();
$count = 0;
function check( $pass, $message ) {
	global $count;
	if ( ! $pass ) {
		throw new Exception( $message );
	}
	$count++;
}
class GFCommon {
	public static function is_preview() { return $GLOBALS['preview']; }
}
class GFFormDisplay {
	public static function get_submission_context() { return 'form-submit'; }
}
class GFAPI {
	public static function get_entry( $id ) { return $GLOBALS['entries'][ $id ] ?? null; }
}
function wp_get_environment_type() { return $GLOBALS['environment']; }
function untrailingslashit( $s ) { return rtrim( $s, '/' ); }
function home_url() { return $GLOBALS['home']; }
function wp_doing_cron() { return $GLOBALS['cron']; }
function is_admin() { return $GLOBALS['admin']; }
function is_ssl() { return $GLOBALS['ssl']; }
function is_email( $s ) { return filter_var( $s, FILTER_VALIDATE_EMAIL ); }
function wp_unslash( $s ) { return stripslashes( $s ); }
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function wp_create_nonce( $name ) { return $name . '-nonce'; }
function wp_verify_nonce( $nonce, $name ) { return wp_create_nonce( $name ) === $nonce; }
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) { $GLOBALS['hooks'][ $hook ] = $callback; }
function add_action( ...$args ) { add_filter( ...$args ); }
function add_option( $key, $value, $unused, $autoload ) {
	if ( isset( $GLOBALS['options'][ $key ] ) ) { return false; }
	$GLOBALS['options'][ $key ] = $value;
	return true;
}
function delete_option( $key ) { unset( $GLOBALS['options'][ $key ] ); }
function gform_get_meta( $id, $key ) { return $GLOBALS['meta'][ $id ][ $key ] ?? false; }
function gform_update_meta( $id, $key, $value, $form ) {
	$GLOBALS['meta'][ $id ][ $key ] = $value;
	return 1;
}
function wp_json_encode( $value ) { return json_encode( $value, JSON_THROW_ON_ERROR ); }
function wp_safe_remote_post( $url, $args ) {
	$GLOBALS['requests'][] = array( $url, $args );
	return $GLOBALS['code'];
}
function is_wp_error( $response ) { return 0 === $response; }
function wp_remote_retrieve_response_code( $response ) { return $response; }
function wp_schedule_single_event( $time, $hook, $args, $wp_error ) {
	if ( ! $GLOBALS['schedule'] ) { return false; }
	$GLOBALS['events'][] = array( $time, $hook, $args );
	return true;
}
require dirname( __DIR__ ) . '/includes/stretchmail-signup.php';
use OWC_StretchMail_Signup as Signup;

$_SERVER['HTTP_HOST'] = HOST;
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = array(
	'gform_submit' => '1', 'is_submit_1' => '1', 'input_1' => 'person+news@example.test',
	'owc_newsletter_terms' => 'owc-footer-v1-nonce',
);
$raw = array( 'id' => 1, 'fields' => array( (object) array( 'id' => 1, 'type' => 'email' ) ) );
$form = Signup::configure( $raw );
check( $form['fields'][0]->isRequired && $form['enableHoneypot'] && 'spam' === $form['honeypotAction'], 'require email and GF spam filter' );
$tag = Signup::terms( '<form>' );
foreach ( array( 'owc-footer-v1-nonce', 'Optimum Wellness Centres only', 'Unsubscribe anytime', '/privacy-policy/', '/contact-us/' ) as $needle ) {
	check( str_contains( $tag, $needle ), $needle );
}
check( ! isset( $hooks['gform_after_submission'], $hooks['gform_confirmation_2'] ) && isset( $hooks['gform_entry_post_save_1'] ), 'scoped event' );
function entry( $id ) {
	return array(
		'id' => (string) $id, 'form_id' => '1', '1' => 'person+news@example.test', '2' => 'not sent',
		'ip' => '192.0.2.51', 'status' => 'active', 'date_created' => gmdate( 'Y-m-d H:i:s', time() - 1 ),
	);
}
function save_test( $entry, $context = 'form-submit', $f = null ) {
	global $form, $entries;
	$f = $f ?? $form;
	$entries[ $entry['id'] ] = $entry;
	Signup::validate( array( 'is_valid' => true, 'form' => $f ), $context );
	check( Signup::saved( $entry, $f ) === $entry, 'entry retained' );
	return Signup::confirmation( 'default', $f, $entry );
}
function due( $id ) {
	global $meta, $cron;
	$meta[ $id ][ META ]['due'] = time() - 1;
	$cron = true;
	Signup::retry( $id );
	$cron = false;
}

$key = str_repeat( 'ab', 32 );
check( str_contains( save_test( entry( 1 ) ), 'couldn’t complete' ), 'missing secret' );
foreach ( array( 'short', str_repeat( 'A', 64 ), str_repeat( 'g', 64 ) ) as $n => $secret ) {
	file_put_contents( $key_path, $secret );
	save_test( entry( $n + 2 ) );
}
file_put_contents( $key_path, $key . "\n" );
foreach ( array( 'admin' => true, 'preview' => true, 'ssl' => false, 'environment' => 'staging', 'home' => 'https://staging.' . HOST, 'cron' => true ) as $field => $bad ) {
	$original = $$field;
	$$field = $bad;
	check( '<form>' === Signup::terms( '<form>' ), 'blocked ' . $field );
	save_test( entry( 6 ) );
	$$field = $original;
}
$_SERVER['HTTP_HOST'] = 'staging.' . HOST;
save_test( entry( 7 ) );
$_SERVER['HTTP_HOST'] = HOST;
save_test( entry( 8 ), 'api-submit' );
save_test( entry( 9 ), 'api-validate' );
save_test( entry( 10 ), 'form-submit', array_replace( $form, array( 'id' => 2 ) ) );
foreach ( array( array( 'status' => 'spam' ), array( 'status' => 'trash' ), array( 'form_id' => '2' ), array( '1' => 'other@example.test' ), array( 'date_created' => '2020-02-20 00:00:00' ), array( 'date_created' => 'bad' ), array( 'id' => '0' ) ) as $n => $bad ) {
	save_test( array_replace( entry( 11 + $n ), $bad ) );
}
foreach ( array( 'owc_newsletter_terms' => 'stale', 'input_1' => 'invalid' ) as $field => $bad ) {
	$good = $_POST[ $field ];
	$_POST[ $field ] = $bad;
	check( ! Signup::validate( array( 'is_valid' => true, 'form' => $form ), 'form-submit' )['is_valid'], $field . ' validation' );
	$_POST[ $field ] = $good;
}
Signup::saved( entry( 20 ), $form );
$cron = true;
Signup::retry( 10 );
$cron = false;
check( Signup::probe() === 0 && ! $requests && ! $events, 'no historical, invalid, admin, form 2, probe, preview, API or nonproduction requests' );

$first = entry( 30 );
$message = save_test( $first );
check( count( $requests ) === 1 && 'accepted' === $meta[30][META]['status'] && ! $events, 'accepted once' );
check( str_contains( $message, 'role="status"' ) && ! preg_match( '/inbox|confirm your|subscribed|blocked|person\+news/i', $message ), 'neutral response' );
list( $url, $args ) = $requests[0];
check( 'https://mail.example.org/api/owc-newsletter' === $url && $args['sslverify'] && 0 === $args['redirection'], 'HTTPS no redirects' );
$payload = json_decode( $args['body'], true, 512, JSON_THROW_ON_ERROR );
check( $payload === array(
	'email' => $first['1'], 'entryId' => '30', 'submittedAt' => strtotime( $first['date_created'] . ' UTC' ),
	'wordingVersion' => 'owc-footer-v1', 'ipHash' => hash_hmac( 'sha256', $first['ip'], $key ),
), 'minimal payload and UTC date' );
$timestamp = $args['headers']['X-OWC-Timestamp'];
check( is_string( $timestamp ) && abs( time() - (int) $timestamp ) < 10 && hash_hmac( 'sha256', $timestamp . '.' . $args['body'], $key ) === $args['headers']['X-OWC-Signature'], 'HMAC over exact body' );
check( ! str_contains( json_encode( $requests ), $first['ip'] ) && ! str_contains( json_encode( $meta ), '@' ), 'no raw IP, no additional email storage' );
save_test( $first );
due( 30 );
check( count( $requests ) === 1, 'no accepted replay' );

$code = 429;
check( str_contains( save_test( entry( 31 ) ), 'still being processed' ), 'pending confirmation' );
check( $events[0][1] === 'owc_stretchmail_retry' && $events[0][2] === array( 31 ) && abs( $events[0][0] - time() - 60 ) < 5, 'retry ID only' );
$cron = true;
Signup::retry( 31 );
$environment = 'staging';
due( 31 );
$environment = 'production';
$_SERVER['HTTP_HOST'] = 'staging.' . HOST;
due( 31 );
$_SERVER['HTTP_HOST'] = HOST;
$options['owc_newsletter_lock_31'] = 1;
due( 31 );
unset( $options['owc_newsletter_lock_31'] );
check( count( $requests ) === 2, 'early, staging and locked retries blocked' );
$code = 503;
due( 31 );
$code = 0;
due( 31 );
check( abs( $events[1][0] - time() - 300 ) < 5 && abs( $events[2][0] - time() - 3600 ) < 5, 'bounded delayed retries' );
due( 31 );
due( 31 );
check( count( $requests ) === 5 && count( $events ) === 3 && 'failed' === $meta[31][META]['status'], 'retries exhausted' );
$code = 403;
check( str_contains( save_test( entry( 32 ) ), 'couldn’t complete' ) && count( $events ) === 3, 'permanent errors' );
$code = 503;
$schedule = false;
check( str_contains( save_test( entry( 33 ) ), 'couldn’t complete' ), 'scheduling failure' );
$schedule = true;
save_test( entry( 34 ) );
$entries[34]['1'] = 'edited@example.test';
$before = count( $requests );
due( 34 );
check( count( $requests ) === $before, 'edited address blocked' );
save_test( entry( 35 ) );
$code = 202;
due( 35 );
check( 'accepted' === $meta[35][META]['status'] && ! $options, 'retry accepted and locks released' );
define( 'WP_CLI', true );
check( 202 === Signup::probe(), 'probe is CLI only' );
$probe = json_decode( end( $requests )[1]['body'], true );
check( '0' === $probe['entryId'] && 'owc-probe@example.test' === $probe['email'] && hash_hmac( 'sha256', 'unknown', $key ) === $probe['ipHash'], 'reserved diagnostic' );
echo "OK: $count assertions, mock transport only.\n";
