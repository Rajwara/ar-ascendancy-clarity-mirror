<?php
/* Takes over every front-end address of this WordPress. Each request passes the same gates:
   key present -> same origin (POST) -> session -> role -> form token -> ownership. */
namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

final class Web {
	private static bool $fetch = false;

	public static function hooks(): void {
		add_action( 'parse_request', [ self::class, 'handle' ], 0 );
	}

	/** Link inside the app. Signed-out pages carry the language in the address, not in a cookie. */
	public static function link( string $path ): string {
		return url( $path ) . ( ! Session::$account && 'en' === Text::$lang ? '?lang=en' : '' );
	}
	private static function headers(): void {
		nocache_headers();
		header( 'Cache-Control: no-store, private' );
		header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
		header( 'Referrer-Policy: same-origin' );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'" );
		if ( is_ssl() ) {
			header( 'Strict-Transport-Security: max-age=31536000' );
		}
	}
	/** @return never */
	private static function go( string $path, string $flash = '' ): void {
		if ( $flash && Session::$row ) {
			Session::set( [ 'flash' => $flash ] );
		}
		if ( self::$fetch ) {
			header( 'Content-Type: application/json' );
			echo wp_json_encode( [ 'to' => self::link( $path ) ] );
		} else {
			wp_redirect( self::link( $path ), 303 );
		}
		exit;
	}
	/** @return never */
	private static function fail( int $status, string $key ): void {
		status_header( $status );
		if ( self::$fetch ) {
			header( 'Content-Type: application/json' );
			echo wp_json_encode( [ 'error' => t( $key ) ] );
		} else {
			View::message( t( $key ) );
		}
		exit;
	}
	private static function post( string $name ): string {
		$v = wp_unslash( $_POST[ $name ] ?? '' );
		return is_string( $v ) ? str_replace( [ "\r\n", "\r", "\0" ], [ "\n", "\n", '' ], $v ) : '';
	}

