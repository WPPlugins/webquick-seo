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
		add_action( 'admin_menu', array( $this, 'order_menu' ), 9999 );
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
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M8.5 1.5a7 7 0 1 0 4.2 12.6l4.1 4.1 1.4-1.4-4.1-4.1A7 7 0 0 0 8.5 1.5zm0 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10zM5.9 8.6h1.5v3H5.9zm2.4-1.6h1.5v4.6H8.3zm2.4-1.4h1.5v6h-1.5z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Menu icon data URI.

		add_menu_page( __( 'WebQuick SEO', 'webquick-seo' ), __( 'WebQuick SEO', 'webquick-seo' ), $cap, 'ultseo', array( $this, 'page_dashboard' ), $icon, 80.5 );
		add_submenu_page( 'ultseo', __( 'Dashboard', 'webquick-seo' ), __( 'Dashboard', 'webquick-seo' ), $cap, 'ultseo', array( $this, 'page_dashboard' ) );
		add_submenu_page( 'ultseo', __( 'Settings', 'webquick-seo' ), __( 'Settings', 'webquick-seo' ), $cap, 'ultseo-settings', array( $this, 'page_settings' ) );
		add_submenu_page( 'ultseo', __( 'Tools', 'webquick-seo' ), __( 'Tools', 'webquick-seo' ), $cap, 'ultseo-tools', array( $this, 'page_tools' ) );
		add_submenu_page( 'ultseo', __( 'Documentation', 'webquick-seo' ), __( 'Documentation', 'webquick-seo' ), $cap, 'ultseo-docs', array( $this, 'page_docs' ) );
		if ( ! $this->is_pro() ) {
			add_submenu_page( 'ultseo', __( 'Go Pro', 'webquick-seo' ), __( 'Go Pro', 'webquick-seo' ), $cap, 'ultseo-go-pro', array( $this, 'page_gopro' ) );
		}
	}

	/**
	 * Whether a Pro add-on is active.
	 *
	 * @return bool
	 */
	private function is_pro() {
		return (bool) apply_filters( 'ultseo_is_pro', false );
	}

	/**
	 * Order the submenu: Dashboard first, then every other item A to Z.
	 *
	 * This runs late so it also covers items added by other code, such as the Locations
	 * post type (registered by WordPress earlier than our own pages) and the Pro add-on.
	 */
	public function order_menu() {
		global $submenu;
		if ( empty( $submenu['ultseo'] ) || ! is_array( $submenu['ultseo'] ) ) {
			return;
		}
		$first = array();
		$rest  = array();
		foreach ( $submenu['ultseo'] as $item ) {
			if ( 'ultseo' === $item[2] ) {
				$first[] = $item;
			} else {
				$rest[] = $item;
			}
		}
		usort(
			$rest,
			static function ( $a, $b ) {
				return strnatcasecmp( wp_strip_all_tags( (string) $a[0] ), wp_strip_all_tags( (string) $b[0] ) );
			}
		);
		$submenu['ultseo'] = array_merge( $first, $rest ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reordering our own submenu.
	}

	/**
	 * Enqueue admin assets on our screens.
	 *
	 * @param string $hook Hook suffix.
	 */
	public function assets( $hook ) {
		if ( 'plugins.php' === $hook ) {
			wp_enqueue_style( 'ultseo-admin', ULTSEO_URL . 'assets/css/admin.css', array(), ULTSEO_VERSION );
			return;
		}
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
				'confirmDelete' => __( 'Delete this redirect?', 'webquick-seo' ),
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
		if ( ! $this->is_pro() ) {
			array_unshift( $links, '<a class="ultseo-gopro-link" href="' . esc_url( admin_url( 'admin.php?page=ultseo-go-pro' ) ) . '">' . esc_html__( 'Go Pro', 'webquick-seo' ) . '</a>' );
		}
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
		echo '<div class="ultseo-header"><img class="ultseo-brand-icon" src="' . esc_url( ULTSEO_URL . 'assets/images/icon.svg' ) . '" alt="" width="50" height="50" />';
		echo '<div class="ultseo-brand-text"><span class="ultseo-brand-line"><span class="ultseo-brand-name">' . esc_html__( 'WebQuick SEO', 'webquick-seo' ) . '</span>';
		echo '<span class="ultseo-version">v' . esc_html( ULTSEO_VERSION ) . '</span></span>';
		echo '<span class="ultseo-brand-tag">' . esc_html__( 'by Rankify · SEO that stays out of your way', 'webquick-seo' ) . '</span></div>';
		echo '<span class="ultseo-header-links">';
		echo wp_kses_post( ULTSEO_Insights::header_link() );
		echo '<a class="ultseo-docs" href="' . esc_url( ULTSEO_DOCS_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Documentation', 'webquick-seo' ) . '</a>';
		echo '<a class="ultseo-coffee" href="' . esc_url( ULTSEO_DONATE_URL ) . '" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-heart" aria-hidden="true"></span> ' . esc_html__( 'Buy me a coffee', 'webquick-seo' ) . '</a>';
		// A single, static link. Hidden automatically once a Pro add-on is active. No notices, banners or pop-ups.
		if ( ! apply_filters( 'ultseo_is_pro', false ) ) {
			echo '<a class="ultseo-gopro" href="' . esc_url( admin_url( 'admin.php?page=ultseo-go-pro' ) ) . '">' . esc_html__( 'Go Pro', 'webquick-seo' ) . ' &rarr;</a>';
		}
		echo '</span></div>';
		echo '<h1 class="ultseo-title">' . esc_html( $title ) . '</h1>';
		// WordPress moves other plugins' notices to just after this marker, so they appear
		// below our branded header instead of inside it.
		echo '<hr class="wp-header-end" />';
		settings_errors();
		ULTSEO_Insights::maybe_render();
	}

	/**
	 * Pro plans shown on the Go Pro screen.
	 *
	 * @return array
	 */
	private function plans() {
		return array(
			array(
				'name'     => __( 'Free', 'webquick-seo' ),
				'tag'      => '',
				'price'    => '$0',
				'note'     => __( 'Free forever', 'webquick-seo' ),
				'blurb'    => __( 'Every feature in the current plugin. No limits, no nagging.', 'webquick-seo' ),
				'features' => array(
					__( 'Titles, descriptions and live counters', 'webquick-seo' ),
					__( 'SEO score on every page', 'webquick-seo' ),
					__( 'Schema, sitemaps and redirects', 'webquick-seo' ),
					__( 'Local and WooCommerce SEO', 'webquick-seo' ),
					__( 'Block Editor and Elementor support', 'webquick-seo' ),
				),
				'button'   => '',
				'current'  => true,
			),
			array(
				'name'     => __( 'Pro · 1 site', 'webquick-seo' ),
				'tag'      => '',
				'price'    => '$59',
				'note'     => __( 'Per year · 1 site', 'webquick-seo' ),
				'blurb'    => __( 'Unlock the Pro tools on one website.', 'webquick-seo' ),
				'features' => array(
					__( 'Everything in Free', 'webquick-seo' ),
					__( 'Advanced SEO reports', 'webquick-seo' ),
					__( 'Bulk editing of titles and descriptions', 'webquick-seo' ),
					__( 'Automated schema suggestions', 'webquick-seo' ),
					__( 'Email support', 'webquick-seo' ),
				),
				'button'   => __( 'See Pro · 1 site', 'webquick-seo' ),
				'current'  => false,
			),
			array(
				'name'     => __( 'Pro · 5 sites', 'webquick-seo' ),
				'tag'      => __( 'Best value', 'webquick-seo' ),
				'price'    => '$99',
				'note'     => __( 'Per year · up to 5 sites', 'webquick-seo' ),
				'blurb'    => __( 'Running a few sites? One licence covers up to five.', 'webquick-seo' ),
				'features' => array(
					__( 'Everything in Pro · 1 site', 'webquick-seo' ),
					__( 'On up to 5 sites', 'webquick-seo' ),
					__( 'Multi-site management', 'webquick-seo' ),
					__( 'Priority email support', 'webquick-seo' ),
				),
				'button'   => __( 'See Pro · 5 sites', 'webquick-seo' ),
				'current'  => false,
			),
			array(
				'name'     => __( 'Agency · 50 sites', 'webquick-seo' ),
				'tag'      => '',
				'price'    => '$249',
				'note'     => __( 'Per year · up to 50 sites', 'webquick-seo' ),
				'blurb'    => __( 'Agency or portfolio? One licence covers up to 50 client sites.', 'webquick-seo' ),
				'features' => array(
					__( 'Everything in Pro · 5 sites', 'webquick-seo' ),
					__( 'On up to 50 sites', 'webquick-seo' ),
					__( 'Multi-site management', 'webquick-seo' ),
				),
				'button'   => __( 'See Agency · 50 sites', 'webquick-seo' ),
				'current'  => false,
			),
		);
	}

	/**
	 * Go Pro screen.
	 */
	public function page_gopro() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'webquick-seo' ) );
		}
		echo '<div class="wrap ultseo-wrap">';
		self::header( __( 'Go Pro', 'webquick-seo' ) );
		echo '<p class="ultseo-lead">' . esc_html__( 'WebQuick SEO stays fully featured and free. Pro is an optional add-on for people who want more reporting, bulk tools and support. Pick the plan that fits how many sites you run.', 'webquick-seo' ) . '</p>';
		echo '<div class="ultseo-plans">';
		foreach ( $this->plans() as $plan ) {
			echo '<div class="ultseo-plan' . ( '' !== $plan['tag'] ? ' is-featured' : '' ) . '">';
			echo '<div class="ultseo-plan-tag">' . ( '' !== $plan['tag'] ? esc_html( $plan['tag'] ) : '&nbsp;' ) . '</div>';
			echo '<h2>' . esc_html( $plan['name'] ) . '</h2>';
			echo '<div class="ultseo-plan-price">' . esc_html( $plan['price'] ) . '</div>';
			echo '<p class="ultseo-plan-note">' . esc_html( $plan['note'] ) . '</p>';
			echo '<p>' . esc_html( $plan['blurb'] ) . '</p><ul>';
			foreach ( $plan['features'] as $feature ) {
				echo '<li>' . esc_html( $feature ) . '</li>';
			}
			echo '</ul>';
			if ( $plan['current'] ) {
				echo '<span class="button disabled">' . esc_html__( 'Your current plan', 'webquick-seo' ) . '</span>';
			} else {
				echo '<a class="button button-primary" href="' . esc_url( ULTSEO_PRO_URL . '#pricing' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $plan['button'] ) . '</a>';
			}
			echo '</div>';
		}
		echo '</div>';
		echo '<p class="ultseo-footer">' . esc_html__( 'Prices are in USD per year. Pro is a separate add-on and never removes anything from the free plugin.', 'webquick-seo' ) . '</p></div>';
	}

	/**
	 * Documentation screen.
	 */
	public function page_docs() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'webquick-seo' ) );
		}
		echo '<div class="wrap ultseo-wrap">';
		self::header( __( 'Documentation', 'webquick-seo' ) );
		echo '<div class="ultseo-grid"><div class="ultseo-card"><h2>' . esc_html__( 'Get started', 'webquick-seo' ) . '</h2><ul>';
		$links = array(
			admin_url( 'admin.php?page=ultseo' )                         => __( 'Run the setup checklist on the Dashboard', 'webquick-seo' ),
			admin_url( 'admin.php?page=ultseo-settings&tab=general' )    => __( 'General settings (organisation, logo, social profiles)', 'webquick-seo' ),
			admin_url( 'admin.php?page=ultseo-settings&tab=appearance' ) => __( 'Search appearance (titles and descriptions)', 'webquick-seo' ),
			admin_url( 'admin.php?page=ultseo-tools' )                   => __( 'Import from another SEO plugin', 'webquick-seo' ),
		);
		foreach ( $links as $url => $label ) {
			echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul></div><div class="ultseo-card"><h2>' . esc_html__( 'Full guide', 'webquick-seo' ) . '</h2>';
		echo '<p>' . esc_html__( 'Setup, every setting, shortcodes, redirects, schema, troubleshooting and developer hooks.', 'webquick-seo' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( ULTSEO_DOCS_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open the documentation', 'webquick-seo' ) . '</a></p>';
		echo '<p><a href="https://wordpress.org/support/plugin/webquick-seo/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Ask a question in the support forum', 'webquick-seo' ) . '</a></p></div></div></div>';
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
		$done  = count( array_filter( wp_list_pluck( $checks, 0 ) ) );
		$total = count( $checks );
		$feat  = ULTSEO_Settings::tab_fields( 'features' );
		$on    = 0;
		foreach ( array_keys( $feat ) as $fk ) {
			if ( ULTSEO_Options::on( $fk ) ) {
				++$on;
			}
		}
		$counts = wp_count_posts( 'post' );
		$pcount = wp_count_posts( 'page' );
		$pub    = (int) ( $counts->publish ?? 0 ) + (int) ( $pcount->publish ?? 0 );
		$stats  = array(
			array( $done . ' / ' . $total, __( 'Setup steps done', 'webquick-seo' ) ),
			array( (string) $pub, __( 'Published pages and posts', 'webquick-seo' ) ),
			array( $on . ' / ' . count( $feat ), __( 'Features switched on', 'webquick-seo' ) ),
			array( apply_filters( 'ultseo_is_pro', false ) ? __( 'Pro', 'webquick-seo' ) : __( 'Free', 'webquick-seo' ), __( 'Your plan', 'webquick-seo' ) ),
		);
		echo '<div class="ultseo-stats">';
		foreach ( $stats as $st ) {
			echo '<div class="ultseo-stat"><span class="ultseo-stat-num">' . esc_html( $st[0] ) . '</span><span class="ultseo-stat-label">' . esc_html( $st[1] ) . '</span></div>';
		}
		echo '</div>';
		echo '<div class="ultseo-grid"><div class="ultseo-card"><h2>' . esc_html__( 'Setup checklist', 'webquick-seo' ) . '</h2><div class="ultseo-progress" role="progressbar" aria-valuemin="0" aria-valuemax="' . (int) $total . '" aria-valuenow="' . (int) $done . '"><span style="width:' . (int) round( $done / max( 1, $total ) * 100 ) . '%"></span></div><ul class="ultseo-checks">';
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

		ULTSEO_Insights::status_card();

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
		echo '<nav class="ultseo-tabs" aria-label="' . esc_attr__( 'Settings sections', 'webquick-seo' ) . '">';
		foreach ( $tabs as $slug => $label ) {
			printf(
				'<a href="%s" class="ultseo-tab%s"%s>%s</a>',
				esc_url( admin_url( 'admin.php?page=ultseo-settings&tab=' . $slug ) ),
				$slug === $tab ? ' is-active' : '',
				$slug === $tab ? ' aria-current="page"' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';

		echo '<form method="post" action="options.php">';
		settings_fields( ULTSEO_Settings::GROUP );
		echo '<input type="hidden" name="' . esc_attr( ULTSEO_Options::KEY ) . '[_tab]" value="' . esc_attr( $tab ) . '" />';
		echo '<div class="ultseo-pane">';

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
		echo '</div></form></div>';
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
		echo '<div class="ultseo-pane">';
		ULTSEO_Importer::render();
		echo '</div></div>';
	}
}
