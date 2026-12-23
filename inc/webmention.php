<?php
/**
 * Webmention (W3C Recommendation) + IndieWeb support.
 *
 * Receiving : REST POST  /wp-json/webmention/1.0/endpoint
 * Sending   : fires on post publish / content update (async via WP-Cron)
 * Storage   : WordPress comments, comment_type = 'webmention'
 * Display   : helpers consumed by comments.php
 *
 * @link https://www.w3.org/TR/webmention/
 */

defined( 'ABSPATH' ) || exit;

// ── CONSTANTS ─────────────────────────────────────────────────────────────────
define( 'RT_WM_NS',    'webmention/1.0' );
define( 'RT_WM_ROUTE', '/endpoint' );
define( 'RT_WM_MAX_BYTES', 1048576 ); // Most of any response that's read (1 MB).
define( 'RT_WM_SENDER_LIMIT', 20 );   // Mentions accepted from one sender per hour.
define( 'RT_WM_TOTAL_LIMIT', 200 );   // Mentions accepted from everyone per hour.

// ── ADVERTISE ENDPOINT ────────────────────────────────────────────────────────

add_action( 'wp_head', function () {
	if ( is_singular() && comments_open() ) {
		echo '<link rel="webmention" href="' . esc_url( rt_wm_endpoint_url() ) . '">' . "\n";
	}
}, 2 );

add_filter( 'wp_headers', function ( $headers ) {
	if ( is_singular() && comments_open() ) {
		$headers['Link'] = '<' . esc_url_raw( rt_wm_endpoint_url() ) . '>; rel="webmention"';
	}
	return $headers;
} );

function rt_wm_endpoint_url() {
	return rest_url( RT_WM_NS . RT_WM_ROUTE );
}

// ── REST ENDPOINT ─────────────────────────────────────────────────────────────

add_action( 'rest_api_init', function () {
	register_rest_route( RT_WM_NS, RT_WM_ROUTE, array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'rt_wm_receive',
		'permission_callback' => '__return_true',
		'args'                => array(
			'source' => array(
				'required'          => true,
				'type'              => 'string',
				'validate_callback' => 'rt_wm_validate_url',
				'sanitize_callback' => 'esc_url_raw',
			),
			'target' => array(
				'required'          => true,
				'type'              => 'string',
				'validate_callback' => 'rt_wm_validate_url',
				'sanitize_callback' => 'esc_url_raw',
			),
		),
	) );
} );

/**
 * Validate that a value is an absolute http(s) URL.
 */
function rt_wm_validate_url( $value ) {
	if ( ! is_string( $value ) || strlen( $value ) > 2048 ) return false;
	if ( ! filter_var( $value, FILTER_VALIDATE_URL ) ) return false;
	return in_array( strtolower( (string) parse_url( $value, PHP_URL_SCHEME ) ), array( 'http', 'https' ), true );
}

/**
 * REST callback — validates the request and queues async processing.
 * Returns 202 Accepted immediately per the spec.
 */
