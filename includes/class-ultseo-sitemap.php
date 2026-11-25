<?php
/**
 * XML, image, news and video sitemaps plus an HTML sitemap shortcode.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sitemaps.
 */
class ULTSEO_Sitemap {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_filter( 'wp_sitemaps_enabled', '__return_false' );
		add_action( 'init', array( $this, 'rewrites' ) );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_action( 'template_redirect', array( $this, 'maybe_render' ), 0 );
		add_shortcode( 'ultseo_html_sitemap', array( $this, 'html_sitemap' ) );

		foreach ( array( 'save_post', 'deleted_post', 'created_term', 'edited_term', 'delete_term', 'profile_update' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'bump' ) );
		}
		add_action( 'update_option_' . ULTSEO_Options::KEY, array( __CLASS__, 'bump' ) );
	}

	/**
	 * Register rewrite rules.
	 */
	public function rewrites() {
		add_rewrite_rule( '^sitemap\.xml$', 'index.php?ultseo_sitemap=index', 'top' );
		add_rewrite_rule( '^ultseo-sitemap\.xsl$', 'index.php?ultseo_sitemap=xsl', 'top' );
		add_rewrite_rule( '^([a-z0-9_-]+)-sitemap([0-9]*)\.xml$', 'index.php?ultseo_sitemap=$matches[1]&ultseo_sitemap_page=$matches[2]', 'top' );
	}

	/**
	 * Register query vars.
	 *
	 * @param array $vars Vars.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[] = 'ultseo_sitemap';
		$vars[] = 'ultseo_sitemap_page';
		return $vars;
	}

	/**
	 * Invalidate cached sitemaps.
	 */
	public static function bump() {
		update_option( 'ultseo_sitemap_ver', (string) microtime( true ), false );
	}

	/**
	 * Post types included in the sitemap.
	 *
	 * @return string[]
	 */
	public static function post_types() {
		$out = array();
		foreach ( get_post_types( array( 'public' => true ) ) as $pt ) {
			if ( 'attachment' === $pt ) {
				continue;
			}
			if ( ULTSEO_Options::on( 'sitemap_pt_' . $pt ) && ! ULTSEO_Options::on( 'pt_noindex_' . $pt ) ) {
				$out[] = $pt;
			}
		}
		return $out;
	}

	/**
	 * Taxonomies included in the sitemap.
	 *
	 * @return string[]
	 */
	public static function taxonomies() {
		$out = array();
		foreach ( get_taxonomies( array( 'public' => true ) ) as $tax ) {
			if ( 'post_format' === $tax ) {
				continue;
			}
			if ( ULTSEO_Options::on( 'sitemap_tax_' . $tax ) && ! ULTSEO_Options::on( 'tax_noindex_' . $tax ) ) {
				$out[] = $tax;
			}
		}
		return $out;
	}

	/**
	 * Handle a sitemap request.
	 */
	public function maybe_render() {
		$type = get_query_var( 'ultseo_sitemap' );
		if ( '' === $type || ! is_string( $type ) ) {
			return;
		}
		$type = sanitize_key( $type );

		if ( 'xsl' === $type ) {
			$this->send_headers( 'text/xsl' );
			echo $this->xsl(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static stylesheet.
			exit;
		}

		$page = max( 1, (int) get_query_var( 'ultseo_sitemap_page' ) );
		$key  = 'ultseo_sm_' . md5( $type . '|' . $page . '|' . get_option( 'ultseo_sitemap_ver', '0' ) );
		$xml  = get_transient( $key );
		if ( false === $xml ) {
			$xml = $this->build( $type, $page );
			if ( '' !== $xml ) {
				set_transient( $key, $xml, 6 * HOUR_IN_SECONDS );
			}
		}
		if ( '' === $xml ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}
		$this->send_headers( 'application/xml' );
		echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with escaped values.
		exit;
	}

	/**
	 * Send response headers.
	 *
	 * @param string $mime Content type.
	 */
	private function send_headers( $mime ) {
		status_header( 200 );
		header( 'Content-Type: ' . $mime . '; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow', true );
		header( 'Cache-Control: public, max-age=3600' );
	}

	/**
	 * Build a sitemap document.
	 *
	 * @param string $type Type slug.
	 * @param int    $page Page number.
	 * @return string
	 */
	private function build( $type, $page ) {
		if ( 'index' === $type ) {
			return $this->build_index();
		}
		if ( 'news' === $type && ULTSEO_Options::on( 'sitemap_news' ) ) {
			return $this->build_news();
		}
		if ( 'video' === $type && ULTSEO_Options::on( 'sitemap_video' ) ) {
			return $this->build_video( $page );
		}
		if ( 'additional' === $type ) {
			return $this->build_additional();
		}
		if ( 'author' === $type && ULTSEO_Options::on( 'sitemap_authors' ) ) {
			return $this->build_authors( $page );
		}
		if ( in_array( $type, self::post_types(), true ) ) {
			return $this->build_posts( $type, $page );
		}
		if ( in_array( $type, self::taxonomies(), true ) ) {
			return $this->build_terms( $type, $page );
		}
		return '';
	}

	/**
	 * Per-sitemap URL cap.
	 *
	 * @return int
	 */
	private function max_urls() {
		return max( 50, min( 2000, (int) ULTSEO_Options::get( 'sitemap_max' ) ) );
	}

	/**
	 * Common XML open.
	 *
	 * @param string $root Root element.
	 * @param string $ns   Extra namespaces.
	 * @return string
	 */
	private function open( $root, $ns = '' ) {
		$xsl = esc_url( home_url( '/ultseo-sitemap.xsl' ) );
		return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
			. '<?xml-stylesheet type="text/xsl" href="' . $xsl . '"?>' . "\n"
			. '<' . $root . ' xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . $ns . '>' . "\n";
	}

	/**
	 * Sitemap index.
	 *
	 * @return string
	 */
	private function build_index() {
		global $wpdb;
		$out  = $this->open( 'sitemapindex' );
		$max  = $this->max_urls();
		$maps = array();

		foreach ( self::post_types() as $pt ) {
			$q = new WP_Query( $this->post_args( $pt, 1, 1 ) );
			if ( ! $q->found_posts ) {
				continue;
			}
			$last = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(post_modified_gmt) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'", $pt ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$pages = (int) ceil( $q->found_posts / $max );
			for ( $i = 1; $i <= $pages; $i++ ) {
				$maps[] = array( $this->url( $pt, $i ), $last );
			}
		}
		foreach ( self::taxonomies() as $tax ) {
			$count = (int) wp_count_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => true,
				)
			);
			if ( $count < 1 ) {
				continue;
			}
			for ( $i = 1, $pages = (int) ceil( $count / $max ); $i <= $pages; $i++ ) {
				$maps[] = array( $this->url( $tax, $i ), '' );
			}
		}
		if ( ULTSEO_Options::on( 'sitemap_authors' ) ) {
			$maps[] = array( $this->url( 'author', 1 ), '' );
		}
		if ( ULTSEO_Options::on( 'sitemap_news' ) ) {
			$maps[] = array( $this->url( 'news', 1 ), '' );
		}
		if ( ULTSEO_Options::on( 'sitemap_video' ) ) {
			$maps[] = array( $this->url( 'video', 1 ), '' );
		}
		if ( $this->additional_urls() ) {
			$maps[] = array( $this->url( 'additional', 1 ), '' );
		}

		foreach ( $maps as $m ) {
			$out .= "\t<sitemap><loc>" . ULTSEO_Utils::xml( $m[0] ) . '</loc>';
			if ( $m[1] ) {
				$out .= '<lastmod>' . ULTSEO_Utils::xml( mysql2date( 'c', $m[1], false ) ) . '</lastmod>';
			}
			$out .= "</sitemap>\n";
		}
		return $out . '</sitemapindex>';
	}

	/**
	 * Sitemap URL.
	 *
	 * @param string $type Type.
	 * @param int    $page Page.
	 * @return string
	 */
	private function url( $type, $page ) {
		return home_url( '/' . $type . '-sitemap' . ( $page > 1 ? $page : '' ) . '.xml' );
	}

	/**
	 * WP_Query args for a post-type sitemap.
	 *
	 * @param string $pt    Post type.
	 * @param int    $page  Page.
	 * @param int    $limit Per page (defaults to max).
	 * @return array
	 */
	private function post_args( $pt, $page, $limit = 0 ) {
		$exclude = array_filter( array_map( 'absint', explode( ',', (string) ULTSEO_Options::get( 'sitemap_exclude' ) ) ) );
		return array(
			'post_type'              => $pt,
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => $limit ? $limit : $this->max_urls(),
			'paged'                  => $page,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'fields'                 => 'ids',
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
			'post__not_in'           => $exclude, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Admin-defined exclusions.
			'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'OR',
				array(
					'key'     => '_ultseo_noindex',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_ultseo_noindex',
					'value'   => '1',
					'compare' => '!=',
				),
			),
		);
	}

	/**
	 * Image URLs for a post (featured + in-content, max 10).
	 *
	 * @param int $post_id Post ID.
	 * @return string[]
	 */
	private function images( $post_id ) {
		$urls  = array();
		$thumb = get_post_thumbnail_id( $post_id );
		if ( $thumb ) {
			$u = wp_get_attachment_url( $thumb );
			if ( $u ) {
				$urls[] = $u;
			}
		}
		$content = (string) get_post_field( 'post_content', $post_id );
		if ( preg_match_all( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $m ) ) {
			foreach ( $m[1] as $src ) {
				if ( 0 === strpos( $src, '//' ) ) {
					$src = 'https:' . $src;
				} elseif ( 0 === strpos( $src, '/' ) ) {
					$src = home_url( $src );
				}
				if ( preg_match( '#^https?://#i', $src ) ) {
					$urls[] = $src;
				}
			}
		}
		return array_slice( array_values( array_unique( $urls ) ), 0, 10 );
	}

	/**
	 * Post type sitemap.
	 *
	 * @param string $pt   Post type.
	 * @param int    $page Page.
	 * @return string
	 */
	private function build_posts( $pt, $page ) {
		$q   = new WP_Query( $this->post_args( $pt, $page ) );
		$ids = $q->posts;
		$out = '';
		$img = ULTSEO_Options::on( 'sitemap_images' );

		// Home page entry when the front page shows latest posts.
		if ( 1 === $page && 'page' === $pt && 'posts' === get_option( 'show_on_front' ) ) {
			$out .= "\t<url><loc>" . ULTSEO_Utils::xml( home_url( '/' ) ) . "</loc></url>\n";
		}
		foreach ( $ids as $id ) {
			$out .= "\t<url><loc>" . ULTSEO_Utils::xml( get_permalink( $id ) ) . '</loc>';
			$mod  = get_post_modified_time( 'c', true, $id );
			if ( $mod ) {
				$out .= '<lastmod>' . ULTSEO_Utils::xml( $mod ) . '</lastmod>';
			}
			if ( $img ) {
				foreach ( $this->images( $id ) as $src ) {
					$out .= '<image:image><image:loc>' . ULTSEO_Utils::xml( $src ) . '</image:loc></image:image>';
				}
			}
			$out .= "</url>\n";
		}
		if ( '' === $out ) {
			return '';
		}
		return $this->open( 'urlset', ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"' ) . $out . '</urlset>';
	}

	/**
	 * Taxonomy sitemap.
	 *
	 * @param string $tax  Taxonomy.
	 * @param int    $page Page.
	 * @return string
	 */
	private function build_terms( $tax, $page ) {
		$max   = $this->max_urls();
		$terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => true,
				'number'     => $max,
				'offset'     => ( $page - 1 ) * $max,
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => 'ultseo_noindex',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => 'ultseo_noindex',
						'value'   => '1',
						'compare' => '!=',
					),
				),
			)
		);
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return '';
		}
		$out = '';
		foreach ( $terms as $term ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				$out .= "\t<url><loc>" . ULTSEO_Utils::xml( $link ) . "</loc></url>\n";
			}
		}
		return $this->open( 'urlset' ) . $out . '</urlset>';
	}

	/**
	 * Author sitemap.
	 *
	 * @param int $page Page.
	 * @return string
	 */
	private function build_authors( $page ) {
		$max   = $this->max_urls();
		$users = get_users(
			array(
				'has_published_posts' => true,
				'fields'              => 'ID',
				'number'              => $max,
				'paged'               => $page,
				'orderby'             => 'ID',
			)
		);
		if ( empty( $users ) ) {
			return '';
		}
		$out = '';
		foreach ( $users as $id ) {
			$out .= "\t<url><loc>" . ULTSEO_Utils::xml( get_author_posts_url( (int) $id ) ) . "</loc></url>\n";
		}
		return $this->open( 'urlset' ) . $out . '</urlset>';
	}

	/**
	 * Extra URLs from the settings.
	 *
	 * @return string[]
	 */
	private function additional_urls() {
		$lines = preg_split( '/\r\n|\r|\n/', (string) ULTSEO_Options::get( 'sitemap_additional' ) );
		$urls  = array();
		foreach ( (array) $lines as $line ) {
			$u = esc_url_raw( trim( $line ) );
			if ( $u ) {
				$urls[] = $u;
			}
		}
		return array_slice( array_unique( $urls ), 0, 1000 );
	}

	/**
	 * Additional pages sitemap.
	 *
	 * @return string
	 */
	private function build_additional() {
		$urls = $this->additional_urls();
		if ( ! $urls ) {
			return '';
		}
		$out = '';
		foreach ( $urls as $u ) {
			$out .= "\t<url><loc>" . ULTSEO_Utils::xml( $u ) . "</loc></url>\n";
		}
		return $this->open( 'urlset' ) . $out . '</urlset>';
	}

	/**
	 * Google News sitemap (articles from the last 2 days).
	 *
	 * @return string
	 */
	private function build_news() {
		$types = (array) ULTSEO_Options::get( 'news_post_types' );
		if ( ! $types ) {
			$types = array( 'post' );
		}
		$q = new WP_Query(
			array(
				'post_type'      => $types,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => 1000,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'date_query'     => array(
					array(
						'after' => '2 days ago',
					),
				),
				'no_found_rows'  => true,
			)
		);
		if ( empty( $q->posts ) ) {
			return '';
		}
		$name = ULTSEO_Options::get( 'news_name' ) ? ULTSEO_Options::get( 'news_name' ) : get_bloginfo( 'name' );
		$lang = substr( get_bloginfo( 'language' ), 0, 2 );
		$out  = '';
		foreach ( $q->posts as $id ) {
			if ( get_post_meta( $id, '_ultseo_noindex', true ) ) {
				continue;
			}
			$out .= "\t<url><loc>" . ULTSEO_Utils::xml( get_permalink( $id ) ) . '</loc><news:news><news:publication><news:name>'
				. ULTSEO_Utils::xml( $name ) . '</news:name><news:language>' . ULTSEO_Utils::xml( $lang ) . '</news:language></news:publication><news:publication_date>'
				. ULTSEO_Utils::xml( get_post_time( 'c', true, $id ) ) . '</news:publication_date><news:title>'
				. ULTSEO_Utils::xml( wp_strip_all_tags( get_the_title( $id ) ) ) . "</news:title></news:news></url>\n";
		}
		if ( '' === $out ) {
			return '';
		}
		return $this->open( 'urlset', ' xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"' ) . $out . '</urlset>';
	}

	/**
	 * Video sitemap (YouTube embeds found in published content).
	 *
	 * @param int $page Page.
	 * @return string
	 */
	private function build_video( $page ) {
		global $wpdb;
		$types = self::post_types();
		if ( ! $types ) {
			return '';
		}
		$max          = min( 500, $this->max_urls() );
		$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$args         = array_merge(
			$types,
			array(
				'%youtube.com/%',
				'%youtube-nocookie.com/%',
				'%youtu.be/%',
				$max,
				( $page - 1 ) * $max,
			)
		);
		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title, post_content, post_excerpt FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_password = '' AND post_type IN ({$placeholders}) AND (post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s) ORDER BY ID ASC LIMIT %d OFFSET %d", $args ) );
		if ( empty( $rows ) ) {
			return '';
		}
		$out = '';
		foreach ( $rows as $row ) {
			if ( get_post_meta( $row->ID, '_ultseo_noindex', true ) ) {
				continue;
			}
			if ( ! preg_match_all( '~(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?v=)|youtu\.be/)([A-Za-z0-9_-]{11})~', $row->post_content, $m ) ) {
				continue;
			}
			$desc = ULTSEO_Utils::truncate( ULTSEO_Utils::clean_text( $row->post_excerpt ? $row->post_excerpt : $row->post_content ), 300 );
			$desc = $desc ? $desc : $row->post_title;
			$out .= "\t<url><loc>" . ULTSEO_Utils::xml( get_permalink( $row->ID ) ) . '</loc>';
			foreach ( array_slice( array_unique( $m[1] ), 0, 5 ) as $vid ) {
				$out .= '<video:video><video:thumbnail_loc>' . ULTSEO_Utils::xml( 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg' ) . '</video:thumbnail_loc><video:title>'
					. ULTSEO_Utils::xml( wp_strip_all_tags( $row->post_title ) ) . '</video:title><video:description>' . ULTSEO_Utils::xml( $desc )
					. '</video:description><video:player_loc>' . ULTSEO_Utils::xml( 'https://www.youtube.com/embed/' . $vid ) . '</video:player_loc></video:video>';
			}
			$out .= "</url>\n";
		}
		if ( '' === $out ) {
			return '';
		}
		return $this->open( 'urlset', ' xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"' ) . $out . '</urlset>';
	}

	/**
	 * [ultseo_html_sitemap] shortcode.
	 *
	 * @param array $atts Attributes: post_types (comma list).
	 * @return string
	 */
	public function html_sitemap( $atts ) {
		$atts  = shortcode_atts(
			array(
				'post_types' => 'page,post',
			),
			$atts,
			'ultseo_html_sitemap'
		);
		$allow = self::post_types();
		$types = array_intersect( array_map( 'sanitize_key', explode( ',', $atts['post_types'] ) ), $allow );
		$out   = '<div class="ultseo-html-sitemap">';
		foreach ( $types as $pt ) {
			$obj = get_post_type_object( $pt );
			$q   = new WP_Query(
				array(
					'post_type'              => $pt,
					'post_status'            => 'publish',
					'has_password'           => false,
					'posts_per_page'         => 1000,
					'orderby'                => 'title',
					'order'                  => 'ASC',
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
					'update_post_meta_cache' => false,
				)
			);
			if ( ! $q->have_posts() ) {
				continue;
			}
			$out .= '<h2>' . esc_html( $obj->labels->name ) . '</h2><ul>';
			foreach ( $q->posts as $p ) {
				$out .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
			}
			$out .= '</ul>';
		}
		return $out . '</div>';
	}

	/**
	 * Browser-friendly stylesheet for the XML sitemaps.
	 *
	 * @return string
	 */
	private function xsl() {
		// This is a standalone XSLT document served for browsers, not a WordPress page, so
		// wp_enqueue_style() is not available; the CSS is a real file in assets/css.
		// phpcs:disable WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet
		return '<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" xmlns:s="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">
<xsl:output method="html" encoding="UTF-8" indent="yes"/>
<xsl:template match="/">
<html lang="en"><head><meta charset="utf-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/><meta name="robots" content="noindex,follow"/><title>XML Sitemap</title>
<link rel="stylesheet" href="' . esc_url( ULTSEO_URL . 'assets/css/sitemap-xsl.css?ver=' . ULTSEO_VERSION ) . '"/></head>
<body><header><h1>XML Sitemap</h1><p>Generated by WebQuick SEO. Intended for search engines; humans are welcome too.</p></header><main>
<xsl:choose>
<xsl:when test="s:sitemapindex"><p>This index references <strong><xsl:value-of select="count(s:sitemapindex/s:sitemap)"/></strong> sitemaps.</p>
<table><tr><th>Sitemap</th><th>Last modified</th></tr>
<xsl:for-each select="s:sitemapindex/s:sitemap"><tr><td><a href="{s:loc}"><xsl:value-of select="s:loc"/></a></td><td><xsl:value-of select="s:lastmod"/></td></tr></xsl:for-each></table></xsl:when>
<xsl:otherwise><p>This sitemap contains <strong><xsl:value-of select="count(s:urlset/s:url)"/></strong> URLs.</p>
<table><tr><th>URL</th><th>Images</th><th>Videos</th><th>Last modified</th></tr>
<xsl:for-each select="s:urlset/s:url"><tr><td><a href="{s:loc}"><xsl:value-of select="s:loc"/></a></td><td><xsl:value-of select="count(image:image)"/></td><td><xsl:value-of select="count(video:video)"/></td><td><xsl:value-of select="s:lastmod"/></td></tr></xsl:for-each></table></xsl:otherwise>
</xsl:choose></main></body></html>
</xsl:template>
</xsl:stylesheet>';
		// phpcs:enable WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet
	}
}
