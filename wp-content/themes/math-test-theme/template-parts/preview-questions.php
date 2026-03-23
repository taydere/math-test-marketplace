<?php
/**
 * Preview questions section.
 *
 * Renders the HTML preview questions stored in _mtm_preview_questions meta.
 * Content is crawlable by search engines — intentional for SEO.
 *
 * Passed args:
 *   $args['preview_questions'] string  Raw HTML from post meta.
 *   $args['post_id']           int     Post ID.
 *
 * @package Math_Test_Theme
 */

defined( 'ABSPATH' ) || exit;

$preview_questions = $args['preview_questions'] ?? '';
$post_id           = isset( $args['post_id'] ) ? (int) $args['post_id'] : 0;

if ( empty( $preview_questions ) ) {
    return;
}
?>

<section class="preview-questions" aria-labelledby="preview-questions-heading">
    <div class="preview-questions__header">
        <h2 id="preview-questions-heading" class="preview-questions__title">
            <?php esc_html_e( 'Sample Questions', 'math-test-theme' ); ?>
        </h2>
        <p class="preview-questions__subtitle">
            <?php esc_html_e( 'Get a feel for the test before you buy. These sample questions are representative of the full test.', 'math-test-theme' ); ?>
        </p>
    </div>

    <div class="preview-questions__content">
        <?php
        // wp_kses_post allows standard HTML including lists, headings, emphasis.
        echo wp_kses_post( $preview_questions );
        ?>
    </div>

    <div class="preview-questions__cta">
        <p class="preview-questions__cta-text">
            <?php esc_html_e( 'Ready for the full test?', 'math-test-theme' ); ?>
        </p>
        <?php if ( $post_id ) : ?>
            <?php mtm_the_buy_button( $post_id ); ?>
        <?php endif; ?>
    </div>
</section>
