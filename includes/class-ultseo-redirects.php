<?php
/**
 * Redirect manager and 404 monitor (front-end engine).
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirects.
 */
class ULTSEO_Redirects {

	/**
	 * Allowed HTTP codes.
	 *
	 * @return array<int,string>
	 */
	public static function types() {
		return array(
			301 => __( '301 Moved Permanently', 'webquick-seo' ),
			302 => __( '302 Found (temporary)', 'webquick-seo' ),
			307 => __( '307 Temporary Redirect', 'webquick-seo' ),
			308 => __( '308 Permanent Redirect', 'webquick-seo' ),
			410 => __( '410 Gone', 'webquick-seo' ),
			451 => __( '451 Unavailable For Legal Reasons', 'webquick-seo' ),
		);
	}

	/**
	 * Match types.
	 *
	 * @return array<string,string>
	 */
	public static function match_types() {
		return array(
			'exact'  => __( 'Exact match', 'webquick-seo' ),
			'prefix' => __( 'Starts with', 'webquick-seo' ),
			'regex'  => __( 'Regular expression', 'webquick-seo' ),
		);
	}

	/**
	 * Redirect table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ultseo_redirects';
	}

	/**
	 * 404 log table name.
	 *
	 * @return string
	 */
	public static function log_table() {
		global $wpdb;
		return $wpdb->prefix . 'ultseo_404';
	}

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'template_redirect', array( $this, 'handle' ), 1 );
		add_action( 'template_redirect', array( $this, 'log_404' ), 9999 );
		add_action( 'post_updated', array( $this, 'slug_change' ), 10, 3 );
	}

	/**
	 * Normalised request path and query string.
	 *
	 * @return array{0:string,1:string}
	 */
	private function request() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		// esc_url_raw() keeps percent-encoding, drops control characters and unsafe schemes.
		if ( '' === $uri ) {
			$uri = '/';
		}
		$p   = wp_parse_url( $uri );
		$path  = rawurldecode( $p['path'] ?? '/' );
		$query = $p['query'] ?? '';

		$base = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( $base && '/' !== $base && 0 === strpos( $path, $base ) ) {
			$path = substr( $path, strlen( $base ) );
		}
		return array( ULTSEO_Utils::normalise_path( $path ), $query );
	}

	/**
	 * Find a matching redirect.
	 *
	 * @param string $path  Normalised path.
	 * @param string $query Query string.
	 * @return object|null
	 */
	private function find( $path, $query ) {
		global $wpdb;
		$table = esc_sql( self::table() );
		$with  = '' !== $query ? $path . '?' . $query : $path;

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare( "SELECT * FROM {$table} WHERE status = 1 AND match_type = 'exact' AND source IN (%s, %s) ORDER BY LENGTH(source) DESC LIMIT 1", $path, $with ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		if ( $row ) {
			$row->final = $row->target;
			return $row;
		}

		foreach ( $this->pattern_rules() as $rule ) {
			if ( 'prefix' === $rule->match_type ) {
				if ( 0 === stripos( $with, $rule->source ) ) {
					$rule->final = $rule->target;
					return $rule;
				}
			} else {
				$subject = false !== strpos( $rule->source, '?' ) ? $with : $path;
				$pattern = '~' . str_replace( '~', '\~', $rule->source ) . '~i';
				if ( 1 === @preg_match( $pattern, $subject ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Pattern validated on save; guard against bad legacy data.
					$rule->final = preg_replace( $pattern, $rule->target, $subject, 1 );
					return $rule;
				}
			}
		}
		return null;
	}

	/**
	 * Enabled regex / prefix rules (cached).
	 *
	 * @return array
	 */
	private function pattern_rules() {
		global $wpdb;
		$rules = get_transient( 'ultseo_pattern_rules' );
		if ( false === $rules ) {
			$table = esc_sql( self::table() );
			$rules = $wpdb->get_results( "SELECT id, source, target, type, match_type FROM {$table} WHERE status = 1 AND match_type IN ('regex','prefix') ORDER BY id ASC LIMIT 500" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			set_transient( 'ultseo_pattern_rules', (array) $rules, DAY_IN_SECONDS );
		}
		return (array) $rules;
	}

	/**
	 * Clear cached rules.
	 */
	public static function flush_cache() {
		delete_transient( 'ultseo_pattern_rules' );
	}

	/**
	 * Perform a redirect if a rule matches.
	 */
	public function handle() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}
		list( $path, $query ) = $this->request();
		$rule = $this->find( $path, $query );
		if ( ! $rule ) {
			return;
		}
		global $wpdb;
		$table = esc_sql( self::table() );
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET hits = hits + 1, last_hit = %s WHERE id = %d", current_time( 'mysql', true ), (int) $rule->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$code = (int) $rule->type;
		if ( in_array( $code, array( 410, 451 ), true ) ) {
			status_header( $code );
			nocache_headers();
			header( 'Content-Type: text/html; charset=utf-8' );
			header( 'X-Robots-Tag: noindex' );
			$msg = 410 === $code ? __( 'This page has been permanently removed.', 'webquick-seo' ) : __( 'This page is unavailable for legal reasons.', 'webquick-seo' );
			echo '<!doctype html><html><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>' . esc_html( $code ) . '</title></head><body><h1>' . esc_html( $code ) . '</h1><p>' . esc_html( $msg ) . '</p></body></html>';
			exit;
		}

		$target = trim( (string) $rule->final );
		if ( '' === $target ) {
			return;
		}
		if ( ! preg_match( '#^https?://#i', $target ) ) {
			$target = home_url( '/' . ltrim( $target, '/' ) );
		}
		// Loop guard.
		if ( trailingslashit( strtok( $target, '?' ) ) === trailingslashit( home_url( $path ) ) && '' === $query ) {
			return;
		}
		if ( in_array( $code, array( 302, 307 ), true ) ) {
			nocache_headers();
		}
		wp_redirect( esc_url_raw( $target ), $code, 'WebQuick SEO' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Targets are set by site administrators and may be external.
		exit;
	}

	/**
	 * Record 404 hits.
	 */
	public function log_404() {
		if ( ! is_404() || ! ULTSEO_Options::on( 'monitor_404' ) || is_admin() ) {
			return;
		}
		list( $path, $query ) = $this->request();
		if ( '/favicon.ico' === $path || strlen( $path ) > 400 ) {
			return;
		}
		$url = $path . ( '' !== $query ? '?' . substr( $query, 0, 90 ) : '' );
		$ref = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		// Flood guard: bots requesting endless random URLs must not be able to grow the table without limit.
		$bucket = 'ultseo_404_rate_' . gmdate( 'YmdHi' );
		$count  = (int) get_transient( $bucket );
		if ( $count >= 120 ) {
			return;
		}
		set_transient( $bucket, $count + 1, 2 * MINUTE_IN_SECONDS );

		$now = current_time( 'mysql', true );
		global $wpdb;
		$table = esc_sql( self::log_table() );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is a fixed internal value; all data is passed through prepare().
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (url_hash, url, referrer, hits, first_seen, last_seen) VALUES (%s, %s, %s, 1, %s, %s)
				ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = VALUES(last_seen), referrer = IF(VALUES(referrer) <> '', VALUES(referrer), referrer)",
				md5( strtolower( $url ) ),
				substr( $url, 0, 500 ),
				substr( $ref, 0, 500 ),
				$now,
				$now
			)
		);
		// phpcs:enable
	}

	/**
	 * Auto-redirect old permalinks when a published post's URL changes.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $after   After.
	 * @param WP_Post $before  Before.
	 */
	public function slug_change( $post_id, $after, $before ) {
		if ( ! ULTSEO_Options::on( 'redirect_slug_change' ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( 'publish' !== $after->post_status || 'publish' !== $before->post_status || ! is_post_type_viewable( $after->post_type ) ) {
			return;
		}
		$old = get_permalink( $before );
		$new = get_permalink( $after );
		if ( ! $old || ! $new || $old === $new ) {
			return;
		}
		$old_path = ULTSEO_Utils::normalise_path( $old );
		$new_path = ULTSEO_Utils::normalise_path( $new );
		if ( $old_path === $new_path ) {
			return;
		}
		global $wpdb;
		$table = esc_sql( self::table() );
		$wpdb->delete( $table, array( 'source' => $new_path ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		self::add( $old_path, $new, 301, 'exact' );
	}

	/**
	 * Add a redirect.
	 *
	 * @param string $source Source path or pattern.
	 * @param string $target Target URL/path.
	 * @param int    $type   HTTP code.
	 * @param string $match  exact|prefix|regex.
	 * @return int|WP_Error Insert ID.
	 */
	public static function add( $source, $target, $type = 301, $match = 'exact' ) {
		global $wpdb;
		$type  = isset( self::types()[ (int) $type ] ) ? (int) $type : 301;
		$match = isset( self::match_types()[ $match ] ) ? $match : 'exact';

		$source = trim( (string) $source );
		if ( 'regex' !== $match ) {
			$source = ULTSEO_Utils::normalise_path( $source );
		} elseif ( '' === $source || false === @preg_match( '~' . str_replace( '~', '\~', $source ) . '~i', '' ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Validating user regex.
			return new WP_Error( 'ultseo_regex', __( 'That regular expression is not valid.', 'webquick-seo' ) );
		}
		$target = trim( (string) $target );
		if ( ! in_array( $type, array( 410, 451 ), true ) && '' === $target ) {
			return new WP_Error( 'ultseo_target', __( 'A target URL is required for this redirect type.', 'webquick-seo' ) );
		}
		if ( 'regex' !== $match && '' !== $target && ! preg_match( '#^https?://#i', $target ) ) {
			$target = '/' . ltrim( $target, '/' );
		}

		$table  = esc_sql( self::table() );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE source = %s AND match_type = %s LIMIT 1", $source, $match ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $exists ) {
			return new WP_Error( 'ultseo_exists', __( 'A redirect for that source already exists.', 'webquick-seo' ) );
		}
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$table,
			array(
				'source'     => substr( $source, 0, 500 ),
				'target'     => substr( $target, 0, 500 ),
				'type'       => $type,
				'match_type' => $match,
				'status'     => 1,
				'created'    => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%d', '%s', '%d', '%s' )
		);
		self::flush_cache();
		return (int) $wpdb->insert_id;
	}

	/**
	 * Daily housekeeping for the 404 log.
	 */
	public static function purge_log() {
		global $wpdb;
		$table = esc_sql( self::log_table() );
		$days  = max( 1, (int) ULTSEO_Options::get( 'log_retention_days' ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE last_seen < %s", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DELETE FROM {$table} WHERE id NOT IN (SELECT id FROM (SELECT id FROM {$table} ORDER BY last_seen DESC LIMIT 10000) keep_rows)" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