function rt_wm_receive( WP_REST_Request $request ) {
	$source = $request->get_param( 'source' );
	$target = $request->get_param( 'target' );

	// target must be on this site
	$site_host   = strtolower( (string) parse_url( home_url(), PHP_URL_HOST ) );
	$target_host = strtolower( (string) parse_url( $target,   PHP_URL_HOST ) );
	if ( $target_host !== $site_host ) {
		return new WP_Error( 'invalid_target', 'Target URL is not on this site.', array( 'status' => 400 ) );
	}

	if ( ! rt_wm_request_parts( $source ) ) {
		return new WP_Error( 'invalid_source', 'Source URL is not supported.', array( 'status' => 400 ) );
	}

	// source and target must differ
	if ( untrailingslashit( $source ) === untrailingslashit( $target ) ) {
		return new WP_Error( 'invalid_source', 'Source and target must be different.', array( 'status' => 400 ) );
	}

	// target must resolve to a real published post
	$post_id = rt_wm_url_to_post_id( $target );
	if ( ! $post_id ) {
		return new WP_Error( 'target_not_found', 'Target URL does not resolve to a post on this site.', array( 'status' => 400 ) );
	}

	// Rate limits, per sender and overall, by clock hour. Not per source domain: that
	// let anyone use up another site's allowance.
	$sender   = site_guard_visitor_key();
	$hour     = (int) floor( time() / HOUR_IN_SECONDS );
	$ip_key   = 'rt_wm_ip_' . md5( $hour . '|' . $sender . wp_salt( 'nonce' ) );
	$ip_count = (int) get_transient( $ip_key );
	if ( $ip_count >= RT_WM_SENDER_LIMIT ) {
		return new WP_Error( 'rate_limited', 'Too many webmentions from this address.', array( 'status' => 429 ) );
	}
	$all_key   = 'rt_wm_all_' . $hour;
	$all_count = (int) get_transient( $all_key );
	if ( $all_count >= RT_WM_TOTAL_LIMIT ) {
		return new WP_Error( 'rate_limited', 'Too many webmentions right now. Please try again in an hour.', array( 'status' => 429 ) );
	}
	set_transient( $ip_key, $ip_count + 1, HOUR_IN_SECONDS );
	set_transient( $all_key, $all_count + 1, HOUR_IN_SECONDS );

	// Comments closed: nothing new, but a sender can still report that a stored mention is gone.
	if ( ! comments_open( $post_id ) && ! rt_wm_find_mentions( $post_id, $source ) ) {
		return new WP_Error( 'target_closed', 'This post does not accept webmentions.', array( 'status' => 400 ) );
	}

	// queue async processing
	wp_schedule_single_event( time(), 'rt_wm_process_event', array(
		array(
			'source'  => $source,
			'target'  => $target,
			'post_id' => $post_id,
		),
	) );
	spawn_cron();

	return new WP_REST_Response( 'Webmention received.', 202 );
}

// ── URL → POST ID ─────────────────────────────────────────────────────────────

/**
 * Resolve a target URL to a local post ID.
 * Strips query string / fragment; tries both trailing-slash variants.
 */
function rt_wm_url_to_post_id( $url ) {
	$clean = strtok( $url, '?' );
	$clean = strtok( $clean, '#' );

	$id = url_to_postid( $clean );
	if ( $id ) return $id;

	$toggled = trailingslashit( $clean ) === $clean
		? untrailingslashit( $clean )
		: trailingslashit( $clean );

	return url_to_postid( $toggled ) ?: 0;
}

// ── ASYNC PROCESSING ──────────────────────────────────────────────────────────

add_action( 'rt_wm_process_event', 'rt_wm_process' );

/**
 * Process an incoming webmention (runs via WP-Cron).
 * Fetches source, verifies backlink, parses metadata, upserts comment.
 *
 * Anyone can ask for a mention to be re-checked, so a stored one is only
 * removed on proof that it's gone: the source answers 404 or 410, or loads
 * without the link. Timeouts, server errors, and rate limits change nothing.
 */
function rt_wm_process( array $args ) {
	$source  = $args['source'];
	$target  = $args['target'];
	$post_id = (int) $args['post_id'];

	if ( ! $post_id || get_post_status( $post_id ) !== 'publish' ) return;

	$response = rt_wm_safe_request( 'GET', $source, array(
		'timeout'    => 10,
		'user-agent' => 'WordPress/' . get_bloginfo( 'version' ) . ' webmention (russteicheira.net)',
	), 3 );
	if ( is_wp_error( $response ) ) return;

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 404 === $code || 410 === $code ) {
		rt_wm_trash_mentions( rt_wm_find_mentions( $post_id, $source ) );
		return;
	}
	if ( 200 !== $code ) return;

	$body = wp_remote_retrieve_body( $response );

	if ( rt_wm_source_links_to_target( $body, $target ) ) {
		if ( comments_open( $post_id ) ) {
			$parsed = rt_wm_parse_source( $body, $source );
			rt_wm_with_lock( $post_id . '|' . $source, function () use ( $post_id, $source, $target, $parsed ) {
				rt_wm_upsert_mention( $post_id, $source, $target, $parsed );
			} );
		}
		return;
	}

	// A page cut off at the size limit proves nothing: the link may be further down.
	if ( strlen( $body ) >= RT_WM_MAX_BYTES ) return;

	// Check each stored mention against its own target. The submitted one could be
	// another spelling of the post's address that the page never linked to.
	$gone = array();
	foreach ( rt_wm_find_mentions( $post_id, $source ) as $mention ) {
		$stored = (string) get_comment_meta( $mention->comment_ID, 'webmention_target', true );
		if ( '' === $stored || ! rt_wm_source_links_to_target( $body, $stored ) ) {
			$gone[] = $mention;
		}
	}
	rt_wm_trash_mentions( $gone );
}

