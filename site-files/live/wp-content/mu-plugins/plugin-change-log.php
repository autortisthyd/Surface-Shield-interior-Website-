<?php
/**
 * Plugin Name: Plugin change log
 * Description: Writes one line to a private log (outside the website folder) each time a plugin is switched on or off: who, from where, and the PHP call path. Added by SEO Autopilot to find out what switched a plugin off on 2026-11-12.
 */
foreach ( array( 'activated_plugin', 'deactivated_plugin' ) as $seo_watch_hook ) {
	add_action( $seo_watch_hook, static function ( $plugin ) {
		$ctx = defined( 'WP_CLI' ) && WP_CLI ? 'wp-cli' : ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ? 'cron' : ( defined( 'REST_REQUEST' ) && REST_REQUEST ? 'rest' : ( is_admin() ? 'admin' : 'front' ) ) );
		$user = function_exists( 'wp_get_current_user' ) ? wp_get_current_user() : null;
		$line = implode( ' | ', array(
			gmdate( 'c' ),
			parse_url( home_url(), PHP_URL_HOST ),
			current_action(),
			$plugin,
			'user=' . ( $user && $user->ID ? $user->user_login : 'none' ),
			'ctx=' . $ctx,
			'uri=' . ( isset( $_SERVER['REQUEST_URI'] ) ? substr( $_SERVER['REQUEST_URI'], 0, 120 ) : '' ),
			'ip=' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' ),
			'ua=' . ( isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( $_SERVER['HTTP_USER_AGENT'], 0, 60 ) : '' ),
			'via=' . implode( '>', (array) wp_debug_backtrace_summary( null, 3, false ) ),
		) ) . "\n";
		$home = dirname( rtrim( ABSPATH, '/' ), 3 );
		if ( false === @file_put_contents( $home . '/.plugin-watch.log', $line, FILE_APPEND ) ) {
			@file_put_contents( WP_CONTENT_DIR . '/.plugin-watch.log', $line, FILE_APPEND );
		}
	}, 10, 1 );
}
