<?php
/**
 * Admin menus, dashboard and settings screens.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI.
 */
class ULTSEO_Admin {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( 'ULTSEO_Settings', 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . ULTSEO_BASENAME, array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'public_site_notice' ) );
	}

	/**
	 * Register menu pages.
	 */
	public function menu() {
		$cap  = 'ultseo_manage';
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M8.5 1.5a7 7 0 1 0 4.2 12.6l4.1 4.1 1.4-1.4-4.1-4.1A7 7 0 0 0 8.5 1.5zm0 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10zM5.9 8.6h1.5v3H5.9zm2.4-1.6h1.5v4.6H8.3zm2.4-1.4h1.5v6h-1.5z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Menu icon data URI.

		add_menu_page( __( 'WebQuick SEO', 'webquick-seo' ), __( 'WebQuick SEO', 'webquick-seo' ), $cap, 'ultseo', array( $this, 'page_dashboard' ), $icon, 80.5 );
		add_submenu_page( 'ultseo', __( 'Dashboard', 'webquick-seo' ), __( 'Dashboard', 'webquick-seo' ), $cap, 'ultseo', array( $this, 'page_dashboard' ) );
		add_submenu_page( 'ultseo', __( 'Settings', 'webquick-seo' ), __( 'Settings', 'webquick-seo' ), $cap, 'ultseo-settings', array( $this, 'page_settings' ) );
		add_submenu_page( 'ultseo', __( 'Tools', 'webquick-seo' ), __( 'Tools', 'webquick-seo' ), $cap, 'ultseo-tools', array( $this, 'page_tools' ) );
	}

	/**
	 * Enqueue admin assets on our screens.
	 *
	 * @param string $hook Hook suffix.
	 */
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'ultseo' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'ultseo-admin', ULTSEO_URL . 'assets/css/admin.css', array(), ULTSEO_VERSION );
		wp_enqueue_script( 'ultseo-admin', ULTSEO_URL . 'assets/js/admin.js', array( 'jquery' ), ULTSEO_VERSION, true );
		wp_localize_script(
			'ultseo-admin',
			'ULTSEO_ADMIN',
			array(
				'selectImage' => __( 'Select image', 'webquick-seo' ),
				'useImage'    => __( 'Use this image', 'webquick-seo' ),
			)
		);
	}

	/**
	 * Plugin list links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=ultseo-settings' ) ) . '">' . esc_html__( 'Settings', 'webquick-seo' ) . '</a>' );
		return $links;
	}

	/**
	 * Plugin row meta.
	 *
	 * @param array  $meta Meta.
	 * @param string $file Plugin file.
	 * @return array
	 */
	public function row_meta( $meta, $file ) {
		if ( ULTSEO_BASENAME === $file ) {
			$meta[] = '<a href="' . esc_url( ULTSEO_DOCS_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Documentation', 'webquick-seo' ) . '</a>';
			$meta[] = '<a href="https://rankify.co.za/webquick-seo-plugin" target="_blank" rel="noopener">' . esc_html__( 'Rankify', 'webquick-seo' ) . '</a>';
		}
		return $meta;
	}

	/**
	 * Warn if the site discourages search engines.
	 */
	public function public_site_notice() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( (string) $screen->id, 'ultseo' ) || get_option( 'blog_public' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . wp_kses(
			sprintf(
				/* translators: %s: link to Reading settings */
				__( 'Your site is set to discourage search engines. Change this under %s.', 'webquick-seo' ),
				'<a href="' . esc_url( admin_url( 'options-reading.php' ) ) . '">' . esc_html__( 'Settings → Reading', 'webquick-seo' ) . '</a>'
			),
			array( 'a' => array( 'href' => array() ) )
		) . '</p></div>';
	}

	/**
	 * Shared page header.
	 *
	 * @param string $title Page title.
	 */
	public static function header( $title ) {
		$logo_custom = ULTSEO_PATH . 'assets/images/rankify-logo.png';
		$logo        = file_exists( $logo_custom ) ? 'assets/images/rankify-logo.png' : 'assets/images/webquick-seo-logo.png';
		echo '<div class="ultseo-header"><img class="ultseo-logo" src="' . esc_url( ULTSEO_URL . $logo ) . '" alt="' . esc_attr__( 'WebQuick SEO by Rankify', 'webquick-seo' ) . '" height="40" />';
		echo '<div><h1>' . esc_html( $title ) . '</h1></div>';
		echo '<span class="ultseo-version">v' . esc_html( ULTSEO_VERSION ) . '</span>';
		echo '<span class="ultseo-header-links">';
		echo '<a class="ultseo-docs" href="' . esc_url( ULTSEO_DOCS_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Documentation', 'webquick-seo' ) . '</a>';
		echo '<a class="ultseo-coffee" href="' . esc_url( ULTSEO_DONATE_URL ) . '" target="_blank" rel="noopener noreferrer">&#9749; ' . esc_html__( 'Buy me a coffee', 'webquick-seo' ) . '</a>';
		// A single, static link. Hidden automatically once a Pro add-on is active. No notices, banners or pop-ups.
		if ( ! apply_filters( 'ultseo_is_pro', false ) ) {
			echo '<a class="ultseo-gopro" href="' . esc_url( ULTSEO_PRO_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Go Pro', 'webquick-seo' ) . ' &rarr;</a>';
		}
		echo '</span></div>';
		settings_errors();
	}

	/**
	 * Dashboard.
	 */
	public function page_dashboard() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'webquick-seo' ) );
		}
		echo '<div class="wrap ultseo-wrap">';
		self::header( __( 'WebQuick SEO', 'webquick-seo' ) );

		$checks = array(
			array( (bool) get_option( 'blog_public' ), __( 'Search engines can index your site', 'webquick-seo' ), admin_url( 'options-reading.php' ) ),
			array( (bool) get_option( 'permalink_structure' ), __( 'Pretty permalinks are enabled', 'webquick-seo' ), admin_url( 'options-permalink.php' ) ),
			array( ULTSEO_Options::on( 'mod_sitemaps' ), __( 'XML sitemap is active', 'webquick-seo' ), home_url( '/sitemap.xml' ) ),
			array( '' !== trim( (string) ULTSEO_Options::get( 'org_logo' ) ) || '' !== trim( (string) ULTSEO_Options::get( 'person_image' ) ), __( 'Organisation logo is set (Knowledge Graph)', 'webquick-seo' ), admin_url( 'admin.php?page=ultseo-settings&tab=general' ) ),
			array( '' !== trim( (string) ULTSEO_Options::get( 'social_facebook' ) . ULTSEO_Options::get( 'social_twitter' ) . ULTSEO_Options::get( 'social_linkedin' ) ), __( 'At least one social profile is set', 'webquick-seo' ), admin_url( 'admin.php?page=ultseo-settings&tab=general' ) ),
			array( '' !== trim( (string) ULTSEO_Options::get( 'verify_google' ) ), __( 'Google Search Console verification added', 'webquick-seo' ), admin_url( 'admin.php?page=ultseo-settings&tab=general' ) ),
			array( '' !== trim( (string) ULTSEO_Options::get( 'og_default_image' ) ), __( 'Default social share image is set', 'webquick-seo' ), admin_url( 'admin.php?page=ultseo-settings&tab=social' ) ),
		);
		echo '<div class="ultseo-grid"><div class="ultseo-card"><h2>' . esc_html__( 'Setup checklist', 'webquick-seo' ) . '</h2><ul class="ultseo-checks">';
		foreach ( $checks as $c ) {
			echo '<li class="' . ( $c[0] ? 'ok' : 'todo' ) . '"><span aria-hidden="true">' . ( $c[0] ? '✔' : '○' ) . '</span> <a href="' . esc_url( $c[2] ) . '">' . esc_html( $c[1] ) . '</a></li>';
		}
		echo '</ul></div>';

		echo '<div class="ultseo-card"><h2>' . esc_html__( 'Quick links', 'webquick-seo' ) . '</h2><ul>';
		$links = array(
			admin_url( 'admin.php?page=ultseo-settings&tab=appearance' ) => __( 'Search appearance (titles & descriptions)', 'webquick-seo' ),
			admin_url( 'admin.php?page=ultseo-settings&tab=sitemaps' )    => __( 'Sitemaps', 'webquick-seo' ),
			admin_url( 'admin.php?page=ultseo-redirects' )                => __( 'Redirects & 404 monitor', 'webquick-seo' ),
			admin_url( 'edit.php?post_type=' . ULTSEO_Local::CPT )        => __( 'Local SEO locations', 'webquick-seo' ),
			admin_url( 'admin.php?page=ultseo-tools' )                    => __( 'Import from Yoast / Rank Math / AIOSEO / SEOPress', 'webquick-seo' ),
			ULTSEO_DOCS_URL                                               => __( 'Read the documentation', 'webquick-seo' ),
		);
		foreach ( $links as $url => $label ) {
			echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul></div></div>';

		$changes = ULTSEO_Plugin_Info::recent_changes( 3 );
		if ( '' !== $changes ) {
			echo '<div class="ultseo-card"><h2>' . esc_html__( 'What’s new', 'webquick-seo' ) . '</h2>' . wp_kses_post( $changes ) . '</div>';
		}

		echo '<div class="ultseo-card"><h2>' . esc_html__( 'Features', 'webquick-seo' ) . '</h2><table class="widefat striped"><tbody>';
		foreach ( ULTSEO_Settings::tab_fields( 'features' ) as $key => $def ) {
			echo '<tr><td>' . esc_html( $def['label'] ) . '</td><td>' . ( ULTSEO_Options::on( $key ) ? '<span class="ultseo-pill on">' . esc_html__( 'Active', 'webquick-seo' ) . '</span>' : '<span class="ultseo-pill">' . esc_html__( 'Off', 'webquick-seo' ) . '</span>' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';

		echo '<p class="ultseo-footer">' . wp_kses(
			sprintf(
				/* translators: 1: plugin version, 2: database version, 3: link to Rankify */
				__( 'WebQuick SEO version %1$s (database %2$s) — built by %3$s.', 'webquick-seo' ),
				esc_html( ULTSEO_VERSION ),
				esc_html( (string) get_option( 'ultseo_db_version', '0' ) ),
				'<a href="https://rankify.co.za/webquick-seo-plugin" target="_blank" rel="noopener">Rankify Pty Ltd</a>'
			),
			array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
			)
		) . '</p></div>';
	}

	/**
	 * Settings page with tabs.
	 */
	public function page_settings() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'webquick-seo' ) );
		}
		$tabs = ULTSEO_Settings::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selector.
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'general';
		}

		echo '<div class="wrap ultseo-wrap">';
		self::header( __( 'Settings', 'webquick-seo' ) );
		echo '<nav class="nav-tab-wrapper ultseo-tabs">';
		foreach ( $tabs as $slug => $label ) {
			printf(
				'<a href="%s" class="nav-tab%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=ultseo-settings&tab=' . $slug ) ),
				$slug === $tab ? ' nav-tab-active' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';

		echo '<form method="post" action="options.php">';
		settings_fields( ULTSEO_Settings::GROUP );
		echo '<input type="hidden" name="' . esc_attr( ULTSEO_Options::KEY ) . '[_tab]" value="' . esc_attr( $tab ) . '" />';

		foreach ( ULTSEO_Settings::sections( $tab ) as $section ) {
			echo '<h2 class="ultseo-section-title">' . esc_html( $section['title'] ) . '</h2>';
			if ( ! empty( $section['desc'] ) ) {
				echo '<p class="description">' . esc_html( $section['desc'] ) . '</p>';
			}
			echo '<table class="form-table" role="presentation"><tbody>';
			foreach ( $section['fields'] as $key => $def ) {
				echo '<tr><th scope="row"><label for="ultseo_' . esc_attr( $key ) . '">' . esc_html( $def['label'] ) . '</label></th><td>';
				$this->field( $key, $def );
				if ( ! empty( $def['desc'] ) ) {
					echo '<p class="description">' . esc_html( $def['desc'] ) . '</p>';
				}
				echo '</td></tr>';
			}
			echo '</tbody></table>';
		}
		submit_button();
		echo '</form></div>';
	}

	/**
	 * Render one field.
	 *
	 * @param string $key Key.
	 * @param array  $def Definition.
	 */
	private function field( $key, $def ) {
		$name = ULTSEO_Options::KEY . '[' . $key . ']';
		$id   = 'ultseo_' . $key;
		$val  = ULTSEO_Options::get( $key );

		switch ( $def['type'] ) {
			case 'checkbox':
				echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( '1', (string) $val, false ) . ' />';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $def['options'] as $v => $label ) {
					echo '<option value="' . esc_attr( $v ) . '"' . selected( (string) $val, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;
			case 'checkboxes':
				$val = (array) $val;
				echo '<fieldset id="' . esc_attr( $id ) . '">';
				foreach ( $def['options'] as $v => $label ) {
					echo '<label class="ultseo-check"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $v ) . '"' . checked( in_array( (string) $v, array_map( 'strval', $val ), true ), true, false ) . ' /> ' . esc_html( $label ) . '</label><br />';
				}
				echo '</fieldset>';
				break;
			case 'textarea':
				echo '<textarea class="large-text" rows="' . esc_attr( (string) ( $def['rows'] ?? 3 ) ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . ( ! empty( $def['placeholder'] ) ? ' placeholder="' . esc_attr( $def['placeholder'] ) . '"' : '' ) . '>' . esc_textarea( (string) $val ) . '</textarea>';
				break;
			case 'number':
				echo '<input type="number" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $val ) . '" min="' . esc_attr( (string) ( $def['min'] ?? 0 ) ) . '" max="' . esc_attr( (string) ( $def['max'] ?? 999999 ) ) . '" />';
				break;
			case 'image':
				echo '<div class="ultseo-image-field"><input type="url" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $val ) . '" /> ';
				echo '<button type="button" class="button ultseo-pick-image">' . esc_html__( 'Select image', 'webquick-seo' ) . '</button>';
				if ( $val ) {
					echo '<br /><img src="' . esc_url( (string) $val ) . '" alt="" class="ultseo-image-preview" />';
				}
				echo '</div>';
				break;
			case 'url':
				echo '<input type="url" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $val ) . '" />';
				break;
			default:
				echo '<input type="text" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $val ) . '"' . ( ! empty( $def['placeholder'] ) ? ' placeholder="' . esc_attr( $def['placeholder'] ) . '"' : '' ) . ' />';
		}
	}

	/**
	 * Tools page.
	 */
	public function page_tools() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'webquick-seo' ) );
		}
		echo '<div class="wrap ultseo-wrap">';
		self::header( __( 'Tools', 'webquick-seo' ) );
		ULTSEO_Importer::render();
		echo '</div>';
	}
}
