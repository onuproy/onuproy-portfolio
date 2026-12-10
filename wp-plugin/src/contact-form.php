<?php
/**
 * Contact form for /contact/ (part of Onup Portfolio Home).
 *
 * Every message is saved in WP Admin > Messages first, then sent by email.
 * So nothing is lost if the email fails. Attachments are kept in a private
 * folder (wp-content/uploads/onup-contact/) that the web server does not serve.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const ONUP_CT_MAX_FILE = 10485760; // 10 MB
const ONUP_CT_EXTS     = array( 'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'doc', 'docx', 'txt', 'zip' );

/* ---------- helpers ---------- */

// Value of a "Contact page" ACF field on the front page, or its default.
function onup_ct_field( $key ) {
	static $fields = null;
	if ( null === $fields ) { $fields = json_decode( file_get_contents( __DIR__ . '/fields.json' ), true ); }
	$pid = (int) get_option( 'page_on_front' );
	$v   = ( $pid && function_exists( 'get_field' ) ) ? get_field( 'onup_' . $key, $pid ) : null;
	$v   = is_scalar( $v ) ? trim( (string) $v ) : '';
	return '' === $v ? (string) ( $fields[ $key ]['default'] ?? '' ) : $v;
}

function onup_ct_lines( $key ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', onup_ct_field( $key ) ) ), 'strlen' ) );
}

function onup_ct_dir() {
	$up  = wp_upload_dir( null, false );
	$dir = trailingslashit( $up['basedir'] ) . 'onup-contact';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	// Block direct access (Apache/LiteSpeed). Files are only sent through the admin download link.
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		@file_put_contents( $dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		@file_put_contents( $dir . '/index.php', "<?php // Silence.\n" );
	}
	return $dir;
}

/* ---------- messages post type (WP Admin > Messages) ---------- */

add_action( 'init', function () {
	register_post_type( 'onup_message', array(
		'labels'          => array(
			'name'          => 'Messages',
			'singular_name' => 'Message',
			'menu_name'     => 'Messages',
			'all_items'     => 'All messages',
			'edit_item'     => 'Message',
			'search_items'  => 'Search messages',
			'not_found'     => 'No messages yet. Messages from the contact form show up here.',
			'not_found_in_trash' => 'No messages in the bin.',
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'show_in_rest'    => false,
		'menu_position'   => 26,
		'menu_icon'       => 'dashicons-email-alt',
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
		'rewrite'         => false,
		'query_var'       => false,
	) );
} );

// Unread count bubble next to "Messages".
add_action( 'admin_menu', function () {
	global $menu;
	$n = (int) ( new WP_Query( array(
		'post_type' => 'onup_message', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 1,
		'no_found_rows' => false, 'meta_query' => array( array( 'key' => '_onup_read', 'compare' => 'NOT EXISTS' ) ),
	) ) )->found_posts;
	if ( ! $n || ! is_array( $menu ) ) { return; }
	foreach ( $menu as $i => $item ) {
		if ( 'edit.php?post_type=onup_message' === ( $item[2] ?? '' ) ) {
			$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . $n . '</span></span>';
		}
	}
}, 99 );

add_filter( 'manage_onup_message_posts_columns', function () {
	return array(
		'cb'         => '<input type="checkbox">',
		'title'      => 'From',
		'onup_email' => 'Email',
		'onup_need'  => 'Needs',
		'onup_budget'=> 'Budget',
		'onup_mail'  => 'Email sent',
		'onup_date'  => 'Received',
	);
} );

add_action( 'manage_onup_message_posts_custom_column', function ( $col, $id ) {
	switch ( $col ) {
		case 'onup_email':
			$e = get_post_meta( $id, '_onup_email', true );
			echo '<a href="mailto:' . esc_attr( $e ) . '">' . esc_html( $e ) . '</a>';
			break;
		case 'onup_need':
			echo esc_html( implode( ', ', (array) get_post_meta( $id, '_onup_types', true ) ) );
			break;
		case 'onup_budget':
			echo esc_html( get_post_meta( $id, '_onup_budget', true ) ?: '–' );
			break;
		case 'onup_date':
			echo esc_html( get_the_date( 'j M Y', $id ) ) . '<br><span class="description">' . esc_html( get_the_time( 'g:i a', $id ) ) . '</span>';
			break;
		case 'onup_mail':
			echo get_post_meta( $id, '_onup_mailed', true ) ? 'Yes' : '<span style="color:#b32d2e">No, read it here</span>';
			break;
	}
}, 10, 2 );

// Bold title for unread messages.
add_filter( 'post_class', function ( $classes, $class, $id ) {
	if ( is_admin() && 'onup_message' === get_post_type( $id ) && ! get_post_meta( $id, '_onup_read', true ) ) { $classes[] = 'onup-unread'; }
	return $classes;
}, 10, 3 );
add_action( 'admin_head-edit.php', function () {
	if ( 'onup_message' !== ( $_GET['post_type'] ?? '' ) ) { return; }
	echo '<style>.onup-unread .row-title{font-weight:700}.onup-unread .row-title::before{content:"";display:inline-block;width:8px;height:8px;border-radius:50%;background:#2271b1;margin-right:6px;vertical-align:middle}</style>';
} );

// No "Quick Edit" for messages.
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'onup_message' === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'] );
		if ( isset( $actions['edit'] ) ) { $actions['edit'] = str_replace( '>Edit<', '>Open<', $actions['edit'] ); }
	}
	return $actions;
}, 10, 2 );

