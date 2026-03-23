<?php
/**
 * Homepage template.
 *
 * @package Math_Test_Theme
 */

get_header();
?>

<!-- ── Hero Section ───────────────────────────────────────────────────────── -->
<section class="hero" aria-labelledby="hero-heading">
    <div class="container">
        <div class="hero__inner">
            <div class="hero__content">
                <h1 id="hero-heading" class="hero__title">
                    <?php esc_html_e( 'Printable Math Tests with Answer Keys', 'math-test-theme' ); ?>
                </h1>
                <p class="hero__subtitle">
                    <?php esc_html_e( 'Instant PDF download. $0.99 per test. Algebra 1, Geometry, Precalculus, Calculus & SAT Math.', 'math-test-theme' ); ?>
                </p>
                <div class="hero__ctas">
                    <a href="<?php echo esc_url( get_post_type_archive_link( 'download' ) ); ?>"
                       class="mtm-btn mtm-btn--primary mtm-btn--lg">
                        <?php esc_html_e( 'Browse All Tests', 'math-test-theme' ); ?>
                    </a>
                    <a href="#subjects" class="mtm-btn mtm-btn--outline mtm-btn--lg">
                        <?php esc_html_e( 'Browse by Subject', 'math-test-theme' ); ?>
                    </a>
                </div>
                <div class="hero__features">
                    <span class="hero__feature">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <polyline points="20,6 9,17 4,12" stroke="#22c55e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <?php esc_html_e( 'Instant Download', 'math-test-theme' ); ?>
                    </span>
                    <span class="hero__feature">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <polyline points="20,6 9,17 4,12" stroke="#22c55e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <?php esc_html_e( 'Answer Key Included', 'math-test-theme' ); ?>
                    </span>
                    <span class="hero__feature">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <polyline points="20,6 9,17 4,12" stroke="#22c55e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <?php esc_html_e( 'Only $0.99 Each', 'math-test-theme' ); ?>
                    </span>
                </div>
            </div>
            <div class="hero__visual" aria-hidden="true">
                <div class="hero__mockup">
                    <div class="hero__mockup-page">
                        <div class="hero__mockup-header"></div>
                        <div class="hero__mockup-line"></div>
                        <div class="hero__mockup-line hero__mockup-line--short"></div>
                        <div class="hero__mockup-question">1. Solve for <em>x</em>: 3<em>x</em> + 7 = 22</div>
                        <div class="hero__mockup-question">2. Factor: <em>x</em>² − 5<em>x</em> + 6</div>
                        <div class="hero__mockup-question">3. Find the slope of the line through (2,4) and (6,12)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── Subject Cards Section ──────────────────────────────────────────────── -->
<section class="subjects-section" id="subjects" aria-labelledby="subjects-heading">
    <div class="container">
        <div class="section-header">
            <h2 id="subjects-heading" class="section-title">
                <?php esc_html_e( 'Browse by Subject', 'math-test-theme' ); ?>
            </h2>
            <p class="section-subtitle">
                <?php esc_html_e( 'Find printable practice tests for every major math subject.', 'math-test-theme' ); ?>
            </p>
        </div>

        <?php
        $subjects = get_terms( [
            'taxonomy'   => 'math_subject',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ] );
        ?>

        <?php if ( $subjects && ! is_wp_error( $subjects ) ) : ?>
            <div class="subjects-grid">
                <?php foreach ( $subjects as $subject ) :
                    $subject_url  = get_term_link( $subject );
                    $test_count   = $subject->count;
                    $description  = $subject->description;
                    $icon         = mtm_get_subject_icon( $subject->slug );
                ?>
                    <a href="<?php echo esc_url( $subject_url ); ?>"
                       class="subject-card"
                       aria-label="<?php echo esc_attr( sprintf( __( 'Browse %s tests', 'math-test-theme' ), $subject->name ) ); ?>">
                        <div class="subject-card__icon" aria-hidden="true">
                            <?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                        <h3 class="subject-card__name"><?php echo esc_html( $subject->name ); ?></h3>
                        <p class="subject-card__count">
                            <?php
                            echo esc_html( sprintf(
                                /* translators: %d: number of tests */
                                _n( '%d test available', '%d tests available', $test_count, 'math-test-theme' ),
                                $test_count
                            ) );
                            ?>
                        </p>
                        <?php if ( $description ) : ?>
                            <p class="subject-card__desc"><?php echo esc_html( $description ); ?></p>
                        <?php endif; ?>
                        <span class="subject-card__cta"><?php esc_html_e( 'View Tests →', 'math-test-theme' ); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ── How It Works ───────────────────────────────────────────────────────── -->
