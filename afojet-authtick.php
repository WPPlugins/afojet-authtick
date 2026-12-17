<?php
/**
 * Plugin Name:       Afojet AuthTick
 * Plugin URI:        https://www.afojet.com/product/afojet-authtick-otp-login-user-verification-for-woocommerce
 * Description:       Passwordless login and verified signups for WooCommerce with one-time codes sent on WhatsApp (Meta Cloud API or Afojet WhatsApp API) or by email. Stops fake accounts, spam and bots.
 * Version:           1.0.0
 * Author:            Afojet Infotech
 * Author URI:        https://www.afojet.com
 * License:           GPLv3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       afojet-authtick
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   11.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AUTHTICK_VERSION', '1.0.0' );
define( 'AUTHTICK_FILE', __FILE__ );
define( 'AUTHTICK_PATH', plugin_dir_path( __FILE__ ) );
define( 'AUTHTICK_URL', plugin_dir_url( __FILE__ ) );
define( 'AUTHTICK_PRO_URL', 'https://www.afojet.com/product/afojet-authtick-otp-login-user-verification-for-woocommerce' );

require_once AUTHTICK_PATH . 'includes/class-atk-settings.php';
require_once AUTHTICK_PATH . 'includes/providers/class-atk-provider.php';
require_once AUTHTICK_PATH . 'includes/providers/class-atk-provider-meta.php';
require_once AUTHTICK_PATH . 'includes/providers/class-atk-provider-afojet.php';
require_once AUTHTICK_PATH . 'includes/class-atk-channels.php';
require_once AUTHTICK_PATH . 'includes/class-atk-otp.php';
require_once AUTHTICK_PATH . 'includes/class-atk-woocommerce.php';
require_once AUTHTICK_PATH . 'includes/class-atk-admin.php';

/**
 * The paid "Afojet WhatsApp OTP Login Pro" before 2.0 was a complete plugin with the same
 * login forms. If it is still active, stay out of its way until it is updated to 2.0.
 */
function authtick_legacy_pro_active() {
	return defined( 'AFOJET_WA_OTP_VERSION' ) && version_compare( AFOJET_WA_OTP_VERSION, '2.0.0', '<' );
}

function authtick_boot() {
	if ( authtick_legacy_pro_active() ) {
		add_action( 'admin_notices', 'authtick_legacy_pro_notice' );
		return;
	}

	AuthTick_WooCommerce::instance();
	if ( is_admin() ) {
		AuthTick_Admin::instance();
	}

	/**
	 * Fires once AuthTick is ready. Add-ons hook in here.
	 */
	do_action( 'authtick_loaded' );
}
add_action( 'plugins_loaded', 'authtick_boot', 15 );

function authtick_legacy_pro_notice() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! current_user_can( 'activate_plugins' ) || ! $screen || 'plugins' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>AuthTick:</strong> ' . esc_html__( 'an older AuthTick Pro (before 2.0) is active and already shows the login forms, so this free plugin is paused. Update AuthTick Pro to version 2.0 or later; it then runs on top of this plugin.', 'afojet-authtick' ) . '</p></div>';
}

/**
 * Declare compatibility with WooCommerce HPOS and the Cart & Checkout blocks.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);
