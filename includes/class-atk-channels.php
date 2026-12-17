<?php
/**
 * Delivery channels: WhatsApp (through the chosen provider) and email.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuthTick_Channels {

	private static $providers = null;

	/**
	 * WhatsApp providers, id => AuthTick_Provider.
	 *
	 * @return AuthTick_Provider[]
	 */
	public static function providers() {
		if ( null === self::$providers ) {
			$list = array(
				'meta'   => new AuthTick_Provider_Meta(),
				'afojet' => new AuthTick_Provider_Afojet(),
			);
			$list            = apply_filters( 'authtick_whatsapp_providers', $list );
			self::$providers = array_filter(
				$list,
				function ( $p ) {
					return $p instanceof AuthTick_Provider;
				}
			);
		}
		return self::$providers;
	}

	/** Provider chosen in the settings (falls back to Meta). */
	public static function provider() {
		$all = self::providers();
		$id  = get_option( 'afojet_whatsapp_provider', 'meta' );
		return isset( $all[ $id ] ) ? $all[ $id ] : $all['meta'];
	}

	public static function whatsapp_ready() {
		return self::provider()->is_configured();
	}

	/** Channels customers may use right now, by setting and readiness. */
	public static function available() {
		$mode = AuthTick_Settings::channel_mode();
		$out  = array();
		if ( in_array( $mode, array( 'whatsapp', 'both' ), true ) && self::whatsapp_ready() ) {
			$out[] = 'whatsapp';
		}
		if ( in_array( $mode, array( 'email', 'both' ), true ) ) {
			$out[] = 'email';
		}
		return $out;
	}

	/**
	 * Send a code on one channel.
	 *
	 * @param string $via whatsapp | email
	 * @param string $to  Phone digits or email address.
	 * @return true|WP_Error
	 */
	public static function deliver( $via, $to, $code, &$raw_response = null ) {
		/**
		 * Short-circuit delivery (e.g. SMS or a backup channel). Return true or WP_Error to skip the built-in send.
		 */
		$pre = apply_filters( 'authtick_pre_deliver', null, $via, $to, $code );
		if ( null !== $pre ) {
			return $pre;
		}

		if ( 'email' === $via ) {
			$result = self::send_email( $to, $code );
			$who    = self::mask_email( $to );
			$name   = 'email';
		} else {
			$provider = self::provider();
			$result   = $provider->send( $to, $code, $raw_response );
			$who      = AuthTick_OTP::mask( $to );
			$name     = $provider->label();
		}

		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			AuthTick_OTP::log( sprintf( 'Send to %s via %s failed: %s', $who, $name, isset( $data['reason'] ) ? $data['reason'] : $result->get_error_message() ) );
			/**
			 * Lets add-ons try another channel after a failure. Return true to report success.
			 */
			return apply_filters( 'authtick_deliver_failed', $result, $via, $to, $code );
		}

		AuthTick_OTP::log( sprintf( 'Code sent to %s via %s', $who, $name ) );
		do_action( 'authtick_code_sent', $via, $to );
		return true;
	}

	/* ------------------------------------------------------------------ *
	 * Email
	 * ------------------------------------------------------------------ */

	public static function send_email( $email, $code ) {
		$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$minutes = (int) AuthTick_Settings::get( 'afojet_whatsapp_otp_expiry' );
		$subject = AuthTick_Settings::get( 'authtick_email_subject' );
		/* translators: 1: code, 2: site name */
		$subject = $subject ? str_replace( array( '{code}', '{site}' ), array( $code, $site ), $subject ) : sprintf( __( '%1$s is your %2$s login code', 'afojet-authtick' ), $code, $site );

		$color = AuthTick_Settings::get( 'afojet_whatsapp_secondary_color' );
		$body  = '<div style="font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;max-width:480px;margin:0 auto;padding:24px;color:#1f2937">'
			. '<p style="font-size:16px;margin:0 0 12px">' . esc_html__( 'Your one-time code is:', 'afojet-authtick' ) . '</p>'
			. '<p style="font-size:34px;font-weight:700;letter-spacing:8px;margin:0 0 16px;color:' . esc_attr( $color ) . '">' . esc_html( $code ) . '</p>'
			/* translators: %d minutes */
			. '<p style="font-size:14px;margin:0 0 8px">' . esc_html( sprintf( _n( 'It expires in %d minute.', 'It expires in %d minutes.', $minutes, 'afojet-authtick' ), $minutes ) ) . '</p>'
			. '<p style="font-size:13px;color:#6b7280;margin:0">' . esc_html__( 'If you did not ask for this code, you can ignore this email. Never share it with anyone.', 'afojet-authtick' ) . '</p>'
			. '<p style="font-size:13px;color:#6b7280;margin:16px 0 0">' . esc_html( $site ) . '</p>'
			. '</div>';

		$mail = apply_filters(
			'authtick_email',
			array(
				'subject' => $subject,
				'body'    => $body,
				'headers' => array( 'Content-Type: text/html; charset=UTF-8' ),
			),
			$email,
			$code
		);

		$ok = wp_mail( $email, $mail['subject'], $mail['body'], $mail['headers'] );
		if ( ! $ok ) {
			return new WP_Error( 'send_failed', __( 'We could not email the code right now. Please try again.', 'afojet-authtick' ), array( 'reason' => 'wp_mail() returned false. Check your site\'s email (SMTP) setup.' ) );
		}
		return true;
	}

	public static function mask_email( $email ) {
		$parts = explode( '@', (string) $email );
		if ( 2 !== count( $parts ) ) {
			return '•••';
		}
		return substr( $parts[0], 0, 2 ) . str_repeat( '•', max( 1, strlen( $parts[0] ) - 2 ) ) . '@' . $parts[1];
	}
}
