<?php
/**
 * OTP login & registration for WooCommerce.
 *
 * Shown on:
 *  - My Account (replaces myaccount/form-login.php, works with classic & block themes, Elementor, page builders)
 *  - Anywhere via [afojet_whatsapp_login] (attributes: show="login|register|both", layout="split|compact")
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuthTick_WooCommerce {

	const NONCE = 'afwa_public';
	const ITI   = '29.5.13'; // Bundled intl-tel-input version.

	private static $instance = null;
	private $assets_enqueued = false;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ), 20 );

		// AJAX endpoints work for logged-out visitors.
		foreach ( array( 'afwa_send_otp', 'afwa_verify_otp', 'afwa_refresh_nonce' ) as $action ) {
			add_action( 'wp_ajax_nopriv_' . $action, array( $this, str_replace( 'afwa_', 'ajax_', $action ) ) );
			add_action( 'wp_ajax_' . $action, array( $this, str_replace( 'afwa_', 'ajax_', $action ) ) );
		}
		// Whoever proves they own an account's email takes it over from an unverified sign-up.
		add_action( 'after_password_reset', array( $this, 'email_ownership_proven' ) );
		add_action( 'woocommerce_customer_reset_password', array( $this, 'email_ownership_proven' ) );

		if ( ! self::active() ) {
			return;
		}

		add_shortcode( 'afojet_whatsapp_login', array( $this, 'shortcode' ) );
		add_shortcode( 'afojet_whatsapp_otp_login', array( $this, 'shortcode' ) );
		add_shortcode( 'authtick_login', array( $this, 'shortcode' ) );

		if ( class_exists( 'WooCommerce' ) ) {
			add_filter( 'woocommerce_locate_template', array( $this, 'locate_template' ), 99, 3 );
		}
	}

	/** Configured and at least one of login/register switched on. */
	public static function active() {
		$on = AuthTick_Settings::api_configured()
			&& ( AuthTick_Settings::enabled( 'afojet_whatsapp_enable_login' ) || self::registration_on() );
		return (bool) apply_filters( 'authtick_active', $on );
	}

	/** Registration needs our switch AND WooCommerce's "Allow customers to create an account on My account". */
	public static function registration_on() {
		if ( ! AuthTick_Settings::enabled( 'afojet_whatsapp_enable_register' ) ) {
			return false;
		}
		return ! class_exists( 'WooCommerce' ) || 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
	}

	/** Channel used to verify new accounts: WhatsApp unless the store runs on email codes only. */
	public static function register_via() {
		return in_array( 'whatsapp', AuthTick_Channels::available(), true ) ? 'whatsapp' : 'email';
	}

	/* ------------------------------------------------------------------ *
	 * Assets
	 * ------------------------------------------------------------------ */

	public static function iti_url( $path ) {
		return AUTHTICK_URL . 'assets/vendor/intl-tel-input/' . $path;
	}

	public function register_assets() {
		wp_register_style( 'afwa-intl-tel', self::iti_url( 'css/intlTelInput.min.css' ), array(), self::ITI );
		wp_register_script( 'afwa-intl-tel', self::iti_url( 'js/intlTelInput.min.js' ), array(), self::ITI, true );

		wp_register_style( 'afwa-front', AUTHTICK_URL . 'assets/css/style.css', array( 'afwa-intl-tel' ), AUTHTICK_VERSION );
		wp_add_inline_style( 'afwa-front', self::css_variables() );

		wp_register_script( 'afwa-front', AUTHTICK_URL . 'assets/js/frontend.js', array( 'afwa-intl-tel' ), AUTHTICK_VERSION, true );
		wp_localize_script( 'afwa-front', 'AFWA', self::script_data() );
	}

	public static function script_data() {
		return array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( self::NONCE ),
			'country'       => AuthTick_Settings::get( 'afojet_whatsapp_default_country' ),
			'utilsUrl'      => self::iti_url( 'js/utils.js' ),
			'resendSeconds' => (int) apply_filters( 'authtick_resend_cooldown', 60 ),
			'codeLength'    => AuthTick_OTP::LENGTH,
			'i18n'          => array(
				'sending'     => __( 'Sending code…', 'afojet-authtick' ),
				'verifying'   => __( 'Checking code…', 'afojet-authtick' ),
				/* translators: %s seconds */
				'resendIn'    => __( 'Resend code in %ss', 'afojet-authtick' ),
				'resend'      => __( 'Resend code', 'afojet-authtick' ),
				'badPhone'    => __( 'Please enter a valid WhatsApp number.', 'afojet-authtick' ),
				'badEmail'    => __( 'Please enter a valid email address.', 'afojet-authtick' ),
				'badCode'     => __( 'Please enter the 6-digit code.', 'afojet-authtick' ),
				'required'    => __( 'Please fill in all fields.', 'afojet-authtick' ),
				'network'     => __( 'Connection problem. Please try again.', 'afojet-authtick' ),
				/* translators: %s phone number */
				'sentTo'      => __( 'Code sent on WhatsApp to %s', 'afojet-authtick' ),
				/* translators: %s email address */
				'sentToEmail' => __( 'Code sent by email to %s', 'afojet-authtick' ),
			),
		);
	}

	/** Theme colours from the Appearance tab, scoped to our component only. */
	public static function css_variables() {
		$vars = array(
			'--afwa-brand'  => AuthTick_Settings::get( 'afojet_whatsapp_primary_color' ),
			'--afwa-accent' => AuthTick_Settings::get( 'afojet_whatsapp_secondary_color' ),
			'--afwa-card'   => AuthTick_Settings::get( 'afojet_whatsapp_background_color' ),
			'--afwa-hover'  => AuthTick_Settings::get( 'afojet_whatsapp_hover_color' ),
			'--afwa-radius' => (int) AuthTick_Settings::get( 'afojet_whatsapp_radius' ) . 'px',
		);
		$css = '';
		foreach ( $vars as $k => $v ) {
			$css .= $k . ':' . $v . ';';
		}
		return '.afwa{' . $css . '}';
	}

	public function maybe_enqueue() {
		if ( is_user_logged_in() || ! self::active() ) {
			return;
		}
		$needed = function_exists( 'is_account_page' ) && is_account_page();
		if ( ! $needed && is_singular() ) {
			$post = get_post();
			if ( $post && ( has_shortcode( $post->post_content, 'afojet_whatsapp_login' ) || has_shortcode( $post->post_content, 'afojet_whatsapp_otp_login' ) || has_shortcode( $post->post_content, 'authtick_login' ) ) ) {
				$needed = true;
			}
		}
		if ( apply_filters( 'authtick_enqueue_assets', $needed ) ) {
			$this->enqueue();
		}
	}

	public function enqueue() {
		if ( $this->assets_enqueued ) {
			return;
		}
		if ( ! wp_style_is( 'afwa-front', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'afwa-front' );
		wp_enqueue_script( 'afwa-front' );
		$this->assets_enqueued = true;
	}

	/* ------------------------------------------------------------------ *
	 * Rendering
	 * ------------------------------------------------------------------ */

	/**
	 * Render the login/register card.
	 *
	 * @param array $args context (account|checkout|shortcode|preview), show (login|register|both), layout (split|compact)
	 */
	public function render( array $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'context' => 'shortcode',
				'show'    => 'both',
				'layout'  => AuthTick_Settings::get( 'afojet_whatsapp_layout' ),
				'preview' => false,
			)
		);

		if ( ! $args['preview'] ) {
			$this->enqueue();
		}

		$show_login    = 'register' !== $args['show'] && AuthTick_Settings::enabled( 'afojet_whatsapp_enable_login' );
		$show_register = 'login' !== $args['show'] && self::registration_on();
		$show_password = 'account' === $args['context'] && AuthTick_Settings::enabled( 'afojet_whatsapp_password_tab' );
		if ( 'preview' === $args['context'] ) {
			$show_login    = true;
			$show_register = true;
			$show_password = AuthTick_Settings::enabled( 'afojet_whatsapp_password_tab' );
		}

		$channels = AuthTick_Channels::available();
		if ( empty( $channels ) ) {
			$channels = array( 'email' === AuthTick_Settings::channel_mode() ? 'email' : 'whatsapp' ); // Preview before setup.
		}
		$register_via = self::register_via();
		$redirect     = AuthTick_Settings::get( 'afojet_whatsapp_redirect' );
		$headline     = AuthTick_Settings::get( 'afojet_whatsapp_headline' );
		$subtext      = AuthTick_Settings::get( 'afojet_whatsapp_subtext' );
		$context      = $args['context'];
		$layout       = 'checkout' === $context ? 'compact' : $args['layout'];
		$preview      = (bool) $args['preview'];

		$template = AUTHTICK_PATH . 'templates/login-card.php';
		// Themes may override: yourtheme/afojet-whatsapp-otp/login-card.php
		$theme_template = locate_template( 'afojet-whatsapp-otp/login-card.php' );
		if ( $theme_template ) {
			$template = $theme_template;
		}

		ob_start();
		include $template;
		return ob_get_clean();
	}

	public function shortcode( $atts ) {
		if ( is_user_logged_in() && ! is_admin() ) {
			return '';
		}
		$atts = shortcode_atts(
			array(
				'show'   => 'both',
				'layout' => AuthTick_Settings::get( 'afojet_whatsapp_layout' ),
			),
			$atts,
			'afojet_whatsapp_login'
		);
		return $this->render(
			array(
				'context' => 'shortcode',
				'show'    => sanitize_key( $atts['show'] ),
				'layout'  => 'compact' === $atts['layout'] ? 'compact' : 'split',
			)
		);
	}

	public function locate_template( $template, $template_name, $template_path ) {
		if ( 'myaccount/form-login.php' === $template_name ) {
			return AUTHTICK_PATH . 'templates/form-login.php';
		}
		return $template;
	}

	/* ------------------------------------------------------------------ *
	 * AJAX
	 * ------------------------------------------------------------------ */

	private function guard() {
		if ( ! self::active() ) {
			wp_send_json_error( array( 'message' => __( 'Code login is not available right now.', 'afojet-authtick' ) ), 403 );
		}
		// Pages served from a cache can carry an old nonce: the script fetches a fresh one and retries.
		if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'code' => 'bad_nonce', 'message' => __( 'Session expired. Please try again.', 'afojet-authtick' ) ), 403 );
		}
	}

	public function ajax_refresh_nonce() {
		wp_send_json_success( array( 'nonce' => wp_create_nonce( self::NONCE ) ) );
	}

	private static function posted( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
	}

	/**
	 * Users whose WhatsApp number was verified with a code by AuthTick.
	 * An unverified billing phone is never used to find an account.
	 *
	 * @return WP_User[]
	 */
	public static function find_users( $digits ) {
		if ( '' === (string) $digits ) {
			return array();
		}
		return get_users(
			array(
				'number'     => 2,
				'meta_key'   => 'afwa_whatsapp_phone', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => (string) $digits, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	/**
	 * Users for a login identifier on a channel.
	 *
	 * @return WP_User[]
	 */
	public static function find_users_by( $to, $via ) {
		if ( 'email' === $via ) {
			$user = get_user_by( 'email', $to );
			return $user ? array( $user ) : array();
		}
		return self::find_users( $to );
	}

	public static function login_allowed( WP_User $user ) {
		$allowed = AuthTick_Settings::enabled( 'afojet_whatsapp_allow_admins' ) || ! user_can( $user, 'manage_options' );
		return (bool) apply_filters( 'authtick_otp_login_allowed', $allowed, $user );
	}

	/** Mode, channel and normalised identifier from the request. */
	private static function request_target() {
		$mode = 'register' === self::posted( 'mode' ) ? 'register' : 'login';
		if ( 'register' === $mode ) {
			$via = self::register_via();
		} else {
			$via       = 'email' === self::posted( 'via' ) ? 'email' : 'whatsapp';
			$available = AuthTick_Channels::available();
			if ( ! in_array( $via, $available, true ) && ! empty( $available ) ) {
				$via = $available[0];
			}
		}
		$to = AuthTick_OTP::normalize_to( 'email' === $via ? self::posted( 'email' ) : self::posted( 'phone' ), $via );
		return array( $mode, $via, $to );
	}

	public function ajax_send_otp() {
		$this->guard();
		list( $mode, $via, $to ) = self::request_target();

		if ( ! AuthTick_OTP::is_valid_to( $to, $via ) ) {
			wp_send_json_error( array( 'message' => 'email' === $via ? __( 'Please enter a valid email address.', 'afojet-authtick' ) : __( 'Please enter a valid WhatsApp number with country code.', 'afojet-authtick' ) ) );
		}

		$users = self::find_users_by( $to, $via );
		if ( 'login' === $mode ) {
			if ( ! AuthTick_Settings::enabled( 'afojet_whatsapp_enable_login' ) ) {
				wp_send_json_error( array( 'message' => __( 'Code login is switched off.', 'afojet-authtick' ) ) );
			}
			if ( empty( $users ) ) {
				$what = 'email' === $via ? __( 'this email', 'afojet-authtick' ) : __( 'this number', 'afojet-authtick' );
				wp_send_json_error(
					array(
						'code'    => 'not_registered',
						'message' => self::registration_on()
							/* translators: %s "this email" or "this number" */
							? sprintf( __( 'No account uses %s yet. Create one in the "Create account" tab.', 'afojet-authtick' ), $what )
							/* translators: %s "this email" or "this number" */
							: sprintf( __( 'No account uses %s.', 'afojet-authtick' ), $what ),
					)
				);
			}
			if ( count( $users ) > 1 ) {
				wp_send_json_error( array( 'message' => __( 'More than one account uses this number. Please log in with your password.', 'afojet-authtick' ) ) );
			}
			if ( ! self::login_allowed( $users[0] ) ) {
				wp_send_json_error( array( 'message' => __( 'For security, this account must log in with a password.', 'afojet-authtick' ) ) );
			}
		} else {
			$check = $this->registration_errors( $via, $to );
			if ( is_wp_error( $check ) ) {
				wp_send_json_error( array( 'message' => $check->get_error_message() ) );
			}
		}

		$result = AuthTick_OTP::send( $to, $mode, $via );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success(
			array(
				'message' => 'email' === $via ? __( 'Code sent! Check your email.', 'afojet-authtick' ) : __( 'Code sent! Check WhatsApp.', 'afojet-authtick' ),
				'via'     => $via,
			)
		);
	}

	/** Checks before sending a sign-up code. @return true|WP_Error */
	private function registration_errors( $via, $to ) {
		if ( ! self::registration_on() ) {
			return new WP_Error( 'closed', __( 'Registration is closed.', 'afojet-authtick' ) );
		}
		$email = sanitize_email( self::posted( 'email' ) );
		$phone = AuthTick_OTP::normalize_phone( self::posted( 'phone' ) );
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'email', __( 'Please enter a valid email address.', 'afojet-authtick' ) );
		}
		if ( email_exists( $email ) ) {
			return new WP_Error( 'exists', __( 'This email already has an account. Please log in instead.', 'afojet-authtick' ) );
		}
		if ( 'whatsapp' === $via || '' !== $phone ) {
			if ( 'email' === $via && ! AuthTick_OTP::is_valid_phone( $phone ) ) {
				return new WP_Error( 'phone', __( 'Please enter a valid phone number with country code, or leave it empty.', 'afojet-authtick' ) );
			}
			if ( ! empty( self::find_users( $phone ) ) ) {
				return new WP_Error( 'exists', __( 'This number already has an account. Please log in instead.', 'afojet-authtick' ) );
			}
		}
		return true;
	}

	public function ajax_verify_otp() {
		$this->guard();
		list( $mode, $via, $to ) = self::request_target();
		$code                    = self::posted( 'otp' );

		$check = AuthTick_OTP::verify( $to, $code, $mode );
		if ( is_wp_error( $check ) ) {
			if ( 'login' === $mode && 'expired' !== $check->get_error_code() ) {
				$known = self::find_users_by( $to, $via );
				if ( 1 === count( $known ) ) {
					// Lets lockout plugins count wrong codes like wrong passwords.
					do_action( 'wp_login_failed', $known[0]->user_login, $check ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
				}
			}
			wp_send_json_error( array( 'code' => $check->get_error_code(), 'message' => $check->get_error_message() ) );
		}

		if ( 'register' === $mode ) {
			$user_id = $this->create_customer( $via, $to );
			if ( is_wp_error( $user_id ) ) {
				wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
			}
			$user    = get_user_by( 'id', $user_id );
			$message = __( 'Welcome! Your account is ready.', 'afojet-authtick' );
		} else {
			$users = self::find_users_by( $to, $via );
			if ( 1 !== count( $users ) || ! self::login_allowed( $users[0] ) ) {
				wp_send_json_error( array( 'message' => __( 'We could not log you in with these details.', 'afojet-authtick' ) ) );
			}
			$user = $users[0];
			if ( 'email' === $via ) {
				$this->email_ownership_proven( $user );
			}
			$message = __( 'Verified! Logging you in…', 'afojet-authtick' );
		}

		$logged_in = $this->log_in( $user );
		if ( is_wp_error( $logged_in ) ) {
			wp_send_json_error( array( 'message' => wp_strip_all_tags( $logged_in->get_error_message() ) ) );
		}

		$redirect = AuthTick_Settings::get( 'afojet_whatsapp_redirect' );
		if ( ! $redirect ) {
			$redirect = wp_validate_redirect( esc_url_raw( self::posted( 'redirect' ) ), '' );
		}
		if ( ! $redirect && function_exists( 'wc_get_page_permalink' ) ) {
			$redirect = wc_get_page_permalink( 'myaccount' );
		}
		$redirect = apply_filters( 'authtick_login_redirect', $redirect ? $redirect : home_url( '/' ), $user, $mode );

		wp_send_json_success(
			array(
				'message'  => $message,
				'redirect' => $redirect,
			)
		);
	}

	/**
	 * Log a user in after a verified code. The core "authenticate" filter runs first,
	 * so lockout, spam and approval checks from other plugins still apply.
	 *
	 * @return true|WP_Error
	 */
	private function log_in( WP_User $user ) {
		$checked = apply_filters( 'authenticate', $user, $user->user_login, '' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		if ( ! $checked instanceof WP_User || (int) $checked->ID !== (int) $user->ID ) {
			return new WP_Error( 'denied', __( 'We could not log you in with these details.', 'afojet-authtick' ) );
		}
		wp_clear_auth_cookie();
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook. Lets security, analytics and cart-merge plugins react as usual.
		if ( function_exists( 'WC' ) && WC()->session && method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
			WC()->session->set_customer_session_cookie( true );
		}
		return true;
	}

	/**
	 * An account made with WhatsApp verification has a verified number but an email
	 * nobody has proven. When the email's owner proves it (email code or password
	 * reset), the WhatsApp link is removed and other sessions end, so a number
	 * holder can't keep access to an account that belongs to the email's owner.
	 *
	 * @param WP_User $user User.
	 */
	public function email_ownership_proven( $user ) {
		if ( ! $user instanceof WP_User || ! get_user_meta( $user->ID, 'authtick_email_unverified', true ) ) {
			return;
		}
		delete_user_meta( $user->ID, 'authtick_email_unverified' );
		delete_user_meta( $user->ID, 'afwa_whatsapp_phone' );
		WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
	}

	/** @return int|WP_Error */
	private function create_customer( $via, $to ) {
		$email = sanitize_email( self::posted( 'email' ) );
		$first = self::posted( 'first_name' );
		$last  = self::posted( 'last_name' );
		$phone = 'whatsapp' === $via ? $to : AuthTick_OTP::normalize_phone( self::posted( 'phone' ) );

		if ( 'email' === $via && strtolower( $email ) !== $to ) {
			return new WP_Error( 'mismatch', __( 'The email changed after the code was sent. Please start again.', 'afojet-authtick' ) );
		}
		if ( ! is_email( $email ) || '' === $first ) {
			return new WP_Error( 'missing', __( 'Please enter your name and a valid email.', 'afojet-authtick' ) );
		}
		$check = $this->registration_errors( $via, $to );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$data = array(
			'first_name' => $first,
			'last_name'  => $last,
		);

		if ( function_exists( 'wc_create_new_customer' ) ) {
			// Uses WooCommerce's own flow: customer role, "new account" email, registration hooks.
			$username = function_exists( 'wc_create_new_customer_username' ) ? wc_create_new_customer_username( $email, $data ) : '';
			$user_id  = wc_create_new_customer( $email, $username, wp_generate_password( 20 ), $data );
		} else {
			$login = sanitize_user( current( explode( '@', $email ) ), true );
			if ( username_exists( $login ) ) {
				$login .= '_' . wp_rand( 1000, 9999 );
			}
			$user_id = wp_insert_user(
				array_merge(
					$data,
					array(
						'user_login' => $login,
						'user_email' => $email,
						'user_pass'  => wp_generate_password( 20 ),
					)
				)
			);
		}

		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		update_user_meta( $user_id, 'billing_first_name', $first );
		update_user_meta( $user_id, 'billing_last_name', $last );
		update_user_meta( $user_id, 'billing_email', $email );
		if ( AuthTick_OTP::is_valid_phone( $phone ) ) {
			update_user_meta( $user_id, 'billing_phone', '+' . $phone );
			if ( 'whatsapp' === $via ) {
				update_user_meta( $user_id, 'afwa_whatsapp_phone', $phone );
				// The email was typed, not proven. See email_ownership_proven().
				update_user_meta( $user_id, 'authtick_email_unverified', 1 );
			}
		}
		do_action( 'authtick_customer_registered', $user_id, $phone, $via );

		return $user_id;
	}
}
