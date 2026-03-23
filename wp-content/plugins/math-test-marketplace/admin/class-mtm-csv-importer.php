<?php
/**
 * CSV bulk importer for math test downloads.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles CSV file uploads and imports them as EDD download posts.
 *
 * Supports both the admin upload form and direct file-path imports (WP-CLI).
 * Call process_import() from the admin UI or process_import_from_path() from CLI.
 *
 * Duplicate prevention: if a download with the same slug already exists it is
 * updated in-place. Deduplication key is always the slug column.
 *
 * CSV columns (header row, case-insensitive, order does not matter):
 *
 *  Required:
 *    title               – Post title
 *    slug                – URL slug (auto-derived from title if blank)
 *
 *  Taxonomy:
 *    subject             – math_subject term slug   (e.g. algebra-1). Created if missing.
 *    unit                – math_unit term slug      (e.g. unit-3). Created if missing.
 *    difficulty          – math_difficulty slug     (easy|medium|hard). Created if missing.
 *
 *  Meta:
 *    grade_range         – e.g. "Grades 8–10"
 *    course_level        – e.g. "Algebra 1 – Common Core"
 *    num_questions       – integer
 *    includes_answer_key – 1 or 0
 *    includes_worked_solutions – 1 or 0
 *    short_description   – plain text, shown on archive cards
 *    intro_content       – HTML, used as post_content
 *    preview_questions   – HTML, sample questions shown on product page
 *    seo_title           – overrides <title> tag (60 chars recommended)
 *    meta_description    – overrides meta description (160 chars recommended)
 *    price               – decimal, e.g. 0.99 (defaults to 0.99)
 *    tags                – pipe-separated tag names, e.g. "algebra|equations|printable"
 *
 *  File delivery (EDD download files):
 *    file_test_url           – URL to the main test PDF
 *    file_answer_key_url     – URL to the answer key PDF
 *    file_solutions_url      – URL to the worked solutions PDF
 *
 *  Publishing:
 *    status              – publish|draft|pending (defaults to publish)
 */
class MTM_CSV_Importer {

	/** Nonce action for import form. */
	private const NONCE_ACTION = 'mtm_csv_import';

	/** Canonical column headers (all lowercase). Extra columns in the CSV are silently ignored. */
	private const CSV_HEADERS = [
		'title',
		'slug',
		'subject',
		'unit',
		'difficulty',
		'grade_range',
		'course_level',
		'num_questions',
		'includes_answer_key',
		'includes_worked_solutions',
		'short_description',
		'intro_content',
		'preview_questions',
		'seo_title',
		'meta_description',
		'price',
		'tags',
		'file_test_url',
		'file_answer_key_url',
		'file_solutions_url',
		'status',
	];

	/**
	 * Register hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_mtm_sample_csv', [ $this, 'serve_sample_csv' ] );
	}

	// ── Public entry points ───────────────────────────────────────────────────

	/**
	 * Process an uploaded CSV import (admin UI entry point).
	 *
	 * @param array $options {
	 *   @type bool   $dry_run Skip DB writes; return what would happen. Default false.
	 *   @type string $status  Override post status for all rows. '' = use CSV column. Default ''.
	 * }
	 * @return array{created: int, updated: int, skipped: int, errors: string[], rows: array[]}
	 */
	public function process_import( array $options = [] ): array {
		$empty = [ 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => [], 'rows' => [] ];

		if ( ! isset( $_FILES['mtm_csv_file'] ) || UPLOAD_ERR_OK !== $_FILES['mtm_csv_file']['error'] ) {
			$empty['errors'][] = __( 'No file uploaded or upload error occurred.', 'math-test-marketplace' );
			return $empty;
		}

		$tmp_path = $_FILES['mtm_csv_file']['tmp_name'];

		if ( ! is_uploaded_file( $tmp_path ) ) {
			$empty['errors'][] = __( 'Invalid file upload.', 'math-test-marketplace' );
			return $empty;
		}

		// Validate MIME type.
		$finfo   = new finfo( FILEINFO_MIME_TYPE );
		$mime    = $finfo->file( $tmp_path );
		$allowed = [ 'text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel' ];

		if ( ! in_array( $mime, $allowed, true ) ) {
			$empty['errors'][] = __( 'File must be a CSV (text/plain or text/csv).', 'math-test-marketplace' );
			return $empty;
		}

		return $this->process_import_from_path( $tmp_path, $options );
	}

