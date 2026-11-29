<?php
/**
 * TLDers Domain Name Generator uninstall.
 *
 * Settings (including the API key) are kept unless "Delete a TLDers plugin's data when the plugin is deleted" is ticked on the TLDers dashboard. Cached suggestions and availability answers are always temporary.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;


if ( ! get_option( 'tlders_delete_data' ) ) {
	return;
}

global $wpdb;
delete_option( 'tlders_namegen' );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_%tlders\\_namegen%' OR option_name LIKE '\\_transient\\_%tlders\\_avail\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
