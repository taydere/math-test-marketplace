<?php
/**
 * Loader class – boots all plugin components.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Singleton loader that requires and instantiates every plugin class.
 */
final class MTM_Loader {

    /** @var MTM_Loader|null Singleton instance. */
    private static ?MTM_Loader $instance = null;

    /** @var MTM_Taxonomies */
    public MTM_Taxonomies $taxonomies;

    /** @var MTM_Meta_Fields */
    public MTM_Meta_Fields $meta_fields;

    /** @var MTM_EDD_Integration */
    public MTM_EDD_Integration $edd_integration;

    /** @var MTM_SEO */
    public MTM_SEO $seo;

    /** @var MTM_Related_Tests */
    public MTM_Related_Tests $related_tests;

    /** @var MTM_Admin|null (admin only) */
    public ?MTM_Admin $admin = null;

    /** @var MTM_CSV_Importer|null (admin only) */
    public ?MTM_CSV_Importer $csv_importer = null;

    /** @var MTM_Generator|null (admin only) */
    public ?MTM_Generator $generator = null;

    /** Private constructor — use instance(). */
    private function __construct() {}

    /**
     * Return or create the singleton instance.
     */
    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Require all class files and hook them up.
     */
    public function init(): void {
        $this->require_files();
        $this->instantiate_classes();
        $this->hook_classes();
    }

    /**
     * Require all class files.
     */
    private function require_files(): void {
        $includes = [
            'includes/class-mtm-taxonomies.php',
            'includes/class-mtm-meta-fields.php',
            'includes/class-mtm-edd-integration.php',
            'includes/class-mtm-seo.php',
            'includes/class-mtm-related-tests.php',
            'includes/class-mtm-seed-data.php',
        ];

        foreach ( $includes as $file ) {
            require_once MTM_PLUGIN_DIR . $file;
        }

        if ( is_admin() ) {
            $admin_files = [
                'admin/class-mtm-admin.php',
                'admin/class-mtm-csv-importer.php',
                'admin/class-mtm-generator.php',
            ];
            foreach ( $admin_files as $file ) {
                require_once MTM_PLUGIN_DIR . $file;
            }
        }

        // WP-CLI integration.
        if ( defined( 'WP_CLI' ) && WP_CLI ) {
            require_once MTM_PLUGIN_DIR . 'admin/class-mtm-generator.php';
            if ( class_exists( 'MTM_CLI_Generate' ) ) {
                WP_CLI::add_command( 'mtm generate', 'MTM_CLI_Generate' );
            }
        }
    }

    /**
     * Instantiate all classes.
     */
    private function instantiate_classes(): void {
        $this->taxonomies      = new MTM_Taxonomies();
        $this->meta_fields     = new MTM_Meta_Fields();
        $this->edd_integration = new MTM_EDD_Integration();
        $this->seo             = new MTM_SEO();
        $this->related_tests   = new MTM_Related_Tests();

        if ( is_admin() ) {
            $this->admin        = new MTM_Admin();
            $this->csv_importer = new MTM_CSV_Importer();
            $this->generator    = new MTM_Generator();
        }
    }

    /**
     * Register WordPress hooks for all classes.
     */
    private function hook_classes(): void {
        $this->taxonomies->register_hooks();
        $this->meta_fields->register_hooks();
        $this->edd_integration->register_hooks();
        $this->seo->register_hooks();
        $this->related_tests->register_hooks();

        if ( is_admin() ) {
            $this->admin->register_hooks();
            $this->csv_importer->register_hooks();
            $this->generator->register_hooks();
        }
    }
}
