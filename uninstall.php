<?php
/**
 * Removes everything the plugin stored. Heartbeat Control's own settings are left untouched.
 *
 * @package HeartbeatControlReloaded
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete the plugin's options on the current site.
 */
function hbcr_uninstall_site() {
	foreach ( array( 'hbcr_settings', 'hbcr_stats', 'hbcr_imported' ) as $hbcr_option ) {
		delete_option( $hbcr_option );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $hbcr_site_id ) {
		switch_to_blog( $hbcr_site_id );
		hbcr_uninstall_site();
		restore_current_blog();
	}
} else {
	hbcr_uninstall_site();
}
