<?php
/**
 * SEO meta tags, Open Graph, JSON-LD, and canonical URLs.
 *
 * @package Math_Test_Marketplace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Outputs SEO-critical head elements for download posts and taxonomy archives.
 */
class MTM_SEO {

    /**
     * Register all hooks.
     */
    public function register_hooks(): void {
        // High priority so we output before theme head content.
        add_action( 'wp_head', [ $this, 'output_seo_tags' ], 1 );

        // Remove WordPress default title tag if we are overriding.
        add_filter( 'pre_get_document_title', [ $this, 'filter_document_title' ], 20 );
    }

    /**
     * Output all SEO tags in wp_head.
     */
    public function output_seo_tags(): void {
        if ( is_singular( 'download' ) ) {
            $this->output_download_seo();
        } elseif ( is_tax( 'math_subject' ) ) {
            $this->output_taxonomy_seo( get_queried_object(), 'subject' );
        } elseif ( is_tax( 'math_unit' ) ) {
            $this->output_taxonomy_seo( get_queried_object(), 'unit' );
        } elseif ( is_tax( 'math_difficulty' ) ) {
            $this->output_taxonomy_seo( get_queried_object(), 'difficulty' );
        } elseif ( is_post_type_archive( 'download' ) ) {
            $this->output_archive_seo();
        }
    }

    /**
     * Override the WordPress document title for download posts.
     *
     * @param string $title Current title.
     * @return string Modified title.
     */
    public function filter_document_title( string $title ): string {
        if ( is_singular( 'download' ) ) {
            $post      = get_queried_object();
            $seo_title = get_post_meta( $post->ID, '_mtm_seo_title', true );
            if ( ! empty( $seo_title ) ) {
                // Return raw string — WordPress applies escaping when rendering the <title> tag.
                // Calling esc_html() here would double-encode HTML entities in the browser tab.
                return $seo_title;
            }
            // Build a default SEO title if none set.
            $subject_terms = get_the_terms( $post->ID, 'math_subject' );
            $subject_name  = ( $subject_terms && ! is_wp_error( $subject_terms ) )
                ? $subject_terms[0]->name
                : '';
            $site_name = get_bloginfo( 'name' );
            if ( $subject_name ) {
                return $post->post_title . ' | ' . $subject_name . ' | ' . $site_name;
            }
            return $post->post_title . ' | ' . $site_name;
        }

        if ( is_tax( 'math_subject' ) ) {
            $term = get_queried_object();
            return $term->name . ' Math Tests & Worksheets | ' . get_bloginfo( 'name' );
        }

        return $title;
    }

    /**
     * Output all head SEO tags for a single download post.
     */
    private function output_download_seo(): void {
        $post            = get_queried_object();
        $post_id         = $post->ID;
        $seo_title       = get_post_meta( $post_id, '_mtm_seo_title', true );
        $meta_desc       = get_post_meta( $post_id, '_mtm_meta_description', true );
        $canonical_over  = get_post_meta( $post_id, '_mtm_canonical_slug_override', true );
        $short_desc      = get_post_meta( $post_id, '_mtm_short_description', true );

        // Resolve display title.
        $display_title = $seo_title ?: $post->post_title;

        // Resolve description.
        $display_desc = $meta_desc ?: $short_desc ?: wp_trim_words( get_the_excerpt( $post ), 25, '…' );

        // Resolve canonical URL.
        if ( ! empty( $canonical_over ) ) {
            $canonical = trailingslashit( home_url( '/' . ltrim( $canonical_over, '/' ) ) );
        } else {
            $canonical = get_permalink( $post );
        }

        // Resolve OG image.
        $og_image = '';
        if ( has_post_thumbnail( $post_id ) ) {
            $img_src  = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'large' );
            $og_image = $img_src ? $img_src[0] : '';
        }

        // EDD price.
        $price = get_post_meta( $post_id, 'edd_price', true );
        $price = $price ?: '0.99';

        echo "\n<!-- Math Test Marketplace SEO -->\n";

        // Meta description.
        if ( $display_desc ) {
            echo '<meta name="description" content="' . esc_attr( $display_desc ) . '">' . "\n";
        }

        // Canonical.
        echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";

        // Open Graph.
        echo '<meta property="og:type" content="product">' . "\n";
        echo '<meta property="og:title" content="' . esc_attr( $display_title ) . '">' . "\n";
        if ( $display_desc ) {
            echo '<meta property="og:description" content="' . esc_attr( $display_desc ) . '">' . "\n";
        }
        echo '<meta property="og:url" content="' . esc_url( $canonical ) . '">' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
        if ( $og_image ) {
            echo '<meta property="og:image" content="' . esc_url( $og_image ) . '">' . "\n";
        }

