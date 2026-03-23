<?php
/**
 * Template helper functions used across theme templates.
 *
 * @package Math_Test_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get the first math_subject term for a post.
 *
 * @param int $post_id Post ID.
 * @return WP_Term|null
 */
function mtm_get_subject_term( int $post_id ): ?WP_Term {
    $terms = get_the_terms( $post_id, 'math_subject' );
    if ( ! $terms || is_wp_error( $terms ) ) {
        return null;
    }
    return $terms[0];
}

/**
 * Get the first math_unit term for a post.
 *
 * @param int $post_id Post ID.
 * @return WP_Term|null
 */
function mtm_get_unit_term( int $post_id ): ?WP_Term {
    $terms = get_the_terms( $post_id, 'math_unit' );
    if ( ! $terms || is_wp_error( $terms ) ) {
        return null;
    }
    return $terms[0];
}

/**
 * Get the first math_difficulty term for a post.
 *
 * @param int $post_id Post ID.
 * @return WP_Term|null
 */
function mtm_get_difficulty_term( int $post_id ): ?WP_Term {
    $terms = get_the_terms( $post_id, 'math_difficulty' );
    if ( ! $terms || is_wp_error( $terms ) ) {
        return null;
    }
    return $terms[0];
}

/**
 * Get formatted EDD price string for a download.
 *
 * @param int $post_id Post ID.
 * @return string Formatted price, e.g. "$0.99".
 */
function mtm_get_price( int $post_id ): string {
    if ( function_exists( 'edd_price' ) ) {
        return edd_price( $post_id, false );
    }

    $price = get_post_meta( $post_id, 'edd_price', true );
    if ( '' === $price || false === $price ) {
        $price = '0.99';
    }

    return '$' . number_format( (float) $price, 2 );
}

/**
 * Render trust badge HTML strip.
 * Outputs directly (does not return).
 */
function mtm_render_trust_badges(): void {
    get_template_part( 'template-parts/trust-badges' );
}

/**
 * Render FAQ section for a post.
 * Outputs directly (does not return).
 *
 * @param int $post_id Post ID (unused for default FAQs but extensible).
 */
function mtm_render_faq( int $post_id ): void {
    get_template_part( 'template-parts/faq', null, [ 'post_id' => $post_id ] );
}

/**
 * Echo the EDD buy button for a download.
 *
 * @param int $post_id Download post ID.
 */
function mtm_the_buy_button( int $post_id ): void {
    if ( function_exists( 'edd_get_purchase_link' ) ) {
        $price   = get_post_meta( $post_id, 'edd_price', true ) ?: '0.99';
        $args    = [
            'download_id' => $post_id,
            'class'       => 'mtm-btn mtm-btn--buy edd-submit',
            'text'        => sprintf(
                /* translators: %s: formatted price */
                __( 'Buy Now – $%s', 'math-test-theme' ),
                number_format( (float) $price, 2 )
            ),
            'style'       => 'button',
            'color'       => '',
        ];
        echo wp_kses_post( edd_get_purchase_link( $args ) );
    } else {
        // Fallback if EDD not active.
        $price = get_post_meta( $post_id, 'edd_price', true ) ?: '0.99';
        echo '<a href="' . esc_url( get_permalink( $post_id ) ) . '" class="mtm-btn mtm-btn--buy">'
            . esc_html( sprintf( __( 'Buy Now – $%s', 'math-test-theme' ), number_format( (float) $price, 2 ) ) )
            . '</a>';
    }
}

/**
 * Echo breadcrumb navigation.
 */
