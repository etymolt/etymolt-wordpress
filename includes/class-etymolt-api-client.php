<?php
/**
 * Thin wp_remote_post wrapper for the Etymolt API.
 *
 * Provides:
 *   - Bearer-token auth from the wp_options-stored API key
 *   - 10 second timeout per attempt
 *   - Up to 3 total attempts with exponential backoff (0.5s, 1s) on transient errors
 *   - Structured WP_Error returns
 *
 * @package Etymolt_Brand_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Etymolt_API_Client
 */
class Etymolt_API_Client {

	/**
	 * Number of attempts.
	 */
	const MAX_ATTEMPTS = 3;

	/**
	 * Timeout for a single request in seconds.
	 */
	const TIMEOUT_SECONDS = 10;

	/**
	 * API key (server-side only).
	 *
	 * @var string
	 */
	protected $api_key;

	/**
	 * API base URL, override for testing.
	 *
	 * @var string
	 */
	protected $base_url;

	/**
	 * Constructor.
	 *
	 * @param string $api_key  Bearer API key.
	 * @param string $base_url Optional base URL override.
	 */
	public function __construct( $api_key, $base_url = '' ) {
		$this->api_key  = (string) $api_key;
		$this->base_url = '' !== $base_url ? $base_url : ETYMOLT_BC_API_BASE;
	}

	/**
	 * POST /v1/verify with the given payload.
	 *
	 * @param array $payload {name, goods?, nice_classes?}.
	 * @return array|WP_Error Decoded JSON body on success, WP_Error otherwise.
	 */
	public function verify( array $payload ) {
		$url = trailingslashit( $this->base_url ) . 'v1/verify';

		$body = wp_json_encode( $payload );
		if ( false === $body ) {
			return new WP_Error(
				'etymolt_encode_failed',
				__( 'Could not encode request body.', 'etymolt-brand-check' )
			);
		}

		$args = array(
			'timeout'     => self::TIMEOUT_SECONDS,
			'redirection' => 2,
			'httpversion' => '1.1',
			'sslverify'   => true,
			'headers'     => array(
				'Authorization' => 'Bearer ' . $this->api_key,
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
				'User-Agent'    => 'etymolt-wordpress/' . ETYMOLT_BC_VERSION . '; +https://www.etymolt.com',
			),
			'body'        => $body,
		);

		$last_error = null;

		for ( $attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++ ) {
			$response = wp_remote_post( $url, $args );

			if ( is_wp_error( $response ) ) {
				$last_error = $response;
				// Retry only on transport errors.
				if ( $attempt < self::MAX_ATTEMPTS ) {
					usleep( $this->backoff_us( $attempt ) );
					continue;
				}
				break;
			}

			$code    = (int) wp_remote_retrieve_response_code( $response );
			$raw     = (string) wp_remote_retrieve_body( $response );
			$decoded = json_decode( $raw, true );

			if ( $code >= 200 && $code < 300 ) {
				if ( ! is_array( $decoded ) ) {
					return new WP_Error(
						'etymolt_bad_json',
						__( 'Etymolt API returned invalid JSON.', 'etymolt-brand-check' )
					);
				}
				return $decoded;
			}

			// 4xx auth/client errors: do not retry.
			if ( $code >= 400 && $code < 500 ) {
				$message = $this->extract_error_message( $decoded, $code );
				return new WP_Error( 'etymolt_http_' . $code, $message, array( 'status' => $code ) );
			}

			// 5xx or unknown: retry.
			$last_error = new WP_Error(
				'etymolt_http_' . $code,
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'Etymolt API returned HTTP %d.', 'etymolt-brand-check' ),
					$code
				),
				array( 'status' => $code )
			);
			if ( $attempt < self::MAX_ATTEMPTS ) {
				usleep( $this->backoff_us( $attempt ) );
				continue;
			}
		}

		if ( $last_error instanceof WP_Error ) {
			return $last_error;
		}

		return new WP_Error(
			'etymolt_unknown',
			__( 'Etymolt API request failed for an unknown reason.', 'etymolt-brand-check' )
		);
	}

	/**
	 * Backoff in microseconds for the given (1-indexed) attempt number.
	 *
	 * @param int $attempt Attempt number that just failed (1..MAX_ATTEMPTS-1).
	 * @return int Microseconds to sleep.
	 */
	protected function backoff_us( $attempt ) {
		// 500ms, 1000ms.
		$ms = 500 * $attempt;
		return (int) ( $ms * 1000 );
	}

	/**
	 * Extract a human-readable error message from a JSON error body.
	 *
	 * @param mixed $decoded Decoded body.
	 * @param int   $code    HTTP status code.
	 * @return string
	 */
	protected function extract_error_message( $decoded, $code ) {
		if ( is_array( $decoded ) ) {
			if ( isset( $decoded['message'] ) && is_string( $decoded['message'] ) ) {
				return $decoded['message'];
			}
			if ( isset( $decoded['error'] ) && is_string( $decoded['error'] ) ) {
				return $decoded['error'];
			}
			if ( isset( $decoded['detail'] ) && is_string( $decoded['detail'] ) ) {
				return $decoded['detail'];
			}
		}
		return sprintf(
			/* translators: %d: HTTP status code */
			__( 'Etymolt API error (HTTP %d).', 'etymolt-brand-check' ),
			$code
		);
	}
}
