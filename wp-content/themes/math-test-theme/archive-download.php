<?php
/**
 * Download archive page template.
 *
 * @package Math_Test_Theme
 */

get_header();

$current_subject    = isset( $_GET['subject'] )    ? sanitize_title( $_GET['subject'] ) : '';
$current_unit       = isset( $_GET['unit'] )       ? sanitize_title( $_GET['unit'] ) : '';
$current_difficulty = isset( $_GET['difficulty'] ) ? sanitize_title( $_GET['difficulty'] ) : '';

// Build supplementary tax_query filters from GET params.
$extra_tax_query = [];

if ( $current_subject ) {
    $extra_tax_query[] = [
        'taxonomy' => 'math_subject',
        'field'    => 'slug',
        'terms'    => $current_subject,
    ];
}
if ( $current_unit ) {
    $extra_tax_query[] = [
        'taxonomy' => 'math_unit',
        'field'    => 'slug',
        'terms'    => $current_unit,
    ];
}
if ( $current_difficulty ) {
    $extra_tax_query[] = [
        'taxonomy' => 'math_difficulty',
        'field'    => 'slug',
        'terms'    => $current_difficulty,
    ];
}

// Fetch terms for filter dropdowns.
$subjects    = get_terms( [ 'taxonomy' => 'math_subject',    'hide_empty' => true ] );
$units       = get_terms( [ 'taxonomy' => 'math_unit',       'hide_empty' => true ] );
$difficulties = get_terms( [ 'taxonomy' => 'math_difficulty', 'hide_empty' => true ] );
?>

<div class="archive-download">

    <!-- ── Page Header ──────────────────────────────────────────────────── -->
    <div class="archive-header">
        <div class="container">
            <?php mtm_breadcrumbs(); ?>
            <h1 class="archive-header__title">
                <?php esc_html_e( 'All Math Practice Tests', 'math-test-theme' ); ?>
            </h1>
            <p class="archive-header__desc">
                <?php esc_html_e( 'Printable PDF practice tests for Algebra, Geometry, Precalculus, Calculus, and SAT Math. Instant download with answer keys.', 'math-test-theme' ); ?>
            </p>
        </div>
    </div>

    <!-- ── Filter Bar ───────────────────────────────────────────────────── -->
    <div class="filter-bar">
        <div class="container">
            <form method="get" action="<?php echo esc_url( get_post_type_archive_link( 'download' ) ); ?>"
                  class="filter-form" id="archive-filter-form">

                <div class="filter-form__fields">
                    <!-- Subject Filter -->
                    <div class="filter-form__field">
                        <label for="filter-subject"><?php esc_html_e( 'Subject', 'math-test-theme' ); ?></label>
                        <select id="filter-subject" name="subject" class="filter-form__select">
                            <option value=""><?php esc_html_e( 'All Subjects', 'math-test-theme' ); ?></option>
                            <?php if ( ! is_wp_error( $subjects ) ) : ?>
                                <?php foreach ( $subjects as $term ) : ?>
                                    <option value="<?php echo esc_attr( $term->slug ); ?>"
                                        <?php selected( $current_subject, $term->slug ); ?>>
                                        <?php echo esc_html( $term->name ); ?>
                                        (<?php echo esc_html( $term->count ); ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <!-- Unit Filter -->
                    <div class="filter-form__field">
                        <label for="filter-unit"><?php esc_html_e( 'Unit', 'math-test-theme' ); ?></label>
                        <select id="filter-unit" name="unit" class="filter-form__select">
                            <option value=""><?php esc_html_e( 'All Units', 'math-test-theme' ); ?></option>
                            <?php if ( ! is_wp_error( $units ) ) : ?>
                                <?php foreach ( $units as $term ) : ?>
                                    <option value="<?php echo esc_attr( $term->slug ); ?>"
                                        <?php selected( $current_unit, $term->slug ); ?>>
                                        <?php echo esc_html( $term->name ); ?>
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
                                <?php foreach ( $difficulties as $term ) : ?>
                                    <option value="<?php echo esc_attr( $term->slug ); ?>"
                                        <?php selected( $current_difficulty, $term->slug ); ?>>
                                        <?php echo esc_html( $term->name ); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="filter-form__actions">
                        <button type="submit" class="mtm-btn mtm-btn--primary">
                            <?php esc_html_e( 'Filter', 'math-test-theme' ); ?>
                        </button>
                        <?php if ( $current_subject || $current_unit || $current_difficulty ) : ?>
                            <a href="<?php echo esc_url( get_post_type_archive_link( 'download' ) ); ?>"
                               class="mtm-btn mtm-btn--ghost">
                                <?php esc_html_e( 'Clear', 'math-test-theme' ); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ── Results Grid ─────────────────────────────────────────────────── -->
    <div class="archive-results">
        <div class="container">

            <?php if ( have_posts() ) : ?>

                <p class="archive-results__count">
                    <?php
                    global $wp_query;
                    echo esc_html( sprintf(
                        /* translators: %d: number of tests */
                        _n( '%d math test found', '%d math tests found', $wp_query->found_posts, 'math-test-theme' ),
                        $wp_query->found_posts
                    ) );
                    ?>
                </p>

                <div class="tests-grid">
                    <?php while ( have_posts() ) : the_post(); ?>
                        <?php get_template_part( 'template-parts/content-archive-download' ); ?>
                    <?php endwhile; ?>
                </div>

                <!-- Pagination -->
                <div class="archive-pagination">
                    <?php
                    the_posts_pagination( [
                        'mid_size'           => 2,
                        'prev_text'          => '← ' . __( 'Previous', 'math-test-theme' ),
                        'next_text'          => __( 'Next', 'math-test-theme' ) . ' →',
                        'before_page_number' => '<span class="meta-nav screen-reader-text">' . __( 'Page', 'math-test-theme' ) . ' </span>',
                    ] );
                    ?>
                </div>

            <?php else : ?>
                <div class="archive-no-results">
                    <h2><?php esc_html_e( 'No Tests Found', 'math-test-theme' ); ?></h2>
                    <p><?php esc_html_e( 'No tests matched your filters. Try broadening your search.', 'math-test-theme' ); ?></p>
                    <a href="<?php echo esc_url( get_post_type_archive_link( 'download' ) ); ?>"
                       class="mtm-btn mtm-btn--primary">
                        <?php esc_html_e( 'View All Tests', 'math-test-theme' ); ?>
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>

</div><!-- /.archive-download -->

<?php get_footer(); ?>
