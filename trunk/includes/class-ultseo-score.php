<?php
/**
 * SEO score (0-100) calculated from a post's saved SEO data and content.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Score engine. The result is cached in post meta so list tables can show and sort it.
 */
class ULTSEO_Score {

	const META = '_ultseo_score';

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'save_post', array( $this, 'on_save' ), 20, 2 );
	}

	/**
	 * Post types that get a score (those with the SEO box enabled).
	 *
	 * @return string[]
	 */
	public static function types() {
		$out = array();
		foreach ( get_post_types( array( 'public' => true ) ) as $pt ) {
			if ( 'attachment' !== $pt && ULTSEO_Options::on( 'pt_metabox_' . $pt ) ) {
				$out[] = $pt;
			}
		}
		return $out;
	}

	/**
	 * Recalculate on save.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public function on_save( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! in_array( $post->post_type, self::types(), true ) ) {
			return;
		}
		self::refresh( $post_id );
	}

	/**
	 * Calculate and store the score.
	 *
	 * @param int $post_id Post ID.
	 * @return array Result of calculate().
	 */
	public static function refresh( $post_id ) {
		$res = self::calculate( $post_id );
		update_post_meta( $post_id, self::META, null === $res['score'] ? -1 : (int) $res['score'] );
		return $res;
	}

	/**
	 * Count words.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	private static function word_count( $text ) {
		return (int) preg_match_all( '/[\p{L}\p{N}\'’-]+/u', $text );
	}

	/**
	 * Calculate a score.
	 *
	 * @param int|WP_Post $post Post.
	 * @return array{score:int|null,level:string,tips:string[]}
	 */
	public static function calculate( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return array(
				'score' => null,
				'level' => 'noindex',
				'tips'  => array(),
			);
		}
		$id = $post->ID;

		if ( get_post_meta( $id, '_ultseo_noindex', true ) || ULTSEO_Options::on( 'pt_noindex_' . $post->post_type ) ) {
			return array(
				'score' => null,
				'level' => 'noindex',
				'tips'  => array( __( 'This page is hidden from search engines (noindex), so it has no score.', 'webquick-seo' ) ),
			);
		}

		$tips  = array();
		$score = 0;
		$key   = strtolower( trim( (string) get_post_meta( $id, '_ultseo_keyphrase', true ) ) );

		$vars  = array(
			'post_title' => get_the_title( $post ),
			'site_title' => get_bloginfo( 'name' ),
			'tagline'    => get_bloginfo( 'description' ),
			'sep'        => ULTSEO_Utils::separator(),
			'year'       => gmdate( 'Y' ),
		);
		$tpl   = (string) get_post_meta( $id, '_ultseo_title', true );
		$tpl   = '' !== $tpl ? $tpl : (string) ULTSEO_Options::get( 'pt_title_' . $post->post_type );
		$title = ULTSEO_Utils::replace_tags( $tpl, $vars );
		$desc  = ULTSEO_Utils::replace_tags( (string) get_post_meta( $id, '_ultseo_description', true ), $vars );

		// SEO title length (10).
		$tl = mb_strlen( $title );
		if ( $tl >= 30 && $tl <= 60 ) {
			$score += 10;
		} elseif ( $tl > 0 ) {
			$score += 5;
			$tips[] = __( 'Make the SEO title 30–60 characters long.', 'webquick-seo' );
		} else {
			$tips[] = __( 'Add an SEO title.', 'webquick-seo' );
		}

		// Meta description (15).
		$dl = mb_strlen( $desc );
		if ( $dl >= 70 && $dl <= 160 ) {
			$score += 15;
		} elseif ( $dl > 0 ) {
			$score += 8;
			$tips[] = __( 'Make the meta description 70–160 characters long.', 'webquick-seo' );
		} else {
			$tips[] = __( 'Write a meta description.', 'webquick-seo' );
		}

		$html  = (string) $post->post_content;
		$text  = ULTSEO_Utils::clean_text( $html );
		$lc    = mb_strtolower( $text );
		$words = self::word_count( $text );

		// Focus keyphrase checks (30).
		if ( '' === $key ) {
			$tips[] = __( 'Set a focus keyphrase.', 'webquick-seo' );
		} else {
			if ( false !== mb_strpos( mb_strtolower( $title ), $key ) ) {
				$score += 8;
			} else {
				$tips[] = __( 'Use the focus keyphrase in the SEO title.', 'webquick-seo' );
			}
			if ( false !== mb_strpos( mb_strtolower( $desc ), $key ) ) {
				$score += 6;
			} else {
				$tips[] = __( 'Use the focus keyphrase in the meta description.', 'webquick-seo' );
			}
			if ( false !== mb_strpos( str_replace( '-', ' ', (string) $post->post_name ), str_replace( '-', ' ', $key ) ) ) {
				$score += 4;
			} else {
				$tips[] = __( 'Use the focus keyphrase in the URL.', 'webquick-seo' );
			}
			$intro = mb_substr( $lc, 0, max( 200, (int) floor( mb_strlen( $lc ) * 0.1 ) ) );
			if ( false !== mb_strpos( $intro, $key ) ) {
				$score += 6;
			} else {
				$tips[] = __( 'Use the focus keyphrase in the introduction.', 'webquick-seo' );
			}
			$uses    = $words ? substr_count( $lc, $key ) : 0;
			$density = $words ? ( $uses * max( 1, self::word_count( $key ) ) / $words ) * 100 : 0;
			if ( $density >= 0.5 && $density <= 3 ) {
				$score += 6;
			} else {
				$tips[] = __( 'Aim for a keyphrase density of 0.5–3%.', 'webquick-seo' );
			}
		}

		// Content length (15).
		if ( $words >= 300 ) {
			$score += 15;
		} elseif ( $words >= 150 ) {
			$score += 8;
			$tips[] = __( 'Add more content (300+ words recommended).', 'webquick-seo' );
		} else {
			$tips[] = __( 'The page is very short. Add more content (300+ words recommended).', 'webquick-seo' );
		}

		// Links (8).
		$internal = 0;
		$external = 0;
		$host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\']/i', $html, $m ) ) {
			foreach ( $m[1] as $href ) {
				$h = (string) wp_parse_url( $href, PHP_URL_HOST );
				if ( '' === $h || $h === $host ) {
					if ( 0 !== strpos( $href, '#' ) && 0 !== strpos( $href, 'mailto:' ) && 0 !== strpos( $href, 'tel:' ) ) {
						++$internal;
					}
				} else {
					++$external;
				}
			}
		}
		if ( $internal ) {
			$score += 5;
		} else {
			$tips[] = __( 'Add an internal link.', 'webquick-seo' );
		}
		if ( $external ) {
			$score += 3;
		}

		// Subheadings (5).
		if ( $words < 300 || preg_match( '/<h[2-4][\s>]/i', $html ) ) {
			$score += 5;
		} else {
			$tips[] = __( 'Break the text up with subheadings.', 'webquick-seo' );
		}

		// Image alt text (5).
		$imgs = (int) preg_match_all( '/<img\b[^>]*>/i', $html, $im );
		if ( $imgs ) {
			$with_alt = 0;
			foreach ( $im[0] as $tag ) {
				if ( preg_match( '/\balt=["\'][^"\']+["\']/i', $tag ) ) {
					++$with_alt;
				}
			}
			if ( $with_alt === $imgs ) {
				$score += 5;
			} else {
				$tips[] = __( 'Add alt text to every image.', 'webquick-seo' );
			}
		} elseif ( has_post_thumbnail( $post ) ) {
			$score += 5;
		} else {
			$score += 2;
		}

		// Readability (12).
		$sentences = preg_split( '/(?<=[.!?])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$sentences = is_array( $sentences ) ? $sentences : array();
		if ( $sentences ) {
			$avg = $words / count( $sentences );
			if ( $avg <= 20 ) {
				$score += 6;
			} else {
				$tips[] = __( 'Shorten your sentences (average over 20 words).', 'webquick-seo' );
			}
			$long = 0;
			foreach ( $sentences as $s ) {
				if ( self::word_count( $s ) > 25 ) {
					++$long;
				}
			}
			if ( ( $long / count( $sentences ) ) <= 0.25 ) {
				$score += 6;
			} else {
				$tips[] = __( 'Too many sentences are longer than 25 words.', 'webquick-seo' );
			}
		}

		$score = max( 0, min( 100, $score ) );
		return array(
			'score' => $score,
			'level' => self::level( $score ),
			'tips'  => $tips,
		);
	}

	/**
	 * Colour level for a score.
	 *
	 * @param int $score Score.
	 * @return string good|ok|bad
	 */
	public static function level( $score ) {
		if ( $score >= 80 ) {
			return 'good';
		}
		return $score >= 50 ? 'ok' : 'bad';
	}

	/**
	 * Gauge SVG markup (escaped).
	 *
	 * @param int|null $score Score or null for noindex.
	 * @param string   $title Tooltip text.
	 * @return string
	 */
	public static function gauge( $score, $title = '' ) {
		$null  = null === $score;
		$score = $null ? 0 : (int) $score;
		$level = $null ? 'noindex' : self::level( $score );
		$label = $null ? __( 'Not scored', 'webquick-seo' ) : sprintf(
			/* translators: %d: score out of 100 */
			__( 'SEO score %d out of 100', 'webquick-seo' ),
			$score
		);
		return '<svg class="ultseo-gauge ' . esc_attr( $level ) . '" viewBox="0 0 36 36" width="36" height="36" role="img" aria-label="' . esc_attr( $label ) . '"><title>' . esc_html( '' !== $title ? $title : $label ) . '</title>'
			. '<circle class="bg" cx="18" cy="18" r="15.9155" fill="none" stroke-width="3.5"/>'
			. '<circle class="fg" cx="18" cy="18" r="15.9155" fill="none" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="' . esc_attr( (string) $score ) . ' 100" transform="rotate(-90 18 18)"/>'
			. '<text x="18" y="21.5" text-anchor="middle">' . ( $null ? '–' : esc_html( (string) $score ) ) . '</text></svg>';
	}
}
