<?php
/**
 * Afojet WhatsApp API (afojet.com). The store connects its WhatsApp number at afojet.com once
 * and pastes an API key here: no Meta developer app, token or phone number ID needed.
 *
 * API: POST https://www.afojet.com/api/v1/whatsapp/messages
 *      Authorization: Bearer <key>
 *      { "to": "919876543210", "template": "login_otp", "language": "en", "code": "123456" }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuthTick_Provider_Afojet extends AuthTick_Provider {

	const SIGNUP_URL = 'https://www.afojet.com/services/whatsapp-api';
	const KEYS_URL   = 'https://www.afojet.com/inbox/developers';
	const DOCS_URL   = 'https://www.afojet.com/docs/whatsapp-api';
	const TEMPLATES_URL = 'https://www.afojet.com/inbox/templates';

	public function id() {
		return 'afojet';
	}

	public function label() {
		return __( 'Afojet WhatsApp API', 'afojet-authtick' );
	}

	public function description() {
		return __( 'Connect your number at afojet.com in a few clicks and paste an API key. No Meta developer app needed.', 'afojet-authtick' );
	}

	/** Endpoint, filterable for testing. */
	public static function endpoint() {
		return (string) apply_filters( 'authtick_afojet_api_url', 'https://www.afojet.com/api/v1/whatsapp/messages' );
	}

	public function options() {
		return array(
			'authtick_afojet_api_key'  => array( '', 'secret' ),
			'authtick_afojet_template' => array( '', 'text' ),
			'authtick_afojet_lang'     => array( 'en', 'lang' ),
		);
	}

	public function intro() {
		return sprintf(
			/* translators: 1: sign-up link, 2: API keys link */
			__( '1. <a href="%1$s" target="_blank" rel="noopener">Create a free Afojet WhatsApp account</a> and connect your number. 2. Create an Authentication template under Templates. 3. Copy an API key from <a href="%2$s" target="_blank" rel="noopener">Developers</a>.', 'afojet-authtick' ),
			esc_url( self::SIGNUP_URL ),
			esc_url( self::KEYS_URL )
		);
	}

	public function guide() {
		$minutes = (int) AuthTick_Settings::get( 'afojet_whatsapp_otp_expiry' );
		$key_guide = array(
			'title' => __( 'API key guide', 'afojet-authtick' ),
			'icon'  => 'admin-network',
			'steps' => array(
				/* translators: %s sign-up link */
				sprintf( __( '<a href="%s" target="_blank" rel="noopener">Create a free Afojet WhatsApp account</a> and connect your WhatsApp Business number (Settings in the left menu).', 'afojet-authtick' ), esc_url( self::SIGNUP_URL ) ),
				/* translators: %s developers link */
				sprintf( __( 'Open <a href="%s" target="_blank" rel="noopener">Developers</a> in the left menu and stay on the <strong>API keys</strong> tab.', 'afojet-authtick' ), esc_url( self::KEYS_URL ) ),
				__( 'Type a key name you will recognise, e.g. <code>My store login</code>, and click <strong>Create key</strong>.', 'afojet-authtick' ),
				__( 'Copy the new key straight away. It starts with <code>afo_wa_</code> and is shown in full only once.', 'afojet-authtick' ),
				__( 'Paste it into <strong>API key</strong> on this page and click <strong>Save changes</strong>.', 'afojet-authtick' ),
				__( 'Create the OTP template (next card), then use <strong>Send Test</strong> to send yourself a code.', 'afojet-authtick' ),
			),
			'tips'  => array(
				__( 'Keep the key secret: AuthTick stores it on your server only and never puts it in a web page.', 'afojet-authtick' ),
				__( 'Make a separate key for each website. If a key leaks, click <strong>Delete</strong> next to it in Developers and create a new one.', 'afojet-authtick' ),
				__( 'Messages are charged to your Afojet wallet. If codes stop arriving, check the wallet balance and Developers → <strong>Request log</strong>.', 'afojet-authtick' ),
			),
			'link'  => array( self::KEYS_URL, __( 'Open Afojet Developers', 'afojet-authtick' ) ),
		);

		$template_guide = array(
			'title'   => __( 'OTP template guide', 'afojet-authtick' ),
			'steps'   => array(
				/* translators: %s templates link */
				sprintf( __( 'In your Afojet account open <a href="%s" target="_blank" rel="noopener">Templates</a>, pick your sending number at the top and click <strong>+ Create Template</strong>.', 'afojet-authtick' ), esc_url( self::TEMPLATES_URL ) ),
				__( 'Category: <strong>Authentication</strong>. Other categories will not accept the code.', 'afojet-authtick' ),
				__( 'Name: lowercase letters, numbers and _ only, e.g. <code>login_otp</code>. Language: <strong>English (en)</strong> or your store\'s language.', 'afojet-authtick' ),
				__( 'Tick <strong>Add security recommendation</strong>.', 'afojet-authtick' ),
				/* translators: %d minutes */
				sprintf( __( 'Tick <strong>Add expiry time</strong> and enter <strong>%d minutes</strong>, the same as AuthTick → Login → "Code valid for".', 'afojet-authtick' ), $minutes ),
				__( 'Copy code button text: <strong>Copy code</strong>. Then click <strong>Submit</strong>.', 'afojet-authtick' ),
				__( 'Wait until it shows <strong>Approved</strong> (usually a few minutes; click <strong>Sync status</strong> to refresh), then type the exact name and language here, save, and use <strong>Send Test</strong>.', 'afojet-authtick' ),
			),
			'preview' => array(
				/* translators: Meta's fixed text of an authentication template */
				'body'   => __( '*123456* is your verification code. For your security, do not share this code.', 'afojet-authtick' ),
				/* translators: %d minutes */
				'footer' => sprintf( _n( 'This code expires in %d minute.', 'This code expires in %d minutes.', $minutes, 'afojet-authtick' ), $minutes ),
				'button' => __( 'Copy code', 'afojet-authtick' ),
			),
			'tips'    => array(
				__( 'Meta writes the text of authentication templates, so you can\'t change the wording. The code is filled in when AuthTick sends it.', 'afojet-authtick' ),
				__( 'The name and language must match exactly, e.g. "login_otp" + "en". A mismatch gives error 132001.', 'afojet-authtick' ),
				__( 'Each code is billed at Meta\'s authentication rate for the customer\'s country and charged to your Afojet wallet.', 'afojet-authtick' ),
			),
			'link'    => array( self::TEMPLATES_URL, __( 'Open Afojet Templates', 'afojet-authtick' ) ),
		);

		return array( $key_guide, $template_guide );
	}

	public function fields() {
		return array(
			array( 'authtick_afojet_api_key', __( 'API key', 'afojet-authtick' ), __( 'Stored on your server only. Leave as is to keep the saved key.', 'afojet-authtick' ), 'secret', 'autocomplete="off" spellcheck="false" placeholder="afo_wa_…"' ),
			array( 'authtick_afojet_template', __( 'Authentication template name', 'afojet-authtick' ), __( 'An approved Authentication template in your Afojet account, e.g. login_otp.', 'afojet-authtick' ), 'text', 'placeholder="login_otp"' ),
			array( 'authtick_afojet_lang', __( 'Template language code', 'afojet-authtick' ), __( 'Must match the template, e.g. en, en_US, hi.', 'afojet-authtick' ), 'text', 'placeholder="en"' ),
		);
	}

	public function is_configured() {
		return AuthTick_Settings::get( 'authtick_afojet_api_key' ) && AuthTick_Settings::get( 'authtick_afojet_template' );
	}

	public function send( $phone, $code, &$raw_response = null ) {
		$payload = apply_filters(
			'authtick_afojet_payload',
			array(
				'to'       => $phone,
				'template' => AuthTick_Settings::get( 'authtick_afojet_template' ),
				'language' => AuthTick_Settings::get( 'authtick_afojet_lang' ),
				'code'     => $code,
			),
			$phone,
			$code
		);

		return $this->post_json(
			self::endpoint(),
			array( 'Authorization' => 'Bearer ' . AuthTick_Settings::get( 'authtick_afojet_api_key' ) ),
			$payload,
			$raw_response,
			function ( $decoded, $status ) {
				if ( isset( $decoded['error']['message'] ) ) {
					return $decoded['error']['message'];
				}
				return 401 === $status ? __( 'The API key was not accepted. Copy a new key from afojet.com → Developers.', 'afojet-authtick' ) : '';
			}
		);
	}
}
