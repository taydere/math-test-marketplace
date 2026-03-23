<?php
/**
 * Admin view: Test Generator page.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

if ( ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'You do not have permission to access this page.', 'math-test-marketplace' ) );
}

/** @var MTM_Generator $generator */
$generator = MTM_Loader::instance()->generator;

$result = null;

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['mtm_do_generate'] ) ) {
    if ( ! isset( $_POST['_wpnonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), $generator->get_nonce_action() )
    ) {
        wp_die( esc_html__( 'Security check failed.', 'math-test-marketplace' ) );
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Permission denied.', 'math-test-marketplace' ) );
    }
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
    $result = $generator->process_generation( $_POST );
}
?>
<div class="wrap mtm-admin-wrap">
    <h1><?php esc_html_e( 'Generate Math Test Placeholders', 'math-test-marketplace' ); ?></h1>

    <p class="description">
        <?php esc_html_e( 'Use this tool to generate placeholder download posts for every combination of subject, unit, and difficulty. Each post will have a title, short description, price, and sample preview questions. You can then edit each post to upload the real PDF files.', 'math-test-marketplace' ); ?>
    </p>

    <?php if ( null !== $result ) : ?>
        <?php if ( ! empty( $result['errors'] ) ) : ?>
            <div class="notice notice-warning is-dismissible">
                <p>
                    <?php
                    echo esc_html( sprintf(
                        __( 'Generation complete: %1$d created, %2$d skipped.', 'math-test-marketplace' ),
                        $result['created'],
                        $result['skipped']
                    ) );
                    ?>
                </p>
                <ul>
                    <?php foreach ( $result['errors'] as $err ) : ?>
                        <li><?php echo esc_html( $err ); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php else : ?>
            <div class="notice notice-success is-dismissible">
                <p>
                    <?php
                    echo esc_html( sprintf(
                        __( 'Done! %1$d test(s) created, %2$d skipped (already existed).', 'math-test-marketplace' ),
                        $result['created'],
                        $result['skipped']
                    ) );
                    ?>
                </p>
                <p>
                    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=download' ) ); ?>"
                       class="button">
                        <?php esc_html_e( 'View All Downloads →', 'math-test-marketplace' ); ?>
                    </a>
                </p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <form method="post" action="" id="mtm-generator-form">
        <?php wp_nonce_field( $generator->get_nonce_action() ); ?>
        <input type="hidden" name="mtm_do_generate" value="1" />

        <div class="mtm-two-col-layout">
            <!-- Subjects -->
            <div class="postbox">
                <div class="postbox-header">
                    <h2 class="hndle"><?php esc_html_e( 'Subjects', 'math-test-marketplace' ); ?></h2>
                </div>
                <div class="inside">
                    <p class="description">
                        <?php esc_html_e( 'Select which subjects to generate tests for.', 'math-test-marketplace' ); ?>
                    </p>
                    <fieldset>
                        <legend class="screen-reader-text"><?php esc_html_e( 'Subjects', 'math-test-marketplace' ); ?></legend>
                        <?php foreach ( MTM_Generator::SUBJECTS as $slug => $label ) : ?>
                            <label class="mtm-checkbox-label">
                                <input type="checkbox"
                                       name="mtm_subjects[]"
                                       value="<?php echo esc_attr( $slug ); ?>"
                                       class="mtm-combination-input"
                                       checked />
                                <?php echo esc_html( $label ); ?>
                            </label><br />
                        <?php endforeach; ?>
                        <p style="margin-top: 8px;">
                            <a href="#" id="mtm-select-all-subjects"><?php esc_html_e( 'Select All', 'math-test-marketplace' ); ?></a>
                            &nbsp;|&nbsp;
                            <a href="#" id="mtm-deselect-all-subjects"><?php esc_html_e( 'Deselect All', 'math-test-marketplace' ); ?></a>
                        </p>
                    </fieldset>
                </div>
            </div>

            <!-- Difficulties -->
            <div class="postbox">
                <div class="postbox-header">
                    <h2 class="hndle"><?php esc_html_e( 'Difficulties', 'math-test-marketplace' ); ?></h2>
                </div>
                <div class="inside">
                    <p class="description">
                        <?php esc_html_e( 'Select which difficulty levels to generate.', 'math-test-marketplace' ); ?>
                    </p>
                    <fieldset>
                        <legend class="screen-reader-text"><?php esc_html_e( 'Difficulties', 'math-test-marketplace' ); ?></legend>
                        <?php foreach ( MTM_Generator::DIFFICULTIES as $slug => $label ) : ?>
                            <label class="mtm-checkbox-label">
                                <input type="checkbox"
                                       name="mtm_difficulties[]"
                                       value="<?php echo esc_attr( $slug ); ?>"
                                       class="mtm-combination-input"
                                       checked />
                                <?php echo esc_html( $label ); ?>
                            </label><br />
                        <?php endforeach; ?>
                    </fieldset>
                </div>
            </div>
        </div>

        <!-- Unit Range -->
        <div class="postbox">
            <div class="postbox-header">
                <h2 class="hndle"><?php esc_html_e( 'Unit Range', 'math-test-marketplace' ); ?></h2>
            </div>
            <div class="inside">
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row">
                                <label for="mtm_unit_from"><?php esc_html_e( 'From Unit', 'math-test-marketplace' ); ?></label>
                            </th>
                            <td>
                                <input type="number"
                                       id="mtm_unit_from"
                                       name="mtm_unit_from"
                                       value="1"
                                       min="1"
                                       max="20"
                                       class="small-text mtm-combination-input" />
                                <p class="description">
                                    <?php esc_html_e( 'Starting unit number (e.g. 1 for Unit 1).', 'math-test-marketplace' ); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="mtm_unit_to"><?php esc_html_e( 'To Unit', 'math-test-marketplace' ); ?></label>
                            </th>
                            <td>
                                <input type="number"
                                       id="mtm_unit_to"
                                       name="mtm_unit_to"
                                       value="5"
                                       min="1"
                                       max="20"
                                       class="small-text mtm-combination-input" />
                                <p class="description">
                                    <?php esc_html_e( 'Ending unit number (max range is 20 units).', 'math-test-marketplace' ); ?>
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Preview Counter -->
        <div class="postbox">
            <div class="postbox-header">
                <h2 class="hndle"><?php esc_html_e( 'Combination Preview', 'math-test-marketplace' ); ?></h2>
            </div>
            <div class="inside">
                <p>
                    <?php esc_html_e( 'With your current selections, this will generate up to:', 'math-test-marketplace' ); ?>
                    <strong id="mtm-combination-count" style="font-size: 1.5em; color: #2271b1;">75</strong>
                    <?php esc_html_e( 'test placeholder posts.', 'math-test-marketplace' ); ?>
                </p>
                <p class="description">
                    <?php esc_html_e( 'Existing posts with the same slug will be skipped (not duplicated).', 'math-test-marketplace' ); ?>
                </p>

                <p class="submit">
                    <button type="submit"
                            class="button button-primary button-large"
                            id="mtm-generate-submit">
                        <span class="dashicons dashicons-randomize"></span>
                        <?php esc_html_e( 'Generate Tests', 'math-test-marketplace' ); ?>
                    </button>
                </p>
            </div>
        </div>
    </form>

    <!-- WP-CLI Reference -->
    <div class="postbox">
        <div class="postbox-header">
            <h2 class="hndle"><?php esc_html_e( 'WP-CLI Equivalent', 'math-test-marketplace' ); ?></h2>
        </div>
        <div class="inside">
            <p><?php esc_html_e( 'You can also generate tests from the command line:', 'math-test-marketplace' ); ?></p>
            <pre class="mtm-code-block">wp mtm generate --subjects="algebra-1,geometry,precalculus,calculus,sat-math" \
    --unit-from=1 --unit-to=5 \
    --difficulties="easy,medium,hard"</pre>
        </div>
    </div>
</div>

<script>
// Inline combination counter (also in admin.js but duplicated here for safety).
(function() {
    function updateCount() {
        var subjects = document.querySelectorAll('input[name="mtm_subjects[]"]:checked').length;
        var difficulties = document.querySelectorAll('input[name="mtm_difficulties[]"]:checked').length;
        var unitFrom = parseInt(document.getElementById('mtm_unit_from').value, 10) || 1;
        var unitTo   = parseInt(document.getElementById('mtm_unit_to').value, 10) || 1;
        var units    = Math.max(0, unitTo - unitFrom + 1);
        var count    = subjects * units * difficulties;
        var el       = document.getElementById('mtm-combination-count');
        if (el) { el.textContent = count; }
    }

    document.querySelectorAll('.mtm-combination-input').forEach(function(el) {
        el.addEventListener('change', updateCount);
        el.addEventListener('input', updateCount);
    });

    var selectAll = document.getElementById('mtm-select-all-subjects');
    var deselectAll = document.getElementById('mtm-deselect-all-subjects');

    if (selectAll) {
        selectAll.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('input[name="mtm_subjects[]"]').forEach(function(el) { el.checked = true; });
            updateCount();
        });
    }

    if (deselectAll) {
        deselectAll.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('input[name="mtm_subjects[]"]').forEach(function(el) { el.checked = false; });
            updateCount();
        });
    }

    updateCount();
})();
</script>
