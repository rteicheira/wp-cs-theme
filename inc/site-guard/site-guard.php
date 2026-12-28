<?php
/**
 * Site Guard: hardening and spam protection for a WordPress theme.
 *
 * Version: 1.0.1
 * License: GNU General Public License v3
 *
 * Drop this folder into a theme (e.g. inc/site-guard/), then in functions.php:
 *
 *     require_once get_template_directory() . '/inc/site-guard/site-guard.php';
 *     add_theme_support( 'site-guard', array(
 *         'blog'     => false, // Category/tag/date archives and post feeds.
 *         'comments' => false, // Visitor comments (off: comments-off.php closes them everywhere).
 *     ) );
 *
 * Site search is a setting, not code: Settings → Reading → Site search
 * (on by default).
 *
 * Every file in this folder is identical in every theme that uses it: theme
 * differences live in the add_theme_support() call above and in the filters
 * listed in README.md, never in these files.
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'SITE_GUARD_VERSION' ) ) {
	return; // Already loaded (e.g. by a parent theme).
}

define( 'SITE_GUARD_VERSION', '1.0.1' );
define( 'SITE_GUARD_DIR', __DIR__ );

/**
 * The theme's Site Guard settings, or one of them.
 *
 * Keys:
 *  - blog          (bool)   Category/tag/date archives and post feeds. Default false.
 *  - comments      (bool)   Visitor comments. Default false.
 *  - registration  (bool)   "Anyone can register" stays available. Default false.
 *  - legacy_option (string) Spam-protection option saved by an older copy of
 *                           these files, copied over once. Default ''.
 *
 * @param string|null $key One setting, or null for all of them.
 * @return mixed
 */
function site_guard_config( $key = null ) {
	$support = get_theme_support( 'site-guard' );
	$args    = ( is_array( $support ) && isset( $support[0] ) && is_array( $support[0] ) ) ? $support[0] : array();
	$config  = wp_parse_args(
		(array) apply_filters( 'site_guard_config', $args ),
		array(
			'blog'          => false,
			'comments'      => false,
			'registration'  => false,
			'legacy_option' => '',
		)
	);
	if ( null === $key ) {
		return $config;
	}
	return isset( $config[ $key ] ) ? $config[ $key ] : null;
}

/**
 * URL of this folder, whether it sits in a parent theme, a child theme, or a plugin.
 */
function site_guard_url() {
	$dir = wp_normalize_path( SITE_GUARD_DIR );
	foreach ( array(
		array( get_template_directory(), get_template_directory_uri() ),
		array( get_stylesheet_directory(), get_stylesheet_directory_uri() ),
	) as $theme ) {
		$root = wp_normalize_path( $theme[0] );
		if ( 0 === strpos( $dir, $root . '/' ) ) {
			return $theme[1] . substr( $dir, strlen( $root ) );
		}
	}
	return plugins_url( '', SITE_GUARD_DIR . '/site-guard.php' );
}

/**
 * Cache-busting version for a file in this folder: its modification time.
 */
function site_guard_asset_version( $relative_path ) {
	$file = SITE_GUARD_DIR . '/' . ltrim( $relative_path, '/' );
	return file_exists( $file ) ? (string) filemtime( $file ) : SITE_GUARD_VERSION;
}

function site_guard_load_textdomain() {
	load_textdomain( 'site-guard', SITE_GUARD_DIR . '/languages/site-guard-' . determine_locale() . '.mo' );
}
add_action( 'init', 'site_guard_load_textdomain', 0 );

require_once SITE_GUARD_DIR . '/hardening.php';
require_once SITE_GUARD_DIR . '/form-guard.php';
require_once SITE_GUARD_DIR . '/spam-protection.php';

/**
 * Comments off: loaded once the theme has declared its settings.
 */
function site_guard_load_comments_off() {
	if ( ! site_guard_config( 'comments' ) ) {
		require_once SITE_GUARD_DIR . '/comments-off.php';
	}
}
add_action( 'after_setup_theme', 'site_guard_load_comments_off', 99 );
