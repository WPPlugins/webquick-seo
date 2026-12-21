<?php
/**
 * Admin screens for redirects and the 404 monitor.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirects admin.
 */
class ULTSEO_Admin_Redirects {

	const PER_PAGE = 25;

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_post_ultseo_redirect_add', array( $this, 'handle_add' ) );
		add_action( 'admin_post_ultseo_redirect_row', array( $this, 'handle_row' ) );
		add_action( 'admin_post_ultseo_404_clear', array( $this, 'handle_404_clear' ) );
		add_action( 'admin_post_ultseo_redirect_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_ultseo_redirect_import', array( $this, 'handle_import' ) );
	}

	/**
	 * Register submenu.
	 */
	public function menu() {
		add_submenu_page( 'ultseo', __( 'Redirects', 'webquick-seo' ), __( 'Redirects', 'webquick-seo' ), 'ultseo_manage', 'ultseo-redirects', array( $this, 'page' ) );
	}

	/**
	 * Guard for handlers.
	 *
	 * @param string $action Nonce action.
	 */
	private function guard( $action ) {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'webquick-seo' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Redirect back with a message code.
	 *
	 * @param string $msg Code.
	 * @param string $tab Tab.
	 */
	private function back( $msg, $tab = 'redirects' ) {
		wp_safe_redirect( add_query_arg( array( 'page' => 'ultseo-redirects', 'tab' => $tab, 'ultseo_msg' => $msg ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Add a redirect.
	 */
	public function handle_add() {
		$this->guard( 'ultseo_redirect_add' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce and capability verified in guard() above.
		$source = isset( $_POST['source'] ) ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : '';
		$target = isset( $_POST['target'] ) ? esc_url_raw( wp_unslash( $_POST['target'] ) ) : '';
		if ( '' === $target && isset( $_POST['target'] ) ) {
			// Relative targets are allowed.
			$t      = sanitize_text_field( wp_unslash( $_POST['target'] ) );
			$target = ( '' !== $t && '/' === $t[0] ) ? $t : '';
		}
		$type  = isset( $_POST['type'] ) ? absint( $_POST['type'] ) : 301;
		$match = isset( $_POST['match_type'] ) ? sanitize_key( wp_unslash( $_POST['match_type'] ) ) : 'exact';
		if ( '' === $source ) {
			$this->back( 'missing' );
		}
		$res = ULTSEO_Redirects::add( $source, $target, $type, $match );
		if ( is_wp_error( $res ) ) {
			$this->back( $res->get_error_code() );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$this->back( 'added' );
	}

	/**
	 * Delete / toggle a single row.
	 */
	public function handle_row() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce verified in guard() immediately below, using the id.
		$id = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;
		$do = isset( $_REQUEST['do'] ) ? sanitize_key( wp_unslash( $_REQUEST['do'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$this->guard( 'ultseo_redirect_row_' . $id );
		global $wpdb;
		$table = esc_sql( ULTSEO_Redirects::table() );
		if ( 'delete' === $do ) {
			$wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		} elseif ( 'toggle' === $do ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = 1 - status WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} elseif ( 'delete404' === $do ) {
			$wpdb->delete( ULTSEO_Redirects::log_table(), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$this->back( 'deleted', '404' );
		}
		ULTSEO_Redirects::flush_cache();
		$this->back( 'updated' );
	}

	/**
	 * Clear the 404 log.
	 */
	public function handle_404_clear() {
		$this->guard( 'ultseo_404_clear' );
		global $wpdb;
		$table = esc_sql( ULTSEO_Redirects::log_table() );
		$wpdb->query( "TRUNCATE TABLE {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$this->back( 'cleared', '404' );
	}

	/**
	 * Export redirects as CSV.
	 */
	public function handle_export() {
		$this->guard( 'ultseo_redirect_export' );
		global $wpdb;
		$table = esc_sql( ULTSEO_Redirects::table() );
		$rows  = $wpdb->get_results( "SELECT source, target, type, match_type, status FROM {$table} ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="webquick-seo-redirects-' . gmdate( 'Ymd' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fputcsv( $out, array( 'source', 'target', 'type', 'match_type', 'status' ) );
		foreach ( (array) $rows as $r ) {
			// Neutralise spreadsheet formula injection.
			foreach ( array( 'source', 'target' ) as $k ) {
				if ( isset( $r[ $k ] ) && preg_match( '/^[=+\-@]/', $r[ $k ] ) ) {
					$r[ $k ] = "'" . $r[ $k ];
				}
			}
			fputcsv( $out, $r );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Import redirects from CSV.
	 */
	public function handle_import() {
		$this->guard( 'ultseo_redirect_import' );
		$file = isset( $_FILES['csv'] ) ? $_FILES['csv'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- Verified in guard(); validated below.
		if ( ! $file || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) || (int) $file['size'] > 2 * MB_IN_BYTES ) {
			$this->back( 'badfile' );
		}
		$check = wp_check_filetype( sanitize_file_name( (string) $file['name'] ), array( 'csv' => 'text/csv' ) );
		if ( 'csv' !== $check['ext'] ) {
			$this->back( 'badfile' );
		}
		$fh = fopen( $file['tmp_name'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $fh ) {
			$this->back( 'badfile' );
		}
		$count  = 0;
		$header = fgetcsv( $fh );
		while ( ( $row = fgetcsv( $fh ) ) !== false && $count < 2000 ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
			if ( count( $row ) < 2 ) {
				continue;
			}
			$source = ltrim( sanitize_text_field( $row[0] ), "'" );
			$target = ltrim( trim( (string) $row[1] ), "'" );
			$target = preg_match( '#^https?://#i', $target ) ? esc_url_raw( $target ) : sanitize_text_field( $target );
			$res    = ULTSEO_Redirects::add( $source, $target, isset( $row[2] ) ? (int) $row[2] : 301, isset( $row[3] ) ? sanitize_key( $row[3] ) : 'exact' );
			if ( ! is_wp_error( $res ) ) {
				++$count;
			}
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		unset( $header );
		$this->back( 'imported_' . $count );
	}

	/**
	 * Messages.
	 *
	 * @param string $code Code.
	 * @return array{0:string,1:string}|null
	 */
	private function message( $code ) {
		$map = array(
			'added'         => array( 'success', __( 'Redirect added.', 'webquick-seo' ) ),
			'updated'       => array( 'success', __( 'Redirect updated.', 'webquick-seo' ) ),
			'deleted'       => array( 'success', __( 'Entry deleted.', 'webquick-seo' ) ),
			'cleared'       => array( 'success', __( '404 log cleared.', 'webquick-seo' ) ),
			'missing'       => array( 'error', __( 'Please enter a source URL.', 'webquick-seo' ) ),
			'ultseo_regex'  => array( 'error', __( 'That regular expression is not valid.', 'webquick-seo' ) ),
			'ultseo_target' => array( 'error', __( 'A target URL is required for this redirect type.', 'webquick-seo' ) ),
			'ultseo_exists' => array( 'error', __( 'A redirect for that source already exists.', 'webquick-seo' ) ),
			'badfile'       => array( 'error', __( 'Please upload a valid CSV file (max 2 MB).', 'webquick-seo' ) ),
		);
		if ( 0 === strpos( $code, 'imported_' ) ) {
			/* translators: %d: number of redirects */
			return array( 'success', sprintf( __( 'Imported %d redirects.', 'webquick-seo' ), (int) substr( $code, 9 ) ) );
		}
		return $map[ $code ] ?? null;
	}

	/**
	 * Render the page.
	 */
	public function page() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'webquick-seo' ) );
		}
		$tab = isset( $_GET['tab'] ) && '404' === $_GET['tab'] ? '404' : 'redirects'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Strict comparison.

		echo '<div class="wrap ultseo-wrap">';
		ULTSEO_Admin::header( __( 'Redirects & 404 Monitor', 'webquick-seo' ) );

		$msg = isset( $_GET['ultseo_msg'] ) ? $this->message( sanitize_text_field( wp_unslash( $_GET['ultseo_msg'] ) ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $msg ) {
			echo '<div class="notice notice-' . esc_attr( $msg[0] ) . ' is-dismissible"><p>' . esc_html( $msg[1] ) . '</p></div>';
		}

		echo '<nav class="ultseo-tabs" aria-label="' . esc_attr__( 'Redirect sections', 'webquick-seo' ) . '">';
		foreach ( array( 'redirects' => __( 'Redirects', 'webquick-seo' ), '404' => __( '404 Monitor', 'webquick-seo' ) ) as $slug => $label ) {
			printf( '<a href="%s" class="ultseo-tab%s"%s>%s</a>', esc_url( admin_url( 'admin.php?page=ultseo-redirects&tab=' . $slug ) ), $slug === $tab ? ' is-active' : '', $slug === $tab ? ' aria-current="page"' : '', esc_html( $label ) );
		}
		echo '</nav>';

		echo '<div class="ultseo-pane">';
		if ( '404' === $tab ) {
			$this->render_404();
		} else {
			$this->render_redirects();
		}
		echo '</div></div>';
	}

	/**
	 * Redirect list + add form.
	 */
	private function render_redirects() {
		global $wpdb;
		$table  = esc_sql( ULTSEO_Redirects::table() );
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$like   = '%' . $wpdb->esc_like( $search ) . '%';

		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE source LIKE %s OR target LIKE %s", $like, $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE source LIKE %s OR target LIKE %s ORDER BY id DESC LIMIT %d OFFSET %d", $like, $like, self::PER_PAGE, ( $paged - 1 ) * self::PER_PAGE ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$prefill = isset( $_GET['source'] ) ? sanitize_text_field( wp_unslash( $_GET['source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<h2>' . esc_html__( 'Add redirect', 'webquick-seo' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="ultseo-inline-form">';
		echo '<input type="hidden" name="action" value="ultseo_redirect_add" />';
		wp_nonce_field( 'ultseo_redirect_add' );
		echo '<p><label>' . esc_html__( 'Source', 'webquick-seo' ) . '<br /><input type="text" name="source" class="regular-text" placeholder="/old-page" value="' . esc_attr( $prefill ) . '" required /></label> ';
		echo '<label>' . esc_html__( 'Target', 'webquick-seo' ) . '<br /><input type="text" name="target" class="regular-text" placeholder="/new-page or https://…" /></label> ';
		echo '<label>' . esc_html__( 'Type', 'webquick-seo' ) . '<br /><select name="type">';
		foreach ( ULTSEO_Redirects::types() as $code => $label ) {
			echo '<option value="' . esc_attr( (string) $code ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select></label> <label>' . esc_html__( 'Match', 'webquick-seo' ) . '<br /><select name="match_type">';
		foreach ( ULTSEO_Redirects::match_types() as $code => $label ) {
			echo '<option value="' . esc_attr( $code ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select></label> ';
		submit_button( __( 'Add redirect', 'webquick-seo' ), 'primary', 'submit', false );
		echo '</p><p class="description">' . esc_html__( 'Regular expressions can use capture groups in the target, e.g. source ^/blog/(.*)$ and target /news/$1. For 410 and 451 no target is needed.', 'webquick-seo' ) . '</p></form>';

		echo '<form method="get" class="ultseo-search"><input type="hidden" name="page" value="ultseo-redirects" /><p class="search-box" style="float:none;text-align:right"><input type="search" name="s" value="' . esc_attr( $search ) . '" /> <input type="submit" class="button" value="' . esc_attr__( 'Search', 'webquick-seo' ) . '" /></p></form>';

		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Source', 'webquick-seo' ) . '</th><th>' . esc_html__( 'Target', 'webquick-seo' ) . '</th><th>' . esc_html__( 'Type', 'webquick-seo' ) . '</th><th>' . esc_html__( 'Match', 'webquick-seo' ) . '</th><th>' . esc_html__( 'Hits', 'webquick-seo' ) . '</th><th>' . esc_html__( 'Status', 'webquick-seo' ) . '</th><th></th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="7">' . esc_html__( 'No redirects yet.', 'webquick-seo' ) . '</td></tr>';
		}
		foreach ( (array) $rows as $r ) {
			$base = array( 'action' => 'ultseo_redirect_row', 'id' => (int) $r->id );
			$del  = wp_nonce_url( add_query_arg( $base + array( 'do' => 'delete' ), admin_url( 'admin-post.php' ) ), 'ultseo_redirect_row_' . (int) $r->id );
			$tog  = wp_nonce_url( add_query_arg( $base + array( 'do' => 'toggle' ), admin_url( 'admin-post.php' ) ), 'ultseo_redirect_row_' . (int) $r->id );
			echo '<tr><td><code>' . esc_html( $r->source ) . '</code></td><td>' . esc_html( $r->target ) . '</td><td>' . esc_html( (string) $r->type ) . '</td><td>' . esc_html( $r->match_type ) . '</td><td>' . esc_html( number_format_i18n( (int) $r->hits ) ) . '</td><td>' . ( $r->status ? esc_html__( 'Active', 'webquick-seo' ) : esc_html__( 'Disabled', 'webquick-seo' ) ) . '</td>';
			echo '<td><a href="' . esc_url( $tog ) . '">' . ( $r->status ? esc_html__( 'Disable', 'webquick-seo' ) : esc_html__( 'Enable', 'webquick-seo' ) ) . '</a> | <a href="' . esc_url( $del ) . '" class="ultseo-delete">' . esc_html__( 'Delete', 'webquick-seo' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';

		$pages = (int) ceil( $total / self::PER_PAGE );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				)
			) . '</div></div>';
		}

		echo '<h2>' . esc_html__( 'Import / export', 'webquick-seo' ) . '</h2><p>';
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ultseo_redirect_export' ), 'ultseo_redirect_export' ) ) . '">' . esc_html__( 'Export CSV', 'webquick-seo' ) . '</a></p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ultseo_redirect_import" />';
		wp_nonce_field( 'ultseo_redirect_import' );
		echo '<input type="file" name="csv" accept=".csv" /> ';
		submit_button( __( 'Import CSV', 'webquick-seo' ), 'secondary', 'submit', false );
		echo '<p class="description">' . esc_html__( 'Columns: source, target, type, match_type.', 'webquick-seo' ) . '</p></form>';
	}

	/**
	 * 404 log.
	 */
	private function render_404() {
		global $wpdb;
		$table = esc_sql( ULTSEO_Redirects::log_table() );
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY hits DESC, last_seen DESC LIMIT %d OFFSET %d", self::PER_PAGE, ( $paged - 1 ) * self::PER_PAGE ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! ULTSEO_Options::on( 'monitor_404' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( '404 logging is switched off (Settings → Crawl & Redirects).', 'webquick-seo' ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'Missing URLs visitors and bots requested, most frequent first. Create a redirect to fix them.', 'webquick-seo' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'URL', 'webquick-seo' ) . '</th><th>' . esc_html__( 'Hits', 'webquick-seo' ) . '</th><th>' . esc_html__( 'Last seen (UTC)', 'webquick-seo' ) . '</th><th>' . esc_html__( 'Referrer', 'webquick-seo' ) . '</th><th></th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="5">' . esc_html__( 'No 404 errors logged.', 'webquick-seo' ) . '</td></tr>';
		}
		foreach ( (array) $rows as $r ) {
			$create = add_query_arg( array( 'page' => 'ultseo-redirects', 'tab' => 'redirects', 'source' => $r->url ), admin_url( 'admin.php' ) );
			$del    = wp_nonce_url( add_query_arg( array( 'action' => 'ultseo_redirect_row', 'do' => 'delete404', 'id' => (int) $r->id ), admin_url( 'admin-post.php' ) ), 'ultseo_redirect_row_' . (int) $r->id );
			echo '<tr><td><code>' . esc_html( $r->url ) . '</code></td><td>' . esc_html( number_format_i18n( (int) $r->hits ) ) . '</td><td>' . esc_html( $r->last_seen ) . '</td><td>' . esc_html( $r->referrer ) . '</td><td><a href="' . esc_url( $create ) . '">' . esc_html__( 'Redirect', 'webquick-seo' ) . '</a> | <a href="' . esc_url( $del ) . '">' . esc_html__( 'Ignore', 'webquick-seo' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
		$pages = (int) ceil( $total / self::PER_PAGE );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				)
			) . '</div></div>';
		}
		if ( $total ) {
			echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ultseo_404_clear' ), 'ultseo_404_clear' ) ) . '">' . esc_html__( 'Clear log', 'webquick-seo' ) . '</a></p>';
		}
	}
}
