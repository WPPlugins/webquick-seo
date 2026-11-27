<?php
/**
 * JSON-LD structured data.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds a single @graph for each front-end request.
 */
class ULTSEO_Schema {

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'output' ), 20 );
	}

	/**
	 * Article-style types handled automatically.
	 *
	 * @return array
	 */
	public static function article_types() {
		return array(
			'Article'     => 'Article',
			'BlogPosting' => 'Blog Post',
			'NewsArticle' => 'News Article',
		);
	}

	/**
	 * Schema types that can be chosen per post, with their input fields.
	 *
	 * @return array
	 */
	public static function types() {
		$t = 'text';
		$a = 'textarea';
		return array(
			'FAQPage'             => array(
				'label'  => __( 'FAQ', 'webquick-seo' ),
				'fields' => array(
					'faq' => array( __( 'Questions (one per line: Question | Answer)', 'webquick-seo' ), $a ),
				),
			),
			'HowTo'               => array(
				'label'  => __( 'How-To', 'webquick-seo' ),
				'fields' => array(
					'name'       => array( __( 'Name', 'webquick-seo' ), $t ),
					'description' => array( __( 'Description', 'webquick-seo' ), $a ),
					'total_time' => array( __( 'Total time (ISO 8601, e.g. PT30M)', 'webquick-seo' ), $t ),
					'steps'      => array( __( 'Steps (one per line: Name | Text)', 'webquick-seo' ), $a ),
				),
			),
			'Recipe'              => array(
				'label'  => __( 'Recipe', 'webquick-seo' ),
				'fields' => array(
					'name'         => array( __( 'Name', 'webquick-seo' ), $t ),
					'description'  => array( __( 'Description', 'webquick-seo' ), $a ),
					'image'        => array( __( 'Image URL', 'webquick-seo' ), 'url' ),
					'prep_time'    => array( __( 'Prep time (e.g. PT15M)', 'webquick-seo' ), $t ),
					'cook_time'    => array( __( 'Cook time (e.g. PT45M)', 'webquick-seo' ), $t ),
					'yield'        => array( __( 'Yield / servings', 'webquick-seo' ), $t ),
					'category'     => array( __( 'Category', 'webquick-seo' ), $t ),
					'cuisine'      => array( __( 'Cuisine', 'webquick-seo' ), $t ),
					'calories'     => array( __( 'Calories (e.g. 270 calories)', 'webquick-seo' ), $t ),
					'ingredients'  => array( __( 'Ingredients (one per line)', 'webquick-seo' ), $a ),
					'instructions' => array( __( 'Instructions (one step per line)', 'webquick-seo' ), $a ),
				),
			),
			'Event'               => array(
				'label'  => __( 'Event', 'webquick-seo' ),
				'fields' => array(
					'name'             => array( __( 'Name', 'webquick-seo' ), $t ),
					'description'      => array( __( 'Description', 'webquick-seo' ), $a ),
					'start'            => array( __( 'Start (YYYY-MM-DDThh:mm)', 'webquick-seo' ), $t ),
					'end'              => array( __( 'End (YYYY-MM-DDThh:mm)', 'webquick-seo' ), $t ),
					'location_name'    => array( __( 'Venue name', 'webquick-seo' ), $t ),
					'location_address' => array( __( 'Venue address', 'webquick-seo' ), $t ),
					'price'            => array( __( 'Ticket price', 'webquick-seo' ), $t ),
					'currency'         => array( __( 'Currency (e.g. ZAR)', 'webquick-seo' ), $t ),
					'url'              => array( __( 'Tickets URL', 'webquick-seo' ), 'url' ),
				),
			),
			'Product'             => array(
				'label'  => __( 'Product', 'webquick-seo' ),
				'fields' => array(
					'name'         => array( __( 'Name', 'webquick-seo' ), $t ),
					'description'  => array( __( 'Description', 'webquick-seo' ), $a ),
					'image'        => array( __( 'Image URL', 'webquick-seo' ), 'url' ),
					'sku'          => array( __( 'SKU', 'webquick-seo' ), $t ),
					'brand'        => array( __( 'Brand', 'webquick-seo' ), $t ),
					'gtin'         => array( __( 'GTIN / EAN / UPC', 'webquick-seo' ), $t ),
					'mpn'          => array( __( 'MPN', 'webquick-seo' ), $t ),
					'price'        => array( __( 'Price', 'webquick-seo' ), $t ),
					'currency'     => array( __( 'Currency (e.g. ZAR)', 'webquick-seo' ), $t ),
					'availability' => array( __( 'Availability (InStock, OutOfStock, PreOrder)', 'webquick-seo' ), $t ),
					'rating_value' => array( __( 'Rating value', 'webquick-seo' ), $t ),
					'rating_count' => array( __( 'Rating count', 'webquick-seo' ), $t ),
				),
			),
			'Course'              => array(
				'label'  => __( 'Course', 'webquick-seo' ),
				'fields' => array(
					'name'          => array( __( 'Name', 'webquick-seo' ), $t ),
					'description'   => array( __( 'Description', 'webquick-seo' ), $a ),
					'provider_name' => array( __( 'Provider name', 'webquick-seo' ), $t ),
					'provider_url'  => array( __( 'Provider URL', 'webquick-seo' ), 'url' ),
				),
			),
			'JobPosting'          => array(
				'label'  => __( 'Job Posting', 'webquick-seo' ),
				'fields' => array(
					'title'           => array( __( 'Job title', 'webquick-seo' ), $t ),
					'description'     => array( __( 'Description', 'webquick-seo' ), $a ),
					'date_posted'     => array( __( 'Date posted (YYYY-MM-DD)', 'webquick-seo' ), $t ),
					'valid_through'   => array( __( 'Valid through (YYYY-MM-DD)', 'webquick-seo' ), $t ),
					'employment_type' => array( __( 'Employment type (FULL_TIME, PART_TIME, CONTRACTOR...)', 'webquick-seo' ), $t ),
					'org_name'        => array( __( 'Hiring organisation', 'webquick-seo' ), $t ),
					'org_url'         => array( __( 'Organisation URL', 'webquick-seo' ), 'url' ),
					'city'            => array( __( 'City', 'webquick-seo' ), $t ),
					'region'          => array( __( 'Region', 'webquick-seo' ), $t ),
					'country'         => array( __( 'Country code (e.g. ZA)', 'webquick-seo' ), $t ),
					'salary_min'      => array( __( 'Salary min', 'webquick-seo' ), $t ),
					'salary_max'      => array( __( 'Salary max', 'webquick-seo' ), $t ),
					'salary_currency' => array( __( 'Salary currency', 'webquick-seo' ), $t ),
					'salary_unit'     => array( __( 'Salary unit (HOUR, MONTH, YEAR)', 'webquick-seo' ), $t ),
				),
			),
			'SoftwareApplication' => array(
				'label'  => __( 'Software Application', 'webquick-seo' ),
				'fields' => array(
					'name'         => array( __( 'Name', 'webquick-seo' ), $t ),
					'os'           => array( __( 'Operating system', 'webquick-seo' ), $t ),
					'category'     => array( __( 'Category (e.g. BusinessApplication)', 'webquick-seo' ), $t ),
					'price'        => array( __( 'Price', 'webquick-seo' ), $t ),
					'currency'     => array( __( 'Currency', 'webquick-seo' ), $t ),
					'rating_value' => array( __( 'Rating value', 'webquick-seo' ), $t ),
					'rating_count' => array( __( 'Rating count', 'webquick-seo' ), $t ),
				),
			),
			'Service'             => array(
				'label'  => __( 'Service', 'webquick-seo' ),
				'fields' => array(
					'name'          => array( __( 'Name', 'webquick-seo' ), $t ),
					'description'   => array( __( 'Description', 'webquick-seo' ), $a ),
					'service_type'  => array( __( 'Service type', 'webquick-seo' ), $t ),
					'provider_name' => array( __( 'Provider name', 'webquick-seo' ), $t ),
					'area_served'   => array( __( 'Area served', 'webquick-seo' ), $t ),
				),
			),
			'Review'              => array(
				'label'  => __( 'Review', 'webquick-seo' ),
				'fields' => array(
					'item_name'    => array( __( 'Item reviewed', 'webquick-seo' ), $t ),
					'item_type'    => array( __( 'Item type (Product, Book, LocalBusiness, Movie...)', 'webquick-seo' ), $t ),
					'rating_value' => array( __( 'Rating value', 'webquick-seo' ), $t ),
					'best_rating'  => array( __( 'Best rating (default 5)', 'webquick-seo' ), $t ),
					'author'       => array( __( 'Reviewer name', 'webquick-seo' ), $t ),
					'body'         => array( __( 'Review text', 'webquick-seo' ), $a ),
				),
			),
			'Book'                => array(
				'label'  => __( 'Book', 'webquick-seo' ),
				'fields' => array(
					'name'      => array( __( 'Title', 'webquick-seo' ), $t ),
					'author'    => array( __( 'Author', 'webquick-seo' ), $t ),
					'isbn'      => array( __( 'ISBN', 'webquick-seo' ), $t ),
					'publisher' => array( __( 'Publisher', 'webquick-seo' ), $t ),
				),
			),
			'VideoObject'         => array(
				'label'  => __( 'Video', 'webquick-seo' ),
				'fields' => array(
					'name'        => array( __( 'Name', 'webquick-seo' ), $t ),
					'description' => array( __( 'Description', 'webquick-seo' ), $a ),
					'thumbnail'   => array( __( 'Thumbnail URL', 'webquick-seo' ), 'url' ),
					'upload_date' => array( __( 'Upload date (YYYY-MM-DD)', 'webquick-seo' ), $t ),
					'duration'    => array( __( 'Duration (ISO 8601, e.g. PT3M20S)', 'webquick-seo' ), $t ),
					'content_url' => array( __( 'Video file URL', 'webquick-seo' ), 'url' ),
					'embed_url'   => array( __( 'Embed URL', 'webquick-seo' ), 'url' ),
				),
			),
			'Person'              => array(
				'label'  => __( 'Person', 'webquick-seo' ),
				'fields' => array(
					'name'      => array( __( 'Name', 'webquick-seo' ), $t ),
					'job_title' => array( __( 'Job title', 'webquick-seo' ), $t ),
					'image'     => array( __( 'Image URL', 'webquick-seo' ), 'url' ),
					'same_as'   => array( __( 'Profile URLs (one per line)', 'webquick-seo' ), $a ),
				),
			),
		);
	}

	/**
	 * Print JSON-LD.
	 */
	public function output() {
		if ( is_feed() || is_robots() || is_embed() || is_404() ) {
			return;
		}
		$graph = $this->build_graph();
		if ( empty( $graph ) ) {
			return;
		}
		$json = wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => array_values( $graph ),
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
		);
		if ( $json ) {
			echo '<script type="application/ld+json" class="ultseo-schema-graph">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with HEX_TAG|HEX_AMP.
		}
	}

	/**
	 * Build the graph.
	 *
	 * @return array
	 */
	public function build_graph() {
		$titles = ULTSEO_Titles::instance();
		$ctx    = $titles->context();
		$obj    = $ctx['object'];
		$home   = trailingslashit( home_url() );
		$url    = $titles->get_canonical();
		if ( '' === $url ) {
			$url = ULTSEO_Utils::current_url();
		}

		$graph   = array();
		$graph[] = $this->publisher_node( $home );
		$graph[] = $this->website_node( $home );

		$page_type = 'WebPage';
		switch ( $ctx['type'] ) {
			case 'term':
			case 'pta':
			case 'date':
				$page_type = 'CollectionPage';
				break;
			case 'author':
				$page_type = 'ProfilePage';
				break;
			case 'search':
				$page_type = 'SearchResultsPage';
				break;
			case 'home':
				$page_type = 'CollectionPage';
				break;
		}

		$page = array(
			'@type'      => $page_type,
			'@id'        => $url . '#webpage',
			'url'        => $url,
			'name'       => wp_strip_all_tags( $titles->get_title() ),
			'description' => $titles->get_description(),
			'inLanguage' => get_bloginfo( 'language' ),
			'isPartOf'   => array( '@id' => $home . '#website' ),
		);

		$post = ( 'singular' === $ctx['type'] && $obj instanceof WP_Post ) ? $obj : null;
		if ( $post ) {
			$page['datePublished'] = get_post_time( 'c', true, $post );
			$page['dateModified']  = get_post_modified_time( 'c', true, $post );
			if ( has_post_thumbnail( $post ) ) {
				$src = wp_get_attachment_image_src( get_post_thumbnail_id( $post ), 'full' );
				if ( $src ) {
					$page['primaryImageOfPage'] = array( '@id' => $url . '#primaryimage' );
					$graph[]                    = array(
						'@type'      => 'ImageObject',
						'@id'        => $url . '#primaryimage',
						'url'        => $src[0],
						'contentUrl' => $src[0],
						'width'      => (int) $src[1],
						'height'     => (int) $src[2],
					);
				}
			}
		}
		if ( 'author' === $ctx['type'] && $obj instanceof WP_User ) {
			$page['mainEntity'] = array( '@id' => $home . '#/schema/person/' . $obj->ID );
			$graph[]            = $this->person_node( $obj->ID, $home );
		}

		$crumbs = ( ULTSEO_Options::on( 'mod_breadcrumbs' ) && ! is_front_page() ) ? ULTSEO_Breadcrumbs::schema_node( $url ) : array();
		if ( $crumbs ) {
			$page['breadcrumb'] = array( '@id' => $url . '#breadcrumb' );
		}
		$graph[] = $page;
		if ( $crumbs ) {
			$graph[] = $crumbs;
		}

		if ( $post ) {
			$type = get_post_meta( $post->ID, '_ultseo_schema_type', true );
			if ( ! $type || 'default' === $type ) {
				$type = ULTSEO_Options::get( 'pt_schema_' . $post->post_type );
			}
			if ( isset( self::article_types()[ $type ] ) ) {
				$graph[] = $this->article_node( $post, $type, $url, $home );
				$graph[] = $this->person_node( (int) $post->post_author, $home );
			} elseif ( isset( self::types()[ $type ] ) ) {
				// Saved as [ type => [ field => value ] ]; use the row for the chosen type.
				$data = get_post_meta( $post->ID, '_ultseo_schema_data', true );
				$row  = ( is_array( $data ) && isset( $data[ $type ] ) && is_array( $data[ $type ] ) ) ? $data[ $type ] : array();
				$node = $this->generic_node( $type, $row, $post, $url );
				if ( $node ) {
					$graph[] = $node;
				}
			}
			$custom = get_post_meta( $post->ID, '_ultseo_schema_custom', true );
			if ( $custom ) {
				foreach ( $this->custom_nodes( $custom ) as $node ) {
					$graph[] = $node;
				}
			}
		}

		/**
		 * Filter the schema graph before output.
		 *
		 * @param array $graph Nodes.
		 * @param array $ctx   Request context.
		 * @param string $url  Canonical URL.
		 */
		$graph = apply_filters( 'ultseo_schema_graph', $graph, $ctx, $url );

		$clean = array();
		$seen  = array();
		foreach ( (array) $graph as $node ) {
			if ( ! is_array( $node ) || empty( $node ) ) {
				continue;
			}
			$id = $node['@id'] ?? '';
			if ( $id && isset( $seen[ $id ] ) ) {
				continue;
			}
			$seen[ $id ] = true;
			$clean[]     = ULTSEO_Utils::prune( $node );
		}
		return $clean;
	}

	/**
	 * Organization / Person that publishes the site.
	 *
	 * @param string $home Home URL (trailing slash).
	 * @return array
	 */
	private function publisher_node( $home ) {
		$profiles = array();
		foreach ( array( 'facebook', 'twitter', 'instagram', 'linkedin', 'youtube', 'pinterest', 'tiktok', 'wikipedia' ) as $net ) {
			$u = trim( (string) ULTSEO_Options::get( 'social_' . $net ) );
			if ( $u ) {
				$profiles[] = $u;
			}
		}

		if ( 'person' === ULTSEO_Options::get( 'site_represents' ) ) {
			$img = ULTSEO_Options::get( 'person_image' );
			return array(
				'@type'  => 'Person',
				'@id'    => $home . '#organization',
				'name'   => ULTSEO_Options::get( 'person_name' ) ? ULTSEO_Options::get( 'person_name' ) : get_bloginfo( 'name' ),
				'url'    => $home,
				'image'  => $img ? array(
					'@type' => 'ImageObject',
					'url'   => $img,
				) : '',
				'sameAs' => $profiles,
			);
		}

		$logo  = ULTSEO_Options::get( 'org_logo' );
		$phone = trim( (string) ULTSEO_Options::get( 'org_phone' ) );
		$email = trim( (string) ULTSEO_Options::get( 'org_email' ) );
		$node  = array(
			'@type'  => 'Organization',
			'@id'    => $home . '#organization',
			'name'   => ULTSEO_Options::get( 'org_name' ) ? ULTSEO_Options::get( 'org_name' ) : get_bloginfo( 'name' ),
			'url'    => $home,
			'logo'   => $logo ? array(
				'@type'      => 'ImageObject',
				'@id'        => $home . '#logo',
				'url'        => $logo,
				'contentUrl' => $logo,
			) : '',
			'image'  => $logo ? array( '@id' => $home . '#logo' ) : '',
			'sameAs' => $profiles,
		);
		if ( $phone || $email ) {
			$node['contactPoint'] = array(
				'@type'       => 'ContactPoint',
				'contactType' => 'customer support',
				'telephone'   => $phone,
				'email'       => $email,
			);
		}
		return $node;
	}

	/**
	 * WebSite node.
	 *
	 * @param string $home Home URL.
	 * @return array
	 */
	private function website_node( $home ) {
		$node = array(
			'@type'      => 'WebSite',
			'@id'        => $home . '#website',
			'url'        => $home,
			'name'       => ULTSEO_Options::get( 'site_name' ) ? ULTSEO_Options::get( 'site_name' ) : get_bloginfo( 'name' ),
			'description' => get_bloginfo( 'description' ),
			'publisher'  => array( '@id' => $home . '#organization' ),
			'inLanguage' => get_bloginfo( 'language' ),
		);
		if ( ULTSEO_Options::on( 'schema_sitelinks' ) ) {
			$node['potentialAction'] = array(
				array(
					'@type'       => 'SearchAction',
					'target'      => array(
						'@type'       => 'EntryPoint',
						'urlTemplate' => $home . '?s={search_term_string}',
					),
					'query-input' => 'required name=search_term_string',
				),
			);
		}
		return $node;
	}

	/**
	 * Person node for an author.
	 *
	 * @param int    $user_id User ID.
	 * @param string $home    Home URL.
	 * @return array
	 */
	private function person_node( $user_id, $home ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return array();
		}
		$same = array();
		if ( $user->user_url ) {
			$same[] = $user->user_url;
		}
		return array(
			'@type'  => 'Person',
			'@id'    => $home . '#/schema/person/' . $user_id,
			'name'   => $user->display_name,
			'url'    => get_author_posts_url( $user_id ),
			'sameAs' => $same,
		);
	}

	/**
	 * Article / BlogPosting / NewsArticle.
	 *
	 * @param WP_Post $post Post.
	 * @param string  $type Type.
	 * @param string  $url  Canonical.
	 * @param string  $home Home.
	 * @return array
	 */
	private function article_node( $post, $type, $url, $home ) {
		$titles = ULTSEO_Titles::instance();
		$cat    = ULTSEO_Titles::primary_term( $post, 'category' );
		$tags   = get_the_tags( $post->ID );
		$image  = '';
		if ( has_post_thumbnail( $post ) ) {
			$image = array( '@id' => $url . '#primaryimage' );
		} else {
			$first = ULTSEO_Utils::first_image( $post->post_content );
			$image = $first ? array(
				'@type' => 'ImageObject',
				'url'   => $first,
			) : '';
		}
		return array(
			'@type'            => $type,
			'@id'              => $url . '#article',
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			'headline'         => ULTSEO_Utils::truncate( get_the_title( $post ), 110, '' ),
			'description'      => $titles->get_description(),
			'datePublished'    => get_post_time( 'c', true, $post ),
			'dateModified'     => get_post_modified_time( 'c', true, $post ),
			'author'           => array( '@id' => $home . '#/schema/person/' . (int) $post->post_author ),
			'publisher'        => array( '@id' => $home . '#organization' ),
			'image'            => $image,
			'articleSection'   => $cat ? $cat->name : '',
			'keywords'         => $tags ? implode( ', ', wp_list_pluck( $tags, 'name' ) ) : '',
			'wordCount'        => str_word_count( ULTSEO_Utils::clean_text( $post->post_content ) ),
			'inLanguage'       => get_bloginfo( 'language' ),
		);
	}

	/**
	 * Build a node for one of the per-post schema types.
	 *
	 * @param string  $type Type.
	 * @param array   $d    Field data.
	 * @param WP_Post $post Post.
	 * @param string  $url  Canonical.
	 * @return array
	 */
	private function generic_node( $type, array $d, $post, $url ) {
		$g    = static function ( $k ) use ( $d ) {
			return isset( $d[ $k ] ) ? trim( (string) $d[ $k ] ) : '';
		};
		$lines = static function ( $k ) use ( $d ) {
			$v = isset( $d[ $k ] ) ? (string) $d[ $k ] : '';
			return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $v ) ) ) );
		};
		$rating = static function ( $v, $c ) {
			return ( '' !== $v && '' !== $c ) ? array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $v,
				'ratingCount' => $c,
			) : '';
		};

		$node = array(
			'@type'            => $type,
			'@id'              => $url . '#' . strtolower( $type ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		);

		switch ( $type ) {
			case 'FAQPage':
				$items = array();
				foreach ( $lines( 'faq' ) as $line ) {
					$parts = array_map( 'trim', explode( '|', $line, 2 ) );
					if ( 2 === count( $parts ) && $parts[0] && $parts[1] ) {
						$items[] = array(
							'@type'          => 'Question',
							'name'           => $parts[0],
							'acceptedAnswer' => array(
								'@type' => 'Answer',
								'text'  => $parts[1],
							),
						);
					}
				}
				if ( ! $items ) {
					return array();
				}
				$node['mainEntity'] = $items;
				break;

			case 'HowTo':
				$steps = array();
				foreach ( $lines( 'steps' ) as $line ) {
					$parts   = array_map( 'trim', explode( '|', $line, 2 ) );
					$steps[] = array(
						'@type' => 'HowToStep',
						'name'  => $parts[0],
						'text'  => $parts[1] ?? $parts[0],
					);
				}
				$node += array(
					'name'        => $g( 'name' ) ? $g( 'name' ) : get_the_title( $post ),
					'description' => $g( 'description' ),
					'totalTime'   => $g( 'total_time' ),
					'step'        => $steps,
				);
				break;

			case 'Recipe':
				$instr = array();
				foreach ( $lines( 'instructions' ) as $line ) {
					$instr[] = array(
						'@type' => 'HowToStep',
						'text'  => $line,
					);
				}
				$node += array(
					'name'               => $g( 'name' ) ? $g( 'name' ) : get_the_title( $post ),
					'description'        => $g( 'description' ),
					'image'              => $g( 'image' ),
					'prepTime'           => $g( 'prep_time' ),
					'cookTime'           => $g( 'cook_time' ),
					'recipeYield'        => $g( 'yield' ),
					'recipeCategory'     => $g( 'category' ),
					'recipeCuisine'      => $g( 'cuisine' ),
					'nutrition'          => $g( 'calories' ) ? array(
						'@type'    => 'NutritionInformation',
						'calories' => $g( 'calories' ),
					) : '',
					'recipeIngredient'   => $lines( 'ingredients' ),
					'recipeInstructions' => $instr,
					'author'             => array( '@id' => trailingslashit( home_url() ) . '#/schema/person/' . (int) $post->post_author ),
					'datePublished'      => get_post_time( 'c', true, $post ),
				);
				break;

			case 'Event':
				$node += array(
					'name'        => $g( 'name' ) ? $g( 'name' ) : get_the_title( $post ),
					'description' => $g( 'description' ),
					'startDate'   => $g( 'start' ),
					'endDate'     => $g( 'end' ),
					'location'    => $g( 'location_name' ) ? array(
						'@type'   => 'Place',
						'name'    => $g( 'location_name' ),
						'address' => $g( 'location_address' ),
					) : '',
					'offers'      => '' !== $g( 'price' ) ? array(
						'@type'         => 'Offer',
						'price'         => $g( 'price' ),
						'priceCurrency' => $g( 'currency' ),
						'url'           => $g( 'url' ),
					) : '',
				);
				break;

			case 'Product':
				$avail = $g( 'availability' );
				$node += array(
					'name'            => $g( 'name' ) ? $g( 'name' ) : get_the_title( $post ),
					'description'     => $g( 'description' ),
					'image'           => $g( 'image' ),
					'sku'             => $g( 'sku' ),
					'mpn'             => $g( 'mpn' ),
					'gtin'            => $g( 'gtin' ),
					'brand'           => $g( 'brand' ) ? array(
						'@type' => 'Brand',
						'name'  => $g( 'brand' ),
					) : '',
					'offers'          => '' !== $g( 'price' ) ? array(
						'@type'         => 'Offer',
						'price'         => $g( 'price' ),
						'priceCurrency' => $g( 'currency' ),
						'availability'  => $avail ? 'https://schema.org/' . preg_replace( '/[^A-Za-z]/', '', $avail ) : '',
						'url'           => $url,
					) : '',
					'aggregateRating' => $rating( $g( 'rating_value' ), $g( 'rating_count' ) ),
				);
				break;

			case 'Course':
				$node += array(
					'name'        => $g( 'name' ) ? $g( 'name' ) : get_the_title( $post ),
					'description' => $g( 'description' ),
					'provider'    => $g( 'provider_name' ) ? array(
						'@type'  => 'Organization',
						'name'   => $g( 'provider_name' ),
						'sameAs' => $g( 'provider_url' ),
					) : '',
				);
				break;

			case 'JobPosting':
				$node += array(
					'title'              => $g( 'title' ) ? $g( 'title' ) : get_the_title( $post ),
					'description'        => $g( 'description' ),
					'datePosted'         => $g( 'date_posted' ),
					'validThrough'       => $g( 'valid_through' ),
					'employmentType'     => $g( 'employment_type' ),
					'hiringOrganization' => $g( 'org_name' ) ? array(
						'@type'  => 'Organization',
						'name'   => $g( 'org_name' ),
						'sameAs' => $g( 'org_url' ),
					) : '',
					'jobLocation'        => $g( 'city' ) ? array(
						'@type'   => 'Place',
						'address' => array(
							'@type'           => 'PostalAddress',
							'addressLocality' => $g( 'city' ),
							'addressRegion'   => $g( 'region' ),
							'addressCountry'  => $g( 'country' ),
						),
					) : '',
					'baseSalary'         => $g( 'salary_min' ) ? array(
						'@type'    => 'MonetaryAmount',
						'currency' => $g( 'salary_currency' ),
						'value'    => array(
							'@type'    => 'QuantitativeValue',
							'minValue' => $g( 'salary_min' ),
							'maxValue' => $g( 'salary_max' ),
							'unitText' => $g( 'salary_unit' ),
						),
					) : '',
				);
				break;

			case 'SoftwareApplication':
				$node += array(
					'name'                => $g( 'name' ) ? $g( 'name' ) : get_the_title( $post ),
					'operatingSystem'     => $g( 'os' ),
					'applicationCategory' => $g( 'category' ),
					'offers'              => '' !== $g( 'price' ) ? array(
						'@type'         => 'Offer',
						'price'         => $g( 'price' ),
						'priceCurrency' => $g( 'currency' ),
					) : '',
					'aggregateRating'     => $rating( $g( 'rating_value' ), $g( 'rating_count' ) ),
				);
				break;

			case 'Service':
				$node += array(
					'name'        => $g( 'name' ) ? $g( 'name' ) : get_the_title( $post ),
					'description' => $g( 'description' ),
					'serviceType' => $g( 'service_type' ),
					'areaServed'  => $g( 'area_served' ),
					'provider'    => $g( 'provider_name' ) ? array(
						'@type' => 'Organization',
						'name'  => $g( 'provider_name' ),
					) : array( '@id' => trailingslashit( home_url() ) . '#organization' ),
				);
				break;

			case 'Review':
				$node += array(
					'itemReviewed'  => array(
						'@type' => $g( 'item_type' ) ? preg_replace( '/[^A-Za-z]/', '', $g( 'item_type' ) ) : 'Thing',
						'name'  => $g( 'item_name' ),
					),
					'reviewRating'  => $g( 'rating_value' ) ? array(
						'@type'       => 'Rating',
						'ratingValue' => $g( 'rating_value' ),
						'bestRating'  => $g( 'best_rating' ) ? $g( 'best_rating' ) : '5',
					) : '',
					'author'        => array(
						'@type' => 'Person',
						'name'  => $g( 'author' ) ? $g( 'author' ) : get_the_author_meta( 'display_name', $post->post_author ),
					),
					'reviewBody'    => $g( 'body' ),
					'datePublished' => get_post_time( 'c', true, $post ),
				);
				break;

			case 'Book':
				$node += array(
					'name'      => $g( 'name' ) ? $g( 'name' ) : get_the_title( $post ),
					'author'    => $g( 'author' ) ? array(
						'@type' => 'Person',
						'name'  => $g( 'author' ),
					) : '',
					'isbn'      => $g( 'isbn' ),
					'publisher' => $g( 'publisher' ) ? array(
						'@type' => 'Organization',
						'name'  => $g( 'publisher' ),
					) : '',
				);
				break;

			case 'VideoObject':
				$node += array(
					'name'         => $g( 'name' ) ? $g( 'name' ) : get_the_title( $post ),
					'description'  => $g( 'description' ) ? $g( 'description' ) : ULTSEO_Titles::instance()->auto_excerpt( $post ),
					'thumbnailUrl' => $g( 'thumbnail' ),
					'uploadDate'   => $g( 'upload_date' ) ? $g( 'upload_date' ) : get_post_time( 'c', true, $post ),
					'duration'     => $g( 'duration' ),
					'contentUrl'   => $g( 'content_url' ),
					'embedUrl'     => $g( 'embed_url' ),
				);
				break;

			case 'Person':
				$node += array(
					'name'     => $g( 'name' ) ? $g( 'name' ) : get_the_title( $post ),
					'jobTitle' => $g( 'job_title' ),
					'image'    => $g( 'image' ),
					'sameAs'   => $lines( 'same_as' ),
				);
				break;

			default:
				return array();
		}
		return $node;
	}

	/**
	 * Decode user-supplied custom JSON-LD into nodes.
	 *
	 * @param string $json JSON.
	 * @return array
	 */
	private function custom_nodes( $json ) {
		$data = json_decode( (string) $json, true );
		if ( ! is_array( $data ) ) {
			return array();
		}
		if ( isset( $data['@graph'] ) && is_array( $data['@graph'] ) ) {
			$data = $data['@graph'];
		} elseif ( isset( $data['@type'] ) ) {
			$data = array( $data );
		}
		$out = array();
		foreach ( array_slice( $data, 0, 5 ) as $node ) {
			if ( is_array( $node ) && isset( $node['@type'] ) ) {
				unset( $node['@context'] );
				$out[] = $node;
			}
		}
		return $out;
	}
}
