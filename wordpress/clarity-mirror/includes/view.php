<?php
/* All screens. The markup follows demo Version 1 class by class, so clarity.css fits unchanged. */
namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

final class View {
	/* ════ small pieces ════ */

	private static function icon( string $name, int $size = 18 ): string {
		return "<svg width=\"$size\" height=\"$size\" viewBox=\"0 0 20 20\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.35\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\">" . Text::icons()[ $name ] . '</svg>';
	}
	private static function asset( string $file ): string {
		return e( CLARITY_MIRROR_URL . "assets/$file?v=" . VERSION );
	}
	private static function pill( string $tone, string $text ): string {
		return "<span class=\"cmx-pill is-$tone\">" . e( $text ) . '</span>';
	}
	private static function btn( string $path, string $text, string $icon = '', string $class = '' ): string {
		return '<a class="cmx-btn ' . $class . '" href="' . e( Web::link( $path ) ) . '">' . e( $text ) . ( $icon ? self::icon( $icon, 15 ) : '' ) . '</a>';
	}
	/** Opening tag and hidden fields of a form that needs a signed-in user. */
	private static function form( string $do, array $hidden = [], string $attr = 'class="cmx-form"' ): string {
		$h = [ 'csrf' => Session::$row->csrf ] + $hidden;
		return "<form method=\"post\" action=\"" . e( url( "do/$do" ) ) . "\" $attr>" . implode( '', array_map( static fn( $k, $v ) => '<input type="hidden" name="' . $k . '" value="' . e( $v ) . '">', array_keys( $h ), $h ) );
	}
	private static function action( string $do, array $hidden, string $icon, string $text, string $class = '', string $ask = '' ): string {
		return self::form( $do, $hidden, 'class="cmx-inline"' . ( $ask ? ' data-ask="' . e( $ask ) . '"' : '' ) ) . "<button type=\"submit\" class=\"cmx-btn is-line $class\">" . self::icon( $icon, 15 ) . e( $text ) . '</button></form>';
	}
	private static function avatar( ?object $c, string $size ): string {
		return $c
			? "<span class=\"cmx-av is-$size\" aria-hidden=\"true\">" . e( initials( $c->name ) ) . '</span>'
			: "<span class=\"cmx-av is-$size is-photo\" aria-hidden=\"true\"><img src=\"" . self::asset( 'media/alina-avatar.jpg' ) . '" alt="" width="160" height="160"></span>';
	}
	private static function langs(): string {
		$out = '<nav class="cmx-lang" aria-label="' . e( t( 'language' ) ) . '">';
		foreach ( [ 'de', 'en' ] as $l ) {
			$q    = array_filter( [ 'token' => is_string( $_GET['token'] ?? null ) ? $_GET['token'] : '', 'lang' => $l ] );
			// After a form was sent the address is /do/…, which cannot be opened; go to the page instead.
			$path = strtok( $_SERVER['REQUEST_URI'] ?? '/', '?' );
			$path = str_contains( $path, '/do/' ) ? url( str_replace( [ '/do/', 'two-setup' ], [ '', 'two-step/setup' ], strstr( $path, '/do/' ) ) ) : $path;
			$out .= '<a href="' . e( $path . '?' . http_build_query( $q ) ) . '" lang="' . $l . '"' . ( Text::$lang === $l ? ' aria-current="true"' : '' ) . '>' . strtoupper( $l ) . '</a>';
		}
		return $out . '</nav>';
	}
	private static function logout( string $class = 'cmx-iconbtn' ): string {
		return self::form( 'logout', [], 'class="cmx-inline"' ) . "<button type=\"submit\" class=\"$class\" aria-label=\"" . e( t( 'signOut' ) ) . '" title="' . e( t( 'signOut' ) ) . '">' . ( 'cmx-link' === $class ? e( t( 'signOut' ) ) : self::icon( 'out', 17 ) ) . '</button></form>';
	}
	private static function head( string $title, string $body = '' ): void {
		header( 'Content-Type: text/html; charset=UTF-8' );
		$l = Text::$lang;
		echo "<!doctype html>\n<html lang=\"$l\" translate=\"no\" class=\"notranslate\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1\"><meta name=\"google\" content=\"notranslate\"><meta name=\"robots\" content=\"noindex, nofollow\"><meta name=\"theme-color\" content=\"#efe6df\"><title>" . e( $title ) . ' | Clarity Mirror</title>'
			. '<link rel="icon" href="' . self::asset( 'favicon.svg' ) . '" type="image/svg+xml"><link rel="icon" href="' . self::asset( 'favicon-32.png' ) . '" sizes="32x32"><link rel="apple-touch-icon" href="' . self::asset( 'apple-touch-icon.png' ) . '">'
			. '<link rel="stylesheet" href="' . self::asset( 'clarity.css' ) . '"><link rel="stylesheet" href="' . self::asset( 'app.css' ) . '">'
			. ( $body ? '<script src="' . self::asset( 'qrcode.js' ) . '" defer></script>' : '' )
			. '<script src="' . self::asset( 'app.js' ) . '" defer></script></head><body>';
	}
	private static function toast( string $text = '' ): void {
		if ( ! $text && Session::$row && Session::$row->flash ) {
			$text = t( Session::$row->flash );
			Session::set( [ 'flash' => '' ] );
		}
		echo '<div class="cmx-toast" role="status" aria-live="polite">' . ( $text ? '<span>' . e( $text ) . '</span>' : '' ) . '</div>';
	}

	/* ════ pages before the app: photo on the left, text on the right ════ */

	private static function door( string $title, string $photo, callable $side, string $toast = '', bool $qr = false ): void {
		self::head( $title, $qr ? 'qr' : '' );
		$mirror = 'clarity-mirror.jpg' === $photo;
		echo '<div class="cmx v1"><main class="cmx-login"><figure class="cmx-login-photo' . ( $mirror ? '' : ' is-welcome' ) . '"><img src="' . self::asset( "media/$photo" ) . '" alt="' . ( $mirror ? '' : 'Alina Rogall' ) . '" width="1600" height="2000"' . ( $mirror ? ' class="is-mirror"' : '' ) . '></figure><div class="cmx-login-side">'
			. '<div class="cmx-login-top"><img src="' . self::asset( 'logo/lockup-original@2x.png' ) . '" alt="A.R. ASCENDANCY" width="1000" height="1000" class="cmx-login-logo">' . self::langs() . '</div>';
		$side();
		if ( $mirror ) {
			echo '<p class="cmx-login-claim"><span>' . e( t( 'claim' ) ) . '</span><span class="script">Her Ascendancy</span></p>';
		}
		echo '</div></main>';
		self::toast( $toast );
		echo '</div></body></html>';
	}
	private static function open_form( string $do, array $hidden = [] ): string {
		$out = '<form class="cmx-form" method="post" action="' . e( url( "do/$do" ) ) . '">';
		foreach ( $hidden + [ 'lang' => Text::$lang ] as $k => $v ) {
			$out .= '<input type="hidden" name="' . $k . '" value="' . e( $v ) . '">';
		}
		return $out;
	}
	/** The show button stands above the field: password managers put their own icon inside it. app.js reveals it. */
	private static function password( string $name, string $label, string $attrs ): string {
		return '<div class="cmx-field"><span class="cmx-pw-top"><label for="pw-' . $name . '">' . e( $label ) . '</label>'
			. '<button type="button" class="cmx-pw-show" hidden aria-controls="pw-' . $name . '" data-hide="' . e( t( 'pwHide' ) ) . '">' . e( t( 'pwShow' ) ) . '</button></span>'
			. '<input type="password" id="pw-' . $name . '" name="' . $name . '" ' . $attrs . ' required></div>';
	}
	private static function intro( string $tag, string $title, string $lead = '' ): void {
		echo '<p class="cmx-tag">' . e( $tag ) . '</p><h1 class="cmx-h1 is-login">' . e( $title ) . '</h1>' . ( $lead ? '<p class="cmx-lead">' . e( $lead ) . '</p>' : '' );
	}
	private static function err( string $text ): string {
		return $text ? '<p class="cmx-err" role="alert">' . e( $text ) . '</p>' : '';
	}

