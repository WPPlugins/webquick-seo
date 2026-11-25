<?php
/**
 * Open Graph and Twitter Card tags.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Social meta output.
 */
class ULTSEO_Social {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'output' ), 5 );
		add_filter( 'language_attributes', array( $this, 'noop' ) );
	}

	/**
	 * Placeholder to keep filter surface stable for future prefix handling.
	 *
	 * @param string $out Attributes.
	 * @return string
	 */
	public function noop( $out ) {
		return $out;
	}

	/**
	 * Resolve the social image for the current request.
	 *
	 * @param string $custom_key Post meta key holding a custom image URL.
	 * @return array{url:string,width:int,height:int,alt:string}
	 */
	public function get_image( $custom_key = '_ultseo_og_image' ) {
		$img = array(
			'url'    => '',
			'width'  => 0,
			'height' => 0,
			'alt'    => '',
		);
		$ctx = ULTSEO_Titles::instance()->context();
		$obj = $ctx['object'];

		if ( 'singular' === $ctx['type'] && $obj instanceof WP_Post ) {
			$custom = get_post_meta( $obj->ID, $custom_key, true );
			if ( $custom ) {
				$img['url'] = $custom;
			} elseif ( has_post_thumbnail( $obj ) ) {
				$id  = get_post_thumbnail_id( $obj );
				$src = wp_get_attachment_image_src( $id, 'full' );
				if ( $src ) {
					$img = array(
						'url'    => $src[0],
						'width'  => (int) $src[1],
						'height' => (int) $src[2],
						'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
					);
				}
			} else {
				$img['url'] = ULTSEO_Utils::first_image( $obj->post_content );
			}
		} elseif ( 'term' === $ctx['type'] && $obj instanceof WP_Term ) {
			$img['url'] = (string) get_term_meta( $obj->term_id, 'ultseo_og_image', true );
		}

		if ( '' === $img['url'] ) {
			$img['url'] = (string) ULTSEO_Options::get( 'og_default_image' );
		}
		return $img;
	}

	/**
	 * Print the tags.
	 */
	public function output() {
		if ( is_feed() || is_robots() || is_embed() || is_404() ) {
			return;
		}
		$titles = ULTSEO_Titles::instance();
		$ctx    = $titles->context();
		$obj    = $ctx['object'];
		$is_post = 'singular' === $ctx['type'] && $obj instanceof WP_Post;

		$title = $titles->get_title();
		$desc  = $titles->get_description();
		if ( $is_post ) {
			$title = get_post_meta( $obj->ID, '_ultseo_og_title', true ) ? get_post_meta( $obj->ID, '_ultseo_og_title', true ) : $title;
			$desc  = get_post_meta( $obj->ID, '_ultseo_og_description', true ) ? get_post_meta( $obj->ID, '_ultseo_og_description', true ) : $desc;
		}
		$title = wp_strip_all_tags( $title );

		$type = 'website';
		if ( $is_post && 'post' === $obj->post_type ) {
			$type = 'article';
		} elseif ( $is_post && 'product' === $obj->post_type && class_exists( 'WooCommerce' ) ) {
			$type = 'product';
		} elseif ( 'author' === $ctx['type'] ) {
			$type = 'profile';
		}
		$type = (string) apply_filters( 'ultseo_og_type', $type, $ctx );

		$url   = $titles->get_canonical();
		$image = $this->get_image( '_ultseo_og_image' );

		$og = array(
			'og:locale'      => get_locale(),
			'og:type'        => $type,
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
			'og:site_name'   => ULTSEO_Options::get( 'site_name' ) ? ULTSEO_Options::get( 'site_name' ) : get_bloginfo( 'name' ),
		);
		foreach ( $og as $prop => $val ) {
			if ( '' !== (string) $val ) {
				$this->meta( 'property', $prop, $val, 'og:url' === $prop );
			}
		}
		if ( $image['url'] ) {
			$this->meta( 'property', 'og:image', $image['url'], true );
			if ( 0 === strpos( $image['url'], 'https://' ) ) {
				$this->meta( 'property', 'og:image:secure_url', $image['url'], true );
			}
			if ( $image['width'] ) {
				$this->meta( 'property', 'og:image:width', $image['width'] );
				$this->meta( 'property', 'og:image:height', $image['height'] );
			}
			if ( $image['alt'] ) {
				$this->meta( 'property', 'og:image:alt', $image['alt'] );
			}
		}

		if ( 'article' === $type && $is_post ) {
			$this->meta( 'property', 'article:published_time', get_post_time( 'c', true, $obj ) );
			$this->meta( 'property', 'article:modified_time', get_post_modified_time( 'c', true, $obj ) );
			$cat = ULTSEO_Titles::primary_term( $obj, 'category' );
			if ( $cat ) {
				$this->meta( 'property', 'article:section', $cat->name );
			}
			$tags = get_the_tags( $obj->ID );
			if ( $tags ) {
				foreach ( array_slice( $tags, 0, 6 ) as $tag ) {
					$this->meta( 'property', 'article:tag', $tag->name );
				}
			}
			$publisher = ULTSEO_Options::get( 'social_facebook' );
			if ( $publisher ) {
				$this->meta( 'property', 'article:publisher', $publisher, true );
			}
		}

		$app_id = trim( (string) ULTSEO_Options::get( 'fb_app_id' ) );
		if ( '' !== $app_id ) {
			$this->meta( 'property', 'fb:app_id', $app_id );
		}

		// Twitter / X card.
		$card = ULTSEO_Options::get( 'twitter_card' );
		$tw_title = $title;
		$tw_desc  = $desc;
		$tw_image = $image;
		if ( $is_post ) {
			$tw_title = get_post_meta( $obj->ID, '_ultseo_tw_title', true ) ? get_post_meta( $obj->ID, '_ultseo_tw_title', true ) : $title;
			$tw_desc  = get_post_meta( $obj->ID, '_ultseo_tw_description', true ) ? get_post_meta( $obj->ID, '_ultseo_tw_description', true ) : $desc;
			$tw_custom = get_post_meta( $obj->ID, '_ultseo_tw_image', true );
			if ( $tw_custom ) {
				$tw_image['url'] = $tw_custom;
			}
		}
		if ( ! $tw_image['url'] ) {
			$card = 'summary';
		}
		$this->meta( 'name', 'twitter:card', $card );
		$this->meta( 'name', 'twitter:title', wp_strip_all_tags( $tw_title ) );
		$this->meta( 'name', 'twitter:description', $tw_desc );
		if ( $tw_image['url'] ) {
			$this->meta( 'name', 'twitter:image', $tw_image['url'], true );
		}
		$handle = ltrim( trim( (string) ULTSEO_Options::get( 'twitter_username' ) ), '@' );
		if ( '' !== $handle ) {
			$this->meta( 'name', 'twitter:site', '@' . $handle );
			$this->meta( 'name', 'twitter:creator', '@' . $handle );
		}
	}

	/**
	 * Print one meta tag.
	 *
	 * @param string $attr  property|name.
	 * @param string $key   Key.
	 * @param string $value Value.
	 * @param bool   $is_url Treat as URL.
	 */
	private function meta( $attr, $key, $value, $is_url = false ) {
		if ( '' === (string) $value ) {
			return;
		}
		if ( $is_url && is_ssl() ) {
			// Serve this site's own URLs over https when the site is on https (avoids mixed-content images).
			$host = wp_parse_url( (string) $value, PHP_URL_HOST );
			if ( $host && 0 === strcasecmp( $host, (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
				$value = set_url_scheme( (string) $value, 'https' );
			}
		}
		printf(
			'<meta %1$s="%2$s" content="%3$s" />' . "\n",
			esc_attr( $attr ),
			esc_attr( $key ),
			$is_url ? esc_url( $value ) : esc_attr( $value )
		);
	}
}
