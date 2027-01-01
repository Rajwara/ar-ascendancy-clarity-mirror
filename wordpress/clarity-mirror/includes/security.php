<?php
/* Sessions, passwords, lock, two-step codes, and closing everything WordPress leaves open. */
namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

function token(): string {
	return rtrim( strtr( base64_encode( random_bytes( 32 ) ), '+/', '-_' ), '=' );
}

final class Session {
	private const IDLE = 1800;  // signed out after 30 minutes without activity
	private const MAX  = 43200; // and after 12 hours in any case
	public static ?object $row     = null;
	public static ?object $account = null;

	private static function cookie(): string {
		return is_ssl() ? '__Host-clarity' : 'clarity';
	}
	private static function send( string $value, int $expires ): void {
		// Expires 0: the cookie is gone when the browser closes. There is no "remember me".
		setcookie( self::cookie(), $value, [ 'expires' => $expires, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ] );
	}
	public static function load(): void {
		global $wpdb;
		$raw = $_COOKIE[ self::cookie() ] ?? '';
		if ( ! is_string( $raw ) || 43 !== strlen( $raw ) ) {
			return;
		}
		$hash = hash( 'sha256', $raw );
		$row  = $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . DB::t( 'sessions' ) . ' WHERE token_hash = %s AND seen_at > %s AND created_at > %s',
			$hash, Dates::now_utc( -self::IDLE ), Dates::now_utc( -self::MAX )
		) );
		$a = $row ? Accounts::find( (int) $row->account_id ) : null;
		if ( ! $a || ! Accounts::may_enter( $a ) ) {
			return;
		}
		$wpdb->update( DB::t( 'sessions' ), [ 'seen_at' => Dates::now_utc() ], [ 'token_hash' => $hash ] );
		self::$row     = $row;
		self::$account = $a;
	}
	/** $stage: "code" (password done), "setup" (must set up two-step), "full" */
	public static function start( object $account, string $stage ): void {
		global $wpdb;
		self::destroy();
		$raw = token();
		$row = [
			'token_hash' => hash( 'sha256', $raw ), 'account_id' => $account->id, 'stage' => $stage, 'csrf' => token(),
			'created_at' => Dates::now_utc(), 'seen_at' => Dates::now_utc(),
		];
		$wpdb->insert( DB::t( 'sessions' ), $row );
		self::send( $raw, 0 );
		self::$row     = (object) ( $row + [ 'flash' => '', 'last_once' => '', 'pending' => null ] );
		self::$account = $account;
	}
	public static function set( array $data ): void {
		global $wpdb;
		$wpdb->update( DB::t( 'sessions' ), $data, [ 'token_hash' => self::$row->token_hash ] );
		foreach ( $data as $k => $v ) {
			self::$row->$k = $v;
		}
	}
	public static function destroy(): void {
		global $wpdb;
		if ( self::$row ) {
			$wpdb->delete( DB::t( 'sessions' ), [ 'token_hash' => self::$row->token_hash ] );
			self::send( '', 1 );
		}
		self::$row = self::$account = null;
	}
	public static function drop_all( int $account ): void {
		global $wpdb;
		$wpdb->delete( DB::t( 'sessions' ), [ 'account_id' => $account ] );
	}
	public static function purge(): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . DB::t( 'sessions' ) . ' WHERE seen_at < %s OR created_at < %s', Dates::now_utc( -self::IDLE ), Dates::now_utc( -self::MAX ) ) );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . DB::t( 'links' ) . ' WHERE expires_at < %s', Dates::now_utc() ) );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . DB::t( 'throttle' ) . ' WHERE until_at < %s', Dates::now_utc() ) );
	}
}

/* Counts attempts. The count goes up before the password is checked, so parallel guesses cannot
   slip through. Unknown addresses count the same way and look the same from outside. */
final class Throttle {
	public const MAX_FAILS = 5;
	public const LOCK      = 900; // 15 minutes

	private static function id( string $what ): string {
		return Crypto::mac( "throttle:$what" );
	}
	/** Registers one attempt and returns how many there were in the current window. */
	public static function hit( string $what ): int {
		global $wpdb;
		$t   = DB::t( 'throttle' );
		$id  = self::id( $what );
		$now = Dates::now_utc();
		$end = Dates::now_utc( self::LOCK );
		// MySQL applies these from left to right: "hits" is already the new value in the second line.
		// The time runs from the 5th attempt; further attempts do not extend it.
		$wpdb->query( $wpdb->prepare(
			"INSERT INTO $t (id, hits, until_at) VALUES (%s, 1, %s)
			 ON DUPLICATE KEY UPDATE
				hits = IF(until_at < %s, 1, hits + 1),
				until_at = IF(hits <= %d, %s, until_at)",
			$id, $end, $now, self::MAX_FAILS, $end
		) );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT hits FROM $t WHERE id = %s", $id ) );
	}
	public static function clear( string $what ): void {
		global $wpdb;
		$wpdb->delete( DB::t( 'throttle' ), [ 'id' => self::id( $what ) ] );
	}
}

