<?php
/**
 * SEO score for posts and pages, like the "SEO Details" column of SEO plugins.
 * The score checks the real page HTML that visitors and Google get (rendered by this plugin),
 * against one checklist. Admin only: nothing here runs on the front end.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Onup_Seo_Capture extends Exception {
	public $html;
	public function __construct( $html ) { parent::__construct( 'capture' ); $this->html = $html; }
}

/** Runs a page renderer and returns its HTML instead of sending it. */
function onup_seo_capture( $fn ) {
	$GLOBALS['onup_seo_capture'] = true;
	$html = '';
	try {
		$out = call_user_func( $fn );
		if ( is_string( $out ) ) { $html = $out; }
	} catch ( Onup_Seo_Capture $e ) {
		$html = $e->html;
	} finally {
		unset( $GLOBALS['onup_seo_capture'] );
	}
	return str_replace( '%%ASSETS%%', plugins_url( 'assets/', __FILE__ ), $html );
}

function onup_seo_has( $hay, $kw ) {
	// Small words are ignored, like Google does: "speed up elementor website" matches "speed up an Elementor website".
	$norm = function ( $s ) {
		$s = ' ' . preg_replace( '/[^a-z0-9]+/', ' ', strtolower( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) ) . ' ';
		return trim( preg_replace( '/\s+/', ' ', preg_replace( '/ (a|an|the|your|my|our|to|of|for|in|on|is|and) /', ' ', preg_replace( '/ (a|an|the|your|my|our|to|of|for|in|on|is|and) /', ' ', $s ) ) ) );
	};
	$kw   = $norm( $kw );
	return '' !== $kw && false !== strpos( ' ' . $norm( $hay ) . ' ', ' ' . $kw . ' ' );
}

/**
 * Checks one rendered page.
 * $o: kw (focus keyword), url (its address), main (CSS class of the content block, or "" for <main>),
 *     min_words (word goal), slug_check (look for the keyword in the URL).
 * Returns score 0-100, the checklist rows, word count and link counts.
 */
