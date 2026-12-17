<?php
/**
 * Meta WhatsApp Cloud API (graph.facebook.com), with the store's own WhatsApp Business account.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuthTick_Provider_Meta extends AuthTick_Provider {

	public function id() {
		return 'meta';
	}

	public function label() {
		return __( 'Meta WhatsApp Cloud API', 'afojet-authtick' );
	}

	public function description() {
		return __( 'Your own app and number in Meta for Developers. Free API, Meta bills per message.', 'afojet-authtick' );
	}

	public function options() {
		return array(
			'afojet_whatsapp_number_id'     => array( '', 'text' ),
			'afojet_whatsapp_api_token'     => array( '', 'secret' ),
			'afojet_whatsapp_template_name' => array( '', 'text' ),
			'afojet_whatsapp_template_lang' => array( 'en_US', 'lang' ),
			'afojet_whatsapp_graph_version' => array( 'v23.0', 'graph_version' ),
			'afojet_whatsapp_button_param'  => array( 1, 'bool' ),
		);
	}

	public function intro() {
		return __( 'Copy these from Meta for Developers → your app → WhatsApp → API Setup. The Docs tab has a step-by-step guide.', 'afojet-authtick' );
	}

	public function fields() {
		return array(
			array( 'afojet_whatsapp_number_id', __( 'Phone number ID', 'afojet-authtick' ), __( 'A long number, not your phone number.', 'afojet-authtick' ), 'text', 'autocomplete="off" placeholder="1234567890123456"' ),
			array( 'afojet_whatsapp_api_token', __( 'Permanent access token', 'afojet-authtick' ), __( 'Stored on your server only. Leave as is to keep the saved token.', 'afojet-authtick' ), 'secret', 'autocomplete="off" spellcheck="false" placeholder="EAAG…"' ),
			array( 'afojet_whatsapp_template_name', __( 'Authentication template name', 'afojet-authtick' ), __( 'The approved template, e.g. login_otp.', 'afojet-authtick' ), 'text', 'placeholder="login_otp"' ),
			array( 'afojet_whatsapp_template_lang', __( 'Template language code', 'afojet-authtick' ), __( 'Must match the template, e.g. en_US, en, hi, ar.', 'afojet-authtick' ), 'text', 'placeholder="en_US"' ),
			array( 'afojet_whatsapp_graph_version', __( 'Graph API version', 'afojet-authtick' ), __( 'Change only if Meta retires this version.', 'afojet-authtick' ), 'text', 'placeholder="v23.0"' ),
			array( 'afojet_whatsapp_button_param', __( 'Template has a "Copy code" button', 'afojet-authtick' ), __( 'On for Meta authentication templates (default). Turn off for plain text templates without buttons.', 'afojet-authtick' ), 'toggle', '' ),
		);
	}

	public function is_configured() {
		return AuthTick_Settings::get( 'afojet_whatsapp_number_id' ) && AuthTick_Settings::get( 'afojet_whatsapp_api_token' ) && AuthTick_Settings::get( 'afojet_whatsapp_template_name' );
	}

	public function send( $phone, $code, &$raw_response = null ) {
		$components = array(
			array(
				'type'       => 'body',
				'parameters' => array( array( 'type' => 'text', 'text' => $code ) ),
			),
		);
		// Authentication templates with a "Copy code" / one-tap button need the code as a URL button parameter.
		if ( AuthTick_Settings::enabled( 'afojet_whatsapp_button_param' ) ) {
			$components[] = array(
				'type'       => 'button',
				'sub_type'   => 'url',
				'index'      => '0',
				'parameters' => array( array( 'type' => 'text', 'text' => $code ) ),
			);
		}

		$payload = apply_filters(
			'authtick_meta_payload',
			array(
				'messaging_product' => 'whatsapp',
				'to'                => $phone,
				'type'              => 'template',
				'template'          => array(
					'name'       => AuthTick_Settings::get( 'afojet_whatsapp_template_name' ),
					'language'   => array( 'code' => AuthTick_Settings::get( 'afojet_whatsapp_template_lang' ) ),
					'components' => $components,
				),
			),
			$phone,
			$code
		);

		$url = 'https://graph.facebook.com/' . rawurlencode( AuthTick_Settings::get( 'afojet_whatsapp_graph_version' ) ) . '/' . rawurlencode( AuthTick_Settings::get( 'afojet_whatsapp_number_id' ) ) . '/messages';

		return $this->post_json(
			$url,
			array( 'Authorization' => 'Bearer ' . AuthTick_Settings::get( 'afojet_whatsapp_api_token' ) ),
			$payload,
			$raw_response,
			function ( $decoded ) {
				return isset( $decoded['error']['message'] ) ? $decoded['error']['message'] : '';
			}
		);
	}
}
