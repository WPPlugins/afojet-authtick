<?php
/**
 * Generates, sends and verifies one-time codes.
 *
 * Codes are stored hashed, expire after the configured time, allow 5 attempts,
 * and sending is rate-limited per number/email and per visitor IP.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuthTick_OTP {

	const LENGTH       = 6;
	const MAX_ATTEMPTS = 5;

	/** Digits only, without a leading 00. */
	public static function normalize_phone( $raw ) {
		$digits = preg_replace( '/\D+/', '', (string) $raw );
		if ( 0 === strpos( $digits, '00' ) ) {
			$digits = substr( $digits, 2 );
		}
		return $digits;
	}

	public static function is_valid_phone( $digits ) {
		return (bool) preg_match( '/^[1-9]\d{7,14}$/', (string) $digits );
	}

	/** Phone digits or a lower-case email, depending on the channel. */
	public static function normalize_to( $raw, $via ) {
		return 'email' === $via ? strtolower( sanitize_email( (string) $raw ) ) : self::normalize_phone( $raw );
	}

	public static function is_valid_to( $to, $via ) {
		return 'email' === $via ? (bool) is_email( $to ) : self::is_valid_phone( $to );
	}

	public static function expiry_seconds() {
		return MINUTE_IN_SECONDS * (int) AuthTick_Settings::get( 'afojet_whatsapp_otp_expiry' );
	}

	private static function key( $prefix, $context, $to ) {
		return 'afwa_' . $prefix . '_' . md5( $context . '|' . $to );
	}

	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return (string) apply_filters( 'authtick_client_ip', $ip );
	}

	/**
	 * Count an event in a time window. Returns false once $limit is exceeded.
	 */
	private static function hit( $key, $limit, $window ) {
		$bucket = get_transient( $key );
		if ( ! is_array( $bucket ) || $bucket['until'] < time() ) {
			$bucket = array(
				'count' => 0,
				'until' => time() + $window,
			);
		}
		if ( $bucket['count'] >= $limit ) {
			return false;
		}
		++$bucket['count'];
		set_transient( $key, $bucket, max( 1, $bucket['until'] - time() ) );
		return true;
	}

	public static function new_code() {
		return str_pad( (string) random_int( 0, 999999 ), self::LENGTH, '0', STR_PAD_LEFT );
	}

	/**
	 * Create a code and send it.
	 *
	 * @param string $to      Phone digits with country code, or an email address.
	 * @param string $context login | register | any add-on context (e.g. cf7)
	 * @param string $via     whatsapp | email
	 * @return true|WP_Error
	 */
	public static function send( $to, $context, $via = 'whatsapp' ) {
		$via = 'email' === $via ? 'email' : 'whatsapp';
		if ( ! self::is_valid_to( $to, $via ) ) {
			return new WP_Error(
				'invalid_to',
				'email' === $via ? __( 'Please enter a valid email address.', 'afojet-authtick' ) : __( 'Please enter a valid WhatsApp number with country code.', 'afojet-authtick' )
			);
		}
		if ( 'whatsapp' === $via && ! AuthTick_Channels::whatsapp_ready() ) {
			return new WP_Error( 'not_configured', __( 'WhatsApp login is not configured yet. Please contact the store owner.', 'afojet-authtick' ) );
		}

		$cooldown = (int) apply_filters( 'authtick_resend_cooldown', 60 );
		$cd_key   = self::key( 'cd', $context, $to );
		$wait     = (int) get_transient( $cd_key );
		if ( $wait > time() ) {
			/* translators: %d seconds */
			return new WP_Error( 'cooldown', sprintf( __( 'Please wait %d seconds before requesting a new code.', 'afojet-authtick' ), $wait - time() ) );
		}

		$per_to = (int) apply_filters( 'authtick_max_sends_per_phone_hour', 5 );
		$per_ip = (int) apply_filters( 'authtick_max_sends_per_ip_hour', 15 );
		if ( ! self::hit( self::key( 'rp', 'all', $to ), $per_to, HOUR_IN_SECONDS )
			|| ! self::hit( self::key( 'ri', 'all', self::client_ip() ), $per_ip, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', __( 'Too many codes requested. Please try again in an hour.', 'afojet-authtick' ) );
		}

		$code = self::new_code();
		$sent = AuthTick_Channels::deliver( $via, $to, $code );
		if ( is_wp_error( $sent ) ) {
			return $sent;
		}

		set_transient(
			self::key( 'otp', $context, $to ),
			array(
				'hash'     => wp_hash( $code . '|' . $to . '|' . $context ),
				'attempts' => 0,
				'expires'  => time() + self::expiry_seconds(),
			),
			self::expiry_seconds()
		);
		set_transient( $cd_key, time() + $cooldown, $cooldown );

		return true;
	}

	/**
	 * Check a code. Correct codes are used up.
	 *
	 * @return true|WP_Error
	 */
	public static function verify( $to, $code, $context ) {
		$code = preg_replace( '/\D+/', '', (string) $code );
		$key  = self::key( 'otp', $context, $to );
		$data = get_transient( $key );

		// The code's end time is fixed when it is sent; wrong tries never extend it.
		$left_secs = isset( $data['expires'] ) ? (int) $data['expires'] - time() : 0;
		if ( ! is_array( $data ) || $left_secs <= 0 ) {
			delete_transient( $key );
			return new WP_Error( 'expired', __( 'This code has expired. Please request a new one.', 'afojet-authtick' ) );
		}
		if ( strlen( $code ) !== self::LENGTH || ! hash_equals( $data['hash'], wp_hash( $code . '|' . $to . '|' . $context ) ) ) {
			++$data['attempts'];
			if ( $data['attempts'] >= self::MAX_ATTEMPTS ) {
				delete_transient( $key );
				return new WP_Error( 'too_many_attempts', __( 'Too many wrong codes. Please request a new one.', 'afojet-authtick' ) );
			}
			set_transient( $key, $data, $left_secs );
			$left = self::MAX_ATTEMPTS - $data['attempts'];
			/* translators: %d attempts left */
			return new WP_Error( 'wrong_code', sprintf( _n( 'That code is not correct. %d attempt left.', 'That code is not correct. %d attempts left.', $left, 'afojet-authtick' ), $left ) );
		}

		delete_transient( $key );
		delete_transient( self::key( 'cd', $context, $to ) );
		return true;
	}

	/* ------------------------------------------------------------------ *
	 * Log (stored in uploads, protected from public access)
	 * ------------------------------------------------------------------ */

	public static function mask( $phone ) {
		$phone = (string) $phone;
		return str_repeat( '•', max( 0, strlen( $phone ) - 4 ) ) . substr( $phone, -4 );
	}

	public static function log_file() {
		$uploads = wp_upload_dir( null, false );
		$dir     = trailingslashit( $uploads['basedir'] ) . 'afojet-wa-otp';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			// phpcs:disable WordPress.WP.AlternativeFunctions
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" );
			// phpcs:enable
		}
		return $dir . '/otp-' . substr( wp_hash( 'afwa-log' ), 0, 12 ) . '.log';
	}

	public static function log( $message ) {
		if ( ! AuthTick_Settings::enabled( 'afojet_whatsapp_log_enabled' ) ) {
			return;
		}
		$file = self::log_file();
		// phpcs:disable WordPress.WP.AlternativeFunctions
		if ( file_exists( $file ) && filesize( $file ) > MB_IN_BYTES ) {
			file_put_contents( $file, '' );
		}
		file_put_contents( $file, '[' . wp_date( 'Y-m-d H:i:s' ) . '] ' . $message . "\n", FILE_APPEND | LOCK_EX );
		// phpcs:enable
	}
}
