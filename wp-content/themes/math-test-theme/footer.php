</main><!-- /#main-content -->

<footer class="site-footer" role="contentinfo">
    <div class="container">

        <!-- Footer Trust Signals -->
        <div class="site-footer__trust">
            <div class="site-footer__trust-item">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z" fill="currentColor" opacity=".2"/>
                    <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                    <polyline points="9,12 11,14 15,10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span><?php esc_html_e( 'Secure Checkout', 'math-test-theme' ); ?></span>
            </div>
            <div class="site-footer__trust-item">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    <polyline points="7,10 12,15 17,10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <line x1="12" y1="15" x2="12" y2="3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <span><?php esc_html_e( 'Instant Download', 'math-test-theme' ); ?></span>
            </div>
            <div class="site-footer__trust-item">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                    <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span><?php esc_html_e( 'Printable PDF', 'math-test-theme' ); ?></span>
            </div>
            <div class="site-footer__trust-item">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                    <polyline points="12,6 12,12 16,14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span><?php esc_html_e( '30-Day Guarantee', 'math-test-theme' ); ?></span>
            </div>
        </div>

        <div class="site-footer__grid">

            <!-- About Column -->
            <div class="site-footer__col">
                <h3 class="site-footer__heading"><?php bloginfo( 'name' ); ?></h3>
                <p class="site-footer__about">
                    <?php esc_html_e( 'High-quality, printable math practice tests for students and teachers. Instant PDF download with answer keys.', 'math-test-theme' ); ?>
                </p>
            </div>

            <!-- Subjects Column -->
            <div class="site-footer__col">
                <h3 class="site-footer__heading"><?php esc_html_e( 'Subjects', 'math-test-theme' ); ?></h3>
                <?php
                $subjects = get_terms( [
                    'taxonomy'   => 'math_subject',
                    'hide_empty' => true,
                    'number'     => 8,
                ] );
                if ( $subjects && ! is_wp_error( $subjects ) ) :
                ?>
                    <ul class="site-footer__links">
                        <?php foreach ( $subjects as $term ) : ?>
                            <li>
                                <a href="<?php echo esc_url( get_term_link( $term ) ); ?>">
                                    <?php echo esc_html( $term->name ); ?>
                                    <span class="site-footer__count">(<?php echo esc_html( $term->count ); ?>)</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Nav Column -->
            <div class="site-footer__col">
                <h3 class="site-footer__heading"><?php esc_html_e( 'Navigation', 'math-test-theme' ); ?></h3>
                <?php
                wp_nav_menu( [
                    'theme_location' => 'footer',
                    'container'      => false,
                    'menu_class'     => 'site-footer__links',
                    'depth'          => 1,
                    'fallback_cb'    => function () {
                        echo '<ul class="site-footer__links">';
                        echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'math-test-theme' ) . '</a></li>';
                        echo '<li><a href="' . esc_url( get_post_type_archive_link( 'download' ) ) . '">' . esc_html__( 'All Tests', 'math-test-theme' ) . '</a></li>';
                        echo '<li><a href="' . esc_url( home_url( '/about/' ) ) . '">' . esc_html__( 'About', 'math-test-theme' ) . '</a></li>';
                        echo '<li><a href="' . esc_url( home_url( '/contact/' ) ) . '">' . esc_html__( 'Contact', 'math-test-theme' ) . '</a></li>';
                        echo '<li><a href="' . esc_url( home_url( '/privacy-policy/' ) ) . '">' . esc_html__( 'Privacy Policy', 'math-test-theme' ) . '</a></li>';
                        echo '</ul>';
                    },
                ] );
                ?>
            </div>

        </div><!-- /.site-footer__grid -->

        <div class="site-footer__bottom">
            <p class="site-footer__copyright">
                &copy; <?php echo esc_html( gmdate( 'Y' ) ); ?>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>">
                    <?php bloginfo( 'name' ); ?>
                </a>.
                <?php esc_html_e( 'All rights reserved.', 'math-test-theme' ); ?>
            </p>
            <p class="site-footer__payments">
                <?php esc_html_e( 'Payments secured by', 'math-test-theme' ); ?>
                <strong>Stripe</strong>.
                <?php esc_html_e( 'Delivered via Easy Digital Downloads.', 'math-test-theme' ); ?>
            </p>
        </div>

    </div><!-- /.container -->
</footer>

<?php wp_footer(); ?>
</body>
</html>
