<?php
/**
 * Plugin bootstrap.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads modules according to the Features settings.
 */
class ULTSEO_Plugin {

	/**
	 * Boot the plugin.
	 */
	public static function boot() {
		ULTSEO_Install::maybe_upgrade();

		// Capability used to guard all admin screens.
		add_filter( 'user_has_cap', array( __CLASS__, 'map_manage_cap' ), 10, 4 );

		// Flush rewrite rules once after activation/upgrade/settings change.
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_action( 'update_option_' . ULTSEO_Options::KEY, array( __CLASS__, 'flag_flush' ) );
		add_action( 'ultseo_daily', array( 'ULTSEO_Redirects', 'purge_log' ) );

		add_filter( 'cron_schedules', array( 'ULTSEO_Insights', 'schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.ChangeDetected -- Weekly schedule for the opt-in report.
		new ULTSEO_Insights();
		new ULTSEO_Titles();
		new ULTSEO_Meta_Fields();
		new ULTSEO_Rest();

		new ULTSEO_Posts();

		if ( ULTSEO_Options::on( 'mod_social' ) ) {
			new ULTSEO_Social();
		}
		if ( ULTSEO_Options::on( 'mod_schema' ) ) {
			new ULTSEO_Schema();
		}
		if ( ULTSEO_Options::on( 'mod_breadcrumbs' ) ) {
			new ULTSEO_Breadcrumbs();
		}
		if ( ULTSEO_Options::on( 'mod_sitemaps' ) ) {
			new ULTSEO_Sitemap();
		}
		if ( ULTSEO_Options::on( 'mod_redirects' ) ) {
			new ULTSEO_Redirects();
		}
		if ( ULTSEO_Options::on( 'mod_local' ) ) {
			new ULTSEO_Local();
		}
		if ( ULTSEO_Options::on( 'mod_woocommerce' ) && class_exists( 'WooCommerce' ) ) {
			new ULTSEO_Woo();
		}
		if ( ULTSEO_Options::on( 'mod_image' ) ) {
			new ULTSEO_Image();
		}
		if ( ULTSEO_Options::on( 'mod_rss' ) ) {
			new ULTSEO_Feed();
		}
		if ( ULTSEO_Options::on( 'mod_crawl' ) ) {
			new ULTSEO_Crawl();
		}
		if ( ULTSEO_Options::on( 'mod_indexnow' ) ) {
			new ULTSEO_IndexNow();
		}
		if ( ULTSEO_Options::on( 'mod_score' ) ) {
			new ULTSEO_Score();
		}
		if ( ULTSEO_Options::on( 'mod_elementor' ) ) {
			// Elementor loads on the same hook, so wait until it has initialised.
			add_action(
				'elementor/init',
				static function () {
					new ULTSEO_Elementor();
				}
			);
		}

		if ( is_admin() ) {
			new ULTSEO_Admin();
			new ULTSEO_Metabox();
			new ULTSEO_Term_Meta();
			new ULTSEO_Importer();
			new ULTSEO_Block_Editor();
			new ULTSEO_Plugin_Info();
			if ( ULTSEO_Options::on( 'mod_score' ) ) {
				new ULTSEO_Admin_Columns();
			}
			if ( ULTSEO_Options::on( 'mod_redirects' ) ) {
				new ULTSEO_Admin_Redirects();
			}
		}
	}

	/**
	 * Grant the plugin capability to admins and to roles chosen in Settings.
	 *
	 * @param array   $allcaps All caps.
	 * @param array   $caps    Requested caps.
	 * @param array   $args    Args.
	 * @param WP_User $user    User.
	 * @return array
	 */
	public static function map_manage_cap( $allcaps, $caps, $args, $user ) {
		if ( in_array( 'ultseo_manage', (array) $caps, true ) ) {
			if ( ! empty( $allcaps['manage_options'] ) ) {
				$allcaps['ultseo_manage'] = true;
			} else {
				$roles = (array) ULTSEO_Options::get( 'manage_roles' );
				if ( array_intersect( (array) $user->roles, $roles ) ) {
					$allcaps['ultseo_manage'] = true;
				}
			}
		}
		return $allcaps;
	}

	/**
	 * Flag a rewrite flush.
	 */
	public static function flag_flush() {
		update_option( 'ultseo_flush_rewrite', '1', false );
	}

	/**
	 * Flush rewrites when flagged.
	 */
	public static function maybe_flush() {
		if ( '1' === get_option( 'ultseo_flush_rewrite' ) ) {
			delete_option( 'ultseo_flush_rewrite' );
			flush_rewrite_rules( false );
		}
	}
}
