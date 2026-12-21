<?php
/**
 * Plugin Name:       WebQuick SEO by Rankify
 * Plugin URI:        https://rankify.co.za/webquick-seo-plugin
 * Description:       The complete SEO toolkit for WordPress: titles & meta, social, schema, XML/news/video sitemaps, redirects, 404 monitor, local SEO, WooCommerce SEO, image SEO, breadcrumbs, link suggestions and more.
 * Version:           1.8.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Rankify Pty Ltd
 * Author URI:        https://rankify.co.za/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       webquick-seo
 * Domain Path:       /languages
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Version constants. ULTSEO_VERSION is the single source of truth for the
 * plugin release number (keep it in sync with the "Version:" header above and
 * "Stable tag" in readme.txt -- bin/build.sh checks this for you).
 * ULTSEO_DB_VERSION only changes when the database/schema needs a migration.
 */
define( 'ULTSEO_VERSION', '1.8.0' );
define( 'ULTSEO_DB_VERSION', '1.0.0' );
define( 'ULTSEO_MIN_PHP', '7.4' );
define( 'ULTSEO_MIN_WP', '6.2' );
define( 'ULTSEO_FILE', __FILE__ );
define( 'ULTSEO_PATH', plugin_dir_path( __FILE__ ) );
define( 'ULTSEO_URL', plugin_dir_url( __FILE__ ) );
define( 'ULTSEO_BASENAME', plugin_basename( __FILE__ ) );
// Public links shown in the plugin header. Change here only.
define( 'ULTSEO_PRO_URL', 'https://rankify.co.za/webquick-seo-plugin' );
define( 'ULTSEO_DONATE_URL', 'https://rankify.co.za/webquick-seo-plugin' );
// Optional, opt-in information sharing (see includes/class-ultseo-insights.php). Override in wp-config.php if needed.
if ( ! defined( 'ULTSEO_INSIGHTS_URL' ) ) {
	define( 'ULTSEO_INSIGHTS_URL', 'https://rankify.co.za/wp-json/webquick-insights/v1/collect' );
}
define( 'ULTSEO_PRIVACY_URL', 'https://rankify.co.za/privacy-policy/' );
define( 'ULTSEO_DOCS_URL', 'https://rankify.co.za/webquick-seo-documentation-free-versions' );

if ( version_compare( PHP_VERSION, ULTSEO_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: required PHP version, 2: current PHP version */
						__( 'WebQuick SEO requires PHP %1$s or higher. You are running PHP %2$s.', 'webquick-seo' ),
						ULTSEO_MIN_PHP,
						PHP_VERSION
					)
				)
			);
		}
	);
	return;
}

/**
 * Simple autoloader: ULTSEO_Foo_Bar => includes/class-ultseo-foo-bar.php
 *
 * @param string $class Class name.
 */
function ultseo_autoload( $class ) {
	if ( 0 !== strpos( $class, 'ULTSEO_' ) ) {
		return;
	}
	$file = 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
	foreach ( array( 'includes/', 'includes/admin/' ) as $dir ) {
		if ( is_readable( ULTSEO_PATH . $dir . $file ) ) {
			require_once ULTSEO_PATH . $dir . $file;
			return;
		}
	}
}
spl_autoload_register( 'ultseo_autoload' );

require_once ULTSEO_PATH . 'includes/functions.php';

register_activation_hook( __FILE__, array( 'ULTSEO_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ULTSEO_Install', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'ULTSEO_Plugin', 'boot' ) );
