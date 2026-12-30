<?php
/* The six emails. None of the functions here ever receives the text of a reflection or reply. */
namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

final class Mail {
	public const TYPES = [ 'invite', 'new', 'reply', 'reminder', 'ended', 'forgot' ];

	public static function hooks(): void {
		add_action( 'phpmailer_init', [ self::class, 'smtp' ] );
	}
	/** SMTP access comes from wp-config.php, not from the database. */
	public static function smtp( $m ): void {
		if ( ! defined( 'CLARITY_MIRROR_SMTP_HOST' ) ) {
			return;
		}
		$m->isSMTP();
		$m->Host       = CLARITY_MIRROR_SMTP_HOST;
		$m->Port       = defined( 'CLARITY_MIRROR_SMTP_PORT' ) ? (int) CLARITY_MIRROR_SMTP_PORT : 587;
		$m->SMTPAuth   = defined( 'CLARITY_MIRROR_SMTP_USER' );
		$m->SMTPSecure = 465 === $m->Port ? 'ssl' : ( $m->SMTPAuth ? 'tls' : '' );
		$m->Timeout    = 15;
		if ( $m->SMTPAuth ) {
			$m->Username = CLARITY_MIRROR_SMTP_USER;
			$m->Password = defined( 'CLARITY_MIRROR_SMTP_PASS' ) ? CLARITY_MIRROR_SMTP_PASS : '';
		}
	}
	public static function from(): string {
		return defined( 'CLARITY_MIRROR_MAIL_FROM' ) ? CLARITY_MIRROR_MAIL_FROM : 'office@ar-ascendancy.com';
	}
	/**
	 * Subject, greeting, paragraphs and button of one email.
	 * $client is the client the email is about; $link replaces the default link.
	 */
	public static function build( string $type, object $client, string $lang, string $link = '' ): array {
		$t    = static fn( string $k, ...$a ) => Text::get( $k, $a, $lang );
		$end  = $client->end_date ?: Dates::today();
		$left = max( 1, Dates::between( Dates::today(), $end ) );
		$hi   = $t( 'hi', first_name( $client->name ) );
		$in   = [ $t( 'mBtnSignIn' ), url() ];
		$pw   = [ $t( 'mBtnPassword' ), $link ?: url( 'set-password' ) ];
		[ $subject, $hello, $body, $button ] = match ( $type ) {
			'invite'   => [ $t( 'mInviteS' ), $hi, [ $t( 'mInviteB' ) ], $pw ],
			'new'      => [ $t( 'mNewS' ), $t( 'helloAlina' ), [ $t( 'mNewB', $client->name ) ], [ $t( 'mBtnSignIn' ), url( 'studio' ) ] ],
			'reply'    => [ $t( 'mReplyS' ), $hi, [ $t( 'mReplyB' ) ], $in ],
			// Her subject says "5 days"; if the job had to catch up, it shows the days really left.
			'reminder' => [ str_replace( $t( 'daysLeft', 5 ), $t( 'daysLeft', $left ), $t( 'mRemS' ) ), $hi, [ $t( 'mRemB', Dates::fmt( $end, 'long', $lang ) ) ], $in ],
			'ended'    => [ $t( 'mEndS' ), $hi, [ $t( 'mEndB', Dates::fmt( Accounts::delete_on( (object) [ 'delete_on' => $client->delete_on ?? null, 'end_date' => $end ] ), 'long', $lang ) ) ], null ],
			'forgot'   => [ $t( 'mForgotS' ), $hi, [ $t( 'mForgotB' ) ], $pw ],
		};
		if ( 'invite' === $type && 'required' === Settings::get( 'client_2fa' ) && 'client' === $client->role ) {
			$body[] = $t( 'mInvite2fa' );
		}
		return compact( 'subject', 'hello', 'body', 'button' ) + [ 'sign' => 'new' !== $type ];
	}
	/** $about: the client; $to: the recipient (Alina for "new", otherwise the client herself). */
	public static function send( string $type, object $about, ?object $to = null, string $link = '' ): bool {
		$to ??= $about;
		$m    = self::build( $type, $about, $to->lang, $link );
		$foot = 'A.R. ASCENDANCY · ' . self::from();
		$p    = 'style="margin:0 0 18px;font:16px/1.65 Helvetica,Arial,sans-serif;color:#4A3434"';
		$html = '<!doctype html><html lang="' . $to->lang . '"><body style="margin:0;background:#EFE6DF;padding:32px 14px"><table role="presentation" align="center" width="100%" style="max-width:560px;margin:0 auto;background:#fbf8f4;border-radius:22px"><tr><td style="padding:38px 34px">'
			. '<p style="margin:0 0 26px;font:12px Helvetica,Arial,sans-serif;letter-spacing:3px;color:#6e5a5a">CLARITY MIRROR</p>'
			. "<p $p>" . e( $m['hello'] ) . '</p>';
		$text = $m['hello'] . "\n\n";
		foreach ( $m['body'] as $b ) {
			$html .= "<p $p>" . e( $b ) . '</p>';
			$text .= "$b\n\n";
		}
		if ( $m['button'] ) {
			$html .= '<p style="margin:26px 0"><a href="' . e( $m['button'][1] ) . '" style="display:inline-block;background:#4A3434;color:#f8f2ec;text-decoration:none;font:600 15px Helvetica,Arial,sans-serif;padding:13px 24px;border-radius:999px">' . e( $m['button'][0] ) . '</a></p>';
			$text .= $m['button'][0] . ":\n" . $m['button'][1] . "\n\n";
		}
		if ( $m['sign'] ) {
			$html .= '<p style="margin:22px 0 6px;font:italic 30px \'Pinyon Script\',\'Snell Roundhand\',Georgia,serif;color:#7C4242">Alina</p>';
			$text .= "Alina\n";
		}
		$html .= '<p style="margin:0;font:12px Helvetica,Arial,sans-serif;color:#6e5a5a">' . e( $foot ) . '</p></td></tr></table></body></html>';
		$text .= $foot;

		$alt  = static function ( $mailer ) use ( $text ) { $mailer->AltBody = $text; };
		$from = static fn() => self::from();
		$name = static fn() => 'Alina Rogall | A.R. ASCENDANCY';
		add_action( 'phpmailer_init', $alt, 20 );
		add_filter( 'wp_mail_from', $from, 99 );
		add_filter( 'wp_mail_from_name', $name, 99 );
		$ok = wp_mail( $to->email, $m['subject'], $html, [ 'Content-Type: text/html; charset=UTF-8' ] );
		remove_action( 'phpmailer_init', $alt, 20 );
		remove_filter( 'wp_mail_from', $from, 99 );
		remove_filter( 'wp_mail_from_name', $name, 99 );
		if ( ! $ok ) {
			Audit::log( 'system', "mail-failed-$type", (int) $about->id );
		}
		return $ok;
	}
	public static function invite( object $a ): bool {
		Accounts::update( (int) $a->id, [ 'invited_at' => Dates::now_utc() ] );
		return self::send( 'invite', $a, null, Link::create( (int) $a->id, 72 * HOUR_IN_SECONDS ) );
	}
}
