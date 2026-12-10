<?php
/**
 * WP Admin > Messages: submenus (All, Unread, Settings), read/unread actions,
 * and email settings (SMTP) so form emails land in the inbox, not in spam.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- settings ---------- */

function onup_ct_opts() {
	return wp_parse_args( (array) get_option( 'onup_ct_settings', array() ), array(
		'to' => '', 'from_name' => 'Onup Roy Website', 'smtp' => 0, 'host' => 'smtp.gmail.com', 'port' => 587,
		'secure' => 'tls', 'user' => '', 'pass' => '', 'from' => '',
	) );
}
function onup_ct_opt( $k ) { $o = onup_ct_opts(); return $o[ $k ] ?? ''; }

// Use SMTP for every email the site sends (when switched on).
add_action( 'phpmailer_init', function ( $m ) {
	$o = onup_ct_opts();
	if ( empty( $o['smtp'] ) || ! $o['host'] || ! $o['user'] || '' === $o['pass'] ) { return; }
	$m->isSMTP();
	$m->Host       = $o['host'];
	$m->Port       = (int) $o['port'];
	$m->SMTPAuth   = true;
	$m->Username   = $o['user'];
	$m->Password   = $o['pass'];
	$m->SMTPSecure = in_array( $o['secure'], array( 'tls', 'ssl' ), true ) ? $o['secure'] : '';
	$m->Timeout    = 15;
	$from = is_email( $o['from'] ) ? $o['from'] : ( is_email( $o['user'] ) ? $o['user'] : '' );
	if ( $from ) {
		$m->setFrom( $from, $o['from_name'] ?: 'Onup Roy Website', false );
		$m->Sender = $from; // envelope sender, so no "via" another server
	}
}, PHP_INT_MAX ); // run last, so no other plugin can switch it back to the server's mail()

// Nicer sender name for form emails even without SMTP.
add_filter( 'wp_mail_from_name', function ( $name ) {
	return ( 'WordPress' === $name ) ? ( onup_ct_opt( 'from_name' ) ?: $name ) : $name;
} );

/* ---------- submenus ---------- */

add_action( 'admin_menu', function () {
	$parent = 'edit.php?post_type=onup_message';
	add_submenu_page( $parent, 'Unread messages', 'Unread', 'edit_posts', 'edit.php?post_type=onup_message&onup_view=unread', '', 1 );
	add_submenu_page( $parent, 'Message settings', 'Settings', 'manage_options', 'onup-messages-settings', 'onup_ct_settings_page', 9 );
} );

// Highlight the right submenu item.
add_filter( 'submenu_file', function ( $file ) {
	if ( 'onup_message' === ( $_GET['post_type'] ?? '' ) && 'unread' === ( $_GET['onup_view'] ?? '' ) ) {
		return 'edit.php?post_type=onup_message&onup_view=unread';
	}
	return $file;
} );

// Views: All | Unread | Read (instead of "Published").
add_filter( 'views_edit-onup_message', function ( $views ) {
	$base   = admin_url( 'edit.php?post_type=onup_message' );
	$cur    = $_GET['onup_view'] ?? '';
	$count  = function ( $cmp ) {
		return (int) ( new WP_Query( array( 'post_type' => 'onup_message', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 1,
			'meta_query' => array( array( 'key' => '_onup_read', 'compare' => $cmp ) ) ) ) )->found_posts;
	};
	$unread = $count( 'NOT EXISTS' );
	$read   = $count( 'EXISTS' );
	$link   = function ( $view, $label, $n ) use ( $base, $cur ) {
		$url = $view ? add_query_arg( 'onup_view', $view, $base ) : $base;
		return '<a href="' . esc_url( $url ) . '"' . ( $cur === $view && 'trash' !== ( $_GET['post_status'] ?? '' ) ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span class="count">(' . $n . ')</span></a>';
	};
	$out = array( 'all' => $link( '', 'All', $unread + $read ), 'unread' => $link( 'unread', 'Unread', $unread ), 'read' => $link( 'read', 'Read', $read ) );
	if ( isset( $views['trash'] ) ) { $out['trash'] = $views['trash']; }
	return $out;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'onup_message' !== $q->get( 'post_type' ) ) { return; }
	$v = $_GET['onup_view'] ?? '';
	if ( 'unread' === $v || 'read' === $v ) {
		$q->set( 'meta_query', array( array( 'key' => '_onup_read', 'compare' => 'unread' === $v ? 'NOT EXISTS' : 'EXISTS' ) ) );
	}
} );

