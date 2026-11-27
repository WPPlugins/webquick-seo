<?php
/**
 * IndexNow: tell participating search engines when content changes.
 *
 * External service: https://www.indexnow.org/ -- see readme.txt for what is sent.
 * Disabled by default; enabled only when the site owner turns it on.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * IndexNow integration.
 */
class ULTSEO_IndexNow {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'serve_key_file' ), 1 );
		add_action( 'transition_post_status', array( $this, 'queue' ), 10, 3 );
		add_action( 'ultseo_indexnow_submit', array( $this, 'submit' ) );
	}

	/**
	 * Get (or create) the site's IndexNow key.
	 *
	 * @return string
	 */
	public static function key() {
		$key = get_option( 'ultseo_indexnow_key' );
		if ( ! $key || ! preg_match( '/^[a-f0-9]{32}$/', $key ) ) {
			$key = md5( wp_generate_password( 64, true, true ) );
			update_option( 'ultseo_indexnow_key', $key, false );
		}
		return $key;
	}

	/**
	 * Serve /{key}.txt so search engines can verify ownership.
	 */
	public function serve_key_file() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = (string) wp_parse_url( (string) $uri, PHP_URL_PATH );
		if ( '/' . self::key() . '.txt' === $path ) {
			status_header( 200 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo esc_html( self::key() );
			exit;
		}
	}

	/**
	 * Queue a URL when a post is published or updated.
	 *
	 * @param string  $new  New status.
	 * @param string  $old  Old status.
	 * @param WP_Post $post Post.
	 */
	public function queue( $new, $old, $post ) {
		if ( 'publish' !== $new || ! is_post_type_viewable( $post->post_type ) || '' !== $post->post_password ) {
			return;
		}
		if ( get_post_meta( $post->ID, '_ultseo_noindex', true ) || wp_is_post_revision( $post ) ) {
			return;
		}
		$url  = get_permalink( $post );
		$args = array( $url );
		if ( $url && ! wp_next_scheduled( 'ultseo_indexnow_submit', $args ) ) {
			wp_schedule_single_event( time() + 30, 'ultseo_indexnow_submit', $args );
		}
	}

	/**
	 * Send the URL to IndexNow (runs in WP-Cron, never blocks a page load).
	 *
	 * @param string $url URL.
	 */
	public function submit( $url ) {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		wp_remote_post(
			'https://api.indexnow.org/indexnow',
			array(
				'timeout' => 10,
				'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'    => wp_json_encode(
					array(
						'host'        => $host,
						'key'         => self::key(),
						'keyLocation' => home_url( '/' . self::key() . '.txt' ),
						'urlList'     => array( $url ),
					)
				),
			)
		);
	}
}
