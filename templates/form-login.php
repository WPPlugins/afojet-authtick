<?php
/**
 * Replaces WooCommerce's myaccount/form-login.php with the WhatsApp OTP card.
 * Keeps WooCommerce's before/after hooks so notices and other plugins still work.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_before_customer_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

echo AuthTick_WooCommerce::instance()->render( array( 'context' => 'account' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in template.

do_action( 'woocommerce_after_customer_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
