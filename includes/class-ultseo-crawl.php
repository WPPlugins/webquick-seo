<?php
/**
 * robots.txt editor, crawl cleanup and search cleanup.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Crawl management.
 */
class ULTSEO_Crawl {

	/**
	 * AI / data-scraping crawlers that can be blocked with one switch.
	 *
	 * @return string[]
	 */
	public static function ai_bots() {
		return array( 'GPTBot', 'ChatGPT-User', 'CCBot', 'Google-Extended', 'anthropic-ai', 'ClaudeBot', 'PerplexityBot', 'Bytespider', 'Amazonbot', 'FacebookBot', 'cohere-ai', 'Applebot-Extended' );
	}

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_filter( 'robots_txt', array( $this, 'robots_txt' ), 20, 2 );
		add_action( 'init', array( $this, 'cleanup' ) );
		add_action( 'template_redirect', array( $this, 'search_cleanup' ), 1 );
	}

	/**
	 * Extend the virtual robots.txt. A physical robots.txt file always wins.
	 *
	 * @param string $output Current output.
	 * @param bool   $public Site visibility.
	 * @return string
	 */
	public function robots_txt( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}
		$extra = trim( (string) ULTSEO_Options::get( 'robots_extra' ) );
		if ( '' !== $extra ) {
			$output .= "\n" . $extra . "\n";
		}
		if ( ULTSEO_Options::on( 'robots_block_ai' ) ) {
			foreach ( self::ai_bots() as $bot ) {
				$output .= "\nUser-agent: " . $bot . "\nDisallow: /\n";
			}
		}
		if ( ULTSEO_Options::on( 'robots_sitemap_line' ) && ULTSEO_Options::on( 'mod_sitemaps' ) ) {
			$output .= "\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
		}
		return $output;
	}

	/**
	 * Remove unnecessary head output.
	 */
	public function cleanup() {
		if ( ULTSEO_Options::on( 'clean_rsd' ) ) {
			remove_action( 'wp_head', 'rsd_link' );
		}
		if ( ULTSEO_Options::on( 'clean_wlw' ) ) {
			remove_action( 'wp_head', 'wlwmanifest_link' );
		}
		if ( ULTSEO_Options::on( 'clean_shortlink' ) ) {
			remove_action( 'wp_head', 'wp_shortlink_wp_head' );
			remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		}
		if ( ULTSEO_Options::on( 'clean_generator' ) ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
		}
		if ( ULTSEO_Options::on( 'clean_feed_links' ) ) {
			remove_action( 'wp_head', 'feed_links_extra', 3 );
		}
		if ( ULTSEO_Options::on( 'clean_rest_link' ) ) {
			remove_action( 'wp_head', 'rest_output_link_wp_head' );
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		}
	}

	/**
	 * Redirect spammy internal search URLs (very long queries or markup) to the home page.
	 */
	public function search_cleanup() {
		if ( ! ULTSEO_Options::on( 'clean_search' ) || ! is_search() ) {
			return;
		}
		$q = (string) get_search_query( false );
		if ( mb_strlen( $q ) > 100 || preg_match( '/[<>{}\[\]\\\\|^`]|https?:\/\//i', $q ) ) {
			wp_safe_redirect( home_url( '/' ), 301, 'WebQuick SEO' );
			exit;
		}
	}
}
