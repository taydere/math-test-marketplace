<?php
/**
 * Single download (product) template.
 *
 * The most important template in the theme. Full SEO-optimized product page.
 *
 * @package Math_Test_Theme
 */

get_header();

while ( have_posts() ) :
    the_post();

    $post_id      = get_the_ID();
    $title        = get_the_title();
    $short_desc   = get_post_meta( $post_id, '_mtm_short_description', true );
    $preview_qs   = get_post_meta( $post_id, '_mtm_preview_questions', true );
    $intro        = get_post_meta( $post_id, '_mtm_intro_content', true );
    $grade_range  = get_post_meta( $post_id, '_mtm_grade_range', true );
    $num_qs       = get_post_meta( $post_id, '_mtm_num_questions', true );
    $answer_key   = get_post_meta( $post_id, '_mtm_includes_answer_key', true );
    $worked_sols  = get_post_meta( $post_id, '_mtm_includes_worked_solutions', true );
    $course_level = get_post_meta( $post_id, '_mtm_course_level', true );

    $subject    = mtm_get_subject_term( $post_id );
    $unit       = mtm_get_unit_term( $post_id );
    $difficulty = mtm_get_difficulty_term( $post_id );
    $price      = mtm_get_price( $post_id );
?>

<article id="download-<?php the_ID(); ?>"
         <?php post_class( 'single-download' ); ?>
         itemscope
         itemtype="https://schema.org/Product">

    <!-- ── Breadcrumbs ──────────────────────────────────────────────────── -->
    <div class="single-download__breadcrumbs">
        <div class="container">
            <?php mtm_breadcrumbs(); ?>
        </div>
    </div>

    <!-- ── Product Header ────────────────────────────────────────────────── -->
    <div class="single-download__header">
        <div class="container">
            <div class="single-download__header-inner">
                <div class="single-download__meta-bar">
                    <?php if ( $subject ) : ?>
                        <a href="<?php echo esc_url( get_term_link( $subject ) ); ?>"
                           class="single-download__subject-link">
                            <?php echo esc_html( $subject->name ); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ( $unit ) : ?>
                        <span class="single-download__sep" aria-hidden="true">·</span>
                        <span class="single-download__unit"><?php echo esc_html( $unit->name ); ?></span>
                    <?php endif; ?>
                    <?php if ( $difficulty ) : ?>
                        <span class="single-download__sep" aria-hidden="true">·</span>
                        <?php mtm_difficulty_badge( $difficulty->name ); ?>
                    <?php endif; ?>
                </div>

                <h1 class="single-download__title" itemprop="name">
                    <?php the_title(); ?>
                </h1>

                <?php if ( $short_desc ) : ?>
                    <p class="single-download__short-desc" itemprop="description">
                        <?php echo esc_html( $short_desc ); ?>
                    </p>
                <?php endif; ?>

                <!-- Price -->
                <div class="single-download__price-wrap" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
                    <meta itemprop="priceCurrency" content="USD" />
                    <meta itemprop="availability" content="https://schema.org/InStock" />
                    <span class="single-download__price" itemprop="price"
                          content="<?php echo esc_attr( get_post_meta( $post_id, 'edd_price', true ) ?: '0.99' ); ?>">
                        <?php echo esc_html( $price ); ?>
                    </span>
                    <span class="single-download__price-note">
                        <?php esc_html_e( 'one-time purchase · instant download', 'math-test-theme' ); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Main Content + Sidebar ────────────────────────────────────────── -->
    <div class="single-download__body">
        <div class="container">
            <div class="single-download__layout">

                <!-- ── Left: Content ──────────────────────────────────────── -->
                <div class="single-download__content">

                    <!-- What's Included Box -->
                    <div class="whats-included" aria-labelledby="whats-included-heading">
                        <h2 id="whats-included-heading" class="whats-included__title">
                            <?php esc_html_e( "What's Included", 'math-test-theme' ); ?>
                        </h2>
                        <ul class="whats-included__list">
                            <?php if ( $num_qs ) : ?>
                                <li class="whats-included__item whats-included__item--yes">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <polyline points="20,6 9,17 4,12" stroke="#22c55e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <?php
                                    echo esc_html( sprintf(
                                        /* translators: %d: number */
                                        _n( '%d Question', '%d Questions', (int) $num_qs, 'math-test-theme' ),
                                        (int) $num_qs
                                    ) );
                                    ?>
                                </li>
                            <?php endif; ?>
                            <li class="whats-included__item whats-included__item--yes">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <polyline points="20,6 9,17 4,12" stroke="#22c55e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <?php esc_html_e( 'Printable PDF Format', 'math-test-theme' ); ?>
                            </li>
                            <?php if ( '1' === $answer_key ) : ?>
                                <li class="whats-included__item whats-included__item--yes">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <polyline points="20,6 9,17 4,12" stroke="#22c55e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <?php esc_html_e( 'Answer Key', 'math-test-theme' ); ?>
                                </li>
                            <?php else : ?>
                                <li class="whats-included__item whats-included__item--no">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <line x1="18" y1="6" x2="6" y2="18" stroke="#94a3b8" stroke-width="2" stroke-linecap="round"/>
                                        <line x1="6" y1="6" x2="18" y2="18" stroke="#94a3b8" stroke-width="2" stroke-linecap="round"/>
                                    </svg>
                                    <?php esc_html_e( 'Answer Key – not included', 'math-test-theme' ); ?>
                                </li>
                            <?php endif; ?>
                            <?php if ( '1' === $worked_sols ) : ?>
                                <li class="whats-included__item whats-included__item--yes">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <polyline points="20,6 9,17 4,12" stroke="#22c55e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <?php esc_html_e( 'Worked Solutions', 'math-test-theme' ); ?>
                                </li>
                            <?php endif; ?>
                            <?php if ( $difficulty ) : ?>
                                <li class="whats-included__item whats-included__item--info">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10" stroke="#3b82f6" stroke-width="2"/>
                                        <line x1="12" y1="8" x2="12" y2="12" stroke="#3b82f6" stroke-width="2" stroke-linecap="round"/>
                                        <line x1="12" y1="16" x2="12.01" y2="16" stroke="#3b82f6" stroke-width="2" stroke-linecap="round"/>
                                    </svg>
                                    <?php echo esc_html( sprintf( __( 'Difficulty: %s', 'math-test-theme' ), $difficulty->name ) ); ?>
                                </li>
                            <?php endif; ?>
                            <?php if ( $grade_range ) : ?>
                                <li class="whats-included__item whats-included__item--info">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" stroke="#3b82f6" stroke-width="2" stroke-linecap="round"/>
                                        <circle cx="9" cy="7" r="4" stroke="#3b82f6" stroke-width="2"/>
                                        <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" stroke="#3b82f6" stroke-width="2" stroke-linecap="round"/>
                                    </svg>
                                    <?php echo esc_html( $grade_range ); ?>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <!-- Preview Questions -->
                    <?php if ( $preview_qs ) : ?>
                        <?php get_template_part( 'template-parts/preview-questions', null, [
                            'preview_questions' => $preview_qs,
                            'post_id'           => $post_id,
                        ] ); ?>
                    <?php endif; ?>

                    <!-- Intro / Long Description -->
                    <?php if ( $intro || get_the_content() ) : ?>
                        <div class="single-download__intro">
                            <h2><?php esc_html_e( 'About This Test', 'math-test-theme' ); ?></h2>
                            <?php
                            if ( $intro ) {
                                echo wp_kses_post( $intro );
                            } else {
                                the_content();
                            }
                            ?>
                            <?php if ( $course_level ) : ?>
                                <p class="single-download__course-level">
                                    <strong><?php esc_html_e( 'Course Level:', 'math-test-theme' ); ?></strong>
                                    <?php echo esc_html( $course_level ); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- FAQ -->
                    <?php mtm_render_faq( $post_id ); ?>

                </div><!-- /.single-download__content -->

                <!-- ── Right: Sticky Buy Box ───────────────────────────── -->
                <aside class="single-download__sidebar" aria-labelledby="buy-box-heading">
                    <div class="buy-box" id="buy-box">
                        <h2 id="buy-box-heading" class="buy-box__title">
                            <?php esc_html_e( 'Get This Test', 'math-test-theme' ); ?>
                        </h2>

                        <div class="buy-box__price">
                            <?php echo esc_html( $price ); ?>
                        </div>

                        <div class="buy-box__cta">
                            <?php mtm_the_buy_button( $post_id ); ?>
                        </div>

                        <p class="buy-box__guarantee">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                <polyline points="9,12 11,14 15,10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <?php esc_html_e( '30-day money-back guarantee', 'math-test-theme' ); ?>
                        </p>

                        <ul class="buy-box__perks">
                            <li><?php esc_html_e( 'Instant PDF download', 'math-test-theme' ); ?></li>
                            <li><?php esc_html_e( 'No account required', 'math-test-theme' ); ?></li>
                            <li><?php esc_html_e( 'Secure Stripe checkout', 'math-test-theme' ); ?></li>
                            <?php if ( '1' === $answer_key ) : ?>
                                <li><?php esc_html_e( 'Answer key included', 'math-test-theme' ); ?></li>
                            <?php endif; ?>
                            <?php if ( '1' === $worked_sols ) : ?>
                                <li><?php esc_html_e( 'Worked solutions included', 'math-test-theme' ); ?></li>
                            <?php endif; ?>
                        </ul>

                        <!-- Trust badges in sidebar -->
                        <div class="buy-box__trust">
                            <div class="buy-box__trust-icons">
                                <span title="<?php esc_attr_e( 'Secure Checkout', 'math-test-theme' ); ?>">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <rect x="3" y="11" width="18" height="11" rx="2" stroke="currentColor" stroke-width="2"/>
                                        <path d="M7 11V7a5 5 0 0110 0v4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                    </svg>
                                </span>
                                <span><?php esc_html_e( 'Stripe Secured', 'math-test-theme' ); ?></span>
                            </div>
                        </div>
                    </div><!-- /.buy-box -->
                </aside><!-- /.single-download__sidebar -->

            </div><!-- /.single-download__layout -->
        </div><!-- /.container -->
    </div><!-- /.single-download__body -->

    <!-- ── Trust Badges Strip ────────────────────────────────────────────── -->
    <?php mtm_render_trust_badges(); ?>

    <!-- ── Related Tests ─────────────────────────────────────────────────── -->
    <?php
    if ( class_exists( 'MTM_Related_Tests' ) ) {
        $related = MTM_Related_Tests::mtm_get_related_tests( $post_id, 4 );
        if ( ! empty( $related ) ) :
            get_template_part( 'template-parts/related-tests', null, [
                'related_tests' => $related,
            ] );
        endif;
    }
    ?>

</article><!-- /.single-download -->

<?php endwhile; ?>

<?php get_footer(); ?>
