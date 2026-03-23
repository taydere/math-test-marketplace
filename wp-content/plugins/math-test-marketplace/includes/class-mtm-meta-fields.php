<?php
/**
 * Meta boxes for the download CPT edit screen.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds and saves meta boxes on EDD's `download` CPT.
 *
 * All meta keys are prefixed `_mtm_`.
 */
class MTM_Meta_Fields {

    /** Nonce action. */
    private const NONCE_ACTION = 'mtm_save_meta_fields';

    /** Nonce field name. */
    private const NONCE_FIELD  = '_mtm_meta_nonce';

    /**
     * Register all hooks.
     */
    public function register_hooks(): void {
        add_action( 'add_meta_boxes', [ $this, 'add_meta_boxes' ] );
        add_action( 'save_post_download', [ $this, 'save_meta_fields' ], 10, 2 );
    }

    /**
     * Register meta boxes on the download edit screen.
     */
    public function add_meta_boxes(): void {
        $boxes = [
            [
                'id'       => 'mtm_test_details',
                'title'    => __( 'Test Details', 'math-test-marketplace' ),
                'callback' => 'render_test_details',
                'context'  => 'normal',
                'priority' => 'high',
            ],
            [
                'id'       => 'mtm_preview_questions',
                'title'    => __( 'Preview Questions', 'math-test-marketplace' ),
                'callback' => 'render_preview_questions',
                'context'  => 'normal',
                'priority' => 'default',
            ],
            [
                'id'       => 'mtm_seo',
                'title'    => __( 'SEO Settings', 'math-test-marketplace' ),
                'callback' => 'render_seo',
                'context'  => 'normal',
                'priority' => 'default',
            ],
            [
                'id'       => 'mtm_content_details',
                'title'    => __( 'Content Details', 'math-test-marketplace' ),
                'callback' => 'render_content_details',
                'context'  => 'normal',
                'priority' => 'default',
            ],
        ];

        foreach ( $boxes as $box ) {
            add_meta_box(
                $box['id'],
                $box['title'],
                [ $this, $box['callback'] ],
                'download',
                $box['context'],
                $box['priority']
            );
        }
    }