// ── SSRF GUARD ────────────────────────────────────────────────────────────────

/**
 * Split a URL into scheme, host, and port, or null if it isn't one we'll request.
 *
 * Deliberately strict: PHP and cURL read unusual hosts differently ("%61" in a
 * host, a trailing dot, "user@"), and then the name cURL connects to isn't the
 * one that was checked and pinned. Ports are the ones WordPress itself allows.
 */
function rt_wm_request_parts( $url ) {
	if ( ! rt_wm_validate_url( $url ) || preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) ) return null;
	$p = parse_url( $url );
	if ( ! $p || isset( $p['user'] ) || isset( $p['pass'] ) ) return null;

	$scheme = strtolower( $p['scheme'] );
	$host   = strtolower( $p['host'] );
	$port   = isset( $p['port'] ) ? (int) $p['port'] : ( 'https' === $scheme ? 443 : 80 );
	if ( ! preg_match( '/^[a-z0-9](?:[a-z0-9._-]*[a-z0-9])?$/D', $host ) ) return null;
	// "127.1", "010.8.8.8", "0x7f.1": numeric, but not a plain IPv4 address.
	if ( preg_match( '/(?:^|\.)(?:[0-9]+|0x[0-9a-f]*)$/D', $host ) && ! filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) return null;
	if ( ! in_array( $port, array( 80, 443, 8080 ), true ) ) return null;

	return array( 'scheme' => $scheme, 'host' => $host, 'port' => $port );
}

/**
 * Resolve a host to a single public IPv4 address, or null if it isn't one.
 */
function rt_wm_public_ip( $host ) {
	$ip = gethostbyname( $host );
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) return null;

	// Special-purpose ranges PHP's flags don't cover (IANA registry).
	$special = array(
		'100.64.0.0/10',    // carrier NAT, Tailscale, some cloud metadata services
		'168.63.129.16/32', // Azure's internal platform address
		'192.0.0.0/24',     // protocol assignments
		'192.0.2.0/24',     // documentation
		'192.88.99.0/24',   // retired 6to4 relays
		'198.18.0.0/15',    // network testing
		'198.51.100.0/24',  // documentation
		'203.0.113.0/24',   // documentation
		'224.0.0.0/4',      // multicast
	);
	return site_guard_ip_in_ranges( $ip, $special ) ? null : $ip;
}

/**
 * HTTP request to an outside URL that can't be steered at internal addresses.
 *
 * Checking the address first isn't enough: the HTTP client looks the name up
 * again when it connects, so a DNS server that changes its answer between
 * the check and the connection (DNS rebinding) could aim it at, say,
 * 169.254.169.254. Here the name is resolved and checked once, and cURL is
 * pinned to that exact IP (CURLOPT_RESOLVE), so the Host header and TLS
 * certificate checks stay correct for the original name. Redirects are
 * followed by hand, re-checking every hop, up to $max_redirects. If the pin
 * can't be applied (cURL unavailable), the request is refused.
 *
 * @return array|WP_Error Response from the final hop, with that hop's address
 *                        in 'rt_wm_url', or WP_Error.
 */