// Message screen: read-only details + reply button.
add_action( 'add_meta_boxes_onup_message', function ( $post ) {
	update_post_meta( $post->ID, '_onup_read', 1 );
	remove_meta_box( 'slugdiv', 'onup_message', 'normal' );
	add_meta_box( 'onup_msg', 'Message', 'onup_ct_metabox', 'onup_message', 'normal', 'high' );
} );

function onup_ct_metabox( $post ) {
	$m     = function ( $k ) use ( $post ) { return get_post_meta( $post->ID, '_onup_' . $k, true ); };
	$email = $m( 'email' );
	$rows  = array(
		'Name'     => esc_html( $m( 'name' ) ),
		'Email'    => '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>',
		'Needs'    => esc_html( implode( ', ', (array) $m( 'types' ) ) ),
		'Budget'   => esc_html( $m( 'budget' ) ?: '–' ),
		'Timeline' => esc_html( $m( 'timeline' ) ?: '–' ),
	);
	$link = $m( 'link' );
	if ( $link ) {
		$href          = preg_match( '#^https?://#i', $link ) ? $link : 'https://' . $link;
		$rows['Link']  = '<a href="' . esc_url( $href ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $link ) . '</a>';
	}
	if ( $m( 'file' ) ) {
		$url          = wp_nonce_url( admin_url( 'admin-post.php?action=onup_msg_file&id=' . $post->ID ), 'onup_msg_file_' . $post->ID );
		$rows['File'] = '<a class="button button-small" href="' . esc_url( $url ) . '">Download ' . esc_html( $m( 'file_name' ) ) . '</a> <span class="description">' . esc_html( size_format( (int) $m( 'file_size' ) ) ) . '</span>';
	}
	$rows['Received'] = esc_html( get_the_date( 'j M Y, g:i a', $post ) . ' (' . wp_timezone_string() . ')' );
	$rows['Email sent'] = $m( 'mailed' ) ? 'Yes' : '<span style="color:#b32d2e">No. The email to you failed, so this screen is the only copy.</span>';

	echo '<table class="form-table" role="presentation" style="margin-top:0">';
	foreach ( $rows as $k => $v ) {
		echo '<tr><th scope="row" style="padding:10px 10px 10px 0;width:120px">' . esc_html( $k ) . '</th><td style="padding:10px 0">' . $v . '</td></tr>'; // phpcs:ignore -- escaped above.
	}
	echo '</table>';
	echo '<div style="margin:6px 0 16px;padding:16px 18px;background:#f6f7f7;border-radius:6px;white-space:pre-wrap;line-height:1.6;font-size:14px">' . esc_html( $post->post_content ) . '</div>';
	$subject = 'Re: your project brief';
	echo '<p><a class="button button-primary" href="mailto:' . esc_attr( $email ) . '?subject=' . rawurlencode( $subject ) . '">Reply by email</a></p>';
	echo '<style>#titlediv #title{pointer-events:none;background:#f6f7f7}#submitdiv .misc-pub-section.misc-pub-post-status,#submitdiv .misc-pub-visibility,#submitdiv #minor-publishing-actions,#submitdiv .edit-timestamp{display:none}</style>';
}

