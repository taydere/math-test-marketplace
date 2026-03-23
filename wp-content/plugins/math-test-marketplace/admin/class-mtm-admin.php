<?php
/**
 * Admin menu, scripts, and AJAX handlers.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Math Tests admin menu and handles shared admin tasks.
 */
class MTM_Admin {

    /**
     * Register all hooks.
     */
    public function register_hooks(): void {
        add_action( 'admin_menu',             [ $this, 'register_admin_menu' ] );
        add_action( 'admin_enqueue_scripts',  [ $this, 'enqueue_admin_assets' ] );
        add_action( 'wp_ajax_mtm_seed_data',  [ $this, 'ajax_seed_data' ] );
    }

    /**
     * Register admin menu and submenus.
     */
    public function register_admin_menu(): void {
        // Top-level menu.
        add_menu_page(
            __( 'Math Tests', 'math-test-marketplace' ),
            __( 'Math Tests', 'math-test-marketplace' ),
            'manage_options',
            'mtm-dashboard',
            [ $this, 'render_dashboard_page' ],
            'dashicons-welcome-learn-more',
            30
        );

        // Dashboard (duplicate of parent for cleaner submenu).
        add_submenu_page(
            'mtm-dashboard',
            __( 'Dashboard', 'math-test-marketplace' ),
            __( 'Dashboard', 'math-test-marketplace' ),
            'manage_options',
            'mtm-dashboard',
            [ $this, 'render_dashboard_page' ]
        );

        // Import Tests.
        add_submenu_page(
            'mtm-dashboard',
            __( 'Import Tests', 'math-test-marketplace' ),
            __( 'Import Tests', 'math-test-marketplace' ),
            'manage_options',
            'mtm-import',
            [ $this, 'render_import_page' ]
        );

        // Generate Tests.
        add_submenu_page(
            'mtm-dashboard',
            __( 'Generate Tests', 'math-test-marketplace' ),
            __( 'Generate Tests', 'math-test-marketplace' ),
            'manage_options',
            'mtm-generate',
            [ $this, 'render_generator_page' ]
        );

        // Seed Data.
        add_submenu_page(
            'mtm-dashboard',
            __( 'Seed Demo Data', 'math-test-marketplace' ),
            __( 'Seed Demo Data', 'math-test-marketplace' ),
            'manage_options',
            'mtm-seed',
            [ $this, 'render_seed_page' ]
        );
    }

