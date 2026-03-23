<?php
/**
 * Trust badge strip.
 *
 * Displayed on single download pages and the homepage to build purchase confidence.
 *
 * @package Math_Test_Theme
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="trust-badges" role="list" aria-label="<?php esc_attr_e( 'Purchase guarantees', 'math-test-theme' ); ?>">
    <div class="container">
        <ul class="trust-badges__list">

            <li class="trust-badges__item" role="listitem">
                <span class="trust-badges__icon" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <polyline points="7,10 12,15 17,10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <line x1="12" y1="15" x2="12" y2="3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="trust-badges__label"><?php esc_html_e( 'Instant Download', 'math-test-theme' ); ?></span>
            </li>

            <li class="trust-badges__item" role="listitem">
                <span class="trust-badges__icon" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <line x1="16" y1="13" x2="8" y2="13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <line x1="16" y1="17" x2="8" y2="17" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <polyline points="10,9 9,9 8,9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="trust-badges__label"><?php esc_html_e( 'Printable PDF', 'math-test-theme' ); ?></span>
            </li>

            <li class="trust-badges__item" role="listitem">
                <span class="trust-badges__icon" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <polyline points="20,6 9,17 4,12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span class="trust-badges__label"><?php esc_html_e( 'Answer Key Included', 'math-test-theme' ); ?></span>
            </li>

            <li class="trust-badges__item" role="listitem">
                <span class="trust-badges__icon" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke="currentColor" stroke-width="2"/>
                        <path d="M7 11V7a5 5 0 0110 0v4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span class="trust-badges__label"><?php esc_html_e( 'Secure Checkout', 'math-test-theme' ); ?></span>
            </li>

            <li class="trust-badges__item" role="listitem">
                <span class="trust-badges__icon" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <polyline points="9,12 11,14 15,10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span class="trust-badges__label"><?php esc_html_e( '30-Day Guarantee', 'math-test-theme' ); ?></span>
            </li>

        </ul>
    </div>
</div>
