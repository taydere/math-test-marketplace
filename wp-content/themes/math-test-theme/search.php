<?php
/**
 * Search results template.
 *
 * @package Math_Test_Theme
 */

get_header();

$search_query = get_search_query();
?>

<div class="search-results-page">
    <div class="archive-header">
        <div class="container">
            <?php mtm_breadcrumbs(); ?>
            <h1 class="archive-header__title">
                <?php
                if ( $search_query ) {
                    echo esc_html( sprintf(
                        /* translators: %s: search query */
                        __( 'Search Results for: "%s"', 'math-test-theme' ),
                        $search_query
                    ) );
                } else {
                    esc_html_e( 'Search Results', 'math-test-theme' );
                }
                ?>
            </h1>
        </div>
    </div>

    <!-- Re-run search form at top of results -->
    <div class="search-form-section">
        <div class="container">
            <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>"
                  class="search-form-bar">
                <label class="screen-reader-text" for="search-input">
                    <?php esc_html_e( 'Search for math tests', 'math-test-theme' ); ?>
                </label>
                <input type="search"
                       id="search-input"
                       name="s"
                       class="search-form-bar__input"
                       value="<?php echo esc_attr( $search_query ); ?>"
                       placeholder="<?php esc_attr_e( 'Search math tests…', 'math-test-theme' ); ?>" />
                <button type="submit" class="mtm-btn mtm-btn--primary">
                    <?php esc_html_e( 'Search', 'math-test-theme' ); ?>
                </button>
            </form>
        </div>
    </div>

    <div class="archive-results">
        <div class="container">
            <?php if ( have_posts() ) : ?>

                <p class="archive-results__count">
                    <?php
                    global $wp_query;
                    echo esc_html( sprintf(
                        /* translators: %d: count, %s: query */
                        _n( '%1$d result for "%2$s"', '%1$d results for "%2$s"', $wp_query->found_posts, 'math-test-theme' ),
                        $wp_query->found_posts,
                        $search_query
                    ) );
                    ?>
                </p>

                <div class="tests-grid">
                    <?php while ( have_posts() ) : the_post(); ?>
                        <?php if ( 'download' === get_post_type() ) : ?>
                            <?php get_template_part( 'template-parts/content-archive-download' ); ?>
                        <?php else : ?>
                            <article <?php post_class( 'search-result-card' ); ?>>
                                <h2 class="search-result-card__title">
                                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                </h2>
                                <div class="search-result-card__excerpt"><?php the_excerpt(); ?></div>
                            </article>
                        <?php endif; ?>
                    <?php endwhile; ?>
                </div>

                <div class="archive-pagination">
                    <?php
                    the_posts_pagination( [
                        'mid_size'  => 2,
                        'prev_text' => '← ' . __( 'Previous', 'math-test-theme' ),
                        'next_text' => __( 'Next', 'math-test-theme' ) . ' →',
                    ] );
                    ?>
                </div>

            <?php else : ?>
                <div class="archive-no-results">
                    <h2><?php esc_html_e( 'No Results Found', 'math-test-theme' ); ?></h2>
                    <p>
                        <?php
                        echo esc_html( sprintf(
                            /* translators: %s: search query */
                            __( 'We couldn\'t find any math tests matching "%s". Try a different keyword or browse by subject.', 'math-test-theme' ),
                            $search_query
                        ) );
                        ?>
                    </p>
                    <div class="archive-no-results__actions">
                        <a href="<?php echo esc_url( get_post_type_archive_link( 'download' ) ); ?>"
                           class="mtm-btn mtm-btn--primary">
                            <?php esc_html_e( 'Browse All Tests', 'math-test-theme' ); ?>
                        </a>
                    </div>
                    <!-- Subject links as fallback navigation -->
                    <?php
                    $subjects = get_terms( [ 'taxonomy' => 'math_subject', 'hide_empty' => true ] );
                    if ( $subjects && ! is_wp_error( $subjects ) ) :
                    ?>
                        <div class="search-suggest-subjects">
                            <h3><?php esc_html_e( 'Browse by Subject', 'math-test-theme' ); ?></h3>
                            <div class="search-suggest-subjects__list">
                                <?php foreach ( $subjects as $term ) : ?>
                                    <a href="<?php echo esc_url( get_term_link( $term ) ); ?>"
                                       class="mtm-btn mtm-btn--outline">
                                        <?php echo esc_html( $term->name ); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php get_footer(); ?>