function rt_wm_safe_request( $method, $url, array $args = array(), $max_redirects = 0 ) {
	for ( $hop = 0; $hop <= $max_redirects; $hop++ ) {
		$parts = rt_wm_request_parts( $url );
		if ( ! $parts ) {
			return new WP_Error( 'rt_wm_unsafe_url', 'Not a URL this site will request.' );
		}
		$ip = rt_wm_public_ip( $parts['host'] );
		if ( ! $ip ) {
			return new WP_Error( 'rt_wm_unsafe_url', 'URL does not resolve to a public address.' );
		}

		$pinned = false;
		$pin    = function ( $handle ) use ( $parts, $ip, &$pinned ) {
			if ( defined( 'CURLOPT_RESOLVE' ) ) {
				curl_setopt( $handle, CURLOPT_RESOLVE, array( $parts['host'] . ':' . $parts['port'] . ':' . $ip ) );
				$pinned = true;
			}
		};
		// cURL has already unpacked the body, within the size limit. WordPress would
		// unpack it again if the header is there, with no limit, so a page compressed
		// twice could use up all the memory.
		$no_unpack = function ( &$raw ) {
			$end = is_string( $raw ) ? strpos( $raw, "\r\n\r\n" ) : false;
			if ( false !== $end ) {
				$raw = preg_replace( '/^content-encoding:[^\r\n]*\r?\n/mi', '', substr( $raw, 0, $end + 2 ) ) . substr( $raw, $end + 2 );
			}
		};
		add_action( 'http_api_curl', $pin, 10, 1 );
		add_action( 'requests-requests.before_parse', $no_unpack, 10, 1 );
		$response = wp_remote_request( $url, array_merge( $args, array(
			'method'              => $method,
			'redirection'         => 0,
			'sslverify'           => true,
			'limit_response_size' => RT_WM_MAX_BYTES,
		) ) );
		remove_action( 'http_api_curl', $pin, 10 );
		remove_action( 'requests-requests.before_parse', $no_unpack, 10 );

		if ( ! $pinned ) {
			return new WP_Error( 'rt_wm_unpinned', 'Could not pin the connection to the checked address; request refused.' );
		}
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code     = (int) wp_remote_retrieve_response_code( $response );
		$location = wp_remote_retrieve_header( $response, 'location' );
		if ( $code < 300 || $code > 399 || ! $location || $hop === $max_redirects ) {
			$response['rt_wm_url'] = $url;
			return $response;
		}
		$url = WP_Http::make_absolute_url( is_array( $location ) ? end( $location ) : $location, $url );
		if ( 'GET' !== $method && 'HEAD' !== $method ) {
			$method = 'GET'; // 301/302/303 turn a POST into a GET.
			unset( $args['body'] );
		}
	}
	return new WP_Error( 'rt_wm_redirects', 'Too many redirects.' );
}

/**
 * Parse outside HTML, or null if there's none (loadHTML() throws on an empty string).
 */
function rt_wm_load_html( $html ) {
	if ( '' === trim( (string) $html ) ) return null;
	$dom      = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	return $dom;
}

// ── LINK VERIFICATION ─────────────────────────────────────────────────────────

/**
 * Return true if $html contains an <a href> that matches $target.
 * Does a cheap strpos short-circuit before full DOM parse.
 */
function rt_wm_source_links_to_target( $html, $target ) {
	$norm = untrailingslashit( $target );

	if ( strpos( $html, $norm ) === false && strpos( $html, trailingslashit( $target ) ) === false ) {
		return false;
	}

	$dom = rt_wm_load_html( $html );
	if ( ! $dom ) return false;

	foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
		if ( untrailingslashit( $a->getAttribute( 'href' ) ) === $norm ) {
			return true;
		}
	}
	return false;
}

// ── MICROFORMAT PARSER ────────────────────────────────────────────────────────

/**
 * Parse h-entry / h-card microformats and Open Graph fallbacks from source HTML.
 *
 * @return array {
 *   string author_name, string author_url, string author_avatar,
 *   string title, string excerpt, string type, string published
 * }
 */
