<?php
/**
 * Math Test Theme – functions.php
 *
 * Loads inc files and enqueues assets.
 *
 * @package Math_Test_Theme
 */

defined( 'ABSPATH' ) || exit;

define( 'MTT_VERSION',   '1.0.0' );
define( 'MTT_DIR',       get_template_directory() );
define( 'MTT_URI',       get_template_directory_uri() );

// ── Load inc files ─────────────────────────────────────────────────────────

require_once MTT_DIR . '/inc/theme-setup.php';
require_once MTT_DIR . '/inc/template-functions.php';

// ── Enqueue scripts & styles ───────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', function () {
    // Main stylesheet.
    wp_enqueue_style(
        'math-test-theme',
        MTT_URI . '/assets/css/style.css',
        [],
        MTT_VERSION
    );

    // EDD stylesheet (if EDD is active).
    if ( function_exists( 'EDD' ) ) {
        wp_enqueue_style( 'edd-styles' );
    }

    // Main JS.
    wp_enqueue_script(
        'math-test-theme-js',
        MTT_URI . '/assets/js/main.js',
        [],
        MTT_VERSION,
        true   // Load in footer.
    );

    // Localize script for AJAX and settings.
    wp_localize_script( 'math-test-theme-js', 'mttData', [
        'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
        'homeUrl'   => home_url( '/' ),
        'siteName'  => get_bloginfo( 'name' ),
    ] );
} );

// ── Admin bar ──────────────────────────────────────────────────────────────

// Move admin bar below sticky header on front-end.
add_action( 'wp_head', function () {
    if ( is_admin_bar_showing() ) {
        echo '<style>body.admin-bar .site-header { top: 32px; }</style>' . "\n";
        echo '<style>@media screen and (max-width: 782px) { body.admin-bar .site-header { top: 46px; } }</style>' . "\n";
    }
} );

// ── Remove Gutenberg block styles (we use our own) ─────────────────────────

add_action( 'wp_enqueue_scripts', function () {
    wp_dequeue_style( 'wp-block-library' );
    wp_dequeue_style( 'wp-block-library-theme' );
    wp_dequeue_style( 'global-styles' );
}, 100 );

// ── Excerpt length ─────────────────────────────────────────────────────────

add_filter( 'excerpt_length', fn() => 30 );
add_filter( 'excerpt_more',   fn() => '…' );

// ── Body classes ───────────────────────────────────────────────────────────

add_filter( 'body_class', function ( array $classes ): array {
    if ( is_singular( 'download' ) ) {
        $classes[] = 'is-download-single';
    }
    if ( is_tax( [ 'math_subject', 'math_unit', 'math_difficulty' ] ) ) {
        $classes[] = 'is-math-taxonomy';
    }
    return $classes;
} );
