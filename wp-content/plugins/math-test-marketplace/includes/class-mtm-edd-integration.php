<?php
/**
 * EDD integration hooks and helpers.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Integrates the Math Test Marketplace with Easy Digital Downloads.
 *
 * Note on Guest Checkout:
 *  EDD supports guest checkout natively. Ensure that in EDD → Settings → Misc,
 *  "Require Login" is unchecked to allow guest purchases.
 *
 * Note on File Security:
 *  EDD stores download files via token-based URLs that expire. For additional
 *  server-level protection, see the README for Nginx configuration.
 *
 * Note on EDD 3.x hook compatibility:
 *  In EDD 3.x, `edd_complete_purchase` fires with 1 argument (payment ID only).
 *  Payment data must be retrieved via edd_get_payment() / edd_get_order().
 *  The `edd_receipt_download_title` filter passes $item as an array (not int).
 *  The `edd_after_purchase_table` action fires for all gateways (Stripe included).
 */
class MTM_EDD_Integration {

	/**
	 * Register all hooks.
	 */
	public function register_hooks(): void {
		// Set default price to $0.99 when a new download is created.
		add_action( 'save_post_download', [ $this, 'set_default_price' ], 5, 3 );

		// Post-purchase hook — EDD 3.x fires with 1 argument (payment ID).
		add_action( 'edd_complete_purchase', [ $this, 'on_purchase_complete' ], 10, 1 );

		// Customize Add to Cart button text.
		// Correct filter name is `edd_add_to_cart_text` (not `edd_add_to_cart_item_label`).
		add_filter( 'edd_add_to_cart_text', [ $this, 'customize_cart_button_label' ], 10, 1 );

		// Render preview questions snippet after download content in EDD modal.
		add_action( 'edd_after_download_content', [ $this, 'render_preview_snippet' ], 10, 1 );

		// Customize the EDD success/confirmation page — fires for ALL gateways including Stripe.
		// `edd_payment_confirm_paypal` only fires for PayPal; use `edd_after_purchase_table` instead.
		add_action( 'edd_after_purchase_table', [ $this, 'customize_success_page' ], 10, 1 );

		// Add custom data to EDD receipt email.
		// In EDD 3.x the second argument is $item (array), not $download_id (int).
		add_filter( 'edd_receipt_download_title', [ $this, 'receipt_download_title' ], 10, 4 );
	}

	/**
	 * Set the default EDD price to $0.99 when a new download is saved
	 * and no price has been set yet.
	 *
	 * EDD stores the single price in `edd_price` post meta.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @param bool    $update  Whether this is an update.
	 */
	public function set_default_price( int $post_id, WP_Post $post, bool $update ): void {
		// Only act on new posts.
		if ( $update ) {
			return;
		}

		// Skip autosave and revisions.
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		// Only set if no price has been set yet.
		$existing_price = get_post_meta( $post_id, 'edd_price', true );
		if ( '' !== $existing_price ) {
			return;
		}

		$default_price = get_option( 'mtm_default_price', '0.99' );
		update_post_meta( $post_id, 'edd_price', $default_price );
	}

	/**
	 * Handle tasks after a purchase is completed.
	 *
	 * EDD 3.x fires `edd_complete_purchase` with only 1 argument (payment ID).
	 * Cart items must be retrieved from the payment object.
	 *
	 * @param int $payment_id EDD Payment ID.
	 */
	public function on_purchase_complete( int $payment_id ): void {
		// EDD 3.x: use edd_get_order() and edd_get_order_items().
		// EDD 2.x: edd_get_payment() returns an EDD_Payment object with cart_details.
		if ( function_exists( 'edd_get_order' ) ) {
			// EDD 3.x path.
			$order = edd_get_order( $payment_id );
			if ( ! $order ) {
				return;
			}
			$cart_items = edd_get_order_items( [ 'order_id' => $payment_id ] );
			foreach ( $cart_items as $item ) {
				$download_id = (int) $item->product_id;
				$this->record_purchase( $download_id );
			}
		} else {
			// EDD 2.x path.
			$payment = edd_get_payment( $payment_id );
			if ( ! $payment ) {
				return;
			}
			foreach ( (array) $payment->cart_details as $item ) {
				$download_id = (int) ( $item['id'] ?? 0 );
				$this->record_purchase( $download_id );
			}
		}
	}

	/**
	 * Record a purchase against a download post.
	 *
	 * @param int $download_id Download post ID.
	 */
	private function record_purchase( int $download_id ): void {
		if ( ! $download_id ) {
			return;
		}

		$purchase_count = (int) get_post_meta( $download_id, '_mtm_purchase_count', true );
		update_post_meta( $download_id, '_mtm_purchase_count', $purchase_count + 1 );
		update_post_meta( $download_id, '_mtm_last_purchased', current_time( 'mysql' ) );
	}

	/**
	 * Customize the EDD "Add to Cart" / "Buy Now" button text.
	 *
	 * Hooked to `edd_add_to_cart_text` — the correct EDD filter for button text.
	 * The download ID is not passed by this filter; a global check is used.
	 *
	 * @param string $text Current button text.
	 * @return string Modified button text.
	 */
	public function customize_cart_button_label( string $text ): string {
		$download_id = get_the_ID();

		if ( ! $download_id || 'download' !== get_post_type( $download_id ) ) {
			return $text;
		}

		$price = get_post_meta( $download_id, 'edd_price', true );

		if ( '' !== $price && '0.00' !== $price ) {
			return sprintf(
				/* translators: %s: formatted price */
				__( 'Buy Now – $%s', 'math-test-marketplace' ),
				number_format( (float) $price, 2 )
			);
		}

		return __( 'Buy Now', 'math-test-marketplace' );
	}

