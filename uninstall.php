<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Data is only removed if the site owner ticked "Delete all plugin data"
 * in WebQuick SEO > Settings > Advanced.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Privacy choices are always cleaned up, whatever the "Delete all plugin data" setting is.
// If the site had shared information or subscribed, ask the server to delete it.
$ultseo_consent = get_option( 'ultseo_consent', array() );
if ( is_array( $ultseo_consent ) && ( ! empty( $ultseo_consent['usage'] ) || ! empty( $ultseo_consent['news'] ) ) && ! empty( $ultseo_consent['site_id'] ) ) {
	wp_remote_post(
		defined( 'ULTSEO_INSIGHTS_URL' ) ? ULTSEO_INSIGHTS_URL : 'https://rankify.co.za/wp-json/webquick-insights/v1/collect',
		array(
			'timeout' => 5,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode(
				array(
					'action'   => 'forget',
					'site_id'  => (string) $ultseo_consent['site_id'],
					'site_url' => home_url(),
				)
			),
		)
	);
}
delete_option( 'ultseo_consent' );
wp_clear_scheduled_hook( 'ultseo_insights_weekly' );

$ultseo_settings = get_option( 'ultseo_settings', array() );
if ( ! is_array( $ultseo_settings ) || empty( $ultseo_settings['uninstall_delete'] ) || '1' !== (string) $ultseo_settings['uninstall_delete'] ) {
	return;
}

global $wpdb;

// Options and transients.
foreach ( array( 'ultseo_settings', 'ultseo_settings_backups', 'ultseo_upgrade_log', 'ultseo_elementor_diag', 'ultseo_elementor_boot', 'ultseo_version', 'ultseo_db_version', 'ultseo_flush_rewrite', 'ultseo_sitemap_ver', 'ultseo_indexnow_key' ) as $ultseo_option ) {
	delete_option( $ultseo_option );
}
delete_transient( 'ultseo_pattern_rules' );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_ultseo\_sm\_%' OR option_name LIKE '\_transient\_timeout\_ultseo\_sm\_%' OR option_name LIKE '\_transient\_ultseo\_404\_rate\_%' OR option_name LIKE '\_transient\_timeout\_ultseo\_404\_rate\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

// Custom tables.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ultseo_redirects" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ultseo_404" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange

// Post meta, term meta and user meta.
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\_ultseo\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE 'ultseo\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'ultseo\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

// Location posts.
$ultseo_locations = get_posts(
	array(
		'post_type'      => 'ultseo_location',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);
foreach ( $ultseo_locations as $ultseo_location_id ) {
	wp_delete_post( (int) $ultseo_location_id, true );
}

wp_clear_scheduled_hook( 'ultseo_daily' );
