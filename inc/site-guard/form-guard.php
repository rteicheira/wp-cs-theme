<?php
/**
 * Site Guard: anti-spam guard for every form the public can submit.
 *
 * Defenses, cheapest first:
 *  1. Honeypot field: hidden from people; bots fill it in.
 *  2. Signed timestamp: rejects forged, missing, or too-fast submissions.
 *     Unlike a nonce it never expires, so forms keep working on cached pages.
 *  3. Rate limit per visitor (IP), per form.
 *  4. Turnstile / reCAPTCHA when switched on (spam-protection.php).
 *  5. Link check: messages stuffed with links are flagged, never dropped.
 *
 * Forms covered: the theme's own forms (contact forms and the like, see
 * below), comments when the site has them, password-protected pages,
 * password reset, and log in (spam-protection.php). Registration is
 * switched off unless the theme allows it (site-guard.php).
 *
 * Comments: wherever they're open, the comment form gets the same guard, and
 * comments are text only with no website URL (see "COMMENTS" below). Other
 * comment types (pingbacks, trackbacks, webmentions) are left alone.
 *
 * With Wordfence active, the log-in side (page passwords, password reset,
 * and the log-in captcha) is left to Wordfence; the guard on the theme's
 * forms and comments always stays on. See site_guard_defer_to_wordfence().
 *
 * ADDING A NEW PUBLIC FORM — every new form must use this:
 *  1. Inside the <form>, echo site_guard_form_fields( 'my-form' ), and
 *     site_guard_captcha_field_html( 'contact' ) just before the submit button
 *     (for a form sent with JavaScript, see that function).
 *  2. In the handler, first call site_guard_form_check( 'my-form' ) and stop
 *     unless its status is 'ok'.
 *  3. Once the submission is accepted, call site_guard_form_record( 'my-form' ).
 *  4. Treat the 'unverified' and 'links' flags as "deliver, but mark as
 *     possibly spam" — a real person's message should never be lost.
 *
 * The honeypot is wrapped in <div class="site-guard-hp">: the theme's CSS must
 * move it off screen (see README.md).
 */

defined( 'ABSPATH' ) || exit;

const SITE_GUARD_FORM_MIN_SECONDS = 3;   // Faster than this is a bot.
const SITE_GUARD_RATE_LIMIT       = 5;   // Submissions per visitor...
const SITE_GUARD_RATE_WINDOW      = 600; // ...per 10 minutes.
const SITE_GUARD_HONEYPOT_FIELD   = 'site_guard_extra';
const SITE_GUARD_TOKEN_FIELD      = 'site_guard_ts';
const SITE_GUARD_MAX_LINKS        = 2;   // More links than this: flagged as possible spam.


// ── VISITOR IP ────────────────────────────────────────────────
/**
 * The visitor's IP address, for rate limits and the Turnstile check.
 *
 * Behind Cloudflare, REMOTE_ADDR is a Cloudflare server and the visitor is in
 * the CF-Connecting-IP header. Anyone can send that header, so it's only used
 * when the request really comes from a Cloudflare address. Override with
 * add_filter( 'site_guard_trust_cloudflare_ip', '__return_true' ) (or false),
 * and keep the list current with the 'site_guard_cloudflare_ranges' filter
 * (https://www.cloudflare.com/ips/).
 */
function site_guard_client_ip() {
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ), FILTER_VALIDATE_IP ) : false; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated by filter_var.
	$cf_ip  = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? filter_var( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ), FILTER_VALIDATE_IP ) : false; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated by filter_var.
	$remote = $remote ? site_guard_plain_ip( $remote ) : false;
	$cf_ip  = $cf_ip ? site_guard_plain_ip( $cf_ip ) : false;

	if ( $cf_ip ) {
		$from_cloudflare = $remote && site_guard_ip_in_ranges( $remote, site_guard_cloudflare_ranges() );
		if ( apply_filters( 'site_guard_trust_cloudflare_ip', $from_cloudflare ) ) {
			return $cf_ip;
		}
	}
	return $remote ? $remote : '0.0.0.0';
}

