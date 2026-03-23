<?php
/**
 * Programmatic test generator for creating placeholder download posts.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Generates math test download posts for every combination of
 * subject × unit × difficulty.
 */
class MTM_Generator {

	/** Nonce action. */
	private const NONCE_ACTION = 'mtm_generate_tests';

	/** Unit range limit enforced in the admin UI form (not CLI). */
	private const UI_MAX_UNIT_RANGE = 20;

	/** Available subjects with their slug => label mapping. */
	public const SUBJECTS = [
		'algebra-1'   => 'Algebra 1',
		'geometry'    => 'Geometry',
		'precalculus' => 'Precalculus',
		'calculus'    => 'Calculus',
		'sat-math'    => 'SAT Math',
	];

	/** Available difficulty levels. */
	public const DIFFICULTIES = [
		'easy'   => 'Easy',
		'medium' => 'Medium',
		'hard'   => 'Hard',
	];

	/**
	 * Register hooks.
	 */
	public function register_hooks(): void {
		// No special hooks — page rendering handled by MTM_Admin.
	}

	/**
	 * Process the generator form submission.
	 * Called from the generator-page.php view or WP-CLI.
	 *
	 * @param array<string,mixed> $form_data POST data.
	 * @param array               $options {
	 *   @type bool   $dry_run      Return what would happen without writing to DB. Default false.
	 *   @type string $status       Post status for created posts. Default 'publish'.
	 *   @type bool   $force        Update existing posts instead of skipping. Default false.
	 *   @type bool   $enforce_limit Enforce the 20-unit UI limit. Default true.
	 * }
	 * @return array{created: int, updated: int, skipped: int, errors: string[]}
	 */
	public function process_generation( array $form_data, array $options = [] ): array {
		$created  = 0;
		$updated  = 0;
		$skipped  = 0;
		$errors   = [];

		$dry_run       = (bool) ( $options['dry_run'] ?? false );
		$status        = sanitize_key( $options['status'] ?? 'publish' );
		$force         = (bool) ( $options['force'] ?? false );
		$enforce_limit = (bool) ( $options['enforce_limit'] ?? true );

		if ( ! in_array( $status, [ 'publish', 'draft', 'pending', 'private' ], true ) ) {
			$status = 'publish';
		}

		// Parse form inputs.
		$selected_subjects     = (array) ( $form_data['mtm_subjects'] ?? [] );
		$selected_difficulties = (array) ( $form_data['mtm_difficulties'] ?? [] );
		$unit_from             = absint( $form_data['mtm_unit_from'] ?? 1 );
		$unit_to               = absint( $form_data['mtm_unit_to'] ?? 1 );

		// Validate.
		if ( empty( $selected_subjects ) ) {
			$errors[] = __( 'Please select at least one subject.', 'math-test-marketplace' );
			return compact( 'created', 'updated', 'skipped', 'errors' );
		}

		if ( empty( $selected_difficulties ) ) {
			$errors[] = __( 'Please select at least one difficulty.', 'math-test-marketplace' );
			return compact( 'created', 'updated', 'skipped', 'errors' );
		}

		if ( $unit_from < 1 ) {
			$unit_from = 1;
		}

		if ( $unit_to < $unit_from ) {
			$errors[] = __( '"From unit" must be less than or equal to "To unit".', 'math-test-marketplace' );
			return compact( 'created', 'updated', 'skipped', 'errors' );
		}

		if ( $enforce_limit && ( $unit_to - $unit_from ) >= self::UI_MAX_UNIT_RANGE ) {
			$errors[] = sprintf(
				/* translators: %d: maximum unit range */
				__( 'Maximum unit range is %d units at a time (admin UI). Use WP-CLI for larger ranges.', 'math-test-marketplace' ),
				self::UI_MAX_UNIT_RANGE
			);
			return compact( 'created', 'updated', 'skipped', 'errors' );
		}

		// Ensure taxonomy terms exist first.
		if ( ! $dry_run ) {
			$this->ensure_terms( $selected_subjects, $selected_difficulties, $unit_from, $unit_to );
		}

		// Loop all combinations.
		foreach ( $selected_subjects as $subject_slug ) {
			$subject_slug = sanitize_title( $subject_slug );
			if ( ! array_key_exists( $subject_slug, self::SUBJECTS ) ) {
				continue;
			}
			$subject_label = self::SUBJECTS[ $subject_slug ];

			for ( $unit_num = $unit_from; $unit_num <= $unit_to; $unit_num++ ) {
				foreach ( $selected_difficulties as $diff_slug ) {
					$diff_slug = sanitize_title( $diff_slug );
					if ( ! array_key_exists( $diff_slug, self::DIFFICULTIES ) ) {
						continue;
					}
					$diff_label = self::DIFFICULTIES[ $diff_slug ];

					$result = $this->create_test(
						$subject_slug,
						$subject_label,
						$unit_num,
						$diff_slug,
						$diff_label,
						$dry_run,
						$status,
						$force
					);

					if ( 'created' === $result ) {
						$created++;
					} elseif ( 'updated' === $result ) {
						$updated++;
					} elseif ( 'skipped' === $result ) {
						$skipped++;
					} elseif ( is_wp_error( $result ) ) {
						$errors[] = $result->get_error_message();
					}
				}
			}
		}

		return compact( 'created', 'updated', 'skipped', 'errors' );
	}