function mtm_breadcrumbs(): void {
    $separator  = '<span class="mtm-breadcrumb-sep" aria-hidden="true">›</span>';
    $home_label = __( 'Home', 'math-test-theme' );

    echo '<nav class="mtm-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'math-test-theme' ) . '">';
    echo '<ol class="mtm-breadcrumbs__list" itemscope itemtype="https://schema.org/BreadcrumbList">';

    // Home.
    echo '<li class="mtm-breadcrumbs__item" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
    echo '<a href="' . esc_url( home_url( '/' ) ) . '" itemprop="item"><span itemprop="name">' . esc_html( $home_label ) . '</span></a>';
    echo '<meta itemprop="position" content="1" />';
    echo '</li>';

    $position = 2;

    if ( is_singular( 'download' ) ) {
        $post    = get_queried_object();
        $subject = mtm_get_subject_term( $post->ID );

        if ( $subject ) {
            $subject_url = get_term_link( $subject );
            echo $separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '<li class="mtm-breadcrumbs__item" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
            echo '<a href="' . esc_url( $subject_url ) . '" itemprop="item"><span itemprop="name">' . esc_html( $subject->name ) . '</span></a>';
            echo '<meta itemprop="position" content="' . esc_attr( $position++ ) . '" />';
            echo '</li>';
        }

        echo $separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<li class="mtm-breadcrumbs__item mtm-breadcrumbs__item--current" aria-current="page"'
            . ' itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
        echo '<span itemprop="name">' . esc_html( get_the_title() ) . '</span>';
        echo '<meta itemprop="position" content="' . esc_attr( $position ) . '" />';
        echo '</li>';

    } elseif ( is_tax() ) {
        $term     = get_queried_object();
        $taxonomy = $term->taxonomy;

        // If it's a unit or difficulty, show archive first.
        if ( 'math_unit' === $taxonomy || 'math_difficulty' === $taxonomy ) {
            echo $separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '<li class="mtm-breadcrumbs__item" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
            $archive_url = get_post_type_archive_link( 'download' );
            echo '<a href="' . esc_url( $archive_url ) . '" itemprop="item"><span itemprop="name">' . esc_html__( 'All Tests', 'math-test-theme' ) . '</span></a>';
            echo '<meta itemprop="position" content="' . esc_attr( $position++ ) . '" />';
            echo '</li>';
        }

        echo $separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<li class="mtm-breadcrumbs__item mtm-breadcrumbs__item--current" aria-current="page"'
            . ' itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
        echo '<span itemprop="name">' . esc_html( $term->name ) . '</span>';
        echo '<meta itemprop="position" content="' . esc_attr( $position ) . '" />';
        echo '</li>';

    } elseif ( is_post_type_archive( 'download' ) ) {
        echo $separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<li class="mtm-breadcrumbs__item mtm-breadcrumbs__item--current" aria-current="page">';
        echo '<span>' . esc_html__( 'All Math Tests', 'math-test-theme' ) . '</span>';
        echo '</li>';

    } elseif ( is_search() ) {
        echo $separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<li class="mtm-breadcrumbs__item mtm-breadcrumbs__item--current" aria-current="page">';
        echo '<span>' . esc_html__( 'Search Results', 'math-test-theme' ) . '</span>';
        echo '</li>';

    } elseif ( is_page() ) {
        echo $separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<li class="mtm-breadcrumbs__item mtm-breadcrumbs__item--current" aria-current="page">';
        echo '<span>' . esc_html( get_the_title() ) . '</span>';
        echo '</li>';
    }

    echo '</ol>';
    echo '</nav>';
}

/**
 * Echo a difficulty badge.
 *
 * @param string $difficulty Difficulty name (Easy, Medium, Hard).
 */
function mtm_difficulty_badge( string $difficulty ): void {
    $slug  = sanitize_title( $difficulty );
    $class = 'mtm-badge mtm-badge--' . esc_attr( $slug );
    echo '<span class="' . esc_attr( $class ) . '">' . esc_html( $difficulty ) . '</span>';
}

/**
 * Return a simple SVG icon for a subject slug.
 *
 * Defined here (not in front-page.php) so it is available to all templates
 * without risk of a "Cannot redeclare function" fatal if the template is
 * included more than once.
 *
 * @param string $slug Subject slug.
 * @return string SVG HTML string (safe to echo with wp_kses_post).
 */
function mtm_get_subject_icon( string $slug ): string {
	$icons = [
		'algebra-1'   => '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" aria-hidden="true"><text x="2" y="18" font-size="14" font-family="serif" fill="currentColor">𝑥²</text></svg>',
		'geometry'    => '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" aria-hidden="true"><polygon points="12,3 21,20 3,20" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>',
		'precalculus' => '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 12 Q7 4 12 12 Q17 20 21 12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" fill="none"/></svg>',
		'calculus'    => '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 4a2 2 0 00-2-2 8 8 0 00-8 8 8 8 0 01-8 8 2 2 0 000 4h2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
		'sat-math'    => '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 15l2-2-2-2M12 15h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
	];

	return $icons[ $slug ] ?? '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15v-4H7l5-8v4h4l-5 8z" fill="currentColor"/></svg>';
}

/**
 * Check if EDD has been purchased by current user/session.
 *
 * @param int $download_id Download post ID.
 * @return bool
 */
function mtm_user_has_purchased( int $download_id ): bool {
    if ( ! function_exists( 'edd_has_user_purchased' ) ) {
        return false;
    }
    $user_id = get_current_user_id();
    if ( $user_id ) {
        return edd_has_user_purchased( $user_id, [ $download_id ] );
    }
    return false;
}
