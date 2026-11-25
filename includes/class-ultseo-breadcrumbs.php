<?php
/**
 * Breadcrumbs (shortcode, template function, schema).
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Breadcrumb trail builder.
 */
class ULTSEO_Breadcrumbs {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_shortcode( 'ultseo_breadcrumbs', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'separator' => '',
				'home'      => '',
			),
			$atts,
			'ultseo_breadcrumbs'
		);
		return self::render( $atts );
	}

	/**
	 * Build the crumb list: array of [ label, url ] (url empty for current page).
	 *
	 * @return array
	 */
	public static function get_crumbs() {
		$crumbs = array(
			array( ULTSEO_Options::get( 'bc_home_text' ) ? ULTSEO_Options::get( 'bc_home_text' ) : __( 'Home', 'webquick-seo' ), home_url( '/' ) ),
		);
		if ( is_front_page() ) {
			return $crumbs;
		}

		$ctx = ULTSEO_Titles::instance()->context();
		$obj = $ctx['object'];

		if ( 'singular' === $ctx['type'] && $obj instanceof WP_Post ) {
			$pt = get_post_type_object( $obj->post_type );
			if ( is_post_type_hierarchical( $obj->post_type ) ) {
				$ancestors = array_reverse( get_post_ancestors( $obj ) );
				foreach ( $ancestors as $id ) {
					$crumbs[] = array( get_the_title( $id ), get_permalink( $id ) );
				}
			} else {
				if ( 'post' === $obj->post_type ) {
					$blog = (int) get_option( 'page_for_posts' );
					if ( $blog ) {
						$crumbs[] = array( get_the_title( $blog ), get_permalink( $blog ) );
					}
				} elseif ( $pt && $pt->has_archive ) {
					$crumbs[] = array( $pt->labels->name, get_post_type_archive_link( $obj->post_type ) );
				}
				$taxes = get_object_taxonomies( $obj->post_type, 'objects' );
				foreach ( $taxes as $tax ) {
					if ( $tax->public && $tax->hierarchical ) {
						$term = ULTSEO_Titles::primary_term( $obj, $tax->name );
						if ( $term ) {
							$chain = array_reverse( get_ancestors( $term->term_id, $tax->name, 'taxonomy' ) );
							foreach ( $chain as $tid ) {
								$t = get_term( $tid, $tax->name );
								if ( $t && ! is_wp_error( $t ) ) {
									$crumbs[] = array( $t->name, get_term_link( $t ) );
								}
							}
							$crumbs[] = array( $term->name, get_term_link( $term ) );
						}
						break;
					}
				}
			}
			$crumbs[] = array( get_the_title( $obj ), '' );
		} elseif ( 'home' === $ctx['type'] ) {
			$crumbs[] = array( $obj instanceof WP_Post ? get_the_title( $obj ) : __( 'Blog', 'webquick-seo' ), '' );
		} elseif ( 'term' === $ctx['type'] && $obj instanceof WP_Term ) {
			$chain = array_reverse( get_ancestors( $obj->term_id, $obj->taxonomy, 'taxonomy' ) );
			foreach ( $chain as $tid ) {
				$t = get_term( $tid, $obj->taxonomy );
				if ( $t && ! is_wp_error( $t ) ) {
					$crumbs[] = array( $t->name, get_term_link( $t ) );
				}
			}
			$crumbs[] = array( $obj->name, '' );
		} elseif ( 'author' === $ctx['type'] && $obj instanceof WP_User ) {
			$crumbs[] = array( $obj->display_name, '' );
		} elseif ( 'pta' === $ctx['type'] && $obj instanceof WP_Post_Type ) {
			$crumbs[] = array( $obj->labels->name, '' );
		} elseif ( 'search' === $ctx['type'] ) {
			/* translators: %s: search query */
			$crumbs[] = array( sprintf( __( 'Search results for "%s"', 'webquick-seo' ), get_search_query() ), '' );
		} elseif ( 'date' === $ctx['type'] ) {
			$crumbs[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
		} elseif ( is_404() ) {
			$crumbs[] = array( __( 'Page not found', 'webquick-seo' ), '' );
		}

		/**
		 * Filter the breadcrumb trail.
		 *
		 * @param array $crumbs Crumbs.
		 */
		return (array) apply_filters( 'ultseo_breadcrumbs', $crumbs );
	}

	/**
	 * Render HTML.
	 *
	 * @param array $args separator, home.
	 * @return string Escaped HTML.
	 */
	public static function render( $args = array() ) {
		$crumbs = self::get_crumbs();
		if ( count( $crumbs ) < 2 && ! is_front_page() ) {
			return '';
		}
		$sep = ! empty( $args['separator'] ) ? $args['separator'] : ULTSEO_Options::get( 'bc_separator' );
		if ( ! empty( $args['home'] ) ) {
			$crumbs[0][0] = $args['home'];
		}
		$show_current = ULTSEO_Options::on( 'bc_show_current' );
		$link_current = ULTSEO_Options::on( 'bc_link_current' );

		$items = array();
		$last  = count( $crumbs ) - 1;
		foreach ( $crumbs as $i => $c ) {
			if ( $i === $last && ! $show_current ) {
				continue;
			}
			$label = esc_html( wp_strip_all_tags( $c[0] ) );
			if ( $c[1] && ( $i !== $last || $link_current ) ) {
				$items[] = '<a href="' . esc_url( $c[1] ) . '">' . $label . '</a>';
			} else {
				$items[] = '<span class="ultseo-breadcrumb-current" aria-current="page">' . $label . '</span>';
			}
		}
		$sep_html = ' <span class="ultseo-breadcrumb-sep" aria-hidden="true">' . esc_html( $sep ) . '</span> ';
		return '<nav class="ultseo-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumbs', 'webquick-seo' ) . '">' . implode( $sep_html, $items ) . '</nav>';
	}

	/**
	 * BreadcrumbList node for the schema graph.
	 *
	 * @param string $url Canonical URL of the page.
	 * @return array
	 */
	public static function schema_node( $url ) {
		$crumbs = self::get_crumbs();
		if ( count( $crumbs ) < 2 ) {
			return array();
		}
		$list = array();
		foreach ( $crumbs as $i => $c ) {
			$item = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => wp_strip_all_tags( $c[0] ),
			);
			$item['item'] = $c[1] ? $c[1] : $url;
			$list[]       = $item;
		}
		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $url . '#breadcrumb',
			'itemListElement' => $list,
		);
	}
}