	public static function login( string $role, string $error = '', string $note = '', string $email = '', bool $locked = false ): void {
		$alina = 'alina' === $role;
		self::door( t( 'signIn' ), 'clarity-mirror.jpg', static function () use ( $role, $alina, $error, $note, $email, $locked ) {
			self::intro( t( 'claimTag' ), t( $alina ? 'aLoginTitle' : 'loginTitle' ), t( $alina ? 'aLoginLead' : 'loginLead' ) );
			if ( $note ) {
				echo '<p class="cmx-note" role="status">' . e( $note ) . '</p>';
			}
			echo self::open_form( 'login', [ 'role' => $role ] )
				. '<label class="cmx-field"><span>' . e( t( 'email' ) ) . '</span><input type="email" name="email" value="' . e( $email ) . '" autocomplete="username" required></label>'
				. self::password( 'password', t( 'password' ), 'autocomplete="current-password"' . ( $error ? ' aria-invalid="true"' : '' ) )
				. self::err( $error )
				. '<div class="cmx-login-actions"><button type="submit" class="cmx-btn"' . ( $locked ? ' disabled' : '' ) . '>' . e( t( 'signIn' ) ) . self::icon( 'ne', 15 ) . '</button>'
				. '<a class="cmx-link" href="' . e( url( 'forgot' ) . '?' . http_build_query( array_filter( [ 'lang' => 'en' === Text::$lang ? 'en' : '', 'studio' => $alina ? '1' : '' ] ) ) ) . '">' . e( t( 'forgot' ) ) . '</a></div></form>'
				. '<p class="cmx-lock">' . self::icon( 'lock', 15 ) . '<span>' . e( ( $alina ? '' : t( 'inviteOnly' ) . ' ' ) . t( 'lockNote' ) ) . '</span></p>';
		} );
	}
	public static function forgot( string $role = '' ): void {
		$role = $role ?: ( isset( $_GET['studio'] ) ? 'alina' : 'client' );
		self::door( t( 'forgotTitle' ), 'clarity-mirror.jpg', static function () use ( $role ) {
			self::intro( t( 'claimTag' ), t( 'forgotTitle' ), t( 'forgotLead' ) );
			echo self::open_form( 'forgot', [ 'role' => $role ] )
				. '<label class="cmx-field"><span>' . e( t( 'email' ) ) . '</span><input type="email" name="email" autocomplete="username" required></label>'
				. '<div class="cmx-login-actions"><button type="submit" class="cmx-btn">' . e( t( 'forgotSend' ) ) . self::icon( 'mail', 15 ) . '</button><a class="cmx-link" href="' . e( Web::link( 'alina' === $role ? 'studio/login' : 'login' ) ) . '">' . e( t( 'back' ) ) . '</a></div></form>';
		} );
	}
	public static function forgot_sent( string $role ): void {
		self::door( t( 'forgotSentTitle' ), 'clarity-mirror.jpg', static function () use ( $role ) {
			self::intro( t( 'claimTag' ), t( 'forgotSentTitle' ), t( 'forgotSentLead' ) );
			echo '<p class="cmx-note" role="status">' . e( t( 'forgotSentHint' ) ) . '</p><div class="cmx-login-actions"><a class="cmx-btn" href="' . e( Web::link( 'alina' === $role ? 'studio/login' : 'login' ) ) . '">' . e( t( 'back' ) ) . '</a></div>';
		} );
	}
	public static function set_password( string $raw, string $error = '' ): void {
		self::door( t( 'pwTitle' ), 'clarity-mirror.jpg', static function () use ( $raw, $error ) {
			self::intro( t( 'claimTag' ), t( 'pwTitle' ), t( 'pwLead' ) );
			echo self::open_form( 'set-password', [ 'token' => $raw ] );
			foreach ( [ 'password' => 'password', 'repeat' => 'pwRepeat' ] as $name => $label ) {
				echo self::password( $name, t( $label ), 'minlength="12" autocomplete="new-password"' );
			}
			echo self::err( $error ) . '<div class="cmx-login-actions"><button type="submit" class="cmx-btn">' . e( t( 'pwSave' ) ) . self::icon( 'lock', 15 ) . '</button></div></form>';
		} );
	}
	public static function dead_link(): void {
		self::door( t( 'linkDead' ), 'clarity-mirror.jpg', static function () {
			self::intro( t( 'claimTag' ), t( 'linkDead' ), t( 'linkDeadLead' ) );
			echo '<div class="cmx-login-actions"><a class="cmx-btn" href="' . e( Web::link( 'forgot' ) ) . '">' . e( t( 'forgot' ) ) . '</a></div>';
		} );
	}
	public static function message( string $text ): void {
		self::door( $text, 'clarity-mirror.jpg', static function () use ( $text ) {
			self::intro( t( 'claimTag' ), $text );
			echo '<div class="cmx-login-actions">' . self::btn( '', t( 'navHome' ), 'ne' ) . '</div>';
		} );
	}
	private static function code_field(): string {
		return '<label class="cmx-field"><span>' . e( t( 'code' ) ) . '</span><input class="cmx-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" required autofocus></label>';
	}
	public static function two_step( string $error = '' ): void {
		self::door( t( 'twoTitle' ), 'clarity-mirror.jpg', static function () use ( $error ) {
			self::intro( t( 'alina' === Session::$account->role ? 'aLoginTitle' : 'loginTitle' ), t( 'twoTitle' ), t( 'twoLead' ) );
			echo self::form( 'two-step' ) . self::code_field() . self::err( $error )
				. '<div class="cmx-login-actions"><button type="submit" class="cmx-btn">' . e( t( 'confirm' ) ) . self::icon( 'ne', 15 ) . '</button></div></form>'
				. self::logout( 'cmx-link' ) . '<p class="cmx-quiet cmx-faint">' . e( t( 'recoverHint' ) ) . '</p>';
		} );
	}
	public static function two_setup( string $secret, bool $optional, string $error = '' ): void {
		self::door( t( 'setupTitle' ), 'clarity-mirror.jpg', static function () use ( $secret, $optional, $error ) {
			self::intro( t( 'alina' === Session::$account->role ? 'aLoginTitle' : 'loginTitle' ), t( 'setupTitle' ), t( 'setupLead' ) );
			// The QR code is drawn in the browser; the secret goes to no other service.
			echo '<div class="cmx-qr" data-qr="' . e( Totp::uri( $secret, Session::$account ) ) . '"></div><p class="cmx-quiet">' . e( t( 'setupKey' ) ) . '<br><code class="cmx-key">' . e( implode( ' ', str_split( $secret, 4 ) ) ) . '</code></p>'
				. self::form( 'two-setup' ) . self::code_field() . self::err( $error )
				. '<div class="cmx-login-actions"><button type="submit" class="cmx-btn">' . e( t( 'confirm' ) ) . self::icon( 'ne', 15 ) . '</button>' . ( $optional ? '<a class="cmx-link" href="' . e( url( 'guide' ) ) . '">' . e( t( 'back' ) ) . '</a>' : '' ) . '</div></form>';
		}, '', true );
	}
	public static function recovery( array $codes ): void {
		self::door( t( 'recoverTitle' ), 'clarity-mirror.jpg', static function () use ( $codes ) {
			self::intro( t( 'twoTitle' ), t( 'recoverTitle' ), t( 'recoverLead' ) );
			echo '<ul class="cmx-codes">' . implode( '', array_map( static fn( $c ) => '<li><code>' . e( $c ) . '</code></li>', $codes ) ) . '</ul><div class="cmx-login-actions">' . self::btn( '', t( 'recoverDone' ), 'ne' ) . '</div>';
		} );
	}
	public static function consent( string $error = '' ): void {
		self::door( t( 'consentTitle' ), 'clarity-mirror.jpg', static function () use ( $error ) {
			self::intro( t( 'consentKicker' ), t( 'consentTitle' ), t( 'consentLead' ) );
			$privacy = 'de' === Text::$lang ? 'https://ar-ascendancy.com/datenschutz/' : 'https://ar-ascendancy.com/en/privacy-policy/';
			echo self::form( 'consent' ) . '<label class="cmx-consent"><input type="checkbox" name="agree" value="1"><span>' . e( t( 'consentBox' ) ) . '</span></label>' . self::err( $error )
				. '<div class="cmx-login-actions"><button type="submit" class="cmx-btn">' . e( t( 'consentGo' ) ) . self::icon( 'ne', 15 ) . '</button><a class="cmx-link" href="' . $privacy . '" target="_blank" rel="noreferrer noopener">' . e( t( 'consentLink' ) ) . '</a></div></form>' . self::logout( 'cmx-link' );
		} );
	}
	public static function welcome(): void {
		self::door( t( 'welcomeKicker' ), 'offer-story.jpg', static function () {
			echo '<p class="cmx-tag">' . e( t( 'welcomeKicker' ) ) . '</p><div class="cmx-welcome-letter">';
			foreach ( explode( "\n", Settings::get( 'welcome' )[ Text::$lang ] ) as $i => $line ) {
				if ( 0 === $i ) {
					echo '<h1 class="cmx-h1 is-login">' . e( $line ) . '</h1>';
				} elseif ( '' !== trim( $line ) ) {
					echo '<p' . ( str_starts_with( $line, 'Think consciously' ) ? ' class="is-claim"' : '' ) . '>' . e( $line ) . '</p>';
				}
			}
			echo '<p class="cmx-sign script">Alina</p><p class="cmx-quiet">A.R. ASCENDANCY</p></div>'
				. '<details class="cmx-entry"><summary><span class="cmx-date">' . self::icon( 'book', 14 ) . e( t( 'welcomeGuide' ) ) . '</span>' . self::icon( 'next', 15 ) . '</summary><ul class="cmx-list" style="padding:0 1rem 1rem">' . self::guide_items() . '</ul></details>'
				. self::form( 'welcome', [], 'class="cmx-login-actions"' ) . '<button type="submit" name="write" value="1" class="cmx-btn">' . e( t( 'welcomeGo' ) ) . self::icon( 'pen', 15 ) . '</button><button type="submit" class="cmx-link">' . e( t( 'welcomeLater' ) ) . '</button></form>';
		} );
	}

