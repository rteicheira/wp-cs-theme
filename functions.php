<?php
/**
 * RussTeicheira Theme — functions.php
 * PHP 7.4+ compatible. No arrow functions, no nullish coalescing assignment.
 */

defined( 'ABSPATH' ) || exit;

// ── CONSTANTS ────────────────────────────────────────────────
define( 'RT_VERSION', wp_get_theme( get_template() )->get( 'Version' ) ); // From style.css, so the two can't drift.
define( 'RT_DIR',     get_template_directory() );
define( 'RT_URI',     get_template_directory_uri() );

// ── INCLUDES ─────────────────────────────────────────────────
require_once RT_DIR . '/inc/fallback-nav.php';
require_once RT_DIR . '/inc/customizer.php';
require_once RT_DIR . '/inc/section-settings.php';
require_once RT_DIR . '/inc/series-manager.php';
require_once RT_DIR . '/inc/webmention.php';

// Hardening + spam protection, shared unchanged across themes (inc/site-guard/README.md).
require_once RT_DIR . '/inc/site-guard/site-guard.php';
add_theme_support(
	'site-guard',
	array(
		'blog'          => true, // Archives and feeds stay.
		'comments'      => true, // Visitors can comment (guarded by Site Guard).
		'legacy_option' => 'rt_spam_protection', // Spam-protection keys saved before Site Guard.
	)
);


// ── THEME SETUP ──────────────────────────────────────────────
function rt_theme_setup() {
	load_theme_textdomain( 'russteicheira', RT_DIR . '/languages' );

	add_post_type_support( 'page', 'excerpt' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array(
		'search-form', 'comment-form', 'comment-list',
		'gallery', 'caption', 'style', 'script',
	) );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'customize-selective-refresh-widgets' ); // Blog sidebar: the Customizer updates widgets without a reload.
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_editor_style( 'css/main.css' );

	register_nav_menus( array(
		'primary' => __( 'Primary Navigation', 'russteicheira' ),
		'footer'  => __( 'Footer Navigation',  'russteicheira' ),
	) );

	add_image_size( 'blog-card', 600, 400, true );
}
add_action( 'after_setup_theme', 'rt_theme_setup' );


// ── ENQUEUE ASSETS ───────────────────────────────────────────
function rt_get_typing_phrases() {
	$default = implode( "\n", array(
		'> securing cardholder data environments',
		'> automating the boring stuff',
		'> docker run --rm compliance-check',
		'> grep -r "risk" /etc/security/',
		'> building things that hold up under audit',
	) );
	$raw     = get_theme_mod( 'hero_typing_lines', $default );
	$phrases = array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );
	return $phrases ?: explode( "\n", $default );
}

function rt_enqueue_assets() {
	wp_enqueue_style(
		'rt-fonts',
		RT_URI . '/css/fonts.css',
		array(),
		filemtime( RT_DIR . '/css/fonts.css' )
	);

	wp_enqueue_style(
		'rt-main',
		RT_URI . '/css/main.css',
		array( 'rt-fonts' ),
		filemtime( RT_DIR . '/css/main.css' )
	);

	wp_enqueue_script(
		'rt-main',
		RT_URI . '/js/main.js',
		array(),
		filemtime( RT_DIR . '/js/main.js' ),
		true
	);

	wp_localize_script( 'rt-main', 'RT', array(
		'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
		'typingPhrases' => rt_get_typing_phrases(),
		'contactError'  => __( 'Something went wrong. Please try again or email me directly.', 'russteicheira' ),
		'requiredError' => __( 'Please fill in this field.', 'russteicheira' ),
		'emailError'    => __( 'Please enter a valid email address, like name@example.com.', 'russteicheira' ),
	) );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'rt_enqueue_assets' );


// ── BLOCK STYLES ─────────────────────────────────────────────
// Options in the editor's Styles panel; the CSS is under "STANDALONE PAGES" in
// main.css. Ready-made layouts that use them are in patterns/.
function rt_register_block_styles() {
	register_block_style( 'core/columns', array(
		'name'  => 'rt-cards',
		'label' => __( 'Cards', 'russteicheira' ),
	) );
	register_block_style( 'core/group', array(
		'name'  => 'rt-banner',
		'label' => __( 'Banner', 'russteicheira' ),
	) );
	register_block_pattern_category( 'russteicheira', array(
		'label' => __( 'Russ Teicheira', 'russteicheira' ),
	) );
}
add_action( 'init', 'rt_register_block_styles', 9 ); // Before WordPress loads patterns/ (init, 10).


// ── LOGO ─────────────────────────────────────────────────────
// Used in the nav and the footer: the site icon or, without one, the site
// title's initials.
function rt_site_logo() {
    $name = get_bloginfo( 'name' );
    $icon = get_site_icon_url( 64 );
    if ( $icon ) {
        echo '<img src="' . esc_url( $icon ) . '" alt="' . esc_attr( $name ) . '" width="40" height="40">';
        return;
    }
    $initials = '';
    foreach ( array_slice( preg_split( '/ +/', trim( wp_specialchars_decode( $name, ENT_QUOTES ) ) ), 0, 2 ) as $word ) {
        $initials .= mb_strtoupper( mb_substr( $word, 0, 1 ) );
    }
    echo esc_html( $initials ) . '<span aria-hidden="true">.</span>';
}


// ── EXAMPLE CONTENT ───────────────────────────────────────────
// A new site shows example certifications, expertise, skills, and capabilities
// so the layout makes sense. Only editors see them: to a visitor they'd read as
// real credentials.
function rt_can_see_examples() {
    return current_user_can( 'edit_others_posts' );
}

// Whether a homepage section has something to show: published posts of its
// type, or the examples for someone who can see them.
function rt_has_content( $post_type ) {
    $counts = wp_count_posts( $post_type );
    return ! empty( $counts->publish ) || rt_can_see_examples();
}

function rt_example_note( $menu_name ) {
    /* translators: %s: admin menu name, e.g. Certifications */
    $text = sprintf( __( 'Examples: only editors can see these. Add your own under %s in the dashboard.', 'russteicheira' ), $menu_name );
    echo '<p class="example-note">' . esc_html( $text ) . '</p>';
}


// ── PASSWORD-PROTECTED POSTS ──────────────────────────────────
// Until the password is entered, no template shows the featured image: every
// one of them asks has_post_thumbnail() first. (WordPress itself only hides
// the content and excerpt.)
add_filter( 'has_post_thumbnail', function ( $has_thumbnail, $post ) {
    return $has_thumbnail && ( is_admin() || ! post_password_required( $post ) );
}, 10, 2 );


// ── READING TIME ─────────────────────────────────────────────
// '' for a password-protected post the visitor hasn't unlocked.
function rt_reading_time() {
    if ( post_password_required() ) {
        return '';
    }
    $content    = get_post_field( 'post_content', get_the_ID() );
    $word_count = str_word_count( wp_strip_all_tags( $content ) );
    $minutes    = max( 1, (int) round( $word_count / 200 ) );
    /* translators: %d: estimated minutes to read the post */
    return sprintf( _n( '%d min read', '%d min read', $minutes, 'russteicheira' ), $minutes );
}


