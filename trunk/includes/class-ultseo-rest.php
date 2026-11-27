<?php
/**
 * REST API: internal link suggestions.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST routes (namespace ultseo/v1).
 */
class ULTSEO_Rest {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Register routes.
	 */
	public function routes() {
		register_rest_route(
			'ultseo/v1',
			'/link-suggestions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'link_suggestions' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' ) && ULTSEO_Options::on( 'mod_linkassistant' );
				},
				'args'                => array(
					'q'       => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'exclude' => array(
						'type'              => 'integer',
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Suggest internal links matching a phrase.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function link_suggestions( $request ) {
		$q = trim( (string) $request->get_param( 'q' ) );
		if ( mb_strlen( $q ) < 3 ) {
			return rest_ensure_response( array() );
		}
		$types = get_post_types( array( 'public' => true ) );
		unset( $types['attachment'] );
		$query = new WP_Query(
			array(
				's'                      => $q,
				'post_type'              => array_values( $types ),
				'post_status'            => 'publish',
				'posts_per_page'         => 8,
				'post__not_in'           => array( (int) $request->get_param( 'exclude' ) ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$out = array();
		foreach ( $query->posts as $p ) {
			$out[] = array(
				'id'    => $p->ID,
				'title' => wp_strip_all_tags( get_the_title( $p ) ),
				'url'   => get_permalink( $p ),
				'type'  => get_post_type_object( $p->post_type )->labels->singular_name,
			);
		}
		return rest_ensure_response( $out );
	}
}