	/* ════ app frame ════ */

	private static function frame( string $title, string $current, callable $content ): void {
		$a     = Session::$account;
		$alina = 'alina' === $a->role;
		$nav   = $alina
			? [ 'studio' => [ 'home', 'navHome' ], 'studio/clients' => [ 'users', 'navClients' ], 'studio/new' => [ 'invite', 'navNewClient' ], 'studio/settings' => [ 'gear', 'navSettings' ] ]
			: [ '' => [ 'home', 'navHome' ], 'reflections' => [ 'mirror', 'navReflections' ], 'reflections/new' => [ 'pen', 'navNew' ], 'guide' => [ 'book', 'navGuide' ] ];
		$tabs  = t( $alina ? 'tabsA' : 'tabs' );
		$sub   = $alina ? 'Studio' : $a->programme;
		$mono  = '<img src="' . self::asset( 'logo/monogram-original@2x.png' ) . '" alt="A.R. ASCENDANCY" width="400" height="400"><span><strong>' . e( t( 'product' ) ) . '</strong><span>' . e( $sub ) . '</span></span>';
		$av    = self::avatar( $alina ? null : $a, 'sm' );
		$cur   = static fn( $p ) => $p === $current ? ' aria-current="page"' : '';

		self::head( $title );
		echo '<div class="cmx v1"><div class="cmx-frame"><aside class="cmx-side"><div class="cmx-brand">' . $mono . '</div><nav class="cmx-nav" aria-label="' . e( t( 'menu' ) ) . '">';
		foreach ( $nav as $p => [ $icon, $label ] ) {
			echo '<a href="' . e( url( $p ) ) . '"' . $cur( $p ) . '>' . self::icon( $icon ) . e( t( $label ) ) . '</a>';
		}
		echo '</nav><div class="cmx-side-end">' . self::langs() . '<div class="cmx-me">' . $av . '<span><strong>' . e( $a->name ) . '</strong><span class="cmx-quiet">' . e( $alina ? 'Founder & CEO' : $a->programme ) . '</span></span>' . self::logout() . '</div></div></aside>'
			. '<div class="cmx-main"><header class="cmx-topbar"><div class="cmx-brand is-top">' . $mono . '</div><div class="cmx-topbar-end">' . self::langs() . $av . self::logout() . '</div></header><div class="cmx-content">';
		if ( ! $alina ) {
			self::end_banner( $a );
		}
		$content();
		echo '</div><footer class="cmx-foot"><span>' . e( t( 'footer' ) ) . '</span><span class="script">Her Ascendancy</span></footer></div><nav class="cmx-tabbar" aria-label="' . e( t( 'menu' ) ) . '">';
		$i = 0;
		foreach ( $nav as $p => [ $icon, $label ] ) {
			echo '<a href="' . e( url( $p ) ) . '"' . $cur( $p ) . ' aria-label="' . e( t( $label ) ) . '">' . self::icon( $icon, 20 ) . '<span>' . e( $tabs[ $i++ ] ) . '</span></a>';
		}
		echo '</nav></div>';
		self::toast();
		echo '</div></body></html>';
	}
	private static function left( object $c ): int {
		return max( 0, Dates::between( Dates::today(), $c->end_date ) );
	}
	private static function progress( object $c ): float {
		return round( min( 100, max( 0, Dates::between( $c->start_date, Dates::today() ) / max( 1, Dates::between( $c->start_date, $c->end_date ) ) * 100 ) ), 1 );
	}
	private static function end_banner( object $a ): void {
		$left = self::left( $a );
		if ( $left <= 5 ) {
			echo '<section class="cmx-banner" role="status">' . self::icon( 'clock', 20 ) . '<div><p class="cmx-h3">' . e( t( 'endSoon', $left ) ) . '</p><p>' . e( t( 'endSoonLead' ) ) . '</p></div>' . self::btn( 'print', t( 'download' ), 'download', 'is-light' ) . '</section>';
		}
	}
	private static function quota_text( object $c ): string {
		$limit = Reflections::limit( $c );
		return $limit > 0 ? t( 'quotaOf', Reflections::used_this_week( (int) $c->id ), $limit ) : t( 'quotaFree' );
	}
	private static function guide_items(): string {
		return implode( '', array_map( static fn( $g ) => '<li>' . e( $g ) . '</li>', Settings::get( 'guidelines' )[ Text::$lang ] ) );
	}
	private static function quick( array $items ): string {
		$out = '<nav class="cmx-quick" aria-label="' . e( t( 'menu' ) ) . '">';
		foreach ( $items as [ $icon, $label, $path ] ) {
			$out .= '<a href="' . e( url( $path ) ) . '"><span>' . self::icon( $icon, 20 ) . '</span>' . e( t( $label ) ) . '</a>';
		}
		return $out . '</nav>';
	}
	private static function chips( array $items ): string {
		$out = '<div class="cmx-chips" role="group">';
		foreach ( $items as $k => $label ) {
			$out .= "<button type=\"button\" data-filter=\"$k\" aria-pressed=\"" . ( 'all' === $k ? 'true' : 'false' ) . '">' . e( t( $label ) ) . '</button>';
		}
		return $out . '</div>';
	}
	private static function search( string $label, string $where ): string {
		return '<label class="cmx-search">' . self::icon( 'search', 16 ) . "<input type=\"search\" data-search=\"$where\" autocomplete=\"off\" placeholder=\"" . e( t( $label ) ) . '" aria-label="' . e( t( $label ) ) . '"></label>';
	}
	private static function thread( object $e, object $client, bool $alina_view ): string {
		$out = '<div class="cmx-thread">';
		foreach ( $e->msgs as $m ) {
			$from_a = 'a' === $m->from;
			$who    = $from_a ? t( $alina_view ? 'yourReply' : 'replyFromAlina' ) : ( $alina_view ? first_name( $client->name ) : t( 'you' ) );
			$out   .= '<article class="cmx-msg' . ( $from_a ? ' is-alina' : '' ) . '"><p class="cmx-msg-meta">' . e( $who ) . '<span>' . e( fmt( $m->date, 'mid' ) ) . '</span></p><p class="cmx-msg-text' . ( $from_a ? ' is-serif' : '' ) . '">' . e( $m->text ) . '</p>' . ( $from_a ? '<p class="cmx-sign script" aria-hidden="true">Alina</p>' : '' ) . '</article>';
		}
		return $out . '</div>';
	}
	private static function composer( string $do, array $hidden, string $placeholder, string $button, string $hint ): string {
		return self::form( $do, $hidden + [ 'once' => token() ], 'class="cmx-composer"' ) . '<textarea name="text" rows="4" required placeholder="' . e( t( $placeholder ) ) . '" aria-label="' . e( t( $placeholder ) ) . '"></textarea><p class="cmx-err" role="alert" hidden></p><div class="cmx-composer-row"><span class="cmx-quiet">' . e( t( $hint ) ) . '</span><button type="submit" class="cmx-btn">' . e( t( $button ) ) . self::icon( 'up', 15 ) . '</button></div></form>';
	}
	private static function hero( string $photo, string $class, string $text ): string {
		return '<section class="cmx-hero"><div class="cmx-hero-text">' . $text . '</div><figure class="cmx-hero-photo"><img src="' . self::asset( "media/$photo" ) . '" alt="Alina Rogall" width="900" height="1100" class="' . $class . '"></figure></section>';
	}

