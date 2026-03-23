<?php
/**
 * Admin view: CSV Import page.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'math-test-marketplace' ) );
}

/** @var MTM_CSV_Importer $importer */
$importer = MTM_Loader::instance()->csv_importer;

$result = null;

// Handle form submission.
if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['mtm_do_import'] ) ) {
	if ( ! $importer->verify_import_nonce() ) {
		wp_die( esc_html__( 'Security check failed. Please try again.', 'math-test-marketplace' ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'math-test-marketplace' ) );
	}

	$status_override = isset( $_POST['mtm_status_override'] )
		? sanitize_key( wp_unslash( $_POST['mtm_status_override'] ) )
		: '';
	$dry_run = ! empty( $_POST['mtm_dry_run'] );

	$result = $importer->process_import( [
		'dry_run' => $dry_run,
		'status'  => $status_override,
	] );
}

$nonce_action = $importer->get_nonce_action();
$sample_url   = wp_nonce_url(
	admin_url( 'admin-post.php?action=mtm_sample_csv' ),
	'mtm_sample_csv'
);
?>
<div class="wrap mtm-admin-wrap">
	<h1><?php esc_html_e( 'Import Math Tests via CSV', 'math-test-marketplace' ); ?></h1>

	<?php if ( null !== $result ) : ?>
		<?php
		$dry_label    = ! empty( $_POST['mtm_dry_run'] ) ? ' (' . esc_html__( 'DRY RUN — nothing was saved', 'math-test-marketplace' ) . ')' : '';
		$has_errors   = ! empty( $result['errors'] );
		$notice_class = $has_errors ? 'notice-warning' : 'notice-success';
		?>
		<div class="notice <?php echo esc_attr( $notice_class ); ?> is-dismissible">
			<p>
				<?php
				echo esc_html( sprintf(
					/* translators: %1$d: created, %2$d: updated, %3$d: skipped */
					__( 'Import complete: %1$d created, %2$d updated, %3$d skipped.', 'math-test-marketplace' ),
					$result['created'],
					$result['updated'],
					$result['skipped']
				) . $dry_label );
				?>
			</p>
			<?php if ( $has_errors ) : ?>
				<p><strong><?php esc_html_e( 'Row errors:', 'math-test-marketplace' ); ?></strong></p>
				<ul style="list-style:disc;margin-left:1.5em;">
					<?php foreach ( $result['errors'] as $error ) : ?>
						<li><?php echo esc_html( $error ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<?php if ( ! empty( $result['rows'] ) ) : ?>
			<!-- Per-row results table -->
			<div class="postbox" style="margin-top:16px;">
				<div class="postbox-header">
					<h2 class="hndle"><?php esc_html_e( 'Row-by-Row Results', 'math-test-marketplace' ); ?></h2>
				</div>
				<div class="inside" style="padding:0;">
					<div style="max-height:400px;overflow-y:auto;">
						<table class="widefat striped" style="border:0;">
							<thead>
								<tr>
									<th style="width:50px;"><?php esc_html_e( '#', 'math-test-marketplace' ); ?></th>
									<th><?php esc_html_e( 'Title', 'math-test-marketplace' ); ?></th>
									<th><?php esc_html_e( 'Slug', 'math-test-marketplace' ); ?></th>
									<th style="width:90px;"><?php esc_html_e( 'Action', 'math-test-marketplace' ); ?></th>
									<th><?php esc_html_e( 'Note', 'math-test-marketplace' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $result['rows'] as $i => $row ) :
									$action      = $row['action'] ?? 'error';
									$badge_colors = [
										'created' => '#0a7e07',
										'updated' => '#0073aa',
										'skipped' => '#666',
										'error'   => '#b32d2e',
									];
									$badge_color = $badge_colors[ $action ] ?? '#666';
								?>
									<tr>
										<td><?php echo esc_html( $i + 1 ); ?></td>
										<td><?php echo esc_html( $row['title'] ?? '—' ); ?></td>
										<td><code><?php echo esc_html( $row['slug'] ?? '—' ); ?></code></td>
										<td>
											<span style="display:inline-block;padding:2px 8px;border-radius:3px;background:<?php echo esc_attr( $badge_color ); ?>;color:#fff;font-size:11px;font-weight:600;text-transform:uppercase;">
												<?php echo esc_html( $action ); ?>
											</span>
										</td>
										<td style="color:#999;font-size:12px;">
											<?php
											$note = '';
											if ( ! empty( $row['error'] ) ) {
												$note = $row['error'];
											} elseif ( ! empty( $row['dry_run'] ) ) {
												$note = __( 'dry run', 'math-test-marketplace' );
											} elseif ( 'created' === $action || 'updated' === $action ) {
												$edit_link = get_edit_post_link( $row['post_id'] ?? 0 );
												if ( $edit_link ) {
													$note = '<a href="' . esc_url( $edit_link ) . '" target="_blank">'
														. esc_html__( 'Edit post', 'math-test-marketplace' ) . '</a>';
												}
											}
											echo wp_kses( $note, [ 'a' => [ 'href' => [], 'target' => [] ] ] );
											?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<div class="mtm-two-col-layout" style="display:flex;gap:20px;align-items:flex-start;margin-top:16px;">

		<!-- ── Upload Form ───────────────────────────────────────────────────── -->
		<div class="mtm-col-main" style="flex:1;min-width:0;">
			<div class="postbox">
				<div class="postbox-header">
					<h2 class="hndle"><?php esc_html_e( 'Upload CSV File', 'math-test-marketplace' ); ?></h2>
				</div>
				<div class="inside">
					<form method="post"
					      action=""
					      enctype="multipart/form-data"
					      id="mtm-import-form">
						<?php wp_nonce_field( $nonce_action ); ?>
						<input type="hidden" name="mtm_do_import" value="1" />

						<table class="form-table">
							<tbody>
								<tr>
									<th scope="row">
										<label for="mtm_csv_file">
											<?php esc_html_e( 'CSV File', 'math-test-marketplace' ); ?>
										</label>
									</th>
									<td>
										<input type="file"
										       id="mtm_csv_file"
										       name="mtm_csv_file"
										       accept=".csv,text/csv,text/plain"
										       required />
										<p class="description">
											<?php esc_html_e( 'Upload a .csv file. UTF-8 encoding recommended. Columns documented on the right.', 'math-test-marketplace' ); ?>
										</p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="mtm_status_override">
											<?php esc_html_e( 'Status Override', 'math-test-marketplace' ); ?>
										</label>
									</th>
									<td>
										<select id="mtm_status_override" name="mtm_status_override">
											<option value=""><?php esc_html_e( 'Use "status" column from CSV (default)', 'math-test-marketplace' ); ?></option>
											<option value="publish"><?php esc_html_e( 'Force Publish all rows', 'math-test-marketplace' ); ?></option>
											<option value="draft"><?php esc_html_e( 'Force Draft all rows', 'math-test-marketplace' ); ?></option>
											<option value="pending"><?php esc_html_e( 'Force Pending all rows', 'math-test-marketplace' ); ?></option>
										</select>
										<p class="description">
											<?php esc_html_e( 'Override the post status for every row in this import. Useful when doing initial bulk loads.', 'math-test-marketplace' ); ?>
										</p>
									</td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Dry Run', 'math-test-marketplace' ); ?></th>
									<td>
										<label>
											<input type="checkbox" name="mtm_dry_run" value="1" />
											<?php esc_html_e( 'Preview only — do not create or update any posts', 'math-test-marketplace' ); ?>
										</label>
										<p class="description">
											<?php esc_html_e( 'Useful for validating a large CSV before committing. Results table will show what would happen.', 'math-test-marketplace' ); ?>
										</p>
									</td>
								</tr>
							</tbody>
						</table>

						<p class="submit">
							<button type="submit"
							        class="button button-primary button-large"
							        id="mtm-import-submit">
								<span class="dashicons dashicons-upload" style="margin-top:3px;"></span>
								<?php esc_html_e( 'Import Tests', 'math-test-marketplace' ); ?>
							</button>
							<a href="<?php echo esc_url( $sample_url ); ?>"
							   class="button button-secondary"
							   style="margin-left:10px;">
								<span class="dashicons dashicons-download" style="margin-top:3px;"></span>
								<?php esc_html_e( 'Download Sample CSV', 'math-test-marketplace' ); ?>
							</a>
						</p>
					</form>

					<hr style="margin:20px 0 16px;">
					<h3 style="margin-top:0;"><?php esc_html_e( 'WP-CLI Alternative', 'math-test-marketplace' ); ?></h3>
					<p><?php esc_html_e( 'For hundreds of rows, importing via WP-CLI is faster and supports progress tracking:', 'math-test-marketplace' ); ?></p>
					<pre style="background:#f0f0f0;padding:10px;border-radius:4px;overflow-x:auto;font-size:12px;"># Dry-run first
wp mtm import /path/to/tests.csv --dry-run

# Import as drafts
wp mtm import /path/to/tests.csv --status=draft

# Import and publish immediately
wp mtm import /path/to/tests.csv --status=publish

# Output results as JSON
wp mtm import /path/to/tests.csv --format=json</pre>
				</div>
			</div>
		</div>

		<!-- ── Column Documentation ──────────────────────────────────────────── -->
		<div class="mtm-col-side" style="width:420px;flex-shrink:0;">
			<div class="postbox">
				<div class="postbox-header">
					<h2 class="hndle"><?php esc_html_e( 'CSV Column Reference', 'math-test-marketplace' ); ?></h2>
				</div>
				<div class="inside" style="padding:12px;">
					<p style="margin-top:0;color:#555;"><?php esc_html_e( 'Header row required. Column order does not matter. Extra columns are ignored. Missing optional columns default to blank/0.', 'math-test-marketplace' ); ?></p>

					<h4 style="margin:12px 0 6px;"><?php esc_html_e( 'Required', 'math-test-marketplace' ); ?></h4>
					<table class="widefat" style="font-size:12px;">
						<tr><td><code>title</code></td><td><?php esc_html_e( 'Post title', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>slug</code></td><td><?php esc_html_e( 'URL slug. If blank, auto-derived from title. Deduplication key — used for update-by-slug.', 'math-test-marketplace' ); ?></td></tr>
					</table>

					<h4 style="margin:12px 0 6px;"><?php esc_html_e( 'Taxonomy', 'math-test-marketplace' ); ?></h4>
					<table class="widefat" style="font-size:12px;">
						<tr><td><code>subject</code></td><td><?php esc_html_e( 'Term slug, e.g. algebra-1. Created if missing.', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>unit</code></td><td><?php esc_html_e( 'Term slug, e.g. unit-3. Created if missing.', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>difficulty</code></td><td><?php esc_html_e( 'easy | medium | hard. Created if missing.', 'math-test-marketplace' ); ?></td></tr>
					</table>

					<h4 style="margin:12px 0 6px;"><?php esc_html_e( 'Content & Meta', 'math-test-marketplace' ); ?></h4>
					<table class="widefat" style="font-size:12px;">
						<tr><td><code>grade_range</code></td><td><?php esc_html_e( 'e.g. Grades 8–10', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>course_level</code></td><td><?php esc_html_e( 'e.g. Algebra 1 – Common Core', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>num_questions</code></td><td><?php esc_html_e( 'Integer', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>includes_answer_key</code></td><td><?php esc_html_e( '1 or 0', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>includes_worked_solutions</code></td><td><?php esc_html_e( '1 or 0', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>short_description</code></td><td><?php esc_html_e( 'Plain text. Shown on archive cards.', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>intro_content</code></td><td><?php esc_html_e( 'HTML. Main post content.', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>preview_questions</code></td><td><?php esc_html_e( 'HTML. Sample questions shown on product page.', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>seo_title</code></td><td><?php esc_html_e( 'Overrides &lt;title&gt; tag. ≤60 chars.', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>meta_description</code></td><td><?php esc_html_e( 'Overrides meta description. ≤160 chars.', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>price</code></td><td><?php esc_html_e( 'Decimal, e.g. 0.99. Defaults to 0.99.', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>tags</code></td><td><?php esc_html_e( 'Pipe-separated, e.g. algebra|printable', 'math-test-marketplace' ); ?></td></tr>
					</table>

					<h4 style="margin:12px 0 6px;"><?php esc_html_e( 'File Delivery (EDD)', 'math-test-marketplace' ); ?></h4>
					<table class="widefat" style="font-size:12px;">
						<tr><td><code>file_test_url</code></td><td><?php esc_html_e( 'Full URL to test PDF', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>file_answer_key_url</code></td><td><?php esc_html_e( 'Full URL to answer key PDF', 'math-test-marketplace' ); ?></td></tr>
						<tr><td><code>file_solutions_url</code></td><td><?php esc_html_e( 'Full URL to worked solutions PDF', 'math-test-marketplace' ); ?></td></tr>
					</table>
					<p style="font-size:11px;color:#666;margin:6px 0 0;"><?php esc_html_e( 'File URL columns update EDD download files. On updates, only overwritten when at least one URL column is non-empty.', 'math-test-marketplace' ); ?></p>

					<h4 style="margin:12px 0 6px;"><?php esc_html_e( 'Publishing', 'math-test-marketplace' ); ?></h4>
					<table class="widefat" style="font-size:12px;">
						<tr><td><code>status</code></td><td><?php esc_html_e( 'publish | draft | pending. Defaults to publish. Overridden by the Status Override field above.', 'math-test-marketplace' ); ?></td></tr>
					</table>

					<h4 style="margin:12px 0 6px;"><?php esc_html_e( 'Update-by-slug behaviour', 'math-test-marketplace' ); ?></h4>
					<p style="font-size:12px;color:#555;margin:0;"><?php esc_html_e( 'If a download with the same slug already exists, all columns (title, meta, taxonomy, files, price) are overwritten. Use this to bulk-update SEO fields, prices, or content without creating duplicates.', 'math-test-marketplace' ); ?></p>
				</div>
			</div>
		</div>
	</div>
</div>
