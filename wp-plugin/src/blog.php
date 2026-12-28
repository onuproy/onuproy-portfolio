<?php
/**
 * Blog at /blog/: index, topic pages, posts, RSS, sitemap entries, per-post SEO fields.
 * Pages print their own <head> (no theme, no wp_head), so they stay as light as the home page.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const ONUP_BLOG_SETUP  = 1;   // Bump to run the one-time setup again.
const ONUP_BLOG_PER    = 9;   // Posts per index page.
const ONUP_BLOG_TOPICS = array(
	'wordpress'          => array( 'WordPress', 'Guides on WordPress sites: speed, Elementor, custom themes and keeping a site healthy.' ),
	'woocommerce'        => array( 'WooCommerce', 'How to build and run a fast WooCommerce store that sells.' ),
	'web-performance'    => array( 'Web performance', 'Core Web Vitals, PageSpeed and load time, explained with real before and after numbers.' ),
	'custom-development' => array( 'Custom development', 'When a custom build with React, Laravel or an API makes more sense than a ready-made theme.' ),
	'hiring-a-developer' => array( 'Hiring a developer', 'Costs, process and what to ask before you hire a web developer.' ),
);

/* ───────── helpers ───────── */

function onup_blog_url( $path = '' ) { return home_url( '/blog/' . ( '' !== $path ? trim( $path, '/' ) . '/' : '' ) ); }

function onup_blog_count() {
	static $n = null;
	if ( null === $n ) { $n = (int) ( wp_count_posts( 'post' )->publish ?? 0 ); }
	return $n;
}

function onup_blog_meta( $id, $key ) { return trim( (string) get_post_meta( $id, 'onup_' . $key, true ) ); }

function onup_blog_words( $post ) { return str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ); }

function onup_blog_minutes( $post ) { return max( 1, (int) round( onup_blog_words( $post ) / 230 ) ); }

function onup_blog_excerpt( $post, $words = 28 ) {
	$x = trim( $post->post_excerpt );
	return '' !== $x ? $x : wp_trim_words( strip_shortcodes( $post->post_content ), $words, '…' );
}

function onup_blog_desc( $post ) {
	$d = onup_blog_meta( $post->ID, 'seo_desc' );
	return '' !== $d ? $d : wp_html_excerpt( onup_blog_excerpt( $post, 40 ), 158, '…' );
}

function onup_blog_title( $post ) {
	$t = onup_blog_meta( $post->ID, 'seo_title' );
	return ( '' !== $t ? $t : get_the_title( $post ) ) . ' | Onup Roy';
}

function onup_blog_topic( $post ) {
	foreach ( get_the_category( $post->ID ) as $c ) {
		if ( 'uncategorized' !== $c->slug ) { return $c; }
	}
	return null;
}

function onup_blog_assets( $html ) { return str_replace( '%%ASSETS%%', plugins_url( 'assets/', __FILE__ ), $html ); }

function onup_blog_og_image( $post ) {
	$id = (int) onup_blog_meta( $post->ID, 'og_image' );
	if ( ! $id ) { $id = (int) get_post_thumbnail_id( $post ); }
	if ( $id ) {
		// The uploaded file as it was (JPEG/PNG): every network shows it. Big uploads fall back to the 1536px copy.
		$path = wp_get_original_image_path( $id );
		$size = $path && is_readable( $path ) && filesize( $path ) < 1048576 ? @getimagesize( $path ) : false;
		if ( $size ) { return array( wp_get_original_image_url( $id ), $size[0], $size[1] ); }
		$src = wp_get_attachment_image_src( $id, '1536x1536' );
		if ( $src ) { return array( $src[0], $src[1], $src[2] ); }
	}
	return array( plugins_url( 'assets/og-image.jpg', __FILE__ ), 1200, 630 );
}

// <head> tags for a blog page.
function onup_blog_head( $a ) {
	$a = wp_parse_args( $a, array( 'title' => '', 'desc' => '', 'url' => '', 'robots' => 'index, follow', 'type' => 'website', 'image' => null, 'ld' => array(), 'extra' => '' ) );
	$img = $a['image'] ?: array( plugins_url( 'assets/og-image.jpg', __FILE__ ), 1200, 630 );
	$h   = '<title>' . esc_html( $a['title'] ) . "</title>\n";
	$h  .= '<meta name="description" content="' . esc_attr( $a['desc'] ) . "\">\n";
	if ( $a['url'] ) { $h .= '<link rel="canonical" href="' . esc_url( $a['url'] ) . "\">\n"; }
	$h  .= '<meta name="robots" content="' . esc_attr( $a['robots'] ) . ( 0 === strpos( $a['robots'], 'index' ) ? ', max-image-preview:large' : '' ) . "\">\n";
	$og  = array(
		'og:type' => $a['type'], 'og:site_name' => 'Onup Roy', 'og:title' => $a['title'], 'og:description' => $a['desc'],
		'og:url' => $a['url'], 'og:image' => $img[0], 'og:image:width' => $img[1], 'og:image:height' => $img[2], 'og:locale' => 'en_US',
	);
	foreach ( $og as $k => $v ) { if ( '' !== (string) $v ) { $h .= '<meta property="' . $k . '" content="' . esc_attr( $v ) . "\">\n"; } }
	$h .= $a['extra'];
	foreach ( array( 'card' => 'summary_large_image', 'site' => '@onuproy', 'title' => $a['title'], 'description' => $a['desc'], 'image' => $img[0] ) as $k => $v ) {
		$h .= '<meta name="twitter:' . $k . '" content="' . esc_attr( $v ) . "\">\n";
	}
	if ( $a['ld'] ) {
		$h .= '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $a['ld'] ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
	}
	return $h;
}

