<?php
/**
 * Image SEO: automatic alt text / title attributes and attachment-page redirects.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Image SEO.
 */
class ULTSEO_Image {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'add_attachment', array( $this, 'on_upload' ) );
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'attributes' ), 20, 2 );
		add_filter( 'the_content', array( $this, 'content' ), 20 );
		add_action( 'template_redirect', array( $this, 'attachment_redirect' ), 2 );
	}

	/**
	 * Build text from a template.
	 *
	 * @param string       $tpl Template.
	 * @param int          $id  Attachment ID.
	 * @param WP_Post|null $parent Parent post.
	 * @return string
	 */
	private function from_template( $tpl, $id, $parent = null ) {
		$file = pathinfo( (string) get_attached_file( $id ), PATHINFO_FILENAME );
		$name = get_the_title( $id );
		$name = $name ? $name : $file;
		$vars = array(
			'image_title' => $this->prettify( $name ),
			'image_name'  => $this->prettify( $file ),
			'post_title'  => $parent ? get_the_title( $parent ) : '',
			'site_title'  => get_bloginfo( 'name' ),
			'alt_tag'     => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		);
		return ULTSEO_Utils::replace_tags( $tpl, $vars );
	}

	/**
	 * Clean up file-name style text.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function prettify( $text ) {
		$text = preg_replace( '/[-_]+/', ' ', (string) $text );
		$text = preg_replace( '/\s*\d{2,4}x\d{2,4}\s*$/', '', $text );
		if ( ULTSEO_Options::on( 'image_strip' ) ) {
			$text = preg_replace( '/[^\p{L}\p{N}\s]+/u', ' ', $text );
		}
		$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
		$case = ULTSEO_Options::get( 'image_case' );
		if ( 'title' === $case ) {
			$text = mb_convert_case( $text, MB_CASE_TITLE, 'UTF-8' );
		} elseif ( 'sentence' === $case ) {
			$text = mb_strtoupper( mb_substr( $text, 0, 1 ) ) . mb_strtolower( mb_substr( $text, 1 ) );
		}
		return $text;
	}

	/**
	 * Set alt text on upload.
	 *
	 * @param int $id Attachment ID.
	 */
	public function on_upload( $id ) {
		if ( ! wp_attachment_is_image( $id ) || ! ULTSEO_Options::on( 'image_alt_enabled' ) ) {
			return;
		}
		if ( '' === (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
			$alt = $this->from_template( ULTSEO_Options::get( 'image_alt_template' ), $id );
			if ( '' !== $alt ) {
				update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
			}
		}
	}

	/**
	 * Fill missing alt/title on wp_get_attachment_image().
	 *
	 * @param array   $attr       Attributes.
	 * @param WP_Post $attachment Attachment.
	 * @return array
	 */
	public function attributes( $attr, $attachment ) {
		if ( ULTSEO_Options::on( 'image_alt_enabled' ) && empty( $attr['alt'] ) ) {
			$attr['alt'] = $this->from_template( ULTSEO_Options::get( 'image_alt_template' ), $attachment->ID, get_post( $attachment->post_parent ) );
		}
		if ( ULTSEO_Options::on( 'image_title_enabled' ) && empty( $attr['title'] ) ) {
			$attr['title'] = $this->from_template( ULTSEO_Options::get( 'image_title_template' ), $attachment->ID, get_post( $attachment->post_parent ) );
		}
		return $attr;
	}

	/**
	 * Fill missing alt attributes inside post content.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function content( $content ) {
		if ( ! ULTSEO_Options::on( 'image_alt_enabled' ) || false === strpos( $content, '<img' ) ) {
			return $content;
		}
		$post = get_post();
		$proc = new WP_HTML_Tag_Processor( $content );
		while ( $proc->next_tag( 'img' ) ) {
			$alt = $proc->get_attribute( 'alt' );
			if ( null !== $alt && '' !== $alt ) {
				continue;
			}
			$cls = (string) $proc->get_attribute( 'class' );
			$id  = 0;
			if ( preg_match( '/wp-image-(\d+)/', $cls, $m ) ) {
				$id = (int) $m[1];
			}
			if ( $id ) {
				$text = $this->from_template( ULTSEO_Options::get( 'image_alt_template' ), $id, $post );
			} else {
				$src  = (string) $proc->get_attribute( 'src' );
				$text = $this->prettify( pathinfo( (string) wp_parse_url( $src, PHP_URL_PATH ), PATHINFO_FILENAME ) );
			}
			if ( '' === $text && $post ) {
				$text = get_the_title( $post );
			}
			if ( '' !== $text ) {
				$proc->set_attribute( 'alt', $text );
			}
		}
		return $proc->get_updated_html();
	}

	/**
	 * Redirect attachment pages to their parent post (or the file itself).
	 */
	public function attachment_redirect() {
		if ( ! ULTSEO_Options::on( 'redirect_attachments' ) || ! is_attachment() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$url = $post->post_parent ? get_permalink( $post->post_parent ) : wp_get_attachment_url( $post->ID );
		if ( $url ) {
			wp_safe_redirect( $url, 301, 'WebQuick SEO' );
			exit;
		}
	}
}