	/**
	 * Create or update a single generated test download post.
	 *
	 * @param string $subject_slug  Subject taxonomy slug.
	 * @param string $subject_label Subject readable name.
	 * @param int    $unit_num      Unit number.
	 * @param string $diff_slug     Difficulty taxonomy slug.
	 * @param string $diff_label    Difficulty readable name.
	 * @param bool   $dry_run       If true, return the projected action without writing.
	 * @param string $status        Post status for new posts.
	 * @param bool   $force         Update existing posts instead of skipping.
	 * @return string|WP_Error 'created', 'updated', 'skipped', or WP_Error.
	 */
	private function create_test(
		string $subject_slug,
		string $subject_label,
		int    $unit_num,
		string $diff_slug,
		string $diff_label,
		bool   $dry_run = false,
		string $status  = 'publish',
		bool   $force   = false
	): string|WP_Error {
		$post_slug = "{$subject_slug}-unit-{$unit_num}-{$diff_slug}-test";
		$existing  = get_page_by_path( $post_slug, OBJECT, 'download' );

		if ( $existing && ! $force ) {
			return 'skipped';
		}

		$is_update = (bool) $existing;
		$title     = "{$subject_label} Unit {$unit_num} – {$diff_label} Practice Test";
		$unit_slug = "unit-{$unit_num}";

		if ( $dry_run ) {
			return $is_update ? 'updated' : 'created';
		}

		$num_questions = match( $diff_slug ) {
			'easy'   => 15,
			'medium' => 20,
			'hard'   => 25,
			default  => 20,
		};

		$short_desc = sprintf(
			'A %s difficulty %s Unit %d practice test. Printable PDF with answer key.',
			strtolower( $diff_label ),
			$subject_label,
			$unit_num
		);

		$intro = sprintf(
			'<p>This %s Unit %d practice test is designed for %s level students. '
			. 'Download the printable PDF and begin practicing today. '
			. 'An answer key is included with every purchase.</p>',
			$subject_label,
			$unit_num,
			strtolower( $diff_label )
		);

		$preview = sprintf(
			'<div class="mtm-preview-questions">'
			. '<h3>Sample Questions – %s Unit %d (%s)</h3>'
			. '<ol class="mtm-question-list">'
			. '<li><p><strong>Question 1.</strong> [Sample question for %s Unit %d — purchase the full test to see all %d questions.]</p></li>'
			. '<li><p><strong>Question 2.</strong> [Sample question for %s Unit %d.]</p></li>'
			. '<li><p><strong>Question 3.</strong> [Sample question for %s Unit %d.]</p></li>'
			. '</ol>'
			. '<p class="mtm-preview-note"><em>Purchase to download the complete %d-question test PDF with answer key.</em></p>'
			. '</div>',
			esc_html( $subject_label ), $unit_num, esc_html( $diff_label ),
			esc_html( $subject_label ), $unit_num, $num_questions,
			esc_html( $subject_label ), $unit_num,
			esc_html( $subject_label ), $unit_num,
			$num_questions
		);

		$seo_title = "{$subject_label} Unit {$unit_num} {$diff_label} Test | Printable PDF";
		$meta_desc = "Download a {$diff_label} {$subject_label} Unit {$unit_num} practice test. {$num_questions} questions with answer key. Instant printable PDF – \$0.99.";

		$post_data = [
			'post_title'   => $title,
			'post_name'    => $post_slug,
			'post_content' => $intro,
			'post_status'  => $status,
			'post_type'    => 'download',
		];

		if ( $is_update ) {
			$post_data['ID'] = $existing->ID;
			$post_id         = wp_update_post( $post_data, true );
		} else {
			$post_data['post_author'] = get_current_user_id() ?: 1;
			$post_id                  = wp_insert_post( $post_data, true );
		}

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		// EDD price (always set; never overwrite manually-set price on force-update).
		if ( ! $is_update ) {
			update_post_meta( $post_id, 'edd_price', '0.99' );
		}

		// EDD files (placeholder — set once on creation).
		if ( ! $is_update ) {
			update_post_meta( $post_id, 'edd_download_files', [
				[ 'index' => 0, 'name' => $title . ' – Test PDF',   'file' => '', 'condition' => 'all' ],
				[ 'index' => 1, 'name' => $title . ' – Answer Key', 'file' => '', 'condition' => 'all' ],
			] );
		}

		// MTM meta.
		update_post_meta( $post_id, '_mtm_short_description',         $short_desc );
		update_post_meta( $post_id, '_mtm_preview_questions',         $preview );
		update_post_meta( $post_id, '_mtm_seo_title',                 $seo_title );
		update_post_meta( $post_id, '_mtm_meta_description',          $meta_desc );
		update_post_meta( $post_id, '_mtm_num_questions',             $num_questions );
		update_post_meta( $post_id, '_mtm_includes_answer_key',       '1' );
		update_post_meta( $post_id, '_mtm_includes_worked_solutions',  '0' );
		update_post_meta( $post_id, '_mtm_intro_content',             $intro );
		update_post_meta( $post_id, '_mtm_generated',                 '1' );

		// Taxonomy assignments.
		foreach ( [
			'math_subject'    => $subject_slug,
			'math_unit'       => $unit_slug,
			'math_difficulty' => $diff_slug,
		] as $taxonomy => $slug ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( $term ) {
				wp_set_post_terms( $post_id, [ $term->term_id ], $taxonomy );
			}
		}

		return $is_update ? 'updated' : 'created';
	}

