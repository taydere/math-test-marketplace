<?php
/**
 * Taxonomy registration, custom rewrite rules, and archive query filtering.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers math_subject, math_unit, math_difficulty taxonomies on the
 * EDD `download` CPT and handles SEO-friendly URL rewrites.
 *
 * Archive filter bars (unit/difficulty dropdowns) are made functional via
 * `pre_get_posts` — without this hook the GET params are ignored by WordPress.
 */
class MTM_Taxonomies {

	/**
	 * Register all hooks.
	 */
	public function register_hooks(): void {
		add_action( 'init', [ $this, 'register_taxonomies' ], 5 );
		add_action( 'init', [ $this, 'add_rewrite_rules' ], 20 );

		// Flush rewrite rules when subject terms change.
		add_action( 'created_math_subject', [ $this, 'flush_rules_on_term_change' ] );
		add_action( 'edited_math_subject',  [ $this, 'flush_rules_on_term_change' ] );
		add_action( 'deleted_math_subject', [ $this, 'flush_rules_on_term_change' ] );

		// Custom permalink for downloads under a subject.
		add_filter( 'post_type_link', [ $this, 'download_permalink' ], 10, 2 );

		// Apply GET filter params (?unit=, ?difficulty=, ?subject=) to the main query
		// on taxonomy archive pages and the download post type archive.
		add_action( 'pre_get_posts', [ $this, 'apply_archive_filters' ] );
	}

	/**
	 * Register all three math taxonomies on the `download` CPT.
	 */
	public function register_taxonomies(): void {
		// math_subject ─ top-level subject (Algebra 1, Geometry, etc.)
		register_taxonomy(
			'math_subject',
			'download',
			[
				'label'              => __( 'Subject', 'math-test-marketplace' ),
				'labels'             => $this->build_labels( 'Subject', 'Subjects' ),
				'public'             => true,
				'publicly_queryable' => true,
				'hierarchical'       => false,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_nav_menus'  => true,
				'show_tagcloud'      => false,
				'show_in_rest'       => true,
				'rest_base'          => 'math-subjects',
				'query_var'          => 'math_subject',
				'rewrite'            => [
					'slug'         => '',   // No prefix – archive lives at /algebra-1/
					'with_front'   => false,
					'hierarchical' => false,
				],
				'capabilities'       => [
					'manage_terms' => 'manage_options',
					'edit_terms'   => 'manage_options',
					'delete_terms' => 'manage_options',
					'assign_terms' => 'edit_posts',
				],
			]
		);

		// math_unit ─ unit within a subject (Unit 1, Unit 2, etc.)
		register_taxonomy(
			'math_unit',
			'download',
			[
				'label'              => __( 'Unit', 'math-test-marketplace' ),
				'labels'             => $this->build_labels( 'Unit', 'Units' ),
				'public'             => true,
				'publicly_queryable' => true,
				'hierarchical'       => false,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_nav_menus'  => true,
				'show_tagcloud'      => false,
				'show_in_rest'       => true,
				'rest_base'          => 'math-units',
				'query_var'          => 'math_unit',
				'rewrite'            => [
					'slug'       => 'unit',
					'with_front' => false,
				],
				'capabilities'       => [
					'manage_terms' => 'manage_options',
					'edit_terms'   => 'manage_options',
					'delete_terms' => 'manage_options',
					'assign_terms' => 'edit_posts',
				],
			]
		);

		// math_difficulty ─ difficulty level (Easy, Medium, Hard)
		register_taxonomy(
			'math_difficulty',
			'download',
			[
				'label'              => __( 'Difficulty', 'math-test-marketplace' ),
				'labels'             => $this->build_labels( 'Difficulty', 'Difficulties' ),
				'public'             => true,
				'publicly_queryable' => true,
				'hierarchical'       => false,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_nav_menus'  => true,
				'show_tagcloud'      => false,
				'show_in_rest'       => true,
				'rest_base'          => 'math-difficulties',
				'query_var'          => 'math_difficulty',
				'rewrite'            => [
					'slug'       => 'difficulty',
					'with_front' => false,
				],
				'capabilities'       => [
					'manage_terms' => 'manage_options',
					'edit_terms'   => 'manage_options',
					'delete_terms' => 'manage_options',
					'assign_terms' => 'edit_posts',
				],
			]
		);
	}

	/**
	 * Build a full labels array for a taxonomy.
	 *
	 * @param string $singular Singular label.
	 * @param string $plural   Plural label.
	 * @return array<string,string>
	 */
	private function build_labels( string $singular, string $plural ): array {
		return [
			'name'                       => $plural,
			'singular_name'              => $singular,
			'search_items'               => "Search {$plural}",
			'popular_items'              => "Popular {$plural}",
			'all_items'                  => "All {$plural}",
			'parent_item'                => null,
			'parent_item_colon'          => null,
			'edit_item'                  => "Edit {$singular}",
			'view_item'                  => "View {$singular}",
			'update_item'                => "Update {$singular}",
			'add_new_item'               => "Add New {$singular}",
			'new_item_name'              => "New {$singular} Name",
			'separate_items_with_commas' => "Separate {$plural} with commas",
			'add_or_remove_items'        => "Add or remove {$plural}",
			'choose_from_most_used'      => "Choose from the most used {$plural}",
			'not_found'                  => "No {$plural} found.",
			'no_terms'                   => "No {$plural}",
			'menu_name'                  => $plural,
			'items_list_navigation'      => "{$plural} list navigation",
			'items_list'                 => "{$plural} list",
			'back_to_items'              => "← Back to {$plural}",
		];
	}

