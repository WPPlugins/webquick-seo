<?php
/**
 * Optional, opt-in sharing of technical information, and the optional newsletter sign-up.
 *
 * Nothing is sent unless a site administrator ticks the box. Both choices are off by default,
 * are separate from each other, and can be changed or withdrawn at any time. Withdrawing
 * asks the server to delete what it holds for this site.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Consent, reporting and sign-up.
 */
class ULTSEO_Insights {

	const OPTION = 'ultseo_consent';
	const CRON   = 'ultseo_insights_weekly';

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( self::CRON, array( __CLASS__, 'send_report' ) );
		if ( is_admin() ) {
			add_action( 'admin_post_ultseo_consent', array( $this, 'save' ) );
			add_action( 'admin_init', array( $this, 'after_update' ) );
			add_action( 'admin_init', array( $this, 'privacy_text' ) );
		}
	}

	/**
	 * Stored choices.
	 *
	 * @return array
	 */
	public static function data() {
		$d = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $d ) ? $d : array(),
			array(
				'usage'    => 0,
				'news'     => 0,
				'email'    => '',
				'decided'  => 0,
				'site_id'  => '',
				'sent'     => 0,
				'sent_ver' => '',
			)
		);
	}

	/**
	 * Whether the person has answered the prompt (yes or no).
	 *
	 * @return bool
	 */
	public static function decided() {
		return (bool) self::data()['decided'];
	}

	/**
	 * Whether both options have been accepted.
	 *
	 * @return bool
	 */
	public static function all_accepted() {
		$d = self::data();
		return $d['usage'] && $d['news'];
	}

	/**
	 * What is sent when sharing is on. Shown to the person before they agree.
	 *
	 * @return array
	 */
	public static function report_payload() {
		global $wpdb;
		$d       = self::data();
		$theme   = wp_get_theme();
		$modules = array();
		foreach ( array( 'social', 'schema', 'sitemaps', 'redirects', 'local', 'woocommerce', 'image', 'breadcrumbs', 'linkassistant', 'revisions', 'rss', 'crawl', 'score', 'elementor', 'indexnow' ) as $m ) {
			$modules[ $m ] = ULTSEO_Options::on( 'mod_' . $m ) ? 1 : 0;
		}
		$others = array();
		foreach ( array(
			'wordpress-seo/wp-seo.php'                => 'yoast',
			'seo-by-rank-math/rank-math.php'          => 'rank-math',
			'all-in-one-seo-pack/all_in_one_seo_pack.php' => 'aioseo',
			'wp-seopress/seopress.php'                => 'seopress',
			'autodescription/autodescription.php'     => 'seo-framework',
		) as $file => $name ) {
			if ( is_plugin_active( $file ) ) {
				$others[] = $name;
			}
		}
		$payload = array(
			'site_id'        => (string) $d['site_id'],
			'site_url'       => home_url(),
			'plugin_version' => ULTSEO_VERSION,
			'pro_active'     => (bool) apply_filters( 'ultseo_is_pro', false ) ? 1 : 0,
			'pro_version'    => defined( 'WQSP_VERSION' ) ? WQSP_VERSION : '',
			'wp_version'     => get_bloginfo( 'version' ),
			'php_version'    => PHP_VERSION,
			'database'       => isset( $wpdb->is_mysql ) && $wpdb->is_mysql ? ( method_exists( $wpdb, 'db_server_info' ) ? (string) $wpdb->db_server_info() : 'mysql' ) : 'other',
			'locale'         => get_locale(),
			'theme'          => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
			'multisite'      => is_multisite() ? 1 : 0,
			'modules'        => $modules,
			'elementor'      => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '',
			'woocommerce'    => defined( 'WC_VERSION' ) ? WC_VERSION : '',
			'other_seo'      => $others,
		);
		return apply_filters( 'ultseo_insights_payload', $payload );
	}

	/**
	 * Send one message to the server. Never breaks the page if it fails.
	 *
	 * @param string $action report|subscribe|unsubscribe|forget.
	 * @param array  $body   Fields.
	 * @param bool   $wait   Wait for the reply.
	 * @return bool
	 */
	private static function post( $action, array $body, $wait = false ) {
		if ( ! defined( 'ULTSEO_INSIGHTS_URL' ) || '' === ULTSEO_INSIGHTS_URL ) {
			return false;
		}
		$res = wp_remote_post(
			ULTSEO_INSIGHTS_URL,
			array(
				'timeout'  => 5,
				'blocking' => $wait,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode( array_merge( array( 'action' => $action ), $body ) ),
			)
		);
		return ! is_wp_error( $res ) && ( ! $wait || 200 === (int) wp_remote_retrieve_response_code( $res ) );
	}

	/**
	 * Weekly report (only runs while sharing is on).
	 */
	public static function send_report() {
		$d = self::data();
		if ( ! $d['usage'] || '' === $d['site_id'] ) {
			wp_clear_scheduled_hook( self::CRON );
			return;
		}
		self::post( 'report', self::report_payload() );
		$d['sent']     = time();
		$d['sent_ver'] = ULTSEO_VERSION;
		update_option( self::OPTION, $d, false );
	}

	/**
	 * Send a fresh report once after the plugin is updated.
	 */
	public function after_update() {
		$d = self::data();
		if ( $d['usage'] && ULTSEO_VERSION !== $d['sent_ver'] ) {
			self::send_report();
		}
	}

	/**
	 * Turn the weekly report on or off.
	 *
	 * @param bool $on On or off.
	 */
	private static function schedule( $on ) {
		if ( $on && ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly_ultseo', self::CRON );
		}
		if ( ! $on ) {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

	/**
	 * Save the answer.
	 */
	public function save() {
		if ( ! current_user_can( 'ultseo_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'webquick-seo' ) );
		}
		check_admin_referer( 'ultseo_consent' );
		$old   = self::data();
		$save  = isset( $_POST['ultseo_choice'] ) && 'save' === sanitize_key( wp_unslash( $_POST['ultseo_choice'] ) );
		$usage = $save && ! empty( $_POST['ultseo_usage'] ) ? 1 : 0;
		$news  = $save && ! empty( $_POST['ultseo_news'] ) ? 1 : 0;
		$email = isset( $_POST['ultseo_email'] ) ? sanitize_email( wp_unslash( $_POST['ultseo_email'] ) ) : '';
		$msg   = 'saved';
		if ( $news && ! is_email( $email ) ) {
			$news = 0;
			$msg  = 'bad_email';
		}
		$new = array(
			'usage'    => $usage,
			'news'     => $news,
			'email'    => $news ? $email : '',
			'decided'  => time(),
			'site_id'  => '' !== $old['site_id'] ? $old['site_id'] : wp_generate_uuid4(),
			'sent'     => $usage ? $old['sent'] : 0,
			'sent_ver' => $usage ? $old['sent_ver'] : '',
		);
		update_option( self::OPTION, $new, false );

		// Withdrawing asks the server to delete what it holds.
		if ( $old['usage'] && ! $usage ) {
			self::post( 'forget', array( 'site_id' => $new['site_id'], 'site_url' => home_url() ), true );
		}
		if ( $old['news'] && ! $news ) {
			self::post( 'unsubscribe', array( 'site_id' => $new['site_id'], 'site_url' => home_url(), 'email' => $old['email'] ), true );
		}
		if ( $usage ) {
			self::schedule( true );
			if ( ! $old['usage'] ) {
				self::send_report();
			}
		} else {
			self::schedule( false );
		}
		if ( $news && ( ! $old['news'] || $old['email'] !== $email ) ) {
			self::post(
				'subscribe',
				array(
					'site_id'  => $new['site_id'],
					'site_url' => home_url(),
					'email'    => $email,
					'locale'   => get_locale(),
				),
				true
			);
		}
		$back = wp_get_referer();
		$back = $back ? remove_query_arg( array( 'ultseo_privacy', 'ultseo_privacy_msg' ), $back ) : admin_url( 'admin.php?page=ultseo' );
		wp_safe_redirect( add_query_arg( 'ultseo_privacy_msg', $msg, $back ) );
		exit;
	}

	/**
	 * Suggested wording for the site's privacy policy page.
	 */
	public function privacy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			'WebQuick SEO',
			wp_kses_post(
				'<p>' . __( 'WebQuick SEO does not collect information about your visitors. If a site administrator chooses to share technical information, the plugin sends the site address, the plugin, WordPress, PHP and database versions, the site language, the theme name, which plugin modules are switched on and whether Elementor, WooCommerce or another SEO plugin is active to Rankify Pty Ltd, about once a week. If an administrator subscribes to news and offers, the email address they enter is sent as well. Both choices are optional and can be withdrawn in WebQuick SEO at any time.', 'webquick-seo' ) . '</p>'
			)
		);
	}

	/**
	 * Add a weekly schedule.
	 *
	 * @param array $s Schedules.
	 * @return array
	 */
	public static function schedules( $s ) {
		$s['weekly_ultseo'] = array(
			'interval' => WEEK_IN_SECONDS,
			'display'  => __( 'Once weekly', 'webquick-seo' ),
		);
		return $s;
	}

	/**
	 * Header link, only until both options have been accepted.
	 *
	 * @return string HTML.
	 */
	public static function header_link() {
		if ( self::all_accepted() ) {
			return '';
		}
		return '<a class="ultseo-privacy-link" href="' . esc_url( add_query_arg( 'ultseo_privacy', '1' ) ) . '"><span class="dashicons dashicons-shield" aria-hidden="true"></span> ' . esc_html__( 'Help improve', 'webquick-seo' ) . '</a>';
	}

	/**
	 * Show the prompt: on first visit, or when asked for with ?ultseo_privacy=1.
	 */
	public static function maybe_render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( isset( $_GET['ultseo_privacy_msg'] ) ) {
			$m = sanitize_key( wp_unslash( $_GET['ultseo_privacy_msg'] ) );
			if ( 'bad_email' === $m ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your choices were saved, but the email address was not valid, so you were not subscribed to news and offers.', 'webquick-seo' ) . '</p></div>';
			} elseif ( 'saved' === $m ) {
				echo '<div class="notice notice-success inline is-dismissible"><p>' . esc_html__( 'Your privacy choices were saved.', 'webquick-seo' ) . '</p></div>';
			}
		}
		$asked = isset( $_GET['ultseo_privacy'] );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( ! current_user_can( 'ultseo_manage' ) || ( self::decided() && ! $asked ) ) {
			return;
		}
		self::render_card();
	}

	/**
	 * The consent card.
	 */
	private static function render_card() {
		$d     = self::data();
		$user  = wp_get_current_user();
		$email = '' !== $d['email'] ? $d['email'] : (string) $user->user_email;
		$pay   = self::report_payload();
		if ( '' === $pay['site_id'] ) {
			$pay['site_id'] = __( '(a random ID created when you agree)', 'webquick-seo' );
		}
		echo '<div class="ultseo-card ultseo-consent" role="region" aria-labelledby="ultseo-consent-h">';
		echo '<h2 id="ultseo-consent-h">' . esc_html__( 'Help us improve WebQuick SEO', 'webquick-seo' ) . '</h2>';
		echo '<p>' . esc_html__( 'Both options are optional and off unless you tick them. WebQuick SEO works exactly the same either way, and you can change your mind at any time.', 'webquick-seo' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'ultseo_consent' );
		echo '<input type="hidden" name="action" value="ultseo_consent" />';

		echo '<p class="ultseo-consent-opt"><label><input type="checkbox" name="ultseo_usage" value="1"' . checked( (bool) $d['usage'], true, false ) . ' /> <strong>' . esc_html__( 'Share anonymous technical information', 'webquick-seo' ) . '</strong></label><br />';
		echo '<span class="description">' . esc_html__( 'Helps us see which sites use the plugin and fix bugs faster. Sent about once a week: your site address, plugin, WordPress, PHP and database versions, language, theme name, which modules are on, and whether Elementor, WooCommerce or another SEO plugin is active. We never collect your content, your visitors’ data, passwords or licence keys.', 'webquick-seo' ) . '</span></p>';
		echo '<details class="ultseo-consent-details"><summary>' . esc_html__( 'See exactly what would be sent', 'webquick-seo' ) . '</summary><pre>' . esc_html( wp_json_encode( $pay, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</pre></details>';

		echo '<p class="ultseo-consent-opt"><label><input type="checkbox" name="ultseo_news" value="1"' . checked( (bool) $d['news'], true, false ) . ' /> <strong>' . esc_html__( 'Send me news, tips and special offers', 'webquick-seo' ) . '</strong></label><br />';
		echo '<span class="description">' . esc_html__( 'Occasional emails from Rankify about WebQuick SEO and our other plugins. Every email has an unsubscribe link, or you can untick this box.', 'webquick-seo' ) . '</span><br />';
		echo '<label for="ultseo-consent-email" class="screen-reader-text">' . esc_html__( 'Email address for news and offers', 'webquick-seo' ) . '</label>';
		echo '<input type="email" id="ultseo-consent-email" name="ultseo_email" class="regular-text" value="' . esc_attr( $email ) . '" autocomplete="email" /></p>';

		echo '<p><button type="submit" class="button button-primary" name="ultseo_choice" value="save">' . esc_html__( 'Save my choices', 'webquick-seo' ) . '</button> ';
		echo '<button type="submit" class="button" name="ultseo_choice" value="decline">' . esc_html__( 'No thanks', 'webquick-seo' ) . '</button></p>';
		echo '<p class="description">' . wp_kses(
			sprintf(
				/* translators: %s: link to the privacy policy */
				__( 'Information is sent to Rankify Pty Ltd (rankify.co.za) and handled as described in our %s. Unticking a box tells our server to delete what it holds for your site. You can also email seo@rankify.co.za to ask for your data to be deleted.', 'webquick-seo' ),
				'<a href="' . esc_url( ULTSEO_PRIVACY_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'webquick-seo' ) . '</a>'
			),
			array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) )
		) . '</p>';
		echo '</form></div>';
	}

	/**
	 * Small status card for the dashboard, so choices can always be changed or withdrawn.
	 */
	public static function status_card() {
		$d = self::data();
		$y = __( 'On', 'webquick-seo' );
		$n = __( 'Off', 'webquick-seo' );
		echo '<div class="ultseo-card"><h2>' . esc_html__( 'Privacy choices', 'webquick-seo' ) . '</h2><table class="widefat striped"><tbody>';
		echo '<tr><td>' . esc_html__( 'Share anonymous technical information', 'webquick-seo' ) . '</td><td><span class="ultseo-pill' . ( $d['usage'] ? ' on' : '' ) . '">' . esc_html( $d['usage'] ? $y : $n ) . '</span></td></tr>';
		echo '<tr><td>' . esc_html__( 'News, tips and special offers', 'webquick-seo' ) . '</td><td><span class="ultseo-pill' . ( $d['news'] ? ' on' : '' ) . '">' . esc_html( $d['news'] ? $y : $n ) . '</span></td></tr>';
		echo '</tbody></table><p><a class="button" href="' . esc_url( add_query_arg( 'ultseo_privacy', '1', admin_url( 'admin.php?page=ultseo' ) ) ) . '">' . esc_html__( 'Change my choices', 'webquick-seo' ) . '</a></p></div>';
	}
}