    /**
     * Render the Test Details meta box.
     *
     * @param WP_Post $post Current post.
     */
    public function render_test_details( WP_Post $post ): void {
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

        $grade_range    = get_post_meta( $post->ID, '_mtm_grade_range', true );
        $num_questions  = get_post_meta( $post->ID, '_mtm_num_questions', true );
        $answer_key     = get_post_meta( $post->ID, '_mtm_includes_answer_key', true );
        $worked_sols    = get_post_meta( $post->ID, '_mtm_includes_worked_solutions', true );

        // Get taxonomy terms for selects.
        $subjects    = get_terms( [ 'taxonomy' => 'math_subject',    'hide_empty' => false ] );
        $units       = get_terms( [ 'taxonomy' => 'math_unit',       'hide_empty' => false ] );
        $difficulties = get_terms( [ 'taxonomy' => 'math_difficulty', 'hide_empty' => false ] );

        $current_subject    = wp_get_post_terms( $post->ID, 'math_subject' );
        $current_unit       = wp_get_post_terms( $post->ID, 'math_unit' );
        $current_difficulty = wp_get_post_terms( $post->ID, 'math_difficulty' );

        $current_subject_id    = ! empty( $current_subject )    ? $current_subject[0]->term_id    : 0;
        $current_unit_id       = ! empty( $current_unit )       ? $current_unit[0]->term_id       : 0;
        $current_difficulty_id = ! empty( $current_difficulty ) ? $current_difficulty[0]->term_id : 0;
        ?>
        <div class="mtm-meta-box-inner">
            <table class="form-table mtm-form-table">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="mtm_subject"><?php esc_html_e( 'Subject', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <select id="mtm_subject" name="_mtm_subject_term_id">
                                <option value=""><?php esc_html_e( '— Select Subject —', 'math-test-marketplace' ); ?></option>
                                <?php if ( ! is_wp_error( $subjects ) ) : ?>
                                    <?php foreach ( $subjects as $term ) : ?>
                                        <option value="<?php echo esc_attr( $term->term_id ); ?>"
                                            <?php selected( $current_subject_id, $term->term_id ); ?>>
                                            <?php echo esc_html( $term->name ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mtm_unit"><?php esc_html_e( 'Unit', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <select id="mtm_unit" name="_mtm_unit_term_id">
                                <option value=""><?php esc_html_e( '— Select Unit —', 'math-test-marketplace' ); ?></option>
                                <?php if ( ! is_wp_error( $units ) ) : ?>
                                    <?php foreach ( $units as $term ) : ?>
                                        <option value="<?php echo esc_attr( $term->term_id ); ?>"
                                            <?php selected( $current_unit_id, $term->term_id ); ?>>
                                            <?php echo esc_html( $term->name ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mtm_difficulty"><?php esc_html_e( 'Difficulty', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <select id="mtm_difficulty" name="_mtm_difficulty_term_id">
                                <option value=""><?php esc_html_e( '— Select Difficulty —', 'math-test-marketplace' ); ?></option>
                                <?php if ( ! is_wp_error( $difficulties ) ) : ?>
                                    <?php foreach ( $difficulties as $term ) : ?>
                                        <option value="<?php echo esc_attr( $term->term_id ); ?>"
                                            <?php selected( $current_difficulty_id, $term->term_id ); ?>>
                                            <?php echo esc_html( $term->name ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mtm_grade_range"><?php esc_html_e( 'Grade Range', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="mtm_grade_range"
                                   name="_mtm_grade_range"
                                   value="<?php echo esc_attr( $grade_range ); ?>"
                                   placeholder="e.g. Grades 8–10"
                                   class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mtm_num_questions"><?php esc_html_e( 'Number of Questions', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <input type="number"
                                   id="mtm_num_questions"
                                   name="_mtm_num_questions"
                                   value="<?php echo esc_attr( $num_questions ); ?>"
                                   min="1"
                                   max="200"
                                   class="small-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Included Materials', 'math-test-marketplace' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox"
                                       name="_mtm_includes_answer_key"
                                       value="1"
                                       <?php checked( $answer_key, '1' ); ?> />
                                <?php esc_html_e( 'Answer Key', 'math-test-marketplace' ); ?>
                            </label>
                            <br>
                            <label>
                                <input type="checkbox"
                                       name="_mtm_includes_worked_solutions"
                                       value="1"
                                       <?php checked( $worked_sols, '1' ); ?> />
                                <?php esc_html_e( 'Worked Solutions', 'math-test-marketplace' ); ?>
                            </label>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render the Preview Questions meta box.
     *
     * @param WP_Post $post Current post.
     */
    public function render_preview_questions( WP_Post $post ): void {
        $preview = get_post_meta( $post->ID, '_mtm_preview_questions', true );
        ?>
        <div class="mtm-meta-box-inner">
            <p class="description">
                <?php esc_html_e( 'Enter HTML for 2–4 sample questions shown on the product page before purchase.', 'math-test-marketplace' ); ?>
            </p>
            <textarea id="mtm_preview_questions"
                      name="_mtm_preview_questions"
                      rows="12"
                      style="width:100%;font-family:monospace;"><?php echo esc_textarea( $preview ); ?></textarea>
            <p class="description">
                <?php esc_html_e( 'HTML is allowed (p, ol, ul, li, strong, em, sub, sup, math). Scripts are stripped on save.', 'math-test-marketplace' ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Render the SEO meta box.
     *
     * @param WP_Post $post Current post.
     */
    public function render_seo( WP_Post $post ): void {
        $seo_title       = get_post_meta( $post->ID, '_mtm_seo_title', true );
        $meta_desc       = get_post_meta( $post->ID, '_mtm_meta_description', true );
        $canonical_override = get_post_meta( $post->ID, '_mtm_canonical_slug_override', true );
        ?>
        <div class="mtm-meta-box-inner">
            <table class="form-table mtm-form-table">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="mtm_seo_title"><?php esc_html_e( 'SEO Title', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="mtm_seo_title"
                                   name="_mtm_seo_title"
                                   value="<?php echo esc_attr( $seo_title ); ?>"
                                   class="large-text"
                                   placeholder="<?php esc_attr_e( 'Leave blank to use post title', 'math-test-marketplace' ); ?>" />
                            <p class="description">
                                <?php
                                $len = mb_strlen( $seo_title );
                                echo esc_html( sprintf(
                                    /* translators: %d: character count */
                                    __( '%d / 60 characters', 'math-test-marketplace' ),
                                    $len
                                ) );
                                ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mtm_meta_description"><?php esc_html_e( 'Meta Description', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <textarea id="mtm_meta_description"
                                      name="_mtm_meta_description"
                                      rows="3"
                                      class="large-text"
                                      placeholder="<?php esc_attr_e( '150–160 characters', 'math-test-marketplace' ); ?>"><?php echo esc_textarea( $meta_desc ); ?></textarea>
                            <p class="description">
                                <?php
                                $dlen = mb_strlen( $meta_desc );
                                echo esc_html( sprintf(
                                    __( '%d / 160 characters', 'math-test-marketplace' ),
                                    $dlen
                                ) );
                                ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mtm_canonical_slug_override"><?php esc_html_e( 'Canonical Slug Override', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="mtm_canonical_slug_override"
                                   name="_mtm_canonical_slug_override"
                                   value="<?php echo esc_attr( $canonical_override ); ?>"
                                   class="regular-text"
                                   placeholder="e.g. algebra-1/linear-equations-test" />
                            <p class="description">
                                <?php esc_html_e( 'Leave blank to use the auto-generated subject/slug canonical URL.', 'math-test-marketplace' ); ?>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render the Content Details meta box.
     *
     * @param WP_Post $post Current post.
     */
    public function render_content_details( WP_Post $post ): void {
        $short_desc   = get_post_meta( $post->ID, '_mtm_short_description', true );
        $intro        = get_post_meta( $post->ID, '_mtm_intro_content', true );
        $course_level = get_post_meta( $post->ID, '_mtm_course_level', true );
        ?>
        <div class="mtm-meta-box-inner">
            <table class="form-table mtm-form-table">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="mtm_short_description"><?php esc_html_e( 'Short Description', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <textarea id="mtm_short_description"
                                      name="_mtm_short_description"
                                      rows="3"
                                      class="large-text"
                                      placeholder="<?php esc_attr_e( '1–2 sentence summary shown in listing cards', 'math-test-marketplace' ); ?>"><?php echo esc_textarea( $short_desc ); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mtm_course_level"><?php esc_html_e( 'Course Level', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="mtm_course_level"
                                   name="_mtm_course_level"
                                   value="<?php echo esc_attr( $course_level ); ?>"
                                   class="regular-text"
                                   placeholder="e.g. Algebra 1 – Common Core" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mtm_intro_content"><?php esc_html_e( 'Intro Content', 'math-test-marketplace' ); ?></label>
                        </th>
                        <td>
                            <?php
                            wp_editor(
                                $intro,
                                'mtm_intro_content',
                                [
                                    'textarea_name' => '_mtm_intro_content',
                                    'media_buttons' => false,
                                    'textarea_rows' => 8,
                                    'tinymce'       => [
                                        'toolbar1' => 'bold,italic,underline,bullist,numlist,link,unlink,undo,redo',
                                    ],
                                ]
                            );
                            ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Save all meta fields on download post save.
     *
     * @param int     $post_id Post ID.
     * @param WP_Post $post    Post object.
     */
    public function save_meta_fields( int $post_id, WP_Post $post ): void {
        // Verify nonce.
        if ( ! isset( $_POST[ self::NONCE_FIELD ] )
            || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION )
        ) {
            return;
        }

        // Don't save on autosave or revision.
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
            return;
        }

        // Check capability.
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // ── Taxonomy assignments via select ───────────────────────────────────
        $taxonomy_fields = [
            '_mtm_subject_term_id'    => 'math_subject',
            '_mtm_unit_term_id'       => 'math_unit',
            '_mtm_difficulty_term_id' => 'math_difficulty',
        ];

        foreach ( $taxonomy_fields as $field => $taxonomy ) {
            if ( isset( $_POST[ $field ] ) ) {
                $term_id = absint( $_POST[ $field ] );
                if ( $term_id > 0 ) {
                    wp_set_post_terms( $post_id, [ $term_id ], $taxonomy );
                } else {
                    wp_set_post_terms( $post_id, [], $taxonomy );
                }
            }
        }

        // ── Simple text / number fields ───────────────────────────────────────
        $text_fields = [
            '_mtm_grade_range'               => 'sanitize_text_field',
            '_mtm_num_questions'             => 'absint',
            '_mtm_seo_title'                 => 'sanitize_text_field',
            '_mtm_meta_description'          => 'sanitize_textarea_field',
            '_mtm_canonical_slug_override'   => 'sanitize_text_field',
            '_mtm_short_description'         => 'sanitize_textarea_field',
            '_mtm_course_level'              => 'sanitize_text_field',
        ];

        foreach ( $text_fields as $meta_key => $sanitize_fn ) {
            if ( isset( $_POST[ $meta_key ] ) ) {
                $raw   = wp_unslash( $_POST[ $meta_key ] );
                $value = $sanitize_fn( $raw );
                update_post_meta( $post_id, $meta_key, $value );
            }
        }

        // ── Checkboxes ────────────────────────────────────────────────────────
        $checkbox_fields = [
            '_mtm_includes_answer_key',
            '_mtm_includes_worked_solutions',
        ];

        foreach ( $checkbox_fields as $meta_key ) {
            $value = isset( $_POST[ $meta_key ] ) ? '1' : '0';
            update_post_meta( $post_id, $meta_key, $value );
        }

        // ── Preview Questions (rich HTML) ─────────────────────────────────────
        if ( isset( $_POST['_mtm_preview_questions'] ) ) {
            $allowed_html = wp_kses_allowed_tags();
            // Add sub, sup, math for math notation.
            $allowed_html['sub']  = [];
            $allowed_html['sup']  = [];
            $allowed_html['math'] = [ 'xmlns' => true, 'display' => true ];
            $raw     = wp_unslash( $_POST['_mtm_preview_questions'] );
            $cleaned = wp_kses( $raw, $allowed_html );
            update_post_meta( $post_id, '_mtm_preview_questions', $cleaned );
        }

        // ── Intro Content (wp_editor) ─────────────────────────────────────────
        if ( isset( $_POST['_mtm_intro_content'] ) ) {
            $raw     = wp_unslash( $_POST['_mtm_intro_content'] );
            $cleaned = wp_kses_post( $raw );
            update_post_meta( $post_id, '_mtm_intro_content', $cleaned );
        }
    }
}
