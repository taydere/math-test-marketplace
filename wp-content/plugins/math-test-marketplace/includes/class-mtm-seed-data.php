<?php
/**
 * Seed data installer for demo content.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates sample EDD download posts with full meta, taxonomy terms,
 * and preview questions to demonstrate the marketplace.
 */
class MTM_Seed_Data {

    /**
     * Install all seed data.
     * Called on plugin activation or via admin button.
     *
     * @return array{created: int, skipped: int} Summary counts.
     */
    public static function install(): array {
        self::ensure_taxonomy_terms();

        $tests   = self::get_test_definitions();
        $created = 0;
        $skipped = 0;

        foreach ( $tests as $test ) {
            $existing = get_page_by_path( $test['slug'], OBJECT, 'download' );
            if ( $existing ) {
                $skipped++;
                continue;
            }

            $post_id = self::insert_test( $test );
            if ( $post_id && ! is_wp_error( $post_id ) ) {
                $created++;
            }
        }

        update_option( 'mtm_seed_data_installed', '1' );

        return compact( 'created', 'skipped' );
    }

    /**
     * Ensure all required taxonomy terms exist.
     */
    private static function ensure_taxonomy_terms(): void {
        $subjects = [
            'algebra-1'   => 'Algebra 1',
            'geometry'    => 'Geometry',
            'precalculus' => 'Precalculus',
            'calculus'    => 'Calculus',
            'sat-math'    => 'SAT Math',
        ];

        foreach ( $subjects as $slug => $name ) {
            if ( ! term_exists( $slug, 'math_subject' ) ) {
                wp_insert_term( $name, 'math_subject', [ 'slug' => $slug ] );
            }
        }

        $units = [
            'unit-1' => 'Unit 1',
            'unit-2' => 'Unit 2',
            'unit-3' => 'Unit 3',
        ];

        foreach ( $units as $slug => $name ) {
            if ( ! term_exists( $slug, 'math_unit' ) ) {
                wp_insert_term( $name, 'math_unit', [ 'slug' => $slug ] );
            }
        }

        $difficulties = [
            'easy'   => 'Easy',
            'medium' => 'Medium',
            'hard'   => 'Hard',
        ];

        foreach ( $difficulties as $slug => $name ) {
            if ( ! term_exists( $slug, 'math_difficulty' ) ) {
                wp_insert_term( $name, 'math_difficulty', [ 'slug' => $slug ] );
            }
        }
    }