<section class="how-it-works" aria-labelledby="how-heading">
    <div class="container">
        <div class="section-header">
            <h2 id="how-heading" class="section-title">
                <?php esc_html_e( 'How It Works', 'math-test-theme' ); ?>
            </h2>
            <p class="section-subtitle">
                <?php esc_html_e( 'Get your math test in three simple steps.', 'math-test-theme' ); ?>
            </p>
        </div>

        <div class="steps-grid">
            <div class="step-card">
                <div class="step-card__number" aria-hidden="true">1</div>
                <div class="step-card__icon" aria-hidden="true">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
                        <circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="2"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <h3 class="step-card__title"><?php esc_html_e( 'Find Your Test', 'math-test-theme' ); ?></h3>
                <p class="step-card__desc">
                    <?php esc_html_e( 'Browse by subject, unit, or difficulty. Preview sample questions before you buy.', 'math-test-theme' ); ?>
                </p>
            </div>
            <div class="step-card">
                <div class="step-card__number" aria-hidden="true">2</div>
                <div class="step-card__icon" aria-hidden="true">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2" stroke="currentColor" stroke-width="2"/>
                        <line x1="1" y1="10" x2="23" y2="10" stroke="currentColor" stroke-width="2"/>
                    </svg>
                </div>
                <h3 class="step-card__title"><?php esc_html_e( 'Buy Securely', 'math-test-theme' ); ?></h3>
                <p class="step-card__desc">
                    <?php esc_html_e( 'Checkout with Stripe – secure, fast, and only $0.99 per test. No account required.', 'math-test-theme' ); ?>
                </p>
            </div>
            <div class="step-card">
                <div class="step-card__number" aria-hidden="true">3</div>
                <div class="step-card__icon" aria-hidden="true">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <polyline points="7,10 12,15 17,10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <line x1="12" y1="15" x2="12" y2="3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <h3 class="step-card__title"><?php esc_html_e( 'Instant Download', 'math-test-theme' ); ?></h3>
                <p class="step-card__desc">
                    <?php esc_html_e( 'Get instant access to your PDF. Print and use immediately in class or at home.', 'math-test-theme' ); ?>
                </p>
            </div>
        </div>
    </div>
</section>

<!-- ── Trust Badges ───────────────────────────────────────────────────────── -->
<?php mtm_render_trust_badges(); ?>

<!-- ── Recent Tests ───────────────────────────────────────────────────────── -->
<section class="recent-tests" aria-labelledby="recent-heading">
    <div class="container">
        <div class="section-header">
            <h2 id="recent-heading" class="section-title">
                <?php esc_html_e( 'Recently Added Tests', 'math-test-theme' ); ?>
            </h2>
            <a href="<?php echo esc_url( get_post_type_archive_link( 'download' ) ); ?>"
               class="section-link">
                <?php esc_html_e( 'View All Tests →', 'math-test-theme' ); ?>
            </a>
        </div>

        <?php
        $recent_tests = new WP_Query( [
            'post_type'      => 'download',
            'post_status'    => 'publish',
            'posts_per_page' => 4,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        ] );
        ?>

        <?php if ( $recent_tests->have_posts() ) : ?>
            <div class="tests-grid">
                <?php while ( $recent_tests->have_posts() ) : $recent_tests->the_post(); ?>
                    <?php get_template_part( 'template-parts/content-download' ); ?>
                <?php endwhile; ?>
                <?php wp_reset_postdata(); ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
<?php get_footer(); ?>
