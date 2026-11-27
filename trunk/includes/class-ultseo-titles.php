<?php
/**
 * Titles, meta descriptions, robots, canonical and verification tags.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end head output.
 */
class ULTSEO_Titles {

	/**
	 * Singleton for helper access.
	 *
	 * @var ULTSEO_Titles
	 */
	private static $instance;

	/**
	 * Per-request cache.
	 *
	 * @var array
	 */
	private $cache = array();

	/**
	 * Get the shared instance.
	 *
	 * @return ULTSEO_Titles
	 */
	public static function instance() {
		return self::$instance ? self::$instance : new self();
	}

	/**
	 * Hook in.
	 */
	public function __construct() {
		self::$instance = $this;
		add_action( 'after_setup_theme', array( $this, 'title_support' ) );
		add_filter( 'pre_get_document_title', array( $this, 'filter_title' ), 20 );
		add_filter( 'wp_robots', array( $this, 'filter_robots' ), 20 );
		add_action( 'wp', array( $this, 'maybe_remove_core_canonical' ) );
		add_action( 'wp_head', array( $this, 'output_head' ), 1 );
	}

	/**
	 * Ensure the theme prints a <title>.
	 */
	public function title_support() {
		add_theme_support( 'title-tag' );
	}

	/**
	 * Remove WordPress' own canonical so we print exactly one.
	 */
	public function maybe_remove_core_canonical() {
		remove_action( 'wp_head', 'rel_canonical' );
	}

	/**
	 * Filter for pre_get_document_title.
	 *
	 * @param string $title Existing title.
	 * @return string
	 */
	public function filter_title( $title ) {
		$new = $this->get_title();
		return '' === $new ? $title : esc_html( wp_strip_all_tags( $new ) );
	}

	/**
	 * Determine the current context.
	 *
	 * @return array{type:string,object:mixed}
	 */
	public function context() {
		if ( isset( $this->cache['ctx'] ) ) {
			return $this->cache['ctx'];
		}
		$obj = get_queried_object();
		$ctx = array(
			'type'   => 'other',
			'object' => $obj,
		);
		if ( is_singular() || ( is_home() && $obj instanceof WP_Post ) ) {
			$ctx['type'] = 'singular';
		} elseif ( is_front_page() || is_home() ) {
			$ctx['type'] = 'home';
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$ctx['type'] = 'term';
		} elseif ( is_author() ) {
			$ctx['type'] = 'author';
		} elseif ( is_post_type_archive() ) {
			$ctx['type'] = 'pta';
		} elseif ( is_date() ) {
			$ctx['type'] = 'date';
		} elseif ( is_search() ) {
			$ctx['type'] = 'search';
		} elseif ( is_404() ) {
			$ctx['type'] = '404';
		}
		$this->cache['ctx'] = $ctx;
		return $ctx;
	}

	/**
	 * Current page number for paginated requests.
	 *
	 * @return int
	 */
	public function paged() {
		return max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
	}

