<?php
/**
 * [ultseo_posts] shortcode: a simple, SEO-friendly grid of recent posts.
 *
 * Handy for blog landing pages built with page builders that lack a posts widget.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Recent posts grid.
 */
class ULTSEO_Posts {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_shortcode( 'ultseo_posts', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Shortcode callback.
	 *
	 * Attributes: count (1-24, default 9), category (slug), columns (1-4, default 3), paginate (yes/no).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'count'    => 9,
				'category' => '',
				'columns'  => 3,
				'paginate' => 'yes',
			),
			$atts,
			'ultseo_posts'
		);

		$count   = max( 1, min( 24, (int) $atts['count'] ) );
		$columns = max( 1, min( 4, (int) $atts['columns'] ) );
		$paged   = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $count,
			'paged'               => $paged,
			'ignore_sticky_posts' => true,
		);
		if ( '' !== $atts['category'] ) {
			$args['category_name'] = sanitize_text_field( $atts['category'] );
		}

		$query = new WP_Query( $args );
		if ( ! $query->have_posts() ) {
			return '<p class="ultseo-posts-empty">' . esc_html__( 'No articles yet.', 'webquick-seo' ) . '</p>';
		}

		self::print_styles();
		$out = '<div class="ultseo-posts ultseo-cols-' . (int) $columns . '">';
		while ( $query->have_posts() ) {
			$query->the_post();
			$cats = get_the_category();
			$out .= '<article class="ultseo-post">';
			if ( has_post_thumbnail() ) {
				$out .= '<a class="ultseo-post-img" href="' . esc_url( get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( null, 'medium_large', array( 'loading' => 'lazy' ) ) . '</a>';
			}
			$out .= '<div class="ultseo-post-body">';
			if ( ! empty( $cats ) ) {
				$out .= '<span class="ultseo-post-cat">' . esc_html( $cats[0]->name ) . '</span>';
			}
			$out .= '<h3><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h3>';
			$out .= '<p>' . esc_html( wp_trim_words( get_the_excerpt(), 24 ) ) . '</p>';
			$out .= '<a class="ultseo-post-more" href="' . esc_url( get_permalink() ) . '">' . esc_html__( 'Read article', 'webquick-seo' ) . '</a>';
			$out .= '</div></article>';
		}
		$out .= '</div>';

		if ( 'yes' === $atts['paginate'] && $query->max_num_pages > 1 ) {
			$links = paginate_links(
				array(
					'total'   => (int) $query->max_num_pages,
					'current' => $paged,
					'type'    => 'list',
				)
			);
			if ( $links ) {
				$out .= '<nav class="ultseo-posts-nav" aria-label="' . esc_attr__( 'Articles', 'webquick-seo' ) . '">' . wp_kses_post( $links ) . '</nav>';
			}
		}
		wp_reset_postdata();
		return $out;
	}

	/**
	 * Print the grid CSS once.
	 */
	private static function print_styles() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		wp_register_style( 'ultseo-posts', false, array(), ULTSEO_VERSION );
		wp_enqueue_style( 'ultseo-posts' );
		wp_add_inline_style(
			'ultseo-posts',
			'.ultseo-posts{display:grid;gap:24px;grid-template-columns:repeat(3,1fr)}.ultseo-posts.ultseo-cols-1{grid-template-columns:1fr}.ultseo-posts.ultseo-cols-2{grid-template-columns:repeat(2,1fr)}.ultseo-posts.ultseo-cols-4{grid-template-columns:repeat(4,1fr)}' .
			'.ultseo-post{background:#fff;border:1px solid #e1e9f6;border-radius:18px;overflow:hidden;box-shadow:0 10px 30px rgba(16,32,63,.08);display:flex;flex-direction:column}.ultseo-post-img img{display:block;width:100%;height:190px;object-fit:cover}' .
			'.ultseo-post-body{padding:22px 22px 24px;display:flex;flex-direction:column;gap:10px}.ultseo-post-cat{align-self:flex-start;background:#eaf2ff;color:#0071fc;border-radius:50px;padding:4px 12px;font-size:12px;font-weight:600}' .
			'.ultseo-post h3{margin:0;font-size:19px;line-height:1.3}.ultseo-post h3 a{color:#10203f;text-decoration:none}.ultseo-post p{margin:0;color:#4a5a75;font-size:15px;line-height:1.6}.ultseo-post-more{color:#0071fc;font-weight:600;text-decoration:none}' .
			'.ultseo-posts-nav ul{display:flex;gap:8px;justify-content:center;list-style:none;padding:0;margin:32px 0 0;flex-wrap:wrap}.ultseo-posts-nav a,.ultseo-posts-nav span{display:inline-block;padding:8px 14px;border-radius:50px;border:1px solid #e1e9f6;color:#10203f;text-decoration:none}.ultseo-posts-nav .current{background:#0071fc;color:#fff;border-color:#0071fc}' .
			'@media(max-width:1024px){.ultseo-posts,.ultseo-posts.ultseo-cols-4{grid-template-columns:repeat(2,1fr)}}@media(max-width:640px){.ultseo-posts,.ultseo-posts.ultseo-cols-2,.ultseo-posts.ultseo-cols-4{grid-template-columns:1fr}}'
		);
	}
}