	/**
	 * Ensure that all needed taxonomy terms exist before generating posts.
	 *
	 * @param string[] $subjects    Subject slugs.
	 * @param string[] $difficulties Difficulty slugs.
	 * @param int      $unit_from   Starting unit number.
	 * @param int      $unit_to     Ending unit number.
	 */
	private function ensure_terms( array $subjects, array $difficulties, int $unit_from, int $unit_to ): void {
		foreach ( $subjects as $slug ) {
			$slug  = sanitize_title( $slug );
			$label = self::SUBJECTS[ $slug ] ?? ucwords( str_replace( '-', ' ', $slug ) );
			if ( ! term_exists( $slug, 'math_subject' ) ) {
				wp_insert_term( $label, 'math_subject', [ 'slug' => $slug ] );
			}
		}

		for ( $n = $unit_from; $n <= $unit_to; $n++ ) {
			$slug = "unit-{$n}";
			if ( ! term_exists( $slug, 'math_unit' ) ) {
				wp_insert_term( "Unit {$n}", 'math_unit', [ 'slug' => $slug ] );
			}
		}

		foreach ( $difficulties as $slug ) {
			$slug  = sanitize_title( $slug );
			$label = self::DIFFICULTIES[ $slug ] ?? ucfirst( $slug );
			if ( ! term_exists( $slug, 'math_difficulty' ) ) {
				wp_insert_term( $label, 'math_difficulty', [ 'slug' => $slug ] );
			}
		}
	}