function rt_wm_parse_source( $html, $source_url ) {
	$result = array(
		'author_name'   => '',
		'author_url'    => $source_url,
		'author_avatar' => '',
		'title'         => '',
		'excerpt'       => '',
		'type'          => 'mention',
		'published'     => '',
	);

	$dom = rt_wm_load_html( $html );
	if ( ! $dom ) return $result;
	$xp = new DOMXPath( $dom );

	// page <title> as baseline
	$t = $dom->getElementsByTagName( 'title' );
	if ( $t->length ) $result['title'] = trim( $t->item(0)->textContent );

	// h-entry
	$entry = rt_wm_xp_class( $xp, 'h-entry' );
	if ( $entry ) {
		// A p-name inside an h-card is the author's name, not the title.
		$names  = $xp->query( './/*[contains(concat(" ",normalize-space(@class)," ")," p-name ")][not(ancestor-or-self::*[contains(concat(" ",normalize-space(@class)," ")," h-card ")])]', $entry );
		$p_name = $names && $names->length ? $names->item( 0 ) : null;
		if ( $p_name ) $result['title'] = trim( $p_name->textContent );

		$p_sum = rt_wm_xp_class( $xp, 'p-summary', $entry );
		if ( $p_sum ) $result['excerpt'] = rt_wm_truncate( trim( $p_sum->textContent ), 200 );

		$dt = rt_wm_xp_class( $xp, 'dt-published', $entry );
		if ( $dt ) {
			$result['published'] = $dt->getAttribute( 'datetime' ) ?: trim( $dt->textContent );
		}

		// webmention type via microformat property classes
		foreach ( array(
			'u-like-of'     => 'like',
			'u-repost-of'   => 'repost',
			'u-in-reply-to' => 'reply',
			'u-bookmark-of' => 'bookmark',
		) as $class => $type ) {
			if ( rt_wm_xp_class( $xp, $class, $entry ) ) {
				$result['type'] = $type;
				break;
			}
		}

		// h-card (try inside entry first, then page-level)
		$card = rt_wm_xp_class( $xp, 'h-card', $entry ) ?: rt_wm_xp_class( $xp, 'h-card' );
		if ( $card ) {
			$fn = rt_wm_xp_class( $xp, 'p-name', $card ) ?: rt_wm_xp_class( $xp, 'fn', $card );
			if ( $fn ) $result['author_name'] = trim( $fn->textContent );

			$u_url = rt_wm_xp_class( $xp, 'u-url', $card );
			if ( $u_url ) $result['author_url'] = WP_Http::make_absolute_url( $u_url->getAttribute( 'href' ), $source_url ) ?: $source_url;

			$photo = rt_wm_xp_class( $xp, 'u-photo', $card );
			if ( $photo ) {
				$result['author_avatar'] = $photo->getAttribute( 'src' ) ?: $photo->getAttribute( 'href' );
			}
		}
	}

	// Open Graph fallbacks
	if ( ! $result['author_name'] ) {
		foreach ( array( 'article:author', 'og:site_name' ) as $prop ) {
			$n = $xp->query( '//meta[@property="' . $prop . '"]/@content' );
			if ( $n && $n->length ) { $result['author_name'] = $n->item(0)->nodeValue; break; }
		}
	}
	if ( ! $result['title'] ) {
		$n = $xp->query( '//meta[@property="og:title"]/@content' );
		if ( $n && $n->length ) $result['title'] = $n->item(0)->nodeValue;
	}

	// final fallback: domain name
	if ( ! $result['author_name'] ) {
		$result['author_name'] = (string) parse_url( $source_url, PHP_URL_HOST );
	}

	return $result;
}

/**
 * XPath helper: first element with a given CSS class, optionally scoped to a context node.
 */
function rt_wm_xp_class( DOMXPath $xp, $class, ?DOMNode $ctx = null ) {
	$q = './/*[contains(concat(" ",normalize-space(@class)," ")," ' . $class . ' ")]';
	$r = $ctx ? $xp->query( $q, $ctx ) : $xp->query( '/' . $q );
	return ( $r && $r->length ) ? $r->item(0) : null;
}

/**
 * Truncate text to $max characters, breaking on a word boundary.
 */
function rt_wm_truncate( $text, $max ) {
	if ( mb_strlen( $text ) <= $max ) return $text;
	$cut = mb_substr( $text, 0, $max );
	$pos = mb_strrpos( $cut, ' ' );
	return rtrim( $pos ? mb_substr( $cut, 0, $pos ) : $cut ) . '…';
}

// ── UPSERT / DELETE ───────────────────────────────────────────────────────────

/**
 * Stored mentions of a post by one source page, in any status (trash and spam too).
 * The database compares without regard to case, so the source is checked again here.
 *
 * @return WP_Comment[]
 */
function rt_wm_find_mentions( $post_id, $source ) {
	$found = get_comments( array(
		'post_id'    => $post_id,
		'type'       => 'webmention',
		'meta_key'   => 'webmention_source',
		'meta_value' => $source,
		'number'     => 20,
		'status'     => 'any',
	) );
	return array_values( array_filter( $found, function ( $mention ) use ( $source ) {
		return get_comment_meta( $mention->comment_ID, 'webmention_source', true ) === $source;
	} ) );
}

/**
 * One line of plain text, at most $max characters and $bytes bytes: longer
 * values are rejected by the database and the whole mention would be lost.
 */
function rt_wm_clean_text( $text, $max, $bytes ) {
	$text = rt_wm_truncate( sanitize_text_field( $text ), $max );
	while ( strlen( $text ) > $bytes ) {
		$text = mb_substr( $text, 0, -1 );
	}
	return $text;
}