function onup_seo_analyze( $html, $o ) {
	$o   = wp_parse_args( $o, array( 'kw' => '', 'url' => home_url( '/' ), 'main' => '', 'min_words' => 300, 'slug_check' => false ) );
	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?>' . $html );
	libxml_clear_errors();
	$x   = new DOMXPath( $doc );
	$one = function ( $q ) use ( $x ) { $n = $x->query( $q ); return $n && $n->length ? $n->item( 0 ) : null; };
	$attr = function ( $q, $a ) use ( $one ) { $n = $one( $q ); return $n ? trim( $n->getAttribute( $a ) ) : ''; };

	$title = ( $t = $one( '//head/title' ) ) ? trim( $t->textContent ) : '';
	$desc  = $attr( '//meta[@name="description"]', 'content' );
	$canon = $attr( '//link[@rel="canonical"]', 'href' );
	$robot = strtolower( $attr( '//meta[@name="robots"]', 'content' ) );
	$og    = $attr( '//meta[@property="og:image"]', 'content' );
	$h1s   = $x->query( '//h1' );
	$h1    = $h1s->length ? trim( $h1s->item( 0 )->textContent ) : '';
	$main  = '' !== $o['main'] ? $one( '//*[contains(concat(" ", normalize-space(@class), " "), " ' . $o['main'] . ' ")]' ) : $one( '//main' );
	if ( ! $main ) { $main = $one( '//body' ); }
	$text  = $main ? trim( preg_replace( '/\s+/', ' ', $main->textContent ) ) : '';
	$words = str_word_count( $text );
	$first = implode( ' ', array_slice( preg_split( '/\s+/', $text ), 0, 100 ) );

	// Headings must not skip a level (h2 → h4).
	$order = true; $last = 1;
	foreach ( $x->query( '//h1|//h2|//h3|//h4|//h5|//h6' ) as $h ) {
		$lv = (int) substr( $h->nodeName, 1 );
		if ( $lv > $last + 1 ) { $order = false; }
		$last = $lv;
	}
	// Images: every <img> needs an alt attribute (alt="" is fine for decoration).
	$imgs = $x->query( '//img' ); $noalt = 0;
	foreach ( $imgs as $i ) { if ( ! $i->hasAttribute( 'alt' ) ) { $noalt++; } }
	// Links inside the content block.
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	$in = 0; $out = 0;
	if ( $main ) {
		foreach ( $x->query( './/a[@href]', $main ) as $a ) {
			$href = trim( $a->getAttribute( 'href' ) );
			if ( '' === $href || '#' === $href[0] || preg_match( '/^(mailto|tel|javascript):/i', $href ) ) { continue; }
			$h = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
			if ( '' === $h || $h === $host || 'www.' . $host === $h ) { $in++; } else { $out++; }
		}
	}
	$kw   = trim( $o['kw'] );
	$tl   = mb_strlen( $title );
	$dl   = mb_strlen( $desc );
	$path = urldecode( (string) wp_parse_url( $o['url'], PHP_URL_PATH ) );
	$rows = array(
		array( 5,  '' !== $kw, 'Focus keyword is set' . ( '' !== $kw ? ' ("' . $kw . '")' : '' ) ),
		array( 10, onup_seo_has( $title, $kw ), 'Keyword in the SEO title' ),
		array( 5,  onup_seo_has( $h1, $kw ), 'Keyword in the H1' ),
		array( 5,  onup_seo_has( $desc, $kw ), 'Keyword in the meta description' ),
		array( 5,  onup_seo_has( $first, $kw ), 'Keyword in the first 100 words' ),
		array( 5,  $o['slug_check'] ? onup_seo_has( str_replace( array( '-', '/' ), ' ', $path ), $kw ) : true, $o['slug_check'] ? 'Keyword in the URL' : 'URL is short and clean' ),
		array( 10, $tl >= 30 && $tl <= 60, 'SEO title is 30 to 60 characters (' . $tl . ')' ),
		array( 10, $dl >= 110 && $dl <= 160, 'Meta description is 110 to 160 characters (' . $dl . ')' ),
		array( 10, 1 === $h1s->length, 'Exactly one H1 (' . $h1s->length . ')' ),
		array( 5,  $order, 'Headings in order (no skipped levels)' ),
		array( 5,  0 === $noalt, 'Every image has alt text' . ( $imgs->length ? ' (' . ( $imgs->length - $noalt ) . ' of ' . $imgs->length . ')' : '' ) ),
		array( 5,  '' !== $canon && untrailingslashit( (string) wp_parse_url( $canon, PHP_URL_PATH ) ) === untrailingslashit( $path ), 'Canonical URL points to this page' ),
		array( 5,  ! preg_match( '/\b(noindex|none)\b/', $robot ), 'Google may index it (robots: ' . ( $robot ?: 'not set' ) . ')' ),
		array( 5,  '' !== $og, 'Share image (og:image) is set' ),
		array( 5,  $words >= $o['min_words'], 'At least ' . number_format( $o['min_words'] ) . ' words (' . number_format( $words ) . ')' ),
		array( 3,  $in >= 1, 'Links to another page on this site (' . $in . ')' ),
		array( 2,  $out >= 1, 'Links to a useful outside source (' . $out . ')' ),
	);
	$score = 0;
	foreach ( $rows as $r ) { if ( $r[1] ) { $score += $r[0]; } }
	return array( 'score' => $score, 'rows' => $rows, 'words' => $words, 'in' => $in, 'out' => $out, 'kw' => $kw );
}

/* ───────── posts ───────── */

