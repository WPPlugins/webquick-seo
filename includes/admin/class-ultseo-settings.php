<?php
/**
 * Settings schema, registration and sanitisation.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings definitions. Pages are rendered from this schema, and the same
 * schema drives sanitisation, so every field is validated by its declared type.
 */
class ULTSEO_Settings {

	const GROUP = 'ultseo_settings_group';

	/**
	 * Register the setting.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			ULTSEO_Options::KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'capability' ) );
	}

	/**
	 * Capability required to save settings.
	 *
	 * @return string
	 */
	public static function capability() {
		return 'ultseo_manage';
	}

	/**
	 * Tabs.
	 *
	 * @return array<string,string>
	 */
	public static function tabs() {
		$tabs = array(
			'general'     => __( 'General', 'webquick-seo' ),
			'features'    => __( 'Features', 'webquick-seo' ),
			'appearance'  => __( 'Search Appearance', 'webquick-seo' ),
			'social'      => __( 'Social', 'webquick-seo' ),
			'sitemaps'    => __( 'Sitemaps', 'webquick-seo' ),
			'local'       => __( 'Local SEO', 'webquick-seo' ),
			'image'       => __( 'Image SEO', 'webquick-seo' ),
			'breadcrumbs' => __( 'Breadcrumbs', 'webquick-seo' ),
			'crawl'       => __( 'Crawl & Redirects', 'webquick-seo' ),
			'rss'         => __( 'RSS', 'webquick-seo' ),
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$tabs['woocommerce'] = __( 'WooCommerce', 'webquick-seo' );
		}
		$tabs['advanced'] = __( 'Advanced', 'webquick-seo' );
		return $tabs;
	}

	/**
	 * Field helper.
	 *
	 * @param string $type  Type.
	 * @param string $label Label.
	 * @param string $desc  Description.
	 * @param array  $extra Extra keys (options, placeholder, min, max).
	 * @return array
	 */
	private static function f( $type, $label, $desc = '', $extra = array() ) {
		return array_merge(
			array(
				'type'  => $type,
				'label' => $label,
				'desc'  => $desc,
			),
			$extra
		);
	}

