<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>

<?php wp_body_open(); ?>

<a class="skip-link" href="#main-content">
    <?php esc_html_e( 'Skip to main content', 'math-test-theme' ); ?>
</a>

<!-- Site Header with Organization Schema -->
<header class="site-header" id="site-header" role="banner"
        itemscope itemtype="https://schema.org/Organization">
    <meta itemprop="name" content="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
    <meta itemprop="url" content="<?php echo esc_url( home_url( '/' ) ); ?>">

    <div class="container">
        <div class="site-header__inner">

            <!-- Logo / Site Title -->
            <div class="site-header__brand">
                <?php if ( function_exists( 'the_custom_logo' ) && has_custom_logo() ) : ?>
                    <?php the_custom_logo(); ?>
                <?php else : ?>
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>"
                       class="site-header__title-link"
                       rel="home">
                        <span class="site-title">
                            <?php bloginfo( 'name' ); ?>
                        </span>
                        <?php
                        $tagline = get_bloginfo( 'description' );
                        if ( $tagline ) :
                        ?>
                            <span class="site-header__tagline">
                                <?php echo esc_html( $tagline ); ?>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Primary Navigation — class names match CSS (.primary-nav, .primary-nav__menu) and JS (.primary-nav) -->
            <nav class="primary-nav" id="primary-nav" role="navigation"
                 aria-label="<?php esc_attr_e( 'Primary Navigation', 'math-test-theme' ); ?>">
                <?php
                wp_nav_menu( [
                    'theme_location'  => 'primary',
                    'menu_id'         => 'primary-menu',
                    'menu_class'      => 'primary-nav__menu',
                    'container'       => false,
                    'fallback_cb'     => function () {
                        // Fallback: show subject taxonomy links.
                        $subjects = get_terms( [ 'taxonomy' => 'math_subject', 'hide_empty' => true, 'number' => 5 ] );
                        if ( ! $subjects || is_wp_error( $subjects ) ) {
                            return;
                        }
                        echo '<ul class="primary-nav__menu">';
                        echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'math-test-theme' ) . '</a></li>';
                        foreach ( $subjects as $term ) {
                            $url = get_term_link( $term );
                            if ( ! is_wp_error( $url ) ) {
                                echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a></li>';
                            }
                        }
                        echo '<li><a href="' . esc_url( get_post_type_archive_link( 'download' ) ) . '">' . esc_html__( 'All Tests', 'math-test-theme' ) . '</a></li>';
                        echo '</ul>';
                    },
                ] );
                ?>
            </nav>

            <!-- Mobile Hamburger Toggle — class names match CSS (.nav-toggle, .nav-toggle__bar) and JS (.nav-toggle) -->
            <button class="nav-toggle"
                    id="nav-toggle"
                    aria-controls="primary-nav"
                    aria-expanded="false"
                    aria-label="<?php esc_attr_e( 'Toggle navigation menu', 'math-test-theme' ); ?>">
                <span class="nav-toggle__bar"></span>
                <span class="nav-toggle__bar"></span>
                <span class="nav-toggle__bar"></span>
            </button>

        </div><!-- /.site-header__inner -->
    </div><!-- /.container -->
</header><!-- /.site-header -->

<!-- WebSite Schema -->
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "WebSite",
    "name": "<?php echo esc_js( get_bloginfo( 'name' ) ); ?>",
    "url": "<?php echo esc_url( home_url( '/' ) ); ?>",
    "potentialAction": {
        "@type": "SearchAction",
        "target": {
            "@type": "EntryPoint",
            "urlTemplate": "<?php echo esc_url( home_url( '/?s={search_term_string}' ) ); ?>"
        },
        "query-input": "required name=search_term_string"
    }
}
</script>

<main id="main-content" class="site-main" role="main">