/* ---------- mark read / unread ---------- */

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'onup_message' !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) { return $actions; }
	$unread = ! get_post_meta( $post->ID, '_onup_read', true );
	$url    = wp_nonce_url( admin_url( 'admin-post.php?action=onup_msg_mark&to=' . ( $unread ? 'read' : 'unread' ) . '&id=' . $post->ID ), 'onup_msg_mark_' . $post->ID );
	$email  = get_post_meta( $post->ID, '_onup_email', true );
	$new    = array( 'onup_mark' => '<a href="' . esc_url( $url ) . '">' . ( $unread ? 'Mark as read' : 'Mark as unread' ) . '</a>' );
	if ( $email ) { $new['onup_reply'] = '<a href="mailto:' . esc_attr( $email ) . '?subject=' . rawurlencode( 'Re: your project brief' ) . '">Reply</a>'; }
	return array_slice( $actions, 0, 1, true ) + $new + array_slice( $actions, 1, null, true );
}, 20, 2 );

add_action( 'admin_post_onup_msg_mark', function () {
	$id = (int) ( $_GET['id'] ?? 0 );
	check_admin_referer( 'onup_msg_mark_' . $id );
	if ( 'onup_message' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) { wp_die( 'Not allowed.', 403 ); }
	'unread' === ( $_GET['to'] ?? '' ) ? delete_post_meta( $id, '_onup_read' ) : update_post_meta( $id, '_onup_read', 1 );
	wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=onup_message' ) );
	exit;
} );

add_filter( 'bulk_actions-edit-onup_message', function ( $a ) {
	unset( $a['edit'] );
	return array( 'onup_read' => 'Mark as read', 'onup_unread' => 'Mark as unread' ) + $a;
} );
add_filter( 'handle_bulk_actions-edit-onup_message', function ( $redirect, $action, $ids ) {
	if ( ! in_array( $action, array( 'onup_read', 'onup_unread' ), true ) ) { return $redirect; }
	foreach ( $ids as $id ) {
		if ( ! current_user_can( 'edit_post', $id ) ) { continue; }
		'onup_read' === $action ? update_post_meta( $id, '_onup_read', 1 ) : delete_post_meta( $id, '_onup_read' );
	}
	return $redirect;
}, 10, 3 );

/* ---------- settings page ---------- */

add_action( 'admin_post_onup_ct_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.', 403 ); }
	check_admin_referer( 'onup_ct_save' );
	$old = onup_ct_opts();
	$in  = wp_unslash( $_POST['onup'] ?? array() );
	$new = array(
		'to'        => sanitize_email( $in['to'] ?? '' ),
		'from_name' => sanitize_text_field( $in['from_name'] ?? '' ),
		'smtp'      => empty( $in['smtp'] ) ? 0 : 1,
		'host'      => sanitize_text_field( $in['host'] ?? '' ),
		'port'      => absint( $in['port'] ?? 587 ) ?: 587,
		'secure'    => in_array( $in['secure'] ?? '', array( 'tls', 'ssl', '' ), true ) ? $in['secure'] : 'tls',
		'user'      => sanitize_text_field( $in['user'] ?? '' ),
		'from'      => sanitize_email( $in['from'] ?? '' ),
		// Empty password field = keep the saved one. Spaces are removed (Google shows app passwords in groups of 4).
		'pass'      => ( '' === trim( (string) ( $in['pass'] ?? '' ) ) ) ? $old['pass'] : str_replace( ' ', '', (string) $in['pass'] ),
	);
	update_option( 'onup_ct_settings', $new, false );
	$msg = 'saved';
	if ( ! empty( $_POST['test'] ) ) {
		$err = '';
		$cb  = function ( $e ) use ( &$err ) { $err = $e->get_error_message(); };
		add_action( 'wp_mail_failed', $cb );
		$to  = is_email( $new['to'] ) ? $new['to'] : ( is_email( onup_ct_field( 'email' ) ) ? onup_ct_field( 'email' ) : get_option( 'admin_email' ) );
		$how = '';
		$spy = function ( $m ) use ( &$how ) { $how = $m->Mailer . ( 'smtp' === $m->Mailer ? ' via ' . $m->Host . ':' . $m->Port : '' ) . ', from ' . $m->From; };
		add_action( 'phpmailer_init', $spy, PHP_INT_MAX );
		$ok  = wp_mail( $to, 'Test email from onuproy.dev (' . gmdate( 'H:i:s' ) . ')', "This is a test from WP Admin > Messages > Settings.\n\nIf this is in your inbox, contact form emails will arrive there too." );
		remove_action( 'phpmailer_init', $spy, PHP_INT_MAX );
		remove_action( 'wp_mail_failed', $cb );
		$err .= $how ? ' [sent with: ' . $how . ']' : '';
		set_transient( 'onup_ct_test_' . get_current_user_id(), $ok ? 'Test email sent to ' . $to . '. Check the inbox (and spam, the first time).' . $err : 'Test email failed: ' . ( $err ?: 'unknown error' ), 120 );
		$msg = $ok ? 'test_ok' : 'test_fail';
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=onup_message&page=onup-messages-settings&msg=' . $msg ) );
	exit;
} );

