<?php
/**
 * 404 Not Found template.
 *
 * @package Math_Test_Theme
 */

get_header();
?>

<div class="page-404">
    <div class="container">
        <div class="page-404__inner">

            <div class="page-404__icon" aria-hidden="true">
                <svg width="80" height="80" viewBox="0 0 24 24" fill="none">
                    <circle cx="12" cy="12" r="10" stroke="#e2e8f0" stroke-width="2"/>
                    <line x1="12" y1="8" x2="12" y2="12" stroke="#94a3b8" stroke-width="2" stroke-linecap="round"/>
                    <line x1="12" y1="16" x2="12.01" y2="16" stroke="#94a3b8" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>

            <h1 class="page-404__title">
                <span class="page-404__code">404</span>
                <?php esc_html_e( 'Page Not Found', 'math-test-theme' ); ?>
            </h1>

            <p class="page-404__message">
                <?php esc_html_e( "The math test you were looking for doesn't seem to exist. It may have moved or the URL is incorrect.", 'math-test-theme' ); ?>
            </p>

            <div class="page-404__actions">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="mtm-btn mtm-btn--primary">
                    <?php esc_html_e( 'Go Home', 'math-test-theme' ); ?>
                </a>
                <a href="<?php echo esc_url( get_post_type_archive_link( 'download' ) ); ?>"
                   class="mtm-btn mtm-btn--outline">
                    <?php esc_html_e( 'Browse All Tests', 'math-test-theme' ); ?>
                </a>
            </div>

            <!-- Search Form -->
            <div class="page-404__search">
                <h2><?php esc_html_e( 'Search for a Math Test', 'math-test-theme' ); ?></h2>
                <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>"
                      class="search-form-bar search-form-bar--centered">
                    <label class="screen-reader-text" for="search-404">
                        <?php esc_html_e( 'Search for math tests', 'math-test-theme' ); ?>
                    </label>
                    <input type="search"
                           id="search-404"
                           name="s"
                           class="search-form-bar__input"
                           placeholder="<?php esc_attr_e( 'e.g. Algebra linear equations…', 'math-test-theme' ); ?>" />
                    <button type="submit" class="mtm-btn mtm-btn--primary">
                        <?php esc_html_e( 'Search', 'math-test-theme' ); ?>
                    </button>
                </form>
            </div>

            <!-- Subject Navigation -->
            <?php
            $subjects = get_terms( [ 'taxonomy' => 'math_subject', 'hide_empty' => true ] );
            if ( $subjects && ! is_wp_error( $subjects ) ) :
            ?>
                <div class="page-404__subjects">
                    <h2><?php esc_html_e( 'Or Browse by Subject', 'math-test-theme' ); ?></h2>
                    <div class="page-404__subject-links">
                        <?php foreach ( $subjects as $term ) : ?>
                            <a href="<?php echo esc_url( get_term_link( $term ) ); ?>"
                               class="mtm-btn mtm-btn--outline">
                                <?php echo esc_html( $term->name ); ?>
                                <span>(<?php echo esc_html( $term->count ); ?>)</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php get_footer(); ?>
