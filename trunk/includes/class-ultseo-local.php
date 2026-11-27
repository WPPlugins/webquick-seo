<?php
/**
 * Local SEO: multiple business locations with LocalBusiness schema.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Locations.
 */
class ULTSEO_Local {

	const CPT = 'ultseo_location';

	/**
	 * Days of the week.
	 *
	 * @return array<string,string>
	 */
	public static function days() {
		return array(
			'Monday'    => __( 'Monday', 'webquick-seo' ),
			'Tuesday'   => __( 'Tuesday', 'webquick-seo' ),
			'Wednesday' => __( 'Wednesday', 'webquick-seo' ),
			'Thursday'  => __( 'Thursday', 'webquick-seo' ),
			'Friday'    => __( 'Friday', 'webquick-seo' ),
			'Saturday'  => __( 'Saturday', 'webquick-seo' ),
			'Sunday'    => __( 'Sunday', 'webquick-seo' ),
		);
	}

	/**
	 * Business types (schema.org LocalBusiness subtypes).
	 *
	 * @return string[]
	 */
	public static function business_types() {
		return array(
			'LocalBusiness',
			'ProfessionalService',
			'AccountingService',
			'AutomotiveBusiness',
			'AutoRepair',
			'BeautySalon',
			'ChildCare',
			'Dentist',
			'DryCleaningOrLaundry',
			'Electrician',
			'FinancialService',
			'FoodEstablishment',
			'Restaurant',
			'CafeOrCoffeeShop',
			'GeneralContractor',
			'HairSalon',
			'HealthAndBeautyBusiness',
			'HomeAndConstructionBusiness',
			'HVACBusiness',
			'InsuranceAgency',
			'LegalService',
			'Attorney',
			'LodgingBusiness',
			'Hotel',
			'MedicalBusiness',
			'Physician',
			'Plumber',
			'RealEstateAgent',
			'Store',
			'SportsActivityLocation',
			'TravelAgency',
		);
	}

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_cpt' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'save_post_' . self::CPT, array( $this, 'save' ) );
		add_filter( 'ultseo_schema_graph', array( $this, 'schema' ), 20, 3 );
		add_shortcode( 'ultseo_location', array( $this, 'sc_location' ) );
		add_shortcode( 'ultseo_locations', array( $this, 'sc_locations' ) );
		add_shortcode( 'ultseo_opening_hours', array( $this, 'sc_hours' ) );
	}

	/**
	 * Register the Locations post type.
	 */
	public function register_cpt() {
		register_post_type(
			self::CPT,
			array(
				'labels'       => array(
					'name'               => __( 'Locations', 'webquick-seo' ),
					'singular_name'      => __( 'Location', 'webquick-seo' ),
					'add_new_item'       => __( 'Add New Location', 'webquick-seo' ),
					'edit_item'          => __( 'Edit Location', 'webquick-seo' ),
					'all_items'          => __( 'Locations', 'webquick-seo' ),
					'menu_name'          => __( 'Locations', 'webquick-seo' ),
					'search_items'       => __( 'Search Locations', 'webquick-seo' ),
					'not_found'          => __( 'No locations found.', 'webquick-seo' ),
				),
				'public'       => true,
				'show_in_menu' => 'ultseo',
				'show_in_rest' => true,
				'has_archive'  => 'locations',
				'rewrite'      => array( 'slug' => 'locations' ),
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
				'menu_icon'    => 'dashicons-location',
			)
		);
	}

	/**
	 * Add the details meta box.
	 */
	public function add_box() {
		add_meta_box( 'ultseo_location_details', __( 'Business details', 'webquick-seo' ), array( $this, 'render_box' ), self::CPT, 'normal', 'high' );
	}

	/**
	 * Field definitions.
	 *
	 * @return array
	 */
	private function fields() {
		return array(
			'type'     => array( __( 'Business type', 'webquick-seo' ), 'select' ),
			'street'   => array( __( 'Street address', 'webquick-seo' ), 'text' ),
			'city'     => array( __( 'City', 'webquick-seo' ), 'text' ),
			'region'   => array( __( 'Province / State', 'webquick-seo' ), 'text' ),
			'postcode' => array( __( 'Postal code', 'webquick-seo' ), 'text' ),
			'country'  => array( __( 'Country code (e.g. ZA)', 'webquick-seo' ), 'text' ),
			'phone'    => array( __( 'Phone', 'webquick-seo' ), 'text' ),
			'email'    => array( __( 'Email', 'webquick-seo' ), 'text' ),
			'lat'      => array( __( 'Latitude', 'webquick-seo' ), 'text' ),
			'lng'      => array( __( 'Longitude', 'webquick-seo' ), 'text' ),
			'price'    => array( __( 'Price range (e.g. $$)', 'webquick-seo' ), 'text' ),
			'area'     => array( __( 'Areas served (comma separated)', 'webquick-seo' ), 'text' ),
		);
	}

	/**
	 * Render the box.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render_box( $post ) {
		wp_nonce_field( 'ultseo_location_save', 'ultseo_location_nonce' );
		$data  = get_post_meta( $post->ID, '_ultseo_location', true );
		$data  = is_array( $data ) ? $data : array();
		$hours = isset( $data['hours'] ) && is_array( $data['hours'] ) ? $data['hours'] : array();
		echo '<table class="form-table ultseo-form" role="presentation"><tbody>';
		foreach ( $this->fields() as $key => $f ) {
			$val = $data[ $key ] ?? '';
			echo '<tr><th scope="row"><label for="ultseo_loc_' . esc_attr( $key ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
			if ( 'select' === $f[1] ) {
				echo '<select id="ultseo_loc_' . esc_attr( $key ) . '" name="ultseo_loc[' . esc_attr( $key ) . ']">';
				foreach ( self::business_types() as $t ) {
					if ( '' === $t ) {
						continue;
					}
					echo '<option value="' . esc_attr( $t ) . '"' . selected( $val ? $val : 'LocalBusiness', $t, false ) . '>' . esc_html( $t ) . '</option>';
				}
				echo '</select>';
			} else {
				echo '<input type="text" class="regular-text" id="ultseo_loc_' . esc_attr( $key ) . '" name="ultseo_loc[' . esc_attr( $key ) . ']" value="' . esc_attr( $val ) . '" />';
			}
			echo '</td></tr>';
		}
		echo '<tr><th scope="row">' . esc_html__( 'Opening hours', 'webquick-seo' ) . '</th><td>';
		echo '<p class="description">' . esc_html__( 'Use 24-hour format, e.g. 08:00-17:00. Leave blank if closed.', 'webquick-seo' ) . '</p>';
		foreach ( self::days() as $day => $label ) {
			echo '<p><label style="display:inline-block;width:110px">' . esc_html( $label ) . '</label><input type="text" class="small-text" style="width:130px" name="ultseo_loc[hours][' . esc_attr( $day ) . ']" value="' . esc_attr( $hours[ $day ] ?? '' ) . '" placeholder="08:00-17:00" /></p>';
		}
		echo '</td></tr></tbody></table>';
	}

	/**
	 * Save.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save( $post_id ) {
		if ( ! isset( $_POST['ultseo_location_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ultseo_location_nonce'] ) ), 'ultseo_location_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in   = isset( $_POST['ultseo_loc'] ) && is_array( $_POST['ultseo_loc'] ) ? wp_unslash( $_POST['ultseo_loc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value sanitised below.
		$data = array();
		foreach ( array_keys( $this->fields() ) as $key ) {
			$v = isset( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : '';
			if ( 'type' === $key && ! in_array( $v, self::business_types(), true ) ) {
				$v = 'LocalBusiness';
			}
			if ( 'country' === $key ) {
				$v = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $v ), 0, 2 ) );
			}
			if ( in_array( $key, array( 'lat', 'lng' ), true ) ) {
				$v = preg_match( '/^-?\d{1,3}(\.\d+)?$/', $v ) ? $v : '';
			}
			if ( 'email' === $key ) {
				$v = sanitize_email( $v );
			}
			$data[ $key ] = $v;
		}
		$data['hours'] = array();
		foreach ( array_keys( self::days() ) as $day ) {
			$h = isset( $in['hours'][ $day ] ) ? sanitize_text_field( $in['hours'][ $day ] ) : '';
			if ( preg_match( '/^([01]?\d|2[0-3]):[0-5]\d\s*-\s*([01]?\d|2[0-3]):[0-5]\d$/', $h ) ) {
				$data['hours'][ $day ] = preg_replace( '/\s+/', '', $h );
			}
		}
		update_post_meta( $post_id, '_ultseo_location', $data );
	}

	/**
	 * Get a location's data.
	 *
	 * @param int $id Post ID.
	 * @return array
	 */
	public static function data( $id ) {
		$d = get_post_meta( $id, '_ultseo_location', true );
		return is_array( $d ) ? $d : array();
	}

	/**
	 * Build a LocalBusiness node.
	 *
	 * @param WP_Post $post Location post.
	 * @return array
	 */
	private function node( $post ) {
		$d    = self::data( $post->ID );
		$url  = get_permalink( $post );
		$spec = array();
		foreach ( (array) ( $d['hours'] ?? array() ) as $day => $range ) {
			$parts = explode( '-', $range );
			if ( 2 === count( $parts ) ) {
				$spec[] = array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => $day,
					'opens'     => $parts[0],
					'closes'    => $parts[1],
				);
			}
		}
		$same = array();
		foreach ( array( 'facebook', 'twitter', 'instagram', 'linkedin' ) as $net ) {
			$u = ULTSEO_Options::get( 'social_' . $net );
			if ( $u ) {
				$same[] = $u;
			}
		}
		$area = array_filter( array_map( 'trim', explode( ',', (string) ( $d['area'] ?? '' ) ) ) );
		return array(
			'@type'                     => $d['type'] ?? 'LocalBusiness',
			'@id'                       => $url . '#localbusiness',
			'name'                      => get_the_title( $post ),
			'url'                       => $url,
			'description'               => ULTSEO_Titles::instance()->auto_excerpt( $post ),
			'image'                     => has_post_thumbnail( $post ) ? get_the_post_thumbnail_url( $post, 'full' ) : ULTSEO_Options::get( 'org_logo' ),
			'telephone'                 => $d['phone'] ?? '',
			'email'                     => $d['email'] ?? '',
			'priceRange'                => $d['price'] ?? '',
			'address'                   => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $d['street'] ?? '',
				'addressLocality' => $d['city'] ?? '',
				'addressRegion'   => $d['region'] ?? '',
				'postalCode'      => $d['postcode'] ?? '',
				'addressCountry'  => $d['country'] ?? '',
			),
			'geo'                       => ! empty( $d['lat'] ) && ! empty( $d['lng'] ) ? array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => $d['lat'],
				'longitude' => $d['lng'],
			) : '',
			'openingHoursSpecification' => $spec,
			'areaServed'                => array_values( $area ),
			'parentOrganization'        => array( '@id' => trailingslashit( home_url() ) . '#organization' ),
			'sameAs'                    => $same,
		);
	}

	/**
	 * Add LocalBusiness to the graph on single locations.
	 *
	 * @param array  $graph Graph.
	 * @param array  $ctx   Context.
	 * @param string $url   URL.
	 * @return array
	 */
	public function schema( $graph, $ctx, $url ) {
		if ( is_singular( self::CPT ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$graph[] = $this->node( $post );
			}
		}
		return $graph;
	}

	/**
	 * Render one location as HTML.
	 *
	 * @param int  $id    Post ID.
	 * @param bool $hours Include hours.
	 * @return string
	 */
	private function card( $id, $hours = true ) {
		$d    = self::data( $id );
		$addr = array_filter( array( $d['street'] ?? '', $d['city'] ?? '', $d['region'] ?? '', $d['postcode'] ?? '' ) );
		$out  = '<div class="ultseo-location"><h3><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></h3>';
		if ( $addr ) {
			$out .= '<p class="ultseo-address">' . esc_html( implode( ', ', $addr ) ) . '</p>';
		}
		if ( ! empty( $d['phone'] ) ) {
			$out .= '<p class="ultseo-phone"><a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $d['phone'] ) ) . '">' . esc_html( $d['phone'] ) . '</a></p>';
		}
		if ( $hours ) {
			$out .= $this->hours_html( $d );
		}
		if ( $addr ) {
			$out .= '<p><a href="' . esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( implode( ', ', $addr ) ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get directions', 'webquick-seo' ) . '</a></p>';
		}
		return $out . '</div>';
	}

	/**
	 * Opening hours table.
	 *
	 * @param array $d Data.
	 * @return string
	 */
	private function hours_html( $d ) {
		if ( empty( $d['hours'] ) ) {
			return '';
		}
		$out = '<table class="ultseo-hours"><tbody>';
		foreach ( self::days() as $day => $label ) {
			$out .= '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . ( isset( $d['hours'][ $day ] ) ? esc_html( str_replace( '-', ' – ', $d['hours'][ $day ] ) ) : esc_html__( 'Closed', 'webquick-seo' ) ) . '</td></tr>';
		}
		return $out . '</tbody></table>';
	}

	/**
	 * [ultseo_location id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function sc_location( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'ultseo_location' );
		$id   = absint( $atts['id'] );
		if ( ! $id && is_singular( self::CPT ) ) {
			$id = get_the_ID();
		}
		if ( ! $id || self::CPT !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		return $this->card( $id );
	}

	/**
	 * [ultseo_locations].
	 *
	 * @return string
	 */
	public function sc_locations() {
		$q = new WP_Query(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		$out = '<div class="ultseo-locations">';
		foreach ( $q->posts as $p ) {
			$out .= $this->card( $p->ID, false );
		}
		return $out . '</div>';
	}

	/**
	 * [ultseo_opening_hours id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function sc_hours( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'ultseo_opening_hours' );
		$id   = absint( $atts['id'] );
		if ( ! $id && is_singular( self::CPT ) ) {
			$id = get_the_ID();
		}
		return $id ? $this->hours_html( self::data( $id ) ) : '';
	}
}