	/* ════ client ════ */

	private static function entry_row( object $e, bool $current ): string {
		return '<a class="cmx-row" data-id="' . $e->id . '" data-state="' . ( $e->open ? 'open' : 'answered' ) . '" href="' . e( url( "reflections/$e->id" ) ) . '"' . ( $current ? ' aria-current="true"' : '' ) . '><span class="cmx-row-top"><span class="cmx-date">' . self::icon( 'cal', 14 ) . e( fmt( $e->date ) ) . '</span>' . self::pill( $e->open ? 'gold' : 'line', t( $e->open ? 'stOpen' : 'stAnswered' ) ) . '</span><span class="cmx-row-text">' . e( excerpt( $e->msgs[0]->text, 110 ) ) . '</span><span class="cmx-quiet">' . e( t( 'msgCount', count( $e->msgs ) ) ) . '</span></a>';
	}
	private static function access_card( object $c ): string {
		$left  = self::left( $c );
		$facts = [ 'quotaTitle' => self::quota_text( $c ), 'programme' => $c->programme, 'start' => fmt( $c->start_date ) ];
		return '<section class="cmx-card"><h2 class="cmx-h3">' . self::icon( 'clock' ) . e( t( 'accessTitle' ) ) . '</h2><div class="cmx-access"><p class="cmx-num">' . $left . '</p><p>' . e( t( 'daysWord', $left ) . ' ' . t( 'remaining' ) ) . '<br><span class="cmx-quiet">' . e( t( 'until', fmt( $c->end_date ) ) ) . '</span></p></div><span class="cmx-bar is-wide" aria-hidden="true"><span style="width:' . self::progress( $c ) . '%"></span></span><dl class="cmx-facts">'
			. implode( '', array_map( static fn( $k, $v ) => '<div><dt>' . e( t( $k ) ) . '</dt><dd>' . e( $v ) . '</dd></div>', array_keys( $facts ), $facts ) ) . '</dl></section>';
	}
	private static function own_card(): string {
		return '<section class="cmx-card is-dark"><h2 class="cmx-h3">' . self::icon( 'download' ) . e( t( 'ownTitle' ) ) . '</h2><p>' . e( t( 'ownLead' ) ) . '</p>' . self::btn( 'print', t( 'download' ), 'ne', 'is-light' ) . '</section>';
	}
	public static function client_home( object $a ): void {
		$list  = Reflections::of( (int) $a->id );
		$reply = current( array_filter( $list, static fn( $e ) => ! $e->open ) ) ?: null;
		self::frame( t( 'navHome' ), '', static function () use ( $a, $list, $reply ) {
			echo '<div class="cmx-page"><header class="cmx-hello"><p class="cmx-quiet">' . e( t( 'todayIs', fmt( Dates::today(), 'day' ) ) ) . '</p><h1 class="cmx-h1">' . e( t( 'hello', first_name( $a->name ) ) ) . '</h1></header>';
			echo self::hero( 'offer-quote.jpg', 'is-client', '<p class="cmx-kicker">' . e( t( $reply ? 'heroNewReply' : 'heroQuiet' ) ) . '</p>' . ( $reply
				? '<blockquote class="cmx-hero-quote">' . e( excerpt( $reply->last->text, 150 ) ) . '</blockquote><p class="cmx-quiet">' . e( t( 'heroFrom', fmt( $reply->date, 'mid' ) ) ) . '</p>' . self::btn( "reflections/$reply->id", t( 'heroRead' ), 'ne' )
				: '<p class="cmx-hero-quote">' . e( t( 'heroQuietLead' ) ) . '</p>' . self::btn( 'reflections/new', t( 'heroWrite' ), 'ne' ) ) );
			echo self::quick( [ [ 'pen', 'qaNew', 'reflections/new' ], [ 'mirror', 'qaHistory', 'reflections' ], [ 'book', 'qaGuide', 'guide' ], [ 'download', 'qaPdf', 'print' ] ] );
			echo '<div class="cmx-cols"><section class="cmx-card"><header class="cmx-card-head"><h2 class="cmx-h3">' . self::icon( 'mirror' ) . e( t( 'recentTitle' ) ) . '</h2><a class="cmx-link" href="' . e( url( 'reflections' ) ) . '">' . e( t( 'seeAll' ) ) . '</a></header><div class="cmx-rows">';
			foreach ( array_slice( $list, 0, 3 ) as $e ) {
				echo self::entry_row( $e, false );
			}
			echo $list ? '' : '<p class="cmx-quiet">' . e( t( 'empty' ) ) . '</p>';
			echo '</div></section><div class="cmx-stack">' . self::access_card( $a ) . self::own_card() . '</div></div></div>';
		} );
	}
	/** $open: a reflection id, "new", or null for the list (on phones the list comes first). */
	public static function client_reflections( object $a, $open ): void {
		$list    = Reflections::of( (int) $a->id );
		$writing = 'new' === $open || ! $list;
		$cur     = null;
		foreach ( $writing ? [] : $list as $e ) {
			$cur = $e->id === $open ? $e : $cur;
		}
		$cur = $writing ? null : ( $cur ?? $list[0] );
		self::frame( t( 'navReflections' ), 'new' === $open ? 'reflections/new' : 'reflections', static function () use ( $a, $list, $open, $writing, $cur ) {
			echo '<div class="cmx-split" data-open="' . ( null === $open ? 'false' : 'true' ) . '"><section class="cmx-split-list" data-list><header class="cmx-split-head"><h1 class="cmx-h2">' . e( t( 'reflectionsTitle' ) ) . '</h1>' . '<a class="cmx-btn is-soft" href="' . e( url( 'reflections/new' ) ) . '">' . self::icon( 'plus', 15 ) . e( t( 'navNew' ) ) . '</a></header>'
				. '<form action="' . e( url( 'do/search' ) ) . '" data-search-form><input type="hidden" name="csrf" value="' . e( Session::$row->csrf ) . '">' . self::search( 'searchMine', 'server' ) . '</form>'
				. self::chips( [ 'all' => 'fAll', 'open' => 'fOpen', 'answered' => 'fAnswered' ] ) . '<div class="cmx-rows">';
			foreach ( $list as $e ) {
				echo self::entry_row( $e, $cur && $cur->id === $e->id );
			}
			echo '<p class="cmx-quiet" data-none' . ( $list ? ' hidden' : '' ) . '>' . e( t( $list ? 'noResults' : 'empty' ) ) . '</p></div></section><section class="cmx-split-pane"><a class="cmx-back" href="' . e( url( 'reflections' ) ) . '">' . self::icon( 'back', 16 ) . e( t( 'back' ) ) . '</a>';
			if ( $writing ) {
				$limit = Reflections::limit( $a );
				echo '<div class="cmx-write"><p class="cmx-kicker">' . e( t( 'navNew' ) ) . '</p><h2 class="cmx-h1 is-pane">' . e( t( 'composeNewTitle' ) ) . '</h2><p class="cmx-quiet">' . e( t( 'composeNewLead' ) ) . '</p><p class="cmx-quota">' . self::icon( 'cal', 15 ) . '<span><strong>' . e( t( 'quotaTitle' ) ) . ':</strong> ' . e( self::quota_text( $a ) . '. ' . ( $limit > 0 ? t( 'quotaNote' ) : '' ) ) . '</span></p>';
				echo $limit > 0 && Reflections::used_this_week( (int) $a->id ) >= $limit
					? '<p class="cmx-note is-strong">' . self::icon( 'clock', 16 ) . '<span>' . e( t( 'quotaReached' ) ) . '</span></p>'
					: self::composer( 'write', [], 'composeNew', 'send', 'hintClient' );
				echo '</div>';
			} else {
				echo '<div class="cmx-read"><header class="cmx-read-head"><div><p class="cmx-kicker">' . e( $a->programme ) . '</p><h2 class="cmx-h1 is-pane">' . e( t( 'reflectionOf', fmt( $cur->date ) ) ) . '</h2></div>' . self::pill( $cur->open ? 'gold' : 'line', t( $cur->open ? 'stOpen' : 'stAnswered' ) ) . '</header>' . self::thread( $cur, $a, false )
					. ( $cur->open ? '<p class="cmx-note">' . self::icon( 'clock', 16 ) . '<span>' . e( t( 'waitingNote' ) ) . '</span></p>' : '' ) . self::composer( 'write', [ 'reflection' => $cur->id ], 'composeContinue', 'send', 'hintClient' ) . '</div>';
			}
			echo '</section></div>';
		} );
	}
	public static function client_guide( object $a ): void {
		self::frame( t( 'navGuide' ), 'guide', static function () use ( $a ) {
			$two = 'required' === Settings::get( 'client_2fa' );
			echo '<div class="cmx-page"><header class="cmx-hello"><p class="cmx-kicker">' . e( t( 'claimTag' ) ) . '</p><h1 class="cmx-h1">' . e( t( 'guideTitle' ) ) . '</h1></header><div class="cmx-cols"><div class="cmx-stack"><section class="cmx-card"><div class="cmx-welcome is-plain">' . self::avatar( null, 'md' ) . '<div><p class="cmx-msg-meta">Alina</p><p class="cmx-msg-text is-serif">' . e( Settings::get( 'welcome' )[ Text::$lang ] ) . '</p><p class="cmx-sign script" aria-hidden="true">Alina</p></div></div></section>'
				. '<section class="cmx-card"><h2 class="cmx-h3">' . self::icon( 'book' ) . e( t( 'guideTitle' ) ) . '</h2><p class="cmx-quiet">' . e( t( 'guideLead' ) ) . '</p><ul class="cmx-list">' . self::guide_items() . '</ul></section></div><div class="cmx-stack">' . self::access_card( $a ) . self::own_card()
				. '<section class="cmx-card"><h2 class="cmx-h3">' . self::icon( 'lock' ) . e( t( 'twoTitle' ) ) . '</h2><p class="cmx-quiet">' . e( t( 'twoClientLead' ) ) . '</p><div class="cmx-actions">' . self::pill( $a->totp_secret ? 'gold' : 'line', t( $a->totp_secret ? 'twoOn' : 'twoOff' ) )
				. ( $a->totp_secret ? ( $two ? '' : self::action( 'two-off', [], 'lock', t( 'twoStop' ) ) ) : self::btn( 'two-step/setup', t( 'twoStart' ), 'ne', 'is-line' ) ) . '</div></section>'
				. self::form( 'withdraw', [], 'class="cmx-inline" data-ask="' . e( t( 'withdrawAsk' ) ) . '"' ) . '<button type="submit" class="cmx-link">' . e( t( 'withdraw' ) ) . '</button></form></div></div></div>';
		} );
	}

