<?php
/**
 * FAQ section — CSS-only accordion using <details>/<summary>.
 *
 * Uses default FAQs applicable to all math tests. Outputs JSON-LD FAQPage schema.
 *
 * Passed args:
 *   $args['post_id'] int  Post ID (reserved for future per-post FAQs).
 *
 * @package Math_Test_Theme
 */

defined( 'ABSPATH' ) || exit;

$post_id = isset( $args['post_id'] ) ? (int) $args['post_id'] : 0;

// Default FAQs. Filterable for customisation.
$faqs = apply_filters( 'mtm_faq_items', [
    [
        'question' => __( 'What format is the test?', 'math-test-theme' ),
        'answer'   => __( 'Every test is a high-resolution, printer-ready PDF. It is formatted to print cleanly on standard US Letter (8.5 × 11 in) or A4 paper. No special software is required — any device with a PDF reader can open it.', 'math-test-theme' ),
    ],
    [
        'question' => __( 'Is an answer key included?', 'math-test-theme' ),
        'answer'   => __( 'Yes — every test on this site includes a complete answer key. Many tests also include fully worked solutions showing step-by-step working. The product page clearly states which files are included before you purchase.', 'math-test-theme' ),
    ],
    [
        'question' => __( 'Do I need to create an account?', 'math-test-theme' ),
        'answer'   => __( 'No account is required. Simply click Buy Now, complete the secure Stripe checkout with your email address, and you will receive an immediate download link. Your purchase receipt and a re-download link are sent to your email automatically.', 'math-test-theme' ),
    ],
    [
        'question' => __( 'How do I download my files after purchase?', 'math-test-theme' ),
        'answer'   => __( 'After your payment is processed you will be redirected to a download page where all your files (test PDF, answer key, solutions) are immediately available. A download link is also emailed to you so you can re-download at any time.', 'math-test-theme' ),
    ],
    [
        'question' => __( 'What is your refund policy?', 'math-test-theme' ),
        'answer'   => __( 'We offer a 30-day money-back guarantee. If you are unsatisfied with your purchase for any reason, contact us within 30 days and we will issue a full refund — no questions asked.', 'math-test-theme' ),
    ],
], $post_id );

if ( empty( $faqs ) ) {
    return;
}
?>

<section class="faq" aria-labelledby="faq-heading">

    <h2 id="faq-heading" class="faq__title">
        <?php esc_html_e( 'Frequently Asked Questions', 'math-test-theme' ); ?>
    </h2>

    <div class="faq__list">
        <?php foreach ( $faqs as $index => $faq ) : ?>
            <details class="faq__item" <?php echo 0 === $index ? 'open' : ''; ?>>
                <summary class="faq__question">
                    <?php echo esc_html( $faq['question'] ); ?>
                    <span class="faq__icon" aria-hidden="true"></span>
                </summary>
                <div class="faq__answer">
                    <p><?php echo wp_kses_post( $faq['answer'] ); ?></p>
                </div>
            </details>
        <?php endforeach; ?>
    </div>

</section>

<?php
// JSON-LD FAQPage schema.
$schema_faqs = array_map( static function ( array $faq ): array {
    return [
        '@type'          => 'Question',
        'name'           => wp_strip_all_tags( $faq['question'] ),
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text'  => wp_strip_all_tags( $faq['answer'] ),
        ],
    ];
}, $faqs );

$schema = [
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    'mainEntity' => $schema_faqs,
];
?>
<script type="application/ld+json">
<?php echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ); ?>
</script>