	/**
	 * Public post types (excluding attachments).
	 *
	 * @return WP_Post_Type[]
	 */
	public static function post_types() {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );
		return $types;
	}

	/**
	 * Public taxonomies.
	 *
	 * @return WP_Taxonomy[]
	 */
	public static function taxonomies() {
		$tax = get_taxonomies( array( 'public' => true ), 'objects' );
		unset( $tax['post_format'] );
		return $tax;
	}

	/**
	 * Role choices.
	 *
	 * @return array<string,string>
	 */
	public static function roles() {
		$out = array();
		foreach ( wp_roles()->roles as $slug => $role ) {
			$out[ $slug ] = translate_user_role( $role['name'] );
		}
		return $out;
	}

	/**
	 * Sections for a tab.
	 *
	 * @param string $tab Tab slug.
	 * @return array[]
	 */
	public static function sections( $tab ) {
		$f   = array( __CLASS__, 'f' );
		$tag = __( 'Smart tags: {post_title} {site_title} {tagline} {sep} {page} {category} {author} {date} {excerpt} {term} {search} {year}', 'webquick-seo' );

		switch ( $tab ) {
			case 'general':
				return array(
					array(
						'title'  => __( 'Site', 'webquick-seo' ),
						'fields' => array(
							'separator' => self::f(
								'select',
								__( 'Title separator', 'webquick-seo' ),
								'',
								array(
									'options' => array(
										'-' => '-',
										'–' => '–',
										'—' => '—',
										'|' => '|',
										'·' => '·',
										'•' => '•',
										'»' => '»',
										'~' => '~',
									),
								)
							),
							'site_name' => self::f( 'text', __( 'Site name override', 'webquick-seo' ), __( 'Leave blank to use the WordPress site title.', 'webquick-seo' ) ),
						),
					),
					array(
						'title'  => __( 'Knowledge Graph', 'webquick-seo' ),
						'desc'   => __( 'Tell search engines who is behind this website.', 'webquick-seo' ),
						'fields' => array(
							'site_represents' => self::f(
								'select',
								__( 'This site represents', 'webquick-seo' ),
								'',
								array(
									'options' => array(
										'organization' => __( 'An organisation', 'webquick-seo' ),
										'person'       => __( 'A person', 'webquick-seo' ),
									),
								)
							),
							'org_name'        => self::f( 'text', __( 'Organisation name', 'webquick-seo' ) ),
							'org_logo'        => self::f( 'image', __( 'Organisation logo', 'webquick-seo' ), __( 'At least 112×112 px, square works best.', 'webquick-seo' ) ),
							'org_phone'       => self::f( 'text', __( 'Contact phone', 'webquick-seo' ), __( 'Include the country code, e.g. +27 87 822 1369.', 'webquick-seo' ) ),
							'org_email'       => self::f( 'text', __( 'Contact email', 'webquick-seo' ) ),
							'person_name'     => self::f( 'text', __( 'Person name', 'webquick-seo' ) ),
							'person_image'    => self::f( 'image', __( 'Person image', 'webquick-seo' ) ),
						),
					),
					array(
						'title'  => __( 'Social profiles', 'webquick-seo' ),
						'fields' => array(
							'social_facebook'  => self::f( 'url', __( 'Facebook page URL', 'webquick-seo' ) ),
							'social_twitter'   => self::f( 'url', __( 'X (Twitter) profile URL', 'webquick-seo' ) ),
							'social_instagram' => self::f( 'url', __( 'Instagram URL', 'webquick-seo' ) ),
							'social_linkedin'  => self::f( 'url', __( 'LinkedIn URL', 'webquick-seo' ) ),
							'social_youtube'   => self::f( 'url', __( 'YouTube URL', 'webquick-seo' ) ),
							'social_pinterest' => self::f( 'url', __( 'Pinterest URL', 'webquick-seo' ) ),
							'social_tiktok'    => self::f( 'url', __( 'TikTok URL', 'webquick-seo' ) ),
							'social_wikipedia' => self::f( 'url', __( 'Wikipedia URL', 'webquick-seo' ) ),
						),
					),
					array(
						'title'  => __( 'Webmaster verification', 'webquick-seo' ),
						'desc'   => __( 'Paste only the verification code (the content value), not the whole meta tag.', 'webquick-seo' ),
						'fields' => array(
							'verify_google'    => self::f( 'text', __( 'Google Search Console', 'webquick-seo' ) ),
							'verify_bing'      => self::f( 'text', __( 'Bing Webmaster Tools', 'webquick-seo' ) ),
							'verify_yandex'    => self::f( 'text', __( 'Yandex', 'webquick-seo' ) ),
							'verify_baidu'     => self::f( 'text', __( 'Baidu', 'webquick-seo' ) ),
							'verify_pinterest' => self::f( 'text', __( 'Pinterest', 'webquick-seo' ) ),
						),
					),
				);

			case 'features':
				return array(
					array(
						'title'  => __( 'Feature manager', 'webquick-seo' ),
						'desc'   => __( 'Switch off anything you do not need. Disabled features load no code and add no output.', 'webquick-seo' ),
						'fields' => array(
							'mod_social'        => self::f( 'checkbox', __( 'Social meta (Open Graph & X cards)', 'webquick-seo' ) ),
							'mod_schema'        => self::f( 'checkbox', __( 'Schema markup (JSON-LD)', 'webquick-seo' ) ),
							'mod_sitemaps'      => self::f( 'checkbox', __( 'XML sitemaps (also news, video & image)', 'webquick-seo' ) ),
							'mod_redirects'     => self::f( 'checkbox', __( 'Redirect manager & 404 monitor', 'webquick-seo' ) ),
							'mod_local'         => self::f( 'checkbox', __( 'Local SEO (locations, hours, LocalBusiness schema)', 'webquick-seo' ) ),
							'mod_woocommerce'   => self::f( 'checkbox', __( 'WooCommerce SEO (requires WooCommerce)', 'webquick-seo' ) ),
							'mod_image'         => self::f( 'checkbox', __( 'Image SEO', 'webquick-seo' ) ),
							'mod_breadcrumbs'   => self::f( 'checkbox', __( 'Breadcrumbs', 'webquick-seo' ) ),
							'mod_linkassistant' => self::f( 'checkbox', __( 'Link suggestions in the editor', 'webquick-seo' ) ),
							'mod_revisions'     => self::f( 'checkbox', __( 'SEO revisions (history of title/description changes)', 'webquick-seo' ) ),
							'mod_rss'           => self::f( 'checkbox', __( 'RSS content controls', 'webquick-seo' ) ),
							'mod_crawl'         => self::f( 'checkbox', __( 'robots.txt editor & crawl cleanup', 'webquick-seo' ) ),
							'mod_score'         => self::f( 'checkbox', __( 'SEO score gauge in the Pages and Posts lists', 'webquick-seo' ) ),
							'mod_elementor'     => self::f( 'checkbox', __( 'Elementor SEO panel (requires Elementor)', 'webquick-seo' ) ),
							'mod_indexnow'      => self::f( 'checkbox', __( 'IndexNow (notify Bing, Yandex and others of changes)', 'webquick-seo' ), __( 'Sends changed URLs to api.indexnow.org. Off by default.', 'webquick-seo' ) ),
						),
					),
				);

			case 'appearance':
				$sections = array(
					array(
						'title'  => __( 'Home page', 'webquick-seo' ),
						'desc'   => $tag,
						'fields' => array(
							'home_title' => self::f( 'text', __( 'Title', 'webquick-seo' ) ),
							'home_desc'  => self::f( 'textarea', __( 'Meta description', 'webquick-seo' ) ),
						),
					),
				);
				foreach ( self::post_types() as $pt ) {
					$n    = $pt->name;
					$opts = array(
						'none'        => __( 'None', 'webquick-seo' ),
						'Article'     => __( 'Article', 'webquick-seo' ),
						'BlogPosting' => __( 'Blog Post', 'webquick-seo' ),
						'NewsArticle' => __( 'News Article', 'webquick-seo' ),
					);
					$sections[] = array(
						/* translators: %s: post type label */
						'title'  => sprintf( __( 'Content type: %s', 'webquick-seo' ), $pt->labels->name ),
						'fields' => array(
							'pt_title_' . $n   => self::f( 'text', __( 'Title template', 'webquick-seo' ) ),
							'pt_desc_' . $n    => self::f( 'textarea', __( 'Description template', 'webquick-seo' ), __( 'Leave blank to generate from the excerpt/content.', 'webquick-seo' ) ),
							'pt_noindex_' . $n => self::f( 'checkbox', __( 'Hide from search results (noindex)', 'webquick-seo' ) ),
							'pt_metabox_' . $n => self::f( 'checkbox', __( 'Show the SEO box in the editor', 'webquick-seo' ) ),
							'pt_schema_' . $n  => self::f( 'select', __( 'Default schema', 'webquick-seo' ), '', array( 'options' => $opts ) ),
						),
					);
					if ( $pt->has_archive ) {
						$sections[ count( $sections ) - 1 ]['fields'][ 'pta_title_' . $n ] = self::f( 'text', __( 'Archive page title template', 'webquick-seo' ) );
					}
				}
				foreach ( self::taxonomies() as $tx ) {
					$sections[] = array(
						/* translators: %s: taxonomy label */
						'title'  => sprintf( __( 'Taxonomy: %s', 'webquick-seo' ), $tx->labels->name ),
						'fields' => array(
							'tax_title_' . $tx->name   => self::f( 'text', __( 'Title template', 'webquick-seo' ) ),
							'tax_noindex_' . $tx->name => self::f( 'checkbox', __( 'Hide from search results (noindex)', 'webquick-seo' ) ),
						),
					);
				}
				$sections[] = array(
					'title'  => __( 'Other archives', 'webquick-seo' ),
					'fields' => array(
						'author_title'   => self::f( 'text', __( 'Author archive title', 'webquick-seo' ) ),
						'author_desc'    => self::f( 'textarea', __( 'Author archive description', 'webquick-seo' ) ),
						'author_noindex' => self::f( 'checkbox', __( 'Noindex author archives', 'webquick-seo' ) ),
						'date_title'     => self::f( 'text', __( 'Date archive title', 'webquick-seo' ) ),
						'date_noindex'   => self::f( 'checkbox', __( 'Noindex date archives', 'webquick-seo' ) ),
						'search_title'   => self::f( 'text', __( 'Search results title', 'webquick-seo' ) ),
						'search_noindex' => self::f( 'checkbox', __( 'Noindex search results', 'webquick-seo' ) ),
						'notfound_title' => self::f( 'text', __( '404 page title', 'webquick-seo' ) ),
					),
				);
				$sections[] = array(
					'title'  => __( 'Advanced', 'webquick-seo' ),
					'fields' => array(
						'auto_description'  => self::f( 'checkbox', __( 'Generate descriptions automatically when none is set', 'webquick-seo' ) ),
						'noindex_paginated' => self::f( 'checkbox', __( 'Noindex paginated archives (page 2 and beyond)', 'webquick-seo' ) ),
					),
				);
				return $sections;

			case 'social':
				return array(
					array(
						'title'  => __( 'Open Graph & X cards', 'webquick-seo' ),
						'fields' => array(
							'og_default_image' => self::f( 'image', __( 'Default share image', 'webquick-seo' ), __( 'Recommended 1200×630 px. Used when a page has no image.', 'webquick-seo' ) ),
							'twitter_card'     => self::f(
								'select',
								__( 'X (Twitter) card type', 'webquick-seo' ),
								'',
								array(
									'options' => array(
										'summary_large_image' => __( 'Summary with large image', 'webquick-seo' ),
										'summary'             => __( 'Summary', 'webquick-seo' ),
									),
								)
							),
							'twitter_username' => self::f( 'text', __( 'X (Twitter) username', 'webquick-seo' ) ),
							'fb_app_id'        => self::f( 'text', __( 'Facebook App ID', 'webquick-seo' ) ),
						),
					),
				);

			case 'sitemaps':
				$fields = array(
					'sitemap_max'        => self::f( 'number', __( 'Links per sitemap', 'webquick-seo' ), __( 'Between 50 and 2000.', 'webquick-seo' ), array( 'min' => 50, 'max' => 2000 ) ),
					'sitemap_images'     => self::f( 'checkbox', __( 'Include images (image sitemap)', 'webquick-seo' ) ),
					'sitemap_authors'    => self::f( 'checkbox', __( 'Include author archives', 'webquick-seo' ) ),
					'sitemap_exclude'    => self::f( 'text', __( 'Exclude post IDs', 'webquick-seo' ), __( 'Comma-separated IDs.', 'webquick-seo' ) ),
					'sitemap_additional' => self::f( 'textarea', __( 'Additional pages', 'webquick-seo' ), __( 'Extra URLs outside WordPress, one per line.', 'webquick-seo' ) ),
				);
				$types  = array();
				foreach ( self::post_types() as $pt ) {
					$fields[ 'sitemap_pt_' . $pt->name ] = self::f( 'checkbox', sprintf( /* translators: %s: label */ __( 'Include %s', 'webquick-seo' ), $pt->labels->name ) );
					$types[ $pt->name ]                  = $pt->labels->name;
				}
				foreach ( self::taxonomies() as $tx ) {
					$fields[ 'sitemap_tax_' . $tx->name ] = self::f( 'checkbox', sprintf( /* translators: %s: label */ __( 'Include %s archives', 'webquick-seo' ), $tx->labels->name ) );
				}
				return array(
					array(
						'title'  => __( 'XML sitemap', 'webquick-seo' ),
						'desc'   => sprintf(
							/* translators: %s: sitemap URL */
							__( 'Your sitemap: %s', 'webquick-seo' ),
							home_url( '/sitemap.xml' )
						),
						'fields' => $fields,
					),
					array(
						'title'  => __( 'News & video sitemaps', 'webquick-seo' ),
						'fields' => array(
							'sitemap_news'    => self::f( 'checkbox', __( 'Enable Google News sitemap', 'webquick-seo' ), __( 'Lists posts published in the last 2 days.', 'webquick-seo' ) ),
							'news_name'       => self::f( 'text', __( 'News publication name', 'webquick-seo' ) ),
							'news_post_types' => self::f( 'checkboxes', __( 'News post types', 'webquick-seo' ), '', array( 'options' => $types ) ),
							'sitemap_video'   => self::f( 'checkbox', __( 'Enable video sitemap', 'webquick-seo' ), __( 'Detects YouTube videos embedded in your content.', 'webquick-seo' ) ),
						),
					),
				);

			case 'local':
				$locs = array( '' => __( '— None —', 'webquick-seo' ) );
				foreach ( get_posts(
					array(
						'post_type'      => ULTSEO_Local::CPT,
						'post_status'    => 'publish',
						'posts_per_page' => 100,
						'no_found_rows'  => true,
					)
				) as $p ) {
					$locs[ (string) $p->ID ] = get_the_title( $p );
				}
				return array(
					array(
						'title'  => __( 'Local SEO', 'webquick-seo' ),
						'desc'   => sprintf(
							/* translators: %s: link to add location */
							__( 'Add business locations under WebQuick SEO → Locations. Use the shortcodes [ultseo_location], [ultseo_locations] and [ultseo_opening_hours] to display them. %s', 'webquick-seo' ),
							''
						),
						'fields' => array(
							'local_primary' => self::f( 'select', __( 'Primary location (reference)', 'webquick-seo' ), __( 'Informational: your main location.', 'webquick-seo' ), array( 'options' => $locs ) ),
						),
					),
				);

			case 'image':
				return array(
					array(
						'title'  => __( 'Image SEO', 'webquick-seo' ),
						'desc'   => __( 'Templates can use {image_title}, {image_name}, {post_title}, {site_title}, {alt_tag}.', 'webquick-seo' ),
						'fields' => array(
							'image_alt_enabled'    => self::f( 'checkbox', __( 'Automatically add missing alt text', 'webquick-seo' ) ),
							'image_alt_template'   => self::f( 'text', __( 'Alt text template', 'webquick-seo' ) ),
							'image_title_enabled'  => self::f( 'checkbox', __( 'Automatically add missing title attributes', 'webquick-seo' ) ),
							'image_title_template' => self::f( 'text', __( 'Title attribute template', 'webquick-seo' ) ),
							'image_strip'          => self::f( 'checkbox', __( 'Strip punctuation from file names', 'webquick-seo' ) ),
							'image_case'           => self::f(
								'select',
								__( 'Capitalisation', 'webquick-seo' ),
								'',
								array(
									'options' => array(
										'none'     => __( 'Leave as is', 'webquick-seo' ),
										'title'    => __( 'Title Case', 'webquick-seo' ),
										'sentence' => __( 'Sentence case', 'webquick-seo' ),
									),
								)
							),
							'redirect_attachments' => self::f( 'checkbox', __( 'Redirect attachment pages to the parent post', 'webquick-seo' ) ),
						),
					),
				);

			case 'breadcrumbs':
				return array(
					array(
						'title'  => __( 'Breadcrumbs', 'webquick-seo' ),
						'desc'   => __( 'Display with the [ultseo_breadcrumbs] shortcode or <?php ultseo_breadcrumbs(); ?> in your theme. Schema markup is added automatically.', 'webquick-seo' ),
						'fields' => array(
							'bc_home_text'    => self::f( 'text', __( 'Home label', 'webquick-seo' ) ),
							'bc_separator'    => self::f( 'text', __( 'Separator', 'webquick-seo' ) ),
							'bc_show_current' => self::f( 'checkbox', __( 'Show the current page', 'webquick-seo' ) ),
							'bc_link_current' => self::f( 'checkbox', __( 'Link the current page', 'webquick-seo' ) ),
						),
					),
				);

			case 'crawl':
				return array(
					array(
						'title'  => __( 'robots.txt', 'webquick-seo' ),
						'desc'   => sprintf(
							/* translators: %s: robots.txt URL */
							__( 'Edits your virtual robots.txt (%s). A physical robots.txt file on the server overrides this.', 'webquick-seo' ),
							home_url( '/robots.txt' )
						),
						'fields' => array(
							'robots_extra'        => self::f( 'textarea', __( 'Additional rules', 'webquick-seo' ), __( 'For example: User-agent: *  /  Disallow: /private/', 'webquick-seo' ), array( 'rows' => 8 ) ),
							'robots_block_ai'     => self::f( 'checkbox', __( 'Block known AI training crawlers', 'webquick-seo' ), implode( ', ', ULTSEO_Crawl::ai_bots() ) ),
							'robots_sitemap_line' => self::f( 'checkbox', __( 'Add the sitemap URL to robots.txt', 'webquick-seo' ) ),
						),
					),
					array(
						'title'  => __( 'Crawl cleanup', 'webquick-seo' ),
						'desc'   => __( 'Remove unnecessary tags from your page head.', 'webquick-seo' ),
						'fields' => array(
							'clean_rsd'       => self::f( 'checkbox', __( 'Remove RSD link', 'webquick-seo' ) ),
							'clean_wlw'       => self::f( 'checkbox', __( 'Remove Windows Live Writer link', 'webquick-seo' ) ),
							'clean_shortlink' => self::f( 'checkbox', __( 'Remove shortlink', 'webquick-seo' ) ),
							'clean_generator' => self::f( 'checkbox', __( 'Remove WordPress version (generator tag)', 'webquick-seo' ) ),
							'clean_feed_links' => self::f( 'checkbox', __( 'Remove extra feed links (comments, categories)', 'webquick-seo' ) ),
							'clean_rest_link' => self::f( 'checkbox', __( 'Remove REST API & oEmbed discovery links', 'webquick-seo' ) ),
							'clean_search'    => self::f( 'checkbox', __( 'Redirect spammy internal search queries to the home page', 'webquick-seo' ) ),
						),
					),
					array(
						'title'  => __( 'Redirects & 404s', 'webquick-seo' ),
						'fields' => array(
							'redirect_slug_change' => self::f( 'checkbox', __( 'Create a 301 redirect when a published post’s URL changes', 'webquick-seo' ) ),
							'monitor_404'          => self::f( 'checkbox', __( 'Log 404 errors', 'webquick-seo' ), __( 'Stores the missing URL and referrer. No IP addresses or user agents are stored.', 'webquick-seo' ) ),
							'log_retention_days'   => self::f( 'number', __( 'Keep 404 log for (days)', 'webquick-seo' ), '', array( 'min' => 1, 'max' => 365 ) ),
						),
					),
				);

			case 'rss':
				return array(
					array(
						'title'  => __( 'RSS content', 'webquick-seo' ),
						'desc'   => __( 'Add attribution to your feed to get credit when content is copied. Tags: {post_link} {site_link} {author_link} {year}. Basic HTML is allowed.', 'webquick-seo' ),
						'fields' => array(
							'rss_before' => self::f( 'textarea', __( 'Before each post', 'webquick-seo' ) ),
							'rss_after'  => self::f( 'textarea', __( 'After each post', 'webquick-seo' ), '', array( 'placeholder' => 'The post {post_link} first appeared on {site_link}.' ) ),
						),
					),
				);

			case 'woocommerce':
				return array(
					array(
						'title'  => __( 'WooCommerce', 'webquick-seo' ),
						'fields' => array(
							'woo_fields'          => self::f( 'checkbox', __( 'Add GTIN / MPN / Brand fields to products', 'webquick-seo' ) ),
							'woo_product_schema'  => self::f( 'checkbox', __( 'Output Product schema (price, stock, reviews)', 'webquick-seo' ) ),
							'woo_noindex_utility' => self::f( 'checkbox', __( 'Noindex cart, checkout and account pages', 'webquick-seo' ) ),
						),
					),
				);

			case 'advanced':
				$roles = self::roles();
				return array(
					array(
						'title'  => __( 'Access control', 'webquick-seo' ),
						'desc'   => __( 'Administrators always have full access.', 'webquick-seo' ),
						'fields' => array(
							'manage_roles' => self::f( 'checkboxes', __( 'Roles that can manage WebQuick SEO settings', 'webquick-seo' ), '', array( 'options' => $roles ) ),
							'edit_roles'   => self::f( 'checkboxes', __( 'Roles that can edit SEO fields on posts', 'webquick-seo' ), '', array( 'options' => $roles ) ),
						),
					),
					array(
						'title'  => __( 'Revisions', 'webquick-seo' ),
						'fields' => array(
							'revisions_max' => self::f( 'number', __( 'SEO revisions to keep per post', 'webquick-seo' ), '', array( 'min' => 1, 'max' => 50 ) ),
						),
					),
					array(
						'title'  => __( 'Data', 'webquick-seo' ),
						'fields' => array(
							'uninstall_delete' => self::f( 'checkbox', __( 'Delete all plugin data when the plugin is deleted', 'webquick-seo' ), __( 'Removes settings, redirects, the 404 log and per-post SEO fields. This cannot be undone.', 'webquick-seo' ) ),
						),
					),
				);
		}
		return array();
	}

	/**
	 * Flat field list for a tab.
	 *
	 * @param string $tab Tab slug.
	 * @return array
	 */
	public static function tab_fields( $tab ) {
		$out = array();
		foreach ( self::sections( $tab ) as $section ) {
			$out = array_merge( $out, $section['fields'] );
		}
		return $out;
	}

	/**
	 * Sanitise a submitted settings array. Only fields from the submitted tab are touched.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		// WordPress runs this filter twice on the first save, when the option row does not
		// exist yet (update_option() hands over to add_option(), which sanitises again).
		// The second pass receives our own finished output, which has no _tab marker, so
		// it must be passed through untouched or the whole save is thrown away.
		static $last_output = null;
		if ( null !== $last_output && $input === $last_output ) {
			return $last_output;
		}

		$existing = get_option( ULTSEO_Options::KEY, array() );
		$existing = is_array( $existing ) ? $existing : array();
		if ( ! is_array( $input ) ) {
			return $existing;
		}
		$tab = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		if ( ! isset( self::tabs()[ $tab ] ) ) {
			return $existing;
		}
		foreach ( self::tab_fields( $tab ) as $key => $def ) {
			$existing[ $key ] = self::sanitize_value( $def, $input[ $key ] ?? null );
		}
		$last_output = $existing;
		return $existing;
	}

	/**
	 * Sanitise one value by field type.
	 *
	 * @param array $def Field definition.
	 * @param mixed $val Raw value.
	 * @return mixed
	 */
	public static function sanitize_value( $def, $val ) {
		switch ( $def['type'] ) {
			case 'checkbox':
				return ( ! empty( $val ) && '0' !== $val ) ? '1' : '0';
			case 'checkboxes':
				$allowed = array_keys( (array) ( $def['options'] ?? array() ) );
				return array_values( array_intersect( array_map( 'sanitize_key', (array) $val ), array_map( 'sanitize_key', $allowed ) ) );
			case 'select':
				$val = is_scalar( $val ) ? (string) $val : '';
				return array_key_exists( $val, (array) $def['options'] ) ? $val : (string) key( $def['options'] );
			case 'number':
				$n = is_scalar( $val ) ? (int) $val : 0;
				$n = max( (int) ( $def['min'] ?? 0 ), $n );
				return (string) min( (int) ( $def['max'] ?? PHP_INT_MAX ), $n );
			case 'url':
			case 'image':
				return is_scalar( $val ) ? esc_url_raw( trim( (string) $val ) ) : '';
			case 'textarea':
				return is_scalar( $val ) ? sanitize_textarea_field( (string) $val ) : '';
			default:
				return is_scalar( $val ) ? sanitize_text_field( (string) $val ) : '';
		}
	}

	/**
	 * Sanitise a full imported settings array (all tabs).
	 *
	 * @param array $data Imported data.
	 * @return array
	 */
	public static function sanitize_all( array $data ) {
		$clean = array();
		foreach ( array_keys( self::tabs() ) as $tab ) {
			foreach ( self::tab_fields( $tab ) as $key => $def ) {
				if ( array_key_exists( $key, $data ) ) {
					$clean[ $key ] = self::sanitize_value( $def, $data[ $key ] );
				}
			}
		}
		return $clean;
	}
}