    /**
     * Enqueue admin CSS and JS on plugin pages.
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_admin_assets( string $hook ): void {
        $plugin_pages = [
            'toplevel_page_mtm-dashboard',
            'math-tests_page_mtm-import',
            'math-tests_page_mtm-generate',
            'math-tests_page_mtm-seed',
        ];

        // Also enqueue on download edit screens.
        $screen = get_current_screen();
        $is_download_edit = ( $screen && 'download' === $screen->post_type );

        if ( ! in_array( $hook, $plugin_pages, true ) && ! $is_download_edit ) {
            return;
        }

        wp_enqueue_style(
            'mtm-admin-css',
            MTM_PLUGIN_URL . 'assets/css/admin.css',
            [],
            MTM_VERSION
        );

        wp_enqueue_script(
            'mtm-admin-js',
            MTM_PLUGIN_URL . 'assets/js/admin.js',
            [ 'jquery' ],
            MTM_VERSION,
            true
        );

        wp_localize_script( 'mtm-admin-js', 'mtmAdmin', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'mtm_admin_nonce' ),
            'strings' => [
                'seedConfirm'   => __( 'This will insert 6 demo math test posts. Continue?', 'math-test-marketplace' ),
                'seedSuccess'   => __( 'Seed data installed successfully.', 'math-test-marketplace' ),
                'seedError'     => __( 'Error installing seed data.', 'math-test-marketplace' ),
                'combinations'  => __( 'combinations', 'math-test-marketplace' ),
            ],
        ] );
    }

    /**
     * Render the dashboard overview page.
     */
    public function render_dashboard_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'math-test-marketplace' ) );
        }

        $total_downloads = wp_count_posts( 'download' );
        $total_subjects  = wp_count_terms( 'math_subject' ); // Pass string, not array — array form deprecated in WP 6.1.
        $total_published = $total_downloads->publish ?? 0;
        ?>
        <div class="wrap mtm-admin-wrap">
            <h1 class="mtm-admin-title">
                <span class="dashicons dashicons-welcome-learn-more"></span>
                <?php esc_html_e( 'Math Test Marketplace', 'math-test-marketplace' ); ?>
            </h1>

            <div class="mtm-admin-stats">
                <div class="mtm-stat-card">
                    <span class="mtm-stat-number"><?php echo esc_html( $total_published ); ?></span>
                    <span class="mtm-stat-label"><?php esc_html_e( 'Published Tests', 'math-test-marketplace' ); ?></span>
                </div>
                <div class="mtm-stat-card">
                    <span class="mtm-stat-number"><?php echo esc_html( is_wp_error( $total_subjects ) ? 0 : $total_subjects ); ?></span>
                    <span class="mtm-stat-label"><?php esc_html_e( 'Subjects', 'math-test-marketplace' ); ?></span>
                </div>
            </div>

            <div class="mtm-admin-actions">
                <h2><?php esc_html_e( 'Quick Actions', 'math-test-marketplace' ); ?></h2>
                <div class="mtm-action-grid">
                    <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=download' ) ); ?>"
                       class="mtm-action-card">
                        <span class="dashicons dashicons-plus-alt"></span>
                        <strong><?php esc_html_e( 'Add New Test', 'math-test-marketplace' ); ?></strong>
                        <p><?php esc_html_e( 'Create a new math test download.', 'math-test-marketplace' ); ?></p>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=mtm-import' ) ); ?>"
                       class="mtm-action-card">
                        <span class="dashicons dashicons-upload"></span>
                        <strong><?php esc_html_e( 'Import via CSV', 'math-test-marketplace' ); ?></strong>
                        <p><?php esc_html_e( 'Bulk import tests from a CSV file.', 'math-test-marketplace' ); ?></p>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=mtm-generate' ) ); ?>"
                       class="mtm-action-card">
                        <span class="dashicons dashicons-randomize"></span>
                        <strong><?php esc_html_e( 'Generate Tests', 'math-test-marketplace' ); ?></strong>
                        <p><?php esc_html_e( 'Programmatically generate test placeholders.', 'math-test-marketplace' ); ?></p>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=mtm-seed' ) ); ?>"
                       class="mtm-action-card">
                        <span class="dashicons dashicons-database-add"></span>
                        <strong><?php esc_html_e( 'Install Demo Data', 'math-test-marketplace' ); ?></strong>
                        <p><?php esc_html_e( 'Install 6 sample math test posts.', 'math-test-marketplace' ); ?></p>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render the import page (delegates to MTM_CSV_Importer view).
     */
    public function render_import_page(): void {
        require_once MTM_PLUGIN_DIR . 'admin/views/import-page.php';
    }

    /**
     * Render the generator page (delegates to MTM_Generator view).
     */
    public function render_generator_page(): void {
        require_once MTM_PLUGIN_DIR . 'admin/views/generator-page.php';
    }

    /**
     * Render the seed data page.
     */
    public function render_seed_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission.', 'math-test-marketplace' ) );
        }

        $result  = null;
        $already = get_option( 'mtm_seed_data_installed', '0' );

        if ( isset( $_POST['mtm_run_seed'] ) ) {
            if ( ! isset( $_POST['_wpnonce'] )
                || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mtm_seed_data' )
            ) {
                wp_die( esc_html__( 'Security check failed.', 'math-test-marketplace' ) );
            }

            require_once MTM_PLUGIN_DIR . 'includes/class-mtm-seed-data.php';
            $result = MTM_Seed_Data::install();
        }
        ?>
        <div class="wrap mtm-admin-wrap">
            <h1><?php esc_html_e( 'Install Demo Data', 'math-test-marketplace' ); ?></h1>

            <?php if ( '1' === $already && null === $result ) : ?>
                <div class="notice notice-info">
                    <p><?php esc_html_e( 'Demo data has already been installed. You can run again to add any missing posts.', 'math-test-marketplace' ); ?></p>
                </div>
            <?php endif; ?>

            <?php if ( null !== $result ) : ?>
                <div class="notice notice-success">
                    <p>
                        <?php
                        echo esc_html( sprintf(
                            /* translators: %1$d: created, %2$d: skipped */
                            __( 'Seed complete! %1$d post(s) created, %2$d post(s) skipped (already existed).', 'math-test-marketplace' ),
                            $result['created'],
                            $result['skipped']
                        ) );
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <div class="mtm-seed-info">
                <h2><?php esc_html_e( 'What will be created', 'math-test-marketplace' ); ?></h2>
                <ul>
                    <li><?php esc_html_e( 'Algebra 1 Unit 1 – Linear Equations Test', 'math-test-marketplace' ); ?></li>
                    <li><?php esc_html_e( 'Algebra 1 Unit 2 – Inequalities Test', 'math-test-marketplace' ); ?></li>
                    <li><?php esc_html_e( 'Geometry Unit 3 – Triangle Congruence & Properties Test', 'math-test-marketplace' ); ?></li>
                    <li><?php esc_html_e( 'Precalculus Unit 2 – Functions & Transformations Test', 'math-test-marketplace' ); ?></li>
                    <li><?php esc_html_e( 'Calculus – Derivatives Practice Exam', 'math-test-marketplace' ); ?></li>
                    <li><?php esc_html_e( 'SAT Math – No Calculator Practice Test 1', 'math-test-marketplace' ); ?></li>
                </ul>
                <p><?php esc_html_e( 'Taxonomy terms (Algebra 1, Geometry, Precalculus, Calculus, SAT Math, Units 1–3, Easy/Medium/Hard) will be created if they do not exist.', 'math-test-marketplace' ); ?></p>
            </div>

            <form method="post" action="">
                <?php wp_nonce_field( 'mtm_seed_data' ); ?>
                <p class="submit">
                    <button type="submit"
                            name="mtm_run_seed"
                            value="1"
                            class="button button-primary button-large">
                        <?php esc_html_e( 'Install Demo Data', 'math-test-marketplace' ); ?>
                    </button>
                </p>
            </form>
        </div>
        <?php
    }

    /**
     * AJAX handler for seed data (called from JS).
     */
    public function ajax_seed_data(): void {
        check_ajax_referer( 'mtm_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'math-test-marketplace' ) ] );
        }

        require_once MTM_PLUGIN_DIR . 'includes/class-mtm-seed-data.php';
        $result = MTM_Seed_Data::install();

        wp_send_json_success( [
            'message' => sprintf(
                /* translators: %1$d: created, %2$d: skipped */
                __( '%1$d post(s) created, %2$d skipped.', 'math-test-marketplace' ),
                $result['created'],
                $result['skipped']
            ),
            'created' => $result['created'],
            'skipped' => $result['skipped'],
        ] );
    }
}
