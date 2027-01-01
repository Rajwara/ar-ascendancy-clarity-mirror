<?php
/* One page in the WordPress administration (Tools > Clarity Mirror): setup check and Alina's access.
   It shows no client, no reflection and no reply. */
namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

final class Admin {
	public static function hooks(): void {
		add_action( 'admin_menu', static fn() => add_management_page( 'Clarity Mirror', 'Clarity Mirror', 'manage_options', 'clarity-mirror', [ self::class, 'page' ] ) );
		add_action( 'admin_post_clarity_mirror', [ self::class, 'act' ] );
	}
	private static function checks(): array {
		$job = Crypto::ready() ? Settings::get( 'last_job' ) : null;
		return [
			'Encryption key set, valid and the one the data was written with' => Crypto::ready(),
			'HTTPS'                                                          => str_starts_with( home_url(), 'https://' ) && is_ssl(),
			'Mail server (CLARITY_MIRROR_SMTP_…)'                            => defined( 'CLARITY_MIRROR_SMTP_HOST' ),
			'Daily job ran in the last 26 hours'                             => $job && strtotime( $job['at'] . ' UTC' ) > time() - 26 * HOUR_IN_SECONDS && ! $job['errors'],
			'Alina has an access'                                            => (bool) Accounts::alina(),
			'Alina\'s two-step verification is set up'                       => (bool) ( Accounts::alina()->totp_secret ?? null ),
			'Test sign-in without code is off (CLARITY_MIRROR_TEST_LOGIN)'    => ! ( defined( 'CLARITY_MIRROR_TEST_LOGIN' ) && CLARITY_MIRROR_TEST_LOGIN ),
			'Recovery mode is off'                                           => ! ( defined( 'CLARITY_MIRROR_RECOVERY' ) && CLARITY_MIRROR_RECOVERY ),
			'File editor off (DISALLOW_FILE_EDIT)'                           => defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT,
			'Error display off'                                              => ! ( defined( 'WP_DEBUG' ) && WP_DEBUG && ( ! defined( 'WP_DEBUG_DISPLAY' ) || WP_DEBUG_DISPLAY ) ),
		];
	}
	private static function button( string $what, string $label, string $fields = '' ): string {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'clarity_mirror', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="clarity_mirror"><input type="hidden" name="what" value="' . $what . "\">$fields<p><button class=\"button button-primary\">" . e( $label ) . '</button></p></form>';
	}
	/** Clients are never created here in WordPress, so this page says where. */
	private static function how(): void {
		$studio = url( 'studio' );
		$client = url( 'login' );
		echo '<h2>Where everything happens</h2><p>Not here in WordPress, but on these two pages:</p><p><a class="button button-primary" href="' . esc_url( $studio ) . '" target="_blank" rel="noopener">Open Alina\'s studio</a> <a class="button" href="' . esc_url( $client ) . '" target="_blank" rel="noopener">Open the client sign-in</a></p>'
			. '<ol style="max-width:720px"><li><strong>Invite a client:</strong> in the studio, <em>Neue Klientin</em> (New client). Enter name, email and programme, then send the invitation.</li>'
			. '<li><strong>The client signs in:</strong> she opens the link in her email, sets her password and gives her consent. Later she always uses <code>' . esc_html( $client ) . '</code></li>'
			. '<li><strong>The client writes:</strong> <em>Neue Reflexion</em> (New reflection), then <em>Senden</em> (Send).</li>'
			. '<li><strong>Alina replies:</strong> the reflection waits in her studio under <em>Übersicht</em> (Overview). The client gets an email that a reply is there.</li></ol>'
			. '<p>To try both sides on one computer, use two different browsers. One browser holds only one sign-in.</p>';
	}
	public static function page(): void {
		echo '<div class="wrap"><h1>Clarity Mirror</h1>';
		if ( isset( $_GET['done'] ) ) {
			echo '<div class="notice notice-info"><p>' . ( '1' === $_GET['done'] ? 'Done.' : 'That did not work. Check the mail server settings and the entries.' ) . '</p></div>';
		}
		echo '<table class="widefat striped" style="max-width:720px"><tbody>';
		foreach ( self::checks() as $label => $ok ) {
			echo '<tr><td>' . ( $ok ? '✓' : '✗' ) . '</td><td>' . e( $label ) . '</td></tr>';
		}
		echo '</tbody></table>';
		$a = Accounts::alina();
		if ( ! Crypto::ready() ) {
			echo '<p>Set the encryption key first. A new one, made just now for you: <code>' . base64_encode( random_bytes( 32 ) ) . '</code></p><p><code>define( \'CLARITY_MIRROR_KEY\', \'…\' );</code> in wp-config.php. Keep a second copy in a safe place: without it all texts are lost.</p>';
		} elseif ( ! $a ) {
			echo '<h2>Create Alina\'s access</h2><p>She gets an email and sets her own password.</p>' . self::button( 'alina', 'Create and invite', '<p><label>Name <input name="name" value="Alina Rogall" required></label></p><p><label>Email <input name="email" type="email" value="office@ar-ascendancy.com" required></label></p>' );
		} else {
			if ( 'active' === $a->status ) {
				self::how();
			}
			echo '<h2>Alina\'s access</h2>';
			if ( 'invited' !== $a->status ) {
				echo '<p>Active: <strong>' . e( $a->email ) . '</strong></p>';
			} else {
				echo '<p>The last invitation went to <strong>' . e( $a->email ) . '</strong>. A new one goes to the address below, and the link in the old one stops working.</p>'
					. self::button( 'invite', 'Send invitation again', '<p><label>Email <input name="email" type="email" size="36" value="' . e( $a->email ) . '" required></label></p>' );
			}
			if ( defined( 'CLARITY_MIRROR_RECOVERY' ) && CLARITY_MIRROR_RECOVERY && $a->totp_secret ) {
				echo '<p>Recovery mode is on. Only do this together with her.</p>' . self::button( 'two-off', 'Reset her two-step verification' );
			}
		}
		echo '</div>';
	}
	public static function act(): void {
		check_admin_referer( 'clarity_mirror' );
		if ( ! current_user_can( 'manage_options' ) || ! Crypto::ready() ) {
			wp_die( 'Not allowed.', '', 403 );
		}
		$a    = Accounts::alina();
		$who  = wp_get_current_user()->user_login;
		$done = false;
		switch ( $_POST['what'] ?? '' ) {
			case 'alina':
				$email = Accounts::norm( (string) wp_unslash( $_POST['email'] ?? '' ) );
				$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
				if ( ! $a && $name && is_email( $email ) && ! Accounts::by_email( $email ) ) {
					$id   = Accounts::create( [ 'role' => 'alina', 'email' => $email, 'name' => $name ] );
					$done = $id && Mail::invite( Accounts::find( $id ) );
					Audit::log( $who, 'alina-created', $id );
				}
				break;
			case 'invite':
				// Until she has set her password, a wrong address can still be corrected here.
				$email = Accounts::norm( (string) wp_unslash( $_POST['email'] ?? '' ) );
				$other = Accounts::by_email( $email );
				if ( $a && 'invited' === $a->status && is_email( $email ) && ( ! $other || $other->id === $a->id ) ) {
					if ( $email !== $a->email ) {
						Accounts::update( (int) $a->id, [ 'email' => $email ] );
						Audit::log( $who, 'alina-email-changed', (int) $a->id );
					}
					$done = Mail::invite( Accounts::find( (int) $a->id ) );
				}
				break;
			case 'two-off':
				if ( $a && defined( 'CLARITY_MIRROR_RECOVERY' ) && CLARITY_MIRROR_RECOVERY ) {
					Totp::off( (int) $a->id );
					Session::drop_all( (int) $a->id );
					Audit::log( $who, 'two-step-reset', (int) $a->id );
					$done = true;
				}
		}
		wp_safe_redirect( admin_url( 'tools.php?page=clarity-mirror&done=' . ( $done ? '1' : '0' ) ) );
		exit;
	}
}
