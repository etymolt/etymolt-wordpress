<?php
/**
 * Etymolt Brand Check — uninstall hygiene.
 *
 * Runs only when the user clicks "Delete" on the plugin in wp-admin.
 * Removes the stored API key option and any plugin-owned transients.
 *
 * @package Etymolt_Brand_Check
 */

// If uninstall is not called from WordPress, bail.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete the API key option.
delete_option( 'etymolt_api_key' );

// For multisite: also remove from every subsite.
if ( function_exists( 'is_multisite' ) && is_multisite() ) {
	global $wpdb;
	$blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( is_array( $blog_ids ) ) {
		foreach ( $blog_ids as $blog_id ) {
			switch_to_blog( (int) $blog_id );
			delete_option( 'etymolt_api_key' );
			etymolt_bc_delete_all_transients();
			restore_current_blog();
		}
	}
} else {
	etymolt_bc_delete_all_transients();
}

/**
 * Delete every transient owned by this plugin.
 *
 * Plugin-owned transient names must start with the "etymolt_bc_" prefix.
 * We resolve them at uninstall time by querying the options table directly,
 * because the transient API does not expose a "list all" method.
 */
function etymolt_bc_delete_all_transients() {
	global $wpdb;

	$prefixes = array(
		'_transient_etymolt_bc_',
		'_transient_timeout_etymolt_bc_',
		'_site_transient_etymolt_bc_',
		'_site_transient_timeout_etymolt_bc_',
	);

	foreach ( $prefixes as $prefix ) {
		$like = $wpdb->esc_like( $prefix ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$like
			)
		);
	}
}
