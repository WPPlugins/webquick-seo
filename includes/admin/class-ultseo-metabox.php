<?php
/**
 * Post editor SEO box: preview, analysis, social, schema, advanced, links, revisions.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta box.
 */
class ULTSEO_Metabox {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_ultseo_restore_revision', array( $this, 'restore' ) );
	}

	/**
	 * Post types with the box.
	 *
	 * @return string[]
	 */
	private function types() {
		$out = array();
		foreach ( ULTSEO_Settings::post_types() as $pt ) {
			if ( ULTSEO_Options::on( 'pt_metabox_' . $pt->name ) ) {
				$out[] = $pt->name;
			}
		}
		return $out;
	}

	/**
	 * Add the box.
	 */
	public function add() {
		if ( ! ULTSEO_Utils::user_can_edit_seo() ) {
			return;
		}
		add_meta_box( 'ultseo_metabox', __( 'WebQuick SEO', 'webquick-seo' ), array( $this, 'render' ), $this->types(), 'normal', 'high' );
	}

	/**
	 * Enqueue editor assets.
	 *
	 * @param string $hook Hook.
	 */
	public function assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, $this->types(), true ) || ! ULTSEO_Utils::user_can_edit_seo() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'ultseo-metabox', ULTSEO_URL . 'assets/css/metabox.css', array(), ULTSEO_VERSION );
		wp_enqueue_script( 'ultseo-metabox', ULTSEO_URL . 'assets/js/metabox.js', array( 'jquery', 'wp-api-fetch', 'wp-i18n' ), ULTSEO_VERSION, true );
		wp_set_script_translations( 'ultseo-metabox', 'webquick-seo', ULTSEO_PATH . 'languages' );
		$sep = ULTSEO_Utils::separator();
		wp_localize_script(
			'ultseo-metabox',
			'ULTSEO_MB',
			array(
				'postId'    => get_the_ID(),
				'sep'       => $sep,
				'siteTitle' => ULTSEO_Options::get( 'site_name' ) ? ULTSEO_Options::get( 'site_name' ) : get_bloginfo( 'name' ),
				'tagline'   => get_bloginfo( 'description' ),
				'titleTpl'  => ULTSEO_Options::get( 'pt_title_' . $screen->post_type ),
				'descTpl'   => ULTSEO_Options::get( 'pt_desc_' . $screen->post_type ),
				'home'      => home_url( '/' ),
				'english'   => ULTSEO_Utils::is_english(),
				'linkAssistant' => ULTSEO_Options::on( 'mod_linkassistant' ),
				'i18n'      => array(
					'good'      => __( 'Good', 'webquick-seo' ),
					'ok'        => __( 'Needs improvement', 'webquick-seo' ),
					'bad'       => __( 'Problem', 'webquick-seo' ),
					'seo'       => __( 'SEO analysis', 'webquick-seo' ),
					'read'      => __( 'Readability', 'webquick-seo' ),
					'headline'  => __( 'Headline score', 'webquick-seo' ),
					'noKey'     => __( 'Add a focus keyphrase to see keyphrase checks.', 'webquick-seo' ),
					'copy'      => __( 'Copy link', 'webquick-seo' ),
					'copied'    => __( 'Copied!', 'webquick-seo' ),
					'none'      => __( 'No suggestions found.', 'webquick-seo' ),
					'select'    => __( 'Select image', 'webquick-seo' ),
					'used'      => __( 'used', 'webquick-seo' ),
					'left'      => __( 'left', 'webquick-seo' ),
					'over'      => __( 'over', 'webquick-seo' ),
					'fromTemplate' => __( 'from template', 'webquick-seo' ),
				),
			)
		);
	}

	/**
	 * Fields saved from the box (POST name => meta key).
	 *
	 * @return array
	 */
	private function map() {
		return array(
			'title'          => '_ultseo_title',
			'description'    => '_ultseo_description',
			'keyphrase'      => '_ultseo_keyphrase',
			'canonical'      => '_ultseo_canonical',
			'noindex'        => '_ultseo_noindex',
			'nofollow'       => '_ultseo_nofollow',
			'noarchive'      => '_ultseo_noarchive',
			'nosnippet'      => '_ultseo_nosnippet',
			'og_title'       => '_ultseo_og_title',
			'og_description' => '_ultseo_og_description',
			'og_image'       => '_ultseo_og_image',
			'tw_title'       => '_ultseo_tw_title',
			'tw_description' => '_ultseo_tw_description',
			'tw_image'       => '_ultseo_tw_image',
			'primary_term'   => '_ultseo_primary_term',
			'schema_type'    => '_ultseo_schema_type',
			'schema_custom'  => '_ultseo_schema_custom',
		);
	}

	/**
	 * Small helper to print a labelled text field.
	 *
	 * @param string $name  Field name.
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param string $type  input|textarea.
	 * @param string $id_extra Extra id.
	 */
	private function row( $name, $label, $value, $type = 'input', $id_extra = '' ) {
		$id = 'ultseo_' . $name;
		echo '<p class="ultseo-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		if ( 'textarea' === $type ) {
			echo '<textarea id="' . esc_attr( $id ) . '" name="ultseo[' . esc_attr( $name ) . ']" rows="3">' . esc_textarea( $value ) . '</textarea>';
		} elseif ( 'image' === $type ) {
			echo '<span class="ultseo-image-row"><input type="url" id="' . esc_attr( $id ) . '" name="ultseo[' . esc_attr( $name ) . ']" value="' . esc_attr( $value ) . '" /> <button type="button" class="button ultseo-pick-image">' . esc_html__( 'Select', 'webquick-seo' ) . '</button></span>';
		} else {
			echo '<input type="text" id="' . esc_attr( $id ) . '" name="ultseo[' . esc_attr( $name ) . ']" value="' . esc_attr( $value ) . '" />';
		}
		echo wp_kses_post( $id_extra ) . '</p>';
	}

	/**
	 * Render.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render( $post ) {
		wp_nonce_field( 'ultseo_metabox_save', 'ultseo_metabox_nonce' );
		$m = array();
		foreach ( $this->map() as $name => $key ) {
			$m[ $name ] = get_post_meta( $post->ID, $key, true );
		}
		$schema_data = get_post_meta( $post->ID, '_ultseo_schema_data', true );
		$schema_data = is_array( $schema_data ) ? $schema_data : array();

		echo '<div class="ultseo-mb" data-post-type="' . esc_attr( $post->post_type ) . '">';
		echo '<div class="ultseo-mb-tabs" role="tablist">';
		$tabs = array(
			'general'  => __( 'General', 'webquick-seo' ),
			'social'   => __( 'Social', 'webquick-seo' ),
			'schema'   => __( 'Schema', 'webquick-seo' ),
			'advanced' => __( 'Advanced', 'webquick-seo' ),
		);
		if ( ULTSEO_Options::on( 'mod_linkassistant' ) ) {
			$tabs['links'] = __( 'Links', 'webquick-seo' );
		}
		if ( ULTSEO_Options::on( 'mod_revisions' ) ) {
			$tabs['revisions'] = __( 'Revisions', 'webquick-seo' );
		}
		$first = true;
		foreach ( $tabs as $slug => $label ) {
			echo '<button type="button" role="tab" class="ultseo-mb-tab' . ( $first ? ' active' : '' ) . '" data-tab="' . esc_attr( $slug ) . '">' . esc_html( $label ) . '</button>';
			$first = false;
		}
		echo '</div>';

		// General.
		echo '<div class="ultseo-mb-panel active" data-panel="general">';
		echo '<div class="ultseo-serp" aria-label="' . esc_attr__( 'Search result preview', 'webquick-seo' ) . '"><div class="ultseo-serp-url"></div><div class="ultseo-serp-title"></div><div class="ultseo-serp-desc"></div></div>';
		$this->row( 'keyphrase', __( 'Focus keyphrase', 'webquick-seo' ), (string) $m['keyphrase'] );
		$this->row( 'title', __( 'SEO title', 'webquick-seo' ), (string) $m['title'], 'input', '<span class="ultseo-count" data-for="ultseo_title" data-min="30" data-max="60" aria-live="polite"></span><span class="description">' . esc_html__( 'Smart tags: {post_title} {site_title} {tagline} {sep} {category} {author} {year}', 'webquick-seo' ) . '</span>' );
		$this->row( 'description', __( 'Meta description', 'webquick-seo' ), (string) $m['description'], 'textarea', '<span class="ultseo-count" data-for="ultseo_description" data-min="70" data-max="160" aria-live="polite"></span>' );
		echo '<div class="ultseo-analysis"><div class="ultseo-headline"></div><h4>' . esc_html__( 'SEO analysis', 'webquick-seo' ) . '</h4><ul class="ultseo-checks seo"></ul><h4>' . esc_html__( 'Readability', 'webquick-seo' ) . '</h4><ul class="ultseo-checks read"></ul></div>';
		echo '</div>';

		// Social.
		echo '<div class="ultseo-mb-panel" data-panel="social">';
		echo '<h4>' . esc_html__( 'Facebook / Open Graph', 'webquick-seo' ) . '</h4>';
		$this->row( 'og_title', __( 'Title', 'webquick-seo' ), (string) $m['og_title'] );
		$this->row( 'og_description', __( 'Description', 'webquick-seo' ), (string) $m['og_description'], 'textarea' );
		$this->row( 'og_image', __( 'Image URL', 'webquick-seo' ), (string) $m['og_image'], 'image' );
		echo '<h4>' . esc_html__( 'X (Twitter)', 'webquick-seo' ) . '</h4>';
		$this->row( 'tw_title', __( 'Title', 'webquick-seo' ), (string) $m['tw_title'] );
		$this->row( 'tw_description', __( 'Description', 'webquick-seo' ), (string) $m['tw_description'], 'textarea' );
		$this->row( 'tw_image', __( 'Image URL', 'webquick-seo' ), (string) $m['tw_image'], 'image' );
		echo '</div>';

		// Schema.
		echo '<div class="ultseo-mb-panel" data-panel="schema">';
		$default_type = ULTSEO_Options::get( 'pt_schema_' . $post->post_type );
		echo '<p class="ultseo-field"><label for="ultseo_schema_type">' . esc_html__( 'Schema type', 'webquick-seo' ) . '</label><select id="ultseo_schema_type" name="ultseo[schema_type]">';
		echo '<option value="default"' . selected( (string) $m['schema_type'], '', false ) . '>' . esc_html( sprintf( /* translators: %s: default type */ __( 'Default (%s)', 'webquick-seo' ), $default_type ) ) . '</option>';
		echo '<option value="none"' . selected( (string) $m['schema_type'], 'none', false ) . '>' . esc_html__( 'None', 'webquick-seo' ) . '</option>';
		foreach ( ULTSEO_Schema::article_types() as $t => $label ) {
			echo '<option value="' . esc_attr( $t ) . '"' . selected( (string) $m['schema_type'], $t, false ) . '>' . esc_html( $label ) . '</option>';
		}
		foreach ( ULTSEO_Schema::types() as $t => $def ) {
			echo '<option value="' . esc_attr( $t ) . '"' . selected( (string) $m['schema_type'], $t, false ) . '>' . esc_html( $def['label'] ) . '</option>';
		}
		echo '</select></p>';
		foreach ( ULTSEO_Schema::types() as $t => $def ) {
			echo '<div class="ultseo-schema-fields" data-type="' . esc_attr( $t ) . '" hidden><h4>' . esc_html( $def['label'] ) . '</h4>';
			foreach ( $def['fields'] as $k => $f ) {
				$v  = $schema_data[ $t ][ $k ] ?? '';
				$id = 'ultseo_sd_' . $t . '_' . $k;
				echo '<p class="ultseo-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[0] ) . '</label>';
				if ( 'textarea' === $f[1] ) {
					echo '<textarea id="' . esc_attr( $id ) . '" name="ultseo_sd[' . esc_attr( $t ) . '][' . esc_attr( $k ) . ']" rows="3">' . esc_textarea( (string) $v ) . '</textarea>';
				} else {
					echo '<input type="' . ( 'url' === $f[1] ? 'url' : 'text' ) . '" id="' . esc_attr( $id ) . '" name="ultseo_sd[' . esc_attr( $t ) . '][' . esc_attr( $k ) . ']" value="' . esc_attr( (string) $v ) . '" />';
				}
				echo '</p>';
			}
			echo '</div>';
		}
		$this->row( 'schema_custom', __( 'Custom JSON-LD (advanced)', 'webquick-seo' ), (string) $m['schema_custom'], 'textarea', '<span class="description">' . esc_html__( 'Paste a JSON-LD object (without the script tags). Invalid JSON is discarded.', 'webquick-seo' ) . '</span>' );
		echo '</div>';

		// Advanced.
		echo '<div class="ultseo-mb-panel" data-panel="advanced">';
		foreach ( array(
			'noindex'   => __( 'Hide from search results (noindex)', 'webquick-seo' ),
			'nofollow'  => __( 'Do not follow links (nofollow)', 'webquick-seo' ),
			'noarchive' => __( 'No cached copy (noarchive)', 'webquick-seo' ),
			'nosnippet' => __( 'No text snippet (nosnippet)', 'webquick-seo' ),
		) as $k => $label ) {
			echo '<p><label><input type="checkbox" name="ultseo[' . esc_attr( $k ) . ']" value="1"' . checked( (bool) $m[ $k ], true, false ) . ' /> ' . esc_html( $label ) . '</label></p>';
		}
		$this->row( 'canonical', __( 'Canonical URL', 'webquick-seo' ), (string) $m['canonical'] );
		$cat_tax = '';
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $tax ) {
			if ( $tax->public && $tax->hierarchical ) {
				$cat_tax = $tax->name;
				break;
			}
		}
		if ( $cat_tax ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $cat_tax,
					'hide_empty' => false,
					'number'     => 200,
				)
			);
			if ( ! is_wp_error( $terms ) && $terms ) {
				echo '<p class="ultseo-field"><label for="ultseo_primary_term">' . esc_html__( 'Primary category', 'webquick-seo' ) . '</label><select id="ultseo_primary_term" name="ultseo[primary_term]"><option value="0">' . esc_html__( 'Automatic', 'webquick-seo' ) . '</option>';
				foreach ( $terms as $t ) {
					echo '<option value="' . esc_attr( (string) $t->term_id ) . '"' . selected( (int) $m['primary_term'], $t->term_id, false ) . '>' . esc_html( $t->name ) . '</option>';
				}
				echo '</select></p>';
			}
		}
		echo '</div>';

		// Link suggestions.
		if ( isset( $tabs['links'] ) ) {
			echo '<div class="ultseo-mb-panel" data-panel="links"><p class="description">' . esc_html__( 'Internal link suggestions based on your focus keyphrase (or title).', 'webquick-seo' ) . '</p><p><button type="button" class="button ultseo-find-links">' . esc_html__( 'Find link suggestions', 'webquick-seo' ) . '</button></p><ul class="ultseo-links"></ul></div>';
		}

		// Revisions.
		if ( isset( $tabs['revisions'] ) ) {
			echo '<div class="ultseo-mb-panel" data-panel="revisions">';
			$revs = get_post_meta( $post->ID, '_ultseo_revisions', true );
			$revs = is_array( $revs ) ? array_reverse( $revs, true ) : array();
			if ( ! $revs ) {
				echo '<p>' . esc_html__( 'No SEO revisions yet. A snapshot is stored whenever the SEO fields change.', 'webquick-seo' ) . '</p>';
			} else {
				echo '<table class="widefat striped"><tbody>';
				foreach ( $revs as $i => $rev ) {
					$url = wp_nonce_url( add_query_arg( array( 'action' => 'ultseo_restore_revision', 'post' => $post->ID, 'rev' => (int) $i ), admin_url( 'admin-post.php' ) ), 'ultseo_restore_' . $post->ID . '_' . (int) $i );
					echo '<tr><td>' . esc_html( wp_date( 'Y-m-d H:i', (int) $rev['time'] ) ) . '</td><td>' . esc_html( (string) ( $rev['data']['_ultseo_title'] ?? '' ) ) . '</td><td><a href="' . esc_url( $url ) . '">' . esc_html__( 'Restore', 'webquick-seo' ) . '</a></td></tr>';
				}
				echo '</tbody></table>';
			}
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Save.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['ultseo_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ultseo_metabox_nonce'] ) ), 'ultseo_metabox_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! ULTSEO_Utils::user_can_edit_seo( $post_id ) ) {
			return;
		}
		$in = isset( $_POST['ultseo'] ) && is_array( $_POST['ultseo'] ) ? wp_unslash( $_POST['ultseo'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised per key below.

		// Snapshot before changing.
		$before = array();
		foreach ( $this->map() as $key ) {
			$before[ $key ] = get_post_meta( $post_id, $key, true );
		}

		$callbacks = ULTSEO_Meta_Fields::post_keys();
		$after     = array();
		foreach ( $this->map() as $name => $key ) {
			$raw = $in[ $name ] ?? '';
			$val = is_scalar( $raw ) ? call_user_func( $callbacks[ $key ], (string) $raw ) : '';
			if ( '_ultseo_schema_type' === $key && ( 'default' === $val || '' === $val ) ) {
				$val = '';
			}
			if ( '_ultseo_schema_type' === $key && '' !== $val && 'none' !== $val && ! isset( ULTSEO_Schema::article_types()[ $val ] ) && ! isset( ULTSEO_Schema::types()[ $val ] ) ) {
				$val = '';
			}
			$after[ $key ] = $val;
			if ( '' === $val || 0 === $val ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $val );
			}
		}

		// Per-type schema data.
		$sd_in = isset( $_POST['ultseo_sd'] ) && is_array( $_POST['ultseo_sd'] ) ? wp_unslash( $_POST['ultseo_sd'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised per key below.
		$sd    = array();
		foreach ( ULTSEO_Schema::types() as $t => $def ) {
			foreach ( $def['fields'] as $k => $f ) {
				$raw = isset( $sd_in[ $t ][ $k ] ) && is_scalar( $sd_in[ $t ][ $k ] ) ? (string) $sd_in[ $t ][ $k ] : '';
				if ( '' === trim( $raw ) ) {
					continue;
				}
				$sd[ $t ][ $k ] = 'textarea' === $f[1] ? sanitize_textarea_field( $raw ) : ( 'url' === $f[1] ? esc_url_raw( $raw ) : sanitize_text_field( $raw ) );
			}
		}
		if ( $sd ) {
			update_post_meta( $post_id, '_ultseo_schema_data', $sd );
		} else {
			delete_post_meta( $post_id, '_ultseo_schema_data' );
		}

		// SEO revisions.
		if ( ULTSEO_Options::on( 'mod_revisions' ) && $before !== array_merge( $before, $after ) ) {
			$changed = false;
			foreach ( $after as $k => $v ) {
				if ( (string) $v !== (string) $before[ $k ] ) {
					$changed = true;
					break;
				}
			}
			if ( $changed && array_filter( $before ) ) {
				$revs   = get_post_meta( $post_id, '_ultseo_revisions', true );
				$revs   = is_array( $revs ) ? $revs : array();
				$revs[] = array(
					'time' => time(),
					'data' => $before,
				);
				$max = max( 1, (int) ULTSEO_Options::get( 'revisions_max' ) );
				update_post_meta( $post_id, '_ultseo_revisions', array_slice( $revs, -$max ) );
			}
		}
		ULTSEO_Sitemap::bump();
	}

	/**
	 * Restore an SEO revision.
	 */
	public function restore() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$index   = isset( $_GET['rev'] ) ? absint( $_GET['rev'] ) : 0;
		check_admin_referer( 'ultseo_restore_' . $post_id . '_' . $index );
		if ( ! ULTSEO_Utils::user_can_edit_seo( $post_id ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'webquick-seo' ), '', array( 'response' => 403 ) );
		}
		$revs = get_post_meta( $post_id, '_ultseo_revisions', true );
		if ( is_array( $revs ) && isset( $revs[ $index ] ) ) {
			$callbacks = ULTSEO_Meta_Fields::post_keys();
			foreach ( (array) $revs[ $index ]['data'] as $key => $val ) {
				if ( ! isset( $callbacks[ $key ] ) ) {
					continue;
				}
				$val = call_user_func( $callbacks[ $key ], (string) $val );
				if ( '' === $val || 0 === $val ) {
					delete_post_meta( $post_id, $key );
				} else {
					update_post_meta( $post_id, $key, $val );
				}
			}
		}
		wp_safe_redirect( get_edit_post_link( $post_id, 'raw' ) );
		exit;
	}
}
