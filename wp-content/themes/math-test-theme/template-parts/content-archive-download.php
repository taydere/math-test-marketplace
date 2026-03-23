<?php
/**
 * Compact archive card — used in taxonomy hub pages where a tighter layout is needed.
 *
 * @package Math_Test_Theme
 */

defined( 'ABSPATH' ) || exit;

// Delegates to the main content-download part; kept as a separate file so
// themes can override just the archive card without touching the general card.
get_template_part( 'template-parts/content-download' );