	/**
	 * Dynamically generate rewrite rules for subject/download slugs.
	 *
	 * Pattern: ^([subject-slug])/([download-slug])/?$
	 * Maps to: index.php?download=$matches[2]
	 *
	 * Called on init at priority 20 (after taxonomies are registered).
	 */
	public function add_rewrite_rules(): void {
		$terms = get_terms( [
			'taxonomy'   => 'math_subject',
			'hide_empty' => false,
			'fields'     => 'slugs',
		] );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return;
		}

		// Build a pipe-separated alternation of subject slugs.
		$subject_pattern = implode( '|', array_map( 'preg_quote', (array) $terms ) );

		// Rule: /algebra-1/linear-equations-test/ → download post
		add_rewrite_rule(
			'^(' . $subject_pattern . ')/([a-z0-9-]+)/?$',
			'index.php?download=$matches[2]',
			'top'
		);

		// Rule: /algebra-1/ → subject taxonomy archive
		add_rewrite_rule(
			'^(' . $subject_pattern . ')/?$',
			'index.php?math_subject=$matches[1]',
			'top'
		);
	}

	/**
	 * Flush rewrite rules when a math_subject term is created, edited, or deleted.
	 */
	public function flush_rules_on_term_change(): void {
		update_option( 'mtm_flush_rewrite_rules', '1' );
		flush_rewrite_rules( false );
	}

	/**
	 * Filter the permalink for `download` post type posts.
	 *
	 * If the download has a math_subject term, return:
	 *   home_url( '/' . subject_slug . '/' . post_slug . '/' )
	 *
	 * @param string  $url  Original URL.
	 * @param WP_Post $post Post object.
	 * @return string Modified URL.
	 */
	public function download_permalink( string $url, WP_Post $post ): string {
		if ( 'download' !== $post->post_type ) {
			return $url;
		}

		$terms = get_the_terms( $post->ID, 'math_subject' );

		if ( ! $terms || is_wp_error( $terms ) ) {
			return $url;
		}

		$subject = reset( $terms );

		return trailingslashit( home_url( '/' . $subject->slug . '/' . $post->post_name ) );
	}

	/**
	 * Apply GET filter parameters to the main archive query.
	 *
	 * This makes the filter bar dropdowns functional. Without this hook,
	 * ?unit=unit-1&difficulty=medium GET params are completely ignored by
	 * WordPress's main WP_Query and the page shows all posts regardless.
	 *
	 * Fires on:
	 *  - math_subject taxonomy archives (subject hub pages)
	 *  - math_unit taxonomy archives
	 *  - math_difficulty taxonomy archives
	 *  - download post type archive (/downloads/)
	 *
	 * @param WP_Query $query The main WordPress query.
	 */
	public function apply_archive_filters( WP_Query $query ): void {
		// Only modify the main query on the front end.
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		// Only act on our archive pages.
		$is_our_archive = $query->is_tax( 'math_subject' )
			|| $query->is_tax( 'math_unit' )
			|| $query->is_tax( 'math_difficulty' )
			|| $query->is_post_type_archive( 'download' );

		if ( ! $is_our_archive ) {
			return;
		}

		$tax_query = $query->get( 'tax_query' ) ?: [];

		// Filter by unit slug (?unit=unit-1).
		$unit_slug = isset( $_GET['unit'] ) ? sanitize_title( wp_unslash( $_GET['unit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $unit_slug ) {
			$tax_query[] = [
				'taxonomy' => 'math_unit',
				'field'    => 'slug',
				'terms'    => $unit_slug,
			];
		}

		// Filter by difficulty slug (?difficulty=medium).
		$difficulty_slug = isset( $_GET['difficulty'] ) ? sanitize_title( wp_unslash( $_GET['difficulty'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $difficulty_slug ) {
			$tax_query[] = [
				'taxonomy' => 'math_difficulty',
				'field'    => 'slug',
				'terms'    => $difficulty_slug,
			];
		}

		// Filter by subject slug (?subject=algebra-1) on the download archive.
		if ( $query->is_post_type_archive( 'download' ) ) {
			$subject_slug = isset( $_GET['subject'] ) ? sanitize_title( wp_unslash( $_GET['subject'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( '' !== $subject_slug ) {
				$tax_query[] = [
					'taxonomy' => 'math_subject',
					'field'    => 'slug',
					'terms'    => $subject_slug,
				];
			}
		}

		if ( ! empty( $tax_query ) ) {
			if ( count( $tax_query ) > 1 ) {
				$tax_query['relation'] = 'AND';
			}
			$query->set( 'tax_query', $tax_query );
		}

		// Sort order (?orderby=price|title|date).
		$allowed_orderby = [ 'date', 'title', 'menu_order' ];
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $orderby, $allowed_orderby, true ) ) {
			$query->set( 'orderby', $orderby );
			$query->set( 'order', 'date' === $orderby ? 'DESC' : 'ASC' );
		}
	}
}