	/**
	 * Process a CSV import from a filesystem path.
	 *
	 * Used directly by WP-CLI (`wp mtm import <file>`). Can also call from tests.
	 *
	 * @param string   $file_path Absolute path to the CSV file.
	 * @param array    $options {
	 *   @type bool     $dry_run           Default false.
	 *   @type string   $status            Override post status ('publish'|'draft'|'pending'|''). Default ''.
	 *   @type callable $progress_callback Optional. Called after each row: fn(int $row, array $result).
	 * }
	 * @return array{created: int, updated: int, skipped: int, errors: string[], rows: array[]}
	 */
	public function process_import_from_path( string $file_path, array $options = [] ): array {
		$created  = 0;
		$updated  = 0;
		$skipped  = 0;
		$errors   = [];
		$rows     = [];
		$dry_run  = (bool) ( $options['dry_run'] ?? false );
		$status_override = sanitize_key( $options['status'] ?? '' );
		$progress_cb     = $options['progress_callback'] ?? null;

		$handle = fopen( $file_path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen
		if ( ! $handle ) {
			return [ 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => [ __( 'Could not open file.', 'math-test-marketplace' ) ], 'rows' => [] ];
		}

		// Read header row and strip UTF-8 BOM if present.
		$header = fgetcsv( $handle, 0, ',' );
		if ( ! $header ) {
			fclose( $handle );
			return [ 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => [ __( 'CSV file is empty.', 'math-test-marketplace' ) ], 'rows' => [] ];
		}

		$header    = array_map( 'trim', $header );
		$header[0] = ltrim( $header[0], "\xEF\xBB\xBF" ); // Strip UTF-8 BOM from first cell.
		$header    = array_map( 'strtolower', $header );

		if ( ! in_array( 'title', $header, true ) ) {
			fclose( $handle );
			return [ 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => [ __( 'CSV must have a "title" column.', 'math-test-marketplace' ) ], 'rows' => [] ];
		}

		$row_num = 1;

		while ( ( $raw_row = fgetcsv( $handle, 0, ',' ) ) !== false ) {
			$row_num++;

			// Skip completely blank rows.
			if ( $raw_row === [ null ] || implode( '', $raw_row ) === '' ) {
				continue;
			}

			// Pad short rows to header length; truncate long rows — don't abort on mismatch.
			$col_count  = count( $header );
			$row_values = array_slice( array_pad( $raw_row, $col_count, '' ), 0, $col_count );

			$data = array_combine( $header, $row_values );
			if ( ! $data ) {
				continue;
			}

			$result = $this->import_row( $data, $dry_run, $status_override );
			$rows[] = $result;

			if ( isset( $result['error'] ) ) {
				$errors[] = sprintf( 'Row %d (%s): %s', $row_num, $result['slug'] ?? '?', $result['error'] );
			} elseif ( 'created' === $result['action'] ) {
				$created++;
			} elseif ( 'updated' === $result['action'] ) {
				$updated++;
			} elseif ( 'skipped' === $result['action'] ) {
				$skipped++;
			}

			if ( is_callable( $progress_cb ) ) {
				( $progress_cb )( $row_num, $result );
			}

			// Periodically clear object cache to prevent memory growth on large imports.
			if ( 0 === $row_num % 50 ) {
				wp_cache_flush_runtime();
			}
		}

		fclose( $handle );

		return compact( 'created', 'updated', 'skipped', 'errors', 'rows' );
	}

	/**
	 * Import a single CSV data row as a download post.
	 *
	 * Public so WP-CLI and external callers can use it for streaming imports.
	 *
	 * @param array<string,string> $data          Row data keyed by column name (lowercase).
	 * @param bool                 $dry_run        If true, validates and returns result without writing.
	 * @param string               $status_override Forced post status; empty = use CSV 'status' column.
	 * @return array{action: string, post_id: int, title: string, slug: string, error?: string}
	 */
	public function import_row( array $data, bool $dry_run = false, string $status_override = '' ): array {
		// ── Sanitize inputs ───────────────────────────────────────────────────
		$title        = sanitize_text_field( $data['title'] ?? '' );
		$slug         = sanitize_title( $data['slug'] ?? '' );
		$subject_slug = sanitize_title( $data['subject'] ?? '' );
		$unit_slug    = sanitize_title( $data['unit'] ?? '' );
		$diff_slug    = sanitize_title( $data['difficulty'] ?? '' );
		$grade_range  = sanitize_text_field( $data['grade_range'] ?? '' );
		$course_level = sanitize_text_field( $data['course_level'] ?? '' );
		$num_qs       = absint( $data['num_questions'] ?? 0 );
		$answer_key   = ( '1' === trim( $data['includes_answer_key'] ?? '' ) ) ? '1' : '0';
		$worked_sols  = ( '1' === trim( $data['includes_worked_solutions'] ?? '' ) ) ? '1' : '0';
		$short_desc   = sanitize_textarea_field( $data['short_description'] ?? '' );
		$intro        = wp_kses_post( $data['intro_content'] ?? '' );
		$preview_qs   = wp_kses_post( $data['preview_questions'] ?? '' );
		$seo_title    = sanitize_text_field( $data['seo_title'] ?? '' );
		$meta_desc    = sanitize_textarea_field( $data['meta_description'] ?? '' );
		$price        = number_format( (float) ( $data['price'] !== '' ? $data['price'] : '0.99' ), 2, '.', '' );
		$tags_raw     = sanitize_text_field( $data['tags'] ?? '' );

		// File URL columns (optional — skip EDD file setup if blank).
		$file_test_url = esc_url_raw( trim( $data['file_test_url'] ?? '' ) );
		$file_ak_url   = esc_url_raw( trim( $data['file_answer_key_url'] ?? '' ) );
		$file_sol_url  = esc_url_raw( trim( $data['file_solutions_url'] ?? '' ) );

		// Post status: override > CSV column > publish.
		if ( '' !== $status_override ) {
			$post_status = $status_override;
		} else {
			$csv_status  = sanitize_key( $data['status'] ?? 'publish' );
			$post_status = in_array( $csv_status, [ 'publish', 'draft', 'pending', 'private' ], true )
				? $csv_status
				: 'publish';
		}

		if ( empty( $title ) ) {
			return [ 'action' => 'error', 'post_id' => 0, 'title' => '', 'slug' => $slug, 'error' => __( 'Title is required.', 'math-test-marketplace' ) ];
		}

		if ( empty( $slug ) ) {
			$slug = sanitize_title( $title );
		}

		// ── Duplicate check ───────────────────────────────────────────────────
		$existing  = get_page_by_path( $slug, OBJECT, 'download' );
		$is_update = (bool) $existing;
		$post_id   = $existing ? $existing->ID : 0;

		if ( $dry_run ) {
			return [
				'action'  => $is_update ? 'updated' : 'created',
				'post_id' => $post_id,
				'title'   => $title,
				'slug'    => $slug,
				'dry_run' => true,
			];
		}

		// ── Insert / Update post ──────────────────────────────────────────────
		$post_data = [
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $intro,
			'post_status'  => $post_status,
			'post_type'    => 'download',
		];

		if ( $is_update ) {
			$post_data['ID'] = $post_id;
			$result          = wp_update_post( $post_data, true );
		} else {
			$post_data['post_author'] = get_current_user_id() ?: 1;
			$result                   = wp_insert_post( $post_data, true );
		}

		if ( is_wp_error( $result ) ) {
			return [ 'action' => 'error', 'post_id' => 0, 'title' => $title, 'slug' => $slug, 'error' => $result->get_error_message() ];
		}

		$post_id = (int) $result;

		// ── EDD price ─────────────────────────────────────────────────────────
		update_post_meta( $post_id, 'edd_price', $price );

		// ── EDD download files ────────────────────────────────────────────────
		// Build file array from explicit URL columns when provided.
		// On update, only overwrite if at least one URL column is non-empty.
		$has_file_urls = ( '' !== $file_test_url || '' !== $file_ak_url || '' !== $file_sol_url );

		if ( ! $is_update || $has_file_urls ) {
			$edd_files = [];
			$idx       = 0;

			if ( '' !== $file_test_url ) {
				$edd_files[] = [
					'index'     => $idx++,
					'name'      => $title . ' – Test PDF',
					'file'      => $file_test_url,
					'condition' => 'all',
				];
			} elseif ( ! $is_update ) {
				// Placeholder for new posts without a URL.
				$edd_files[] = [
					'index'     => $idx++,
					'name'      => $title . ' – Test PDF',
					'file'      => '',
					'condition' => 'all',
				];
			}

			if ( '1' === $answer_key ) {
				$edd_files[] = [
					'index'     => $idx++,
					'name'      => $title . ' – Answer Key',
					'file'      => $file_ak_url,
					'condition' => 'all',
				];
			}

			if ( '1' === $worked_sols ) {
				$edd_files[] = [
					'index'     => $idx++,
					'name'      => $title . ' – Worked Solutions',
					'file'      => $file_sol_url,
					'condition' => 'all',
				];
			}

			if ( ! empty( $edd_files ) ) {
				update_post_meta( $post_id, 'edd_download_files', $edd_files );
			}
		}

		// ── MTM meta ──────────────────────────────────────────────────────────
		$meta_map = [
			'_mtm_short_description'         => $short_desc,
			'_mtm_preview_questions'          => $preview_qs,
			'_mtm_seo_title'                  => $seo_title,
			'_mtm_meta_description'           => $meta_desc,
			'_mtm_grade_range'                => $grade_range,
			'_mtm_course_level'               => $course_level,
			'_mtm_num_questions'              => $num_qs,
			'_mtm_includes_answer_key'        => $answer_key,
			'_mtm_includes_worked_solutions'  => $worked_sols,
			'_mtm_intro_content'              => $intro,
		];

		foreach ( $meta_map as $key => $value ) {
			update_post_meta( $post_id, $key, $value );
		}

		// ── Taxonomy assignments ──────────────────────────────────────────────
		$this->assign_term( $post_id, $subject_slug, 'math_subject' );
		$this->assign_term( $post_id, $unit_slug,    'math_unit' );
		$this->assign_term( $post_id, $diff_slug,    'math_difficulty' );

		// ── Tags ──────────────────────────────────────────────────────────────
		if ( '' !== $tags_raw ) {
			$tags = array_filter( array_map( 'trim', explode( '|', $tags_raw ) ) );
			if ( ! empty( $tags ) ) {
				wp_set_post_terms( $post_id, $tags, 'download_tag', false );
			}
		}

		return [
			'action'  => $is_update ? 'updated' : 'created',
			'post_id' => $post_id,
			'title'   => $title,
			'slug'    => $slug,
		];
	}

	// ── Admin helpers ─────────────────────────────────────────────────────────

	/**
	 * Serve a downloadable sample CSV file.
	 * Hooked to admin_post_mtm_sample_csv.
	 */
	public function serve_sample_csv(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'math-test-marketplace' ) );
		}

		if ( ! isset( $_GET['_wpnonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'mtm_sample_csv' )
		) {
			wp_die( esc_html__( 'Security check failed.', 'math-test-marketplace' ) );
		}

		$sample_file = MTM_PLUGIN_DIR . 'sample-data/sample-tests.csv';

		if ( ! file_exists( $sample_file ) ) {
			wp_die( esc_html__( 'Sample file not found.', 'math-test-marketplace' ) );
		}

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="sample-math-tests.csv"' );
		header( 'Cache-Control: no-cache, no-store, must-revalidate' );
		header( 'Content-Length: ' . filesize( $sample_file ) );

		readfile( $sample_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_readfile
		exit;
	}

	/**
	 * Verify nonce for the import form submission.
	 *
	 * @return bool
	 */
	public function verify_import_nonce(): bool {
		if ( ! isset( $_POST['_wpnonce'] ) ) {
			return false;
		}
		return (bool) wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ),
			self::NONCE_ACTION
		);
	}

	/**
	 * Get the nonce action string.
	 *
	 * @return string
	 */
	public function get_nonce_action(): string {
		return self::NONCE_ACTION;
	}

	/**
	 * Get canonical CSV column headers.
	 *
	 * @return string[]
	 */
	public function get_csv_headers(): array {
		return self::CSV_HEADERS;
	}

	// ── Private helpers ───────────────────────────────────────────────────────

	/**
	 * Assign a taxonomy term to a post, creating the term if it doesn't exist.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $slug     Term slug.
	 * @param string $taxonomy Taxonomy name.
	 */
	private function assign_term( int $post_id, string $slug, string $taxonomy ): void {
		if ( '' === $slug ) {
			return;
		}

		$term = get_term_by( 'slug', $slug, $taxonomy );

		if ( ! $term ) {
			$label    = ucwords( str_replace( '-', ' ', $slug ) );
			$inserted = wp_insert_term( $label, $taxonomy, [ 'slug' => $slug ] );
			if ( ! is_wp_error( $inserted ) ) {
				$term = get_term( $inserted['term_id'], $taxonomy );
			}
		}

		if ( $term && ! is_wp_error( $term ) ) {
			wp_set_post_terms( $post_id, [ $term->term_id ], $taxonomy );
		}
	}
}