function onup_blog_ld_site() {
	return array(
		array(
			'@type' => 'Person', '@id' => home_url( '/#person' ), 'name' => 'Onup Chandra Roy', 'alternateName' => array( 'Onup Roy', 'Onup Chandra Barmon' ),
			'jobTitle' => 'Senior WordPress and Full-Stack Developer', 'url' => home_url( '/' ), 'image' => plugins_url( 'assets/me-800.webp', __FILE__ ),
			'sameAs' => array_values( array_filter( array_map( function ( $k ) { return onup_portfolio_vals()[ $k ] ?? ''; }, array( 'linkedin', 'github', 'fiverr', 'facebook', 'x' ) ) ) ),
		),
		array( '@type' => 'WebSite', '@id' => home_url( '/#website' ), 'url' => home_url( '/' ), 'name' => 'Onup Roy' ),
	);
}

function onup_blog_crumbs_ld( $items ) {
	$list = array();
	foreach ( array_values( $items ) as $i => $it ) {
		$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $it[0], 'item' => $it[1] );
	}
	return array( '@type' => 'BreadcrumbList', 'itemListElement' => $list );
}

// Full page: blog.html shell + values from the Home page + head + main.
function onup_blog_page( $head, $main, $status = 200 ) {
	$html = onup_portfolio_render( 'blog.html' );
	$html = str_replace( array( '%%HEAD%%', '%%MAIN%%' ), array( $head, $main ), $html );
	if ( ! empty( $GLOBALS['onup_nav_services'] ) ) { // service pages share this shell: mark Services, not Blog, as current
		$html = str_replace( array( '<a href="/blog/" aria-current="true">', '<a href="/services/">Services' ), array( '<a href="/blog/">', '<a href="/services/" aria-current="true">Services' ), $html );
	}
	if ( ! empty( $GLOBALS['onup_seo_capture'] ) ) { throw new Onup_Seo_Capture( $html ); } // admin SEO score reads the page instead of sending it
	status_header( $status );
	header( 'Content-Type: text/html; charset=utf-8' );
	echo $html; // phpcs:ignore -- every part is escaped where it is built.
	exit;
}

function onup_blog_card( $post, $lead = false, $eager = false, $tag = 'h2' ) {
	$url   = get_permalink( $post );
	$topic = onup_blog_topic( $post );
	$thumb = get_post_thumbnail_id( $post );
	$sizes = $lead ? '(max-width:1099px) 100vw, 58vw' : '(max-width:640px) 100vw, (max-width:1099px) 50vw, 440px';
	$img   = $thumb ? wp_get_attachment_image( $thumb, $lead ? 'large' : 'medium_large', false, array(
		'sizes' => $sizes, 'alt' => '', 'loading' => $eager ? false : 'lazy', 'fetchpriority' => $eager ? 'high' : false, 'decoding' => 'async',
	) ) : '<span class="bl-ph"><svg viewBox="0 0 1132 1132"><use href="#logo"/></svg></span>';
	$o  = '<li class="bl-card' . ( $lead ? ' is-lead' : '' ) . '">';
	$o .= '<a class="bl-img" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a><div>';
	$o .= '<p class="bl-meta">' . ( $topic ? '<span class="bl-cat">' . esc_html( $topic->name ) . '</span><i></i>' : '' );
	$o .= '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'M j, Y', $post ) ) . '</time><i></i>' . onup_blog_minutes( $post ) . ' min read</p>';
	$o .= '<' . $tag . '><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $post ) ) . '</a></' . $tag . '>';
	$o .= '<p>' . esc_html( onup_blog_excerpt( $post, $lead ? 40 : 24 ) ) . '</p></div></li>';
	return $o;
}

/* ───────── routes: /blog/, /blog/page/N/, /blog/topic/<slug>/, /blog/feed/ ───────── */

add_action( 'parse_request', function () {
	$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
	$raw  = (string) parse_url( $uri, PHP_URL_PATH );
	$path = strtolower( trim( $raw, '/' ) );
	if ( 'blog' !== $path && 0 !== strpos( $path, 'blog/' ) ) { return; }

	if ( 'blog/feed' === $path ) { onup_blog_feed(); }
	if ( ! preg_match( '#^blog(?:/topic/([a-z0-9-]+))?(?:/page/(\d+))?$#', $path, $m ) ) { return; } // posts: WordPress finds them.
	$slug = $m[1] ?? '';
	$page = (int) ( $m[2] ?? 1 );

	// One URL only: https://onuproy.dev/blog/.../ (adds the slash, drops www and /page/1/).
	$want = onup_blog_url( ( '' !== $slug ? 'topic/' . $slug : '' ) . ( $page > 1 ? '/page/' . $page : '' ) );
	$host = strtolower( preg_replace( '/:\d+$/', '', (string) ( $_SERVER['HTTP_HOST'] ?? '' ) ) );
	if ( (string) wp_parse_url( $want, PHP_URL_PATH ) !== $raw || strtolower( (string) wp_parse_url( $want, PHP_URL_HOST ) ) !== $host ) {
		$q = (string) parse_url( $uri, PHP_URL_QUERY );
		wp_redirect( $want . ( '' !== $q ? '?' . $q : '' ), 301 );
		exit;
	}
	onup_blog_index( $slug, $page );
}, 0 );

function onup_blog_404() {
	global $wp_query;
	add_filter( 'do_redirect_guess_404_permalink', '__return_false' );
	if ( $wp_query ) { $wp_query->set_404(); }
	status_header( 404 );
	nocache_headers();
}