final class Password {
	/** Same hash functions as WordPress itself; the password is never stored. */
	public static function check( string $password, ?object $account ): bool {
		static $dummy = null;
		$hash = $account && '' !== $account->pass_hash ? $account->pass_hash : ( $dummy ??= wp_hash_password( token() ) );
		$ok   = strlen( $password ) <= 4096 && wp_check_password( $password, $hash );
		return $ok && $account && '' !== $account->pass_hash;
	}
	/** Returns a text key describing the problem, or '' if the password is strong enough. */
	public static function problem( string $password, object $account ): string {
		if ( mb_strlen( $password ) < 12 || strlen( $password ) > 4096 || ! preg_match( '/\p{L}/u', $password ) || ! preg_match( '/[^\p{L}\s]/u', $password ) || count( array_unique( mb_str_split( $password ) ) ) < 6 ) {
			return 'pwWeak';
		}
		$low   = mb_strtolower( $password );
		$parts = array_merge( preg_split( '/\s+/u', mb_strtolower( $account->name ) ), [ explode( '@', $account->email )[0], 'clarity', 'mirror', 'ascendancy', 'passwort', 'password', '123456', 'qwertz', 'qwerty' ] );
		foreach ( $parts as $p ) {
			if ( mb_strlen( $p ) >= 4 && str_contains( $low, $p ) ) {
				return 'pwGuessable';
			}
		}
		return '';
	}
}

/* One-time links for "set your password" (72 hours) and "forgot password" (2 hours). */
final class Link {
	public static function create( int $account, int $seconds ): string {
		global $wpdb;
		$raw = token();
		$wpdb->delete( DB::t( 'links' ), [ 'account_id' => $account ] );
		$wpdb->insert( DB::t( 'links' ), [ 'token_hash' => hash( 'sha256', $raw ), 'account_id' => $account, 'expires_at' => Dates::now_utc( $seconds ) ] );
		return url( 'set-password' ) . '?token=' . $raw;
	}
	public static function account( string $raw ): ?object {
		global $wpdb;
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT account_id FROM ' . DB::t( 'links' ) . ' WHERE token_hash = %s AND expires_at > %s', hash( 'sha256', $raw ), Dates::now_utc() ) );
		$a  = $id ? Accounts::find( (int) $id ) : null;
		return $a && in_array( $a->status, [ 'invited', 'active' ], true ) && ! Accounts::is_over( $a ) ? $a : null;
	}
	public static function use_up( string $raw ): bool {
		global $wpdb;
		return 1 === $wpdb->delete( DB::t( 'links' ), [ 'token_hash' => hash( 'sha256', $raw ) ] );
	}
}

/* Authenticator app codes (RFC 6238: SHA-1, 6 digits, 30 seconds). */
final class Totp {
	/** Test phase only: define( 'CLARITY_MIRROR_TEST_LOGIN', true ) lets Alina into the studio with her password alone.
	    Her app and recovery codes stay stored and are asked for again as soon as the line is gone. */
	public static function paused( object $account ): bool {
		return 'alina' === $account->role && defined( 'CLARITY_MIRROR_TEST_LOGIN' ) && true === CLARITY_MIRROR_TEST_LOGIN;
	}
	private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	public static function secret(): string {
		$s = '';
		for ( $i = 0; $i < 32; $i++ ) {
			$s .= self::ALPHABET[ random_int( 0, 31 ) ];
		}
		return $s;
	}
	public static function code( string $secret, int $step ): string {
		$bits = '';
		foreach ( str_split( $secret ) as $c ) {
			$bits .= str_pad( decbin( strpos( self::ALPHABET, $c ) ), 5, '0', STR_PAD_LEFT );
		}
		$key = implode( '', array_map( static fn( $b ) => chr( bindec( $b ) ), array_filter( str_split( $bits, 8 ), static fn( $b ) => 8 === strlen( $b ) ) ) );
		$h   = hash_hmac( 'sha1', pack( 'J', $step ), $key, true );
		$o   = ord( $h[19] ) & 15;
		$n   = unpack( 'N', substr( $h, $o, 4 ) )[1] & 0x7fffffff;
		return str_pad( (string) ( $n % 1000000 ), 6, '0', STR_PAD_LEFT );
	}
	/** Returns the matching time step, or 0. One step of clock difference is allowed. */
	public static function match( string $secret, string $code ): int {
		$now = intdiv( time(), 30 );
		foreach ( [ 0, -1, 1 ] as $d ) {
			if ( hash_equals( self::code( $secret, $now + $d ), $code ) ) {
				return $now + $d;
			}
		}
		return 0;
	}
	public static function uri( string $secret, object $a ): string {
		return 'otpauth://totp/' . rawurlencode( 'Clarity Mirror:' . $a->email ) . "?secret=$secret&issuer=" . rawurlencode( 'Clarity Mirror' );
	}
	public static function seal( string $secret, int $account ): string {
		return Crypto::encrypt( $secret, "totp:$account" );
	}
	public static function open( string $sealed, int $account ): string {
		return Crypto::decrypt( $sealed, "totp:$account" );
	}
	/** Checks an app code or a recovery code. Each works once. */
	public static function verify( object $a, string $input ): bool {
		global $wpdb;
		$input = strtoupper( preg_replace( '/[\s-]/', '', $input ) );
		if ( ! $a->totp_secret ) {
			return false;
		}
		if ( preg_match( '/^\d{6}$/', $input ) ) {
			$step = self::match( self::open( $a->totp_secret, (int) $a->id ), $input );
			return $step && 1 === $wpdb->query( $wpdb->prepare( 'UPDATE ' . DB::t( 'accounts' ) . ' SET totp_last = %d WHERE id = %d AND totp_last < %d', $step, $a->id, $step ) );
		}
		$codes = json_decode( (string) $a->recovery, true ) ?: [];
		$at    = array_search( Crypto::mac( "recovery:$a->id:$input" ), $codes, true );
		if ( false === $at ) {
			return false;
		}
		unset( $codes[ $at ] );
		return 1 === $wpdb->query( $wpdb->prepare( 'UPDATE ' . DB::t( 'accounts' ) . ' SET recovery = %s WHERE id = %d AND recovery = %s', wp_json_encode( array_values( $codes ) ), $a->id, $a->recovery ) );
	}
	/** Creates new recovery codes, stores only their fingerprints and returns the codes to show once. */
	public static function recovery( int $account ): array {
		$codes = [];
		for ( $i = 0; $i < 8; $i++ ) {
			$codes[] = substr( self::secret(), 0, 10 );
		}
		Accounts::update( $account, [ 'recovery' => wp_json_encode( array_map( static fn( $c ) => Crypto::mac( "recovery:$account:$c" ), $codes ) ) ] );
		return array_map( static fn( $c ) => substr( $c, 0, 5 ) . '-' . substr( $c, 5 ), $codes );
	}
	public static function off( int $account ): void {
		Accounts::update( $account, [ 'totp_secret' => null, 'recovery' => null, 'totp_last' => 0 ] );
	}
}

