<?php
/**
 * Site Guard: comments off everywhere. Loaded when the theme sets
 * 'comments' => false (site-guard.php).
 *
 * For a site with no blog, an open comment endpoint only invites spam — and,
 * on a practice's site, people posting private details in public.
 *
 * Covers every way in: theme templates, the comment form handler, the REST
 * API, XML-RPC, feeds, the Recent Comments widget, and the admin screens.
 * (Pingbacks and trackbacks are off on every site: hardening.php.)
 *
 * Saved WordPress settings aren't changed, so switching themes restores them.
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Closed everywhere
 * ---------------------------------------------------------------------- */

function site_guard_remove_comment_support() {
	foreach ( get_post_types() as $post_type ) {
		remove_post_type_support( $post_type, 'comments' );
	}
}
add_action( 'init', 'site_guard_remove_comment_support', 100 );

// Every post/page reports comments as closed (blocks wp-comments-post.php,
// REST, and XML-RPC submissions), and nothing existing is displayed.
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'comments_array', '__return_empty_array', 10 );
add_filter( 'get_comments_number', '__return_zero', 20 );

// New content defaults to closed too (without changing the saved settings).
add_filter( 'pre_option_default_comment_status', 'site_guard_closed_status' );

/* -------------------------------------------------------------------------
 * APIs and feeds
 * ---------------------------------------------------------------------- */

// REST API: no comment endpoints for visitors. Logged-in users keep them:
// the block editor's Notes (editorial comments on a page) use this route.
function site_guard_remove_comment_endpoints( $endpoints ) {
	if ( is_user_logged_in() ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/wp/v2/comments' ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
}
add_filter( 'rest_endpoints', 'site_guard_remove_comment_endpoints' );

// Comment feeds: don't advertise them, and send direct visits home.
add_filter( 'feed_links_show_comments_feed', '__return_false' );
remove_action( 'wp_head', 'feed_links_extra', 3 );

function site_guard_redirect_comment_feeds() {
	if ( is_comment_feed() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'site_guard_redirect_comment_feeds', 1 );

/* -------------------------------------------------------------------------
 * Widgets (comment blocks need no handling: with comments closed and none
 * displayed, they render nothing)
 * ---------------------------------------------------------------------- */

function site_guard_unregister_comment_widget() {
	unregister_widget( 'WP_Widget_Recent_Comments' );
}
add_action( 'widgets_init', 'site_guard_unregister_comment_widget', 20 );

/* -------------------------------------------------------------------------
 * Admin
 * ---------------------------------------------------------------------- */

function site_guard_remove_comment_admin_menus() {
	remove_menu_page( 'edit-comments.php' );
	remove_submenu_page( 'options-general.php', 'options-discussion.php' );
}
add_action( 'admin_menu', 'site_guard_remove_comment_admin_menus', 999 );

// Direct visits to the Comments or Discussion screens go to the Dashboard.
function site_guard_redirect_comment_admin_screens() {
	global $pagenow;
	if ( in_array( $pagenow, array( 'edit-comments.php', 'comment.php', 'options-discussion.php' ), true ) ) {
		wp_safe_redirect( admin_url() );
		exit;
	}
}
add_action( 'admin_init', 'site_guard_redirect_comment_admin_screens' );

function site_guard_remove_comment_dashboard_widgets() {
	remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
}
add_action( 'wp_dashboard_setup', 'site_guard_remove_comment_dashboard_widgets' );

function site_guard_remove_comments_admin_bar( WP_Admin_Bar $admin_bar ) {
	$admin_bar->remove_node( 'comments' );
}
add_action( 'admin_bar_menu', 'site_guard_remove_comments_admin_bar', 999 );
