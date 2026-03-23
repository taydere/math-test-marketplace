<?php
/**
 * Theme setup: supports, nav menus, and sidebars.
 *
 * @package Math_Test_Theme
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {

    // ── Theme supports ─────────────────────────────────────────────────────

    // Let WordPress manage the document title.
    add_theme_support( 'title-tag' );

    // Post thumbnails / featured images.
    add_theme_support( 'post-thumbnails' );
    set_post_thumbnail_size( 800, 600, true );
    add_image_size( 'mtm-card',       400, 280, true );
    add_image_size( 'mtm-hero',      1200, 600, true );
    add_image_size( 'mtm-thumbnail',  200, 150, true );

    // HTML5 markup.
    add_theme_support( 'html5', [
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'script',
        'style',
        'navigation-widgets',
    ] );

    // Wide and full alignment for blocks.
    add_theme_support( 'align-wide' );

    // Custom logo.
    add_theme_support( 'custom-logo', [
        'height'      => 60,
        'width'       => 200,
        'flex-height' => true,
        'flex-width'  => true,
    ] );

    // Disable custom colors in Gutenberg (use our palette).
    add_theme_support( 'disable-custom-colors' );

    // Editor color palette.
    add_theme_support( 'editor-color-palette', [
        [
            'name'  => 'Primary Blue',
            'slug'  => 'primary',
            'color' => '#2563eb',
        ],
        [
            'name'  => 'Dark',
            'slug'  => 'dark',
            'color' => '#1e293b',
        ],
        [
            'name'  => 'Light Gray',
            'slug'  => 'light-gray',
            'color' => '#f8fafc',
        ],
    ] );

    // Text domain.
    load_theme_textdomain( 'math-test-theme', MTT_DIR . '/languages' );

    // ── Nav menus ──────────────────────────────────────────────────────────

    register_nav_menus( [
        'primary' => __( 'Primary Navigation', 'math-test-theme' ),
        'footer'  => __( 'Footer Navigation', 'math-test-theme' ),
    ] );

} );

// ── Sidebars ───────────────────────────────────────────────────────────────

add_action( 'widgets_init', function () {
    register_sidebar( [
        'name'          => __( 'Sidebar – Archive', 'math-test-theme' ),
        'id'            => 'sidebar-archive',
        'description'   => __( 'Widgets shown on taxonomy archive and download archive pages.', 'math-test-theme' ),
        'before_widget' => '<aside id="%1$s" class="widget %2$s">',
        'after_widget'  => '</aside>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ] );

    register_sidebar( [
        'name'          => __( 'Sidebar – Single Product', 'math-test-theme' ),
        'id'            => 'sidebar-single',
        'description'   => __( 'Widgets shown on single download/product pages.', 'math-test-theme' ),
        'before_widget' => '<aside id="%1$s" class="widget %2$s">',
        'after_widget'  => '</aside>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ] );
} );