	/**
	 * Get the nonce action.
	 *
	 * @return string
	 */
	public function get_nonce_action(): string {
		return self::NONCE_ACTION;
	}
}

// ── WP-CLI commands ───────────────────────────────────────────────────────────

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/**
 * Generate math test placeholder posts from a subject × unit × difficulty matrix.
 *
 * ## OPTIONS
 *
 * [--subjects=<subjects>]
 * : Comma-separated subject slugs. Default: all subjects.
 *   Available: algebra-1, geometry, precalculus, calculus, sat-math
 *
 * [--unit-from=<number>]
 * : Starting unit number. Default: 1
 *
 * [--unit-to=<number>]
 * : Ending unit number. Default: 5. No upper limit from CLI.
 *
 * [--difficulties=<difficulties>]
 * : Comma-separated difficulty slugs. Default: easy,medium,hard
 *
 * [--status=<status>]
 * : Post status for created posts. Default: publish
 * : Options: publish, draft, pending
 *
 * [--force]
 * : Update existing posts instead of skipping them.
 *
 * [--dry-run]
 * : Preview what would be created/updated without writing to the database.
 *
 * ## EXAMPLES
 *
 *     # Generate Algebra 1 Units 1–5 at all difficulties
 *     wp mtm generate --subjects="algebra-1" --unit-from=1 --unit-to=5
 *
 *     # Dry-run: see what would be created for geometry
 *     wp mtm generate --subjects="geometry" --unit-from=1 --unit-to=8 --dry-run
 *
 *     # Create as drafts, force-update existing posts
 *     wp mtm generate --subjects="algebra-1,geometry" --unit-from=1 --unit-to=10 --status=draft --force
 *
 *     # Full catalog: all subjects, 10 units each, all difficulties (150 posts)
 *     wp mtm generate --unit-from=1 --unit-to=10
 *
 * @when after_wp_load
 */
class MTM_CLI_Generate {

