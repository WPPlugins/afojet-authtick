<?php
/**
 * Central list of plugin options, their defaults and how they are cleaned.
 *
 * Option names keep the "afojet_whatsapp_*" prefix used by AuthTick Pro 1.x, so stores that
 * move to this plugin keep their settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuthTick_Settings {

	private static $schema = null;

	/**
	 * Settings groups => [ option name => [ default, sanitize type ] ].
	 * WhatsApp providers add their own options to the API group.
	 */
	public static function schema() {
		if ( null !== self::$schema ) {
			return self::$schema;
		}
		$api = array(
			'authtick_channel_mode'     => array( 'whatsapp', 'channel_mode' ),
			'afojet_whatsapp_provider'  => array( 'meta', 'provider' ),
			'authtick_email_subject'    => array( '', 'text' ),
		);
		foreach ( AuthTick_Channels::providers() as $provider ) {
			$api = array_merge( $api, $provider->options() );
		}

		$schema = array(
			'afojet_whatsapp_settings_group'   => $api,
			'afojet_whatsapp_login_group'      => array(
				'afojet_whatsapp_enable_login'    => array( 1, 'bool' ),
				'afojet_whatsapp_enable_register' => array( 1, 'bool' ),
				'afojet_whatsapp_password_tab'    => array( 1, 'bool' ),
				'afojet_whatsapp_allow_admins'    => array( 0, 'bool' ),
				'afojet_whatsapp_default_country' => array( 'in', 'country' ),
				'afojet_whatsapp_otp_expiry'      => array( 5, 'minutes' ),
				'afojet_whatsapp_redirect'        => array( '', 'url' ),
			),
			'afojet_whatsapp_appearance_group' => array(
				'afojet_whatsapp_primary_color'    => array( '#0b4f43', 'color' ),
				'afojet_whatsapp_secondary_color'  => array( '#0f8a45', 'color' ),
				'afojet_whatsapp_background_color' => array( '#ffffff', 'color' ),
				'afojet_whatsapp_hover_color'      => array( '#0b6f37', 'color' ),
				'afojet_whatsapp_radius'           => array( 18, 'radius' ),
				'afojet_whatsapp_layout'           => array( 'split', 'layout' ),
				'afojet_whatsapp_headline'         => array( '', 'text' ),
				'afojet_whatsapp_subtext'          => array( '', 'text' ),
			),
			'afojet_whatsapp_log_group'        => array(
				'afojet_whatsapp_log_enabled' => array( 0, 'bool' ),
			),
		);

		/**
		 * Add-ons may add options or whole groups.
		 *
		 * @param array $schema group => [ option => [ default, type ] ]
		 */
		$schema = apply_filters( 'authtick_settings_schema', $schema );
		// Cache only once every add-on has hooked in.
		if ( did_action( 'init' ) ) {
			self::$schema = $schema;
		}
		return $schema;
	}

	/** Get an option with its schema default. */
	public static function get( $name ) {
		foreach ( self::schema() as $options ) {
			if ( isset( $options[ $name ] ) ) {
				$value = get_option( $name, $options[ $name ][0] );
				if ( '' === $value || null === $value ) {
					// Empty colours/numbers fall back to defaults; empty text stays empty.
					return in_array( $options[ $name ][1], array( 'color', 'radius', 'minutes', 'graph_version', 'layout', 'country', 'provider', 'channel_mode', 'lang' ), true ) ? $options[ $name ][0] : $value;
				}
				return $value;
			}
		}
		return get_option( $name );
	}

	public static function enabled( $name ) {
		return (bool) (int) self::get( $name );
	}

	/** whatsapp | email | both */
	public static function channel_mode() {
		return self::get( 'authtick_channel_mode' );
	}

	/** Can a code be sent at all with the current settings? */
	public static function api_configured() {
		$mode = self::channel_mode();
		if ( 'email' === $mode ) {
			return true;
		}
		return AuthTick_Channels::whatsapp_ready();
	}

	public static function register() {
		foreach ( self::schema() as $group => $options ) {
			foreach ( $options as $name => $def ) {
				$type = $def[1];
				register_setting(
					$group,
					$name,
					array(
						'default'           => $def[0],
						'sanitize_callback' => function ( $value ) use ( $type, $def, $name ) {
							return AuthTick_Settings::sanitize( $value, $type, $def[0], $name );
						},
					)
				);
			}
		}
	}

	public static function sanitize( $value, $type, $default, $name ) {
		switch ( $type ) {
			case 'bool':
				return empty( $value ) ? 0 : 1;
			case 'color':
				$c = sanitize_hex_color( (string) $value );
				return $c ? $c : $default;
			case 'radius':
				return max( 0, min( 32, absint( $value ) ) );
			case 'minutes':
				return max( 1, min( 30, absint( $value ) ) );
			case 'layout':
				return in_array( $value, array( 'split', 'compact' ), true ) ? $value : $default;
			case 'channel_mode':
				return in_array( $value, array( 'whatsapp', 'email', 'both' ), true ) ? $value : $default;
			case 'provider':
				$value = sanitize_key( (string) $value );
				return array_key_exists( $value, AuthTick_Channels::providers() ) ? $value : $default;
			case 'country':
				$v = strtolower( preg_replace( '/[^a-zA-Z]/', '', (string) $value ) );
				return 2 === strlen( $v ) ? $v : $default;
			case 'graph_version':
				$v = trim( (string) $value );
				return preg_match( '/^v\d{1,2}\.\d$/', $v ) ? $v : $default;
			case 'lang':
				$v = trim( (string) $value );
				return preg_match( '/^[a-zA-Z]{2,3}(_[a-zA-Z]{2,4})?$/', $v ) ? $v : $default;
			case 'url':
				return esc_url_raw( trim( (string) $value ) );
			case 'secret':
				// A masked value means "unchanged": keep the stored secret.
				$v = trim( (string) $value );
				if ( '' !== $v && false !== strpos( $v, '••••' ) ) {
					return get_option( $name, '' );
				}
				return sanitize_text_field( $v );
			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/** "EAAG••••••••3kF9" style mask for secrets shown in forms. */
	public static function mask( $secret ) {
		$secret = (string) $secret;
		if ( strlen( $secret ) < 12 ) {
			return '' === $secret ? '' : '••••••••';
		}
		return substr( $secret, 0, 4 ) . '••••••••' . substr( $secret, -4 );
	}
}