function onup_blog_index( $slug, $page ) {
	$v     = onup_portfolio_vals();
	$topic = null;
	$args  = array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => ONUP_BLOG_PER, 'paged' => $page, 'ignore_sticky_posts' => true, 'no_found_rows' => false );
	if ( '' !== $slug ) {
		$topic = get_category_by_slug( $slug );
		if ( ! $topic ) { onup_blog_404(); return; }
		$args['cat'] = $topic->term_id;
	}
	$q = new WP_Query( $args );
	// No posts yet (or a page past the end): let WordPress answer with its normal 404.
	if ( ! $q->have_posts() ) { onup_blog_404(); return; }

	$base  = '' !== $slug ? 'topic/' . $slug : '';
	$url   = onup_blog_url( $base . ( $page > 1 ? '/page/' . $page : '' ) );
	$name  = $topic ? $topic->name : $v['blog_title'];
	$intro = $topic ? ( trim( wp_strip_all_tags( $topic->description ) ) ?: $v['blog_intro'] ) : $v['blog_intro'];
	$title = $topic ? $topic->name . ' articles | Onup Roy' : $v['blog_seo_title'];
	$desc  = $topic ? wp_html_excerpt( $intro, 158, '…' ) : $v['blog_seo_desc'];
	if ( $page > 1 ) { $title = preg_replace( '/ \| /', ' (page ' . $page . ') | ', $title, 1 ); }

	// Topic chips: only topics that have posts.
	$chips = '<a href="' . esc_url( onup_blog_url() ) . '"' . ( $topic ? '' : ' aria-current="page"' ) . '>All</a>';
	foreach ( get_categories( array( 'hide_empty' => true ) ) as $c ) {
		if ( 'uncategorized' === $c->slug ) { continue; }
		$chips .= '<a href="' . esc_url( get_category_link( $c ) ) . '"' . ( $topic && $topic->term_id === $c->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( $c->name ) . '</a>';
	}

	$cards = ''; $i = 0; $items = array();
	foreach ( $q->posts as $p ) {
		$lead   = ( 0 === $i && 1 === $page && ! $topic );
		$cards .= onup_blog_card( $p, $lead, 0 === $i );
		$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $p ) );
		$i++;
	}

	// Pagination.
	$pages = (int) $q->max_num_pages; $nav = ''; $links = '';
	if ( $pages > 1 ) {
		$at = function ( $n ) use ( $base ) { return onup_blog_url( $base . ( $n > 1 ? '/page/' . $n : '' ) ); };
		if ( $page > 1 ) { $nav .= '<a href="' . esc_url( $at( $page - 1 ) ) . '" rel="prev" aria-label="Newer posts">←</a>'; $links .= '<link rel="prev" href="' . esc_url( $at( $page - 1 ) ) . "\">\n"; }
		for ( $n = 1; $n <= $pages; $n++ ) {
			$nav .= $n === $page ? '<span aria-current="page">' . $n . '</span>' : '<a href="' . esc_url( $at( $n ) ) . '">' . $n . '</a>';
		}
		if ( $page < $pages ) { $nav .= '<a href="' . esc_url( $at( $page + 1 ) ) . '" rel="next" aria-label="Older posts">→</a>'; $links .= '<link rel="next" href="' . esc_url( $at( $page + 1 ) ) . "\">\n"; }
		$nav = '<nav class="bl-pages" aria-label="Pages">' . $nav . '</nav>';
	}

	$crumbs = array( array( 'Home', home_url( '/' ) ), array( 'Blog', onup_blog_url() ) );
	if ( $topic ) { $crumbs[] = array( $topic->name, onup_blog_url( 'topic/' . $slug ) ); }
	$ld = array_merge( array(
		array(
			'@type' => $topic ? 'CollectionPage' : 'Blog', '@id' => $url . '#webpage', 'url' => $url, 'name' => $name, 'description' => $desc,
			'inLanguage' => 'en', 'isPartOf' => array( '@id' => home_url( '/#website' ) ), 'author' => array( '@id' => home_url( '/#person' ) ),
			'mainEntity' => array( '@type' => 'ItemList', 'itemListElement' => $items ),
		),
		onup_blog_crumbs_ld( $crumbs ),
	), onup_blog_ld_site() );

	$head = onup_blog_head( array( 'title' => $title, 'desc' => $desc, 'url' => $url, 'ld' => $ld, 'extra' => $links ) );
	$main = '<div id="blView"><section class="bl-hero"><span class="eyebrow"><i class="dot"></i>' . ( $topic ? '<a href="' . esc_url( onup_blog_url() ) . '">Blog</a>' : 'Blog' ) . '</span>'
		. '<h1 class="bl-title">' . esc_html( $name ) . ( $page > 1 ? ' <span class="sr-only">page ' . $page . '</span>' : '' ) . '</h1>'
		. '<p class="bl-lede">' . esc_html( $intro ) . '</p>'
		. '<nav class="bl-cats" aria-label="Topics">' . $chips . '</nav></section>'
		. '<ul class="bl-grid" id="blGrid">' . $cards . '</ul>' . $nav . '</div>'
		. onup_blog_cta( 'book', false ) . onup_blog_list_js();
	onup_blog_page( $head, $main );
}

