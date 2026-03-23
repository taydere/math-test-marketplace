<?php
/**
 * Unit taxonomy archive template.
 *
 * @package Math_Test_Theme
 */

get_header();

$term = get_queried_object();
?>

<div class="taxonomy-archive taxonomy-math-unit">
    <div class="archive-header">
        <div class="container">
            <?php mtm_breadcrumbs(); ?>
            <h1 class="archive-header__title">
                <?php echo esc_html( $term->name ); ?>
                <?php esc_html_e( 'Math Tests', 'math-test-theme' ); ?>
            </h1>
            <?php if ( $term->description ) : ?>
                <p class="archive-header__desc"><?php echo esc_html( $term->description ); ?></p>
            <?php else : ?>
                <p class="archive-header__desc">
                    <?php
                    echo esc_html( sprintf(
                        __( 'Browse printable math practice tests for %s. Download PDFs with answer keys instantly.', 'math-test-theme' ),
                        $term->name
                    ) );
                    ?>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="archive-results">
        <div class="container">
            <?php if ( have_posts() ) : ?>
                <div class="tests-grid">
                    <?php while ( have_posts() ) : the_post(); ?>
                        <?php get_template_part( 'template-parts/content-archive-download' ); ?>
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
                    <h2><?php esc_html_e( 'No Tests Found', 'math-test-theme' ); ?></h2>
                    <p><?php esc_html_e( 'No tests found for this unit.', 'math-test-theme' ); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php get_footer(); ?>
