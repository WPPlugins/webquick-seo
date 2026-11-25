<?php
/**
 * Options storage.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All settings live in one option array, `ultseo_settings`.
 */
class ULTSEO_Options {

	const KEY = 'ultseo_settings';

	/**
	 * Static defaults.
	 *
	 * @var array
	 */
	private static $static = array(
		'separator'              => '-',
		'site_represents'        => 'organization',
		'home_title'             => '{site_title} {sep} {tagline}',
		'home_desc'              => '',
		'author_title'           => '{author} {sep} {site_title}',
		'author_desc'            => '',
		'author_noindex'         => '0',
		'date_title'             => '{date} {sep} {site_title}',
		'date_noindex'           => '1',
		'search_noindex'         => '1',
		'search_title'           => 'Search results for {search} {sep} {site_title}',
		'notfound_title'         => 'Page not found {sep} {site_title}',
		'auto_description'       => '1',
		'noindex_paginated'      => '0',
		'twitter_card'           => 'summary_large_image',
		'sitemap_max'            => '1000',
		'sitemap_images'         => '1',
		'sitemap_authors'        => '0',
		'news_name'              => '',
		'bc_home_text'           => 'Home',
		'bc_separator'           => '»',
		'bc_show_current'        => '1',
		'bc_link_current'        => '0',
		'image_alt_template'     => '{image_title}',
		'image_title_template'   => '{image_title}',
		'image_strip'            => '1',
		'image_case'             => 'none',
		'redirect_attachments'   => '1',
		'robots_sitemap_line'    => '1',
		'monitor_404'            => '1',
		'redirect_slug_change'   => '1',
		'log_retention_days'     => '30',
		'schema_sitelinks'       => '1',
		'woo_fields'             => '1',
		'woo_noindex_utility'    => '1',
		'woo_product_schema'     => '1',
		'revisions_max'          => '10',
		'mod_social'             => '1',
		'mod_schema'             => '1',
		'mod_sitemaps'           => '1',
		'mod_redirects'          => '1',
		'mod_local'              => '1',
		'mod_woocommerce'        => '1',
		'mod_image'              => '1',
		'mod_breadcrumbs'        => '1',
		'mod_linkassistant'      => '1',
		'mod_revisions'          => '1',
		'mod_rss'                => '1',
		'mod_crawl'              => '1',
		'mod_indexnow'           => '0',
		'mod_score'              => '1',
		'mod_elementor'          => '1',
		'sitemap_news'           => '0',
		'sitemap_video'          => '0',
		'uninstall_delete'       => '0',
	);

	/**
	 * Default for any key, including dynamic per-post-type/taxonomy keys.
	 *
	 * @param string $key Option key.
	 * @return mixed
	 */
	public static function default_for( $key ) {
		if ( isset( self::$static[ $key ] ) ) {
			return self::$static[ $key ];
		}
		if ( 0 === strpos( $key, 'pt_title_' ) ) {
			return '{post_title} {sep} {site_title}';
		}
		if ( 0 === strpos( $key, 'pta_title_' ) ) {
			return '{post_type_plural} {sep} {site_title}';
		}
		if ( 0 === strpos( $key, 'tax_title_' ) ) {
			return '{term} {sep} {site_title}';
		}
		if ( 0 === strpos( $key, 'pt_schema_' ) ) {
			return 'pt_schema_post' === $key ? 'Article' : 'none';
		}
		if ( 0 === strpos( $key, 'pt_metabox_' ) || 0 === strpos( $key, 'sitemap_pt_' ) || 0 === strpos( $key, 'sitemap_tax_' ) ) {
			return '1';
		}
		if ( 0 === strpos( $key, 'pt_noindex_' ) || 0 === strpos( $key, 'tax_noindex_' ) ) {
			return '0';
		}
		if ( 'edit_roles' === $key ) {
			return array( 'administrator', 'editor', 'author' );
		}
		if ( 'manage_roles' === $key || 'news_post_types' === $key ) {
			return array();
		}
		return '';
	}

	/**
	 * Get an option value.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Optional override default.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$opts = get_option( self::KEY, array() );
		if ( is_array( $opts ) && array_key_exists( $key, $opts ) ) {
			return $opts[ $key ];
		}
		return null !== $default ? $default : self::default_for( $key );
	}

	/**
	 * Whether a checkbox-type option is on.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public static function on( $key ) {
		return '1' === (string) self::get( $key );
	}

	/**
	 * Replace the whole settings array with trusted, already-stored data (backup restore).
	 *
	 * @param array $settings Settings.
	 */
	public static function replace( array $settings ) {
		remove_filter( 'sanitize_option_' . self::KEY, array( 'ULTSEO_Settings', 'sanitize' ) );
		update_option( self::KEY, $settings );
	}

	/**
	 * Update one or more values.
	 *
	 * @param array $values Key/value pairs.
	 */
	public static function update( array $values ) {
		$opts = get_option( self::KEY, array() );
		if ( ! is_array( $opts ) ) {
			$opts = array();
		}
		// Values passed here are already sanitised. Skip the settings-form sanitiser,
		// which only understands form submissions and would discard this update.
		remove_filter( 'sanitize_option_' . self::KEY, array( 'ULTSEO_Settings', 'sanitize' ) );
		update_option( self::KEY, array_merge( $opts, $values ) );
	}
}
