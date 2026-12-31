<?php
/**
 * Site Guard: hardening.
 *
 * On every site:
 * - XML-RPC is switched off entirely. Its login methods would let bots guess
 *   passwords around the Turnstile/reCAPTCHA login check (Settings → Site
 *   Guard), and system.multicall lets them try hundreds per request.
 *   The block editor and apps use the REST API instead. Jetpack is the one
 *   exception, when it's allowed under Settings → Site Guard.
 * - Pingbacks and trackbacks are off, both ways: none are received
 *   (wp-trackback.php refuses them) and none are sent when you publish.
 *   They're almost entirely spam today. (Webmentions, which use the REST API,
 *   are a separate feature a theme can add.)
 * - Application passwords are switched off. They let apps sign in through the
 *   REST API with a separate password that skips the login check.
 * - Usernames aren't published: no REST user list for visitors, no author
 *   archives or ?author= redirects, no author links in oEmbed data, no
 *   usernames in comment markup, no users sitemap, and neither the login page
 *   nor the lost-password form says whether a username or email address exists.
 * - Security headers on front-end pages (see site_guard_send_security_headers()),
 *   and no WordPress version in the page source.
 *
 * Depending on the theme's settings (site-guard.php):
 * - 'blog' => false: category, tag, and date archives return a real 404, and
 *   post feeds send visitors to the homepage.
 * - Site search (Settings → Reading, on by default): when switched off,
 *   search results return a real 404 and search forms print nothing.
 */

defined( 'ABSPATH' ) || exit;


// ── XML-RPC: OFF ──────────────────────────────────────────────
add_filter( 'xmlrpc_enabled', '__return_false' ); // Login-based methods refuse to run, with or without Jetpack.
remove_action( 'wp_head', 'rsd_link' );           // Don't advertise the endpoint.

/**
 * Whether Jetpack may use xmlrpc.php: the box is checked (Settings → Site
 * Guard, off by default) and Jetpack, or another plugin that uses its
 * connection, is active. Deactivating it closes xmlrpc.php again.
 */
function site_guard_jetpack_allowed() {
	return '1' === (string) get_option( 'site_guard_jetpack', '0' )
		&& class_exists( 'Automattic\Jetpack\Connection\Manager' );
}

/**
 * No methods at all (incl. via system.multicall), or only Jetpack's own when
 * it's allowed. Jetpack registers those for its own requests only, and checks
 * that they come from WordPress.com. Runs last, so nothing can add one back.
 */
function site_guard_xmlrpc_methods( $methods ) {
	if ( ! site_guard_jetpack_allowed() ) {
		return array();
	}
	return array_filter( (array) $methods, function ( $name ) {
		return 0 === strpos( (string) $name, 'jetpack.' );
	}, ARRAY_FILTER_USE_KEY );
}
add_filter( 'xmlrpc_methods', 'site_guard_xmlrpc_methods', PHP_INT_MAX );

/**
 * Answer any request to xmlrpc.php with 403 before it's processed, unless
 * Jetpack is allowed. Its health check also loads the plain address, so the
 * limit is then on the methods above, not on the request.
 */
function site_guard_block_xmlrpc_requests() {
	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST && ! site_guard_jetpack_allowed() ) {
		status_header( 403 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo 'XML-RPC is disabled on this site.';
		exit;
	}
}
add_action( 'init', 'site_guard_block_xmlrpc_requests', 0 );


// ── PINGBACKS AND TRACKBACKS: OFF ─────────────────────────────
function site_guard_remove_trackback_support() {
	foreach ( get_post_types() as $post_type ) {
		remove_post_type_support( $post_type, 'trackbacks' );
	}
}
add_action( 'init', 'site_guard_remove_trackback_support', 100 );

// Every post reports pings as closed (wp-trackback.php and pingbacks are refused).
add_filter( 'pings_open', '__return_false', 20 );

// New content defaults to closed, and linked articles aren't pinged (without
// changing the saved settings).
function site_guard_closed_status() {
	return 'closed';
}
add_filter( 'pre_option_default_ping_status', 'site_guard_closed_status' );
add_filter( 'pre_option_default_pingback_flag', '__return_zero' );

// Nothing is sent on publish. Enclosures and update services ("generic_ping")
// are left as they are.
remove_action( 'do_all_pings', 'do_all_pingbacks', 10 );
remove_action( 'do_all_pings', 'do_all_trackbacks', 10 );

// Don't advertise a pingback endpoint.
function site_guard_remove_pingback_header( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
}
add_filter( 'wp_headers', 'site_guard_remove_pingback_header' );