// Pages and topics open without a page reload: skeleton cards show while the next list loads.
// Links stay normal links, so Google and visitors without JavaScript still get real pages.
function onup_blog_list_js() {
	return <<<'JS'
<script>
(() => {
  const view = document.getElementById('blView');
  if (!view || !window.fetch || !window.DOMParser || !history.pushState) return;
  const isList = u => u.origin === location.origin && /^\/blog\/(topic\/[a-z0-9-]+\/)?(page\/\d+\/)?$/.test(u.pathname);
  let busy = null;
  function skeleton(n) {
    const g = document.getElementById('blGrid');
    if (!g) return;
    g.setAttribute('aria-busy', 'true');
    g.innerHTML = Array.from({ length: n }, () => '<li class="bl-card bl-skel" aria-hidden="true"><span class="bl-img"></span><span class="sk sk-s"></span><span class="sk sk-l"></span><span class="sk sk-m"></span></li>').join('');
  }
  async function go(url, push, toGrid) {
    if (busy) busy.abort();
    busy = new AbortController();
    const n = Math.max(3, Math.min(9, document.querySelectorAll('#blGrid > li').length || 6));
    skeleton(n);
    if (toGrid) document.getElementById('blGrid').scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    try {
      const r = await fetch(url, { signal: busy.signal, headers: { 'X-Requested-With': 'onup-blog' } });
      if (!r.ok) throw 0;
      const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
      const next = doc.getElementById('blView');
      if (!next) throw 0;
      view.replaceChildren(...next.childNodes);
      document.title = doc.title;
      ['link[rel=canonical]', 'meta[name=description]', 'meta[property="og:url"]', 'meta[property="og:title"]'].forEach(sel => {
        const a = document.head.querySelector(sel), b = doc.head.querySelector(sel);
        if (a && b) a.replaceWith(b.cloneNode(true));
      });
      if (push) history.pushState({ blog: 1 }, '', url);
      const g = document.getElementById('blGrid');
      if (g) { g.classList.add('bl-in'); const f = g.querySelector('a[href]:not([tabindex])'); if (f && toGrid) f.focus({ preventScroll: true }); } if (!toGrid) { const c = view.querySelector('.bl-cats [aria-current]'); if (c) c.focus({ preventScroll: true }); }
    } catch (e) {
      if (e && e.name === 'AbortError') return;
      location.href = url;
    }
  }
  document.addEventListener('click', e => {
    const a = e.target.closest('#blView .bl-pages a, #blView .bl-cats a');
    if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const u = new URL(a.href, location.href);
    if (!isList(u)) return;
    e.preventDefault();
    if (u.href === location.href) return;
    go(u.href, true, !!a.closest('.bl-pages'));
  });
  history.replaceState({ blog: 1 }, '');
  addEventListener('popstate', e => { if (e.state && e.state.blog) go(location.href, false, false); });
})();
</script>
JS;
}

// End-of-page call to action. $kind: book (free call) or quote (contact form).
function onup_blog_cta( $kind, $in_post = true ) {
	$v = onup_portfolio_vals();
	$q = 'quote' === $kind;
	$t = $q ? $v['blog_quote_title'] : $v['blog_cta_title'];
	$p = $q ? $v['blog_quote_text'] : $v['blog_cta_text'];
	$b = $q ? $v['blog_quote_btn'] : $v['blog_cta_btn'];
	$u = $q ? home_url( '/contact/' ) : home_url( '/book-a-call/' );
	return '<aside class="ps-cta"' . ( $in_post ? '' : ' style="margin-top:96px"' ) . '><svg class="ps-cta-logo" viewBox="0 0 1132 1132" aria-hidden="true"><use href="#logo"/></svg>'
		. '<p class="ps-cta-h">' . esc_html( $t ) . '</p><p>' . esc_html( $p ) . '</p>'
		. '<a class="btn btn-dark" href="' . esc_url( $u ) . '">' . esc_html( $b ) . ' <span class="arr"><svg><use href="#arrow"/></svg></span></a></aside>';
}

/* ───────── single post ───────── */

add_action( 'template_redirect', function () {
	if ( is_admin() || ! is_singular( 'post' ) ) { return; }
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || post_password_required( $post ) ) { return; }
	// We answer before WordPress' redirect_canonical runs, so do its job: one URL per post (slash, no www, no ?p=).
	if ( 'publish' === $post->post_status && ! is_preview() ) {
		$want = get_permalink( $post );
		$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
		$host = strtolower( preg_replace( '/:\d+$/', '', (string) ( $_SERVER['HTTP_HOST'] ?? '' ) ) );
		parse_str( (string) parse_url( $uri, PHP_URL_QUERY ), $qs );
		$keep = array_diff_key( $qs, array_flip( array( 'p', 'name', 'page_id', 'post_type' ) ) );
		if ( (string) parse_url( $uri, PHP_URL_PATH ) !== (string) wp_parse_url( $want, PHP_URL_PATH ) || strtolower( (string) wp_parse_url( $want, PHP_URL_HOST ) ) !== $host || count( $keep ) !== count( $qs ) ) {
			wp_redirect( $keep ? add_query_arg( array_map( 'rawurlencode', $keep ), $want ) : $want, 301 );
			exit;
		}
	}
	onup_blog_post( $post );
}, 0 );

// Old post URLs without /blog/ (e.g. /my-post/) go to the post.
add_action( 'template_redirect', function () {
	if ( ! is_404() ) { return; }
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( '' === $path || false !== strpos( $path, '/' ) ) { return; }
	$p = get_page_by_path( sanitize_title( $path ), OBJECT, 'post' );
	if ( $p && 'publish' === $p->post_status ) { wp_safe_redirect( get_permalink( $p ), 301 ); exit; }
}, 1 );

// Clean post HTML: no inline styles or scripts, lazy embeds, ids on headings. Returns [html, toc].
function onup_blog_prepare( $html ) {
	$html = preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', '', $html );
	$html = preg_replace( '#\sstyle=("[^"]*"|\'[^\']*\')#i', '', $html );
	$yt   = false;
	// YouTube: a thumbnail button; the player loads on click.
	$html = preg_replace_callback( '#<iframe\b[^>]*\bsrc="https?://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([\w-]{6,20})[^"]*"[^>]*>\s*</iframe>#i', function ( $m ) use ( &$yt ) {
		$yt = true;
		return '<button type="button" class="yt" data-yt="' . esc_attr( $m[1] ) . '" aria-label="Play video"><img src="https://i.ytimg.com/vi/' . esc_attr( $m[1] ) . '/hqdefault.jpg" width="480" height="360" loading="lazy" decoding="async" alt=""><span></span></button>';
	}, $html );
	$html = preg_replace( '#<iframe\b(?![^>]*\bloading=)#i', '<iframe loading="lazy"', $html );
	// Images sit in a 680px column: tell the browser, so phones and laptops pick a smaller file.
	$html = preg_replace( '#\ssizes="(auto, )?\(max-width: ?\d+px\) 100vw, \d+px"#', ' sizes="$1(max-width:720px) calc(100vw - 32px), 680px"', $html );

	$toc = array(); $used = array();
	$html = preg_replace_callback( '#<h([23])\b([^>]*)>(.*?)</h\1>#is', function ( $m ) use ( &$toc, &$used ) {
		$text = trim( wp_strip_all_tags( $m[3] ) );
		if ( preg_match( '/\bid="([^"]+)"/', $m[2], $id ) ) {
			$id = $id[1];
		} else {
			$base = sanitize_title( $text ) ?: 'section'; $id = $base; $n = 2;
			while ( isset( $used[ $id ] ) ) { $id = $base . '-' . $n++; }
			$m[2] .= ' id="' . $id . '"';
		}
		$used[ $id ] = true;
		if ( '2' === $m[1] ) { $toc[] = array( $id, $text ); }
		return '<h' . $m[1] . $m[2] . '>' . $m[3] . '</h' . $m[1] . '>';
	}, $html );
	return array( $html, $toc, $yt );
}

