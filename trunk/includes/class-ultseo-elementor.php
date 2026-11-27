<?php
/**
 * Elementor integration: an "WebQuick SEO" section in Page Settings.
 *
 * Values are stored in Elementor's page settings while editing and synced to
 * WebQuick SEO's normal post meta on save, so everything else (titles, schema,
 * sitemaps, scores) reads one source of truth. WebQuick SEO's meta is the master
 * copy: it is loaded into the editor each time a page is opened.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

/**
 * Elementor panel.
 */
class ULTSEO_Elementor {

	/**
	 * Elementor control id => [ post meta key, kind ].
	 *
	 * @return array
	 */
	private static function map() {
		return array(
			'ultseo_keyphrase'      => array( '_ultseo_keyphrase', 'text' ),
			'ultseo_title'          => array( '_ultseo_title', 'text' ),
			'ultseo_description'    => array( '_ultseo_description', 'text' ),
			'ultseo_canonical'      => array( '_ultseo_canonical', 'text' ),
			'ultseo_noindex'        => array( '_ultseo_noindex', 'switch' ),
			'ultseo_nofollow'       => array( '_ultseo_nofollow', 'switch' ),
			'ultseo_og_title'       => array( '_ultseo_og_title', 'text' ),
			'ultseo_og_description' => array( '_ultseo_og_description', 'text' ),
			'ultseo_og_image'       => array( '_ultseo_og_image', 'media' ),
		);
	}