// ── APPLICATION PASSWORDS: OFF ────────────────────────────────
// Removes the Application Passwords section from user profiles and refuses
// sign-ins that use one. Return true here to turn them back on for an app.
add_filter( 'wp_is_application_passwords_available', '__return_false' );


// ── USERNAMES STAY PRIVATE ────────────────────────────────────
/**
 * No REST user routes for logged-out visitors. Logged-in editors keep them
 * (the block editor uses them for the author picker).
 */
function site_guard_hide_rest_users( $endpoints ) {
	if ( is_user_logged_in() ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
}
add_filter( 'rest_endpoints', 'site_guard_hide_rest_users' );

// oEmbed data would otherwise include the author's name and /author/<username>/ link.
function site_guard_oembed_without_author( $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
}
add_filter( 'oembed_response_data', 'site_guard_oembed_without_author' );

// WordPress puts comment-author-<username> in the class of a registered user's comment.
function site_guard_comment_class_without_username( $classes ) {
	return array_values( array_filter( (array) $classes, function ( $class ) {
		return 0 !== strpos( (string) $class, 'comment-author-' );
	} ) );
}
add_filter( 'comment_class', 'site_guard_comment_class_without_username', 99 );

// No users sitemap (it lists /author/<username>/ URLs).
function site_guard_no_users_sitemap( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'site_guard_no_users_sitemap', 10, 2 );

/**
 * Same message whether the username or the password was wrong, so the login
 * form can't be used to test which usernames exist. Other errors (empty
 * fields, the spam check) are left as they are.
 */
function site_guard_generic_login_errors( $errors ) {
	if ( ! is_wp_error( $errors ) ) {
		return $errors;
	}
	$revealing = array( 'invalid_username', 'invalid_email', 'incorrect_password' );
	if ( ! array_intersect( $revealing, $errors->get_error_codes() ) ) {
		return $errors;
	}
	foreach ( $revealing as $code ) {
		$errors->remove( $code );
	}
	$errors->add( 'site_guard_login_failed', __( '<strong>Error:</strong> The username, email address, or password is incorrect.', 'site-guard' ) );
	return $errors;
}
add_filter( 'wp_login_errors', 'site_guard_generic_login_errors' );

/**
 * The "Lost your password?" form shouldn't reveal accounts either. Core says
 * "There is no account with that username or email address" for an unknown
 * one but sends a real one to "Check your email", and it never runs the
 * login-errors filter above on that screen. So an unknown account gets the
 * same "Check your email" page, with no email sent. Other errors (empty
 * field, too many requests, the spam check) still show, without the "no
 * account" line. Only on wp-login.php: plugins that call retrieve_password()
 * themselves get the error back as usual.
 */
function site_guard_generic_lost_password( $errors, $user_data ) {
	if ( $user_data || 'wp-login.php' !== $GLOBALS['pagenow'] ) {
		return $errors;
	}
	$errors->remove( 'invalid_email' ); // Core adds it for an unknown email before this runs.
	if ( $errors->has_errors() ) {
		return $errors;
	}
	// Same destination core uses after a real reset request.
	$redirect_to = ! empty( $_REQUEST['redirect_to'] ) && is_string( $_REQUEST['redirect_to'] ) ? wp_unslash( $_REQUEST['redirect_to'] ) : 'wp-login.php?checkemail=confirm'; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- core's lost-password form has no nonce; wp_safe_redirect() validates it.
	wp_safe_redirect( $redirect_to );
	exit;
}
add_filter( 'lostpassword_errors', 'site_guard_generic_lost_password', 99, 2 );


// ── PAGES A SITE DOESN'T NEED ─────────────────────────────────
/**
 * Whether site search is switched on (Settings → Reading). On by default.
 */
function site_guard_search_enabled() {
	return '1' === (string) get_option( 'site_guard_search', '1' );
}

/**
 * Author archives always 404. Without a blog, category/tag/date archives
 * 404 too and post feeds go home; with search off, so do search results.
 *
 * Runs before WordPress's canonical redirect (priority 10), which would
 * otherwise turn ?author=1 into a redirect that reveals /author/<username>/.
 */
function site_guard_unwanted_pages() {
	if ( is_admin() ) {
		return;
	}
	$blog = site_guard_config( 'blog' );

	// Post feeds have nothing in them without a blog. (Comment feeds: comments-off.php.)
	if ( ! $blog && is_feed() && ! is_comment_feed() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	$not_found = is_author()
		|| ( ! $blog && ( is_category() || is_tag() || is_date() ) )
		|| ( is_search() && ! site_guard_search_enabled() );

	if ( $not_found ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}
add_action( 'template_redirect', 'site_guard_unwanted_pages', 1 );

// Belt and braces: never let the canonical redirect turn ?author=1 into
// /author/<username>/. Checks the query vars, since set_404() above clears is_author().
function site_guard_no_author_canonical( $redirect_url ) {
	return get_query_var( 'author' ) || get_query_var( 'author_name' ) ? false : $redirect_url;
}
add_filter( 'redirect_canonical', 'site_guard_no_author_canonical' );

// Without a blog there are no post or category feeds to advertise in <head>.
function site_guard_feed_links() {
	if ( ! site_guard_config( 'blog' ) ) {
		remove_action( 'wp_head', 'feed_links', 2 );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
	}
}
add_action( 'wp', 'site_guard_feed_links' );

// Search switched off: search forms (get_search_form(), the Search block) print nothing.
function site_guard_hide_search_form( $form ) {
	return site_guard_search_enabled() ? $form : '';
}
add_filter( 'get_search_form', 'site_guard_hide_search_form', 99 );
function site_guard_hide_search_block( $content ) {
	return site_guard_search_enabled() ? $content : '';
}
add_filter( 'render_block_core/search', 'site_guard_hide_search_block', 99 );

/**
 * Which post types search covers, e.g. to leave posts out of a site with no
 * blog: add_filter( 'site_guard_search_post_types', fn() => array( 'page' ) ).
 * By default WordPress searches every public type not excluded from search.
 */
function site_guard_search_scope( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}
	$types = apply_filters( 'site_guard_search_post_types', null );
	if ( is_array( $types ) && $types ) {
		$query->set( 'post_type', array_values( $types ) );
	}
}
add_action( 'pre_get_posts', 'site_guard_search_scope' );

/**
 * The switch, under Settings → Reading.
 */
function site_guard_register_search_setting() {
	register_setting(
		'reading',
		'site_guard_search',
		array(
			'type'              => 'string',
			'default'           => '1',
			'sanitize_callback' => 'site_guard_sanitize_search_setting',
			'show_in_rest'      => false,
		)
	);
	add_settings_field(
		'site_guard_search',
		__( 'Site search', 'site-guard' ),
		'site_guard_render_search_setting',
		'reading',
		'default',
		array( 'label_for' => 'site_guard_search' )
	);
}
add_action( 'admin_init', 'site_guard_register_search_setting' );

function site_guard_sanitize_search_setting( $value ) {
	return empty( $value ) ? '0' : '1';
}

function site_guard_render_search_setting() {
	?>
	<input type="hidden" name="site_guard_search" value="0">
	<label><input type="checkbox" id="site_guard_search" name="site_guard_search" value="1" <?php checked( site_guard_search_enabled() ); ?>> <?php esc_html_e( 'Let visitors search this site', 'site-guard' ); ?></label>
	<p class="description"><?php esc_html_e( 'When this is off, search results pages show "not found" and search boxes are hidden.', 'site-guard' ); ?></p>
	<?php
}


// ── SECURITY HEADERS ──────────────────────────────────────────
// Don't advertise the exact WordPress version.
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
add_filter( 'the_generator', '__return_empty_string' );

/**
 * Headers on every front-end page.
 *
 * Filters:
 *  - site_guard_content_security_policy: a Content-Security-Policy to send
 *    (default '': none). site_guard_captcha_csp_sources() lists what
 *    Turnstile/reCAPTCHA need.
 *  - site_guard_hsts: the Strict-Transport-Security value, sent on HTTPS
 *    (default one year, subdomains included; '' sends none). With
 *    includeSubDomains, every subdomain must serve HTTPS.
 */
function site_guard_send_security_headers() {
	header_remove( 'X-Powered-By' ); // The PHP version (admin pages and core's readme.html are a host setting).
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );

	$csp = (string) apply_filters( 'site_guard_content_security_policy', '' );
	if ( '' !== $csp ) {
		header( 'Content-Security-Policy: ' . $csp );
	}
	if ( is_ssl() ) {
		$hsts = (string) apply_filters( 'site_guard_hsts', 'max-age=31536000; includeSubDomains' );
		if ( '' !== $hsts ) {
			header( 'Strict-Transport-Security: ' . $hsts );
		}
	}
}
add_action( 'send_headers', 'site_guard_send_security_headers' );
