<?php
/**
 * Public template functions.
 *
 * @package WebQuickSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Output (or return) breadcrumbs.
 *
 * @param array $args Optional. See ULTSEO_Breadcrumbs::render().
 * @param bool  $echo Echo the markup.
 * @return string
 */
function ultseo_breadcrumbs( $args = array(), $echo = true ) {
	$html = ULTSEO_Breadcrumbs::render( $args );
	if ( $echo ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render().
	}
	return $html;
}

/**
 * Get the SEO title for the current request.
 *
 * @return string
 */
function ultseo_get_title() {
	return ULTSEO_Titles::instance()->get_title();
}

/**
 * Get the meta description for the current request.
 *
 * @return string
 */
function ultseo_get_description() {
	return ULTSEO_Titles::instance()->get_description();
}