/**
 * Some servers report an IPv4 visitor as IPv6 ("::ffff:192.0.2.1"). Returns the
 * plain IPv4 address then, and any other address unchanged.
 */
function site_guard_plain_ip( $ip ) {
	$bin = inet_pton( $ip );
	if ( false !== $bin && 16 === strlen( $bin ) && 0 === strpos( $bin, str_repeat( "\0", 10 ) . "\xff\xff" ) ) {
		return inet_ntop( substr( $bin, 12 ) );
	}
	return $ip;
}

/**
 * Who a rate limit counts: the IPv4 address, or the first half (/64) of an IPv6
 * one. An IPv6 connection usually comes with a whole /64 to pick addresses
 * from, so counting single addresses wouldn't limit anything.
 */
function site_guard_visitor_key() {
	$ip  = site_guard_client_ip();
	$bin = inet_pton( $ip );
	return false !== $bin && 16 === strlen( $bin ) ? inet_ntop( substr( $bin, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64' : $ip;
}

/**
 * Cloudflare's published address ranges.
 */
function site_guard_cloudflare_ranges() {
	return (array) apply_filters(
		'site_guard_cloudflare_ranges',
		array(
			// IPv4.
			'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
			'141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
			'197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
			'104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
			// IPv6.
			'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
			'2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
		)
	);
}

/**
 * Whether an IP (v4 or v6) falls in any of the given CIDR ranges.
 */
function site_guard_ip_in_ranges( $ip, $cidrs ) {
	$ip_bin = inet_pton( $ip );
	if ( false === $ip_bin ) {
		return false;
	}
	foreach ( $cidrs as $cidr ) {
		$parts = explode( '/', $cidr, 2 );
		if ( 2 !== count( $parts ) ) {
			continue;
		}
		$net_bin = inet_pton( $parts[0] );
		if ( false === $net_bin || strlen( $net_bin ) !== strlen( $ip_bin ) ) {
			continue;
		}
		$bits  = (int) $parts[1];
		$match = true;
		for ( $i = 0, $bytes = strlen( $ip_bin ); $i < $bytes; $i++ ) {
			$remaining = $bits - $i * 8;
			if ( $remaining >= 8 ) {
				$mask = 0xff;
			} elseif ( $remaining > 0 ) {
				$mask = 0xff & ( 0xff << ( 8 - $remaining ) );
			} else {
				$mask = 0;
			}
			if ( ( ord( $ip_bin[ $i ] ) & $mask ) !== ( ord( $net_bin[ $i ] ) & $mask ) ) {
				$match = false;
				break;
			}
		}
		if ( $match ) {
			return true;
		}
	}
	return false;
}


// ── SIGNED TIMESTAMP ──────────────────────────────────────────
/**
 * "<unix time>.<hmac>" — printed into each form when it's rendered.
 */
function site_guard_form_token() {
	$time = (string) time();
	return $time . '.' . hash_hmac( 'sha256', $time, wp_salt( 'nonce' ) );
}

/**
 * Seconds since a form token was rendered, or false if it's missing/forged.
 */
function site_guard_form_token_age( $token ) {
	$parts = explode( '.', (string) $token, 2 );
	if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
		return false;
	}
	if ( ! hash_equals( hash_hmac( 'sha256', $parts[0], wp_salt( 'nonce' ) ), $parts[1] ) ) {
		return false;
	}
	return time() - (int) $parts[0];
}


// ── RATE LIMIT ────────────────────────────────────────────────
function site_guard_rate_limit_key( $form_id ) {
	return 'site_guard_rl_' . md5( $form_id . '|' . site_guard_visitor_key() . wp_salt( 'nonce' ) );
}

/**
 * The visitor's submissions so far: how many, and when the count starts over.
 */
function site_guard_rate_limit_state( $form_id ) {
	$state = get_transient( site_guard_rate_limit_key( $form_id ) );
	if ( ! is_array( $state ) || ! isset( $state['count'], $state['until'] ) || $state['until'] <= time() ) {
		return array( 'count' => 0, 'until' => 0 );
	}
	return $state;
}

/**
 * Whether this visitor has used up the form's allowance.
 */
function site_guard_rate_limited( $form_id, $limit = SITE_GUARD_RATE_LIMIT ) {
	return site_guard_rate_limit_state( $form_id )['count'] >= $limit;
}

/**
 * Count one submission (or attempt) against the visitor's allowance. The window
 * runs from the first one; later ones don't extend it.
 */
function site_guard_form_record( $form_id, $window = SITE_GUARD_RATE_WINDOW ) {
	$state = site_guard_rate_limit_state( $form_id );
	if ( ! $state['count'] ) {
		$state['until'] = time() + $window;
	}
	$state['count']++;
	set_transient( site_guard_rate_limit_key( $form_id ), $state, max( 1, $state['until'] - time() ) );
}


// ── FORM MARKUP ───────────────────────────────────────────────
/**
 * Hidden timestamp + honeypot, printed inside the form.
 *
 * @param string $form_id Unique per form on the page (used for the field id).
 */
function site_guard_form_fields( $form_id ) {
	$id = sanitize_html_class( $form_id ) . '-site-guard-extra';
	return '<input type="hidden" name="' . esc_attr( SITE_GUARD_TOKEN_FIELD ) . '" value="' . esc_attr( site_guard_form_token() ) . '">'
		// Spam trap: hidden from people; deliberately not named like anything browsers autofill.
		. '<div class="site-guard-hp" aria-hidden="true">'
		. '<label for="' . esc_attr( $id ) . '">Leave this field empty</label>'
		. '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( SITE_GUARD_HONEYPOT_FIELD ) . '" value="" tabindex="-1" autocomplete="new-password">'
		. '</div>';
}


// ── CHECK ─────────────────────────────────────────────────────
/**
 * Number of links in a piece of text (URLs, www. addresses, BBCode/HTML links).
 */
function site_guard_count_links( $text ) {
	return (int) preg_match_all( '~(?:https?://|www\.|\[url|<a\s)~i', (string) $text );
}

/**
 * Run every check for a submitted form.
 *
 * @param string $form_id Form name, also the rate-limit bucket.
 * @param array  $args {
 *     @type string|false $captcha     Provider action to verify ('contact', 'login', 'comment'), or false.
 *     @type bool         $strict      Refuse a missing captcha token instead of flagging it (log-in style).
 *     @type int          $limit       Submissions allowed per window.
 *     @type int          $min_seconds Minimum time on the page.
 *     @type string       $text        Message text to scan for links.
 * }
 * @return array {
 *     @type string $status 'ok', 'honeypot', 'expired', 'too_fast', 'busy', or 'spam'.
 *     @type array  $flags  'unverified' (captcha couldn't run) and/or 'links' (link-stuffed text).
 * }
 */
function site_guard_form_check( $form_id, $args = array() ) {
	$args   = wp_parse_args(
		$args,
		array(
			'captcha'     => 'contact',
			'strict'      => false,
			'limit'       => SITE_GUARD_RATE_LIMIT,
			'min_seconds' => SITE_GUARD_FORM_MIN_SECONDS,
			'text'        => '',
		)
	);
	$result = array(
		'status' => 'ok',
		'flags'  => array(),
	);

	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- public forms; see file header. Values are only compared.
	// A list instead of text (field[]=…) is never sent by the real form: count it as filled, without PHP's "Array to string conversion" warning.
	$honeypot = isset( $_POST[ SITE_GUARD_HONEYPOT_FIELD ] ) ? ( is_string( $_POST[ SITE_GUARD_HONEYPOT_FIELD ] ) ? wp_unslash( $_POST[ SITE_GUARD_HONEYPOT_FIELD ] ) : 'x' ) : '';
	$token    = isset( $_POST[ SITE_GUARD_TOKEN_FIELD ] ) && is_string( $_POST[ SITE_GUARD_TOKEN_FIELD ] ) ? wp_unslash( $_POST[ SITE_GUARD_TOKEN_FIELD ] ) : '';
	// phpcs:enable

	if ( '' !== $honeypot ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'site guard: honeypot filled on ' . $form_id . ', submission discarded.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
		$result['status'] = 'honeypot';
		return $result;
	}

	$age = site_guard_form_token_age( $token );
	if ( false === $age ) {
		$result['status'] = 'expired';
		return $result;
	}
	if ( $age < $args['min_seconds'] ) {
		$result['status'] = 'too_fast';
		return $result;
	}

	if ( site_guard_rate_limited( $form_id, $args['limit'] ) ) {
		$result['status'] = 'busy';
		return $result;
	}

	if ( $args['captcha'] && site_guard_captcha_protects( $args['captcha'] ) ) {
		$captcha_token = site_guard_captcha_posted_token();
		if ( $args['strict'] && '' === $captcha_token ) {
			$result['status'] = 'spam';
			return $result;
		}
		$verdict = site_guard_captcha_verify( $captcha_token, $args['captcha'] );
		if ( 'fail' === $verdict ) {
			$result['status'] = 'spam';
			return $result;
		}
		if ( 'unverified' === $verdict ) {
			$result['flags'][] = 'unverified';
		}
	}

	if ( '' !== $args['text'] && site_guard_count_links( $args['text'] ) > (int) apply_filters( 'site_guard_max_links', SITE_GUARD_MAX_LINKS ) ) {
		$result['flags'][] = 'links';
	}

	return $result;
}


// ── COMMENTS ──────────────────────────────────────────────────
// Applies wherever comments are open (with 'comments' => false they're closed
// everywhere and none of this runs). Honeypot + timestamp + 5 comments per
// visitor per 10 minutes, checked before the Turnstile/reCAPTCHA check (which
// keeps holding unverified comments for moderation). Logged-in users and
// other comment types (pingbacks, trackbacks, webmentions) are never checked
// here. Link-heavy comments are already held by WordPress (Settings →
// Discussion → "Hold a comment… if it contains 2 or more links").
const SITE_GUARD_COMMENT_LIMIT = 5;

/**
 * A visitor's comment, as opposed to another comment type (pingback,
 * trackback, webmention…), which keeps its own data.
 */
function site_guard_is_regular_comment( $comment_type ) {
	return '' === (string) $comment_type || 'comment' === $comment_type;
}

function site_guard_comment_form_fields( $submit_field ) {
	return is_user_logged_in() ? $submit_field : site_guard_form_fields( 'comment' ) . $submit_field;
}
add_filter( 'comment_form_submit_field', 'site_guard_comment_form_fields', 5 );

function site_guard_guard_comment( $commentdata ) {
	if ( ! did_action( 'pre_comment_on_post' ) || is_user_logged_in() ) {
		return $commentdata;
	}
	if ( ! site_guard_is_regular_comment( isset( $commentdata['comment_type'] ) ? $commentdata['comment_type'] : '' ) ) {
		return $commentdata;
	}

	$check = site_guard_form_check(
		'comment',
		array(
			'captcha' => false, // site_guard_captcha_check_comment() handles it, holding unverified comments.
			'limit'   => SITE_GUARD_COMMENT_LIMIT,
		)
	);
	if ( 'ok' === $check['status'] ) {
		site_guard_form_record( 'comment' );
		return $commentdata;
	}

	$messages = array(
		'busy'    => __( 'You\'ve posted several comments in a short time. Please wait a few minutes, then try again.', 'site-guard' ),
		'expired' => __( 'This page was open too long or didn\'t load fully. Please go back, refresh the page, and post your comment again.', 'site-guard' ),
	);
	wp_die(
		esc_html( isset( $messages[ $check['status'] ] ) ? $messages[ $check['status'] ] : __( 'Your comment couldn\'t be verified as coming from a person. Please go back and try again.', 'site-guard' ) ),
		esc_html__( 'Comment not posted', 'site-guard' ),
		array(
			'response'  => 'busy' === $check['status'] ? 429 : 403,
			'back_link' => true,
		)
	);
}
add_filter( 'preprocess_comment', 'site_guard_guard_comment', 1 );


// ── TEXT-ONLY COMMENTS, NO WEBSITE URL ───────────────────────
// The comment form has no Website field (removed below), but WordPress's
// comment handler (wp-comments-post.php) still accepts a "url" value from
// anything that posts to it directly — which is how spam bots attach their
// links. And core lets comments keep some HTML (<a>, <b>, <blockquote>…) and
// turns typed web addresses into links. So:
//  - a logged-out submission that sends a "url" is a bot (people can't fill a
//    field the form doesn't have) and is refused;
//  - no comment ever stores a website URL, and none is shown as a link;
//  - comment text is plain text only: all HTML is stripped when saved and
//    again when shown (covers comments saved before this);
//  - typed web addresses stay plain text, and a logged-out comment that
//    contains one waits for moderation instead of being published.

function site_guard_no_url_field( $fields ) {
	unset( $fields['url'] );
	return $fields;
}
add_filter( 'comment_form_default_fields', 'site_guard_no_url_field' );

function site_guard_comment_no_url( $commentdata ) {
	if ( ! site_guard_is_regular_comment( isset( $commentdata['comment_type'] ) ? $commentdata['comment_type'] : '' ) ) {
		return $commentdata;
	}
	// phpcs:ignore WordPress.Security.NonceVerification -- only checks whether a field the form doesn't have was sent.
	$sent_url = isset( $_POST['url'] ) ? ( is_string( $_POST['url'] ) ? trim( wp_unslash( $_POST['url'] ) ) : 'x' ) : ''; // A list counts as sent (see the honeypot check).
	if ( '' !== $sent_url && did_action( 'pre_comment_on_post' ) && ! is_user_logged_in() ) {
		wp_die(
			esc_html__( 'Your comment couldn\'t be verified as coming from a person. Please go back and try again.', 'site-guard' ),
			esc_html__( 'Comment not posted', 'site-guard' ),
			array(
				'response'  => 403,
				'back_link' => true,
			)
		);
	}
	$commentdata['comment_author_url'] = '';
	return $commentdata;
}
add_filter( 'preprocess_comment', 'site_guard_comment_no_url', 0 );

/**
 * Plain text only: strip every tag (links, formatting, scripts, styles) but
 * keep the line breaks people typed.
 */
function site_guard_comment_plain_text( $content ) {
	return trim( wp_strip_all_tags( (string) $content, false ) );
}
add_filter( 'pre_comment_content', 'site_guard_comment_plain_text', 1 );

// Never show a website for a regular comment (site_guard_comment_no_url()
// stops new ones being stored; this also hides URLs saved before that).
function site_guard_hide_comment_author_url( $url, $comment_id, $comment ) {
	return ( $comment instanceof WP_Comment && ! site_guard_is_regular_comment( $comment->comment_type ) ) ? $url : '';
}
add_filter( 'get_comment_author_url', 'site_guard_hide_comment_author_url', 99, 3 );

// Shown as plain text too, so comments saved before this can't render HTML.
function site_guard_comment_text_plain( $text, $comment = null ) {
	if ( $comment instanceof WP_Comment && ! site_guard_is_regular_comment( $comment->comment_type ) ) {
		return $text;
	}
	return wp_strip_all_tags( $text, false );
}
add_filter( 'comment_text', 'site_guard_comment_text_plain', 1, 2 );
// Typed web addresses stay plain text (core would turn them into links).
remove_filter( 'comment_text', 'make_clickable', 9 );

/**
 * Logged-out comments that mention a web address wait for moderation.
 */
function site_guard_comment_links_need_approval( $approved, $commentdata ) {
	if ( is_user_logged_in() || 'spam' === $approved || 'trash' === $approved || is_wp_error( $approved ) ) {
		return $approved;
	}
	$type = isset( $commentdata['comment_type'] ) ? $commentdata['comment_type'] : '';
	if ( site_guard_is_regular_comment( $type ) && site_guard_count_links( isset( $commentdata['comment_content'] ) ? $commentdata['comment_content'] : '' ) > 0 ) {
		return 0;
	}
	return $approved;
}
add_filter( 'pre_comment_approved', 'site_guard_comment_links_need_approval', 20, 2 );


// ── PASSWORD-PROTECTED PAGES ──────────────────────────────────
// The page-password form posts to wp-login.php?action=postpass, which
// WordPress doesn't rate-limit, so it could be used to guess page passwords.
const SITE_GUARD_POSTPASS_LIMIT = 10; // Attempts per visitor per 10 minutes.

function site_guard_guard_password_form( $form ) {
	if ( site_guard_defer_to_wordfence() ) {
		return $form;
	}
	$form = preg_replace( '~(<form\b[^>]*>)~i', '$1' . site_guard_form_fields( 'postpass' ), $form, 1 );
	// Same Turnstile/reCAPTCHA setting as the log-in page.
	return str_ireplace( '</form>', site_guard_captcha_field_html( 'login' ) . '</form>', $form );
}
add_filter( 'the_password_form', 'site_guard_guard_password_form', 20 );

function site_guard_guard_postpass() {
	if ( site_guard_defer_to_wordfence() ) {
		return;
	}
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared to a literal.
		return;
	}
	$check = site_guard_form_check(
		'postpass',
		array(
			'captcha'     => 'login',
			'strict'      => true,
			'limit'       => SITE_GUARD_POSTPASS_LIMIT,
			'min_seconds' => 1,
		)
	);
	// Every attempt counts, right or wrong: this limit is about guessing.
	site_guard_form_record( 'postpass' );

	if ( 'ok' === $check['status'] ) {
		return;
	}
	$messages = array(
		'busy'    => __( 'Too many password attempts. Please wait 10 minutes, then try again.', 'site-guard' ),
		'expired' => __( 'This page was open too long or didn\'t load fully. Please go back, refresh the page, and try again.', 'site-guard' ),
		'spam'    => __( 'Please complete the security check, then try again.', 'site-guard' ),
	);
	$status   = isset( $messages[ $check['status'] ] ) ? $check['status'] : 'spam';
	wp_die(
		esc_html( $messages[ $status ] ),
		esc_html__( 'Please try again', 'site-guard' ),
		array(
			'response'  => 'busy' === $status ? 429 : 403,
			'back_link' => true,
		)
	);
}
add_action( 'login_form_postpass', 'site_guard_guard_postpass', 1 );