function onup_blog_post( $post ) {
	$v       = onup_portfolio_vals();
	$GLOBALS['post'] = $post; setup_postdata( $post );
	$content = apply_filters( 'the_content', $post->post_content );
	list( $body, $toc, $yt ) = onup_blog_prepare( $content );
	$words   = onup_blog_words( $post );
	$mins    = onup_blog_minutes( $post );
	$url     = get_permalink( $post );
	$topic   = onup_blog_topic( $post );
	$title   = onup_blog_title( $post );
	$desc    = onup_blog_desc( $post );
	$img     = onup_blog_og_image( $post );
	$live    = 'publish' === $post->post_status && ! is_preview();
	$cta     = 'quote' === onup_blog_meta( $post->ID, 'cta' ) ? 'quote' : 'book';

	// Slim call to action before the third H2 on long posts.
	if ( $words > 1500 && count( $toc ) >= 3 ) {
		$inline = '<aside class="ps-cta-inline"><span>' . esc_html( $v['blog_inline_cta'] ) . '</span><a href="' . esc_url( home_url( '/book-a-call/' ) ) . '">' . esc_html( $v['blog_cta_btn'] ) . ' <svg><use href="#arrow"/></svg></a></aside>';
		$pos    = strpos( $body, '<h2', strpos( $body, '<h2', strpos( $body, '<h2' ) + 3 ) + 3 );
		if ( false !== $pos ) { $body = substr_replace( $body, $inline, $pos, 0 ); }
	}

	$toc_html = '';
	if ( count( $toc ) >= 3 && $words >= 1200 && ! onup_blog_meta( $post->ID, 'hide_toc' ) ) {
		$toc_html = '<details class="toc" open><summary>In this article<i aria-hidden="true"></i></summary><ol>';
		foreach ( $toc as $t ) { $toc_html .= '<li><a href="#' . esc_attr( $t[0] ) . '">' . esc_html( $t[1] ) . '</a></li>'; }
		$toc_html .= '</ol></details>';
	}

	$thumb = get_post_thumbnail_id( $post );
	$cover = $thumb ? '<figure class="ps-cover">' . wp_get_attachment_image( $thumb, 'large', false, array(
		'sizes' => '(max-width:1100px) 100vw, 1040px', 'loading' => false, 'fetchpriority' => 'high', 'decoding' => 'async',
		'alt' => trim( (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) ),
	) ) . '</figure>' : '';

	$pub = get_the_date( 'c', $post ); $mod = get_the_modified_date( 'c', $post );
	$meta = '<p class="bl-meta">' . ( $topic ? '<a class="bl-cat" href="' . esc_url( get_category_link( $topic ) ) . '">' . esc_html( $topic->name ) . '</a><i></i>' : '' )
		. '<time datetime="' . esc_attr( $pub ) . '">' . esc_html( get_the_date( 'F j, Y', $post ) ) . '</time>';
	if ( strtotime( $post->post_modified_gmt ) - strtotime( $post->post_date_gmt ) > 3 * DAY_IN_SECONDS ) {
		$meta .= '<i></i><span>Updated <time datetime="' . esc_attr( $mod ) . '">' . esc_html( get_the_modified_date( 'F j, Y', $post ) ) . '</time></span>';
	}
	$meta .= '<i></i>' . $mins . ' min read</p>';

	// Related: same topic first, then the newest.
	$rel = $topic ? get_posts( array( 'category' => $topic->term_id, 'numberposts' => 3, 'exclude' => array( $post->ID ) ) ) : array();
	if ( count( $rel ) < 3 ) {
		$rel = array_merge( $rel, get_posts( array( 'numberposts' => 3 - count( $rel ), 'exclude' => array_merge( array( $post->ID ), wp_list_pluck( $rel, 'ID' ) ) ) ) );
	}
	$rel_html = '';
	if ( $rel ) {
		$rel_html = '<section class="ps-rel"><h2>Keep reading</h2><ul class="bl-grid">';
		foreach ( $rel as $r ) { $rel_html .= onup_blog_card( $r, false, false, 'h3' ); }
		$rel_html .= '</ul></section>';
	}

	$share = rawurlencode( $url ); $st = rawurlencode( get_the_title( $post ) );
	$crumbs = array( array( 'Home', home_url( '/' ) ), array( 'Blog', onup_blog_url() ) );
	if ( $topic ) { $crumbs[] = array( $topic->name, get_category_link( $topic ) ); }
	$crumbs[] = array( get_the_title( $post ), $url );

	$ld = array_merge( array(
		array(
			'@type' => 'BlogPosting', '@id' => $url . '#article', 'mainEntityOfPage' => $url, 'url' => $url,
			'headline' => get_the_title( $post ), 'description' => $desc, 'image' => array( '@type' => 'ImageObject', 'url' => $img[0], 'width' => $img[1], 'height' => $img[2] ),
			'datePublished' => $pub, 'dateModified' => $mod, 'wordCount' => $words, 'inLanguage' => 'en',
			'articleSection' => $topic ? $topic->name : null,
			'keywords' => onup_blog_meta( $post->ID, 'focus_kw' ) ?: null,
			'author' => array( '@id' => home_url( '/#person' ) ), 'publisher' => array( '@id' => home_url( '/#person' ) ),
			'isPartOf' => array( '@type' => 'Blog', '@id' => onup_blog_url() . '#webpage', 'url' => onup_blog_url(), 'name' => onup_portfolio_vals()['blog_title'], 'isPartOf' => array( '@id' => home_url( '/#website' ) ) ),
		),
		onup_blog_crumbs_ld( $crumbs ),
	), onup_blog_ld_site() );
	$ld[0] = array_filter( $ld[0], function ( $x ) { return null !== $x; } );

	$extra = '<meta property="article:published_time" content="' . esc_attr( $pub ) . "\">\n"
		. '<meta property="article:modified_time" content="' . esc_attr( $mod ) . "\">\n"
		. ( $topic ? '<meta property="article:section" content="' . esc_attr( $topic->name ) . "\">\n" : '' );
	$head = onup_blog_head( array(
		'title' => $title, 'desc' => $desc, 'url' => $url, 'type' => 'article', 'image' => $img, 'ld' => $ld, 'extra' => $extra,
		'robots' => $live ? 'index, follow' : 'noindex, nofollow',
	) );

	$lede = trim( $post->post_excerpt );
	$main = '<article><header class="ps">'
		. '<nav class="ps-crumbs" aria-label="Breadcrumb"><a href="' . esc_url( onup_blog_url() ) . '">Blog</a>' . ( $topic ? '<span aria-hidden="true">/</span><a href="' . esc_url( get_category_link( $topic ) ) . '">' . esc_html( $topic->name ) . '</a>' : '' ) . '</nav>'
		. '<h1 class="ps-title">' . esc_html( get_the_title( $post ) ) . '</h1>'
		. ( '' !== $lede ? '<p class="ps-lede">' . esc_html( $lede ) . '</p>' : '' )
		. $meta . '</header>'
		. $cover
		. '<div class="ps-body">' . $toc_html . '<div class="prose">' . $body . '</div>'
		. onup_blog_service_box( $post, $topic )
		. '<div class="ps-author"><img src="%%ASSETS%%me-128.webp" width="64" height="64" loading="lazy" decoding="async" alt=""><div><b>Onup Roy</b><p>' . esc_html( $v['blog_author_bio'] ) . '</p></div></div>'
		. '<p class="ps-share"><span>Share:</span>'
		. '<a href="https://www.linkedin.com/sharing/share-offsite/?url=' . $share . '" target="_blank" rel="noopener">LinkedIn</a>'
		. '<a href="https://x.com/intent/post?url=' . $share . '&amp;text=' . $st . '" target="_blank" rel="noopener">X</a>'
		. '<a href="https://www.facebook.com/sharer/sharer.php?u=' . $share . '" target="_blank" rel="noopener">Facebook</a>'
		. '<a href="mailto:?subject=' . $st . '&amp;body=' . $share . '">Email</a></p></div></article>'
		. onup_blog_cta( $cta ) . $rel_html;
	if ( $yt ) {
		$main .= '<script>document.addEventListener("click",function(e){var b=e.target.closest(".yt");if(!b)return;var f=document.createElement("iframe");f.src="https://www.youtube-nocookie.com/embed/"+b.dataset.yt+"?autoplay=1";f.allow="autoplay; encrypted-media; picture-in-picture";f.allowFullscreen=true;f.title="Video";f.style.cssText="width:100%;aspect-ratio:16/9;height:auto";b.replaceWith(f)});</script>';
	}
	wp_reset_postdata();
	onup_blog_page( $head, onup_blog_assets( $main ) );
}

