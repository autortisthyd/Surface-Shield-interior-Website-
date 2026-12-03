<?php
/**
 * Plugin Name: Keep the Uncategorized archive out of Google
 * Description: noindex on /category/uncategorized/ and removal from the All in One SEO sitemap (a noindex page must not be listed there). Added by CS-2026-11-17-01 and -03.
 */
add_filter( 'aioseo_robots_meta', static function ( $attributes ) {
	if ( is_category( 'uncategorized' ) ) {
		$attributes['noindex'] = 'noindex';
	}
	return $attributes;
} );

add_filter( 'aioseo_sitemap_terms', static function ( $entries ) {
	return array_values( array_filter( (array) $entries, static function ( $entry ) {
		return empty( $entry['loc'] ) || false === strpos( $entry['loc'], '/category/uncategorized/' );
	} ) );
} );
