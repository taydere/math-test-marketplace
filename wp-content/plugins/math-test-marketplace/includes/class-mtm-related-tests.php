<?php
/**
 * Related tests query and registration.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Provides related test queries based on shared math_subject taxonomy.
 */
class MTM_Related_Tests {

    /**
     * Register hooks.
     */
    public function register_hooks(): void {
        // No hooks needed at init — functions are called on-demand from templates.
        // Register a shortcode for convenience.
        add_shortcode( 'mtm_related_tests', [ $this, 'related_tests_shortcode' ] );

        // Invalidate cached related tests when a download is published or updated.
        add_action( 'save_post_download', [ $this, 'bust_related_cache' ], 10, 1 );
        add_action( 'deleted_post', [ $this, 'bust_related_cache' ], 10, 1 );
    }

    /**
     * Delete all mtm_related_* transients for the given post and its subject siblings.
     *
     * Called on save/delete so the cached related-tests lists refresh promptly.
     *
     * @param int $post_id Post ID.
     */
    public function bust_related_cache( int $post_id ): void {
        if ( 'download' !== get_post_type( $post_id ) ) {
            return;
        }
        // Delete the transient for this specific post.
        delete_transient( 'mtm_related_' . $post_id . '_4' );
        delete_transient( 'mtm_related_' . $post_id . '_3' );

        // Delete transients for posts in the same subject — they may list this post.
        $subject_terms = get_the_terms( $post_id, 'math_subject' );
        if ( ! $subject_terms || is_wp_error( $subject_terms ) ) {
            return;
        }
        $term_ids = wp_list_pluck( $subject_terms, 'term_id' );
        $siblings = get_posts( [
            'post_type'      => 'download',
            'post_status'    => 'publish',
            'posts_per_page' => 50,
            'fields'         => 'ids',
            'tax_query'      => [
                [
                    'taxonomy' => 'math_subject',
                    'field'    => 'term_id',
                    'terms'    => $term_ids,
                ],
            ],
        ] );
        foreach ( $siblings as $sibling_id ) {
            delete_transient( 'mtm_related_' . $sibling_id . '_4' );
            delete_transient( 'mtm_related_' . $sibling_id . '_3' );
        }
    }

    /**
     * Get related tests for a given download post.
     *
     * Queries downloads that share at least one math_subject term with
     * the given post, excluding the post itself. Falls back to the most
     * recent downloads if no subject match is found.
     *
     * @param int $post_id Download post ID.
     * @param int $limit   Maximum number of related posts to return.
     * @return WP_Post[] Array of related WP_Post objects.
     */
    public static function mtm_get_related_tests( int $post_id, int $limit = 4 ): array {
        // Cache per-post to avoid repeated queries within a single request and
        // across requests via the WordPress object cache (Redis if configured).
        // TTL: 6 hours — related tests don't change frequently.
        $cache_key = 'mtm_related_' . $post_id . '_' . $limit;
        $cached    = get_transient( $cache_key );
        if ( false !== $cached ) {
            return $cached;
        }

        $subject_terms = get_the_terms( $post_id, 'math_subject' );
        $tax_query     = [];

        if ( $subject_terms && ! is_wp_error( $subject_terms ) ) {
            $term_ids  = wp_list_pluck( $subject_terms, 'term_id' );
            $tax_query = [
                [
                    'taxonomy' => 'math_subject',
                    'field'    => 'term_id',
                    'terms'    => $term_ids,
                    'operator' => 'IN',
                ],
            ];
        }

        // Use `orderby=date` instead of `orderby=rand`.
        // ORDER BY RAND() causes a full table scan on every page load.
        $args = [
            'post_type'              => 'download',
            'post_status'            => 'publish',
            'posts_per_page'         => $limit,
            'post__not_in'           => [ $post_id ],
            'orderby'                => 'date',
            'order'                  => 'DESC',
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => true,
        ];

        if ( ! empty( $tax_query ) ) {
            $args['tax_query'] = $tax_query;
        }

        $query = new WP_Query( $args );

        if ( $query->have_posts() ) {
            $posts = $query->posts;
            set_transient( $cache_key, $posts, 6 * HOUR_IN_SECONDS );
            return $posts;
        }

        // Fallback: return most recent downloads if no subject match.
        $fallback_args = [
            'post_type'              => 'download',
            'post_status'            => 'publish',
            'posts_per_page'         => $limit,
            'post__not_in'           => [ $post_id ],
            'orderby'                => 'date',
            'order'                  => 'DESC',
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => true,
        ];

        $fallback = new WP_Query( $fallback_args );
        $posts    = $fallback->posts;
        set_transient( $cache_key, $posts, 6 * HOUR_IN_SECONDS );
        return $posts;
    }

    /**
     * Shortcode: [mtm_related_tests id="123" limit="4"]
     *
     * @param array<string,mixed> $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function related_tests_shortcode( array $atts ): string {
        $atts = shortcode_atts(
            [
                'id'    => get_the_ID(),
                'limit' => 4,
            ],
            $atts,
            'mtm_related_tests'
        );

        $post_id = absint( $atts['id'] );
        $limit   = absint( $atts['limit'] );

        if ( ! $post_id ) {
            return '';
        }

        $related = self::mtm_get_related_tests( $post_id, $limit );

        if ( empty( $related ) ) {
            return '';
        }

        ob_start();
        ?>
        <div class="mtm-related-tests-shortcode">
            <h3><?php esc_html_e( 'Related Tests', 'math-test-marketplace' ); ?></h3>
            <div class="mtm-tests-grid">
                <?php foreach ( $related as $related_post ) : ?>
                    <?php
                    $price      = get_post_meta( $related_post->ID, 'edd_price', true ) ?: '0.99';
                    $short_desc = get_post_meta( $related_post->ID, '_mtm_short_description', true );
                    $diff_terms = get_the_terms( $related_post->ID, 'math_difficulty' );
                    $diff_name  = ( $diff_terms && ! is_wp_error( $diff_terms ) ) ? $diff_terms[0]->name : '';
                    ?>
                    <div class="mtm-test-card">
                        <h4 class="mtm-test-card__title">
                            <a href="<?php echo esc_url( get_permalink( $related_post ) ); ?>">
                                <?php echo esc_html( $related_post->post_title ); ?>
                            </a>
                        </h4>
                        <?php if ( $diff_name ) : ?>
                            <span class="mtm-badge mtm-badge--<?php echo esc_attr( strtolower( $diff_name ) ); ?>">
                                <?php echo esc_html( $diff_name ); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ( $short_desc ) : ?>
                            <p class="mtm-test-card__desc"><?php echo esc_html( $short_desc ); ?></p>
                        <?php endif; ?>
                        <div class="mtm-test-card__footer">
                            <span class="mtm-test-card__price">$<?php echo esc_html( number_format( (float) $price, 2 ) ); ?></span>
                            <a href="<?php echo esc_url( get_permalink( $related_post ) ); ?>"
                               class="mtm-btn mtm-btn--sm">
                                <?php esc_html_e( 'View Test', 'math-test-marketplace' ); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