// ── PASSWORD RESET ────────────────────────────────────────────
// Stops the "Lost your password?" form being used to flood an inbox with
// reset emails, with or without Turnstile/reCAPTCHA switched on.
const SITE_GUARD_RESET_LIMIT = 5; // Requests per visitor per hour.

function site_guard_guard_lost_password( $errors ) {
	if ( site_guard_defer_to_wordfence() ) {
		return;
	}
	if ( site_guard_rate_limited( 'lostpassword', SITE_GUARD_RESET_LIMIT ) ) {
		$errors->add( 'site_guard_reset_busy', __( '<strong>Error:</strong> Too many password reset requests. Please wait an hour, then try again.', 'site-guard' ) );
		return;
	}
	site_guard_form_record( 'lostpassword', HOUR_IN_SECONDS );
}
add_action( 'lostpassword_post', 'site_guard_guard_lost_password', 5 );


// ── NO SIGN-UPS ───────────────────────────────────────────────
// Unless the theme allows registration ('registration' => true), "Anyone can
// register" is always off: no spam accounts, and wp-login.php?action=register
// just goes back to log in.
function site_guard_no_registration( $value ) {
	return site_guard_config( 'registration' ) ? $value : 0;
}
add_filter( 'pre_option_users_can_register', 'site_guard_no_registration' );
