<?php
/**
 * Activation, deactivation and versioned upgrades.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Installer.
 */
class ULTSEO_Install {

	/**
	 * Activation callback.
	 */
	public static function activate() {
		self::maybe_upgrade();
		if ( ! wp_next_scheduled( 'ultseo_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ultseo_daily' );
		}
		update_option( 'ultseo_flush_rewrite', '1', false );
	}

	/**
	 * Deactivation callback.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'ultseo_daily' );
		flush_rewrite_rules( false );
	}

	/**
	 * Run any pending upgrade routines. Safe to call on every request.
	 *
	 * To ship a migration in a future release: add an entry below keyed by the
	 * version it belongs to, bump ULTSEO_DB_VERSION and ULTSEO_VERSION.
	 */
	public static function maybe_upgrade() {
		// DATA SAFETY. An update must never lose settings or SEO data:
		// 1) if the settings option has gone missing but an automatic backup exists, restore it;
		// 2) before moving to a new version, snapshot the settings and log what exists.
		self::maybe_restore_missing_settings();
		$old_version = (string) get_option( 'ultseo_version', '' );
		if ( $old_version !== ULTSEO_VERSION ) {
			if ( '' !== $old_version ) {
				self::snapshot( $old_version . ' → ' . ULTSEO_VERSION );
			}
			self::log_upgrade( $old_version );
		}

		$db = get_option( 'ultseo_db_version', '0' );
		if ( version_compare( $db, ULTSEO_DB_VERSION, '>=' ) ) {
			if ( get_option( 'ultseo_version' ) !== ULTSEO_VERSION ) {
				update_option( 'ultseo_version', ULTSEO_VERSION, false );
				update_option( 'ultseo_flush_rewrite', '1', false );
			}
			return;
		}

		$steps = array(
			'1.0.0' => array( __CLASS__, 'upgrade_1_0_0' ),
			// '1.1.0' => array( __CLASS__, 'upgrade_1_1_0' ),
		);
		foreach ( $steps as $version => $callback ) {
			if ( version_compare( $db, $version, '<' ) && is_callable( $callback ) ) {
				call_user_func( $callback );
			}
		}

		update_option( 'ultseo_db_version', ULTSEO_DB_VERSION, false );
		update_option( 'ultseo_version', ULTSEO_VERSION, false );
		update_option( 'ultseo_flush_rewrite', '1', false );
		if ( ! wp_next_scheduled( 'ultseo_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ultseo_daily' );
		}
	}

	const BACKUP_KEY = 'ultseo_settings_backups';

	/**
	 * Save a copy of the current settings (the last 5 are kept).
	 *
	 * @param string $reason Why the snapshot was taken.
	 */
	public static function snapshot( $reason ) {
		$settings = get_option( ULTSEO_Options::KEY, array() );
		if ( ! is_array( $settings ) || ! $settings ) {
			return;
		}
		$backups = get_option( self::BACKUP_KEY, array() );
		$backups = is_array( $backups ) ? $backups : array();
		$last    = end( $backups );
		if ( is_array( $last ) && isset( $last['settings'] ) && $last['settings'] === $settings ) {
			return; // Nothing changed since the last snapshot.
		}
		$backups[] = array(
			'time'     => time(),
			'version'  => (string) get_option( 'ultseo_version', '' ),
			'reason'   => sanitize_text_field( $reason ),
			'settings' => $settings,
		);
		update_option( self::BACKUP_KEY, array_slice( $backups, -5 ), false );
	}

	/**
	 * Restore the newest backup if the settings option has disappeared entirely.
	 */
	private static function maybe_restore_missing_settings() {
		if ( false !== get_option( ULTSEO_Options::KEY, false ) ) {
			return;
		}
		$backups = get_option( self::BACKUP_KEY, array() );
		if ( ! is_array( $backups ) || ! $backups ) {
			return;
		}
		$latest = end( $backups );
		if ( is_array( $latest ) && ! empty( $latest['settings'] ) && is_array( $latest['settings'] ) ) {
			ULTSEO_Options::replace( $latest['settings'] );
		}
	}

	/**
	 * Record what existed at upgrade time, so it can be checked afterwards on the Tools page.
	 *
	 * @param string $from Previous version ('' on a fresh install).
	 */
	private static function log_upgrade( $from ) {
		$settings = get_option( ULTSEO_Options::KEY, array() );
		update_option(
			'ultseo_upgrade_log',
			array(
				'time'     => time(),
				'from'     => $from,
				'to'       => ULTSEO_VERSION,
				'settings' => is_array( $settings ) ? count( $settings ) : 0,
				'posts'    => self::count_posts_with_seo(),
			),
			false
		);
	}

	/**
	 * How many posts/pages have saved SEO data.
	 *
	 * @return int
	 */
	public static function count_posts_with_seo() {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key IN ('_ultseo_title','_ultseo_description','_ultseo_keyphrase') AND meta_value <> ''" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * 1.0.0: create tables.
	 */
	private static function upgrade_1_0_0() {
		self::create_tables();
	}

	/**
	 * Create/upgrade custom tables.
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		$redirects = $wpdb->prefix . 'ultseo_redirects';
		$log       = $wpdb->prefix . 'ultseo_404';

		dbDelta(
			"CREATE TABLE {$redirects} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			source varchar(500) NOT NULL,
			target varchar(500) NOT NULL DEFAULT '',
			type smallint(5) unsigned NOT NULL DEFAULT 301,
			match_type varchar(10) NOT NULL DEFAULT 'exact',
			status tinyint(1) NOT NULL DEFAULT 1,
			hits bigint(20) unsigned NOT NULL DEFAULT 0,
			last_hit datetime DEFAULT NULL,
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY source (source(191)),
			KEY status_match (status,match_type)
		) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$log} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			url_hash char(32) NOT NULL,
			url varchar(500) NOT NULL,
			referrer varchar(500) NOT NULL DEFAULT '',
			hits bigint(20) unsigned NOT NULL DEFAULT 1,
			first_seen datetime NOT NULL,
			last_seen datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY url_hash (url_hash),
			KEY last_seen (last_seen)
		) {$charset};"
		);
	}
}