/**
 * Fingerprint of everything a visitor sees, to tell whether a mention changed.
 */
function rt_wm_fingerprint( $name, $url, $content, $title, $type ) {
	return md5( (string) wp_json_encode( array( $name, $url, $content, $title, $type ) ) );
}

/**
 * Run $work while no other request is working on the same $key, so two copies
 * of a new mention can't both be stored. The database drops the lock by itself
 * if this request dies. If it's still held after 10 seconds, $work is skipped.
 */
function rt_wm_with_lock( $key, callable $work ) {
	global $wpdb;
	$name = 'rt_wm_' . md5( DB_NAME . '|' . $wpdb->prefix . '|' . $key ); // Lock names are shared by the whole server.
	$got  = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $name ) );
	if ( '0' === (string) $got ) return;
	try {
		wp_cache_set_comments_last_changed(); // Read what the other request just stored, not an earlier cached answer.
		$work();
	} finally {
		if ( '1' === (string) $got ) { // Anything else: this database has no locks, so none was taken.
			$wpdb->query( $wpdb->prepare( 'DO RELEASE_LOCK(%s)', $name ) );
		}
	}
}

/**
 * Store a verified mention, or update the one this source already has.
 *
 * - New mentions wait in Comments → Pending: anyone can publish a page that
 *   links here, so they aren't shown automatically.
 * - An approved one whose name, link, or text changed goes back to Pending.
 *   Otherwise a harmless mention could be approved, then swapped for spam.
 * - Spam, and mentions you put in the trash, stay as they are.
 */
function rt_wm_upsert_mention( $post_id, $source, $target, array $parsed ) {
	$found    = rt_wm_find_mentions( $post_id, $source );
	$existing = $found ? $found[0] : null;
	$restore  = false;
	if ( $existing && ! in_array( (string) $existing->comment_approved, array( '0', '1' ), true ) ) {
		// Only one that was trashed because its link had gone (rt_wm_trash_mentions()) can come back.
		$restore = 'trash' === $existing->comment_approved && get_comment_meta( $existing->comment_ID, 'webmention_gone', true );
		if ( ! $restore ) return;
	}

	$name  = rt_wm_clean_text( $parsed['author_name'], 100, 245 );
	$title = rt_wm_clean_text( $parsed['title'], 200, 1000 );
	$text  = rt_wm_clean_text( $parsed['excerpt'] ?: $parsed['title'], 200, 1000 );
	$url   = esc_url_raw( $parsed['author_url'], array( 'http', 'https' ) );
	if ( mb_strlen( $url ) > 200 ) {
		$url = ''; // Longer than the column; comments.php links to the source instead.
	}
	$hash = rt_wm_fingerprint( $name, $url, $text, $title, $parsed['type'] );

	$data = array(
		'comment_post_ID'      => $post_id,
		'comment_type'         => 'webmention',
		'comment_author'       => $name,
		'comment_author_url'   => $url,
		'comment_author_email' => '',
		'comment_content'      => $text,
		'comment_agent'        => 'Webmention',
	);

	// The sender's date, unless it's missing, unreadable, or in the future.
	$time = $parsed['published'] ? strtotime( $parsed['published'] ) : false;
	if ( $time && $time > 0 && $time <= time() ) {
		$data['comment_date_gmt'] = gmdate( 'Y-m-d H:i:s', $time );
		$data['comment_date']     = get_date_from_gmt( $data['comment_date_gmt'] );
	}

	$notify = true;
	if ( $existing ) {
		$cid = (int) $existing->comment_ID;
		$old = get_comment_meta( $cid, 'webmention_hash', true );
		if ( ! $old ) { // Stored before fingerprints were kept.
			$old = rt_wm_fingerprint( $existing->comment_author, $existing->comment_author_url, $existing->comment_content, get_comment_meta( $cid, 'webmention_title', true ), get_comment_meta( $cid, 'webmention_type', true ) );
		}
		if ( $old === $hash && ! $restore ) {
			update_comment_meta( $cid, 'webmention_target', wp_slash( $target ) );
			return;
		}
		$notify = $restore || '1' === (string) $existing->comment_approved; // Already pending: you've had the email.

		$data['comment_ID']       = $cid;
		$data['comment_approved'] = '0';
		if ( false === wp_update_comment( wp_slash( $data ) ) ) return; // 0 means only the details below changed.
		if ( $restore ) {
			delete_comment_meta( $cid, '_wp_trash_meta_status' );
			delete_comment_meta( $cid, '_wp_trash_meta_time' );
		}
	} else {
		$data['comment_approved'] = 0;
		$cid = wp_insert_comment( wp_slash( $data ) );
		if ( ! $cid ) return;
	}

	foreach ( array( 'source' => $source, 'target' => $target, 'type' => $parsed['type'], 'title' => $title, 'hash' => $hash ) as $key => $value ) {
		update_comment_meta( $cid, 'webmention_' . $key, wp_slash( $value ) );
	}
	// The sender's photo isn't kept or shown (comments.php shows initials):
	// loading it from their site would reveal visitors' IP addresses to it.
	delete_comment_meta( $cid, 'webmention_avatar' );

	if ( $notify ) {
		wp_notify_moderator( $cid );
	}
}