// "Need help with this?" box linking the post to the matching service page.
function onup_blog_service_box( $post, $topic ) {
	if ( ! function_exists( 'onup_services_all' ) ) { return ''; }
	$by_post  = array(
		'fix-ai-generated-app' => 'fix-ai-built-app', 'vibe-coded-app-production-ready' => 'vibe-code-audit', 'vibe-coding-security-risks' => 'vibe-code-audit', 'fix-lovable-app' => 'lovable-developer', 'add-ai-chatbot-to-website' => 'ai-integration', 'migrate-ai-website-to-wordpress' => 'website-migration', 'mvp-development-cost' => 'mvp-development', 'supabase-row-level-security' => 'vibe-code-audit', 'react-native-vs-flutter' => 'mobile-app-developer', 'webflow-vs-wordpress' => 'webflow-developer', 'laravel-vs-wordpress' => 'laravel-developer', 'headless-wordpress-react' => 'react-nextjs-developer', 'woocommerce-vs-shopify' => 'shopify-developer',
		'migrate-website-to-wordpress' => 'website-migration', 'wordpress-vs-custom-website' => 'laravel-developer', 'hire-freelance-wordpress-developer-or-agency' => 'web-developer-bangladesh',
		'wordpress-website-cost' => 'wordpress-developer', 'wordpress-maintenance-cost' => 'wordpress-developer', 'high-converting-website' => 'wordpress-developer',
	);
	$by_topic = array( 'wordpress' => 'wordpress-developer', 'woocommerce' => 'woocommerce-developer', 'web-performance' => 'website-speed-optimization', 'custom-development' => 'react-nextjs-developer', 'hiring-a-developer' => 'wordpress-developer' );
	$slug = $by_post[ $post->post_name ] ?? ( $topic ? ( $by_topic[ $topic->slug ] ?? '' ) : '' );
	$all  = onup_services_all();
	if ( ! isset( $all[ $slug ] ) ) { return ''; }
	$s = $all[ $slug ];
	return '<aside class="ps-svc"><p class="ps-svc-k">Need help with this?</p><p><a href="' . esc_url( onup_services_url( $slug ) ) . '">' . esc_html( $s['name'] ) . '</a>: ' . esc_html( $s['short'] ) . '</p></aside>';
}