    /**
     * Get all test definitions for seed data.
     *
     * @return array<int,array<string,mixed>>
     */
    private static function get_test_definitions(): array {
        return [
            // ── 1. Algebra 1 Unit 1 ──────────────────────────────────────────
            [
                'title'       => 'Algebra 1 Unit 1 – Linear Equations Test',
                'slug'        => 'algebra-1-unit-1-linear-equations-test',
                'content'     => '<p>This comprehensive Algebra 1 test covers the fundamentals of linear equations, including solving one-step, two-step, and multi-step equations, equations with variables on both sides, and real-world word problems.</p>',
                'subject'     => 'algebra-1',
                'unit'        => 'unit-1',
                'difficulty'  => 'medium',
                'grade_range' => 'Grades 8–9',
                'course_level'=> 'Algebra 1 – Common Core',
                'num_questions' => 25,
                'answer_key'  => '1',
                'worked_sols' => '1',
                'short_desc'  => 'A 25-question printable test covering linear equation fundamentals for Algebra 1, including multi-step equations and word problems.',
                'seo_title'   => 'Algebra 1 Linear Equations Test – Unit 1 | Printable PDF with Answer Key',
                'meta_desc'   => 'Download a printable Algebra 1 Unit 1 linear equations test (25 questions). Includes answer key and worked solutions. $0.99 instant download.',
                'preview_qs'  => self::preview_algebra1_unit1(),
                'price'       => '0.99',
            ],
            // ── 2. Algebra 1 Unit 2 ──────────────────────────────────────────
            [
                'title'       => 'Algebra 1 Unit 2 – Inequalities Test',
                'slug'        => 'algebra-1-unit-2-inequalities-test',
                'content'     => '<p>This test covers solving and graphing linear inequalities, compound inequalities, and absolute value inequalities. Ideal for Algebra 1 students in grades 8–9.</p>',
                'subject'     => 'algebra-1',
                'unit'        => 'unit-2',
                'difficulty'  => 'medium',
                'grade_range' => 'Grades 8–9',
                'course_level'=> 'Algebra 1 – Common Core',
                'num_questions' => 20,
                'answer_key'  => '1',
                'worked_sols' => '0',
                'short_desc'  => 'A 20-question Algebra 1 test on solving and graphing linear and compound inequalities with an included answer key.',
                'seo_title'   => 'Algebra 1 Inequalities Test – Unit 2 | Printable PDF',
                'meta_desc'   => 'Printable Algebra 1 Unit 2 inequalities test. 20 questions covering linear, compound, and absolute value inequalities. Answer key included. $0.99.',
                'preview_qs'  => self::preview_algebra1_unit2(),
                'price'       => '0.99',
            ],
            // ── 3. Geometry Unit 3 ───────────────────────────────────────────
            [
                'title'       => 'Geometry Unit 3 – Triangle Congruence & Properties Test',
                'slug'        => 'geometry-unit-3-triangles-test',
                'content'     => '<p>This Geometry test covers triangle congruence postulates (SSS, SAS, ASA, AAS), properties of isosceles triangles, and triangle inequality theorem. Includes proof-based questions.</p>',
                'subject'     => 'geometry',
                'unit'        => 'unit-3',
                'difficulty'  => 'medium',
                'grade_range' => 'Grades 9–10',
                'course_level'=> 'Geometry – Common Core',
                'num_questions' => 22,
                'answer_key'  => '1',
                'worked_sols' => '1',
                'short_desc'  => 'Geometry test on triangle congruence (SSS, SAS, ASA, AAS) and triangle properties. 22 questions with answer key and worked solutions.',
                'seo_title'   => 'Geometry Triangles Test – Unit 3 | Triangle Congruence Printable PDF',
                'meta_desc'   => 'Download a Geometry Unit 3 triangle congruence test. 22 questions covering SSS, SAS, ASA, AAS, and triangle properties. Answer key included. $0.99.',
                'preview_qs'  => self::preview_geometry_unit3(),
                'price'       => '0.99',
            ],
            // ── 4. Precalculus Unit 2 ────────────────────────────────────────
            [
                'title'       => 'Precalculus Unit 2 – Functions & Transformations Test',
                'slug'        => 'precalculus-unit-2-functions-test',
                'content'     => '<p>This Precalculus test covers function notation, domain and range, function composition, inverse functions, and graph transformations (shifts, reflections, stretches).</p>',
                'subject'     => 'precalculus',
                'unit'        => 'unit-2',
                'difficulty'  => 'hard',
                'grade_range' => 'Grades 10–12',
                'course_level'=> 'Precalculus / Functions',
                'num_questions' => 28,
                'answer_key'  => '1',
                'worked_sols' => '1',
                'short_desc'  => 'A 28-question Precalculus test on functions, composition, inverse functions, and graph transformations with full worked solutions.',
                'seo_title'   => 'Precalculus Functions Test – Unit 2 | Printable PDF with Worked Solutions',
                'meta_desc'   => 'Download a Precalculus Unit 2 functions test. 28 questions on function notation, composition, inverses, and transformations. Worked solutions included. $0.99.',
                'preview_qs'  => self::preview_precalc_unit2(),
                'price'       => '0.99',
            ],
            // ── 5. Calculus Derivatives ──────────────────────────────────────
            [
                'title'       => 'Calculus – Derivatives Practice Exam',
                'slug'        => 'calculus-derivatives-practice-exam',
                'content'     => '<p>This Calculus practice exam covers differentiation rules including the power rule, product rule, quotient rule, chain rule, and implicit differentiation. Suitable for AP Calculus AB/BC students.</p>',
                'subject'     => 'calculus',
                'unit'        => 'unit-2',
                'difficulty'  => 'hard',
                'grade_range' => 'Grades 11–12 / College',
                'course_level'=> 'AP Calculus AB/BC',
                'num_questions' => 30,
                'answer_key'  => '1',
                'worked_sols' => '1',
                'short_desc'  => 'A 30-question Calculus derivatives practice exam covering power, product, quotient, and chain rules plus implicit differentiation.',
                'seo_title'   => 'Calculus Derivatives Practice Exam | Printable PDF – AP Calculus',
                'meta_desc'   => 'Download a Calculus derivatives practice exam. 30 questions covering all differentiation rules. Full worked solutions included. Perfect for AP Calculus. $0.99.',
                'preview_qs'  => self::preview_calculus_derivatives(),
                'price'       => '0.99',
            ],
            // ── 6. SAT Math No Calculator ────────────────────────────────────
            [
                'title'       => 'SAT Math – No Calculator Practice Test 1',
                'slug'        => 'sat-math-no-calculator-practice-test-1',
                'content'     => '<p>This SAT Math practice test mirrors the official SAT no-calculator section format. 20 questions covering algebra, problem solving, and data analysis in the SAT style.</p>',
                'subject'     => 'sat-math',
                'unit'        => 'unit-1',
                'difficulty'  => 'hard',
                'grade_range' => 'Grades 10–12',
                'course_level'=> 'SAT Prep',
                'num_questions' => 20,
                'answer_key'  => '1',
                'worked_sols' => '1',
                'short_desc'  => 'Full SAT Math no-calculator section practice test (20 questions) in official SAT format with complete worked solutions.',
                'seo_title'   => 'SAT Math No Calculator Practice Test 1 | Printable PDF with Solutions',
                'meta_desc'   => 'Printable SAT Math no-calculator practice test. 20 questions in official SAT format with answer key and full worked solutions. $0.99 instant download.',
                'preview_qs'  => self::preview_sat_math(),
                'price'       => '0.99',
            ],
        ];
    }