	/**
	 * @param array<int,string>    $args
	 * @param array<string,string> $assoc_args
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		$all_subjects     = array_keys( MTM_Generator::SUBJECTS );
		$all_difficulties = array_keys( MTM_Generator::DIFFICULTIES );

		$subjects_input    = WP_CLI\Utils\get_flag_value( $assoc_args, 'subjects', implode( ',', $all_subjects ) );
		$unit_from         = (int) WP_CLI\Utils\get_flag_value( $assoc_args, 'unit-from', 1 );
		$unit_to           = (int) WP_CLI\Utils\get_flag_value( $assoc_args, 'unit-to', 5 );
		$difficulties_input = WP_CLI\Utils\get_flag_value( $assoc_args, 'difficulties', implode( ',', $all_difficulties ) );
		$status            = WP_CLI\Utils\get_flag_value( $assoc_args, 'status', 'publish' );
		$force             = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'force', false );
		$dry_run           = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );

		$subjects     = array_filter( array_map( 'trim', explode( ',', $subjects_input ) ) );
		$difficulties = array_filter( array_map( 'trim', explode( ',', $difficulties_input ) ) );

		$total = count( $subjects ) * ( $unit_to - $unit_from + 1 ) * count( $difficulties );

		if ( $dry_run ) {
			WP_CLI::log( WP_CLI::colorize( '%Y[DRY RUN]%n Would process up to ' . $total . ' combinations.' ) );
		} else {
			WP_CLI::log( sprintf( 'Generating up to %d test posts…', $total ) );
		}

		$progress  = WP_CLI\Utils\make_progress_bar( 'Progress', $total );
		$generator = new MTM_Generator();

		// We need per-combination progress — run the loop ourselves.
		$created = 0;
		$updated = 0;
		$skipped = 0;
		$errors  = [];

		foreach ( $subjects as $subject_slug ) {
			for ( $unit_num = $unit_from; $unit_num <= $unit_to; $unit_num++ ) {
				foreach ( $difficulties as $diff_slug ) {
					$result = $generator->process_generation(
						[
							'mtm_subjects'     => [ $subject_slug ],
							'mtm_difficulties' => [ $diff_slug ],
							'mtm_unit_from'    => $unit_num,
							'mtm_unit_to'      => $unit_num,
						],
						[
							'dry_run'        => $dry_run,
							'status'         => $status,
							'force'          => $force,
							'enforce_limit'  => false, // No unit cap from CLI.
						]
					);

					$created += $result['created'];
					$updated += $result['updated'];
					$skipped += $result['skipped'];
					$errors   = array_merge( $errors, $result['errors'] );

					$progress->tick();
				}
			}
		}

		$progress->finish();

		$label = $dry_run ? '[DRY RUN] Would have' : 'Done!';
		WP_CLI::success( sprintf(
			'%s Created: %d | Updated: %d | Skipped (existing): %d | Errors: %d',
			$label,
			$created,
			$updated,
			$skipped,
			count( $errors )
		) );

		foreach ( $errors as $error ) {
			WP_CLI::warning( $error );
		}

		if ( ! $dry_run ) {
			flush_rewrite_rules( false );
			WP_CLI::log( 'Rewrite rules flushed.' );
		}
	}
}

/**
 * Import math test download posts from a CSV file.
 *
 * Reads the CSV from a server-side file path. Supports creating new posts and
 * updating existing posts by slug. Run `wp mtm import --help` for column docs.
 *
 * ## OPTIONS
 *
 * <file>
 * : Path to the CSV file. Can be absolute or relative to the WordPress root.
 *
 * [--status=<status>]
 * : Override post status for all rows in this import.
 * : If not set, the CSV 'status' column is used (defaults to publish).
 * : Options: publish, draft, pending
 *
 * [--dry-run]
 * : Preview what would be created/updated without writing to the database.
 *
 * [--format=<format>]
 * : Output format for the results table. Default: table
 * : Options: table, json, csv, count
 *
 * ## CSV COLUMNS
 *
 * Required:   title, slug (auto-derived from title if blank)
 * Taxonomy:   subject, unit, difficulty  (terms created if missing)
 * Meta:       grade_range, course_level, num_questions, includes_answer_key,
 *             includes_worked_solutions, short_description, intro_content,
 *             preview_questions, seo_title, meta_description, price, tags
 * Files:      file_test_url, file_answer_key_url, file_solutions_url
 * Publishing: status (publish|draft|pending)
 *
 * ## EXAMPLES
 *
 *     # Import from a file on the server
 *     wp mtm import /var/www/html/math-tests.csv
 *
 *     # Dry-run first — preview what would happen
 *     wp mtm import /var/www/html/math-tests.csv --dry-run
 *
 *     # Import as drafts regardless of CSV status column
 *     wp mtm import /var/www/html/math-tests.csv --status=draft
 *
 *     # Import and output results as JSON
 *     wp mtm import /var/www/html/math-tests.csv --format=json
 *
 * @when after_wp_load
 */
class MTM_CLI_Import {

