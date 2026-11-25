<?php
/**
 * Block Editor (Gutenberg) SEO sidebar.
 *
 * Fields are stored in the same post meta as the classic SEO box (all registered for
 * the REST API in ULTSEO_Meta_Fields), and the sidebar is kept in sync with the box
 * below the content, so saving from either place never overwrites the other.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block editor assets.
 */
class ULTSEO_Block_Editor {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'enqueue_block_editor_assets', array( $this, 'assets' ) );
	}

	/**
	 * Enqueue the sidebar for post types that have the SEO box enabled.
	 */
	public function assets() {
		$screen = get_current_screen();
		if ( ! $screen || ! $screen->is_block_editor() || 'post' !== $screen->base ) {
			return;
		}
		if ( ! in_array( $screen->post_type, ULTSEO_Score::types(), true ) || ! ULTSEO_Utils::user_can_edit_seo() ) {
			return;
		}

		wp_enqueue_style( 'ultseo-block-editor', ULTSEO_URL . 'assets/css/block-editor.css', array(), ULTSEO_VERSION );
		wp_enqueue_script(
			'ultseo-block-editor',
			ULTSEO_URL . 'assets/js/block-editor.js',
			array( 'jquery', 'wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-block-editor' ),
			ULTSEO_VERSION,
			true
		);
		wp_localize_script(
			'ultseo-block-editor',
			'ULTSEO_BE',
			array(
				'siteTitle' => ULTSEO_Options::get( 'site_name' ) ? ULTSEO_Options::get( 'site_name' ) : get_bloginfo( 'name' ),
				'tagline'   => get_bloginfo( 'description' ),
				'sep'       => ULTSEO_Utils::separator(),
				'titleTpl'  => ULTSEO_Options::get( 'pt_title_' . $screen->post_type ),
				'descTpl'   => ULTSEO_Options::get( 'pt_desc_' . $screen->post_type ),
				'home'      => home_url( '/' ),
				'i18n'      => array(
					'panel'        => __( 'WebQuick SEO', 'webquick-seo' ),
					'keyphrase'    => __( 'Focus keyphrase', 'webquick-seo' ),
					'title'        => __( 'SEO title', 'webquick-seo' ),
					'description'  => __( 'Meta description', 'webquick-seo' ),
					'canonical'    => __( 'Canonical URL', 'webquick-seo' ),
					'canonicalHelp' => __( 'Leave blank to use the page’s own address.', 'webquick-seo' ),
					'noindex'      => __( 'Hide from search results (noindex)', 'webquick-seo' ),
					'nofollow'     => __( 'Do not follow links (nofollow)', 'webquick-seo' ),
					'search'       => __( 'Search result', 'webquick-seo' ),
					'robots'       => __( 'Search visibility', 'webquick-seo' ),
					'social'       => __( 'Social sharing', 'webquick-seo' ),
					'socialTitle'  => __( 'Social title', 'webquick-seo' ),
					'socialDesc'   => __( 'Social description', 'webquick-seo' ),
					'socialImage'  => __( 'Social image URL', 'webquick-seo' ),
					'selectImage'  => __( 'Select image', 'webquick-seo' ),
					'used'         => __( 'used', 'webquick-seo' ),
					'left'         => __( 'left', 'webquick-seo' ),
					'over'         => __( 'over', 'webquick-seo' ),
					'fromTemplate' => __( 'from template', 'webquick-seo' ),
					'noMeta'       => __( 'This content type does not allow editing SEO fields here. Use the WebQuick SEO box below the content instead.', 'webquick-seo' ),
					'moreHelp'     => __( 'Schema, link suggestions, SEO analysis and revisions are in the WebQuick SEO box below the content.', 'webquick-seo' ),
				),
			)
		);
	}
}
