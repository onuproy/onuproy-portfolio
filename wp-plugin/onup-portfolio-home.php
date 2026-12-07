<?php
/**
 * Plugin Name: Onup Portfolio Home
 * Description: Serves the static portfolio page on the front page of onuproy.dev. Deactivate to get the normal WordPress front page back.
 * Version: 1.1.0
 * Author: Onup Roy
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Front page: print the static portfolio and stop WordPress output.
add_action( 'template_redirect', function () {
	if ( is_admin() || ! ( is_front_page() || is_home() ) || is_paged() ) { return; }
	$file = __DIR__ . '/index.html';
	if ( ! is_readable( $file ) ) { return; }
	$html = file_get_contents( $file );
	$html = str_replace( '%%ASSETS%%', plugins_url( 'assets/', __FILE__ ), $html );
	status_header( 200 );
	header( 'Content-Type: text/html; charset=utf-8' );
	echo $html; // phpcs:ignore -- static, trusted file shipped with the plugin.
	exit;
}, 0 );

// Our own one-URL sitemap at /sitemap.xml instead of the WordPress one.
add_filter( 'wp_sitemaps_enabled', '__return_false' );
add_action( 'parse_request', function () {
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( 'sitemap.xml' !== $path ) { return; }
	header( 'Content-Type: application/xml; charset=utf-8' );
	readfile( __DIR__ . '/sitemap.xml' );
	exit;
}, 0 );
add_filter( 'redirect_canonical', function ( $url ) {
	return ( false !== strpos( $_SERVER['REQUEST_URI'] ?? '', 'sitemap.xml' ) ) ? false : $url;
} );

// robots.txt: point crawlers to the sitemap.
add_filter( 'robots_txt', function ( $out ) {
	return rtrim( $out ) . "\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
}, 99 );

// Google Search Console HTML-file verification: answer /googleXXXX.html.
add_action( 'parse_request', function () {
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( ! preg_match( '/^google[0-9a-f]{8,32}\.html$/', $path ) ) { return; }
	header( 'Content-Type: text/html; charset=utf-8' );
	echo 'google-site-verification: ' . $path;
	exit;
}, 0 );

// Keep leftover WordPress pages (archives, author, search) out of Google.
add_filter( 'wp_robots', function ( $robots ) {
	if ( ! is_front_page() && ! is_home() ) { $robots['noindex'] = true; $robots['follow'] = true; }
	return $robots;
} );
