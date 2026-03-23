<?php
/**
 * Uninstall script for Math Test Marketplace plugin.
 *
 * Runs when the plugin is deleted (not just deactivated) from the WordPress admin.
 * Removes all plugin options and cleans up.
 *
 * @package Math_Test_Marketplace
 */

// If uninstall not called from WordPress, abort.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Delete plugin options.
$options_to_delete = [
    'mtm_default_price',
    'mtm_version',
    'mtm_flush_rewrite_rules',
    'mtm_seed_data_installed',
];

foreach ( $options_to_delete as $option ) {
    delete_option( $option );
}

// Optionally delete all _mtm_ post meta (uncomment if desired on uninstall).
// WARNING: This is destructive and will remove all math test metadata from posts.
/*
global $wpdb;
$wpdb->query(
    "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_mtm_%'"
);
*/

// Clean up any transients we may have set.
delete_transient( 'mtm_subject_terms_cache' );
delete_transient( 'mtm_rewrite_rules_cache' );

// Flush rewrite rules to remove our custom rules.
flush_rewrite_rules();