/* ───────── RSS: /blog/feed/ ───────── */

function onup_blog_feed() {
	$posts = get_posts( array( 'numberposts' => 20 ) );
	header( 'Content-Type: application/rss+xml; charset=utf-8' );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>';
	echo '<title>Onup Roy blog</title><link>' . esc_url( onup_blog_url() ) . '</link>';
	echo '<atom:link href="' . esc_url( onup_blog_url( 'feed' ) ) . '" rel="self" type="application/rss+xml"/>';
	echo '<description>' . esc_html( onup_portfolio_vals()['blog_seo_desc'] ) . '</description><language>en</language>';
	if ( $posts ) { echo '<lastBuildDate>' . esc_html( gmdate( 'D, d M Y H:i:s', strtotime( $posts[0]->post_modified_gmt . ' UTC' ) ) ) . ' +0000</lastBuildDate>'; }
	foreach ( $posts as $p ) {
		echo '<item><title>' . esc_html( get_the_title( $p ) ) . '</title><link>' . esc_url( get_permalink( $p ) ) . '</link>';
		echo '<guid isPermaLink="true">' . esc_url( get_permalink( $p ) ) . '</guid><pubDate>' . esc_html( gmdate( 'D, d M Y H:i:s', strtotime( $p->post_date_gmt . ' UTC' ) ) ) . ' +0000</pubDate>';
		echo '<description>' . esc_html( onup_blog_desc( $p ) ) . '</description></item>';
	}
	echo '</channel></rss>';
	exit;
}

/* ───────── old WordPress URLs ───────── */

// Topic links point to /blog/topic/<slug>/.
add_filter( 'term_link', function ( $url, $term, $tax ) {
	return 'category' === $tax ? onup_blog_url( 'topic/' . $term->slug ) : $url;
}, 10, 3 );

// Tag, author and date archives are not used: send them to the blog. Category archives go to their topic page.
add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() ) { return; }
	if ( is_category() ) {
		$t = get_queried_object();
		wp_safe_redirect( $t ? onup_blog_url( 'topic/' . $t->slug ) : onup_blog_url(), 301 ); exit;
	}
	if ( is_tag() || is_author() || is_date() ) { wp_safe_redirect( onup_blog_url(), 301 ); exit; }
	if ( is_attachment() ) {
		$parent = wp_get_post_parent_id( get_queried_object_id() );
		wp_safe_redirect( $parent && 'publish' === get_post_status( $parent ) ? get_permalink( $parent ) : onup_blog_url(), 301 ); exit;
	}
}, 1 );

/* ───────── sitemap entries ───────── */

function onup_blog_sitemap_urls() {
	$out = '';
	$posts = get_posts( array( 'numberposts' => -1, 'orderby' => 'modified' ) );
	if ( ! $posts ) { return ''; }
	$d = function ( $p ) { return mysql2date( 'Y-m-d', $p->post_modified_gmt, false ); };
	$out .= '  <url><loc>' . esc_url( onup_blog_url() ) . '</loc><lastmod>' . $d( $posts[0] ) . "</lastmod></url>\n";
	foreach ( get_categories( array( 'hide_empty' => true ) ) as $c ) {
		if ( 'uncategorized' === $c->slug ) { continue; }
		$last = get_posts( array( 'numberposts' => 1, 'category' => $c->term_id, 'orderby' => 'modified' ) );
		$out .= '  <url><loc>' . esc_url( get_category_link( $c ) ) . '</loc>' . ( $last ? '<lastmod>' . $d( $last[0] ) . '</lastmod>' : '' ) . "</url>\n";
	}
	foreach ( $posts as $p ) {
		$out .= '  <url><loc>' . esc_url( get_permalink( $p ) ) . '</loc><lastmod>' . $d( $p ) . "</lastmod></url>\n";
	}
	return $out;
}

/* ───────── one-time setup: permalinks, topics ───────── */

add_action( 'admin_init', function () {
	if ( (int) get_option( 'onup_blog_setup' ) >= ONUP_BLOG_SETUP || ! current_user_can( 'manage_options' ) ) { return; }
	// Posts live under /blog/. Pages keep their URLs.
	if ( '/blog/%postname%/' !== get_option( 'permalink_structure' ) ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/blog/%postname%/' );
		flush_rewrite_rules( false );
	}
	// /blog/ is served by this plugin; a "Posts page" would clash with the home page code.
	if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_for_posts' ) ) { update_option( 'page_for_posts', 0 ); }
	foreach ( ONUP_BLOG_TOPICS as $slug => $t ) {
		if ( ! get_category_by_slug( $slug ) ) { wp_insert_term( $t[0], 'category', array( 'slug' => $slug, 'description' => $t[1] ) ); }
	}
	$wp = get_category_by_slug( 'wordpress' );
	if ( $wp ) { update_option( 'default_category', $wp->term_id ); }
	update_option( 'onup_blog_setup', ONUP_BLOG_SETUP );
} );

// New uploads are saved as WebP (smaller files, same look).
add_filter( 'image_editor_output_format', function ( $formats ) {
	$formats['image/jpeg'] = 'image/webp';
	$formats['image/png']  = 'image/webp';
	return $formats;
} );

// LiteSpeed Cache does not know the /blog/ pages, the nav link or the sitemap: clear all when a post goes live, changes or goes away.
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'post' !== $post->post_type || ( 'publish' !== $new && 'publish' !== $old ) ) { return; }
	do_action( 'litespeed_purge_all' );
}, 10, 3 );