// ── TABLE OF CONTENTS ─────────────────────────────────────────
// Injects stable IDs into h2/h3/h4 headings that don't already have one.
// The same function runs on the_content (priority 20, after wpautop and
// wptexturize at 10) and inside rt_get_toc(), so the TOC links always match
// the headings' IDs.
function rt_add_heading_ids( $content ) {
    // IDs already in the content are taken, wherever they are, so a generated one can't repeat them.
    preg_match_all( '/<[a-z][^>]*?\sid\s*=\s*["\']?([^"\'\s>]+)/i', $content, $found );
    $used   = array_fill_keys( $found[1], true );
    $result = preg_replace_callback(
        '/<h([234])\b([^>]*)>(.*?)<\/h\1>/is',
        function ( $m ) use ( &$used ) {
            // Leave headings that already carry an id untouched
            if ( preg_match( '/\sid\s*=/i', $m[2] ) ) {
                return $m[0];
            }
            $base = sanitize_title( wp_strip_all_tags( $m[3] ) ) ?: 'heading';
            $id   = $base;
            $n    = 1;
            while ( isset( $used[ $id ] ) ) {
                $id = $base . '-' . ( ++$n );
            }
            $used[ $id ] = true;
            return '<h' . $m[1] . $m[2] . ' id="' . esc_attr( $id ) . '">' . $m[3] . '</h' . $m[1] . '>';
        },
        $content
    );
    return null === $result ? $content : $result; // null: the regex gave up. Show the post without IDs.
}
add_filter( 'the_content', function ( $content ) {
    return is_singular() ? rt_add_heading_ids( $content ) : $content;
}, 20 );

// Builds the TOC from the post's headings. Only the steps that shape heading
// text and IDs run here (blocks, typography, the ID injection above), not the
// whole the_content chain: running every content filter a second time would
// double the work and repeat side effects of plugin filters (counters,
// one-time enqueues). Only h2/h3 appear in the list (h4 gets an anchor but is
// too granular to list). Returns '' if fewer than 3 qualifying headings are found,
// or if the post is password-protected and the visitor hasn't unlocked it.
function rt_get_toc() {
    if ( post_password_required() ) {
        return '';
    }
    $content = rt_add_heading_ids( wptexturize( do_blocks( get_post_field( 'post_content', get_the_ID() ) ) ) );
    if ( ! preg_match_all(
        '/<h([23])\b[^>]*\sid=["\']([^"\']+)["\'][^>]*>(.*?)<\/h\1>/is',
        $content,
        $matches
    ) ) {
        return '';
    }
    if ( count( $matches[0] ) < 3 ) {
        return '';
    }
    $items = '';
    foreach ( $matches[1] as $i => $level ) {
        $id    = esc_attr( $matches[2][ $i ] );
        $text  = wp_strip_all_tags( $matches[3][ $i ] );
        $items .= '<li class="toc-item toc-item--h' . (int) $level . '"><a href="#' . $id . '">' . esc_html( $text ) . '</a></li>';
    }
    return '<nav class="toc" aria-label="' . esc_attr__( 'Table of contents', 'russteicheira' ) . '">'
        . '<p class="toc__title">' . esc_html__( 'On this page', 'russteicheira' ) . '</p>'
        . '<ol class="toc__list">' . $items . '</ol>'
        . '</nav>';
}


// ── RELATED POSTS ─────────────────────────────────────────────
// Finds up to 3 published posts sharing a skill tag with the current post.
// Falls back to posts in the same category if the post has no skill tags,
// and returns '' entirely when neither produces results.
function rt_related_posts() {
    $current_id = get_the_ID();
    $skills     = get_the_terms( $current_id, 'skill' );
    $args       = array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 3,
        'post__not_in'   => array( $current_id ),
        'no_found_rows'  => true,
        'orderby'        => 'date',
        'order'          => 'DESC',
    );

    if ( $skills && ! is_wp_error( $skills ) ) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'skill',
                'field'    => 'term_id',
                'terms'    => wp_list_pluck( $skills, 'term_id' ),
            ),
        );
    } else {
        $cats = get_the_category( $current_id );
        if ( ! $cats ) {
            return '';
        }
        $args['category__in'] = wp_list_pluck( $cats, 'term_id' );
    }

    $query = new WP_Query( $args );
    if ( ! $query->have_posts() ) {
        return '';
    }

    $html = '<section class="related-posts">'
        . '<h2 class="related-posts__heading">' . esc_html__( 'Related Posts', 'russteicheira' ) . '</h2>'
        . '<div class="related-posts__grid">';

    while ( $query->have_posts() ) {
        $query->the_post();
        $html .= '<article class="related-post">';
        if ( has_post_thumbnail() ) {
            $html .= '<a class="related-post__thumb" href="' . esc_url( get_permalink() ) . '" tabindex="-1" aria-hidden="true">'
                . get_the_post_thumbnail( null, 'blog-card', array( 'loading' => 'lazy' ) ) // Always below the article.
                . '</a>';
        }
        $time  = rt_reading_time();
        $html .= '<div class="related-post__body">'
            . '<a class="related-post__title" href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a>'
            . '<p class="related-post__meta">' . esc_html( get_the_date( 'M j, Y' ) ) . ( $time ? ' &middot; ' . esc_html( $time ) : '' ) . '</p>'
            . '</div>'
            . '</article>';
    }
    wp_reset_postdata();

    $html .= '</div></section>';
    return $html;
}


// ── BLOCK EDITOR: CODE LANGUAGE SELECTOR ─────────────────────
// Injects a "Syntax Highlighting" panel into the Core Code block inspector
// so you can pick a language without editing raw HTML.
function rt_enqueue_block_editor_assets() {
    wp_enqueue_script(
        'rt-code-lang',
        RT_URI . '/js/admin-code-lang.js',
        array( 'wp-blocks', 'wp-element', 'wp-hooks', 'wp-components', 'wp-block-editor', 'wp-i18n' ),
        filemtime( RT_DIR . '/js/admin-code-lang.js' ),
        true
    );
}
add_action( 'enqueue_block_editor_assets', 'rt_enqueue_block_editor_assets' );


// ── PRISM SYNTAX HIGHLIGHTING ─────────────────────────────────
// Load PrismJS only on singular posts/pages that contain a Code block.
// has_block() is the canonical check; the string fallback catches posts
// migrated or saved outside the block editor.
function rt_enqueue_prism() {
    if ( ! is_singular() ) {
        return;
    }
    global $post;
    if ( ! $post ) {
        return;
    }
    if ( ! has_block( 'core/code', $post ) && strpos( $post->post_content, 'wp-block-code' ) === false ) {
        return;
    }
    wp_enqueue_style(
        'rt-prism',
        RT_URI . '/css/prism.css',
        array(),
        filemtime( RT_DIR . '/css/prism.css' )
    );
    wp_enqueue_script(
        'rt-prism',
        RT_URI . '/js/prism.js',
        array(),
        filemtime( RT_DIR . '/js/prism.js' ),
        true
    );
}
add_action( 'wp_enqueue_scripts', 'rt_enqueue_prism' );

// Prepare each rendered Code block for Prism:
//   • add line-numbers to <pre> so the gutter plugin activates
//   • copy the language-* class from <pre> to <code> — the block editor
//     language selector stores its value on the block's className (= <pre>),
//     but Prism expects the class on the inner <code> element
//   • fall back to language-none so the toolbar/copy button still fires
//     even when no language has been picked
add_filter( 'render_block_core/code', function ( $block_content, $block ) {
    // Add line-numbers class to <pre>
    $block_content = preg_replace(
        '/(<pre\b[^>]*class=["\'])/',
        '$1line-numbers ',
        $block_content,
        1
    );

    // If <code> already carries a language class, nothing more to do
    if ( ! preg_match( '/<code\b[^>]*\blanguage-\w/', $block_content ) ) {
        // Check whether the language selector put a language-* class on <pre>
        $lang_class = 'language-none';
        if ( preg_match( '/<pre\b[^>]*\bclass=["\'][^"\']*\b(language-\w+)/', $block_content, $m ) ) {
            $lang_class = $m[1];
        }

        // Apply the language class to <code>
        $block_content = str_replace( '<code>', '<code class="' . $lang_class . '">', $block_content );
        $block_content = preg_replace(
            '/(<code\b[^>]*\bclass=["\'])(?![^"\']*\blanguage-)/',
            '$1' . $lang_class . ' ',
            $block_content,
            1
        );
    }

    // Always wrap with header bar; filename is optional
    $filename      = isset( $block['attrs']['metadata']['filename'] )
        ? sanitize_text_field( $block['attrs']['metadata']['filename'] )
        : '';
    $block_content = '<div class="rt-code-wrap">'
        . '<div class="code-filename">' . esc_html( $filename ) . '</div>'
        . $block_content
        . '</div>';

    return $block_content;
}, 10, 2 );


