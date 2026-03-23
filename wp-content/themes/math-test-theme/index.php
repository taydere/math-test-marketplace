<?php
/**
 * Fallback index template.
 *
 * WordPress requires this file to exist. The theme uses specific templates
 * (front-page.php, archive-download.php, single-download.php, etc.) for
 * all real pages. This fallback handles anything not covered.
 *
 * @package Math_Test_Theme
 */

get_header();
?>

<div class="index-fallback">
    <div class="container">
        <?php mtm_breadcrumbs(); ?>

        <?php if ( have_posts() ) : ?>

            <h1 class="archive-header__title">
                <?php
                if ( is_archive() ) {
                    the_archive_title();
                } elseif ( is_home() ) {
                    esc_html_e( 'Latest Posts', 'math-test-theme' );
                } else {
                    esc_html_e( 'Posts', 'math-test-theme' );
                }
                ?>
            </h1>

            <div class="tests-grid">
                <?php while ( have_posts() ) : the_post(); ?>
                    <?php if ( 'download' === get_post_type() ) : ?>
                        <?php get_template_part( 'template-parts/content-archive-download' ); ?>
                    <?php else : ?>
                        <article <?php post_class( 'generic-post-card' ); ?>>
                            <h2 class="generic-post-card__title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h2>
                            <div class="generic-post-card__meta">
                                <?php echo esc_html( get_the_date() ); ?>
                            </div>
                            <div class="generic-post-card__excerpt">
                                <?php the_excerpt(); ?>
                            </div>
                            <a href="<?php the_permalink(); ?>" class="mtm-btn mtm-btn--outline mtm-btn--sm">
                                <?php esc_html_e( 'Read More', 'math-test-theme' ); ?>
                            </a>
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
                <h2><?php esc_html_e( 'Nothing Found', 'math-test-theme' ); ?></h2>
                <p><?php esc_html_e( 'No content found. Try browsing math tests by subject.', 'math-test-theme' ); ?></p>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="mtm-btn mtm-btn--primary">
                    <?php esc_html_e( 'Go Home', 'math-test-theme' ); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php get_footer(); ?>
