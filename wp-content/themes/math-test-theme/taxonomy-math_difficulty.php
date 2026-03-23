<?php
/**
 * Difficulty taxonomy archive template.
 *
 * @package Math_Test_Theme
 */

get_header();

$term = get_queried_object();

$difficulty_descriptions = [
    'easy'   => __( 'These easy-level math tests are great for reviewing fundamentals, warm-up exercises, or students who need additional practice on core concepts.', 'math-test-theme' ),
    'medium' => __( 'Medium-difficulty math tests are aligned with typical grade-level expectations. Suitable for regular classroom assessments and exam prep.', 'math-test-theme' ),
    'hard'   => __( 'Hard-difficulty math tests challenge students with complex multi-step problems. Ideal for honors courses, AP prep, and competition practice.', 'math-test-theme' ),
];

$auto_desc = $difficulty_descriptions[ $term->slug ] ?? '';
?>

<div class="taxonomy-archive taxonomy-math-difficulty">
    <div class="archive-header">
        <div class="container">
            <?php mtm_breadcrumbs(); ?>
            <div class="archive-header__title-wrap">
                <h1 class="archive-header__title">
                    <?php mtm_difficulty_badge( $term->name ); ?>
                    <?php esc_html_e( 'Math Tests', 'math-test-theme' ); ?>
                </h1>
            </div>
            <p class="archive-header__desc">
                <?php echo esc_html( $term->description ?: $auto_desc ); ?>
            </p>
            <p class="archive-header__count">
                <?php
                echo esc_html( sprintf(
                    _n( '%d test available', '%d tests available', $term->count, 'math-test-theme' ),
                    $term->count
                ) );
                ?>
            </p>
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
                    <p><?php esc_html_e( 'No tests found for this difficulty level.', 'math-test-theme' ); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php get_footer(); ?>