/** Score for one post, cached until the post or the plugin changes. */
function onup_seo_post( $post, $fresh = false ) {
	$post = get_post( $post );
	if ( ! $post || 'post' !== $post->post_type ) { return null; }
	$key = md5( $post->post_modified_gmt . '|' . ( defined( 'ONUP_PORTFOLIO_VER' ) ? ONUP_PORTFOLIO_VER : '' ) . '|' . get_option( 'onup_seo_rev', 0 ) );
	$c   = get_post_meta( $post->ID, '_onup_seo', true );
	if ( ! $fresh && is_array( $c ) && ( $c['key'] ?? '' ) === $key ) { return $c; }
	$html = onup_seo_capture( function () use ( $post ) { onup_blog_post( $post ); } );
	$r    = onup_seo_analyze( $html, array(
		'kw' => onup_blog_meta( $post->ID, 'focus_kw' ), 'url' => get_permalink( $post ), 'main' => 'prose', 'min_words' => 1000, 'slug_check' => true,
	) );
	// Drafts are noindex on purpose until they go live: don't count that against them.
	if ( 'publish' !== $post->post_status ) {
		foreach ( $r['rows'] as &$row ) {
			if ( 0 === strpos( $row[2], 'Google may index it' ) || 0 === strpos( $row[2], 'Canonical URL' ) ) { $row[1] = true; $row[2] .= ' (checked when published)'; }
		}
		unset( $row );
		$r['score'] = array_sum( array_map( function ( $row ) { return $row[1] ? $row[0] : 0; }, $r['rows'] ) );
	}
	// Other posts that link here.
	global $wpdb;
	$r['incoming'] = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND ID <> %d AND post_content LIKE %s",
		$post->ID, '%' . $wpdb->esc_like( '/blog/' . $post->post_name . '/' ) . '%'
	) );
	$r['key'] = $key;
	update_post_meta( $post->ID, '_onup_seo', $r );
	return $r;
}

// Any post saved: other posts' "incoming links" counts may change too.
add_action( 'save_post_post', function () { update_option( 'onup_seo_rev', time(), false ); } );

/* ───────── site pages served by the plugin ───────── */

function onup_seo_site_pages() {
	$v = onup_portfolio_vals();
	return array(
		'home'    => array( 'Home', home_url( '/' ), $v['seo_kw'] ?? '', function () { return onup_portfolio_render( 'template.html' ); } ),
		'contact' => array( 'Contact', home_url( '/contact/' ), $v['contact_seo_kw'] ?? '', function () { return onup_portfolio_render( 'contact.html' ); } ),
		'book'    => array( 'Book a call', home_url( '/book-a-call/' ), $v['book_seo_kw'] ?? '', function () { return onup_portfolio_render( 'book.html' ); } ),
		'blog'    => array( 'Blog', onup_blog_url(), $v['blog_seo_kw'] ?? '', function () { if ( onup_blog_count() ) { onup_blog_index( '', 1 ); } return ''; } ),
	);
}

function onup_seo_site_page( $id ) {
	$pages = onup_seo_site_pages();
	if ( ! isset( $pages[ $id ] ) ) { return null; }
	list( , $url, $kw, $fn ) = $pages[ $id ];
	$html = onup_seo_capture( $fn );
	if ( '' === $html ) { return null; }
	return onup_seo_analyze( $html, array( 'kw' => $kw, 'url' => $url ) );
}

/* ───────── admin display ───────── */

function onup_seo_badge( $r ) {
	if ( ! $r ) { return '<span class="onup-seo-b na">N/A</span>'; }
	$cls = $r['score'] >= 80 ? 'ok' : ( $r['score'] >= 50 ? 'mid' : 'bad' );
	return '<span class="onup-seo-b ' . $cls . '">' . (int) $r['score'] . ' / 100</span>';
}

function onup_seo_cell( $r, $incoming = true ) {
	if ( ! $r ) { return onup_seo_badge( null ); }
	$out  = onup_seo_badge( $r );
	$out .= '<div><b>Keyword:</b> ' . ( '' !== $r['kw'] ? esc_html( $r['kw'] ) : '<i>Not set</i>' ) . '</div>';
	$out .= '<div class="onup-seo-l"><b>Links:</b> <span title="Internal links">↪ ' . (int) $r['in'] . '</span> | <span title="External links">↗ ' . (int) $r['out'] . '</span>'
		. ( $incoming && isset( $r['incoming'] ) ? ' | <span title="Other posts linking here">↩ ' . (int) $r['incoming'] . '</span>' : '' ) . '</div>';
	$fails = array_filter( $r['rows'], function ( $row ) { return ! $row[1]; } );
	if ( $fails ) {
		$out .= '<details><summary>' . count( $fails ) . ' to fix</summary><ul>';
		foreach ( $fails as $row ) { $out .= '<li>' . esc_html( $row[2] ) . '</li>'; }
		$out .= '</ul></details>';
	}
	return $out;
}