	/**
	 * Hook in.
	 */
	public function __construct() {
		update_option( 'ultseo_elementor_boot', time(), false );
		add_action( 'elementor/documents/register_controls', array( $this, 'controls' ) );
		add_action( 'elementor/editor/init', array( $this, 'load_into_editor' ) );
		add_action( 'elementor/document/after_save', array( $this, 'sync_on_save' ), 20, 2 );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'editor_assets' ) );
	}

	/**
	 * Character counters for the SEO title and description inside the Elementor editor.
	 */
	public function editor_assets() {
		$post_id = 0;
		if ( isset( \Elementor\Plugin::$instance->editor ) && method_exists( \Elementor\Plugin::$instance->editor, 'get_post_id' ) ) {
			$post_id = (int) \Elementor\Plugin::$instance->editor->get_post_id();
		}
		if ( ! $this->applies( $post_id ) ) {
			return;
		}
		$type = get_post_type( $post_id );
		wp_enqueue_style( 'ultseo-elementor', ULTSEO_URL . 'assets/css/elementor-editor.css', array(), ULTSEO_VERSION );
		wp_enqueue_script( 'ultseo-elementor', ULTSEO_URL . 'assets/js/elementor-counters.js', array( 'jquery' ), ULTSEO_VERSION, true );
		wp_localize_script(
			'ultseo-elementor',
			'ULTSEO_EL',
			array(
				'siteTitle' => ULTSEO_Options::get( 'site_name' ) ? ULTSEO_Options::get( 'site_name' ) : get_bloginfo( 'name' ),
				'tagline'   => get_bloginfo( 'description' ),
				'sep'       => ULTSEO_Utils::separator(),
				'titleTpl'  => ULTSEO_Options::get( 'pt_title_' . $type ),
				'descTpl'   => ULTSEO_Options::get( 'pt_desc_' . $type ),
				'postTitle' => get_the_title( $post_id ),
				'i18n'      => array(
					'used'         => __( 'used', 'webquick-seo' ),
					'left'         => __( 'left', 'webquick-seo' ),
					'over'         => __( 'over', 'webquick-seo' ),
					'fromTemplate' => __( 'from template', 'webquick-seo' ),
				),
			)
		);
	}

	/**
	 * Record what happened the last time Elementor asked for our controls (shown on the Tools page).
	 *
	 * @param int    $post_id Post ID.
	 * @param string $class   Document class.
	 * @param string $result  registered|skipped.
	 */
	private static function diag( $post_id, $class, $result ) {
		$why = '';
		if ( 'skipped' === $result ) {
			if ( ! $post_id ) {
				$why = 'no post ID';
			} elseif ( ! in_array( get_post_type( $post_id ), ULTSEO_Score::types(), true ) ) {
				$why = 'post type "' . get_post_type( $post_id ) . '" has the SEO box disabled or is not public';
			} elseif ( ! ULTSEO_Utils::user_can_edit_seo( $post_id ) ) {
				$why = 'current user may not edit SEO fields';
			} else {
				$why = 'document type has no controls support';
			}
		}
		update_option(
			'ultseo_elementor_diag',
			array(
				'time'    => time(),
				'post_id' => (int) $post_id,
				'class'   => sanitize_text_field( $class ),
				'result'  => $result,
				'why'     => $why,
				'version' => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '',
			),
			false
		);
	}

	/**
	 * Whether a post gets the panel.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	private function applies( $post_id ) {
		return $post_id
			&& in_array( get_post_type( $post_id ), ULTSEO_Score::types(), true )
			&& ULTSEO_Utils::user_can_edit_seo( $post_id );
	}

	/**
	 * Add the controls.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public function controls( $document ) {
		$post_id = method_exists( $document, 'get_main_id' ) ? (int) $document->get_main_id() : 0;
		// Not restricted to one Elementor document class: newer Elementor versions reorganise
		// document types. The post-type check in applies() keeps templates and headers out.
		if ( ! method_exists( $document, 'start_controls_section' ) || ! $this->applies( $post_id ) ) {
			self::diag( $post_id, get_class( $document ), 'skipped' );
			return;
		}
		self::diag( $post_id, get_class( $document ), 'registered' );
		$res     = ULTSEO_Score::calculate( $post_id );

		$document->start_controls_section(
			'ultseo_section',
			array(
				'label' => __( 'WebQuick SEO', 'webquick-seo' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);

		$note = null === $res['score']
			? esc_html__( 'Score: not scored (page is hidden from search engines).', 'webquick-seo' )
			: sprintf(
				/* translators: %d: score */
				esc_html__( 'SEO score: %d/100 (as of the last save).', 'webquick-seo' ),
				(int) $res['score']
			);
		if ( $res['tips'] && null !== $res['score'] ) {
			$note .= '<br>' . esc_html__( 'To improve:', 'webquick-seo' ) . ' ' . esc_html( implode( ' ', array_slice( $res['tips'], 0, 3 ) ) );
		}
		$document->add_control(
			'ultseo_score_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => $note,
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		$document->add_control(
			'ultseo_loaded',
			array(
				'type'    => Controls_Manager::HIDDEN,
				'default' => '',
			)
		);
		$document->add_control(
			'ultseo_keyphrase',
			array(
				'label'       => __( 'Focus keyphrase', 'webquick-seo' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$document->add_control(
			'ultseo_title',
			array(
				'label'       => __( 'SEO title', 'webquick-seo' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => __( 'Leave blank to use the template from WebQuick SEO settings. Tags: {post_title} {site_title} {sep}', 'webquick-seo' ),
			)
		);
		$document->add_control(
			'ultseo_description',
			array(
				'label'       => __( 'Meta description', 'webquick-seo' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'label_block' => true,
				'description' => __( 'Aim for 70–160 characters.', 'webquick-seo' ),
			)
		);
		$document->add_control(
			'ultseo_canonical',
			array(
				'label'       => __( 'Canonical URL', 'webquick-seo' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$document->add_control(
			'ultseo_noindex',
			array(
				'label'        => __( 'Hide from search results (noindex)', 'webquick-seo' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$document->add_control(
			'ultseo_nofollow',
			array(
				'label'        => __( 'Do not follow links (nofollow)', 'webquick-seo' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$document->add_control(
			'ultseo_social_heading',
			array(
				'label'     => __( 'Social sharing', 'webquick-seo' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$document->add_control(
			'ultseo_og_title',
			array(
				'label'       => __( 'Social title', 'webquick-seo' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$document->add_control(
			'ultseo_og_description',
			array(
				'label'       => __( 'Social description', 'webquick-seo' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 3,
				'label_block' => true,
			)
		);
		$document->add_control(
			'ultseo_og_image',
			array(
				'label'   => __( 'Social image', 'webquick-seo' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => '' ),
			)
		);

		$document->end_controls_section();
	}

	/**
	 * Copy WebQuick SEO meta into Elementor's page settings when the editor opens,
	 * so values set in the classic editor box (or imported) show up here.
	 */
	public function load_into_editor() {
		$post_id = 0;
		if ( isset( \Elementor\Plugin::$instance->editor ) && method_exists( \Elementor\Plugin::$instance->editor, 'get_post_id' ) ) {
			$post_id = (int) \Elementor\Plugin::$instance->editor->get_post_id();
		}
		if ( ! $post_id && isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only; capability checked below.
			$post_id = absint( $_GET['post'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( ! $this->applies( $post_id ) ) {
			return;
		}
		$settings = get_post_meta( $post_id, '_elementor_page_settings', true );
		$settings = is_array( $settings ) ? $settings : array();
		$before   = $settings;

		foreach ( self::map() as $control => $def ) {
			$val = get_post_meta( $post_id, $def[0], true );
			if ( 'switch' === $def[1] ) {
				$settings[ $control ] = $val ? 'yes' : '';
			} elseif ( 'media' === $def[1] ) {
				$settings[ $control ] = array(
					'url' => (string) $val,
					'id'  => '',
				);
			} else {
				$settings[ $control ] = (string) $val;
			}
		}
		// Marker: this editing session has our values, so saving may sync them back.
		$settings['ultseo_loaded'] = '1';
		if ( $settings !== $before ) {
			update_post_meta( $post_id, '_elementor_page_settings', $settings );
		}
	}

	/**
	 * After Elementor saves, copy the SEO fields to WebQuick SEO's post meta.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @param array                         $data     Saved data.
	 */
	public function sync_on_save( $document, $data ) {
		$post_id = (int) $document->get_main_id();
		if ( ! $this->applies( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$settings  = get_post_meta( $post_id, '_elementor_page_settings', true );
		$settings  = is_array( $settings ) ? $settings : array();
		$callbacks = ULTSEO_Meta_Fields::post_keys();

		// DATA SAFETY: only copy anything back when this editing session actually loaded our
		// panel (it carries the marker). If the panel did not load, Elementor's settings simply
		// lack our fields, and treating "missing" as "cleared" would delete saved SEO data.
		if ( '1' !== (string) ( $settings['ultseo_loaded'] ?? '' ) ) {
			return;
		}
		// Remove the marker straight away so a later session that fails to load the panel
		// cannot copy stale values over newer ones.
		unset( $settings['ultseo_loaded'] );
		update_post_meta( $post_id, '_elementor_page_settings', $settings );

		foreach ( self::map() as $control => $def ) {
			$raw = $settings[ $control ] ?? '';
			if ( 'media' === $def[1] ) {
				$raw = is_array( $raw ) ? (string) ( $raw['url'] ?? '' ) : '';
			} elseif ( 'switch' === $def[1] ) {
				$raw = 'yes' === $raw ? '1' : '';
			} else {
				$raw = is_scalar( $raw ) ? (string) $raw : '';
			}
			$val = call_user_func( $callbacks[ $def[0] ], $raw );
			if ( '' === $val || 0 === $val ) {
				delete_post_meta( $post_id, $def[0] );
			} else {
				update_post_meta( $post_id, $def[0], $val );
			}
		}
		ULTSEO_Score::refresh( $post_id );
		ULTSEO_Sitemap::bump();
	}
}
