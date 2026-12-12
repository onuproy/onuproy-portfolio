<?php
/**
 * Plugin Name: Onup Portfolio Home
 * Description: Serves the portfolio on the front page of onuproy.dev. Text, projects, numbers and links are editable with ACF on the front page (Pages > Home). Keep active: it also serves the Search Console verification file.
 * Version: 3.3.2
 * Author: Onup Roy
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Render a template (front page or /book-a-call/) with ACF values from the front page (defaults = current content).
// ACF values from the front page (empty field = default from fields.json).
function onup_portfolio_vals() {
	static $vals = null;
	if ( null !== $vals ) { return $vals; }
	$fields = json_decode( file_get_contents( __DIR__ . '/fields.json' ), true );
	$pid    = (int) get_option( 'page_on_front' );
	$vals   = array();
	foreach ( $fields as $key => $f ) {
		$v = ( $pid && function_exists( 'get_field' ) ) ? get_field( 'onup_' . $key, $pid ) : null;
		if ( is_array( $v ) ) { $v = $v['url'] ?? ''; }
		$v = is_scalar( $v ) ? trim( (string) $v ) : '';
		$vals[ $key ] = ( '' === $v ) ? (string) $f['default'] : $v;
	}
	return $vals;
}

function onup_portfolio_render( $file = 'template.html' ) {
	$tpl  = file_get_contents( __DIR__ . '/' . $file );
	$vals = onup_portfolio_vals();
	// "Blog" links in the nav and footer show once the first post is live.
	$tpl  = str_replace( '<!--blognav-->', onup_blog_count() ? '<a href="/blog/">Blog</a>' : '', $tpl );
	$html = preg_replace_callback( '/\{\{(\w+)(?::(\w+))?\}\}/', function ( $m ) use ( $vals ) {
		$v = $vals[ $m[1] ] ?? '';
		// check_<name> / radio_<name>: one selectable chip per non-empty line (contact form).
		if ( preg_match( '/^(check|radio)_(\w+)$/', $m[2] ?? '', $c ) ) {
			$out = '';
			foreach ( preg_split( '/\r\n|\r|\n/', $v ) as $line ) {
				$line = trim( $line );
				if ( '' === $line ) { continue; }
				$name = 'check' === $c[1] ? $c[2] . '[]' : $c[2];
				$out .= '<label class="ct-chip' . ( 'check' === $c[1] ? ' ck' : '' ) . '"><input type="' . ( 'check' === $c[1] ? 'checkbox' : 'radio' ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $line ) . '"><span>' . esc_html( $line ) . '</span></label>';
			}
			return $out;
		}
		switch ( $m[2] ?? '' ) {
			case 'attr':     return esc_attr( $v );
			case 'url':      return ( 0 === strpos( $v, '%%ASSETS%%' ) ) ? $v : esc_url( $v );
			case 'host':     return esc_html( preg_replace( '/^www\./', '', (string) wp_parse_url( $v, PHP_URL_HOST ) ) );
			case 'json':     return substr( wp_json_encode( $v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), 1, -1 );
			case 'jsonmail': return substr( wp_json_encode( 'mailto:' . $v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), 1, -1 );
			case 'digits':   return preg_replace( '/\D+/', '', $v );
			case 'urlenc':   return esc_attr( rawurlencode( $v ) );
			case 'lines':    // One <li> per non-empty line.
				$out = '';
				foreach ( preg_split( '/\r\n|\r|\n/', $v ) as $line ) {
					$line = trim( $line );
					if ( '' !== $line ) { $out .= '<li>' . esc_html( $line ) . '</li>'; }
				}
				return $out;
			default:         return esc_html( $v );
		}
	}, $tpl );
	return str_replace( array( '%%ASSETS%%', '%%REST%%' ), array( plugins_url( 'assets/', __FILE__ ), esc_url( rest_url( 'onup/v1/contact' ) ) ), $html );
}

add_action( 'template_redirect', function () {
	if ( is_admin() ) { return; }
	// No blog here: send every RSS feed (old /feed/, /hello-world/feed/ ...) to the home page.
	if ( is_feed() ) { wp_safe_redirect( home_url( '/' ), 301 ); exit; }
	if ( ! ( is_front_page() || is_home() ) || is_paged() ) { return; }
	// We exit before WordPress' own redirect_canonical runs, so do its job for the front page:
	// www.onuproy.dev/... and /home/ go 301 to https://onuproy.dev/ (query string kept).
	if ( ! is_preview() && ! is_customize_preview() ) {
		$home = wp_parse_url( home_url( '/' ) );
		$host = strtolower( preg_replace( '/:\d+$/', '', (string) ( $_SERVER['HTTP_HOST'] ?? '' ) ) );
		$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '/' );
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		if ( $host !== strtolower( $home['host'] ) || ( $home['path'] ?? '/' ) !== $path ) {
			$q = (string) wp_parse_url( $uri, PHP_URL_QUERY );
			wp_redirect( home_url( '/' ) . ( '' !== $q ? '?' . $q : '' ), 301 );
			exit;
		}
	}
	status_header( 200 );
	header( 'Content-Type: text/html; charset=utf-8' );
	echo onup_portfolio_render(); // phpcs:ignore -- template escapes every value above.
	exit;
}, 0 );

// ACF fields on the front page (free ACF is enough). Empty field = current content.
add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) { return; }
	$fields = json_decode( file_get_contents( __DIR__ . '/fields.json' ), true );
	$out = array(); $tab = null;
	foreach ( $fields as $key => $f ) {
		if ( $f['tab'] !== $tab ) {
			$tab   = $f['tab'];
			$out[] = array( 'key' => 'field_onup_tab_' . sanitize_key( $tab ), 'label' => $tab, 'name' => '', 'type' => 'tab', 'placement' => 'top' );
		}
		$def = array( 'key' => 'field_onup_' . $key, 'label' => $f['label'], 'name' => 'onup_' . $key, 'type' => $f['type'] );
		if ( 'image' === $f['type'] ) {
			$def['return_format'] = 'url'; $def['preview_size'] = 'medium';
		} else {
			$def['default_value'] = $f['default'];
		}
		if ( 'textarea' === $f['type'] ) { $def['rows'] = 3; $def['new_lines'] = ''; }
		$out[] = $def;
	}
	acf_add_local_field_group( array(
		'key'      => 'group_onup_portfolio',
		'title'    => 'Portfolio content',
		'fields'   => $out,
		'location' => array( array( array( 'param' => 'page_type', 'operator' => '==', 'value' => 'front_page' ) ) ),
		'position' => 'acf_after_title',
		'style'    => 'default',
		'hide_on_screen' => array( 'the_content' ),
	) );
} );

// Extra pages served by the plugin (no WP page needed; text is in the "Book a call" and "Contact page" tabs on Pages > Home).
add_action( 'parse_request', function () {
	$pages = array( 'book-a-call' => 'book.html', 'contact' => 'contact.html' );
	$path  = strtolower( trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ) );
	if ( ! isset( $pages[ $path ] ) ) { return; }
	$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
	$want = home_url( '/' . $path . '/' );
	$host = strtolower( preg_replace( '/:\d+$/', '', (string) ( $_SERVER['HTTP_HOST'] ?? '' ) ) );
	// One URL only: https://onuproy.dev/<page>/ (adds the slash, drops www, keeps the query string).
	if ( '/' . $path . '/' !== (string) parse_url( $uri, PHP_URL_PATH ) || strtolower( (string) wp_parse_url( $want, PHP_URL_HOST ) ) !== $host ) {
		$q = (string) parse_url( $uri, PHP_URL_QUERY );
		wp_redirect( $want . ( '' !== $q ? '?' . $q : '' ), 301 );
		exit;
	}
	status_header( 200 );
	header( 'Content-Type: text/html; charset=utf-8' );
	echo onup_portfolio_render( $pages[ $path ] ); // phpcs:ignore -- template escapes every value.
	exit;
}, 0 );

// Contact form: messages, mail and admin screens.
require_once __DIR__ . '/contact-form.php';

// SEO score column for posts and pages (admin only).
require_once __DIR__ . '/seo-score.php';

// Blog at /blog/ (index, topics, posts, RSS, SEO fields).
require_once __DIR__ . '/blog.php';

// Service pages at /services/ and /services/<slug>/.
require_once __DIR__ . '/services.php';

// /llms.txt: a plain summary of who Onup is and what each page covers, for AI assistants.
add_action( 'parse_request', function () {
	if ( 'llms.txt' !== trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ) ) { return; }
	header( 'Content-Type: text/plain; charset=utf-8' );
	$v   = onup_portfolio_vals();
	$out = "# Onup Roy\n\n> Onup Roy (Onup Chandra Roy, also known as Onup Chandra Barmon) is a senior full-stack developer based in Dhaka, Bangladesh, working with clients worldwide since 2018. He builds and fixes WordPress, WooCommerce, Shopify and Webflow sites, React and Next.js front ends, Laravel, Node.js and Python back ends, React Native and Flutter mobile apps, and AI features (OpenAI and Claude APIs, chatbots, AI search). He also fixes apps built with AI tools like Lovable, Bolt, v0 and Cursor. 7+ years, 420+ websites built, " . $v['hero_rating'] . ". BSc in Computer Science and Engineering.\n\n";
	$out .= "## Main pages\n\n- [Home and portfolio](" . home_url( '/' ) . "): selected work, story and contact\n- [Services](" . onup_services_url() . "): every service with details and FAQ\n- [Book a free call](" . home_url( '/book-a-call/' ) . "): 30-minute video consultation\n- [Contact](" . home_url( '/contact/' ) . "): send a project brief\n- [Blog](" . home_url( '/blog/' ) . "): guides on WordPress, speed, custom development and hiring a developer\n\n## Services\n\n";
	foreach ( onup_services_all() as $s ) { $out .= '- [' . $s['name'] . '](' . onup_services_url( $s['slug'] ) . '): ' . $s['short'] . "\n"; }
	$out .= "\n## Profiles\n\n";
	foreach ( array( 'Fiverr' => 'fiverr', 'LinkedIn' => 'linkedin', 'GitHub' => 'github' ) as $n => $k ) { if ( ! empty( $v[ $k ] ) ) { $out .= "- [$n](" . $v[ $k ] . ")\n"; } }
	echo $out; // phpcs:ignore -- plain text.
	exit;
}, 0 );

// Our own sitemap at /sitemap.xml instead of the WordPress one.
add_filter( 'wp_sitemaps_enabled', '__return_false' );
add_action( 'parse_request', function () {
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( 'sitemap.xml' !== $path ) { return; }
	header( 'Content-Type: application/xml; charset=utf-8' );
	// Static pages from sitemap.xml, then the blog, its topics and every post.
	echo str_replace( '</urlset>', onup_services_sitemap_urls() . onup_blog_sitemap_urls() . '</urlset>', file_get_contents( __DIR__ . '/sitemap.xml' ) ); // phpcs:ignore
	exit;
}, 0 );
add_filter( 'redirect_canonical', function ( $url ) {
	return ( false !== strpos( $_SERVER['REQUEST_URI'] ?? '', 'sitemap.xml' ) ) ? false : $url;
} );

// robots.txt: point crawlers to the sitemap.
add_filter( 'robots_txt', function ( $out ) {
	return rtrim( $out ) . "\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
}, 99 );

// Google Search Console HTML-file verification for onuproy.dev (exact file only).
add_action( 'parse_request', function () {
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( 'google44739dd78815fe28.html' !== $path ) { return; }
	header( 'Content-Type: text/html; charset=utf-8' );
	echo 'google-site-verification: ' . $path;
	exit;
}, 0 );

// Keep leftover WordPress pages (search, etc.) out of Google. Blog posts print their own robots tag; this is a backstop.
add_filter( 'wp_robots', function ( $robots ) {
	if ( ! is_front_page() && ! is_home() && ! ( is_singular( 'post' ) && ! is_preview() ) ) { $robots['noindex'] = true; $robots['follow'] = true; }
	return $robots;
} );

// Classic editor for the front page, so the ACF fields sit right under the title.
add_filter( 'use_block_editor_for_post', function ( $use, $post ) {
	return ( $post && (int) $post->ID === (int) get_option( 'page_on_front' ) ) ? false : $use;
}, 10, 2 );

// Real /favicon.ico in the site root (the server answers .ico files before WordPress runs).
add_action( 'admin_init', function () {
	$dest = ABSPATH . 'favicon.ico';
	$src  = __DIR__ . '/assets/favicon.ico';
	if ( is_readable( $src ) && ( ! file_exists( $dest ) || md5_file( $dest ) !== md5_file( $src ) ) && is_writable( ABSPATH ) ) {
		@copy( $src, $dest );
	}
} );
