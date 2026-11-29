<?php
/**
 * Helpers.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Utility methods.
 */
class ULTSEO_Utils {

	/**
	 * Whether the editor language is English.
	 *
	 * The transition-word and passive-voice checks and the headline power words use English
	 * word lists, so they are only run for English. Filter: ultseo_english_analysis.
	 *
	 * @return bool
	 */
	public static function is_english() {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		return (bool) apply_filters( 'ultseo_english_analysis', 0 === strpos( (string) $locale, 'en' ) );
	}

	/**
	 * Strip tags/shortcodes and normalise whitespace.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function clean_text( $html ) {
		$text = wp_strip_all_tags( strip_shortcodes( (string) $html ), true );
		$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Multibyte-safe truncate on a word boundary.
	 *
	 * @param string $text   Text.
	 * @param int    $max    Max chars.
	 * @param string $suffix Suffix.
	 * @return string
	 */
	public static function truncate( $text, $max, $suffix = '…' ) {
		$text = (string) $text;
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut   = mb_substr( $text, 0, $max - mb_strlen( $suffix ) );
		$space = mb_strrpos( $cut, ' ' );
		if ( false !== $space && $space > $max * 0.6 ) {
			$cut = mb_substr( $cut, 0, $space );
		}
		// Unicode-safe: rtrim() with multibyte characters would work byte by byte and could corrupt UTF-8.
		return preg_replace( '/[\s,.;:\-–—]+$/u', '', $cut ) . $suffix;
	}

	/**
	 * Title separator character.
	 *
	 * @return string
	 */
	public static function separator() {
		return (string) ULTSEO_Options::get( 'separator' );
	}

	/**
	 * Replace {tags} in a template.
	 *
	 * @param string $template Template.
	 * @param array  $vars     Tag => value.
	 * @return string
	 */
	public static function replace_tags( $template, array $vars ) {
		$map = array();
		foreach ( $vars as $k => $v ) {
			$map[ '{' . $k . '}' ] = (string) $v;
		}
		$out = strtr( (string) $template, $map );
		$out = preg_replace( '/\{[a-z_]+\}/', '', $out );
		$out = preg_replace( '/\s+/u', ' ', $out );
		// Tidy dangling separators left by empty tags.
		$sep = preg_quote( self::separator(), '/' );
		if ( '' !== self::separator() ) {
			$out = preg_replace( '/(\s' . $sep . '\s*){2,}/u', ' ' . self::separator() . ' ', $out );
			$out = preg_replace( '/(^\s*' . $sep . '\s+|\s+' . $sep . '\s*$)/u', '', $out );
		}
		return trim( $out );
	}

	/**
	 * Absolute URL of the current request (no query string).
	 *
	 * @return string
	 */
	public static function current_url() {
		global $wp;
		return user_trailingslashit( home_url( $wp->request ?? '' ) );
	}

	/**
	 * Can the current user edit SEO fields on a post?
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function user_can_edit_seo( $post_id = 0 ) {
		if ( $post_id && ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		$user = wp_get_current_user();
		$allowed = (array) ULTSEO_Options::get( 'edit_roles' );
		return (bool) array_intersect( (array) $user->roles, $allowed );
	}

	/**
	 * First <img> src in HTML.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function first_image( $html ) {
		if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $html, $m ) ) {
			return esc_url_raw( $m[1] );
		}
		return '';
	}

	/**
	 * Recursively drop empty values from an array (keeps 0 and "0").
	 *
	 * @param array $data Data.
	 * @return array
	 */
	public static function prune( array $data ) {
		foreach ( $data as $k => $v ) {
			if ( is_array( $v ) ) {
				$data[ $k ] = self::prune( $v );
				if ( array() === $data[ $k ] ) {
					unset( $data[ $k ] );
				}
			} elseif ( '' === $v || null === $v ) {
				unset( $data[ $k ] );
			}
		}
		return $data;
	}

	/**
	 * Escape a string for XML output.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function xml( $text ) {
		return htmlspecialchars( (string) $text, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Convert a path-like string to a normalised redirect source.
	 *
	 * @param string $path Path or URL.
	 * @return string
	 */
	public static function normalise_path( $path ) {
		$path = trim( (string) $path );
		if ( preg_match( '#^https?://#i', $path ) ) {
			$parts = wp_parse_url( $path );
			$path  = ( $parts['path'] ?? '/' ) . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
			$home  = wp_parse_url( home_url() );
			$base  = $home['path'] ?? '';
			if ( $base && 0 === strpos( $path, $base ) ) {
				$path = substr( $path, strlen( $base ) );
			}
		}
		if ( '' === $path || '/' !== $path[0] ) {
			$path = '/' . $path;
		}
		if ( '/' !== $path && false === strpos( $path, '?' ) ) {
			$path = untrailingslashit( $path );
		}
		return $path;
	}
}
