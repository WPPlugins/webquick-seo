<?php
/**
 * Import from other SEO plugins; export/import WebQuick SEO settings.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Importer.
 */
class ULTSEO_Importer {

	const BATCH = 200;

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'admin_post_ultseo_import_run', array( $this, 'run' ) );
		add_action( 'admin_post_ultseo_settings_export', array( $this, 'export_settings' ) );
		add_action( 'admin_post_ultseo_settings_import', array( $this, 'import_settings' ) );
		add_action( 'admin_post_ultseo_restore_settings', array( $this, 'restore_settings' ) );
	}

	/**
	 * Restore settings from one of the automatic backups.
	 */
	public function restore_settings() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'webquick-seo' ), '', array( 'response' => 403 ) );
		}
		$index = isset( $_GET['i'] ) ? absint( $_GET['i'] ) : -1;
		check_admin_referer( 'ultseo_restore_settings_' . $index );
		$backups = get_option( ULTSEO_Install::BACKUP_KEY, array() );
		$ok      = false;
		if ( is_array( $backups ) && isset( $backups[ $index ]['settings'] ) && is_array( $backups[ $index ]['settings'] ) ) {
			$chosen = $backups[ $index ]['settings'];
			ULTSEO_Install::snapshot( 'before restore' ); // Keep what is there now, so a restore can be undone.
			ULTSEO_Options::replace( $chosen );
			$ok = true;
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'ultseo-tools', 'restored' => $ok ? '1' : '0' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Supported sources.
	 *
	 * @return array<string,string>
	 */
	public static function sources() {
		return array(
			'yoast'    => 'Yoast SEO',
			'rankmath' => 'Rank Math',
			'aioseo'   => 'All in One SEO',
			'seopress' => 'SEOPress',
		);
	}

	/**
	 * Meta key map per source: our key => source key.
	 *
	 * @param string $source Source.
	 * @return array
	 */
	private function map( $source ) {
		switch ( $source ) {
			case 'yoast':
				return array(
					'_ultseo_title'          => '_yoast_wpseo_title',
					'_ultseo_description'    => '_yoast_wpseo_metadesc',
					'_ultseo_keyphrase'      => '_yoast_wpseo_focuskw',
					'_ultseo_canonical'      => '_yoast_wpseo_canonical',
					'_ultseo_noindex'        => '_yoast_wpseo_meta-robots-noindex',
					'_ultseo_nofollow'       => '_yoast_wpseo_meta-robots-nofollow',
					'_ultseo_og_title'       => '_yoast_wpseo_opengraph-title',
					'_ultseo_og_description' => '_yoast_wpseo_opengraph-description',
					'_ultseo_og_image'       => '_yoast_wpseo_opengraph-image',
					'_ultseo_tw_title'       => '_yoast_wpseo_twitter-title',
					'_ultseo_tw_description' => '_yoast_wpseo_twitter-description',
					'_ultseo_tw_image'       => '_yoast_wpseo_twitter-image',
				);
			case 'rankmath':
				return array(
					'_ultseo_title'          => 'rank_math_title',
					'_ultseo_description'    => 'rank_math_description',
					'_ultseo_keyphrase'      => 'rank_math_focus_keyword',
					'_ultseo_canonical'      => 'rank_math_canonical_url',
					'_ultseo_og_title'       => 'rank_math_facebook_title',
					'_ultseo_og_description' => 'rank_math_facebook_description',
					'_ultseo_og_image'       => 'rank_math_facebook_image',
					'_ultseo_tw_title'       => 'rank_math_twitter_title',
					'_ultseo_tw_description' => 'rank_math_twitter_description',
					'_ultseo_tw_image'       => 'rank_math_twitter_image',
				);
			case 'seopress':
				return array(
					'_ultseo_title'          => '_seopress_titles_title',
					'_ultseo_description'    => '_seopress_titles_desc',
					'_ultseo_keyphrase'      => '_seopress_analysis_target_kw',
					'_ultseo_canonical'      => '_seopress_robots_canonical',
					'_ultseo_noindex'        => '_seopress_robots_index',
					'_ultseo_nofollow'       => '_seopress_robots_follow',
					'_ultseo_og_title'       => '_seopress_social_fb_title',
					'_ultseo_og_description' => '_seopress_social_fb_desc',
					'_ultseo_og_image'       => '_seopress_social_fb_img',
					'_ultseo_tw_title'       => '_seopress_social_twitter_title',
					'_ultseo_tw_description' => '_seopress_social_twitter_desc',
					'_ultseo_tw_image'       => '_seopress_social_twitter_img',
				);
		}
		return array();
	}

	/**
	 * Convert a source plugin's variables to our smart tags.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function convert_tags( $text ) {
		$map = array(
			'%%title%%'            => '{post_title}',
			'%%sitename%%'         => '{site_title}',
			'%%sitedesc%%'         => '{tagline}',
			'%%sep%%'              => '{sep}',
			'%%page%%'             => '{page}',
			'%%primary_category%%' => '{category}',
			'%%category%%'         => '{category}',
			'%%name%%'             => '{author}',
			'%%excerpt%%'          => '{excerpt}',
			'%%currentyear%%'      => '{year}',
			'%title%'              => '{post_title}',
			'%sitename%'           => '{site_title}',
			'%sitedesc%'           => '{tagline}',
			'%sep%'                => '{sep}',
			'%page%'               => '{page}',
			'%primary_category%'   => '{category}',
			'%excerpt%'            => '{excerpt}',
			'%year%'               => '{year}',
			'#post_title'          => '{post_title}',
			'#site_title'          => '{site_title}',
			'#tagline'             => '{tagline}',
			'#separator_sa'        => '{sep}',
			'#page_number'         => '{page}',
			'#taxonomy_title'      => '{category}',
			'#author_name'         => '{author}',
			'#post_excerpt'        => '{excerpt}',
			'#current_year'        => '{year}',
			'%%post_title%%'       => '{post_title}',
			'%%site_title%%'       => '{site_title}',
			'%%tagline%%'          => '{tagline}',
			'%%sep%%'              => '{sep}',
		);
		return strtr( (string) $text, $map );
	}

	/**
	 * Flatten a source value to what we store.
	 *
	 * @param string $our    Our key.
	 * @param string $source Source id.
	 * @param mixed  $val    Raw value.
	 * @return string
	 */
	private function value( $our, $source, $val ) {
		if ( is_array( $val ) ) {
			$val = reset( $val );
		}
		$val = (string) $val;
		if ( in_array( $our, array( '_ultseo_noindex', '_ultseo_nofollow' ), true ) ) {
			if ( 'seopress' === $source ) {
				return 'yes' === $val ? '1' : '';
			}
			return '1' === $val ? '1' : '';
		}
		if ( in_array( $our, array( '_ultseo_title', '_ultseo_description', '_ultseo_og_title', '_ultseo_og_description', '_ultseo_tw_title', '_ultseo_tw_description' ), true ) ) {
			return $this->convert_tags( $val );
		}
		return $val;
	}

	/**
	 * Import a batch for one source.
	 *
	 * @param string $source Source.
	 * @param int    $offset Offset.
	 * @return array{count:int,done:bool}
	 */
	private function import_batch( $source, $offset ) {
		global $wpdb;
		$types = array_keys( ULTSEO_Settings::post_types() );
		if ( ! $types ) {
			return array( 'count' => 0, 'done' => true );
		}
		$ph  = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ({$ph}) AND post_status NOT IN ('auto-draft','trash') ORDER BY ID ASC LIMIT %d OFFSET %d", array_merge( $types, array( self::BATCH, $offset ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Placeholder list is built from the array passed to prepare().

		$callbacks = ULTSEO_Meta_Fields::post_keys();
		$count     = 0;
		foreach ( (array) $ids as $id ) {
			$id  = (int) $id;
			$row = array();
			if ( 'aioseo' === $source ) {
				$row = $this->aioseo_row( $id );
			} else {
				foreach ( $this->map( $source ) as $our => $theirs ) {
					$raw = get_post_meta( $id, $theirs, true );
					if ( '' !== $raw && null !== $raw && array() !== $raw ) {
						$row[ $our ] = $this->value( $our, $source, $raw );
					}
				}
				if ( 'rankmath' === $source ) {
					$robots = get_post_meta( $id, 'rank_math_robots', true );
					if ( is_array( $robots ) ) {
						if ( in_array( 'noindex', $robots, true ) ) {
							$row['_ultseo_noindex'] = '1';
						}
						if ( in_array( 'nofollow', $robots, true ) ) {
							$row['_ultseo_nofollow'] = '1';
						}
					}
				}
			}
			$saved = false;
			foreach ( $row as $our => $val ) {
				if ( ! isset( $callbacks[ $our ] ) ) {
					continue;
				}
				$val = call_user_func( $callbacks[ $our ], (string) $val );
				if ( '' === $val || 0 === $val ) {
					continue;
				}
				// Never overwrite values already set in WebQuick SEO.
				if ( '' === (string) get_post_meta( $id, $our, true ) ) {
					update_post_meta( $id, $our, $val );
					$saved = true;
				}
			}
			if ( $saved ) {
				++$count;
			}
		}
		return array(
			'count' => $count,
			'done'  => count( (array) $ids ) < self::BATCH,
		);
	}

	/**
	 * Read AIOSEO data (v4 table, falling back to v3 meta).
	 *
	 * @param int $id Post ID.
	 * @return array
	 */
	private function aioseo_row( $id ) {
		global $wpdb;
		$row   = array();
		$table = esc_sql( $wpdb->prefix . 'aioseo_posts' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
			$r = $wpdb->get_row( $wpdb->prepare( "SELECT title, description, canonical_url, robots_noindex, robots_nofollow, og_title, og_description, og_image_custom_url, twitter_title, twitter_description, twitter_image_custom_url, keyphrases FROM {$table} WHERE post_id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $r ) {
				$row = array(
					'_ultseo_title'          => $this->convert_tags( (string) $r['title'] ),
					'_ultseo_description'    => $this->convert_tags( (string) $r['description'] ),
					'_ultseo_canonical'      => (string) $r['canonical_url'],
					'_ultseo_noindex'        => ! empty( $r['robots_noindex'] ) ? '1' : '',
					'_ultseo_nofollow'       => ! empty( $r['robots_nofollow'] ) ? '1' : '',
					'_ultseo_og_title'       => $this->convert_tags( (string) $r['og_title'] ),
					'_ultseo_og_description' => $this->convert_tags( (string) $r['og_description'] ),
					'_ultseo_og_image'       => (string) $r['og_image_custom_url'],
					'_ultseo_tw_title'       => $this->convert_tags( (string) $r['twitter_title'] ),
					'_ultseo_tw_description' => $this->convert_tags( (string) $r['twitter_description'] ),
					'_ultseo_tw_image'       => (string) $r['twitter_image_custom_url'],
				);
				$kp = json_decode( (string) $r['keyphrases'], true );
				if ( isset( $kp['focus']['keyphrase'] ) ) {
					$row['_ultseo_keyphrase'] = (string) $kp['focus']['keyphrase'];
				}
				return $row;
			}
		}
		$legacy = array(
			'_ultseo_title'       => '_aioseop_title',
			'_ultseo_description' => '_aioseop_description',
		);
		foreach ( $legacy as $our => $theirs ) {
			$v = get_post_meta( $id, $theirs, true );
			if ( $v ) {
				$row[ $our ] = $this->convert_tags( (string) $v );
			}
		}
		return $row;
	}

	/**
	 * Admin-post handler: run an import batch, then loop until finished.
	 */
	public function run() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'webquick-seo' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'ultseo_import_run' );
		$source = isset( $_REQUEST['source'] ) ? sanitize_key( wp_unslash( $_REQUEST['source'] ) ) : '';
		if ( ! isset( self::sources()[ $source ] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=ultseo-tools' ) );
			exit;
		}
		$offset = isset( $_REQUEST['offset'] ) ? absint( $_REQUEST['offset'] ) : 0;
		$total  = isset( $_REQUEST['total'] ) ? absint( $_REQUEST['total'] ) : 0;

		$res    = $this->import_batch( $source, $offset );
		$total += $res['count'];
		if ( ! $res['done'] ) {
			$next = add_query_arg(
				array(
					'action'   => 'ultseo_import_run',
					'source'   => $source,
					'offset'   => $offset + self::BATCH,
					'total'    => $total,
					'_wpnonce' => wp_create_nonce( 'ultseo_import_run' ),
				),
				admin_url( 'admin-post.php' )
			);
			wp_safe_redirect( $next );
			exit;
		}
		ULTSEO_Sitemap::bump();
		wp_safe_redirect( add_query_arg( array( 'page' => 'ultseo-tools', 'imported' => $total, 'src' => $source ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Export settings as JSON.
	 */
	public function export_settings() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'webquick-seo' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'ultseo_settings_export' );
		$data = get_option( ULTSEO_Options::KEY, array() );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="webquick-seo-settings-' . gmdate( 'Ymd' ) . '.json"' );
		echo wp_json_encode(
			array(
				'plugin'   => 'webquick-seo',
				'version'  => ULTSEO_VERSION,
				'settings' => is_array( $data ) ? $data : array(),
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
		exit;
	}

	/**
	 * Import settings JSON.
	 */
	public function import_settings() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'webquick-seo' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'ultseo_settings_import' );
		$ok   = false;
		$file = isset( $_FILES['settings_file'] ) ? $_FILES['settings_file'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- Verified above; validated below.
		if ( $file && ! empty( $file['tmp_name'] ) && is_uploaded_file( $file['tmp_name'] ) && (int) $file['size'] < MB_IN_BYTES ) {
			$json = json_decode( (string) file_get_contents( $file['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Uploaded temp file.
			if ( is_array( $json ) && isset( $json['plugin'], $json['settings'] ) && 'webquick-seo' === $json['plugin'] && is_array( $json['settings'] ) ) {
				ULTSEO_Options::update( ULTSEO_Settings::sanitize_all( $json['settings'] ) );
				$ok = true;
			}
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'ultseo-tools', 'settings_import' => $ok ? 'ok' : 'fail' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Tools page body.
	 */
	public static function render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display-only status flags.
		if ( isset( $_GET['imported'], $_GET['src'] ) ) {
			$src = sanitize_key( wp_unslash( $_GET['src'] ) );
			if ( isset( self::sources()[ $src ] ) ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(
					sprintf(
						/* translators: 1: number of posts, 2: plugin name */
						__( 'Imported SEO data for %1$d posts from %2$s.', 'webquick-seo' ),
						absint( $_GET['imported'] ),
						self::sources()[ $src ]
					)
				) . '</p></div>';
			}
		}
		if ( isset( $_GET['settings_import'] ) ) {
			$ok = 'ok' === sanitize_key( wp_unslash( $_GET['settings_import'] ) );
			echo '<div class="notice notice-' . ( $ok ? 'success' : 'error' ) . ' is-dismissible"><p>' . esc_html( $ok ? __( 'Settings imported.', 'webquick-seo' ) : __( 'That file is not a valid WebQuick SEO settings export.', 'webquick-seo' ) ) . '</p></div>';
		}
		// phpcs:enable

		echo '<div class="ultseo-card"><h2>' . esc_html__( 'Import SEO data from another plugin', 'webquick-seo' ) . '</h2>';
		echo '<p>' . esc_html__( 'Copies post titles, descriptions, focus keyphrases, canonical URLs, robots and social fields. Existing WebQuick SEO values are never overwritten, and the other plugin’s data is left untouched. Back up your database first.', 'webquick-seo' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ultseo_import_run" />';
		wp_nonce_field( 'ultseo_import_run' );
		echo '<p><select name="source">';
		foreach ( self::sources() as $slug => $label ) {
			echo '<option value="' . esc_attr( $slug ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select> ';
		submit_button( __( 'Import', 'webquick-seo' ), 'primary', 'submit', false );
		echo '</p></form></div>';

		if ( ULTSEO_Options::on( 'mod_score' ) ) {
		if ( isset( $_GET['rescored'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only status flag.
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(
				sprintf(
					/* translators: %d: number of pages */
					__( 'Recalculated SEO scores for %d items.', 'webquick-seo' ),
					absint( $_GET['rescored'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				)
			) . '</p></div>';
		}
		echo '<div class="ultseo-card"><h2>' . esc_html__( 'SEO scores', 'webquick-seo' ) . '</h2><p>' . esc_html__( 'Scores update whenever a page is saved. Use this after an import, or if sorting by score looks incomplete.', 'webquick-seo' ) . '</p><p>';
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ultseo_rescore' ), 'ultseo_rescore' ) ) . '">' . esc_html__( 'Recalculate all scores', 'webquick-seo' ) . '</a></p></div>';
		}

		// Data check and automatic backups.
		if ( isset( $_GET['restored'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only status flag.
			$done = '1' === sanitize_key( wp_unslash( $_GET['restored'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-' . ( $done ? 'success' : 'error' ) . ' is-dismissible"><p>' . esc_html( $done ? __( 'Settings restored from backup.', 'webquick-seo' ) : __( 'That backup could not be found.', 'webquick-seo' ) ) . '</p></div>';
		}
		$log      = get_option( 'ultseo_upgrade_log', array() );
		$now_keys = get_option( ULTSEO_Options::KEY, array() );
		echo '<div class="ultseo-card"><h2>' . esc_html__( 'Your data', 'webquick-seo' ) . '</h2><p>' . esc_html__( 'Settings and SEO data are stored in your database, so updating or replacing the plugin files never removes them. Before each update the plugin also saves a backup of your settings.', 'webquick-seo' ) . '</p><ul>';
		echo '<li>' . esc_html( sprintf( /* translators: 1: version, 2: database version */ __( 'Version %1$s (database %2$s)', 'webquick-seo' ), ULTSEO_VERSION, (string) get_option( 'ultseo_db_version', '0' ) ) ) . '</li>';
		echo '<li>' . esc_html( sprintf( /* translators: %d: number of saved settings */ __( 'Saved settings right now: %d', 'webquick-seo' ), is_array( $now_keys ) ? count( $now_keys ) : 0 ) ) . '</li>';
		echo '<li>' . esc_html( sprintf( /* translators: %d: number of pages */ __( 'Pages and posts with SEO data right now: %d', 'webquick-seo' ), ULTSEO_Install::count_posts_with_seo() ) ) . '</li>';
		if ( is_array( $log ) && ! empty( $log['time'] ) ) {
			echo '<li>' . esc_html(
				sprintf(
					/* translators: 1: date, 2: old version, 3: new version, 4: settings count, 5: pages count */
					__( 'At the last update (%1$s, %2$s → %3$s) there were %4$d saved settings and %5$d pages with SEO data.', 'webquick-seo' ),
					wp_date( 'Y-m-d H:i', (int) $log['time'] ),
					'' !== (string) $log['from'] ? (string) $log['from'] : __( 'new install', 'webquick-seo' ),
					(string) $log['to'],
					(int) $log['settings'],
					(int) $log['posts']
				)
			) . '</li>';
		}
		echo '</ul>';
		$backups = get_option( ULTSEO_Install::BACKUP_KEY, array() );
		if ( is_array( $backups ) && $backups ) {
			echo '<h3>' . esc_html__( 'Automatic settings backups', 'webquick-seo' ) . '</h3><table class="widefat striped"><tbody>';
			foreach ( array_reverse( $backups, true ) as $i => $b ) {
				$url = wp_nonce_url( add_query_arg( array( 'action' => 'ultseo_restore_settings', 'i' => (int) $i ), admin_url( 'admin-post.php' ) ), 'ultseo_restore_settings_' . (int) $i );
				echo '<tr><td>' . esc_html( wp_date( 'Y-m-d H:i', (int) ( $b['time'] ?? 0 ) ) ) . '</td><td>' . esc_html( (string) ( $b['reason'] ?? '' ) ) . '</td><td>' . esc_html( sprintf( /* translators: %d: number of settings */ __( '%d settings', 'webquick-seo' ), isset( $b['settings'] ) && is_array( $b['settings'] ) ? count( $b['settings'] ) : 0 ) ) . '</td><td><a href="' . esc_url( $url ) . '" onclick="return confirm(\'' . esc_js( __( 'Replace your current settings with this backup?', 'webquick-seo' ) ) . '\');">' . esc_html__( 'Restore', 'webquick-seo' ) . '</a></td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';

		// Elementor diagnostics.
		$boot = (int) get_option( 'ultseo_elementor_boot', 0 );
		$diag = get_option( 'ultseo_elementor_diag', array() );
		echo '<div class="ultseo-card"><h2>' . esc_html__( 'Elementor status', 'webquick-seo' ) . '</h2><ul>';
		echo '<li>' . esc_html( sprintf( /* translators: %s: yes or no */ __( 'Elementor detected: %s', 'webquick-seo' ), defined( 'ELEMENTOR_VERSION' ) ? 'yes (' . ELEMENTOR_VERSION . ')' : 'no' ) ) . '</li>';
		echo '<li>' . esc_html( sprintf( /* translators: %s: yes or no */ __( 'Elementor panel switched on: %s', 'webquick-seo' ), ULTSEO_Options::on( 'mod_elementor' ) ? 'yes' : 'no' ) ) . '</li>';
		echo '<li>' . esc_html( sprintf( /* translators: %s: date or never */ __( 'Integration last started: %s', 'webquick-seo' ), $boot ? wp_date( 'Y-m-d H:i', $boot ) : 'never' ) ) . '</li>';
		if ( is_array( $diag ) && ! empty( $diag['time'] ) ) {
			echo '<li>' . esc_html(
				sprintf(
					/* translators: 1: date, 2: post ID, 3: result, 4: document class, 5: reason */
					__( 'Last editor load: %1$s, post %2$d, panel %3$s (%4$s) %5$s', 'webquick-seo' ),
					wp_date( 'Y-m-d H:i', (int) $diag['time'] ),
					(int) ( $diag['post_id'] ?? 0 ),
					(string) ( $diag['result'] ?? '' ),
					(string) ( $diag['class'] ?? '' ),
					! empty( $diag['why'] ) ? '— ' . (string) $diag['why'] : ''
				)
			) . '</li>';
		} else {
			echo '<li>' . esc_html__( 'Elementor has not asked for the panel yet. Open a page in Elementor, then refresh this screen.', 'webquick-seo' ) . '</li>';
		}
		echo '</ul></div>';

		echo '<div class="ultseo-card"><h2>' . esc_html__( 'Export / import settings', 'webquick-seo' ) . '</h2><p>';
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ultseo_settings_export' ), 'ultseo_settings_export' ) ) . '">' . esc_html__( 'Export settings (JSON)', 'webquick-seo' ) . '</a></p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ultseo_settings_import" />';
		wp_nonce_field( 'ultseo_settings_import' );
		echo '<input type="file" name="settings_file" accept=".json,application/json" /> ';
		submit_button( __( 'Import settings', 'webquick-seo' ), 'secondary', 'submit', false );
		echo '</form></div>';
	}
}
