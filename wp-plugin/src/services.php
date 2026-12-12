<?php
/**
 * Service pages: /services/ (hub) and /services/<slug>/ (one page per service).
 * Content lives in services/<slug>.txt: a JSON header, "===", the HTML body, "===", then FAQ lines (Q: / A:).
 * Pages use the blog shell (blog.html) and its CSS.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function onup_services_all() {
	static $all = null;
	if ( null !== $all ) { return $all; }
	$all = array();
	foreach ( glob( __DIR__ . '/services/*.txt' ) as $file ) {
		$parts = preg_split( '/^===\s*$/m', file_get_contents( $file ) );
		$meta  = json_decode( trim( $parts[0] ), true );
		if ( ! is_array( $meta ) ) { continue; }
		$faq = array();
		if ( isset( $parts[2] ) && preg_match_all( '/^Q:\s*(.+?)\s*\nA:\s*(.+?)\s*(?=\nQ:|\z)/ms', trim( $parts[2] ), $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $qa ) { $faq[] = array( trim( $qa[1] ), trim( preg_replace( '/\s+/', ' ', $qa[2] ) ) ); }
		}
		$slug          = basename( $file, '.txt' );
		$meta['slug']  = $slug;
		$meta['body']  = trim( $parts[1] ?? '' );
		$meta['faq']   = $faq;
		$all[ $slug ]  = $meta;
	}
	uasort( $all, function ( $a, $b ) { return ( $a['order'] ?? 99 ) <=> ( $b['order'] ?? 99 ); } );
	return $all;
}

function onup_services_url( $slug = '' ) { return home_url( '/services/' . ( '' !== $slug ? $slug . '/' : '' ) ); }

function onup_services_reviews() {
	static $r = null;
	if ( null === $r ) { $r = json_decode( (string) file_get_contents( __DIR__ . '/services/reviews.json' ), true ) ?: array(); }
	return $r;
}

// Requests for /services/ and /services/<slug>/.
add_action( 'parse_request', function () {
	$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
	$path = strtolower( trim( (string) parse_url( $uri, PHP_URL_PATH ), '/' ) );
	if ( 'services' !== $path && 0 !== strpos( $path, 'services/' ) ) { return; }
	$slug = trim( substr( $path, 8 ), '/' );
	$all  = onup_services_all();
	if ( '' !== $slug && ! isset( $all[ $slug ] ) ) { return; } // WordPress shows its 404.
	$want = onup_services_url( $slug );
	$host = strtolower( preg_replace( '/:\d+$/', '', (string) ( $_SERVER['HTTP_HOST'] ?? '' ) ) );
	if ( (string) wp_parse_url( $want, PHP_URL_PATH ) !== (string) parse_url( $uri, PHP_URL_PATH ) || strtolower( (string) wp_parse_url( $want, PHP_URL_HOST ) ) !== $host ) {
		$q = (string) parse_url( $uri, PHP_URL_QUERY );
		wp_redirect( $want . ( '' !== $q ? '?' . $q : '' ), 301 );
		exit;
	}
	$GLOBALS['onup_nav_services'] = true;
	'' === $slug ? onup_services_hub() : onup_services_page( $all[ $slug ] );
}, 0 );

function onup_services_person_ld() {
	$ld = onup_blog_ld_site();
		$ld[0]['knowsAbout'] = array( 'WordPress', 'WooCommerce', 'Elementor', 'Shopify', 'Webflow', 'Wix', 'React', 'Next.js', 'Laravel', 'PHP', 'Node.js', 'Python', 'React Native', 'Flutter', 'AI integration', 'OpenAI API', 'Claude API', 'AI chatbots', 'Supabase', 'Lovable', 'Bolt', 'Cursor', 'Website speed optimization' );
	$ld[0]['address']    = array( '@type' => 'PostalAddress', 'addressLocality' => 'Dhaka', 'addressCountry' => 'BD' );
	return $ld;
}

function onup_services_card( $s, $tag = 'h2' ) {
	return '<li class="sv-card"><' . $tag . '><a href="' . esc_url( onup_services_url( $s['slug'] ) ) . '">' . esc_html( $s['name'] ) . '</a></' . $tag . '><p>' . esc_html( $s['short'] ) . '</p><span class="sv-go" aria-hidden="true"><svg><use href="#arrow"/></svg></span></li>';
}

function onup_services_hub() {
	$v   = onup_portfolio_vals();
	$all = onup_services_all();
	$url = onup_services_url();
	$title = 'Web, App and WordPress Development Services | Onup Roy';
	$desc  = 'Hire Onup Roy, a freelance web and software developer: WordPress, WooCommerce, Shopify, Webflow, React, Laravel, Node.js, Python, AI apps and mobile apps.';
	$items = array();
	foreach ( array_values( $all ) as $i => $s ) {
		$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => onup_services_url( $s['slug'] ), 'name' => $s['name'] );
	}
	$ld = array_merge( array(
		array( '@type' => 'CollectionPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => $title, 'description' => $desc, 'isPartOf' => array( '@id' => home_url( '/#website' ) ), 'about' => array( '@id' => home_url( '/#person' ) ), 'mainEntity' => array( '@type' => 'ItemList', 'itemListElement' => $items ) ),
		onup_blog_crumbs_ld( array( array( 'Home', home_url( '/' ) ), array( 'Services', $url ) ) ),
	), onup_services_person_ld() );
	$head  = onup_blog_head( array( 'title' => $title, 'desc' => $desc, 'url' => $url, 'ld' => $ld ) );
	$cards = '';
	foreach ( $all as $s ) { $cards .= onup_services_card( $s ); }
	$main = '<header class="bl-hero"><h1 class="bl-title">Web, app and WordPress developer for hire.</h1>'
		. '<p class="bl-lede">I am Onup Roy, a freelance developer with 7+ years of client work and 420+ websites built. Pick the service you need, or send a short brief and I will tell you honestly if I am the right fit.</p></header>'
		. '<ul class="sv-grid">' . $cards . '</ul>'
		. onup_services_proof()
		. onup_services_cta( null );
	onup_blog_page( $head, onup_blog_assets( $main ) );
}

// Rating line + up to 3 real Fiverr reviews.
function onup_services_proof( $ids = array() ) {
	$v   = onup_portfolio_vals();
	$all = onup_services_reviews();
	$ids = $ids ?: array_slice( array_keys( $all ), 0, 3 );
	$out = '';
	foreach ( $ids as $id ) {
		if ( empty( $all[ $id ] ) ) { continue; }
		$r    = $all[ $id ];
		$out .= '<figure class="sv-quote"><blockquote>' . esc_html( $r['text'] ) . '</blockquote><figcaption>Fiverr client from ' . esc_html( $r['country'] ) . ', ' . esc_html( $r['year'] ) . '</figcaption></figure>';
	}
	return '<section class="sv-proof" aria-labelledby="sv-proof-h"><h2 id="sv-proof-h">What clients say</h2><p class="sv-rating">' . esc_html( $v['hero_rating'] ) . ' · <a href="' . esc_url( $v['fiverr'] ) . '" target="_blank" rel="noopener">Read all reviews on Fiverr</a></p>'
		. ( $out ? '<div class="sv-quotes">' . $out . '</div>' : '' ) . '</section>';
}

function onup_services_page( $s ) {
	$all   = onup_services_all();
	$url   = onup_services_url( $s['slug'] );
	$crumb = array( array( 'Home', home_url( '/' ) ), array( 'Services', onup_services_url() ), array( $s['name'], $url ) );

	// FAQ block.
	$faq_html = ''; $faq_ld = array();
	if ( $s['faq'] ) {
		$faq_html = '<section class="sv-faq" aria-labelledby="faq"><h2 id="faq">Questions clients ask</h2>';
		foreach ( $s['faq'] as $qa ) {
			$faq_html .= '<details><summary>' . esc_html( $qa[0] ) . '<i aria-hidden="true"></i></summary><p>' . wp_kses_post( $qa[1] ) . '</p></details>';
			$faq_ld[]  = array( '@type' => 'Question', 'name' => $qa[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $qa[1] ) ) );
		}
		$faq_html .= '</section>';
	}

	// Related guides from the blog (only published posts).
	$posts = '';
	foreach ( (array) ( $s['posts'] ?? array() ) as $ps ) {
		$p = get_page_by_path( $ps, OBJECT, 'post' );
		if ( $p && 'publish' === $p->post_status ) { $posts .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>'; }
	}
	$posts = $posts ? '<section class="sv-more" aria-labelledby="sv-guides"><h2 id="sv-guides">Guides from my blog</h2><ul>' . $posts . '</ul></section>' : '';

	// Other services.
	$rel = '';
	foreach ( (array) ( $s['related'] ?? array() ) as $r ) {
		if ( isset( $all[ $r ] ) ) { $rel .= onup_services_card( $all[ $r ], 'h3' ); }
	}
	$rel = $rel ? '<section class="ps-rel" aria-labelledby="sv-rel"><h2 id="sv-rel">Related services</h2><ul class="sv-grid">' . $rel . '</ul><p class="sv-all"><a href="' . esc_url( onup_services_url() ) . '">See all services</a></p></section>' : '';

	$service = array(
		'@type' => 'Service', '@id' => $url . '#service', 'name' => $s['name'], 'serviceType' => $s['type'] ?? $s['name'], 'description' => $s['desc'], 'url' => $url,
		'provider' => array( '@id' => home_url( '/#person' ) ),
		'areaServed' => ! empty( $s['area'] ) ? array( '@type' => 'Country', 'name' => $s['area'] ) : 'Worldwide',
		'availableChannel' => array( '@type' => 'ServiceChannel', 'serviceUrl' => home_url( '/contact/' ) ),
	);
	$page = array( '@type' => 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => $s['title'], 'description' => $s['desc'], 'isPartOf' => array( '@id' => home_url( '/#website' ) ), 'about' => array( '@id' => $url . '#service' ), 'inLanguage' => 'en' );
	$ld   = array( $page, $service, onup_blog_crumbs_ld( $crumb ) );
	if ( $faq_ld ) { $ld[] = array( '@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $faq_ld ); }
	$ld   = array_merge( $ld, onup_services_person_ld() );
	$head = onup_blog_head( array( 'title' => $s['title'], 'desc' => $s['desc'], 'url' => $url, 'ld' => $ld ) );

	$main = '<article><header class="ps">'
		. '<nav class="ps-crumbs" aria-label="Breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a><span aria-hidden="true">/</span><a href="' . esc_url( onup_services_url() ) . '">Services</a><span aria-hidden="true">/</span><span aria-current="page">' . esc_html( $s['name'] ) . '</span></nav>'
		. '<h1 class="ps-title">' . esc_html( $s['h1'] ) . '</h1>'
		. '<p class="ps-lede">' . esc_html( $s['lede'] ) . '</p>'
		. '<p class="sv-hero-cta"><a class="btn btn-dark" href="' . esc_url( home_url( '/book-a-call/' ) ) . '">Book a free call <span class="arr"><svg><use href="#arrow"/></svg></span></a><a class="sv-link" href="' . esc_url( home_url( '/contact/' ) ) . '">Send a brief</a></p>'
		. '</header>'
		. '<div class="ps-body"><div class="prose">' . $s['body'] . '</div>'
		. onup_services_proof( (array) ( $s['reviews'] ?? array() ) )
		. $faq_html . $posts . '</div></article>'
		. onup_services_cta( $s ) . $rel;
	onup_blog_page( $head, onup_blog_assets( $main ) );
}

// End-of-page call to action for service pages.
function onup_services_cta( $s ) {
	$h = $s ? 'Tell me about your ' . ( $s['cta_noun'] ?? 'project' ) . '.' : 'Not sure which service you need?';
	$p = 'Book a free 30-minute call or send a short brief. You get an honest answer, a fixed quote and a timeline, usually within 24 hours on working days.';
	return '<aside class="ps-cta"><svg class="ps-cta-logo" viewBox="0 0 1132 1132" aria-hidden="true"><use href="#logo"/></svg>'
		. '<p class="ps-cta-h">' . esc_html( $h ) . '</p><p>' . esc_html( $p ) . '</p>'
		. '<p class="sv-cta-btns"><a class="btn btn-dark" href="' . esc_url( home_url( '/book-a-call/' ) ) . '">Book a free call <span class="arr"><svg><use href="#arrow"/></svg></span></a>'
		. '<a class="sv-cta-alt" href="' . esc_url( home_url( '/contact/' ) ) . '">Send a brief</a></p></aside>';
}

// Sitemap entries for the service pages.
function onup_services_sitemap_urls() {
	$mod = gmdate( 'Y-m-d', (int) max( array_map( 'filemtime', glob( __DIR__ . '/services/*.txt' ) ) ) );
	$out = '  <url><loc>' . esc_url( onup_services_url() ) . '</loc><lastmod>' . $mod . "</lastmod></url>\n";
	foreach ( onup_services_all() as $s ) {
		$out .= '  <url><loc>' . esc_url( onup_services_url( $s['slug'] ) ) . '</loc><lastmod>' . gmdate( 'Y-m-d', (int) filemtime( __DIR__ . '/services/' . $s['slug'] . '.txt' ) ) . "</lastmod></url>\n";
	}
	return $out;
}
