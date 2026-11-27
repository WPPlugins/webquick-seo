<?php
/**
 * RSS feed content controls (anti-scraping attribution).
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds custom HTML before/after each feed item.
 */
class ULTSEO_Feed {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_filter( 'the_content_feed', array( $this, 'wrap' ) );
		add_filter( 'the_excerpt_rss', array( $this, 'wrap' ) );
	}

	/**
	 * Add before/after content.
	 *
	 * @param string $content Item content.
	 * @return string
	 */
	public function wrap( $content ) {
		$before = (string) ULTSEO_Options::get( 'rss_before' );
		$after  = (string) ULTSEO_Options::get( 'rss_after' );
		if ( '' === trim( $before . $after ) ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post ) {
			return $content;
		}
		$tags = array(
			'{post_link}'   => '<a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a>',
			'{site_link}'   => '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a>',
			'{author_link}' => '<a href="' . esc_url( get_author_posts_url( $post->post_author ) ) . '">' . esc_html( get_the_author_meta( 'display_name', $post->post_author ) ) . '</a>',
			'{year}'        => esc_html( gmdate( 'Y' ) ),
		);
		$before = wp_kses_post( strtr( $before, $tags ) );
		$after  = wp_kses_post( strtr( $after, $tags ) );
		return ( $before ? '<p>' . $before . '</p>' : '' ) . $content . ( $after ? '<p>' . $after . '</p>' : '' );
	}
}
