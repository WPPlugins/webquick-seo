<?php
/**
 * "View details" popup on the Plugins screen.
 *
 * WordPress builds that popup from the plugin's wordpress.org listing. Until the plugin
 * is listed there, this class supplies the same information from the plugin's own
 * readme.txt, so the changelog only ever needs updating in one place. Once WordPress
 * reports the plugin as hosted on wordpress.org, this class steps aside automatically
 * and WordPress shows the directory's page instead.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin details.
 */
class ULTSEO_Plugin_Info {

	const SLUG = 'webquick-seo';

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_filter( 'plugins_api', array( $this, 'api' ), 20, 3 );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 5, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'thickbox' ) );
	}

	/**
	 * Has WordPress matched this plugin to a wordpress.org listing?
	 *
	 * @return bool
	 */
	private static function on_wporg() {
		$t = get_site_transient( 'update_plugins' );
		if ( ! is_object( $t ) ) {
			return false;
		}
		foreach ( array( 'response', 'no_update' ) as $bucket ) {
			if ( isset( $t->{$bucket}[ ULTSEO_BASENAME ] ) ) {
				$id = is_object( $t->{$bucket}[ ULTSEO_BASENAME ] ) ? (string) ( $t->{$bucket}[ ULTSEO_BASENAME ]->id ?? '' ) : '';
				if ( 0 === strpos( $id, 'w.org/plugins/' ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Load the popup script on the Plugins screen.
	 *
	 * @param string $hook Hook suffix.
	 */
	public function thickbox( $hook ) {
		if ( 'plugins.php' === $hook ) {
			add_thickbox();
		}
	}

	/**
	 * Add a "View details" link to our row on the Plugins screen.
	 *
	 * @param array  $meta Row meta links.
	 * @param string $file Plugin file.
	 * @return array
	 */
	public function row_meta( $meta, $file ) {
		if ( ULTSEO_BASENAME !== $file || self::on_wporg() ) {
			return $meta; // WordPress adds its own link for directory plugins.
		}
		$url    = self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . self::SLUG . '&section=changelog&TB_iframe=true&width=772&height=600' );
		$meta[] = sprintf(
			'<a href="%1$s" class="thickbox open-plugin-details-modal" aria-label="%2$s" data-title="%3$s">%4$s</a>',
			esc_url( $url ),
			/* translators: %s: plugin name */
			esc_attr( sprintf( __( 'More information about %s', 'webquick-seo' ), 'WebQuick SEO by Rankify' ) ),
			esc_attr( 'WebQuick SEO by Rankify' ),
			esc_html__( 'View details', 'webquick-seo' )
		);
		return $meta;
	}

	/**
	 * Supply plugin information to the details popup.
	 *
	 * @param false|object|array $result Existing result.
	 * @param string             $action API action.
	 * @param object             $args   Arguments.
	 * @return false|object|array
	 */
	public function api( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || ( $args->slug ?? '' ) !== self::SLUG || self::on_wporg() ) {
			return $result;
		}
		$readme   = self::read_readme();
		$sections = array();
		foreach ( array(
			'description'  => 'Description',
			'installation' => 'Installation',
			'faq'          => 'Frequently Asked Questions',
			'changelog'    => 'Changelog',
		) as $key => $name ) {
			if ( ! empty( $readme['sections'][ $name ] ) ) {
				$sections[ $key ] = self::to_html( $readme['sections'][ $name ] );
			}
		}
		// Changelog first, so the popup opens on what changed.
		if ( isset( $sections['changelog'] ) ) {
			$sections = array( 'changelog' => $sections['changelog'] ) + $sections;
		}
		$sections = array(
			'description' => $sections['description'] ?? '',
		) + $sections;

		return (object) array(
			'name'              => 'WebQuick SEO by Rankify',
			'slug'              => self::SLUG,
			'version'           => ULTSEO_VERSION,
			'author'            => '<a href="https://rankify.co.za/webquick-seo-plugin">Rankify Pty Ltd</a>',
			'author_profile'    => 'https://rankify.co.za/webquick-seo-plugin',
			'homepage'          => 'https://rankify.co.za/webquick-seo-plugin',
			'requires'          => $readme['headers']['Requires at least'] ?? ULTSEO_MIN_WP,
			'tested'            => $readme['headers']['Tested up to'] ?? '',
			'requires_php'      => $readme['headers']['Requires PHP'] ?? ULTSEO_MIN_PHP,
			'last_updated'      => self::last_updated( $readme ),
			'sections'          => $sections,
			'banners'           => array(
				'low'  => ULTSEO_URL . 'assets/images/banner-772x250.png',
				'high' => ULTSEO_URL . 'assets/images/banner-1544x500.png',
			),
			'external'          => true,
			'rating'            => 0,
			'num_ratings'       => 0,
			'active_installs'   => 0,
			'download_link'     => '',
		);
	}

	/**
	 * Date of the newest changelog entry.
	 *
	 * @param array $readme Parsed readme.
	 * @return string
	 */
	private static function last_updated( $readme ) {
		$log = $readme['sections']['Changelog'] ?? '';
		if ( preg_match( '/^=\s*[0-9][^=]*?-\s*(\d{4}-\d{2}-\d{2})\s*=/m', $log, $m ) ) {
			return $m[1];
		}
		return gmdate( 'Y-m-d' );
	}

	/**
	 * Parse readme.txt into headers and sections.
	 *
	 * @return array{headers:array,sections:array}
	 */
	public static function read_readme() {
		$out  = array(
			'headers'  => array(),
			'sections' => array(),
		);
		$file = ULTSEO_PATH . 'readme.txt';
		if ( ! is_readable( $file ) ) {
			return $out;
		}
		$raw = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the plugin's own readme.
		if ( ! is_string( $raw ) ) {
			return $out;
		}
		$raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
		// Section headings are exactly two "=" each side; the title line uses three and is part of the header block.
		$parts = preg_split( '/^==(?!=)\s*(.+?)\s*(?<!=)==\s*$/m', $raw, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( ! is_array( $parts ) ) {
			return $out;
		}
		// $parts[0] is the header block (starts with "=== Name ===").
		if ( preg_match_all( '/^([A-Za-z ]+):\s*(.+)$/m', (string) $parts[0], $h, PREG_SET_ORDER ) ) {
			foreach ( $h as $row ) {
				$out['headers'][ trim( $row[1] ) ] = trim( $row[2] );
			}
		}
		for ( $i = 1; $i + 1 < count( $parts ); $i += 2 ) {
			$out['sections'][ trim( $parts[ $i ] ) ] = trim( $parts[ $i + 1 ] );
		}
		return $out;
	}

	/**
	 * Convert the readme's light markup to safe HTML.
	 *
	 * Everything is escaped first, then a small set of constructs is turned back into tags.
	 *
	 * @param string $text Section text.
	 * @return string
	 */
	public static function to_html( $text ) {
		$html    = '';
		$in_list = false;
		$para    = array();
		$flush   = static function () use ( &$html, &$para ) {
			if ( $para ) {
				$html .= '<p>' . implode( ' ', $para ) . '</p>';
				$para  = array();
			}
		};
		foreach ( explode( "\n", (string) $text ) as $line ) {
			$line = rtrim( $line );
			if ( '' === trim( $line ) ) {
				$flush();
				if ( $in_list ) {
					$html   .= '</ul>';
					$in_list = false;
				}
				continue;
			}
			if ( preg_match( '/^=\s*(.+?)\s*=$/', $line, $m ) ) {
				$flush();
				if ( $in_list ) {
					$html   .= '</ul>';
					$in_list = false;
				}
				$html .= '<h4>' . self::inline( $m[1] ) . '</h4>';
				continue;
			}
			if ( preg_match( '/^[*-]\s+(.+)$/', $line, $m ) ) {
				$flush();
				if ( ! $in_list ) {
					$html   .= '<ul>';
					$in_list = true;
				}
				$html .= '<li>' . self::inline( $m[1] ) . '</li>';
				continue;
			}
			if ( $in_list ) {
				$html   .= '</ul>';
				$in_list = false;
			}
			$para[] = self::inline( $line );
		}
		$flush();
		if ( $in_list ) {
			$html .= '</ul>';
		}
		return $html;
	}

	/**
	 * Inline markup: **bold**, `code`, [text](url), bare URLs.
	 *
	 * @param string $s Raw text.
	 * @return string
	 */
	private static function inline( $s ) {
		$s = esc_html( $s );
		$s = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s );
		$s = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $s );
		$s = preg_replace_callback(
			'/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/',
			static function ( $m ) {
				return '<a href="' . esc_url( html_entity_decode( $m[2] ) ) . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
			},
			$s
		);
		return (string) $s;
	}

	/**
	 * Most recent changelog entries as HTML (used on the dashboard).
	 *
	 * @param int $versions How many versions to show.
	 * @return string
	 */
	public static function recent_changes( $versions = 3 ) {
		$readme = self::read_readme();
		$log    = $readme['sections']['Changelog'] ?? '';
		if ( '' === $log ) {
			return '';
		}
		$blocks = preg_split( '/^(?==\s*[0-9])/m', $log, -1, PREG_SPLIT_NO_EMPTY );
		return self::to_html( implode( "\n\n", array_slice( (array) $blocks, 0, max( 1, (int) $versions ) ) ) );
	}
}