	/**
	 * Primary (or first) term for a post.
	 *
	 * @param int|WP_Post $post     Post.
	 * @param string      $taxonomy Taxonomy.
	 * @return WP_Term|null
	 */
	public static function primary_term( $post, $taxonomy = 'category' ) {
		$post = get_post( $post );
		if ( ! $post || ! taxonomy_exists( $taxonomy ) ) {
			return null;
		}
		$terms = get_the_terms( $post, $taxonomy );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return null;
		}
		$primary = (int) get_post_meta( $post->ID, '_ultseo_primary_term', true );
		foreach ( $terms as $term ) {
			if ( $term->term_id === $primary ) {
				return $term;
			}
		}
		return reset( $terms );
	}

	/**
	 * Smart-tag values for the current context.
	 *
	 * @return array
	 */
	public function vars() {
		if ( isset( $this->cache['vars'] ) ) {
			return $this->cache['vars'];
		}
		$ctx  = $this->context();
		$obj  = $ctx['object'];
		$page = $this->paged();

		$vars = array(
			'site_title' => ULTSEO_Options::get( 'site_name' ) ? ULTSEO_Options::get( 'site_name' ) : get_bloginfo( 'name' ),
			'tagline'    => get_bloginfo( 'description' ),
			'sep'        => ULTSEO_Utils::separator(),
			'page'       => $page > 1 ? sprintf(
				/* translators: %d: page number */
				__( 'Page %d', 'webquick-seo' ),
				$page
			) : '',
			'year'       => gmdate( 'Y' ),
			'search'     => is_search() ? get_search_query() : '',
		);

		if ( 'singular' === $ctx['type'] && $obj instanceof WP_Post ) {
			$pt_obj = get_post_type_object( $obj->post_type );
			$cat    = self::primary_term( $obj, 'category' );
			$vars  += array(
				'post_title'       => get_the_title( $obj ),
				'excerpt'          => $this->auto_excerpt( $obj ),
				'category'         => $cat ? $cat->name : '',
				'author'           => get_the_author_meta( 'display_name', $obj->post_author ),
				'date'             => get_the_date( '', $obj ),
				'modified'         => get_the_modified_date( '', $obj ),
				'post_type'        => $pt_obj ? $pt_obj->labels->singular_name : '',
				'post_type_plural' => $pt_obj ? $pt_obj->labels->name : '',
			);
		} elseif ( 'term' === $ctx['type'] && $obj instanceof WP_Term ) {
			$vars += array(
				'term'      => $obj->name,
				'term_desc' => ULTSEO_Utils::clean_text( term_description( $obj->term_id ) ),
			);
		} elseif ( 'author' === $ctx['type'] && $obj instanceof WP_User ) {
			$vars['author'] = $obj->display_name;
		} elseif ( 'pta' === $ctx['type'] ) {
			$pt_obj = $obj instanceof WP_Post_Type ? $obj : null;
			$vars  += array(
				'post_type_plural' => $pt_obj ? $pt_obj->labels->name : '',
				'post_type'        => $pt_obj ? $pt_obj->labels->singular_name : '',
			);
		} elseif ( 'date' === $ctx['type'] ) {
			$vars['date'] = $this->archive_date_label();
		}

		/**
		 * Filter the smart-tag values.
		 *
		 * @param array $vars Tag => value.
		 * @param array $ctx  Context.
		 */
		$vars               = apply_filters( 'ultseo_title_vars', $vars, $ctx );
		$this->cache['vars'] = $vars;
		return $vars;
	}

	/**
	 * Human readable date for date archives.
	 *
	 * @return string
	 */
	private function archive_date_label() {
		$y = (int) get_query_var( 'year' );
		$m = (int) get_query_var( 'monthnum' );
		$d = (int) get_query_var( 'day' );
		if ( $y && $m && $d ) {
			return date_i18n( get_option( 'date_format' ), mktime( 0, 0, 0, $m, $d, $y ) );
		}
		if ( $y && $m ) {
			return date_i18n( 'F Y', mktime( 0, 0, 0, $m, 1, $y ) );
		}
		return $y ? (string) $y : '';
	}

	/**
	 * Excerpt for a post (manual excerpt, else trimmed content).
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public function auto_excerpt( $post ) {
		$text = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;
		if ( post_password_required( $post ) ) {
			return '';
		}
		return ULTSEO_Utils::truncate( ULTSEO_Utils::clean_text( $text ), 160 );
	}

	/**
	 * Resolve the title for the current request.
	 *
	 * @return string
	 */
	public function get_title() {
		if ( isset( $this->cache['title'] ) ) {
			return $this->cache['title'];
		}
		$ctx = $this->context();
		$obj = $ctx['object'];
		$tpl = '';

		switch ( $ctx['type'] ) {
			case 'singular':
				$custom = $obj instanceof WP_Post ? get_post_meta( $obj->ID, '_ultseo_title', true ) : '';
				if ( $custom ) {
					$tpl = $custom;
				} elseif ( $obj instanceof WP_Post && is_front_page() ) {
					$tpl = ULTSEO_Options::get( 'home_title' );
				} elseif ( $obj instanceof WP_Post ) {
					$tpl = ULTSEO_Options::get( 'pt_title_' . $obj->post_type );
				}
				break;
			case 'home':
				$tpl = ULTSEO_Options::get( 'home_title' );
				break;
			case 'term':
				$custom = $obj instanceof WP_Term ? get_term_meta( $obj->term_id, 'ultseo_title', true ) : '';
				$tpl    = $custom ? $custom : ( $obj instanceof WP_Term ? ULTSEO_Options::get( 'tax_title_' . $obj->taxonomy ) : '' );
				break;
			case 'author':
				$custom = $obj instanceof WP_User ? get_user_meta( $obj->ID, 'ultseo_title', true ) : '';
				$tpl    = $custom ? $custom : ULTSEO_Options::get( 'author_title' );
				break;
			case 'pta':
				$pt  = $obj instanceof WP_Post_Type ? $obj->name : '';
				$tpl = ULTSEO_Options::get( 'pta_title_' . $pt );
				break;
			case 'date':
				$tpl = ULTSEO_Options::get( 'date_title' );
				break;
			case 'search':
				$tpl = ULTSEO_Options::get( 'search_title' );
				break;
			case '404':
				$tpl = ULTSEO_Options::get( 'notfound_title' );
				break;
		}

		$title = '';
		if ( '' !== (string) $tpl ) {
			$vars = $this->vars();
			if ( $this->paged() > 1 && false === strpos( $tpl, '{page}' ) ) {
				$tpl .= ' {sep} {page}';
			}
			$title = ULTSEO_Utils::replace_tags( $tpl, $vars );
		}

		/**
		 * Filter the final SEO title.
		 *
		 * @param string $title Title.
		 * @param array  $ctx   Context.
		 */
		$title                = (string) apply_filters( 'ultseo_title', $title, $ctx );
		$this->cache['title'] = $title;
		return $title;
	}

	/**
	 * Resolve the meta description for the current request.
	 *
	 * @return string
	 */
	public function get_description() {
		if ( isset( $this->cache['desc'] ) ) {
			return $this->cache['desc'];
		}
		$ctx  = $this->context();
		$obj  = $ctx['object'];
		$tpl  = '';
		$auto = '';

		switch ( $ctx['type'] ) {
			case 'singular':
				if ( $obj instanceof WP_Post ) {
					$tpl = get_post_meta( $obj->ID, '_ultseo_description', true );
					if ( ! $tpl && is_front_page() ) {
						$tpl = ULTSEO_Options::get( 'home_desc' );
					}
					if ( ! $tpl ) {
						$tpl = ULTSEO_Options::get( 'pt_desc_' . $obj->post_type );
					}
					$auto = $this->auto_excerpt( $obj );
				}
				break;
			case 'home':
				$tpl = ULTSEO_Options::get( 'home_desc' );
				if ( ! $tpl ) {
					$auto = get_bloginfo( 'description' );
				}
				break;
			case 'term':
				if ( $obj instanceof WP_Term ) {
					$tpl  = get_term_meta( $obj->term_id, 'ultseo_description', true );
					$auto = ULTSEO_Utils::truncate( ULTSEO_Utils::clean_text( term_description( $obj->term_id ) ), 160 );
				}
				break;
			case 'author':
				if ( $obj instanceof WP_User ) {
					$tpl  = get_user_meta( $obj->ID, 'ultseo_description', true );
					$tpl  = $tpl ? $tpl : ULTSEO_Options::get( 'author_desc' );
					$auto = ULTSEO_Utils::truncate( ULTSEO_Utils::clean_text( get_the_author_meta( 'description', $obj->ID ) ), 160 );
				}
				break;
		}

		$desc = '';
		if ( $tpl ) {
			$desc = ULTSEO_Utils::replace_tags( $tpl, $this->vars() );
		} elseif ( $auto && ULTSEO_Options::on( 'auto_description' ) ) {
			$desc = $auto;
		}

		/**
		 * Filter the meta description.
		 *
		 * @param string $desc Description.
		 * @param array  $ctx  Context.
		 */
		$desc                = (string) apply_filters( 'ultseo_description', $desc, $ctx );
		$this->cache['desc'] = $desc;
		return $desc;
	}

	/**
	 * Robots directives for the current request.
	 *
	 * @return array<string,bool>
	 */
	public function get_robots() {
		$ctx = $this->context();
		$obj = $ctx['object'];
		$r   = array(
			'noindex'   => false,
			'nofollow'  => false,
			'noarchive' => false,
			'nosnippet' => false,
		);

		switch ( $ctx['type'] ) {
			case 'singular':
				if ( $obj instanceof WP_Post ) {
					$r['noindex'] = ULTSEO_Options::on( 'pt_noindex_' . $obj->post_type );
					foreach ( array_keys( $r ) as $k ) {
						if ( get_post_meta( $obj->ID, '_ultseo_' . $k, true ) ) {
							$r[ $k ] = true;
						}
					}
				}
				break;
			case 'term':
				if ( $obj instanceof WP_Term ) {
					$r['noindex'] = ULTSEO_Options::on( 'tax_noindex_' . $obj->taxonomy ) || '1' === get_term_meta( $obj->term_id, 'ultseo_noindex', true );
				}
				break;
			case 'author':
				$r['noindex'] = ULTSEO_Options::on( 'author_noindex' );
				break;
			case 'date':
				$r['noindex'] = ULTSEO_Options::on( 'date_noindex' );
				break;
			case 'search':
				$r['noindex'] = '1' === (string) ULTSEO_Options::get( 'search_noindex', '1' );
				break;
		}

		if ( $this->paged() > 1 && ULTSEO_Options::on( 'noindex_paginated' ) ) {
			$r['noindex'] = true;
		}

		/**
		 * Filter robots directives.
		 *
		 * @param array $r   Directives.
		 * @param array $ctx Context.
		 */
		return (array) apply_filters( 'ultseo_robots', $r, $ctx );
	}

	/**
	 * Merge directives into core's wp_robots output.
	 *
	 * @param array $robots Robots.
	 * @return array
	 */
	public function filter_robots( $robots ) {
		$r = $this->get_robots();
		foreach ( array( 'noindex', 'nofollow', 'noarchive', 'nosnippet' ) as $k ) {
			if ( ! empty( $r[ $k ] ) ) {
				$robots[ $k ] = true;
			}
		}
		if ( empty( $r['noindex'] ) && empty( $r['nosnippet'] ) ) {
			$robots['max-snippet']       = '-1';
			$robots['max-video-preview'] = '-1';
			if ( empty( $robots['max-image-preview'] ) ) {
				$robots['max-image-preview'] = 'large';
			}
		}
		return $robots;
	}

	/**
	 * Canonical URL for the current request.
	 *
	 * @return string
	 */
	public function get_canonical() {
		if ( isset( $this->cache['canonical'] ) ) {
			return $this->cache['canonical'];
		}
		$ctx   = $this->context();
		$obj   = $ctx['object'];
		$url   = '';
		$paged = $this->paged();

		switch ( $ctx['type'] ) {
			case 'singular':
				if ( $obj instanceof WP_Post ) {
					$custom = get_post_meta( $obj->ID, '_ultseo_canonical', true );
					$url    = $custom ? $custom : get_permalink( $obj );
					if ( ! $custom && $paged > 1 && is_singular() ) {
						$url = get_pagenum_link( $paged );
						$url = preg_replace( '/\?.*$/', '', (string) $url );
					}
				}
				break;
			case 'home':
				$url = is_front_page() ? home_url( '/' ) : get_permalink( get_option( 'page_for_posts' ) );
				if ( $paged > 1 ) {
					$url = get_pagenum_link( $paged );
				}
				break;
			case 'term':
				if ( $obj instanceof WP_Term ) {
					$url = get_term_link( $obj );
					if ( $paged > 1 ) {
						$url = get_pagenum_link( $paged );
					}
				}
				break;
			case 'author':
				if ( $obj instanceof WP_User ) {
					$url = get_author_posts_url( $obj->ID );
					if ( $paged > 1 ) {
						$url = get_pagenum_link( $paged );
					}
				}
				break;
			case 'pta':
				if ( $obj instanceof WP_Post_Type ) {
					$url = get_post_type_archive_link( $obj->name );
				}
				break;
		}
		$url = is_wp_error( $url ) ? '' : (string) $url;
		$url = preg_replace( '/\?.*$/', '', $url );
		$url = (string) apply_filters( 'ultseo_canonical', $url, $ctx );

		$this->cache['canonical'] = $url;
		return $url;
	}

	/**
	 * Print description, canonical and verification tags.
	 */
	public function output_head() {
		if ( is_feed() || is_robots() || is_embed() ) {
			return;
		}

		$desc = $this->get_description();
		if ( '' !== $desc ) {
			printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $desc ) );
		}

		$canon = $this->get_canonical();
		if ( '' !== $canon ) {
			printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $canon ) );
		}

		$verify = array(
			'verify_google'    => 'google-site-verification',
			'verify_bing'      => 'msvalidate.01',
			'verify_yandex'    => 'yandex-verification',
			'verify_baidu'     => 'baidu-site-verification',
			'verify_pinterest' => 'p:domain_verify',
		);
		if ( is_front_page() ) {
			foreach ( $verify as $opt => $name ) {
				$val = trim( (string) ULTSEO_Options::get( $opt ) );
				if ( '' !== $val ) {
					printf( '<meta name="%s" content="%s" />' . "\n", esc_attr( $name ), esc_attr( $val ) );
				}
			}
		}
	}
}
