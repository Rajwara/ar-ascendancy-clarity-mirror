<?php
/* Dates (always Berlin days, stored in UTC), texts and small output helpers. */
namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

const PROGRAMMES = [ 'Clarity Intensive' => 6, 'Ascent' => 12, 'Ascendancy' => 26 ]; // weeks

final class Dates {
	public static function tz(): \DateTimeZone {
		return new \DateTimeZone( 'Europe/Berlin' );
	}
	public static function today(): string {
		return ( new \DateTimeImmutable( 'now', self::tz() ) )->format( 'Y-m-d' );
	}
	public static function now_utc( int $offset = 0 ): string {
		return gmdate( 'Y-m-d H:i:s', time() + $offset );
	}
	/** Berlin day of a stored UTC time. */
	public static function day( string $utc ): string {
		return ( new \DateTimeImmutable( $utc, new \DateTimeZone( 'UTC' ) ) )->setTimezone( self::tz() )->format( 'Y-m-d' );
	}
	/** UTC time at which a Berlin day begins. */
	public static function day_start_utc( string $day ): string {
		return ( new \DateTimeImmutable( "$day 00:00:00", self::tz() ) )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}
	public static function add( string $day, int $n ): string {
		return ( new \DateTimeImmutable( "$day 12:00:00", new \DateTimeZone( 'UTC' ) ) )->modify( "$n days" )->format( 'Y-m-d' );
	}
	public static function between( string $a, string $b ): int {
		$utc = new \DateTimeZone( 'UTC' );
		return (int) ( new \DateTimeImmutable( $a, $utc ) )->diff( new \DateTimeImmutable( $b, $utc ) )->format( '%r%a' );
	}
	public static function week_start( string $day ): string {
		return self::add( $day, 1 - (int) gmdate( 'N', strtotime( "$day UTC" ) ) );
	}
	public static function valid( string $day ): bool {
		$d = \DateTimeImmutable::createFromFormat( '!Y-m-d', $day );
		return $d && $d->format( 'Y-m-d' ) === $day && $day >= '2020-01-01' && $day <= '2100-01-01';
	}
	/** $form: long (26. Dezember 2026), mid (26. Dezember), short (26. Dez), day (Samstag, 26. Dezember) */
	public static function fmt( string $day, string $form, string $lang ): string {
		$months = [
			'de' => [ 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ],
			'en' => [ 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' ],
		];
		$days = [
			'de' => [ 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag' ],
			'en' => [ 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ],
		];
		$ts    = strtotime( "$day 12:00:00 UTC" );
		$month = $months[ $lang ][ (int) gmdate( 'n', $ts ) - 1 ];
		$mid   = gmdate( 'j', $ts ) . ( 'de' === $lang ? '. ' : ' ' );
		return match ( $form ) {
			'long'  => $mid . $month . gmdate( ' Y', $ts ),
			'short' => $mid . mb_substr( $month, 0, 3 ),
			'day'   => $days[ $lang ][ (int) gmdate( 'N', $ts ) - 1 ] . ( 'de' === $lang ? ', ' : ' ' ) . $mid . $month,
			default => $mid . $month,
		};
	}
}

final class Text {
	private static array $cache = [];
	public static string $lang  = 'de';

	private static function file( string $name ): array {
		return self::$cache[ $name ] ??= require CLARITY_MIRROR_DIR . "languages/$name.php";
	}
	/** Interface text in the current (or given) language; {1}, {2} are replaced by $args. */
	public static function get( string $key, array $args = [], ?string $lang = null ) {
		$lang ??= self::$lang;
		$v = self::file( "ui-$lang" )[ $key ] ?? self::file( 'extra' )[ $key ][ $lang ] ?? $key;
		if ( is_array( $v ) && isset( $v['other'] ) ) {
			$v = 1 === (int) ( $args[0] ?? 0 ) ? $v['one'] : $v['other'];
		}
		if ( ! is_string( $v ) ) {
			return $v;
		}
		$map = [];
		foreach ( array_values( $args ) as $i => $a ) {
			$map[ '{' . ( $i + 1 ) . '}' ] = (string) $a;
		}
		return strtr( $v, $map );
	}
	public static function icons(): array {
		return self::file( 'icons' );
	}
	public static function defaults(): array {
		return self::file( 'defaults' );
	}
}

function t( string $key, ...$args ) {
	return Text::get( $key, $args );
}
function e( $s ): string {
	return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}
function fmt( string $day, string $form = 'long' ): string {
	return Dates::fmt( $day, $form, Text::$lang );
}
function url( string $path = '' ): string {
	return home_url( '/' . ltrim( $path, '/' ) );
}
function first_name( string $name ): string {
	return preg_split( '/\s+/u', trim( $name ) )[0];
}
function initials( string $name ): string {
	$parts = array_slice( preg_split( '/\s+/u', trim( $name ) ), 0, 2 );
	return mb_strtoupper( implode( '', array_map( static fn( $p ) => mb_substr( $p, 0, 1 ), $parts ) ) );
}
/** Cut a text at a word boundary so previews never stop mid-word. */
function excerpt( string $s, int $n = 120 ): string {
	$s = trim( preg_replace( '/\s+/u', ' ', $s ) );
	if ( mb_strlen( $s ) <= $n ) {
		return $s;
	}
	$cut   = mb_substr( $s, 0, $n );
	$space = mb_strrpos( $cut, ' ' );
	return preg_replace( '/[,.;:]$/u', '', mb_substr( $cut, 0, max( false === $space ? 0 : $space, 40 ) ) ) . ' …';
}
