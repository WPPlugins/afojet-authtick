<?php
/**
 * Base class for a WhatsApp provider (the service that delivers the authentication template).
 *
 * Add a provider with the `authtick_whatsapp_providers` filter:
 *   add_filter( 'authtick_whatsapp_providers', fn( $p ) => $p + array( 'mine' => new My_Provider() ) );
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class AuthTick_Provider {

	/** Short id saved in the settings, e.g. "meta". */
	abstract public function id();

	/** Name shown in the admin. */
	abstract public function label();

	/** One line under the name in the provider picker. */
	public function description() {
		return '';
	}

	/**
	 * Options this provider stores: [ option => [ default, sanitize type ] ].
	 * Types: text, secret, lang, graph_version, bool, url.
	 */
	abstract public function options();

	/**
	 * Admin fields: list of [ option, label, help, type (text|secret|toggle|url), attrs ].
	 */
	abstract public function fields();

	/** Are the required settings filled in? */
	abstract public function is_configured();

	/**
	 * Send a one-time code.
	 *
	 * @param string $phone        Digits with country code, no plus.
	 * @param string $code         The code.
	 * @param string $raw_response Filled with the provider's raw answer (for the Send Test tab).
	 * @return true|WP_Error On failure the error data has 'reason' (provider's message).
	 */
	abstract public function send( $phone, $code, &$raw_response = null );

	/**
	 * Optional setup guides shown in the sidebar of the Connect tab while this provider is chosen.
	 *
	 * @return array|null One guide or a list of guides: array{title:string,icon?:string,steps:string[],preview?:array,tips?:string[],link?:array}.
	 */
	public function guide() {
		return null;
	}

	/** Optional HTML shown above the fields (setup hints, links). */
	public function intro() {
		return '';
	}

	/**
	 * POST JSON and turn the answer into true / WP_Error.
	 *
	 * @param callable $reason fn( array $decoded, int $status ) : string  Error text from the provider's answer.
	 */
	protected function post_json( $url, array $headers, array $payload, &$raw_response, callable $reason ) {
		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 20,
				'headers' => array_merge( array( 'Content-Type' => 'application/json' ), $headers ),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			$raw_response = $response->get_error_message();
			return new WP_Error( 'send_failed', __( 'We could not send the code right now. Please try again.', 'afojet-authtick' ), array( 'reason' => $response->get_error_message() ) );
		}

		$status       = (int) wp_remote_retrieve_response_code( $response );
		$body         = wp_remote_retrieve_body( $response );
		$raw_response = $body;
		$decoded      = json_decode( $body, true );

		if ( $status < 200 || $status > 299 ) {
			$text = call_user_func( $reason, is_array( $decoded ) ? $decoded : array(), $status );
			return new WP_Error( 'send_failed', __( 'We could not send the code right now. Please try again.', 'afojet-authtick' ), array( 'reason' => $text ? $text : 'HTTP ' . $status ) );
		}
		return true;
	}
}
