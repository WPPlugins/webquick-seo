<?php
/**
 * Registers SEO post/term/user meta (also exposed through the REST API).
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta registration.
 */
class ULTSEO_Meta_Fields {

	/**
	 * Post meta keys => sanitize callback.
	 *
	 * @return array
	 */
	public static function post_keys() {
		return array(
			'_ultseo_title'           => 'sanitize_text_field',
			'_ultseo_description'     => 'sanitize_textarea_field',
			'_ultseo_keyphrase'       => 'sanitize_text_field',
			'_ultseo_canonical'       => 'esc_url_raw',
			'_ultseo_noindex'         => array( __CLASS__, 'sanitize_flag' ),
			'_ultseo_nofollow'        => array( __CLASS__, 'sanitize_flag' ),
			'_ultseo_noarchive'       => array( __CLASS__, 'sanitize_flag' ),
			'_ultseo_nosnippet'       => array( __CLASS__, 'sanitize_flag' ),
			'_ultseo_og_title'        => 'sanitize_text_field',
			'_ultseo_og_description'  => 'sanitize_textarea_field',
			'_ultseo_og_image'        => 'esc_url_raw',
			'_ultseo_tw_title'        => 'sanitize_text_field',
			'_ultseo_tw_description'  => 'sanitize_textarea_field',
			'_ultseo_tw_image'        => 'esc_url_raw',
			'_ultseo_primary_term'    => 'absint',
			'_ultseo_schema_type'     => 'sanitize_text_field',
			'_ultseo_schema_custom'   => array( __CLASS__, 'sanitize_json' ),
		);
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register meta with REST visibility.
	 */
	public function register() {
		$types = get_post_types( array( 'public' => true ) );
		unset( $types['attachment'] );
		foreach ( self::post_keys() as $key => $cb ) {
			foreach ( $types as $type ) {
				register_post_meta(
					$type,
					$key,
					array(
						'single'            => true,
						'type'              => '_ultseo_primary_term' === $key ? 'integer' : 'string',
						'show_in_rest'      => true,
						'sanitize_callback' => $cb,
						'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
							return ULTSEO_Utils::user_can_edit_seo( (int) $post_id );
						},
					)
				);
			}
		}
	}

	/**
	 * Sanitise a "1"/"" flag.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function sanitize_flag( $v ) {
		return ! empty( $v ) && '0' !== $v ? '1' : '';
	}

	/**
	 * Accept only valid JSON (object or array of objects), re-encoded safely.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function sanitize_json( $v ) {
		$v = trim( (string) $v );
		if ( '' === $v ) {
			return '';
		}
		$data = json_decode( $v, true );
		if ( ! is_array( $data ) ) {
			return '';
		}
		return wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
	}
}
