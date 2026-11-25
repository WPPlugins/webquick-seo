<?php
/**
 * SEO fields on taxonomy terms and user profiles (author SEO).
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Term & user meta UI.
 */
class ULTSEO_Term_Meta {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'show_user_profile', array( $this, 'user_fields' ) );
		add_action( 'edit_user_profile', array( $this, 'user_fields' ) );
		add_action( 'personal_options_update', array( $this, 'save_user' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user' ) );
	}

	/**
	 * Attach to public taxonomies.
	 */
	public function register() {
		foreach ( array_keys( ULTSEO_Settings::taxonomies() ) as $tax ) {
			add_action( $tax . '_edit_form_fields', array( $this, 'term_fields' ), 10, 2 );
			add_action( 'edited_' . $tax, array( $this, 'save_term' ) );
		}
	}

	/**
	 * Term fields.
	 *
	 * @param WP_Term $term Term.
	 */
	public function term_fields( $term ) {
		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		wp_nonce_field( 'ultseo_term_save', 'ultseo_term_nonce' );
		$title = get_term_meta( $term->term_id, 'ultseo_title', true );
		$desc  = get_term_meta( $term->term_id, 'ultseo_description', true );
		$ni    = get_term_meta( $term->term_id, 'ultseo_noindex', true );
		$img   = get_term_meta( $term->term_id, 'ultseo_og_image', true );
		echo '<tr class="form-field"><th colspan="2"><h2>' . esc_html__( 'WebQuick SEO', 'webquick-seo' ) . '</h2></th></tr>';
		echo '<tr class="form-field"><th><label for="ultseo_term_title">' . esc_html__( 'SEO title', 'webquick-seo' ) . '</label></th><td><input type="text" id="ultseo_term_title" name="ultseo_term[title]" value="' . esc_attr( (string) $title ) . '" /></td></tr>';
		echo '<tr class="form-field"><th><label for="ultseo_term_desc">' . esc_html__( 'Meta description', 'webquick-seo' ) . '</label></th><td><textarea id="ultseo_term_desc" name="ultseo_term[description]" rows="3">' . esc_textarea( (string) $desc ) . '</textarea></td></tr>';
		echo '<tr class="form-field"><th><label for="ultseo_term_img">' . esc_html__( 'Social image URL', 'webquick-seo' ) . '</label></th><td><input type="url" id="ultseo_term_img" name="ultseo_term[og_image]" value="' . esc_attr( (string) $img ) . '" /></td></tr>';
		echo '<tr class="form-field"><th>' . esc_html__( 'Search visibility', 'webquick-seo' ) . '</th><td><label><input type="checkbox" name="ultseo_term[noindex]" value="1"' . checked( '1', (string) $ni, false ) . ' /> ' . esc_html__( 'Hide from search results (noindex)', 'webquick-seo' ) . '</label></td></tr>';
	}

	/**
	 * Save term fields.
	 *
	 * @param int $term_id Term ID.
	 */
	public function save_term( $term_id ) {
		if ( ! isset( $_POST['ultseo_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ultseo_term_nonce'] ) ), 'ultseo_term_save' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$in   = isset( $_POST['ultseo_term'] ) && is_array( $_POST['ultseo_term'] ) ? wp_unslash( $_POST['ultseo_term'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised per key below.
		$data = array(
			'ultseo_title'       => isset( $in['title'] ) && is_scalar( $in['title'] ) ? sanitize_text_field( $in['title'] ) : '',
			'ultseo_description' => isset( $in['description'] ) && is_scalar( $in['description'] ) ? sanitize_textarea_field( $in['description'] ) : '',
			'ultseo_og_image'    => isset( $in['og_image'] ) && is_scalar( $in['og_image'] ) ? esc_url_raw( $in['og_image'] ) : '',
			'ultseo_noindex'     => ! empty( $in['noindex'] ) ? '1' : '',
		);
		foreach ( $data as $k => $v ) {
			if ( '' === $v ) {
				delete_term_meta( $term_id, $k );
			} else {
				update_term_meta( $term_id, $k, $v );
			}
		}
		ULTSEO_Sitemap::bump();
	}

	/**
	 * Author SEO fields.
	 *
	 * @param WP_User $user User.
	 */
	public function user_fields( $user ) {
		if ( ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}
		wp_nonce_field( 'ultseo_user_save', 'ultseo_user_nonce' );
		echo '<h2>' . esc_html__( 'WebQuick SEO (author archive)', 'webquick-seo' ) . '</h2><table class="form-table" role="presentation"><tbody>';
		echo '<tr><th><label for="ultseo_user_title">' . esc_html__( 'SEO title', 'webquick-seo' ) . '</label></th><td><input type="text" class="regular-text" id="ultseo_user_title" name="ultseo_user[title]" value="' . esc_attr( (string) get_user_meta( $user->ID, 'ultseo_title', true ) ) . '" /></td></tr>';
		echo '<tr><th><label for="ultseo_user_desc">' . esc_html__( 'Meta description', 'webquick-seo' ) . '</label></th><td><textarea class="regular-text" rows="3" id="ultseo_user_desc" name="ultseo_user[description]">' . esc_textarea( (string) get_user_meta( $user->ID, 'ultseo_description', true ) ) . '</textarea></td></tr>';
		echo '</tbody></table>';
	}

	/**
	 * Save author fields.
	 *
	 * @param int $user_id User ID.
	 */
	public function save_user( $user_id ) {
		if ( ! isset( $_POST['ultseo_user_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ultseo_user_nonce'] ) ), 'ultseo_user_save' ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		$in = isset( $_POST['ultseo_user'] ) && is_array( $_POST['ultseo_user'] ) ? wp_unslash( $_POST['ultseo_user'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised per key below.
		$map = array(
			'title'       => array( 'ultseo_title', 'sanitize_text_field' ),
			'description' => array( 'ultseo_description', 'sanitize_textarea_field' ),
		);
		foreach ( $map as $name => $def ) {
			$v = isset( $in[ $name ] ) && is_scalar( $in[ $name ] ) ? call_user_func( $def[1], (string) $in[ $name ] ) : '';
			if ( '' === $v ) {
				delete_user_meta( $user_id, $def[0] );
			} else {
				update_user_meta( $user_id, $def[0], $v );
			}
		}
	}
}