// ── CUSTOM POST TYPE: PROJECTS + CAPABILITIES ────────────────
function rt_register_post_types() {

	register_post_type( 'capability', array(
		'labels' => array(
			'name'          => __( 'Capabilities',           'russteicheira' ),
			'singular_name' => __( 'Capability',             'russteicheira' ),
			'add_new_item'  => __( 'Add New Capability',     'russteicheira' ),
			'edit_item'     => __( 'Edit Capability',        'russteicheira' ),
			'new_item'      => __( 'New Capability',         'russteicheira' ),
			'view_item'     => __( 'View Capability',        'russteicheira' ),
			'search_items'  => __( 'Search Capabilities',   'russteicheira' ),
			'not_found'          => __( 'No capabilities found',          'russteicheira' ),
			'not_found_in_trash' => __( 'No capabilities found in Trash', 'russteicheira' ),
			'menu_name'          => __( 'Capabilities',                   'russteicheira' ),
		),
		'public'             => false,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => false,
		'query_var'          => false,
		'rewrite'            => false,
		'capability_type'    => array( 'rt_capability', 'rt_capabilities' ),
		'map_meta_cap'       => true,
		'has_archive'        => false,
		'hierarchical'       => false,
		'menu_position'      => 6,
		'menu_icon'          => 'dashicons-awards',
		// title = capability name, excerpt = short description, page-attributes = Order field
		'supports'           => array( 'title', 'excerpt', 'page-attributes' ),
	) );

	register_post_type( 'expertise', array(
		'labels' => array(
			'name'          => __( 'Expertise',          'russteicheira' ),
			'singular_name' => __( 'Expertise',          'russteicheira' ),
			'add_new_item'  => __( 'Add New Expertise',  'russteicheira' ),
			'edit_item'     => __( 'Edit Expertise',     'russteicheira' ),
			'new_item'      => __( 'New Expertise',      'russteicheira' ),
			'search_items'  => __( 'Search Expertise',   'russteicheira' ),
			'not_found'          => __( 'No expertise found',          'russteicheira' ),
			'not_found_in_trash' => __( 'No expertise found in Trash', 'russteicheira' ),
			'view_item'          => __( 'View Expertise',               'russteicheira' ),
			'menu_name'          => __( 'Expertise',                    'russteicheira' ),
		),
		'public'             => false,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => false,
		'query_var'          => false,
		'rewrite'            => false,
		'capability_type'    => array( 'rt_expertise', 'rt_expertises' ),
		'map_meta_cap'       => true,
		'has_archive'        => false,
		'hierarchical'       => false,
		'menu_position'      => 7,
		'menu_icon'          => 'dashicons-admin-tools',
		// title = card title, excerpt = description, page-attributes = Order
		'supports'           => array( 'title', 'excerpt', 'page-attributes' ),
		'taxonomies'         => array( 'skill' ),
	) );

	register_post_type( 'project', array(
		'labels' => array(
			'name'          => __( 'Projects',        'russteicheira' ),
			'singular_name' => __( 'Project',         'russteicheira' ),
			'add_new_item'  => __( 'Add New Project', 'russteicheira' ),
			'edit_item'     => __( 'Edit Project',    'russteicheira' ),
			'new_item'      => __( 'New Project',     'russteicheira' ),
			'view_item'     => __( 'View Project',    'russteicheira' ),
			'search_items'  => __( 'Search Projects', 'russteicheira' ),
			'not_found'          => __( 'No projects found',          'russteicheira' ),
			'not_found_in_trash' => __( 'No projects found in Trash', 'russteicheira' ),
			'menu_name'          => __( 'Projects',                   'russteicheira' ),
		),
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true,
		'rest_base'          => 'projects',
		'query_var'          => true,
		'rewrite'            => array( 'slug' => 'projects' ),
		'capability_type'    => array( 'rt_project', 'rt_projects' ),
		'map_meta_cap'       => true,
		'has_archive'        => true,
		'hierarchical'       => false,
		'menu_position'      => 5,
		'menu_icon'          => 'dashicons-portfolio',
		'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
	) );

	register_post_type( 'certification', array(
		'labels' => array(
			'name'          => __( 'Certifications',         'russteicheira' ),
			'singular_name' => __( 'Certification',          'russteicheira' ),
			'add_new_item'  => __( 'Add New Certification',  'russteicheira' ),
			'edit_item'     => __( 'Edit Certification',     'russteicheira' ),
			'new_item'      => __( 'New Certification',      'russteicheira' ),
			'search_items'  => __( 'Search Certifications',  'russteicheira' ),
			'not_found'          => __( 'No certifications found',          'russteicheira' ),
			'not_found_in_trash' => __( 'No certifications found in Trash', 'russteicheira' ),
			'menu_name'          => __( 'Certifications',                   'russteicheira' ),
		),
		'public'             => false,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => false,
		'query_var'          => false,
		'rewrite'            => false,
		'capability_type'    => array( 'rt_certification', 'rt_certifications' ),
		'map_meta_cap'       => true,
		'has_archive'        => false,
		'hierarchical'       => false,
		'menu_position'      => 8,
		'menu_icon'          => 'dashicons-welcome-learn-more',
		// title = cert name, excerpt = optional description, page-attributes = Order
		'supports'           => array( 'title', 'excerpt', 'page-attributes' ),
	) );

}
add_action( 'init', 'rt_register_post_types' );


// ── CPT CAPABILITIES ──────────────────────────────────────────
// Grant primitive caps for all four custom CPTs to the administrator role.
// Runs on theme activation and once on the first admin_init after activation.
if ( ! function_exists( 'rt_grant_cpt_caps' ) ) {
	function rt_grant_cpt_caps() {
		$administrator = get_role( 'administrator' );
		if ( ! $administrator ) {
			return;
		}
		$plurals = array( 'rt_capabilities', 'rt_expertises', 'rt_projects', 'rt_certifications' );
		foreach ( $plurals as $plural ) {
			foreach ( array(
				"edit_{$plural}",
				"edit_others_{$plural}",
				"edit_published_{$plural}",
				"edit_private_{$plural}",
				"publish_{$plural}",
				"read_private_{$plural}",
				"delete_{$plural}",
				"delete_published_{$plural}",
				"delete_private_{$plural}",
				"delete_others_{$plural}",
			) as $cap ) {
				$administrator->add_cap( $cap );
			}
		}
	}
	add_action( 'after_switch_theme', 'rt_grant_cpt_caps' );
}

// Once per site, for installs where the theme was updated rather than activated.
// The option is named v2 because certifications were added in a second round.
if ( ! function_exists( 'rt_maybe_grant_cpt_caps' ) ) {
	function rt_maybe_grant_cpt_caps() {
		if ( get_option( 'rt_cpt_caps_v2' ) ) {
			return;
		}
		rt_grant_cpt_caps();
		update_option( 'rt_cpt_caps_v2', true, false );
	}
}
add_action( 'admin_init', 'rt_maybe_grant_cpt_caps' );