    /**
     * Insert a single test download post with all meta.
     *
     * @param array<string,mixed> $test Test definition array.
     * @return int|WP_Error Post ID on success, WP_Error on failure.
     */
    private static function insert_test( array $test ): int|WP_Error {
        $post_data = [
            'post_title'   => $test['title'],
            'post_name'    => $test['slug'],
            'post_content' => $test['content'],
            'post_status'  => 'publish',
            'post_type'    => 'download',
            'post_author'  => 1,
        ];

        $post_id = wp_insert_post( $post_data, true );

        if ( is_wp_error( $post_id ) ) {
            return $post_id;
        }

        // ── EDD price and files ───────────────────────────────────────────────
        update_post_meta( $post_id, 'edd_price', $test['price'] );

        // Placeholder EDD files (real files would be uploaded).
        $edd_files = [
            [
                'index'     => 0,
                'name'      => $test['title'] . ' – Test PDF',
                'file'      => home_url( '/wp-content/uploads/math-tests/' . $test['slug'] . '.pdf' ),
                'condition' => 'all',
            ],
        ];

        if ( '1' === $test['answer_key'] ) {
            $edd_files[] = [
                'index'     => 1,
                'name'      => $test['title'] . ' – Answer Key',
                'file'      => home_url( '/wp-content/uploads/math-tests/' . $test['slug'] . '-answer-key.pdf' ),
                'condition' => 'all',
            ];
        }

        if ( '1' === $test['worked_sols'] ) {
            $edd_files[] = [
                'index'     => 2,
                'name'      => $test['title'] . ' – Worked Solutions',
                'file'      => home_url( '/wp-content/uploads/math-tests/' . $test['slug'] . '-solutions.pdf' ),
                'condition' => 'all',
            ];
        }

        update_post_meta( $post_id, 'edd_download_files', $edd_files );

        // ── MTM meta fields ───────────────────────────────────────────────────
        update_post_meta( $post_id, '_mtm_short_description',          $test['short_desc'] );
        update_post_meta( $post_id, '_mtm_preview_questions',          $test['preview_qs'] );
        update_post_meta( $post_id, '_mtm_seo_title',                  $test['seo_title'] );
        update_post_meta( $post_id, '_mtm_meta_description',           $test['meta_desc'] );
        update_post_meta( $post_id, '_mtm_grade_range',                $test['grade_range'] );
        update_post_meta( $post_id, '_mtm_course_level',               $test['course_level'] );
        update_post_meta( $post_id, '_mtm_num_questions',              $test['num_questions'] );
        update_post_meta( $post_id, '_mtm_includes_answer_key',        $test['answer_key'] );
        update_post_meta( $post_id, '_mtm_includes_worked_solutions',  $test['worked_sols'] );
        update_post_meta( $post_id, '_mtm_intro_content',              $test['content'] );

        // ── Taxonomy assignments ──────────────────────────────────────────────
        $subject_term = get_term_by( 'slug', $test['subject'], 'math_subject' );
        if ( $subject_term ) {
            wp_set_post_terms( $post_id, [ $subject_term->term_id ], 'math_subject' );
        }

        $unit_term = get_term_by( 'slug', $test['unit'], 'math_unit' );
        if ( $unit_term ) {
            wp_set_post_terms( $post_id, [ $unit_term->term_id ], 'math_unit' );
        }

        $diff_term = get_term_by( 'slug', $test['difficulty'], 'math_difficulty' );
        if ( $diff_term ) {
            wp_set_post_terms( $post_id, [ $diff_term->term_id ], 'math_difficulty' );
        }

        return $post_id;
    }

