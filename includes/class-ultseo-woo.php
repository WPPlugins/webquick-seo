<?php
/**
 * WooCommerce SEO: product identifiers, Product schema, utility page robots.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce integration.
 */
class ULTSEO_Woo {

	/**
	 * Hook in.
	 */
	public function __construct() {
		if ( ULTSEO_Options::on( 'woo_fields' ) ) {
			add_action( 'woocommerce_product_options_general_product_data', array( $this, 'fields' ) );
			add_action( 'woocommerce_process_product_meta', array( $this, 'save' ) );
		}
		if ( ULTSEO_Options::on( 'woo_product_schema' ) ) {
			add_filter( 'ultseo_schema_graph', array( $this, 'schema' ), 15, 3 );
		}
		if ( ULTSEO_Options::on( 'woo_noindex_utility' ) ) {
			add_filter( 'ultseo_robots', array( $this, 'robots' ) );
		}
		add_filter( 'ultseo_og_type', array( $this, 'og_type' ) );
	}

	/**
	 * Product data fields.
	 */
	public function fields() {
		echo '<div class="options_group">';
		woocommerce_wp_text_input(
			array(
				'id'          => '_ultseo_gtin',
				'label'       => __( 'GTIN / EAN / UPC', 'webquick-seo' ),
				'desc_tip'    => true,
				'description' => __( 'Global Trade Item Number used in Product structured data.', 'webquick-seo' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => '_ultseo_mpn',
				'label' => __( 'MPN', 'webquick-seo' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => '_ultseo_brand',
				'label' => __( 'Brand', 'webquick-seo' ),
			)
		);
		echo '</div>';
	}

	/**
	 * Save product fields (WooCommerce verifies the nonce and capability before this action).
	 *
	 * @param int $post_id Product ID.
	 */
	public function save( $post_id ) {
		foreach ( array( '_ultseo_gtin', '_ultseo_mpn', '_ultseo_brand' ) as $key ) {
			$val = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce.
			if ( '' === $val ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $val );
			}
		}
	}

	/**
	 * Use the "product" Open Graph type.
	 *
	 * @param string $type Type.
	 * @return string
	 */
	public function og_type( $type ) {
		return $type;
	}

	/**
	 * Noindex cart, checkout and account pages.
	 *
	 * @param array $r Directives.
	 * @return array
	 */
	public function robots( $r ) {
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			$r['noindex'] = true;
		}
		return $r;
	}

	/**
	 * Add Product schema on single product pages.
	 *
	 * @param array  $graph Graph.
	 * @param array  $ctx   Context.
	 * @param string $url   URL.
	 * @return array
	 */
	public function schema( $graph, $ctx, $url ) {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return $graph;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product ) {
			return $graph;
		}
		$id    = $product->get_id();
		$brand = get_post_meta( $id, '_ultseo_brand', true );
		$image = wp_get_attachment_image_url( $product->get_image_id(), 'full' );

		$offers = array();
		if ( $product->is_type( 'variable' ) && method_exists( $product, 'get_variation_price' ) ) {
			$offers = array(
				'@type'         => 'AggregateOffer',
				'lowPrice'      => wc_format_decimal( $product->get_variation_price( 'min' ), wc_get_price_decimals() ),
				'highPrice'     => wc_format_decimal( $product->get_variation_price( 'max' ), wc_get_price_decimals() ),
				'priceCurrency' => get_woocommerce_currency(),
				'offerCount'    => count( $product->get_children() ),
			);
		} elseif ( '' !== $product->get_price() ) {
			$offers = array(
				'@type'         => 'Offer',
				'url'           => $url,
				'price'         => wc_format_decimal( $product->get_price(), wc_get_price_decimals() ),
				'priceCurrency' => get_woocommerce_currency(),
				'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
			);
			if ( $product->get_date_on_sale_to() ) {
				$offers['priceValidUntil'] = $product->get_date_on_sale_to()->date( 'Y-m-d' );
			}
		}

		$node = array(
			'@type'            => 'Product',
			'@id'              => $url . '#product',
			'name'             => $product->get_name(),
			'url'              => $url,
			'description'      => wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_description() ),
			'image'            => $image,
			'sku'              => $product->get_sku(),
			'mpn'              => get_post_meta( $id, '_ultseo_mpn', true ),
			'gtin'             => get_post_meta( $id, '_ultseo_gtin', true ),
			'brand'            => $brand ? array(
				'@type' => 'Brand',
				'name'  => $brand,
			) : '',
			'offers'           => $offers,
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		);
		if ( $product->get_review_count() > 0 ) {
			$node['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $product->get_average_rating(),
				'reviewCount' => $product->get_review_count(),
			);
		}
		$graph[] = $node;
		return $graph;
	}
}