/* ───────── per-post SEO fields (ACF) and a checklist box ───────── */

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) { return; }
	acf_add_local_field_group( array(
		'key'      => 'group_onup_post_seo',
		'title'    => 'SEO',
		'position' => 'normal',
		'show_in_rest' => 1,
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
		'fields'   => array(
			array( 'key' => 'field_onup_post_focus_kw', 'name' => 'onup_focus_kw', 'label' => 'Focus keyword', 'type' => 'text', 'instructions' => 'The search phrase this post is for, e.g. "wordpress website cost". Used for the checklist on the right.' ),
			array( 'key' => 'field_onup_post_seo_title', 'name' => 'onup_seo_title', 'label' => 'SEO title', 'type' => 'text', 'maxlength' => 70, 'instructions' => 'Shown in Google. Up to 60 characters. " | Onup Roy" is added. Empty = post title.' ),
			array( 'key' => 'field_onup_post_seo_desc', 'name' => 'onup_seo_desc', 'label' => 'Meta description', 'type' => 'textarea', 'rows' => 2, 'new_lines' => '', 'maxlength' => 170, 'instructions' => '120 to 155 characters. Empty = excerpt.' ),
			array( 'key' => 'field_onup_post_og_image', 'name' => 'onup_og_image', 'label' => 'Share image', 'type' => 'image', 'return_format' => 'id', 'preview_size' => 'medium', 'instructions' => '1200 × 630. Empty = featured image.' ),
			array( 'key' => 'field_onup_post_cta', 'name' => 'onup_cta', 'label' => 'Call to action at the end', 'type' => 'select', 'choices' => array( 'book' => 'Book a free call', 'quote' => 'Get a quote (contact form)' ), 'default_value' => 'book' ),
			array( 'key' => 'field_onup_post_hide_toc', 'name' => 'onup_hide_toc', 'label' => 'Hide "In this article" list', 'type' => 'true_false', 'ui' => 1 ),
		),
	) );
} );

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'onup_seo_check', 'SEO score', 'onup_seo_post_box', 'post', 'side', 'high' );
} );

function onup_blog_checklist( $post ) {
	if ( 'auto-draft' === $post->post_status ) { echo '<p>Save the draft to see the checklist.</p>'; return; }
	$kw    = strtolower( onup_blog_meta( $post->ID, 'focus_kw' ) );
	$title = onup_blog_meta( $post->ID, 'seo_title' ) ?: $post->post_title;
	$desc  = onup_blog_desc( $post );
	$words = onup_blog_words( $post );
	$first = strtolower( wp_trim_words( wp_strip_all_tags( $post->post_content ), 100, '' ) );
	$h2    = preg_match_all( '#<h2\b#i', $post->post_content );
	$imgs  = preg_match_all( '#<img\b#i', $post->post_content );
	$noalt = preg_match_all( '#<img\b(?![^>]*\balt="[^"]+")#i', $post->post_content );
	$in    = function ( $hay ) use ( $kw ) { return '' !== $kw && false !== strpos( strtolower( $hay ), $kw ); };
	$slug  = str_replace( '-', ' ', $post->post_name );
	$topic = onup_blog_topic( $post );
	$rows  = array(
		array( '' !== $kw, 'Focus keyword is set' ),
		array( $in( $title ), 'Keyword in the SEO title' ),
		array( $in( $slug ), 'Keyword in the URL' ),
		array( $in( $first ), 'Keyword in the first 100 words' ),
		array( $in( $desc ), 'Keyword in the meta description' ),
		array( mb_strlen( $title ) <= 60, 'SEO title is 60 characters or less (' . mb_strlen( $title ) . ')' ),
		array( mb_strlen( $desc ) >= 110 && mb_strlen( $desc ) <= 158, 'Description is 110 to 158 characters (' . mb_strlen( $desc ) . ')' ),
		array( $words >= 1000, 'At least 1,000 words (' . number_format( $words ) . ')' ),
		array( $h2 >= 3, 'At least 3 H2 headings (' . $h2 . ')' ),
		array( has_post_thumbnail( $post ), 'Featured image is set' ),
		array( 0 === $noalt, 'Every image has alt text' . ( $imgs ? ' (' . ( $imgs - $noalt ) . ' of ' . $imgs . ')' : '' ) ),
		array( (bool) $topic, 'A blog topic (category) is picked' ),
		array( false !== strpos( $post->post_content, '/blog/' ), 'Links to another blog post' ),
	);
	echo '<ul style="margin:0">';
	foreach ( $rows as $r ) {
		echo '<li style="display:flex;gap:6px;align-items:flex-start;margin:0 0 6px"><span style="color:' . ( $r[0] ? '#15803d' : '#b45309' ) . ';font-weight:700">' . ( $r[0] ? '✓' : '•' ) . '</span><span>' . esc_html( $r[1] ) . '</span></li>';
	}
	echo '</ul><p style="color:#646970;margin:8px 0 0">Updates when you save.</p>';
}

// Shows how the post will look in Google, under the SEO box.
add_filter( 'acf/load_field/key=field_onup_post_seo_desc', function ( $field ) {
	global $post;
	if ( ! $post || 'post' !== $post->post_type || 'auto-draft' === $post->post_status ) { return $field; }
	$field['instructions'] .= '<br><span style="display:block;margin-top:8px;padding:10px 12px;border:1px solid #dcdcde;border-radius:6px;background:#fff;max-width:600px">'
		. '<span style="display:block;color:#1a0dab;font-size:16px">' . esc_html( onup_blog_title( $post ) ) . '</span>'
		. '<span style="display:block;color:#006621;font-size:13px">' . esc_html( get_permalink( $post ) ) . '</span>'
		. '<span style="display:block;color:#4d5156;font-size:13px">' . esc_html( onup_blog_desc( $post ) ) . '</span></span>';
	return $field;
} );