/* WordPress keeps its own admin login for updates. It gets the same lock, and once Alina's two-step
   is set up it also asks for HER code: nobody, Penaxis included, gets in without her approval.
   Every admin sign-in is logged and shown to her in Settings.
   Lost phone and recovery codes: define( 'CLARITY_MIRROR_RECOVERY', true ) in wp-config.php. */
final class Hardening {
	public static function hooks(): void {
		if ( defined( 'XMLRPC_REQUEST' ) ) {
			status_header( 403 );
			exit;
		}
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'wp_is_application_passwords_available', '__return_false' );
		add_filter( 'comments_open', '__return_false', 99 );
		add_filter( 'pings_open', '__return_false', 99 );
		add_filter( 'pre_option_show_avatars', '__return_zero' ); // no requests to gravatar.com
		add_filter( 'pre_option_users_can_register', static fn() => 0 );
		add_filter( 'authenticate', [ self::class, 'authenticate' ], 99, 3 );
		add_action( 'login_form', [ self::class, 'field' ] );
		add_action( 'wp_login', static fn( $login ) => Audit::log( $login, 'wp-login' ) );
	}
	private static function guard(): ?object {
		if ( ( defined( 'CLARITY_MIRROR_RECOVERY' ) && CLARITY_MIRROR_RECOVERY ) || ! Crypto::ready() ) {
			return null;
		}
		$a = Accounts::alina();
		return $a && $a->totp_secret ? $a : null;
	}
	public static function field(): void {
		if ( self::guard() ) {
			echo '<p><label for="cm_code">Code aus Alinas Authenticator-App / Code from Alina\'s app</label><input type="text" name="cm_code" id="cm_code" class="input" inputmode="numeric" autocomplete="one-time-code"></p>';
		}
	}
	public static function authenticate( $user, $login, $password ) {
		if ( ! $login || ! Crypto::ready() ) {
			return $user;
		}
		$known = get_user_by( 'login', $login ) ?: get_user_by( 'email', $login );
		$key   = 'wp:' . ( $known ? $known->ID : mb_strtolower( $login ) );
		if ( Throttle::hit( $key ) > Throttle::MAX_FAILS ) {
			return new \WP_Error( 'cm_locked', 'Zu viele Fehlversuche. Bitte in 15 Minuten erneut versuchen. / Too many attempts. Please try again in 15 minutes.' );
		}
		if ( ! $user instanceof \WP_User ) {
			return $user;
		}
		$guard = self::guard();
		if ( $guard && ! Totp::verify( $guard, (string) wp_unslash( $_POST['cm_code'] ?? '' ) ) ) {
			return new \WP_Error( 'cm_code', 'Der Code ist nicht korrekt. / The code is not correct.' );
		}
		Throttle::clear( $key );
		return $user;
	}
}