	public static function handle(): void {
		if ( defined( 'REST_REQUEST' ) || str_contains( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), 'rest_route=' ) || preg_match( '#/wp-json(/|$)#', (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) ) ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return;
			}
			status_header( 404 );
			exit;
		}
		$base = (string) parse_url( home_url( '/' ), PHP_URL_PATH );
		$path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
		$path = trim( substr( $path, strlen( rtrim( $base, '/' ) ) ), '/' );
		$path = preg_replace( '#^index\.php/?#', '', $path );

		if ( preg_match( '#^cron/([\w-]{32,})$#', $path, $m ) ) {
			self::cron( $m[1] );
		}
		self::headers();
		self::$fetch = 'fetch' === ( $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '' );
		if ( ! Crypto::ready() ) {
			status_header( 503 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			exit( 'Clarity Mirror: setup is not finished (encryption key).' );
		}
		Session::load();
		$ask = $_GET['lang'] ?? '';
		$ask = in_array( $ask, [ 'de', 'en' ], true ) ? $ask : '';
		if ( Session::$account ) {
			if ( $ask && $ask !== Session::$account->lang ) {
				Accounts::update( (int) Session::$account->id, [ 'lang' => $ask ] );
				Session::$account->lang = $ask;
			}
			Text::$lang = Session::$account->lang;
		} else {
			Text::$lang = $ask ?: 'de';
		}
		try {
			ob_start();
			if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
				self::act( $path );
			}
			self::show( $path );
		} catch ( \Throwable $x ) {
			while ( ob_get_level() ) {
				ob_end_clean();
			}
			// Exceptions of this plugin never contain texts; still, only the place is written to the log.
			error_log( 'Clarity Mirror: ' . get_class( $x ) . ' at ' . basename( $x->getFile() ) . ':' . $x->getLine() );
			self::fail( 500, 'saveError' );
		}
		exit;
	}
	/** @return never */
	private static function cron( string $given ): void {
		nocache_headers();
		if ( ! defined( 'CLARITY_MIRROR_CRON_SECRET' ) || strlen( CLARITY_MIRROR_CRON_SECRET ) < 32 || ! hash_equals( CLARITY_MIRROR_CRON_SECRET, $given ) || ! Crypto::ready() ) {
			status_header( 404 );
			exit;
		}
		$r = Job::run();
		status_header( $r && $r['errors'] ? 500 : 200 );
		exit( null === $r ? 'busy' : 'ok' );
	}

	/* ════ pages ════ */

	private static function show( string $path ): void {
		$a     = Session::$account;
		$stage = Session::$row->stage ?? '';
		$seg   = '' === $path ? [ '' ] : explode( '/', $path );

		if ( 'set-password' === $path ) {
			$raw = is_string( $_GET['token'] ?? null ) ? $_GET['token'] : '';
			$acc = Link::account( $raw );
			if ( $acc && ! isset( $_GET['lang'] ) ) {
				Text::$lang = $acc->lang;
			}
			$acc ? View::set_password( $raw ) : View::dead_link();
			return;
		}
		if ( 'forgot' === $path ) { // also while signed in: a used link leads here
			View::forgot( $a->role ?? '' );
			return;
		}
		if ( ! $a ) {
			match ( $path ) {
				'login'        => View::login( 'client' ),
				'studio/login' => View::login( 'alina' ),
				default        => self::go( 'studio' === $seg[0] ? 'studio/login' : 'login' ),
			};
			return;
		}
		$home = 'alina' === $a->role ? 'studio' : '';
		if ( 'full' !== $stage && Totp::paused( $a ) ) { // was waiting for the code when the pause began
			Session::start( $a, 'full' );
			self::go( $home );
		}
		if ( 'code' === $stage ) {
			'two-step' === $path ? View::two_step() : self::go( 'two-step' );
			return;
		}
		if ( 'setup' === $stage || 'two-step/setup' === $path ) {
			if ( 'two-step/setup' !== $path ) {
				self::go( 'two-step/setup' );
			}
			if ( $a->totp_secret && 'full' === $stage ) {
				self::go( $home );
			}
			View::two_setup( self::pending_secret(), 'full' === $stage );
			return;
		}
		if ( in_array( $path, [ 'login', 'studio/login', 'two-step' ], true ) ) {
			self::go( $home );
		}
		'alina' === $a->role ? self::show_studio( $seg ) : self::show_client( $a, $path, $seg );
	}
	private static function show_client( object $a, string $path, array $seg ): void {
		if ( ! $a->consent_at ) {
			'consent' === $path ? View::consent() : self::go( 'consent' );
			return;
		}
		if ( ! $a->welcome_at ) {
			'welcome' === $path ? View::welcome() : self::go( 'welcome' );
			return;
		}
		if ( in_array( $path, [ 'consent', 'welcome' ], true ) ) {
			self::go( '' );
		}
		if ( '' === $path ) {
			View::client_home( $a );
		} elseif ( 'guide' === $path ) {
			View::client_guide( $a );
		} elseif ( 'print' === $path ) {
			View::print_history( $a, url() );
		} elseif ( 'reflections' === $path ) {
			View::client_reflections( $a, null );
		} elseif ( 'reflections/new' === $path ) {
			View::client_reflections( $a, 'new' );
		} elseif ( 'reflections' === $seg[0] && 2 === count( $seg ) && ctype_digit( $seg[1] ) && Reflections::owned_by( (int) $seg[1], (int) $a->id ) ) {
			View::client_reflections( $a, (int) $seg[1] );
		} else {
			self::fail( 404, 'notFound' );
		}
	}
	private static function show_studio( array $seg ): void {
		$c = 'studio' === $seg[0] && 'clients' === ( $seg[1] ?? '' ) && ctype_digit( $seg[2] ?? '' ) ? Accounts::client( (int) $seg[2] ) : null;
		switch ( implode( '/', $seg ) ) {
			case '':
				self::go( 'studio' );
			case 'studio':
				View::studio_home();
				return;
			case 'studio/clients':
				View::studio_clients( null );
				return;
			case 'studio/new':
				View::studio_new();
				return;
			case 'studio/settings':
				View::studio_settings();
				return;
		}
		if ( $c && 3 === count( $seg ) ) {
			View::studio_clients( $c );
		} elseif ( $c && 4 === count( $seg ) && 'print' === $seg[3] ) {
			Audit::log( 'alina', 'pdf', (int) $c->id );
			View::print_history( $c, url( "studio/clients/$c->id" ) );
		} else {
			self::fail( 404, 'notFound' );
		}
	}
	/** The secret being set up stays in the session (encrypted) until its first code is confirmed. */
	private static function pending_secret(): string {
		$id = (int) Session::$account->id;
		if ( ! Session::$row->pending ) {
			Session::set( [ 'pending' => Totp::seal( Totp::secret(), $id ) ] );
		}
		return Totp::open( Session::$row->pending, $id );
	}

	/* ════ actions ════ */

	private static function act( string $path ): void {
		$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
		$home   = parse_url( home_url() );
		$own    = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
		$site   = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
		if ( ( $origin && $origin !== $own ) || ( $site && 'same-origin' !== $site ) || ! str_starts_with( $path, 'do/' ) ) {
			self::fail( 403, 'saveError' );
		}
		$do = substr( $path, 3 );
		if ( in_array( $do, [ 'login', 'forgot', 'set-password' ], true ) ) {
			self::act_signed_out( $do );
			return;
		}
		if ( ! Session::$account ) {
			if ( self::$fetch ) {
				self::fail( 401, 'sessionOver' );
			}
			self::go( 'login' );
		}
		if ( ! hash_equals( Session::$row->csrf, self::post( 'csrf' ) ) ) {
			self::fail( 403, 'saveError' );
		}
		$a     = Session::$account;
		$stage = Session::$row->stage;
		if ( 'logout' === $do ) {
			$to = 'alina' === $a->role ? 'studio/login' : 'login';
			Session::destroy();
			self::go( $to );
		}
		if ( 'code' === $stage ) {
			'two-step' === $do ? self::act_code( $a ) : self::fail( 403, 'saveError' );
			return;
		}
		if ( 'two-setup' === $do ) {
			self::act_two_setup( $a );
			return;
		}
		if ( 'full' !== $stage ) {
			self::fail( 403, 'saveError' );
		}
		if ( 'ping' === $do ) {
			self::go( '' );
		}
		'alina' === $a->role ? self::act_studio( $a, $do ) : self::act_client( $a, $do );
		self::fail( 404, 'notFound' );
	}

	private static function act_signed_out( string $do ): void {
		if ( 'en' === self::post( 'lang' ) ) {
			Text::$lang = 'en';
		}
		if ( 'set-password' === $do ) {
			$raw = self::post( 'token' );
			$a   = Link::account( $raw );
			if ( ! $a ) {
				View::dead_link();
				exit;
			}
			$pw  = self::post( 'password' );
			$err = $pw !== self::post( 'repeat' ) ? 'pwMismatch' : Password::problem( $pw, $a );
			if ( $err ) {
				View::set_password( $raw, t( $err ) );
				exit;
			}
			if ( ! Link::use_up( $raw ) ) {
				View::dead_link();
				exit;
			}
			Accounts::update( (int) $a->id, [ 'pass_hash' => wp_hash_password( $pw ), 'status' => 'active' ] );
			Session::drop_all( (int) $a->id );
			Session::destroy();
			Throttle::clear( "login:$a->email" );
			Audit::log( $a->role, 'password-set', (int) $a->id );
			Text::$lang = $a->lang;
			View::login( $a->role, '', t( 'pwSaved' ) );
			exit;
		}
		$email = Accounts::norm( self::post( 'email' ) );
		$role  = 'alina' === self::post( 'role' ) ? 'alina' : 'client';
		$a     = Accounts::by_email( $email );
		if ( 'forgot' === $do ) {
			// Same answer in every case, so nobody learns which addresses have an account.
			if ( $a && Accounts::may_enter( $a ) && Throttle::hit( "forgot:$a->email" ) <= 3 ) {
				$link = Link::create( (int) $a->id, 2 * HOUR_IN_SECONDS );
				Mail::send( 'forgot', $a, null, $link );
			}
			View::forgot_sent( $role );
			exit;
		}
		$n  = Throttle::hit( "login:$email" );
		$ok = $n <= Throttle::MAX_FAILS && Password::check( self::post( 'password' ), $a );
		if ( ! $ok || $a->role !== $role ) {
			View::login( $role, $n >= Throttle::MAX_FAILS ? t( 'locked' ) : t( 'pwWrong', Throttle::MAX_FAILS - $n ), '', $email, $n >= Throttle::MAX_FAILS );
			exit;
		}
		Throttle::clear( "login:$email" );
		if ( ! Accounts::may_enter( $a ) ) {
			View::login( $role, t( 'noEntry' ), '', $email );
			exit;
		}
		$must = 'alina' === $a->role || 'required' === Settings::get( 'client_2fa' );
		if ( 'en' === Text::$lang && 'client' === $a->role && 'en' !== $a->lang ) {
			Accounts::update( (int) $a->id, [ 'lang' => 'en' ] );
			$a->lang = 'en';
		}
		Session::start( $a, Totp::paused( $a ) ? 'full' : ( $a->totp_secret ? 'code' : ( $must ? 'setup' : 'full' ) ) );
		self::go( 'alina' === $a->role ? 'studio' : '' );
	}
	private static function act_code( object $a ): void {
		$n = Throttle::hit( "code:$a->id" );
		if ( $n > Throttle::MAX_FAILS || ! Totp::verify( $a, self::post( 'code' ) ) ) {
			if ( $n >= Throttle::MAX_FAILS ) {
				Session::destroy();
				View::login( $a->role, t( 'locked' ), '', $a->email, true );
			} else {
				View::two_step( t( 'codeWrong' ) );
			}
			exit;
		}
		Throttle::clear( "code:$a->id" );
		Session::start( $a, 'full' ); // new session id after the second step
		self::go( 'alina' === $a->role ? 'studio' : '' );
	}
	private static function act_two_setup( object $a ): void {
		if ( $a->totp_secret ) {
			self::go( '' );
		}
		$secret = self::pending_secret();
		$step   = Totp::match( $secret, preg_replace( '/\s/', '', self::post( 'code' ) ) );
		if ( ! $step ) {
			View::two_setup( $secret, 'full' === Session::$row->stage, t( 'codeWrong' ) );
			exit;
		}
		Accounts::update( (int) $a->id, [ 'totp_secret' => Totp::seal( $secret, (int) $a->id ), 'totp_last' => $step ] );
		$codes = Totp::recovery( (int) $a->id );
		Audit::log( $a->role, 'two-step-on', (int) $a->id );
		Session::drop_all( (int) $a->id );
		Session::start( Accounts::find( (int) $a->id ), 'full' );
		View::recovery( $codes );
		exit;
	}
	/** True the first time a form is sent; a double click or reload does not save twice. */
	private static function once(): bool {
		$once = substr( self::post( 'once' ), 0, 43 );
		if ( '' !== $once && Session::$row->last_once === $once ) {
			return false;
		}
		Session::set( [ 'last_once' => $once ] );
		return true;
	}
	private static function text(): string {
		$s = trim( self::post( 'text' ) );
		if ( '' === $s || ! mb_check_encoding( $s, 'UTF-8' ) ) {
			self::fail( 400, 'saveError' );
		}
		return $s;
	}

	private static function act_client( object $a, string $do ): void {
		$id = (int) $a->id;
		if ( 'consent' === $do ) {
			if ( ! self::post( 'agree' ) ) {
				View::consent( t( 'consentNeed' ) );
				exit;
			}
			// The exact wording she agreed to is kept as proof.
			Accounts::update( $id, [ 'consent_at' => Dates::now_utc(), 'consent_text' => t( 'consentBox' ) ] );
			Audit::log( 'client', 'consent-given', $id );
			self::go( '' );
		}
		if ( ! $a->consent_at ) {
			self::go( 'consent' );
		}
		switch ( $do ) {
			case 'welcome':
				Accounts::update( $id, [ 'welcome_at' => Dates::now_utc() ] );
				self::go( self::post( 'write' ) ? 'reflections/new' : '' );
			case 'withdraw':
				Accounts::update( $id, [ 'consent_at' => null, 'consent_text' => null ] );
				Audit::log( 'client', 'consent-withdrawn', $id );
				Session::drop_all( $id );
				Session::destroy();
				self::go( 'login' );
			case 'two-off':
				if ( 'optional' === Settings::get( 'client_2fa' ) ) {
					Totp::off( $id );
					Audit::log( 'client', 'two-step-off', $id );
				}
				self::go( 'guide', 'twoSaved' );
			case 'write':
				$text = self::text();
				$rid  = (int) self::post( 'reflection' );
				if ( $rid && ! Reflections::owned_by( $rid, $id ) ) {
					self::fail( 404, 'notFound' );
				}
				if ( ! self::once() ) {
					self::go( $rid ? "reflections/$rid" : 'reflections' );
				}
				if ( $rid ) {
					Reflections::continue( $id, $rid, 'c', $text );
				} else {
					$rid = Reflections::start( $a, $text );
					if ( ! $rid ) {
						self::fail( 409, 'quotaReached' );
					}
				}
				$alina = Accounts::alina();
				if ( $alina && Settings::get( 'notify' ) ) {
					Mail::send( 'new', $a, $alina );
				}
				self::go( "reflections/$rid", 'sentToast' );
			case 'search':
				$q   = mb_strtolower( trim( self::post( 'q' ) ) );
				$ids = [];
				foreach ( Reflections::of( $id ) as $e ) {
					foreach ( $e->msgs as $m ) {
						if ( '' === $q || str_contains( mb_strtolower( $m->text ), $q ) ) {
							$ids[] = $e->id;
							break;
						}
					}
				}
				header( 'Content-Type: application/json' );
				echo wp_json_encode( $ids );
				exit;
		}
	}

	private static function act_studio( object $alina, string $do ): void {
		if ( 'create' === $do ) {
			self::create_client();
		}
		if ( 'settings' === $do ) {
			self::save_settings();
		}
		$c = Accounts::client( (int) self::post( 'client' ) );
		if ( ! $c ) {
			return;
		}
		$id   = (int) $c->id;
		$back = "studio/clients/$id";
		$over = Accounts::is_over( $c );
		switch ( $do ) {
			case 'reply':
				$text = self::text();
				$rid  = (int) self::post( 'reflection' );
				if ( $over || ! Reflections::owned_by( $rid, $id ) ) {
					self::fail( 404, 'notFound' );
				}
				if ( ! self::once() ) {
					self::go( $back );
				}
				Reflections::continue( $id, $rid, 'a', $text );
				$sent = 'active' !== $c->status || Mail::send( 'reply', $c );
				self::go( $back, $sent ? 'replyToast' : 'mailFailed' );
			case 'extend':
			case 'end-date':
				$end = 'extend' === $do ? Dates::add( max( $c->end_date, Dates::today() ), 30 ) : self::post( 'end' );
				if ( ! Dates::valid( $end ) || $end <= Dates::today() || $end <= $c->start_date ) {
					self::go( $back, 'endBad' );
				}
				// A new date also reopens an access that has ended, as long as it is not deleted.
				$status = $over ? ( '' !== $c->pass_hash ? 'active' : 'invited' ) : $c->status;
				Accounts::update( $id, [ 'end_date' => $end, 'status' => $status, 'delete_on' => null, 'end_mailed' => 0 ] );
				Audit::log( 'alina', 'end-changed', $id );
				self::go( $back, 'endSaved' );
			case 'pause':
				if ( ! $over && in_array( $c->status, [ 'active', 'paused' ], true ) ) {
					$to = 'paused' === $c->status ? 'active' : 'paused';
					Accounts::update( $id, [ 'status' => $to ] );
					if ( 'paused' === $to ) {
						Session::drop_all( $id );
					}
					Audit::log( 'alina', $to, $id );
				}
				self::go( $back, 'endSaved' );
			case 'end':
				if ( ! $over ) {
					Accounts::end( $c, Dates::today() );
					Audit::log( 'alina', 'access-ended', $id );
					$now = Accounts::client( $id );
					if ( ! $now->end_mailed && Mail::send( 'ended', $now ) ) {
						Accounts::update( $id, [ 'end_mailed' => 1 ] );
					}
				}
				self::go( $back, 'endSaved' );
			case 'delete':
				Accounts::delete( $id );
				Audit::log( 'alina', 'client-deleted', $id );
				self::go( 'studio/clients', 'removedToast' );
			case 'invite':
				if ( 'invited' === $c->status && ! $over ) {
					self::go( $back, Mail::invite( $c ) ? 'invitedToast' : 'mailFailed' );
				}
				self::go( $back );
			case 'two-reset':
				Totp::off( $id );
				Session::drop_all( $id );
				Audit::log( 'alina', 'two-step-reset', $id );
				self::go( $back, 'twoResetDone' );
		}
	}
	/** @return never */
	private static function create_client(): void {
		$v = [
			'name'       => trim( preg_replace( '/\s+/u', ' ', self::post( 'name' ) ) ),
			'email'      => Accounts::norm( self::post( 'email' ) ),
			'programme'  => self::post( 'programme' ),
			'start_date' => self::post( 'start' ),
			'end_date'   => self::post( 'end' ),
			'lang'       => 'en' === self::post( 'client_lang' ) ? 'en' : 'de',
		];
		if ( '' === $v['end_date'] && Dates::valid( $v['start_date'] ) && isset( PROGRAMMES[ $v['programme'] ] ) ) {
			$v['end_date'] = Dates::add( $v['start_date'], PROGRAMMES[ $v['programme'] ] * 7 );
		}
		$err = match ( true ) {
			'' === $v['name'] || mb_strlen( $v['name'] ) > 190 || strlen( $v['email'] ) > 190 || ! is_email( $v['email'] ) || ! isset( PROGRAMMES[ $v['programme'] ] ) => 'needName',
			! Dates::valid( $v['start_date'] ) || ! Dates::valid( $v['end_date'] ) || $v['end_date'] <= Dates::today() || $v['end_date'] <= $v['start_date'] => 'endBad',
			(bool) Accounts::by_email( $v['email'] ) => 'emailTaken',
			default => '',
		};
		if ( $err ) {
			View::studio_new( $v, t( $err ) );
			exit;
		}
		$id = Accounts::create( [ 'role' => 'client' ] + $v );
		if ( ! $id ) {
			throw new \RuntimeException( 'Clarity Mirror: client could not be saved.' );
		}
		Audit::log( 'alina', 'client-created', $id );
		self::go( "studio/clients/$id", Mail::invite( Accounts::client( $id ) ) ? 'invitedToast' : 'mailFailed' );
	}
	/** @return never */
	private static function save_settings(): void {
		$welcome = $guides = [];
		foreach ( [ 'de', 'en' ] as $l ) {
			$welcome[ $l ] = trim( self::post( "welcome_$l" ) ) ?: Settings::get( 'welcome' )[ $l ];
			$guides[ $l ]  = array_values( array_filter( array_map( 'trim', explode( "\n", self::post( "guides_$l" ) ) ), 'strlen' ) );
		}
		Settings::set( 'welcome', $welcome );
		Settings::set( 'guidelines', $guides );
		Settings::set( 'delete_after', min( 365, max( 1, (int) self::post( 'days' ) ?: 30 ) ) );
		$quota = [];
		foreach ( array_keys( PROGRAMMES ) as $i => $p ) {
			$quota[ $p ] = min( 30, max( 0, (int) self::post( "quota_$i" ) ) );
		}
		Settings::set( 'quota', $quota );
		Settings::set( 'client_2fa', 'required' === self::post( 'twofa' ) ? 'required' : 'optional' );
		Settings::set( 'notify', (bool) self::post( 'notify' ) );
		Audit::log( 'alina', 'settings-saved' );
		self::go( 'studio/settings', 'savedToast' );
	}
}