        // Twitter Card.
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr( $display_title ) . '">' . "\n";
        if ( $display_desc ) {
            echo '<meta name="twitter:description" content="' . esc_attr( $display_desc ) . '">' . "\n";
        }

        // JSON-LD Product Schema.
        $schema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Product',
            'name'        => $display_title,
            'description' => $display_desc,
            'url'         => $canonical,
            'offers'      => [
                '@type'         => 'Offer',
                'price'         => $price,
                'priceCurrency' => 'USD',
                'availability'  => 'https://schema.org/InStock',
                'url'           => $canonical,
            ],
        ];

        if ( $og_image ) {
            $schema['image'] = $og_image;
        }

        // Add subject and category.
        $subject_terms = get_the_terms( $post_id, 'math_subject' );
        if ( $subject_terms && ! is_wp_error( $subject_terms ) ) {
            $schema['category'] = $subject_terms[0]->name;
        }

        echo '<script type="application/ld+json">' . "\n";
        echo wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
        echo "\n" . '</script>' . "\n";

        echo "<!-- /Math Test Marketplace SEO -->\n\n";
    }

    /**
     * Output SEO tags for taxonomy archive pages.
     *
     * @param WP_Term $term     Taxonomy term object.
     * @param string  $tax_type Type: 'subject', 'unit', or 'difficulty'.
     */
    private function output_taxonomy_seo( WP_Term $term, string $tax_type ): void {
        $site_name  = get_bloginfo( 'name' );
        $term_url   = get_term_link( $term );

        $title_map = [
            'subject'    => sprintf( '%s Math Tests – Printable PDF Practice Tests | %s', $term->name, $site_name ),
            'unit'       => sprintf( '%s Math Practice Tests | %s', $term->name, $site_name ),
            'difficulty' => sprintf( '%s Math Tests – Practice by Difficulty | %s', $term->name, $site_name ),
        ];

        $desc_map = [
            'subject'    => sprintf( 'Browse printable %s math tests. Instant PDF download with answer keys. Perfect for students and teachers.', $term->name ),
            'unit'       => sprintf( 'Download printable math tests for %s. Includes answer keys and worked solutions.', $term->name ),
            'difficulty' => sprintf( 'Browse %s difficulty math practice tests. Printable PDFs with answer keys available.', strtolower( $term->name ) ),
        ];

        $display_title = $title_map[ $tax_type ] ?? ( $term->name . ' | ' . $site_name );
        $display_desc  = $term->description ?: ( $desc_map[ $tax_type ] ?? '' );
        $canonical     = is_wp_error( $term_url ) ? home_url() : $term_url;

        echo "\n<!-- Math Test Marketplace SEO -->\n";
        echo '<meta name="description" content="' . esc_attr( $display_desc ) . '">' . "\n";
        echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
        echo '<meta property="og:type" content="website">' . "\n";
        echo '<meta property="og:title" content="' . esc_attr( $display_title ) . '">' . "\n";
        echo '<meta property="og:description" content="' . esc_attr( $display_desc ) . '">' . "\n";
        echo '<meta property="og:url" content="' . esc_url( $canonical ) . '">' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";

        // JSON-LD Collection Page.
        $schema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'CollectionPage',
            'name'        => $display_title,
            'description' => $display_desc,
            'url'         => $canonical,
        ];

        echo '<script type="application/ld+json">' . "\n";
        echo wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
        echo "\n" . '</script>' . "\n";

        echo "<!-- /Math Test Marketplace SEO -->\n\n";
    }

    /**
     * Output SEO tags for the download CPT archive page.
     */
    private function output_archive_seo(): void {
        $site_name = get_bloginfo( 'name' );
        $title     = 'All Math Tests – Printable Practice PDFs | ' . $site_name;
        $desc      = 'Browse our full catalog of printable math tests. Download PDFs for Algebra, Geometry, Precalculus, Calculus, and SAT Math with answer keys.';
        $url       = get_post_type_archive_link( 'download' );

        echo "\n<!-- Math Test Marketplace SEO -->\n";
        echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
        echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
        echo '<meta property="og:type" content="website">' . "\n";
        echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
        echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
        echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
        echo "<!-- /Math Test Marketplace SEO -->\n\n";
    }
}