function onup_seo_css() {
	return '<style>.column-onup_seo{width:210px}.onup-seo-b{display:inline-block;padding:2px 8px;border-radius:4px;font-weight:600;font-size:12px;margin-bottom:4px}'
		. '.onup-seo-b.ok{background:#16a34a;color:#fff}.onup-seo-b.mid{background:#fde68a;color:#713f12}.onup-seo-b.bad{background:#fecaca;color:#7f1d1d}.onup-seo-b.na{background:#dcdcde;color:#50575e}'
		. '.column-onup_seo div{font-size:12px;line-height:1.6}.column-onup_seo details{font-size:12px}.column-onup_seo summary{cursor:pointer;color:#b45309}.column-onup_seo ul{margin:4px 0 0 16px;list-style:disc}'
		. '.onup-seo-site{background:#fff;border:1px solid #c3c4c7;padding:12px 16px;margin:12px 0}.onup-seo-site table{border-collapse:collapse}.onup-seo-site td,.onup-seo-site th{padding:6px 16px 6px 0;text-align:left;vertical-align:top}</style>';
}

foreach ( array( 'post', 'page' ) as $pt ) {
	add_filter( "manage_{$pt}_posts_columns", function ( $cols ) {
		$new = array();
		foreach ( $cols as $k => $label ) {
			$new[ $k ] = $label;
			if ( 'title' === $k ) { $new['onup_seo'] = 'SEO Details'; }
		}
		return $new;
	} );
}
add_action( 'manage_post_posts_custom_column', function ( $col, $id ) {
	if ( 'onup_seo' === $col ) { echo onup_seo_cell( onup_seo_post( $id ) ); } // phpcs:ignore -- built with esc_html.
}, 10, 2 );
add_action( 'manage_page_posts_custom_column', function ( $col, $id ) {
	if ( 'onup_seo' !== $col ) { return; }
	if ( (int) get_option( 'page_on_front' ) === (int) $id ) {
		echo onup_seo_cell( onup_seo_site_page( 'home' ), false ); // phpcs:ignore
	} else {
		echo '<span class="onup-seo-b na">Hidden</span><div>Not shown in Google (noindex). Only the pages in the box above are public.</div>';
	}
}, 10, 2 );

add_action( 'admin_head-edit.php', function () {
	$s = get_current_screen();
	if ( $s && in_array( $s->post_type, array( 'post', 'page' ), true ) ) { echo onup_seo_css(); } // phpcs:ignore
} );

// Box above the Pages list: the public pages this plugin serves (Contact, Book a call and Blog are not WordPress pages).
add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || 'edit-page' !== $s->id ) { return; }
	echo '<div class="onup-seo-site"><h2 style="margin:0 0 8px">SEO of the public pages</h2><table><tr><th>Page</th><th>SEO Details</th></tr>';
	foreach ( onup_seo_site_pages() as $id => $p ) {
		echo '<tr><td><a href="' . esc_url( $p[1] ) . '" target="_blank" rel="noopener">' . esc_html( $p[0] ) . '</a></td><td class="column-onup_seo">' . onup_seo_cell( onup_seo_site_page( $id ), false ) . '</td></tr>'; // phpcs:ignore
	}
	echo '</table><p style="color:#646970;margin:8px 0 0">Change texts and focus keywords in Pages → Home (tabs SEO, Contact page, Book a call, Blog).</p></div>';
} );

// The checklist box in the post editor shows the same score and checks.
function onup_seo_post_box( $post ) {
	if ( 'auto-draft' === $post->post_status ) { echo '<p>Save the draft to see the score.</p>'; return; }
	$r = onup_seo_post( $post, true );
	echo onup_seo_css() . onup_seo_badge( $r ) . '<ul style="margin:8px 0 0">'; // phpcs:ignore
	foreach ( $r['rows'] as $row ) {
		echo '<li style="display:flex;gap:6px;align-items:flex-start;margin:0 0 6px"><span style="color:' . ( $row[1] ? '#15803d' : '#b45309' ) . ';font-weight:700">' . ( $row[1] ? '✓' : '•' ) . '</span><span>' . esc_html( $row[2] ) . '</span></li>';
	}
	echo '</ul><p style="color:#646970;margin:8px 0 0">Updates when you save.</p>';
}