	/* ════ Alina ════ */

	/** Clients with the facts the lists need. */
	private static function overview(): array {
		$out = [];
		foreach ( Accounts::clients() as $c ) {
			$c->over    = Accounts::is_over( $c );
			$c->entries = Reflections::of( (int) $c->id );
			$c->open    = $c->over ? [] : array_values( array_filter( $c->entries, static fn( $e ) => $e->open ) );
			$c->last    = $c->entries[0]->last ?? null;
			$c->running = ! $c->over && in_array( $c->status, [ 'active', 'paused' ], true );
			[ $c->label, $c->tone ] = match ( true ) {
				$c->over                  => [ t( 'stEnded' ), 'muted' ],
				'paused' === $c->status   => [ t( 'stPaused' ), 'soft' ],
				'invited' === $c->status  => [ t( 'stInvited' ), 'soft' ],
				! $c->entries             => [ t( 'stEmpty' ), 'line' ],
				(bool) $c->open           => [ t( 'stWaiting' ), 'dark' ],
				default                   => [ t( 'stAnswered' ), 'line' ],
			};
			$out[] = $c;
		}
		// Unanswered first, longest waiting on top; ended ones last.
		$age = static fn( $c ) => $c->open ? min( array_map( static fn( $e ) => $e->last->id, $c->open ) ) : PHP_INT_MAX;
		usort( $out, static fn( $a, $b ) => [ ! $a->open, $a->over, $age( $a ), $a->name ] <=> [ ! $b->open, $b->over, $age( $b ), $b->name ] );
		return $out;
	}
	public static function studio_home(): void {
		$all = self::overview();
		self::frame( t( 'navHome' ), 'studio', static function () use ( $all ) {
			$today   = Dates::today();
			$waiting = array_values( array_filter( $all, static fn( $c ) => $c->open ) );
			$running = array_values( array_filter( $all, static fn( $c ) => $c->running ) );
			$ending  = array_filter( $running, static fn( $c ) => self::left( $c ) <= 30 );
			$ended   = array_filter( $all, static fn( $c ) => $c->over );
			$count   = array_sum( array_map( static fn( $c ) => count( $c->open ), $waiting ) );
			$first   = $waiting[0] ?? null;
			$e       = $first ? end( $first->open ) : null;

			echo '<div class="cmx-page"><header class="cmx-hello"><p class="cmx-quiet">' . e( t( 'todayIs', fmt( $today, 'day' ) ) ) . '</p><h1 class="cmx-h1">' . e( t( 'helloAlina' ) ) . '</h1></header>';
			echo self::hero( 'offer-quote.jpg', '', '<p class="cmx-kicker">' . e( t( $first ? 'heroWaitingKicker' : 'heroAllDone' ) ) . '</p>' . ( $first
				? '<h2 class="cmx-hero-title">' . e( t( 'heroWaiting', $count ) ) . '</h2><p class="cmx-hero-sub"><strong>' . e( $first->name ) . '</strong> · ' . e( $first->programme . ' · ' . fmt( $e->last->date, 'mid' ) ) . '</p><blockquote class="cmx-hero-quote is-small">' . e( excerpt( $e->last->text, 140 ) ) . '</blockquote>' . self::btn( "studio/clients/$first->id", t( 'heroAnswer' ), 'ne' )
				: '<p class="cmx-hero-quote">' . e( t( 'heroAllDoneLead' ) ) . '</p>' ) );
			echo self::quick( [ [ 'pen', 'qaAnswer', $first ? "studio/clients/$first->id" : 'studio/clients' ], [ 'users', 'qaClients', 'studio/clients' ], [ 'invite', 'qaInvite', 'studio/new' ], [ 'gear', 'qaSettings', 'studio/settings' ] ] );

			// Running programmes: everyone who waits is always shown, the first card dark.
			echo '<div class="cmx-cols"><div class="cmx-stack"><section class="cmx-panel is-lead" data-list><header class="cmx-panel-head"><h2 class="cmx-h2 is-lg">' . e( t( 'ongoingTitle' ) ) . ( $count ? '<span class="cmx-count" title="' . e( t( 'heroWaiting', $count ) ) . '">' . $count . '</span>' : '' ) . '</h2><div class="cmx-head-tools">' . self::chips( [ 'all' => 'fAll', 'waiting' => 'fWaiting', 'answered' => 'fAnswered' ] ) . '<a class="cmx-btn is-soft" href="' . e( url( 'studio/new' ) ) . '">' . self::icon( 'plus', 15 ) . e( t( 'navNewClient' ) ) . '</a></div></header><div class="cmx-cards is-all">';
			foreach ( $running as $i => $c ) {
				$dark = 0 === $i && $c->open;
				echo '<a class="cmx-tile' . ( $dark ? ' is-dark' : '' ) . '" data-state="' . ( $c->open ? 'waiting' : 'answered' ) . '" href="' . e( url( "studio/clients/$c->id" ) ) . '"><span class="cmx-tile-top">' . self::avatar( $c, 'md' ) . '<span class="cmx-round">' . self::icon( 'ne', 14 ) . '</span></span><span class="cmx-tile-name">' . e( $c->name ) . '</span><span class="cmx-tile-sub">' . e( $c->programme . ' · ' . ( $c->last ? fmt( $c->last->date, 'mid' ) : t( 'noEntries' ) ) ) . '</span><span class="cmx-tile-pills">' . self::pill( $dark ? 'gold' : $c->tone, $c->label ) . self::pill( 'soft', t( 'daysLeft', self::left( $c ) ) ) . '</span></a>';
			}
			echo '<p class="cmx-quiet" data-none' . ( $running ? ' hidden' : '' ) . '>' . e( t( 'noResults' ) ) . '</p></div></section>';
			self::rhythm( $running );
			echo '</div><div class="cmx-stack"><section class="cmx-card"><div class="cmx-stats">';
			foreach ( [ 'statWaiting' => $count, 'statActive' => count( $running ), 'statEnding' => count( $ending ) ] as $k => $n ) {
				echo '<p><strong class="cmx-num">' . $n . '</strong>' . e( t( $k ) ) . '</p>';
			}
			echo '</div></section><section class="cmx-card"><h2 class="cmx-h3">' . self::icon( 'clock' ) . e( t( 'endingTitle' ) ) . '</h2><ul class="cmx-mini">';
			usort( $ending, static fn( $a, $b ) => $a->end_date <=> $b->end_date );
			foreach ( $ending as $c ) {
				echo self::mini( $c, fmt( $c->end_date ), self::pill( 'gold', t( 'daysLeft', self::left( $c ) ) ) );
			}
			foreach ( $ended as $c ) {
				echo self::mini( $c, t( 'deletionOn', fmt( Accounts::delete_on( $c ) ) ), self::pill( 'muted', t( 'stEnded' ) ) );
			}
			echo ( $ending ? '' : '<li class="cmx-quiet">' . e( t( 'nobody' ) ) . '</li>' ) . '</ul></section></div></div></div>';
		} );
	}
	private static function mini( object $c, string $sub, string $pill ): string {
		return '<li><a href="' . e( url( "studio/clients/$c->id" ) ) . '"><span><strong>' . e( $c->name ) . '</strong><span class="cmx-quiet">' . e( $sub ) . "</span></span>$pill</a></li>";
	}
	private static function rhythm( array $clients ): void {
		if ( ! $clients ) {
			return;
		}
		$from = Dates::add( Dates::today(), -55 );
		echo '<section class="cmx-panel"><header class="cmx-panel-head"><div><h2 class="cmx-h2">' . e( t( 'rhythmTitleA' ) ) . '</h2><p class="cmx-quiet">' . e( t( 'rhythmLeadA' ) ) . '</p></div></header><div class="cmx-rhythm"><ul class="cmx-legend">';
		foreach ( [ '' => 'legNone', 'is-one' => 'legOne', 'is-more' => 'legMore' ] as $cls => $k ) {
			echo "<li><span class=\"cmx-dot $cls\"></span>" . e( t( $k ) ) . '</li>';
		}
		echo '</ul><div class="cmx-grid" style="--cols:8">';
		foreach ( $clients as $c ) {
			echo '<div class="cmx-grid-row"><span class="cmx-grid-name">' . e( first_name( $c->name ) ) . '</span>';
			foreach ( Reflections::rhythm( (int) $c->id, $from ) as $n ) {
				echo '<span class="cmx-dot ' . ( $n >= 2 ? 'is-more' : ( 1 === $n ? 'is-one' : '' ) ) . '" title="' . $n . '"></span>';
			}
			echo '</div>';
		}
		echo '<div class="cmx-grid-row is-axis"><span class="cmx-grid-name"></span>';
		for ( $w = 0; $w < 8; $w++ ) {
			echo '<span>' . e( fmt( Dates::add( $from, $w * 7 ), 'short' ) ) . '</span>';
		}
		echo '</div></div></div></section>';
	}
	public static function studio_clients( ?object $open ): void {
		$all = self::overview();
		$c   = $all[0] ?? null;
		foreach ( $all as $x ) {
			$c = $open && (int) $x->id === (int) $open->id ? $x : $c;
		}
		self::frame( t( 'navClients' ), 'studio/clients', static function () use ( $all, $c, $open ) {
			echo '<div class="cmx-split" data-open="' . ( $open ? 'true' : 'false' ) . '"><section class="cmx-split-list" data-list><header class="cmx-split-head"><h1 class="cmx-h2">' . e( t( 'navClients' ) ) . '</h1><a class="cmx-btn is-soft" href="' . e( url( 'studio/new' ) ) . '">' . self::icon( 'plus', 15 ) . e( t( 'navNewClient' ) ) . '</a></header>' . self::search( 'searchClients', 'here' ) . self::chips( [ 'all' => 'fAll', 'waiting' => 'fWaiting', 'active' => 'fActive', 'ended' => 'fEnded' ] ) . '<div class="cmx-rows">';
			foreach ( $all as $x ) {
				$state = trim( ( $x->open ? 'waiting ' : '' ) . ( $x->running ? 'active ' : '' ) . ( $x->over ? 'ended' : '' ) );
				echo '<a class="cmx-row is-client" data-state="' . $state . '" data-text="' . e( mb_strtolower( "$x->name $x->programme" ) ) . '" href="' . e( url( "studio/clients/$x->id" ) ) . '"' . ( $c && $c->id === $x->id ? ' aria-current="true"' : '' ) . '><span class="cmx-row-top"><span class="cmx-who">' . self::avatar( $x, 'sm' ) . '<span><strong>' . e( $x->name ) . '</strong><span class="cmx-quiet">' . e( $x->programme ) . '</span></span></span>' . self::pill( $x->tone, $x->label ) . '</span><span class="cmx-row-text' . ( $x->last ? '' : ' cmx-quiet' ) . '">' . e( $x->last ? excerpt( $x->last->text, 96 ) : t( 'noEntries' ) ) . '</span><span class="cmx-bar" aria-hidden="true"><span style="width:' . self::progress( $x ) . '%"></span></span></a>';
			}
			echo '<p class="cmx-quiet" data-none' . ( $all ? ' hidden' : '' ) . '>' . e( t( 'noResults' ) ) . '</p></div></section><section class="cmx-split-pane"><a class="cmx-back" href="' . e( url( 'studio/clients' ) ) . '">' . self::icon( 'back', 16 ) . e( t( 'back' ) ) . '</a>';
			$c ? self::client_pane( $c ) : print( '<p class="cmx-note">' . e( t( 'inviteTile' ) . ' ' . t( 'inviteTileLead' ) ) . '</p>' );
			echo '</section></div>';
		} );
	}
	private static function client_pane( object $c ): void {
		$id    = [ 'client' => $c->id ];
		$facts = [
			'start'       => fmt( $c->start_date ),
			'end'         => fmt( $c->end_date ),
			'access'      => $c->over ? t( 'deletionOn', fmt( Accounts::delete_on( $c ), 'mid' ) ) : t( 'daysLeft', self::left( $c ) ),
			'quotaTitle'  => self::quota_text( $c ),
			'language'    => t( 'en' === $c->lang ? 'english' : 'german' ),
			'consentFact' => $c->consent_at ? fmt( Dates::day( $c->consent_at ) ) : t( 'consentNone' ),
			'twoTitle'    => t( $c->totp_secret ? 'twoOn' : 'twoOff' ),
		];
		echo '<div class="cmx-read"><header class="cmx-client-head">' . self::avatar( $c, 'lg' ) . '<div><h2 class="cmx-h1 is-pane">' . e( $c->name ) . '</h2><p class="cmx-quiet">' . e( "$c->programme · $c->email" ) . '</p></div>' . self::pill( $c->tone, $c->label ) . '</header><section class="cmx-accessbar"><dl class="cmx-facts is-row">';
		foreach ( $facts as $k => $v ) {
			echo '<div><dt>' . e( t( $k ) ) . '</dt><dd>' . e( $v ) . '</dd></div>';
		}
		echo '</dl><div class="cmx-actions">';
		if ( ! $c->over ) {
			echo self::action( 'extend', $id, 'cal', t( 'extend' ) );
		}
		if ( $c->running ) {
			echo self::action( 'pause', $id, 'paused' === $c->status ? 'play' : 'pause', t( 'paused' === $c->status ? 'resume' : 'pause' ) );
		}
		if ( ! $c->over ) {
			echo self::action( 'end', $id, 'stop', t( 'endNow' ), '', t( 'endAsk' ) );
		}
		if ( ! $c->over && 'invited' === $c->status ) {
			echo self::action( 'invite', $id, 'mail', t( 'inviteAgain' ) );
		}
		if ( $c->totp_secret ) {
			echo self::action( 'two-reset', $id, 'lock', t( 'twoReset' ) );
		}
		echo '<a class="cmx-btn is-line" href="' . e( url( "studio/clients/$c->id/print" ) ) . '">' . self::icon( 'download', 15 ) . e( t( 'exportClient' ) ) . '</a>' . self::action( 'delete', $id, 'trash', t( 'remove' ), 'is-danger', t( 'removeAsk' ) ) . '</div>'
			. self::form( 'end-date', $id, 'class="cmx-enddate"' ) . '<label class="cmx-field"><span>' . e( t( 'end' ) ) . '</span><input type="date" name="end" required value="' . e( $c->end_date ) . '" min="' . e( Dates::add( Dates::today(), 1 ) ) . '"></label><button type="submit" class="cmx-btn is-line">' . self::icon( 'cal', 15 ) . e( t( 'endSave' ) ) . '</button></form></section>';
		$note = $c->over ? 'endedNote' : [ 'paused' => 'pausedNote', 'invited' => 'invitedNote' ][ $c->status ] ?? '';
		echo $note ? '<p class="cmx-note">' . e( t( $note ) ) . '</p>' : '';

		foreach ( $c->open as $e ) { // every unanswered reflection has its own reply field
			echo '<section class="cmx-entry is-open"><header><h3 class="cmx-h3">' . e( t( 'reflectionOf', fmt( $e->date ) ) ) . '</h3>' . self::pill( 'dark', t( 'stWaiting' ) ) . '</header>' . self::thread( $e, $c, true ) . self::composer( 'reply', $id + [ 'reflection' => $e->id ], 'replyPlaceholder', 'sendReply', 'hintAlina' ) . '</section>';
		}
		if ( ! $c->open && ! $c->over && $c->entries ) {
			echo '<p class="cmx-note">' . e( t( 'allAnswered' ) ) . '</p>';
		}
		foreach ( $c->entries as $e ) {
			if ( $e->open && ! $c->over ) {
				continue;
			}
			echo '<details class="cmx-entry"><summary><span class="cmx-date">' . self::icon( 'cal', 14 ) . e( t( 'reflectionOf', fmt( $e->date ) ) ) . '</span><span class="cmx-quiet">' . e( t( 'msgCount', count( $e->msgs ) ) ) . '</span>' . self::icon( 'next', 15 ) . '</summary>' . self::thread( $e, $c, true ) . ( $c->over ? '' : '<div class="cmx-more">' . self::composer( 'reply', $id + [ 'reflection' => $e->id ], 'continueThis', 'sendReply', 'hintAlina' ) . '</div>' ) . '</details>';
		}
		echo $c->entries ? '' : '<p class="cmx-note">' . e( t( 'noEntries' ) ) . '</p>';
		echo '</div>';
	}
	public static function studio_new( array $v = [], string $error = '' ): void {
		$v += [ 'name' => '', 'email' => '', 'programme' => 'Ascent', 'start_date' => Dates::today(), 'end_date' => '', 'lang' => 'de' ];
		self::frame( t( 'newTitle' ), 'studio/new', static function () use ( $v, $error ) {
			echo '<div class="cmx-page is-narrow"><header class="cmx-hello"><p class="cmx-kicker">' . e( t( 'product' ) ) . '</p><h1 class="cmx-h1">' . e( t( 'newTitle' ) ) . '</h1><p class="cmx-quiet">' . e( t( 'newLead' ) ) . '</p></header><section class="cmx-card">' . self::form( 'create' )
				. '<label class="cmx-field"><span>' . e( t( 'name' ) ) . '</span><input name="name" autocomplete="off" required value="' . e( $v['name'] ) . '"></label><label class="cmx-field"><span>' . e( t( 'email' ) ) . '</span><input name="email" type="email" autocomplete="off" required value="' . e( $v['email'] ) . '"></label><div class="cmx-field-row"><label class="cmx-field"><span>' . e( t( 'programme' ) ) . '</span><select name="programme">';
			foreach ( array_keys( PROGRAMMES ) as $p ) {
				echo '<option' . ( $p === $v['programme'] ? ' selected' : '' ) . '>' . e( $p ) . '</option>';
			}
			echo '</select></label><label class="cmx-field"><span>' . e( t( 'language' ) ) . '</span><select name="client_lang"><option value="de">' . e( t( 'german' ) ) . '</option><option value="en"' . ( 'en' === $v['lang'] ? ' selected' : '' ) . '>' . e( t( 'english' ) ) . '</option></select></label></div><div class="cmx-field-row"><label class="cmx-field"><span>' . e( t( 'startDate' ) ) . '</span><input name="start" type="date" required value="' . e( $v['start_date'] ) . '"></label><label class="cmx-field"><span>' . e( t( 'end' ) ) . '</span><input name="end" type="date" value="' . e( $v['end_date'] ) . '"></label></div><p class="cmx-quiet">' . e( t( 'endHint' ) ) . '</p>'
				. self::err( $error ) . '<button type="submit" class="cmx-btn">' . e( t( 'invite' ) ) . self::icon( 'mail', 15 ) . '</button></form></section></div>';
		} );
	}
	public static function studio_settings(): void {
		self::frame( t( 'settingsTitle' ), 'studio/settings', static function () {
			$area = static fn( $name, $label, $l, $rows, $text ) => '<label class="cmx-field"><span>' . e( t( $label ) . ' · ' . t( 'de' === $l ? 'german' : 'english' ) ) . "</span><textarea name=\"{$name}_$l\" rows=\"$rows\" lang=\"$l\">" . e( $text ) . '</textarea></label>';
			echo '<div class="cmx-page is-narrow"><header class="cmx-hello"><p class="cmx-kicker">' . e( t( 'product' ) ) . '</p><h1 class="cmx-h1">' . e( t( 'settingsTitle' ) ) . '</h1><p class="cmx-quiet">' . e( t( 'settingsLead' ) ) . '</p></header><section class="cmx-card">' . self::form( 'settings' );
			foreach ( [ 'de', 'en' ] as $l ) {
				echo $area( 'welcome', 'setWelcome', $l, 6, Settings::get( 'welcome' )[ $l ] );
			}
			foreach ( [ 'de', 'en' ] as $l ) {
				echo $area( 'guides', 'setGuidelines', $l, 8, implode( "\n", Settings::get( 'guidelines' )[ $l ] ) );
			}
			echo '<div class="cmx-field-row"><label class="cmx-field"><span>' . e( t( 'setDelete' ) ) . '</span><input name="days" type="number" min="1" max="365" required value="' . (int) Settings::get( 'delete_after' ) . '"></label><label class="cmx-switchrow"><input type="checkbox" class="cmx-switch" name="notify" value="1"' . ( Settings::get( 'notify' ) ? ' checked' : '' ) . '><span>' . e( t( 'setNotify' ) ) . '</span></label></div><p class="cmx-quiet">' . e( t( 'setDeleteNote' ) ) . '</p><fieldset class="cmx-fieldset"><legend>' . e( t( 'setQuota' ) ) . '</legend><div class="cmx-field-row is-three">';
			foreach ( array_keys( PROGRAMMES ) as $i => $p ) {
				echo '<label class="cmx-field"><span>' . e( $p ) . "</span><input name=\"quota_$i\" type=\"number\" min=\"0\" max=\"30\" value=\"" . (int) ( Settings::get( 'quota' )[ $p ] ?? 0 ) . '"></label>';
			}
			echo '</div><p class="cmx-quiet">' . e( t( 'setQuotaNote' ) ) . '</p></fieldset><label class="cmx-field"><span>' . e( t( 'set2fa' ) ) . '</span><select name="twofa"><option value="optional">' . e( t( 'twoOptional' ) ) . '</option><option value="required"' . ( 'required' === Settings::get( 'client_2fa' ) ? ' selected' : '' ) . '>' . e( t( 'twoRequired' ) ) . '</option></select></label><button type="submit" class="cmx-btn">' . e( t( 'save' ) ) . '</button></form></section>';
			self::mails();
			echo '<section class="cmx-card"><h2 class="cmx-h3">' . self::icon( 'lock' ) . e( t( 'secTitle' ) ) . '</h2><p class="cmx-quiet">' . e( t( 'secLead' ) ) . '</p>';
			foreach ( [ 'is-check' => 'secNow', 'is-later' => 'secLater' ] as $cls => $k ) {
				echo ( 'secLater' === $k ? '<p class="cmx-kicker">' . e( t( 'secLaterTitle' ) ) . '</p>' : '' ) . "<ul class=\"cmx-list $cls\">" . implode( '', array_map( static fn( $x ) => '<li>' . e( $x ) . '</li>', t( $k ) ) ) . '</ul>';
			}
			$rows = Audit::admin_logins();
			echo '</section><section class="cmx-card"><h2 class="cmx-h3">' . self::icon( 'clock' ) . e( t( 'loginsTitle' ) ) . '</h2><p class="cmx-quiet">' . e( t( 'loginsLead' ) ) . '</p><dl class="cmx-facts">';
			foreach ( $rows as $r ) {
				$at = ( new \DateTimeImmutable( $r->at, new \DateTimeZone( 'UTC' ) ) )->setTimezone( Dates::tz() );
				echo '<div><dt>' . e( fmt( $at->format( 'Y-m-d' ) ) . $at->format( ', H:i' ) ) . '</dt><dd>' . e( $r->actor ) . '</dd></div>';
			}
			echo '</dl>' . ( $rows ? '' : '<p class="cmx-quiet">' . e( t( 'loginsNone' ) ) . '</p>' ) . '</section></div>';
		} );
	}
	/** Preview of all six emails, built by the same function that sends them. */
	private static function mails(): void {
		$sample = (object) [ 'id' => 0, 'role' => 'client', 'name' => 'Clara Weiß', 'end_date' => Dates::add( Dates::today(), 5 ), 'delete_on' => null ];
		$names  = [ 'invite' => 'mailInvite', 'new' => 'mailToYou', 'reply' => 'mailReply', 'reminder' => 'mailReminder', 'ended' => 'mailEnded', 'forgot' => 'mailForgot' ];
		echo '<section class="cmx-card"><h2 class="cmx-h3">' . self::icon( 'mail' ) . e( t( 'mailsAll' ) ) . '</h2><p class="cmx-quiet">' . e( t( 'mailsLead' ) ) . '</p>';
		foreach ( $names as $type => $label ) {
			$m = Mail::build( $type, $sample, Text::$lang );
			echo '<details class="cmx-entry"><summary><span class="cmx-date">' . e( t( $label ) ) . '</span><span class="cmx-quiet"></span>' . self::icon( 'next', 15 ) . '</summary><div class="cmx-mail"><p class="cmx-mail-subj"><span>' . e( t( 'mailSubject' ) ) . ':</span> ' . e( $m['subject'] ) . '</p><p>' . e( $m['hello'] ) . '</p>' . implode( '', array_map( static fn( $b ) => '<p>' . e( $b ) . '</p>', $m['body'] ) ) . ( $m['button'] ? '<p>' . self::pill( 'dark', $m['button'][0] ) . '</p>' : '' ) . ( $m['sign'] ? '<p class="cmx-sign script">Alina</p>' : '' ) . '<p class="cmx-quiet">A.R. ASCENDANCY · ' . e( Mail::from() ) . '</p></div></details>';
		}
		echo '</section>';
	}

