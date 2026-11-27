<?php
/**
 * SEO score gauge column in the Pages / Posts list tables.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * List-table column.
 */
class ULTSEO_Admin_Columns {

	const COL = 'ultseo_score';

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'pre_get_posts', array( $this, 'sort' ) );
		add_action( 'admin_post_ultseo_rescore', array( $this, 'rescore' ) );
	}

	/**
	 * Attach to each enabled post type.
	 */
	public function register() {
		if ( ! ULTSEO_Utils::user_can_edit_seo() ) {
			return;
		}
		foreach ( ULTSEO_Score::types() as $pt ) {
			add_filter( "manage_{$pt}_posts_columns", array( $this, 'columns' ) );
			add_action( "manage_{$pt}_posts_custom_column", array( $this, 'render' ), 10, 2 );
			add_filter( "manage_edit-{$pt}_sortable_columns", array( $this, 'sortable' ) );
		}
	}

	/**
	 * Add the column after the title.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public function columns( $cols ) {
		$out = array();
		foreach ( $cols as $k => $label ) {
			$out[ $k ] = $label;
			if ( 'title' === $k ) {
				$out[ self::COL ] = __( 'SEO', 'webquick-seo' );
			}
		}
		if ( ! isset( $out[ self::COL ] ) ) {
			$out[ self::COL ] = __( 'SEO', 'webquick-seo' );
		}
		return $out;
	}

	/**
	 * Sortable.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public function sortable( $cols ) {
		$cols[ self::COL ] = self::COL;
		return $cols;
	}

	/**
	 * Render a cell.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post ID.
	 */
	public function render( $col, $post_id ) {
		if ( self::COL !== $col ) {
			return;
		}
		$stored = get_post_meta( $post_id, ULTSEO_Score::META, true );
		$res    = ULTSEO_Score::calculate( $post_id );
		if ( '' === $stored || (int) $stored !== ( null === $res['score'] ? -1 : (int) $res['score'] ) ) {
			update_post_meta( $post_id, ULTSEO_Score::META, null === $res['score'] ? -1 : (int) $res['score'] );
		}
		$title = null === $res['score']
			? implode( ' ', $res['tips'] )
			: sprintf(
				/* translators: 1: score, 2: list of tips */
				__( 'SEO score: %1$d/100. %2$s', 'webquick-seo' ),
				$res['score'],
				$res['tips'] ? __( 'To improve:', 'webquick-seo' ) . ' ' . implode( ' ', array_slice( $res['tips'], 0, 3 ) ) : __( 'Looking good!', 'webquick-seo' )
			);
		$edit = get_edit_post_link( $post_id, 'raw' );
		echo '<a href="' . esc_url( (string) $edit ) . '" class="ultseo-gauge-link">' . ULTSEO_Score::gauge( $res['score'], $title ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in gauge().
	}

	/**
	 * Column styles on list screens.
	 *
	 * @param string $hook Hook.
	 */
	public function assets( $hook ) {
		if ( 'edit.php' === $hook ) {
			wp_enqueue_style( 'ultseo-score', ULTSEO_URL . 'assets/css/score.css', array(), ULTSEO_VERSION );
		}
	}

	/**
	 * Sort by score.
	 *
	 * @param WP_Query $query Query.
	 */
	public function sort( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || self::COL !== $query->get( 'orderby' ) ) {
			return;
		}
		$query->set(
			'meta_query', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin list sorting only.
			array(
				'relation'       => 'OR',
				'ultseo_score_c' => array(
					'key'  => ULTSEO_Score::META,
					'type' => 'NUMERIC',
				),
				array(
					'key'     => ULTSEO_Score::META,
					'compare' => 'NOT EXISTS',
				),
			)
		);
		$query->set( 'orderby', 'ultseo_score_c' );
	}

	/**
	 * Recalculate all scores in batches (Tools page).
	 */
	public function rescore() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'webquick-seo' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'ultseo_rescore' );
		$offset = isset( $_REQUEST['offset'] ) ? absint( $_REQUEST['offset'] ) : 0;
		$total  = isset( $_REQUEST['total'] ) ? absint( $_REQUEST['total'] ) : 0;
		$ids    = get_posts(
			array(
				'post_type'              => ULTSEO_Score::types(),
				'post_status'            => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page'         => 100,
				'offset'                 => $offset,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);
		foreach ( $ids as $id ) {
			ULTSEO_Score::refresh( (int) $id );
		}
		$total += count( $ids );
		if ( count( $ids ) === 100 ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'action'   => 'ultseo_rescore',
						'offset'   => $offset + 100,
						'total'    => $total,
						'_wpnonce' => wp_create_nonce( 'ultseo_rescore' ),
					),
					admin_url( 'admin-post.php' )
				)
			);
			exit;
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'ultseo-tools', 'rescored' => $total ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