function onup_ct_settings_page() {
	$o    = onup_ct_opts();
	$msg  = sanitize_key( $_GET['msg'] ?? '' );
	$test = get_transient( 'onup_ct_test_' . get_current_user_id() );
	$def  = onup_ct_field( 'contact_to' ) ?: onup_ct_field( 'email' );
	echo '<div class="wrap"><h1>Message settings</h1>';
	if ( 'saved' === $msg ) { echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>'; }
	if ( $test && in_array( $msg, array( 'test_ok', 'test_fail' ), true ) ) {
		echo '<div class="notice notice-' . ( 'test_ok' === $msg ? 'success' : 'error' ) . ' is-dismissible"><p>' . esc_html( $test ) . '</p></div>';
		delete_transient( 'onup_ct_test_' . get_current_user_id() );
	}
	$f = function ( $k ) use ( $o ) { return esc_attr( (string) $o[ $k ] ); };
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="onup_ct_save">
		<?php wp_nonce_field( 'onup_ct_save' ); ?>
		<h2>Notifications</h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="onup_to">Send new messages to</label></th>
				<td><input name="onup[to]" id="onup_to" type="email" class="regular-text" value="<?php echo $f( 'to' ); ?>" placeholder="<?php echo esc_attr( $def ); ?>">
				<p class="description">Empty = <?php echo esc_html( $def ); ?>.</p></td></tr>
			<tr><th scope="row"><label for="onup_fn">Sender name</label></th>
				<td><input name="onup[from_name]" id="onup_fn" type="text" class="regular-text" value="<?php echo $f( 'from_name' ); ?>"></td></tr>
		</table>

		<h2>Email delivery (SMTP)</h2>
		<p style="max-width:760px">Without SMTP, the server sends the email itself, and Gmail often puts it in spam. With SMTP, the email is sent through a real mailbox (for example your Gmail) and lands in the inbox.</p>
		<table class="form-table" role="presentation">
			<tr><th scope="row">Use SMTP</th>
				<td><label><input name="onup[smtp]" type="checkbox" value="1" <?php checked( ! empty( $o['smtp'] ) ); ?>> Send all site emails through the mailbox below</label></td></tr>
			<tr><th scope="row"><label for="onup_host">SMTP host</label></th>
				<td><input name="onup[host]" id="onup_host" type="text" class="regular-text" value="<?php echo $f( 'host' ); ?>">
				<p class="description">Gmail: smtp.gmail.com · Hostinger email: smtp.hostinger.com</p></td></tr>
			<tr><th scope="row"><label for="onup_port">Port and security</label></th>
				<td><input name="onup[port]" id="onup_port" type="number" class="small-text" value="<?php echo $f( 'port' ); ?>">
				<select name="onup[secure]"><option value="tls" <?php selected( $o['secure'], 'tls' ); ?>>TLS (port 587)</option><option value="ssl" <?php selected( $o['secure'], 'ssl' ); ?>>SSL (port 465)</option><option value="" <?php selected( $o['secure'], '' ); ?>>None</option></select></td></tr>
			<tr><th scope="row"><label for="onup_user">Username (email address)</label></th>
				<td><input name="onup[user]" id="onup_user" type="text" class="regular-text" autocomplete="off" value="<?php echo $f( 'user' ); ?>"></td></tr>
			<tr><th scope="row"><label for="onup_pass">Password</label></th>
				<td><input name="onup[pass]" id="onup_pass" type="password" class="regular-text" autocomplete="new-password" value="" placeholder="<?php echo $o['pass'] ? 'Saved. Leave empty to keep it.' : ''; ?>">
				<p class="description">Gmail: use an <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">App password</a> (16 letters), not your normal password. It needs 2-Step Verification on.</p></td></tr>
			<tr><th scope="row"><label for="onup_from">From address</label></th>
				<td><input name="onup[from]" id="onup_from" type="email" class="regular-text" value="<?php echo $f( 'from' ); ?>">
				<p class="description">Empty = the username. With Gmail, keep it the same as the username.</p></td></tr>
		</table>
		<p class="submit">
			<button type="submit" class="button button-primary">Save settings</button>
			<button type="submit" name="test" value="1" class="button">Save and send a test email</button>
		</p>
	</form></div>
	<?php
}
