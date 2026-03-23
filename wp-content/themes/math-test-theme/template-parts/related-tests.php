<?php
/**
 * Related tests section.
 *
 * Passed args:
 *   $args['related_tests'] WP_Post[]  Array of related download posts.
 *
 * @package Math_Test_Theme
 */

defined( 'ABSPATH' ) || exit;

$related_tests = $args['related_tests'] ?? [];

if ( empty( $related_tests ) ) {
    return;
}
?>

<section class="related-tests" aria-labelledby="related-tests-heading">
    <div class="container">

        <h2 id="related-tests-heading" class="related-tests__title">
            <?php esc_html_e( 'Related Tests', 'math-test-theme' ); ?>
        </h2>

        <div class="related-tests__grid">
            <?php foreach ( $related_tests as $related_post ) : ?>
                <?php
                $r_id         = $related_post->ID;
                $r_subject    = mtm_get_subject_term( $r_id );
                $r_difficulty = mtm_get_difficulty_term( $r_id );
                $r_unit       = mtm_get_unit_term( $r_id );
                $r_short_desc = get_post_meta( $r_id, '_mtm_short_description', true );
                $r_num_qs     = get_post_meta( $r_id, '_mtm_num_questions', true );
                $r_answer_key = get_post_meta( $r_id, '_mtm_includes_answer_key', true );
                $r_price      = mtm_get_price( $r_id );
                ?>
                <article class="test-card test-card--related">
                    <div class="test-card__meta-bar">
                        <?php if ( $r_subject ) : ?>
                            <a href="<?php echo esc_url( get_term_link( $r_subject ) ); ?>"
                               class="test-card__subject">
                                <?php echo esc_html( $r_subject->name ); ?>
                            </a>
                        <?php endif; ?>
                        <?php if ( $r_difficulty ) : ?>
                            <?php mtm_difficulty_badge( $r_difficulty->name ); ?>
                        <?php endif; ?>
                    </div>

                    <h3 class="test-card__title">
                        <a href="<?php echo esc_url( get_permalink( $r_id ) ); ?>"
                           class="test-card__title-link">
                            <?php echo esc_html( get_the_title( $r_id ) ); ?>
                        </a>
                    </h3>

                    <?php if ( $r_short_desc ) : ?>
                        <p class="test-card__desc">
                            <?php echo esc_html( wp_trim_words( $r_short_desc, 16, '…' ) ); ?>
                        </p>
                    <?php endif; ?>

                    <ul class="test-card__details">
                        <?php if ( $r_num_qs ) : ?>
                            <li>
                                <span class="test-card__detail-label"><?php esc_html_e( 'Questions:', 'math-test-theme' ); ?></span>
                                <?php echo esc_html( $r_num_qs ); ?>
                            </li>
                        <?php endif; ?>
                        <?php if ( $r_unit ) : ?>
                            <li>
                                <span class="test-card__detail-label"><?php esc_html_e( 'Unit:', 'math-test-theme' ); ?></span>
                                <?php echo esc_html( $r_unit->name ); ?>
                            </li>
                        <?php endif; ?>
                        <?php if ( '1' === $r_answer_key ) : ?>
                            <li class="test-card__detail--yes">
                                <?php esc_html_e( 'Answer Key Included', 'math-test-theme' ); ?>
                            </li>
                        <?php endif; ?>
                    </ul>

                    <div class="test-card__footer">
                        <span class="test-card__price"><?php echo esc_html( $r_price ); ?></span>
                        <a href="<?php echo esc_url( get_permalink( $r_id ) ); ?>"
                           class="mtm-btn mtm-btn--secondary test-card__btn">
                            <?php esc_html_e( 'View Test', 'math-test-theme' ); ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

    </div>
</section>