// ── PROJECT META BOXES ────────────────────────────────────────
function rt_add_project_meta_boxes() {
	add_meta_box(
		'rt_project_details',
		__( 'Project Details', 'russteicheira' ),
		'rt_project_meta_box_cb',
		'project',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'rt_add_project_meta_boxes' );

function rt_project_meta_box_cb( $post ) {
	wp_nonce_field( 'rt_project_meta', 'rt_project_nonce' );
	$url      = get_post_meta( $post->ID, '_project_url',      true );
	$github   = get_post_meta( $post->ID, '_project_github',   true );
	$featured = get_post_meta( $post->ID, '_project_featured', true );
	?>
	<table class="form-table" style="width:100%">
		<tr>
			<th><label for="project_url"><?php esc_html_e( 'Live URL', 'russteicheira' ); ?></label></th>
			<td><input type="url" id="project_url" name="project_url" value="<?php echo esc_attr( $url ); ?>" class="widefat" placeholder="https://…" /></td>
		</tr>
		<tr>
			<th><label for="project_github"><?php esc_html_e( 'GitHub URL', 'russteicheira' ); ?></label></th>
			<td><input type="url" id="project_github" name="project_github" value="<?php echo esc_attr( $github ); ?>" class="widefat" placeholder="https://github.com/…" /></td>
		</tr>
		<tr>
			<th><label for="project_featured"><?php esc_html_e( 'Featured', 'russteicheira' ); ?></label></th>
			<td>
				<input type="checkbox" id="project_featured" name="project_featured" value="1" <?php checked( $featured, '1' ); ?> />
				<label for="project_featured"><?php esc_html_e( 'Show on homepage', 'russteicheira' ); ?></label>
			</td>
		</tr>
	</table>
	<?php
}

function rt_save_project_meta( $post_id ) {
	// The block editor sends these fields as a normal form too, never through the REST API.
	if ( ! isset( $_POST['rt_project_nonce'] ) ||
		 ! wp_verify_nonce( $_POST['rt_project_nonce'], 'rt_project_meta' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! isset( $_POST['project_url'] ) && ! isset( $_POST['project_github'] ) && ! isset( $_POST['project_featured'] ) ) {
		return;
	}

	$url      = isset( $_POST['project_url'] )      ? esc_url_raw( wp_unslash( $_POST['project_url'] ) )            : '';
	$github   = isset( $_POST['project_github'] )   ? esc_url_raw( wp_unslash( $_POST['project_github'] ) )         : '';
	$featured = isset( $_POST['project_featured'] ) ? sanitize_text_field( wp_unslash( $_POST['project_featured'] ) ) : '';
	$allowed_schemes = array( 'http', 'https' );
	if ( $url    && ! in_array( wp_parse_url( $url,    PHP_URL_SCHEME ), $allowed_schemes, true ) ) { $url    = ''; }
	if ( $github && ! in_array( wp_parse_url( $github, PHP_URL_SCHEME ), $allowed_schemes, true ) ) { $github = ''; }

	update_post_meta( $post_id, '_project_url',      $url );
	update_post_meta( $post_id, '_project_github',   $github );
	update_post_meta( $post_id, '_project_featured', $featured );
}
add_action( 'save_post_project', 'rt_save_project_meta' );


// ── CAPABILITY META BOX ───────────────────────────────────────
function rt_add_capability_meta_boxes() {
	add_meta_box(
		'rt_capability_details',
		__( 'Capability Details', 'russteicheira' ),
		'rt_capability_meta_box_cb',
		'capability',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'rt_add_capability_meta_boxes' );

function rt_capability_meta_box_cb( $post ) {
	wp_nonce_field( 'rt_capability_meta', 'rt_capability_nonce' );
	$icon = get_post_meta( $post->ID, '_capability_icon', true );
	$icon = $icon ? $icon : '📄';
	?>
	<p>
		<label for="capability_icon"><strong><?php esc_html_e( 'Icon (emoji)', 'russteicheira' ); ?></strong></label><br>
		<input type="text" id="capability_icon" name="capability_icon"
			value="<?php echo esc_attr( $icon ); ?>"
			style="width:60px;font-size:1.5em;text-align:center;margin-top:4px;" />
	</p>
	<p class="description"><?php esc_html_e( 'Default: 📄. Title: 40 chars max. Excerpt (description): 50 chars per line, 100 max.', 'russteicheira' ); ?></p>
	<p class="description" style="margin-top:8px;color:#b00;"><strong><?php esc_html_e( 'Limit: 5 published.', 'russteicheira' ); ?></strong> <?php esc_html_e( 'A 6th reverts to Draft. Use Order (Page Attributes) to control sequence.', 'russteicheira' ); ?></p>
	<?php
}

function rt_save_capability_meta( $post_id ) {
	if ( ! isset( $_POST['rt_capability_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( $_POST['rt_capability_nonce'], 'rt_capability_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$icon = isset( $_POST['capability_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['capability_icon'] ) ) : '';
	if ( ! $icon ) {
		$icon = '📄';
	}
	update_post_meta( $post_id, '_capability_icon', $icon );
}
add_action( 'save_post_capability', 'rt_save_capability_meta' );

function rt_capability_limit_fields( $data, $postarr ) {
	if ( 'capability' !== $data['post_type'] ) {
		return $data;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return $data;
	}
	$uid     = get_current_user_id();
	$post_id = isset( $postarr['ID'] ) ? intval( $postarr['ID'] ) : 0;

	// Enforce 5-item publish limit — runs before the row is written, covers all save paths.
	if ( 'publish' === $data['post_status'] ) {
		$published    = new WP_Query( array(
			'post_type'      => 'capability',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );
		$ids          = array_map( 'intval', $published->posts );
		$others_count = count( array_diff( $ids, array( $post_id ) ) );
		if ( $others_count >= 5 ) {
			$data['post_status'] = 'draft';
			set_transient( 'rt_cap_limit_' . $uid, true, 60 );
		}
	}

	if ( 'publish' === $data['post_status'] && '' === trim( $data['post_title'] ) ) {
		$data['post_status'] = 'draft';
		set_transient( 'rt_cap_empty_' . $uid, true, 60 );
	}

	if ( mb_strlen( $data['post_title'] ) > 40 ) {
		$data['post_title'] = mb_substr( $data['post_title'], 0, 40 );
		set_transient( 'rt_cap_title_trimmed_' . $uid, true, 60 );
	}

	if ( mb_strlen( $data['post_excerpt'] ) > 100 ) {
		$data['post_excerpt'] = mb_substr( $data['post_excerpt'], 0, 100 );
		set_transient( 'rt_cap_excerpt_trimmed_' . $uid, true, 60 );
	}

	return $data;
}
add_filter( 'wp_insert_post_data', 'rt_capability_limit_fields', 10, 2 );

function rt_capability_admin_notices() {
	$uid = get_current_user_id();

	if ( get_transient( 'rt_cap_empty_' . $uid ) ) {
		delete_transient( 'rt_cap_empty_' . $uid );
		echo '<div class="notice notice-error is-dismissible"><p><strong>'
			. esc_html__( 'Title required:', 'russteicheira' )
			. '</strong> '
			. esc_html__( 'A capability must have a title to be published. This item was saved as a Draft.', 'russteicheira' )
			. '</p></div>';
	}

	if ( get_transient( 'rt_cap_limit_' . $uid ) ) {
		delete_transient( 'rt_cap_limit_' . $uid );
		echo '<div class="notice notice-error is-dismissible"><p><strong>'
			. esc_html__( 'Capability limit reached:', 'russteicheira' )
			. '</strong> '
			. esc_html__( 'Only 5 capabilities may be published at once. This item was saved as a Draft.', 'russteicheira' )
			. '</p></div>';
	}

	if ( get_transient( 'rt_cap_title_trimmed_' . $uid ) ) {
		delete_transient( 'rt_cap_title_trimmed_' . $uid );
		echo '<div class="notice notice-warning is-dismissible"><p><strong>'
			. esc_html__( 'Title trimmed:', 'russteicheira' )
			. '</strong> '
			. esc_html__( 'The title exceeded 40 characters and was automatically cut to the limit.', 'russteicheira' )
			. '</p></div>';
	}

	if ( get_transient( 'rt_cap_excerpt_trimmed_' . $uid ) ) {
		delete_transient( 'rt_cap_excerpt_trimmed_' . $uid );
		echo '<div class="notice notice-warning is-dismissible"><p><strong>'
			. esc_html__( 'Description trimmed:', 'russteicheira' )
			. '</strong> '
			. esc_html__( 'The excerpt exceeded 100 characters and was automatically cut to the limit.', 'russteicheira' )
			. '</p></div>';
	}
}
add_action( 'admin_notices', 'rt_capability_admin_notices' );

// Live counters for title and excerpt on the capability edit screen.
// Note: shares handle + object name with rt_expertise_field_counters below.
// The post_type guards are mutually exclusive, so only one ever runs per page.
function rt_capability_excerpt_counter() {
	$screen = get_current_screen();
	if ( ! $screen || 'capability' !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}
	wp_enqueue_script( 'rt-admin-field-counters', RT_URI . '/js/admin-field-counters.js', array(), RT_VERSION, true );
	wp_localize_script( 'rt-admin-field-counters', 'rtFieldCounters', array(
		'titleMax'    => 40,
		'titleWarn'   => 30,
		'excerptMax'  => 100,
		'excerptWarn' => 50,
		'excerptHint' => '50 chars = one comfortable line',
	) );
}
add_action( 'admin_enqueue_scripts', 'rt_capability_excerpt_counter' );


// ── EXPERTISE META BOX ───────────────────────────────────────
function rt_add_expertise_meta_boxes() {
	add_meta_box(
		'rt_expertise_details',
		__( 'Expertise Details', 'russteicheira' ),
		'rt_expertise_meta_box_cb',
		'expertise',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'rt_add_expertise_meta_boxes' );

function rt_expertise_meta_box_cb( $post ) {
	wp_nonce_field( 'rt_expertise_meta', 'rt_expertise_nonce' );
	$icon = get_post_meta( $post->ID, '_expertise_icon', true );
	$icon = $icon ? $icon : '📄';
	?>
	<p>
		<label for="expertise_icon"><strong><?php esc_html_e( 'Icon (emoji)', 'russteicheira' ); ?></strong></label><br>
		<input type="text" id="expertise_icon" name="expertise_icon"
			value="<?php echo esc_attr( $icon ); ?>"
			style="width:60px;font-size:1.5em;text-align:center;margin-top:4px;" />
	</p>
	<p class="description"><?php esc_html_e( 'Default: 📄. Title: 32 chars max. Excerpt (description): 42 chars per line, 200 max. Skills panel for tags.', 'russteicheira' ); ?></p>
	<?php
}

function rt_save_expertise_meta( $post_id ) {
	if ( ! isset( $_POST['rt_expertise_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( $_POST['rt_expertise_nonce'], 'rt_expertise_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$icon = isset( $_POST['expertise_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['expertise_icon'] ) ) : '';
	if ( ! $icon ) {
		$icon = '📄';
	}
	update_post_meta( $post_id, '_expertise_icon', $icon );
}
add_action( 'save_post_expertise', 'rt_save_expertise_meta' );


// ── CERTIFICATION META BOXES ──────────────────────────────────
function rt_add_cert_meta_boxes() {
	add_meta_box(
		'rt_cert_details',
		__( 'Certification Details', 'russteicheira' ),
		'rt_cert_meta_box_cb',
		'certification',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'rt_add_cert_meta_boxes' );

function rt_cert_meta_box_cb( $post ) {
	wp_nonce_field( 'rt_cert_meta', 'rt_cert_nonce' );
	$icon    = get_post_meta( $post->ID, '_cert_icon',    true );
	$issuer  = get_post_meta( $post->ID, '_cert_issuer',  true );
	$date    = get_post_meta( $post->ID, '_cert_date',    true );
	$expires = get_post_meta( $post->ID, '_cert_expires', true );
	$cert_id = get_post_meta( $post->ID, '_cert_id',      true );
	$url     = get_post_meta( $post->ID, '_cert_url',     true );
	?>
	<table class="form-table" style="margin-top:0;">
		<tr>
			<th style="width:180px;">
				<label for="cert_icon"><?php esc_html_e( 'Icon (emoji)', 'russteicheira' ); ?></label>
			</th>
			<td>
				<input type="text" id="cert_icon" name="cert_icon"
					value="<?php echo esc_attr( $icon ); ?>"
					style="width:60px;font-size:1.4rem;text-align:center;" />
				<p class="description"><?php esc_html_e( 'Emoji shown on the card (e.g. 🏅 🎓 🔐 📜). Defaults to 🏅 if blank.', 'russteicheira' ); ?></p>
			</td>
		</tr>
		<tr>
			<th>
				<label for="cert_issuer"><?php esc_html_e( 'Issuing Organization', 'russteicheira' ); ?></label>
			</th>
			<td>
				<input type="text" id="cert_issuer" name="cert_issuer"
					value="<?php echo esc_attr( $issuer ); ?>"
					class="regular-text"
					placeholder="<?php esc_attr_e( 'e.g. ISC2, CompTIA, ISACA', 'russteicheira' ); ?>" />
			</td>
		</tr>
		<tr>
			<th>
				<label for="cert_date"><?php esc_html_e( 'Issue Date', 'russteicheira' ); ?></label>
			</th>
			<td>
				<input type="text" id="cert_date" name="cert_date"
					value="<?php echo esc_attr( $date ); ?>"
					style="width:160px;"
					placeholder="<?php esc_attr_e( 'e.g. 2023 or Jan 2023', 'russteicheira' ); ?>" />
			</td>
		</tr>
		<tr>
			<th>
				<label for="cert_expires"><?php esc_html_e( 'Expiry Date', 'russteicheira' ); ?></label>
			</th>
			<td>
				<input type="text" id="cert_expires" name="cert_expires"
					value="<?php echo esc_attr( $expires ); ?>"
					style="width:160px;"
					placeholder="<?php esc_attr_e( 'e.g. 2026 or Jan 2026', 'russteicheira' ); ?>" />
				<p class="description"><?php esc_html_e( 'Leave blank if the certification does not expire.', 'russteicheira' ); ?></p>
			</td>
		</tr>
		<tr>
			<th>
				<label for="cert_id"><?php esc_html_e( 'Credential ID', 'russteicheira' ); ?></label>
			</th>
			<td>
				<input type="text" id="cert_id" name="cert_id"
					value="<?php echo esc_attr( $cert_id ); ?>"
					class="regular-text"
					placeholder="<?php esc_attr_e( 'e.g. ABC-123456', 'russteicheira' ); ?>" />
				<p class="description"><?php esc_html_e( 'Credential or certificate ID number. Leave blank to hide.', 'russteicheira' ); ?></p>
			</td>
		</tr>
		<tr>
			<th>
				<label for="cert_url"><?php esc_html_e( 'Credential URL', 'russteicheira' ); ?></label>
			</th>
			<td>
				<input type="url" id="cert_url" name="cert_url"
					value="<?php echo esc_attr( $url ); ?>"
					class="large-text"
					placeholder="https://" />
				<p class="description"><?php esc_html_e( 'Link to the digital credential or verification page. Leave blank to hide the "Verify →" link.', 'russteicheira' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}

function rt_save_cert_meta( $post_id ) {
	if ( ! isset( $_POST['rt_cert_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( $_POST['rt_cert_nonce'], 'rt_cert_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$text_fields = array( 'cert_icon' => '_cert_icon', 'cert_issuer' => '_cert_issuer', 'cert_date' => '_cert_date', 'cert_expires' => '_cert_expires', 'cert_id' => '_cert_id' );
	foreach ( $text_fields as $post_key => $meta_key ) {
		if ( isset( $_POST[ $post_key ] ) ) {
			update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $post_key ] ) ) );
		}
	}
	$url = isset( $_POST['cert_url'] ) ? esc_url_raw( wp_unslash( $_POST['cert_url'] ) ) : '';
	update_post_meta( $post_id, '_cert_url', $url );
}
add_action( 'save_post_certification', 'rt_save_cert_meta' );

function rt_certification_limit_fields( $data ) {
	if ( 'certification' !== $data['post_type'] ) {
		return $data;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return $data;
	}
	if ( 'publish' === $data['post_status'] && '' === trim( $data['post_title'] ) ) {
		$data['post_status'] = 'draft';
		set_transient( 'rt_cert_empty_' . get_current_user_id(), true, 60 );
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'rt_certification_limit_fields' );

function rt_certification_admin_notices() {
	$uid = get_current_user_id();
	if ( get_transient( 'rt_cert_empty_' . $uid ) ) {
		delete_transient( 'rt_cert_empty_' . $uid );
		echo '<div class="notice notice-error is-dismissible"><p><strong>'
			. esc_html__( 'Title required:', 'russteicheira' )
			. '</strong> '
			. esc_html__( 'A certification must have a name (title) to be published. This item was saved as a Draft.', 'russteicheira' )
			. '</p></div>';
	}
}
add_action( 'admin_notices', 'rt_certification_admin_notices' );

// Hard-limit title (32) and excerpt (200) before the row hits the database.
function rt_expertise_limit_fields( $data ) {
	if ( 'expertise' !== $data['post_type'] ) {
		return $data;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return $data;
	}
	$uid = get_current_user_id();

	if ( 'publish' === $data['post_status'] && '' === trim( $data['post_title'] ) ) {
		$data['post_status'] = 'draft';
		set_transient( 'rt_exp_empty_' . $uid, true, 60 );
	}

	if ( mb_strlen( $data['post_title'] ) > 32 ) {
		$data['post_title'] = mb_substr( $data['post_title'], 0, 32 );
		set_transient( 'rt_exp_title_trimmed_' . $uid, true, 60 );
	}

	if ( mb_strlen( $data['post_excerpt'] ) > 200 ) {
		$data['post_excerpt'] = mb_substr( $data['post_excerpt'], 0, 200 );
		set_transient( 'rt_exp_excerpt_trimmed_' . $uid, true, 60 );
	}

	return $data;
}
add_filter( 'wp_insert_post_data', 'rt_expertise_limit_fields' );

function rt_expertise_trim_notices() {
	$uid = get_current_user_id();

	if ( get_transient( 'rt_exp_empty_' . $uid ) ) {
		delete_transient( 'rt_exp_empty_' . $uid );
		echo '<div class="notice notice-error is-dismissible"><p><strong>'
			. esc_html__( 'Title required:', 'russteicheira' )
			. '</strong> '
			. esc_html__( 'An expertise item must have a title to be published. This item was saved as a Draft.', 'russteicheira' )
			. '</p></div>';
	}

	if ( get_transient( 'rt_exp_title_trimmed_' . $uid ) ) {
		delete_transient( 'rt_exp_title_trimmed_' . $uid );
		echo '<div class="notice notice-warning is-dismissible"><p><strong>'
			. esc_html__( 'Title trimmed:', 'russteicheira' )
			. '</strong> '
			. esc_html__( 'The title exceeded 32 characters and was automatically cut to the limit.', 'russteicheira' )
			. '</p></div>';
	}

	if ( get_transient( 'rt_exp_excerpt_trimmed_' . $uid ) ) {
		delete_transient( 'rt_exp_excerpt_trimmed_' . $uid );
		echo '<div class="notice notice-warning is-dismissible"><p><strong>'
			. esc_html__( 'Description trimmed:', 'russteicheira' )
			. '</strong> '
			. esc_html__( 'The excerpt exceeded 200 characters and was automatically cut to the limit.', 'russteicheira' )
			. '</p></div>';
	}
}
add_action( 'admin_notices', 'rt_expertise_trim_notices' );

// Live counters for title and excerpt on the expertise edit screen.
function rt_expertise_field_counters() {
	$screen = get_current_screen();
	if ( ! $screen || 'expertise' !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}
	wp_enqueue_script( 'rt-admin-field-counters', RT_URI . '/js/admin-field-counters.js', array(), RT_VERSION, true );
	wp_localize_script( 'rt-admin-field-counters', 'rtFieldCounters', array(
		'titleMax'    => 32,
		'titleWarn'   => 24,
		'excerptMax'  => 200,
		'excerptWarn' => 42,
		'excerptHint' => '42 chars = one comfortable line',
	) );
}
add_action( 'admin_enqueue_scripts', 'rt_expertise_field_counters' );


// ── CONTACT FORM AJAX ─────────────────────────────────────────
// Rate limits count by site_guard_visitor_key() (Cloudflare detected automatically).

function rt_handle_contact() {
	// Spam checks (inc/site-guard/form-guard.php): honeypot, signed timestamp (instead of a
	// nonce, which goes stale on cached pages), 5 per visitor per hour,
	// Turnstile/reCAPTCHA, link check.
	$message_raw = isset( $_POST['message'] ) && is_string( $_POST['message'] ) ? wp_unslash( $_POST['message'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- only scanned for links.
	$guard       = site_guard_form_check( 'contact', array( 'limit' => 5, 'text' => $message_raw ) );
	switch ( $guard['status'] ) {
		case 'honeypot':
			// Pretend it worked; bots don't need to know.
			wp_send_json_success( array( 'message' => __( "Message sent! I'll be in touch soon.", 'russteicheira' ) ) );
			return;
		case 'expired':
			wp_send_json_error( array( 'message' => __( 'This page was open too long or didn\'t load fully. Please refresh the page and send your message again.', 'russteicheira' ) ) );
			return;
		case 'busy':
			wp_send_json_error( array( 'message' => __( 'Too many messages sent. Please try again later.', 'russteicheira' ) ) );
			return;
		case 'too_fast':
		case 'spam':
			wp_send_json_error( array( 'message' => __( "Your message couldn't be verified as coming from a person. Please try again or email me directly.", 'russteicheira' ) ) );
			return;
	}

	// Text only: a list (email[]=…) is never sent by the real form and counts as empty.
	$fields = array();
	foreach ( array( 'name', 'email', 'subject' ) as $key ) {
		$fields[ $key ] = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- sanitized just below.
	}
	$name    = sanitize_text_field( $fields['name'] );
	$email   = sanitize_email( $fields['email'] );
	$subject = sanitize_text_field( $fields['subject'] );
	$message = mb_substr( sanitize_textarea_field( $message_raw ), 0, 2000 );

	// Strip CRLF and angle brackets to prevent header injection via $name/$subject.
	$name    = mb_substr( str_replace( array( "\r", "\n", '<', '>' ), '', $name ), 0, 100 );
	$subject = str_replace( array( "\r", "\n" ), '', $subject );
	$subject = $subject ? mb_substr( $subject, 0, 200 ) : 'Contact Form Submission';

	if ( ! $name || ! is_email( $email ) || ! $message ) {
		wp_send_json_error( array( 'message' => __( 'Please fill in all required fields.', 'russteicheira' ) ) );
		return;
	}

	// wp_mail() splits Reply-To at commas, so "Doe, Jane" would break it.
	$reply_name = trim( preg_replace( '/[ ,;"\\\\]+/', ' ', $name ) );

	$to      = get_option( 'admin_email' );
	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . $reply_name . ' <' . $email . '>',
	);
	$body = sprintf(
		"Name: %s\nEmail: %s\nSubject: %s\n\nMessage:\n%s",
		$name, $email, $subject, $message
	);

	// Count every attempt regardless of delivery outcome — counting only on success
	// would let a broken SMTP connection bypass the rate limit entirely.
	site_guard_form_record( 'contact', HOUR_IN_SECONDS );

	// Doubtful messages are still sent, flagged, rather than lose a real one.
	if ( in_array( 'links', $guard['flags'], true ) ) {
		$subject = '[Possible spam] ' . $subject;
		$body   .= "\n\n(This message contains several links, which is common in spam. Don't click them unless you recognize the sender.)";
	} elseif ( in_array( 'unverified', $guard['flags'], true ) ) {
		$subject = '[Unverified] ' . $subject;
	}

	$sent = wp_mail( $to, '[russteicheira.net] ' . $subject, $body, $headers );

	if ( $sent ) {
		wp_send_json_success( array( 'message' => __( "Message sent! I'll be in touch soon.", 'russteicheira' ) ) );
	} else {
		error_log( 'rt_handle_contact: wp_mail failed' );
		wp_send_json_error( array( 'message' => __( 'Something went wrong. Please email me directly.', 'russteicheira' ) ) );
	}
}
add_action( 'wp_ajax_nopriv_rt_contact', 'rt_handle_contact' );
add_action( 'wp_ajax_rt_contact',        'rt_handle_contact' );


// ── WIDGETS ───────────────────────────────────────────────────
function rt_register_sidebars() {
	register_sidebar( array(
		'name'          => __( 'Blog Sidebar', 'russteicheira' ),
		'id'            => 'blog-sidebar',
		'description'   => __( 'Widgets for the blog sidebar.', 'russteicheira' ),
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>',
	) );
}
add_action( 'widgets_init', 'rt_register_sidebars' );


// ── EXCERPT ───────────────────────────────────────────────────
function rt_excerpt_length( $length ) {
	return 25;
}
add_filter( 'excerpt_length', 'rt_excerpt_length' );

function rt_excerpt_more( $more ) {
	return '&hellip;';
}
add_filter( 'excerpt_more', 'rt_excerpt_more' );


// ── COMMENTS ──────────────────────────────────────────────────
// No Website field: Site Guard removes it (inc/site-guard/form-guard.php).

add_filter( 'comment_form_fields', function ( $fields ) {
	$order   = array( 'author', 'email', 'comment', 'cookies' );
	$ordered = array();
	foreach ( $order as $key ) {
		if ( isset( $fields[ $key ] ) ) {
			$ordered[ $key ] = $fields[ $key ];
		}
	}
	foreach ( $fields as $key => $field ) {
		if ( ! isset( $ordered[ $key ] ) ) {
			$ordered[ $key ] = $field;
		}
	}
	return $ordered;
} );

/**
 * After a visitor comments, return to a confirmation above the comments. By
 * default WordPress jumps to the new comment, which isn't there while it waits
 * for approval, so the page only seemed to reload.
 */
function rt_comment_redirect( $location, $comment ) {
	if ( ! $comment instanceof WP_Comment ) {
		return $location;
	}
	$sent = '1' === (string) $comment->comment_approved ? 'posted' : 'pending';
	return add_query_arg( 'comment-sent', $sent, strtok( $location, '#' ) ) . '#comment-notice';
}
add_filter( 'comment_post_redirect', 'rt_comment_redirect', 10, 2 );

/**
 * 'posted' or 'pending' right after commenting, otherwise ''.
 */
function rt_comment_sent() {
	// phpcs:ignore WordPress.Security.NonceVerification -- only picks one of two fixed messages.
	$sent = isset( $_GET['comment-sent'] ) ? wp_unslash( $_GET['comment-sent'] ) : '';
	return in_array( $sent, array( 'posted', 'pending' ), true ) ? $sent : '';
}

// The confirmation page can show the visitor's own unapproved comment: never cache it.
function rt_comment_sent_no_cache() {
	if ( is_singular() && rt_comment_sent() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
}
add_action( 'template_redirect', 'rt_comment_sent_no_cache', 1 );

// ── SECURITY ──────────────────────────────────────────────────
// Site Guard sends the other security headers and hides the WordPress version.
/**
 * The theme's Content-Security-Policy for front-end pages, sent by Site Guard.
 * frame-ancestors 'self' (not 'none') so the Customizer can show its
 * same-site preview frame; Gravatar serves comment avatars; the spam check's
 * provider is allowed when it's switched on. No plugins (object-src), no changing
 * where relative links point (base-uri), and forms only post back to this site.
 */
function rt_content_security_policy() {
	$captcha    = site_guard_captcha_csp_sources();
	$script_src = trim( "'self' 'unsafe-inline' " . implode( ' ', $captcha['script'] ) );
	$frame_src  = $captcha['frame'] ? ' frame-src ' . implode( ' ', $captcha['frame'] ) . ';' : '';
	$csp        = "default-src 'self'; script-src {$script_src}; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://secure.gravatar.com; font-src 'self';{$frame_src} frame-ancestors 'self'; object-src 'none'; base-uri 'self'; form-action 'self';";
	/**
	 * Filters the Content-Security-Policy header the theme sends on front-end
	 * pages. Return '' to send none, e.g. when the host or a CDN sets its own
	 * (production replaces it with a Cloudflare Transform Rule; see README).
	 *
	 * @param string $csp The policy.
	 */
	return (string) apply_filters( 'rt_content_security_policy', $csp );
}
add_filter( 'site_guard_content_security_policy', 'rt_content_security_policy' );


// ── TAXONOMY: Skills (for the About page badges) ─────────────
function rt_register_skill_taxonomy() {
	register_taxonomy( 'skill', array( 'expertise', 'post' ), array(
		'labels' => array(
			'name'                       => __( 'Skills',            'russteicheira' ),
			'singular_name'              => __( 'Skill',             'russteicheira' ),
			'search_items'               => __( 'Search Skills',     'russteicheira' ),
			'all_items'                  => __( 'All Skills',        'russteicheira' ),
			'edit_item'                  => __( 'Edit Skill',        'russteicheira' ),
			'update_item'                => __( 'Update Skill',      'russteicheira' ),
			'add_new_item'               => __( 'Add New Skill',     'russteicheira' ),
			'new_item_name'              => __( 'New Skill Name',    'russteicheira' ),
			'menu_name'                  => __( 'Skills',            'russteicheira' ),
			/* tag-style UI labels */
			'popular_items'              => __( 'Popular Skills',    'russteicheira' ),
			'separate_items_with_commas' => __( 'Separate skills with commas', 'russteicheira' ),
			'add_or_remove_items'        => __( 'Add or remove skills', 'russteicheira' ),
			'choose_from_most_used'      => __( 'Choose from the most used skills', 'russteicheira' ),
			'not_found'                  => __( 'No skills found.',  'russteicheira' ),
		),
		'hierarchical'          => false,   // false = tag UI (free-form), true = category UI
		'show_ui'               => true,
		'show_in_rest'          => true,    // enables the block editor tag panel
		'show_admin_column'     => true,
		'show_in_nav_menus'     => false,
		'publicly_queryable'    => true,
		'query_var'             => true,
		'rewrite'               => array( 'slug' => 'skill' ),
	) );
	// Explicit association ensures the admin meta box appears regardless of init order.
	register_taxonomy_for_object_type( 'skill',    'expertise' );
	register_taxonomy_for_object_type( 'skill',    'post' );
	register_taxonomy_for_object_type( 'skill',    'project' );
	register_taxonomy_for_object_type( 'post_tag', 'project' );
}
add_action( 'init', 'rt_register_skill_taxonomy' );

// ── SERIES TAXONOMY ───────────────────────────────────────────
function rt_register_series_taxonomy() {
	register_taxonomy( 'series', array( 'post' ), array(
		'labels' => array(
			'name'          => __( 'Series',            'russteicheira' ),
			'singular_name' => __( 'Series',            'russteicheira' ),
			'search_items'  => __( 'Search Series',     'russteicheira' ),
			'all_items'     => __( 'All Series',        'russteicheira' ),
			'edit_item'     => __( 'Edit Series',       'russteicheira' ),
			'update_item'   => __( 'Update Series',     'russteicheira' ),
			'add_new_item'  => __( 'Add New Series',    'russteicheira' ),
			'new_item_name' => __( 'New Series Name',   'russteicheira' ),
			'menu_name'     => __( 'Series',            'russteicheira' ),
			'not_found'     => __( 'No series found.',  'russteicheira' ),
		),
		'hierarchical'       => true,   // category-style UI — a series is a named group
		'show_ui'            => true,
		'show_in_rest'       => true,
		'show_admin_column'  => true,
		'show_in_nav_menus'  => false,
		'publicly_queryable' => true,
		'query_var'          => true,
		'rewrite'            => array( 'slug' => 'series' ),
	) );
}
add_action( 'init', 'rt_register_series_taxonomy' );

/**
 * Return $ids reordered by the admin-saved series order stored in term meta,
 * with any IDs not present in the stored list appended at the end.
 *
 * @param int[] $ids     Post IDs already filtered to those that should appear.
 * @param int   $term_id The series term ID.
 * @return int[]
 */
function rt_apply_series_order( array $ids, $term_id ) {
	$stored = get_term_meta( (int) $term_id, '_rt_series_order', true );
	if ( empty( $stored ) || ! is_array( $stored ) ) {
		return $ids;
	}
	$ids_int    = array_map( 'intval', $ids );
	$stored_int = array_map( 'intval', $stored );
	$ordered    = array_values( array_intersect( $stored_int, $ids_int ) );
	$remaining  = array_values( array_diff( $ids_int, $ordered ) );
	return array_merge( $ordered, $remaining );
}

/**
 * Build the "Part X of Y" series nav block for single posts.
 * Posts in a series are ordered by publish date ASC.
 * Returns empty string when the current post belongs to no series,
 * or when it is the only post in the series.
 */
function rt_series_nav() {
	if ( ! is_singular( 'post' ) ) return '';

	$terms = get_the_terms( get_the_ID(), 'series' );
	if ( ! $terms || is_wp_error( $terms ) ) return '';

	$series = $terms[0]; // use the first series only

	$posts = get_posts( array(
		'post_type'        => 'post',
		'post_status'      => 'publish',
		'tax_query'        => array(
			array(
				'taxonomy' => 'series',
				'field'    => 'term_id',
				'terms'    => $series->term_id,
			),
		),
		'orderby'          => 'date',
		'order'            => 'ASC',
		'posts_per_page'   => -1,
		'fields'           => 'ids',
		'suppress_filters' => false,
	) );

	$posts = rt_apply_series_order( array_map( 'intval', $posts ), $series->term_id );

	if ( count( $posts ) < 2 ) return '';

	$current_id  = get_the_ID();
	$current_idx = array_search( $current_id, $posts, true );
	if ( $current_idx === false ) return '';

	$total = count( $posts );
	$part  = $current_idx + 1;

	$label = sprintf(
		/* translators: 1: current part number, 2: total parts */
		esc_html__( 'Part %1$d of %2$d', 'russteicheira' ),
		$part,
		$total
	);

	$html  = '<nav class="series-nav" aria-label="'
		. esc_attr( sprintf( __( '%s — series navigation', 'russteicheira' ), $series->name ) ) . '">';
	$html .= '<p class="series-nav__eyebrow">' . esc_html__( 'Series', 'russteicheira' ) . '</p>';
	$html .= '<p class="series-nav__title">' . esc_html( $series->name ) . '</p>';
	$html .= '<p class="series-nav__count">' . $label . '</p>';
	$html .= '<ol class="series-nav__list">';

	foreach ( $posts as $pid ) {
		$is_current = ( (int) $pid === (int) $current_id );
		if ( $is_current ) {
			$html .= '<li class="series-nav__item series-nav__item--current" aria-current="page">'
				. esc_html( get_the_title( $pid ) )
				. '</li>';
		} else {
			$html .= '<li class="series-nav__item"><a href="'
				. esc_url( get_permalink( $pid ) ) . '">'
				. esc_html( get_the_title( $pid ) )
				. '</a></li>';
		}
	}

	$html .= '</ol></nav>';

	return $html;
}

// Skill and tag pages show blog posts and projects, not expertise entries. (WordPress's own
// default for tags is posts only, so tags used just on projects led to empty pages.)
add_action( 'pre_get_posts', function ( $query ) {
	if ( ! is_admin() && $query->is_main_query() && ( $query->is_tax( 'skill' ) || $query->is_tag() ) ) {
		$query->set( 'post_type', array( 'post', 'project' ) );
	}
} );


// ── PAGE CACHE FLUSH ──────────────────────────────────────────
// Clear Jetpack Boost and W3TC page caches when Section settings are saved,
// so changes to meta toggles and header text appear immediately on the frontend.
function rt_flush_page_cache() {
	// W3 Total Cache
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
	// Jetpack Boost — action-based clear
	do_action( 'jetpack_boost_clear_cache' );
	// Jetpack Boost — filesystem fallback (runs as www-data, so has write access)
	$cache_dir = WP_CONTENT_DIR . '/boost-cache/cache/';
	if ( is_dir( $cache_dir ) ) {
		$it = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $cache_dir, RecursiveDirectoryIterator::SKIP_DOTS )
		);
		foreach ( $it as $file ) {
			if ( $file->isFile() && 'html' === $file->getExtension() && 'index.html' !== $file->getFilename() ) {
				@unlink( $file->getPathname() );
			}
		}
	}
}
add_action( 'update_option_rt_sections', 'rt_flush_page_cache' );
add_action( 'add_option_rt_sections',    'rt_flush_page_cache' );


// ── HELPER: section header (eyebrow / heading / sub) ─────────
/**
 * The eyebrow, heading, and sub-heading of a homepage section, from
 * WP Admin → Sections, with fallbacks for the ones left blank.
 *
 * @param string $section  Section key: 'expertise', 'portfolio', or 'blog'.
 * @param array  $defaults Fallback strings: keys 'eyebrow', 'heading', 'sub'.
 * @return array
 */
if ( ! function_exists( 'rt_get_section_header' ) ) {
	function rt_get_section_header( $section, $defaults = array() ) {
		$header = array();
		foreach ( array( 'eyebrow', 'heading', 'sub' ) as $key ) {
			$header[ $key ] = rt_section_opt( $section, $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
		}
		return $header;
	}
}


