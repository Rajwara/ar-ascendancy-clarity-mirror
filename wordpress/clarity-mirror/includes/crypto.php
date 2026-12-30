<?php
/* Encryption at rest (scope, phase 1). The key lives in wp-config.php, the environment or a file
   outside the web root, never in the database. Every stored value starts with its scheme ("s1:"),
   so an end-to-end scheme can be added next to it later (phase 2) without converting twice. */
namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

final class Crypto {
	private const SCHEME = 's1:';
	private static ?string $key = null;

	public static function ready(): bool {
		return null !== self::load() && self::key_matches();
	}
	private static function load(): ?string {
		if ( null !== self::$key ) {
			return self::$key;
		}
		$raw = '';
		if ( defined( 'CLARITY_MIRROR_KEY' ) ) {
			$raw = (string) CLARITY_MIRROR_KEY;
		} elseif ( defined( 'CLARITY_MIRROR_KEY_FILE' ) && is_readable( CLARITY_MIRROR_KEY_FILE ) ) {
			$raw = (string) file_get_contents( CLARITY_MIRROR_KEY_FILE );
		} elseif ( getenv( 'CLARITY_MIRROR_KEY' ) ) {
			$raw = (string) getenv( 'CLARITY_MIRROR_KEY' );
		}
		$bin = base64_decode( trim( $raw ), true );
		if ( ! function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) || false === $bin || 32 !== strlen( $bin ) ) {
			return null;
		}
		return self::$key = $bin;
	}
	/** Refuses to work with a different key than the one the data was written with. */
	private static function key_matches(): bool {
		$print = self::mac( 'fingerprint' );
		$known = get_option( 'clarity_mirror_key_print' );
		if ( ! $known ) {
			update_option( 'clarity_mirror_key_print', $print, false );
			return true;
		}
		return hash_equals( $known, $print );
	}
	private static function sub( string $purpose ): string {
		$key = self::load();
		if ( null === $key ) {
			throw new \RuntimeException( 'Clarity Mirror: encryption key missing or invalid.' );
		}
		return hash_hkdf( 'sha256', $key, 32, "clarity-mirror:$purpose" );
	}
	public static function mac( string $value ): string {
		return hash_hmac( 'sha256', $value, self::sub( 'mac' ) );
	}
	/** $context binds the text to its owner: a row copied to another client cannot be decrypted. */
	public static function encrypt( string $plain, string $context ): string {
		$nonce = random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
		$box   = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( $plain, $context, $nonce, self::sub( 'text' ) );
		return self::SCHEME . base64_encode( $nonce . $box );
	}
	public static function decrypt( string $stored, string $context ): string {
		$bin = str_starts_with( $stored, self::SCHEME ) ? base64_decode( substr( $stored, 3 ), true ) : false;
		$n   = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
		$out = false !== $bin && strlen( $bin ) > $n
			? sodium_crypto_aead_xchacha20poly1305_ietf_decrypt( substr( $bin, $n ), $context, substr( $bin, 0, $n ), self::sub( 'text' ) )
			: false;
		if ( false === $out ) {
			throw new \RuntimeException( 'Clarity Mirror: a stored text could not be decrypted.' );
		}
		return $out;
	}
}
