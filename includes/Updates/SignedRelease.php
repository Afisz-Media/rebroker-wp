<?php
/**
 * Podpisane metadane aktualizacji Rebrokera.
 *
 * @package Rebroker
 */

declare(strict_types=1);

namespace Rebroker\Updates;

final class SignedRelease {
	public const MAX_BYTES = 131072;

	/**
	 * Verify the exact manifest bytes before reading any fields from them.
	 * The trust anchor comes from the installed plugin, never from the server.
	 */
	public static function verify( string $envelope, string $repository ): ?array {
		if ( ! extension_loaded( 'sodium' ) || ! function_exists( 'sodium_crypto_sign_verify_detached' )
			|| strlen( $envelope ) > self::MAX_BYTES || ! is_readable( __DIR__ . '/release.pub' ) ) {
			return null;
		}

		$packet = json_decode( $envelope, true, 4 );
		if ( ! is_string( $packet['manifest'] ?? null ) || ! is_string( $packet['signature'] ?? null ) ) {
			return null;
		}

		$key       = base64_decode( trim( (string) file_get_contents( __DIR__ . '/release.pub' ) ), true );
		$signature = base64_decode( $packet['signature'], true );
		if ( false === $key || strlen( $key ) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
			|| false === $signature || strlen( $signature ) !== SODIUM_CRYPTO_SIGN_BYTES
			|| base64_encode( $signature ) !== $packet['signature']
			|| ! sodium_crypto_sign_verify_detached( $signature, $packet['manifest'], $key ) ) {
			return null;
		}

		$data = json_decode( $packet['manifest'], true, 4 );
		if ( ! is_array( $data ) || ( $data['repository'] ?? '' ) !== $repository
			|| ! is_string( $data['version'] ?? null ) || ! preg_match( '/^\d+\.\d+\.\d+$/D', $data['version'] )
			|| ! is_string( $data['sha256'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $data['sha256'] )
			|| ! is_string( $data['requires'] ?? null ) || ! preg_match( '/^\d+\.\d+(?:\.\d+)?$/D', $data['requires'] )
			|| ! is_string( $data['requires_php'] ?? null ) || ! preg_match( '/^\d+\.\d+(?:\.\d+)?$/D', $data['requires_php'] )
			|| ! is_string( $data['changelog'] ?? null ) ) {
			return null;
		}

		return $data;
	}
}