	/**
	 * Render a snippet of preview questions after download content in the EDD modal.
	 *
	 * @param int $download_id Download post ID.
	 */
	public function render_preview_snippet( int $download_id ): void {
		$preview = get_post_meta( $download_id, '_mtm_preview_questions', true );

		if ( empty( $preview ) ) {
			return;
		}

		$excerpt = wp_trim_words( wp_strip_all_tags( $preview ), 40, ' […]' );
		?>
		<div class="mtm-edd-preview-snippet">
			<h4><?php esc_html_e( 'Sample Questions Preview', 'math-test-marketplace' ); ?></h4>
			<p class="mtm-preview-excerpt"><?php echo esc_html( $excerpt ); ?></p>
			<a href="<?php echo esc_url( get_permalink( $download_id ) ); ?>" class="mtm-preview-link">
				<?php esc_html_e( 'View Full Preview', 'math-test-marketplace' ); ?>
			</a>
		</div>
		<?php
	}

	/**
	 * Render a thank-you message on the EDD purchase confirmation page.
	 *
	 * Hooked to `edd_after_purchase_table` which fires for ALL payment gateways
	 * including Stripe — unlike `edd_payment_confirm_paypal` which is PayPal-only.
	 *
	 * @param \EDD_Payment|\EDD\Orders\Order $payment Payment/Order object (EDD 2.x/3.x).
	 */
	public function customize_success_page( $payment ): void {
		?>
		<div class="mtm-success-message">
			<h3><?php esc_html_e( 'Thank You for Your Purchase!', 'math-test-marketplace' ); ?></h3>
			<p><?php esc_html_e( 'Your printable math test PDF is ready to download. Check your email for the receipt and download links.', 'math-test-marketplace' ); ?></p>
			<p><?php esc_html_e( 'Tip: Print at 100% scale for best results.', 'math-test-marketplace' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Customize the download title shown in EDD receipt emails.
	 *
	 * EDD 3.x passes $item as an array with key 'id' (not a bare int).
	 * Signature must accept a mixed second parameter to avoid PHP 8.3 TypeError.
	 *
	 * Filter signature: edd_receipt_download_title( $title, $item, $receipt_args, $payment )
	 *
	 * @param string     $title        Current title.
	 * @param array|int  $item         EDD 3.x: array with 'id'. EDD 2.x: int download ID.
	 * @param array      $receipt_args Receipt arguments.
	 * @param mixed      $payment      Payment object.
	 * @return string Modified title.
	 */
	public function receipt_download_title( string $title, $item, array $receipt_args, $payment ): string {
		// Support both EDD 2.x (int) and EDD 3.x (array).
		if ( is_array( $item ) ) {
			$download_id = (int) ( $item['id'] ?? 0 );
		} else {
			$download_id = (int) $item;
		}

		if ( ! $download_id ) {
			return $title;
		}

		$subject_terms = get_the_terms( $download_id, 'math_subject' );
		if ( $subject_terms && ! is_wp_error( $subject_terms ) ) {
			$title = $subject_terms[0]->name . ' – ' . $title;
		}

		return $title;
	}

	/**
	 * Get the EDD download files for a given download post.
	 *
	 * Returns an array of file objects with keys:
	 *  - index: int
	 *  - name: string
	 *  - file: string (URL)
	 *  - condition: string
	 *  - type: string
	 *
	 * @param int $post_id Download post ID.
	 * @return array<int,array<string,mixed>>
	 */
	public static function mtm_get_download_files( int $post_id ): array {
		$edd_files = get_post_meta( $post_id, 'edd_download_files', true );

		if ( ! is_array( $edd_files ) ) {
			$edd_files = [];
		}

		$includes_answer_key  = get_post_meta( $post_id, '_mtm_includes_answer_key', true );
		$includes_worked_sols = get_post_meta( $post_id, '_mtm_includes_worked_solutions', true );

		$result = [];
		$index  = 0;

		// Main test PDF (first file in EDD files array).
		if ( ! empty( $edd_files ) ) {
			$first_file = reset( $edd_files );
			$result[]   = [
				'index'     => $index++,
				'name'      => $first_file['name'] ?? __( 'Test PDF', 'math-test-marketplace' ),
				'file'      => $first_file['file'] ?? '',
				'condition' => 'all',
				'type'      => 'test_pdf',
			];
		}

		// Answer Key.
		if ( '1' === $includes_answer_key && count( $edd_files ) > 1 ) {
			$answer_file = array_values( $edd_files )[1] ?? null;
			if ( $answer_file ) {
				$result[] = [
					'index'     => $index++,
					'name'      => $answer_file['name'] ?? __( 'Answer Key', 'math-test-marketplace' ),
					'file'      => $answer_file['file'] ?? '',
					'condition' => 'all',
					'type'      => 'answer_key',
				];
			}
		}

		// Worked Solutions.
		if ( '1' === $includes_worked_sols && count( $edd_files ) > 2 ) {
			$solutions_file = array_values( $edd_files )[2] ?? null;
			if ( $solutions_file ) {
				$result[] = [
					'index'     => $index++,
					'name'      => $solutions_file['name'] ?? __( 'Worked Solutions', 'math-test-marketplace' ),
					'file'      => $solutions_file['file'] ?? '',
					'condition' => 'all',
					'type'      => 'worked_solutions',
				];
			}
		}

		return $result;
	}
}
