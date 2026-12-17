<?php
/**
 * Runs when AuthTick is deleted from Plugins → Installed Plugins.
 * Removes settings, cached codes and the private log.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// phpcs:disable WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'afojet\\_whatsapp\\_%' OR option_name LIKE 'authtick\\_%' OR option_name = 'afwa_test_ok'" );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_afwa\\_%' OR option_name LIKE '\\_transient\\_timeout\\_afwa\\_%'" );
// phpcs:enable

// Private log folder.
$authtick_uploads = wp_upload_dir( null, false );
$authtick_dir     = trailingslashit( $authtick_uploads['basedir'] ) . 'afojet-wa-otp';
if ( is_dir( $authtick_dir ) ) {
	foreach ( (array) array_merge( (array) glob( $authtick_dir . '/*' ), array( $authtick_dir . '/.htaccess' ) ) as $authtick_file ) {
		if ( is_file( $authtick_file ) ) {
			wp_delete_file( $authtick_file );
		}
	}
	rmdir( $authtick_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}