    // ══════════════════════════════════════════════════════════════════════════
    // Preview question HTML generators
    // ══════════════════════════════════════════════════════════════════════════

    private static function preview_algebra1_unit1(): string {
        return '<div class="mtm-preview-questions">
<h3>Sample Questions – Algebra 1 Unit 1: Linear Equations</h3>
<ol class="mtm-question-list">
  <li>
    <p><strong>Question 1.</strong> Solve for <em>x</em>:</p>
    <p>3<em>x</em> + 7 = 22</p>
    <p><em>(Show all work)</em></p>
  </li>
  <li>
    <p><strong>Question 2.</strong> Solve for <em>y</em>:</p>
    <p>2(<em>y</em> − 4) + 5 = 3<em>y</em> − 1</p>
  </li>
  <li>
    <p><strong>Question 3.</strong> A rental car costs $25 per day plus a $15 flat fee. Write and solve a linear equation to find how many days, <em>d</em>, you can rent the car if your total budget is $115.</p>
  </li>
</ol>
<p class="mtm-preview-note"><em>This test contains 25 questions total. Purchase to download the complete test with answer key and worked solutions.</em></p>
</div>';
    }

    private static function preview_algebra1_unit2(): string {
        return '<div class="mtm-preview-questions">
<h3>Sample Questions – Algebra 1 Unit 2: Inequalities</h3>
<ol class="mtm-question-list">
  <li>
    <p><strong>Question 1.</strong> Solve and graph the inequality:</p>
    <p>4<em>x</em> − 3 &gt; 9</p>
  </li>
  <li>
    <p><strong>Question 2.</strong> Solve the compound inequality and write the solution in interval notation:</p>
    <p>−2 ≤ 3<em>x</em> + 1 &lt; 10</p>
  </li>
  <li>
    <p><strong>Question 3.</strong> Solve the absolute value inequality:</p>
    <p>|2<em>x</em> − 5| ≤ 7</p>
  </li>
</ol>
<p class="mtm-preview-note"><em>This test contains 20 questions total. Purchase to download the complete printable PDF.</em></p>
</div>';
    }

    private static function preview_geometry_unit3(): string {
        return '<div class="mtm-preview-questions">
<h3>Sample Questions – Geometry Unit 3: Triangle Congruence</h3>
<ol class="mtm-question-list">
  <li>
    <p><strong>Question 1.</strong> In triangle ABC, AB = 5, BC = 7, and AC = 9. In triangle DEF, DE = 5, EF = 7, and DF = 9. Which congruence postulate proves △ABC ≅ △DEF? Circle your answer:</p>
    <p>SSS &nbsp;&nbsp; SAS &nbsp;&nbsp; ASA &nbsp;&nbsp; AAS &nbsp;&nbsp; HL</p>
  </li>
  <li>
    <p><strong>Question 2.</strong> Given that △PQR is isosceles with PQ = PR. If the vertex angle P = 40°, find the measure of each base angle.</p>
  </li>
  <li>
    <p><strong>Question 3. (Proof)</strong> Given: AB ∥ CD and AB = CD. Prove: △ABE ≅ △CDE, where E is the intersection of AC and BD.</p>
  </li>
</ol>
<p class="mtm-preview-note"><em>This test contains 22 questions total. Purchase to download the complete test with answer key.</em></p>
</div>';
    }

