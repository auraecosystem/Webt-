<?php

class ETM_eTranslation_Utils {

	private function __construct() {}

	public static function encrypt_password( $plaintext ) {
		$parsedUrl = parse_url( get_site_url() );
		$method    = 'AES-256-CBC';
		$key       = hash( 'sha256', $parsedUrl['host'], true );
		$iv        = openssl_random_pseudo_bytes( 16 );

		$ciphertext = openssl_encrypt( $plaintext, $method, $key, OPENSSL_RAW_DATA, $iv );
		$hash       = hash_hmac( 'sha256', $ciphertext . $iv, $key, true );

		return base64_encode( $iv . $hash . $ciphertext );
	}

	public static function decrypt_password( $base64cipher ) {
		$parsedUrl        = parse_url( get_site_url() );
		$method           = 'AES-256-CBC';
		$ivHashCiphertext = base64_decode( $base64cipher );
		$iv               = substr( $ivHashCiphertext, 0, 16 );
		$hash             = substr( $ivHashCiphertext, 16, 32 );
		$ciphertext       = substr( $ivHashCiphertext, 48 );
		$key              = hash( 'sha256', $parsedUrl['host'], true );

		if ( ! hash_equals( hash_hmac( 'sha256', $ciphertext . $iv, $key, true ), $hash ) ) {
			return null;
		}

		return openssl_decrypt( $ciphertext, $method, $key, OPENSSL_RAW_DATA, $iv );
	}
}