// Download an attachment (admins only).
add_action( 'admin_post_onup_msg_file', function () {
	$id = (int) ( $_GET['id'] ?? 0 );
	check_admin_referer( 'onup_msg_file_' . $id );
	if ( ! $id || 'onup_message' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) { wp_die( 'Not allowed.', 403 ); }
	$file = basename( (string) get_post_meta( $id, '_onup_file', true ) );
	$path = onup_ct_dir() . '/' . $file;
	if ( ! $file || ! is_readable( $path ) ) { wp_die( 'The file is not there any more.', 404 ); }
	$name = sanitize_file_name( (string) get_post_meta( $id, '_onup_file_name', true ) ) ?: $file;
	nocache_headers();
	header( 'Content-Type: application/octet-stream' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path );
	exit;
} );

// Remove the attachment when a message is deleted for good.
add_action( 'before_delete_post', function ( $id ) {
	if ( 'onup_message' !== get_post_type( $id ) ) { return; }
	$file = basename( (string) get_post_meta( $id, '_onup_file', true ) );
	if ( $file ) { @unlink( onup_ct_dir() . '/' . $file ); }
} );

require_once __DIR__ . '/contact-admin.php';

/* ---------- form endpoint: POST /wp-json/onup/v1/contact ---------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'onup/v1', '/contact', array(
		'methods'             => 'POST',
		'callback'            => 'onup_ct_submit',
		'permission_callback' => '__return_true',
	) );
} );

function onup_ct_reply( $ok, $message = '', $status = 200 ) {
	$ajax = ! empty( $_SERVER['HTTP_X_ONUP_AJAX'] );
	if ( ! $ajax ) {
		// Browser without JavaScript: go back to the page.
		if ( $ok ) { wp_safe_redirect( home_url( '/contact/#sent' ), 303 ); exit; }
		wp_die( esc_html( $message ) . ' <a href="' . esc_url( home_url( '/contact/' ) ) . '">Go back</a>', 'Message not sent', array( 'response' => $status ) );
	}
	return new WP_REST_Response( array( 'ok' => $ok, 'message' => $message ), $status );
}

function onup_ct_submit( WP_REST_Request $req ) {
	$p   = $req->get_body_params();
	$str = function ( $k, $max ) use ( $p ) {
		$v = isset( $p[ $k ] ) && is_scalar( $p[ $k ] ) ? (string) $p[ $k ] : '';
		return mb_substr( trim( $v ), 0, $max );
	};

	// Bots: filled the hidden field or sent the form in under 2.5 seconds. Pretend it worked.
	if ( '' !== $str( 'website', 200 ) || ( isset( $p['t'] ) && (int) $p['t'] < 2500 ) ) {
		return onup_ct_reply( true );
	}

	// At most 5 messages per hour from one address.
	// Visitor address. Behind a CDN (Hostinger CDN, Cloudflare) REMOTE_ADDR is the CDN, so look at its headers first.
	$ip = '';
	foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ) as $h ) {
		$c = trim( explode( ',', (string) ( $_SERVER[ $h ] ?? '' ) )[0] );
		if ( filter_var( $c, FILTER_VALIDATE_IP ) ) { $ip = $c; break; }
	}
	$rkey = 'onup_ct_' . md5( $ip . wp_salt( 'nonce' ) );
	$hits = (int) get_transient( $rkey );
	if ( $hits >= 5 ) {
		return onup_ct_reply( false, 'Too many messages in a short time. Please wait a little, or email me directly.', 429 );
	}

	$name     = sanitize_text_field( $str( 'name', 100 ) );
	$email    = sanitize_email( $str( 'email', 150 ) );
	$message  = sanitize_textarea_field( $str( 'message', 5000 ) );
	$link     = sanitize_text_field( $str( 'link', 500 ) );
	$types_in = isset( $p['type'] ) ? (array) $p['type'] : array();
	$allowed  = onup_ct_lines( 'contact_types' );
	$types    = array_values( array_intersect( $allowed, array_map( 'sanitize_text_field', array_filter( $types_in, 'is_scalar' ) ) ) );
	$budget   = in_array( $str( 'budget', 100 ), onup_ct_lines( 'contact_budgets' ), true ) ? $str( 'budget', 100 ) : '';
	$timeline = in_array( $str( 'timeline', 100 ), onup_ct_lines( 'contact_timelines' ), true ) ? $str( 'timeline', 100 ) : '';

	if ( mb_strlen( $name ) < 2 )         { return onup_ct_reply( false, 'Please add your name.', 400 ); }
	if ( ! is_email( $email ) )           { return onup_ct_reply( false, 'Please add a valid email address.', 400 ); }
	if ( mb_strlen( $message ) < 20 )     { return onup_ct_reply( false, 'Please write a few words about the project.', 400 ); }
	if ( ! $types )                       { return onup_ct_reply( false, 'Please pick what you need.', 400 ); }

	// Optional attachment.
	$file = null;
	$up   = $req->get_file_params()['file'] ?? null;
	if ( $up && UPLOAD_ERR_NO_FILE !== (int) $up['error'] ) {
		if ( UPLOAD_ERR_OK !== (int) $up['error'] || ! is_uploaded_file( $up['tmp_name'] ) ) {
			return onup_ct_reply( false, 'The file could not be uploaded. Please add a link to it instead.', 400 );
		}
		if ( (int) $up['size'] > ONUP_CT_MAX_FILE ) {
			return onup_ct_reply( false, 'The file is larger than 10 MB. Please add a link to it instead.', 400 );
		}
		$ext   = strtolower( pathinfo( (string) $up['name'], PATHINFO_EXTENSION ) );
		$check = wp_check_filetype_and_ext( $up['tmp_name'], $up['name'] );
		if ( ! in_array( $ext, ONUP_CT_EXTS, true ) || ( ! $check['ext'] && 'txt' !== $ext ) ) {
			return onup_ct_reply( false, 'This file type is not allowed. Use PDF, an image, DOC, TXT or ZIP.', 400 );
		}
		$stored = wp_generate_password( 24, false ) . '.' . $ext;
		if ( ! @move_uploaded_file( $up['tmp_name'], onup_ct_dir() . '/' . $stored ) ) {
			return onup_ct_reply( false, 'The file could not be saved. Please add a link to it instead.', 500 );
		}
		$file = array( 'stored' => $stored, 'name' => sanitize_file_name( (string) $up['name'] ), 'size' => (int) $up['size'] );
	}

	set_transient( $rkey, $hits + 1, HOUR_IN_SECONDS );

	// 1) Save it.
	$id = wp_insert_post( array(
		'post_type'    => 'onup_message',
		'post_status'  => 'publish',
		'post_title'   => $name . ' · ' . implode( ', ', $types ),
		'post_content' => $message,
	), true );
	if ( is_wp_error( $id ) ) {
		if ( $file ) { @unlink( onup_ct_dir() . '/' . $file['stored'] ); }
		return onup_ct_reply( false, 'The message could not be saved.', 500 );
	}
	$meta = array( 'name' => $name, 'email' => $email, 'types' => $types, 'budget' => $budget, 'timeline' => $timeline, 'link' => $link,
		'ip' => wp_privacy_anonymize_ip( $ip ), 'ua' => mb_substr( sanitize_text_field( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ), 0, 255 ) );
	if ( $file ) { $meta += array( 'file' => $file['stored'], 'file_name' => $file['name'], 'file_size' => $file['size'] ); }
	foreach ( $meta as $k => $v ) { update_post_meta( $id, '_onup_' . $k, $v ); }

	// 2) Email it to me. Reply-To is the sender, so "Reply" in the mail app goes to them.
	$to    = onup_ct_opt( 'to' );
	$to    = is_email( $to ) ? $to : onup_ct_field( 'contact_to' );
	$to    = is_email( $to ) ? $to : onup_ct_field( 'email' );
	$to    = is_email( $to ) ? $to : get_option( 'admin_email' );
	$clean = function ( $s ) { return trim( str_replace( array( "\r", "\n", '"', '<', '>' ), ' ', $s ) ); };
	$body  = "New project brief from onuproy.dev/contact/\n\n"
		. "Name: {$name}\nEmail: {$email}\nNeeds: " . implode( ', ', $types ) . "\n"
		. 'Budget: ' . ( $budget ?: '-' ) . "\nTimeline: " . ( $timeline ?: '-' ) . "\n"
		. ( $link ? "Link: {$link}\n" : '' )
		. ( $file ? "File: {$file['name']} (attached)\n" : '' )
		. "\n{$message}\n\n---\nAlso saved in WP Admin > Messages: " . admin_url( 'post.php?post=' . $id . '&action=edit' ) . "\n";
	$headers = array( 'Reply-To: "' . $clean( $name ) . '" <' . $email . '>' );
	// name => path, so the attachment keeps its original file name (WordPress 6.2+).
	$attach  = $file ? array( $file['name'] => onup_ct_dir() . '/' . $file['stored'] ) : array();
	$sent    = wp_mail( $to, 'New project brief: ' . $clean( $name ) . ' (' . implode( ', ', $types ) . ')', $body, $headers, $attach );
	update_post_meta( $id, '_onup_mailed', $sent ? 1 : 0 );

	return onup_ct_reply( true );
}