/**
 * Move mentions whose link is gone to the trash, where a mistake can be undone.
 * Spam, and anything already in the trash, is left alone.
 *
 * @param WP_Comment[] $mentions
 */
function rt_wm_trash_mentions( array $mentions ) {
	foreach ( $mentions as $mention ) {
		if ( in_array( (string) $mention->comment_approved, array( '0', '1' ), true ) && wp_trash_comment( $mention )
			&& 'trash' === wp_get_comment_status( $mention->comment_ID ) ) { // Deleted outright if the site has no trash.
			update_comment_meta( $mention->comment_ID, 'webmention_gone', '1' );
		}
	}
}

// Once it leaves the trash the marker is out of date: if you trash it yourself later, it must stay there.
add_action( 'transition_comment_status', function ( $new_status, $old_status, $comment ) {
	if ( 'trash' === $old_status && 'webmention' === $comment->comment_type ) {
		delete_comment_meta( $comment->comment_ID, 'webmention_gone' );
	}
}, 10, 3 );

// ── SENDING WEBMENTIONS ───────────────────────────────────────────────────────

// Once when a post is first published, then only when its content changes. Links
// that were removed are told too, so those sites can drop the mention.
add_action( 'transition_post_status', function ( $new_status, $old_status, $post ) {
	if ( 'publish' === $new_status && 'publish' !== $old_status && rt_wm_should_send( $post ) ) {
		rt_wm_queue_sends( $post->ID, $post->post_content );
	}
}, 10, 3 );

add_action( 'post_updated', function ( $post_id, $post_after, $post_before ) {
	if ( 'publish' !== $post_after->post_status || 'publish' !== $post_before->post_status ) return;
	if ( $post_after->post_content === $post_before->post_content ) return;
	if ( rt_wm_should_send( $post_after ) ) {
		rt_wm_queue_sends( $post_id, $post_after->post_content . "\n" . $post_before->post_content );
	}
}, 10, 3 );

/**
 * Only content with a public page of its own: receivers check it for the link,
 * and a password-protected post's links shouldn't be announced.
 */
function rt_wm_should_send( $post ) {
	return is_post_type_viewable( $post->post_type ) && '' === $post->post_password;
}

function rt_wm_queue_sends( $post_id, $content ) {
	$source = get_permalink( $post_id );
	$urls   = rt_wm_extract_external_links( $content );
	foreach ( $urls as $url ) {
		wp_schedule_single_event( time(), 'rt_wm_send_event', array( array(
			'source' => $source,
			'target' => $url,
		) ) );
	}
	if ( $urls ) spawn_cron();
}

add_action( 'rt_wm_send_event', function ( array $args ) {
	$ep = rt_wm_discover_endpoint( $args['target'] );
	if ( ! $ep ) return;
	rt_wm_safe_request( 'POST', $ep, array(
		'timeout' => 10,
		'body'    => array( 'source' => $args['source'], 'target' => $args['target'] ),
	) );
} );

/**
 * Extract unique external http(s) <a href> URLs from post HTML.
 */
