<?php
/**
 * Subject taxonomy archive page.
 *
 * @package Math_Test_Theme
 */

get_header();

$term        = get_queried_object();
$description = $term->description;
$term_url    = get_term_link( $term );

// Filter params.
$current_unit       = isset( $_GET['unit'] )       ? sanitize_title( $_GET['unit'] ) : '';
$current_difficulty = isset( $_GET['difficulty'] ) ? sanitize_title( $_GET['difficulty'] ) : '';

$units       = get_terms( [ 'taxonomy' => 'math_unit',       'hide_empty' => true ] );
$difficulties = get_terms( [ 'taxonomy' => 'math_difficulty', 'hide_empty' => true ] );
?>

<div class="taxonomy-archive taxonomy-math-subject">

    <!-- ── Subject Header ───────────────────────────────────────────────── -->
    <div class="archive-header archive-header--subject">
        <div class="container">
            <?php mtm_breadcrumbs(); ?>
            <h1 class="archive-header__title">
                <?php
                echo esc_html( sprintf(
                    /* translators: %s: subject name */
                    __( '%s Practice Tests', 'math-test-theme' ),
                    $term->name
                ) );
                ?>
            </h1>
            <?php if ( $description ) : ?>
                <p class="archive-header__desc"><?php echo esc_html( $description ); ?></p>
            <?php else : ?>
                <p class="archive-header__desc">
                    <?php
                    echo esc_html( sprintf(
                        /* translators: %s: subject name */
                        __( 'Download printable %s practice tests. Each test includes an answer key and is available as an instant PDF download for $0.99.', 'math-test-theme' ),
                        $term->name
                    ) );
                    ?>
                </p>
            <?php endif; ?>

            <div class="archive-header__stats">
                <span class="archive-header__stat">
                    <?php
                    echo esc_html( sprintf(
                        /* translators: %d: count */
                        _n( '%d test available', '%d tests available', $term->count, 'math-test-theme' ),
                        $term->count
                    ) );
                    ?>
                </span>
            </div>
        </div>
    </div>

    <!-- ── Filter Bar ───────────────────────────────────────────────────── -->
    <div class="filter-bar">
        <div class="container">
            <form method="get" action="<?php echo esc_url( is_wp_error( $term_url ) ? home_url() : $term_url ); ?>"
                  class="filter-form">
                <div class="filter-form__fields">
                    <!-- Unit Filter -->
                    <div class="filter-form__field">
                        <label for="filter-unit"><?php esc_html_e( 'Unit', 'math-test-theme' ); ?></label>
                        <select id="filter-unit" name="unit" class="filter-form__select">
                            <option value=""><?php esc_html_e( 'All Units', 'math-test-theme' ); ?></option>
                            <?php if ( ! is_wp_error( $units ) ) : ?>
                                <?php foreach ( $units as $unit_term ) : ?>
                                    <option value="<?php echo esc_attr( $unit_term->slug ); ?>"
                                        <?php selected( $current_unit, $unit_term->slug ); ?>>
                                        <?php echo esc_html( $unit_term->name ); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <!-- Difficulty Filter -->
                    <div class="filter-form__field">
                        <label for="filter-difficulty"><?php esc_html_e( 'Difficulty', 'math-test-theme' ); ?></label>
                        <select id="filter-difficulty" name="difficulty" class="filter-form__select">
                            <option value=""><?php esc_html_e( 'All Levels', 'math-test-theme' ); ?></option>
                            <?php if ( ! is_wp_error( $difficulties ) ) : ?>
                                <?php foreach ( $difficulties as $diff_term ) : ?>
                                    <option value="<?php echo esc_attr( $diff_term->slug ); ?>"
                                        <?php selected( $current_difficulty, $diff_term->slug ); ?>>
                                        <?php echo esc_html( $diff_term->name ); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="filter-form__actions">
                        <button type="submit" class="mtm-btn mtm-btn--primary">
                            <?php esc_html_e( 'Filter', 'math-test-theme' ); ?>
                        </button>
                        <?php if ( $current_unit || $current_difficulty ) : ?>
                            <a href="<?php echo esc_url( is_wp_error( $term_url ) ? home_url() : $term_url ); ?>"
                               class="mtm-btn mtm-btn--ghost">
                                <?php esc_html_e( 'Clear', 'math-test-theme' ); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ── Test Grid ────────────────────────────────────────────────────── -->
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
                    <p>
                        <?php
                        echo esc_html( sprintf(
                            __( 'No %s tests match your current filters.', 'math-test-theme' ),
                            $term->name
                        ) );
                        ?>
                    </p>
                    <a href="<?php echo esc_url( is_wp_error( $term_url ) ? home_url() : $term_url ); ?>"
                       class="mtm-btn mtm-btn--primary">
                        <?php esc_html_e( 'View All', 'math-test-theme' ); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div><!-- /.taxonomy-math-subject -->

<?php get_footer(); ?>