	/**
	 * @param array<int,string>    $args
	 * @param array<string,string> $assoc_args
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		if ( empty( $args[0] ) ) {
			WP_CLI::error( 'Please provide a path to a CSV file. Usage: wp mtm import <file>' );
		}

		$file_path = $args[0];

		// Resolve relative paths from ABSPATH.
		if ( ! path_is_absolute( $file_path ) ) {
			$file_path = ABSPATH . $file_path;
		}

		if ( ! file_exists( $file_path ) ) {
			WP_CLI::error( "File not found: {$file_path}" );
		}

		if ( ! is_readable( $file_path ) ) {
			WP_CLI::error( "File is not readable: {$file_path}" );
		}

		$status  = WP_CLI\Utils\get_flag_value( $assoc_args, 'status', '' );
		$dry_run = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$format  = WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' );

		if ( $dry_run ) {
			WP_CLI::log( WP_CLI::colorize( '%Y[DRY RUN]%n No posts will be created or modified.' ) );
		}

		// Count rows for the progress bar (subtract 1 for header).
		$total_rows = max( 0, $this->count_csv_rows( $file_path ) - 1 );
		WP_CLI::log( sprintf( 'Found %d data row(s) in %s', $total_rows, basename( $file_path ) ) );

		$progress = WP_CLI\Utils\make_progress_bar( 'Importing', $total_rows );
		$table_rows = [];

		$importer = new MTM_CSV_Importer();

		$result = $importer->process_import_from_path(
			$file_path,
			[
				'dry_run'           => $dry_run,
				'status'            => $status,
				'progress_callback' => function ( int $row_num, array $row_result ) use ( $progress, &$table_rows ): void {
					$progress->tick();
					$table_rows[] = [
						'Row'    => $row_num,
						'Title'  => mb_strimwidth( $row_result['title'] ?? '', 0, 40, '…' ),
						'Slug'   => $row_result['slug'] ?? '',
						'Action' => strtoupper( $row_result['action'] ?? 'error' ),
						'Note'   => $row_result['error'] ?? ( isset( $row_result['dry_run'] ) ? '(dry run)' : '' ),
					];
				},
			]
		);

		$progress->finish();

		// Summary line.
		$label = $dry_run ? '[DRY RUN] Would have' : 'Import complete.';
		WP_CLI::success( sprintf(
			'%s Created: %d | Updated: %d | Skipped: %d | Errors: %d',
			$label,
			$result['created'],
			$result['updated'],
			$result['skipped'],
			count( $result['errors'] )
		) );

		// Per-row errors as warnings.
		foreach ( $result['errors'] as $error ) {
			WP_CLI::warning( $error );
		}

		// Output results table.
		if ( ! empty( $table_rows ) && 'count' !== $format ) {
			WP_CLI\Utils\format_items( $format, $table_rows, [ 'Row', 'Action', 'Title', 'Slug', 'Note' ] );
		}

		if ( ! $dry_run && $result['created'] > 0 ) {
			flush_rewrite_rules( false );
			WP_CLI::log( 'Rewrite rules flushed.' );
		}
	}

	/**
	 * Count the number of rows in a CSV file (including the header row).
	 *
	 * @param string $path File path.
	 * @return int
	 */
	private function count_csv_rows( string $path ): int {
		$count  = 0;
		$handle = fopen( $path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen
		if ( ! $handle ) {
			return 0;
		}
		while ( fgetcsv( $handle, 0, ',' ) !== false ) {
			$count++;
		}
		fclose( $handle );
		return $count;
	}
}

/**
 * Install sample seed data (6 pre-built download posts).
 *
 * ## EXAMPLES
 *
 *     wp mtm seed
 *
 * @when after_wp_load
 */
class MTM_CLI_Seed {

	/**
	 * @param array<int,string>    $args
	 * @param array<string,string> $assoc_args
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		if ( ! class_exists( 'MTM_Seed_Data' ) ) {
			WP_CLI::error( 'MTM_Seed_Data class not found. Is the plugin active?' );
		}

		WP_CLI::log( 'Installing sample seed data…' );
		$result = MTM_Seed_Data::install();

		$created = count( array_filter( $result, fn( $r ) => 'created' === ( $r['action'] ?? '' ) ) );
		$skipped = count( array_filter( $result, fn( $r ) => 'skipped' === ( $r['action'] ?? '' ) ) );

		WP_CLI::success( sprintf( 'Seed data installed. Created: %d | Skipped (existing): %d', $created, $skipped ) );
		flush_rewrite_rules( false );
		WP_CLI::log( 'Rewrite rules flushed.' );
	}
}

// Register all WP-CLI commands under the `wp mtm` namespace.
WP_CLI::add_command( 'mtm generate', 'MTM_CLI_Generate' );
WP_CLI::add_command( 'mtm import',   'MTM_CLI_Import' );
WP_CLI::add_command( 'mtm seed',     'MTM_CLI_Seed' );