    private static function preview_precalc_unit2(): string {
        return '<div class="mtm-preview-questions">
<h3>Sample Questions – Precalculus Unit 2: Functions</h3>
<ol class="mtm-question-list">
  <li>
    <p><strong>Question 1.</strong> Let f(<em>x</em>) = 2<em>x</em><sup>2</sup> − 3 and g(<em>x</em>) = <em>x</em> + 1. Find (f ∘ g)(<em>x</em>) and simplify.</p>
  </li>
  <li>
    <p><strong>Question 2.</strong> Find the inverse of f(<em>x</em>) = (3<em>x</em> − 2) / 5. Verify that f(f<sup>−1</sup>(<em>x</em>)) = <em>x</em>.</p>
  </li>
  <li>
    <p><strong>Question 3.</strong> Describe the transformations applied to f(<em>x</em>) = <em>x</em><sup>2</sup> to obtain g(<em>x</em>) = −2(<em>x</em> + 3)<sup>2</sup> + 1. Then sketch both curves.</p>
  </li>
</ol>
<p class="mtm-preview-note"><em>This test contains 28 questions total. Purchase to download the complete test with full worked solutions.</em></p>
</div>';
    }

    private static function preview_calculus_derivatives(): string {
        return '<div class="mtm-preview-questions">
<h3>Sample Questions – Calculus: Derivatives Practice Exam</h3>
<ol class="mtm-question-list">
  <li>
    <p><strong>Question 1.</strong> Differentiate using the chain rule:</p>
    <p>f(<em>x</em>) = (3<em>x</em><sup>2</sup> + 2)<sup>5</sup></p>
  </li>
  <li>
    <p><strong>Question 2.</strong> Find <em>dy</em>/<em>dx</em> using implicit differentiation:</p>
    <p><em>x</em><sup>2</sup> + <em>y</em><sup>2</sup> = 25</p>
  </li>
  <li>
    <p><strong>Question 3.</strong> Find all values of <em>x</em> where f(<em>x</em>) = 2<em>x</em><sup>3</sup> − 9<em>x</em><sup>2</sup> + 12<em>x</em> − 4 has a local maximum or local minimum. Classify each critical point.</p>
  </li>
</ol>
<p class="mtm-preview-note"><em>This exam contains 30 questions total. Full worked solutions included. Purchase to download the complete PDF.</em></p>
</div>';
    }

    private static function preview_sat_math(): string {
        return '<div class="mtm-preview-questions">
<h3>Sample Questions – SAT Math No Calculator Section</h3>
<ol class="mtm-question-list">
  <li>
    <p><strong>Question 1.</strong> <em>(Multiple Choice)</em></p>
    <p>If 3<em>a</em> − 2<em>b</em> = 14 and <em>a</em> + <em>b</em> = 7, what is the value of <em>a</em>?</p>
    <p>(A) 2 &nbsp;&nbsp; (B) 4 &nbsp;&nbsp; (C) 5 &nbsp;&nbsp; (D) 7</p>
  </li>
  <li>
    <p><strong>Question 2.</strong> <em>(Grid-In)</em></p>
    <p>If f(<em>x</em>) = <em>x</em><sup>2</sup> − 4 and f(<em>k</em>) = 12, what is one possible value of <em>k</em>?</p>
  </li>
  <li>
    <p><strong>Question 3.</strong> <em>(Multiple Choice)</em></p>
    <p>A line passes through the points (2, 3) and (6, 11). Which of the following is the equation of this line?</p>
    <p>(A) y = 2x − 1 &nbsp;&nbsp; (B) y = 2x + 1 &nbsp;&nbsp; (C) y = x + 1 &nbsp;&nbsp; (D) y = 3x − 3</p>
  </li>
</ol>
<p class="mtm-preview-note"><em>This practice test mirrors the official SAT format with 20 questions. Full worked solutions included. $0.99 instant download.</em></p>
</div>';
    }
}