function rt_wm_extract_external_links( $content ) {
	if ( ! preg_match_all( '/<a\b[^>]*\bhref=["\']([^"\']+)["\'][^>]*>/i', $content, $m ) ) {
		return array();
	}
	$site = strtolower( (string) parse_url( home_url(), PHP_URL_HOST ) );
	$out  = array();
	foreach ( $m[1] as $url ) {
		$url = html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ); // "&amp;" in the HTML is "&" in the address.
		if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) continue;
		if ( ! in_array( strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) ), array( 'http', 'https' ), true ) ) continue;
		if ( strtolower( (string) parse_url( $url, PHP_URL_HOST ) ) === $site ) continue;
		$out[] = $url;
	}
	return array_values( array_unique( $out ) );
}

/**
 * Discover a page's Webmention endpoint via HTTP Link header then HTML.
 * Returns the absolute endpoint URL, or null if none found.
 */
function rt_wm_discover_endpoint( $url ) {
	$head = rt_wm_safe_request( 'HEAD', $url, array( 'timeout' => 5 ), 3 );
	if ( ! is_wp_error( $head ) ) {
		$ep = rt_wm_parse_link_header_rel( wp_remote_retrieve_header( $head, 'link' ), 'webmention' );
		if ( null !== $ep ) return rt_wm_endpoint_address( $ep, $head['rt_wm_url'] );
	}

	$get = rt_wm_safe_request( 'GET', $url, array( 'timeout' => 8 ), 3 );
	if ( is_wp_error( $get ) ) return null;

	$dom = rt_wm_load_html( wp_remote_retrieve_body( $get ) );
	if ( ! $dom ) return null;

	foreach ( array( 'link', 'a' ) as $tag ) {
		foreach ( $dom->getElementsByTagName( $tag ) as $el ) {
			if ( $el->hasAttribute( 'href' ) && rt_wm_has_rel( $el->getAttribute( 'rel' ), 'webmention' ) ) {
				return rt_wm_endpoint_address( trim( $el->getAttribute( 'href' ) ), $get['rt_wm_url'] );
			}
		}
	}
	return null;
}

/**
 * Absolute address of an endpoint found on $page_url. An empty one means the page itself.
 */
function rt_wm_endpoint_address( $endpoint, $page_url ) {
	return '' === $endpoint ? $page_url : WP_Http::make_absolute_url( $endpoint, $page_url );
}

/**
 * Whether a rel value (space-separated words) contains $rel as a whole word.
 */
function rt_wm_has_rel( $value, $rel ) {
	return in_array( $rel, preg_split( '/\s+/', strtolower( trim( $value ) ) ), true );
}

/**
 * Parse HTTP Link header values for a given rel type.
 *
 * @param string|string[] $header One header, or an array when the site sent several.
 */
function rt_wm_parse_link_header_rel( $header, $rel ) {
	$header = implode( ',', (array) $header );
	// Split only at commas that start a new <link>: addresses can contain commas too.
	foreach ( preg_split( '/,\s*(?=<)/', $header ) as $part ) {
		if ( preg_match( '/^\s*<([^>]*)>(.*)$/s', $part, $um )
			&& preg_match( '/;\s*rel\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s;,"\']+))/i', $um[2], $rm )
			&& rt_wm_has_rel( end( $rm ), $rel ) ) {
			return trim( $um[1] );
		}
	}
	return null;
}

// ── MICROFORMATS: h-entry on single posts ─────────────────────────────────────

add_filter( 'post_class', function ( $classes ) {
	if ( is_singular( 'post' ) ) $classes[] = 'h-entry';
	return $classes;
} );

// ── DISPLAY HELPER ────────────────────────────────────────────────────────────

/**
 * Return approved webmentions for a post, grouped by type.
 *
 * @param  int   $post_id
 * @return array{ like: WP_Comment[], repost: WP_Comment[], bookmark: WP_Comment[], reply: WP_Comment[], mention: WP_Comment[] }
 */
function rt_get_webmentions( $post_id ) {
	$all = get_comments( array(
		'post_id' => $post_id,
		'type'    => 'webmention',
		'status'  => 'approve',
		'orderby' => 'comment_date',
		'order'   => 'ASC',
		'number'  => 200,
	) );

	$groups = array( 'like' => array(), 'repost' => array(), 'bookmark' => array(), 'reply' => array(), 'mention' => array() );
	foreach ( $all as $wm ) {
		$t = get_comment_meta( $wm->comment_ID, 'webmention_type', true ) ?: 'mention';
		if ( ! array_key_exists( $t, $groups ) ) $t = 'mention';
		$groups[ $t ][] = $wm;
	}
	return $groups;
}