	/* ════ PDF: the browser makes it from this page ════ */

	public static function print_history( object $c, string $back ): void {
		$list = Reflections::of( (int) $c->id );
		usort( $list, static fn( $a, $b ) => $a->id <=> $b->id );
		self::head( t( 'printTitle' ) . ' ' . $c->name );
		echo '<div class="cmx v1"><div class="cmx-printbar"><a class="cmx-btn is-line" href="' . e( $back ) . '">' . self::icon( 'back', 15 ) . e( t( 'back' ) ) . '</a><span class="cmx-quiet">' . e( t( 'printToast' ) ) . '</span><button type="button" class="cmx-btn" data-print>' . self::icon( 'download', 15 ) . e( t( 'download' ) ) . '</button></div>'
			. '<div class="cmx-print"><header class="cmx-print-head"><img src="' . self::asset( 'logo/lockup-original@2x.png' ) . '" alt="" width="1000" height="1000" class="cmx-print-logo"><div><p class="cmx-print-kicker">' . e( t( 'printTitle' ) ) . '</p><h1>' . e( $c->name ) . '</h1><p>' . e( t( 'programme' ) . ": $c->programme · " . t( 'printRange', fmt( $c->start_date ), fmt( $c->end_date ) ) ) . '</p><p class="cmx-print-made">' . e( t( 'printMade', fmt( Dates::today() ) ) ) . '</p></div></header>';
		foreach ( $list as $e ) {
			echo '<section class="cmx-print-entry"><h2>' . e( t( 'reflectionOf', fmt( $e->date ) ) ) . '</h2>';
			foreach ( $e->msgs as $m ) {
				echo '<div class="cmx-print-msg' . ( 'a' === $m->from ? ' is-alina' : '' ) . '"><p class="cmx-print-who">' . e( ( 'a' === $m->from ? t( 'replyFromAlina' ) : first_name( $c->name ) ) . ' · ' . fmt( $m->date ) ) . '</p><p class="cmx-print-text">' . e( $m->text ) . '</p></div>';
			}
			echo '</section>';
		}
		echo ( $list ? '' : '<p>' . e( t( 'noEntries' ) ) . '</p>' ) . '<footer class="cmx-print-foot">' . e( t( 'footer' ) ) . '</footer></div></div></body></html>';
	}
}
