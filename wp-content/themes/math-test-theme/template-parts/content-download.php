<?php
/**
 * Content template part for a single download in archive/loop context.
 *
 * Used by archive-download.php, taxonomy archives, search.php.
 *
 * @package Math_Test_Theme
 */

defined( 'ABSPATH' ) || exit;

$post_id      = get_the_ID();
$subject      = mtm_get_subject_term( $post_id );
$unit         = mtm_get_unit_term( $post_id );
$difficulty   = mtm_get_difficulty_term( $post_id );
$short_desc   = get_post_meta( $post_id, '_mtm_short_description', true );
$num_qs       = get_post_meta( $post_id, '_mtm_num_questions', true );
$answer_key   = get_post_meta( $post_id, '_mtm_includes_answer_key', true );
$worked_sols  = get_post_meta( $post_id, '_mtm_includes_worked_solutions', true );
$price        = mtm_get_price( $post_id );
?>

<article id="download-<?php the_ID(); ?>" <?php post_class( 'test-card' ); ?>
         itemscope itemtype="https://schema.org/Product">

    <div class="test-card__meta-bar">
        <?php if ( $subject ) : ?>
            <a href="<?php echo esc_url( get_term_link( $subject ) ); ?>"
               class="test-card__subject"
               itemprop="category">
                <?php echo esc_html( $subject->name ); ?>
            </a>
        <?php endif; ?>

        <?php if ( $unit ) : ?>
            <span class="test-card__sep" aria-hidden="true">·</span>
            <span class="test-card__unit"><?php echo esc_html( $unit->name ); ?></span>
        <?php endif; ?>

        <?php if ( $difficulty ) : ?>
            <?php mtm_difficulty_badge( $difficulty->name ); ?>
        <?php endif; ?>
    </div>

    <h2 class="test-card__title" itemprop="name">
        <a href="<?php the_permalink(); ?>"
           class="test-card__title-link"
           itemprop="url"
           rel="bookmark">
            <?php the_title(); ?>
        </a>
    </h2>

    <?php if ( $short_desc ) : ?>
        <p class="test-card__desc" itemprop="description">
            <?php echo esc_html( wp_trim_words( $short_desc, 20, '…' ) ); ?>
        </p>
    <?php endif; ?>

    <ul class="test-card__badges">
        <?php if ( $num_qs ) : ?>
            <li class="test-card__badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                    <path d="M12 8v4l3 3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <?php echo esc_html( $num_qs ); ?> <?php esc_html_e( 'Questions', 'math-test-theme' ); ?>
            </li>
        <?php endif; ?>
        <?php if ( '1' === $answer_key ) : ?>
            <li class="test-card__badge test-card__badge--yes">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <polyline points="20,6 9,17 4,12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <?php esc_html_e( 'Answer Key', 'math-test-theme' ); ?>
            </li>
        <?php endif; ?>
        <?php if ( '1' === $worked_sols ) : ?>
            <li class="test-card__badge test-card__badge--yes">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <polyline points="20,6 9,17 4,12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <?php esc_html_e( 'Worked Solutions', 'math-test-theme' ); ?>
            </li>
        <?php endif; ?>
        <li class="test-card__badge">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" stroke="currentColor" stroke-width="2"/>
                <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="2"/>
            </svg>
            <?php esc_html_e( 'Printable PDF', 'math-test-theme' ); ?>
        </li>
    </ul>

    <div class="test-card__footer" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
        <meta itemprop="priceCurrency" content="USD" />
        <meta itemprop="availability"  content="https://schema.org/InStock" />
        <meta itemprop="price"         content="<?php echo esc_attr( get_post_meta( $post_id, 'edd_price', true ) ?: '0.99' ); ?>" />

        <span class="test-card__price" itemprop="price">
            <?php echo esc_html( $price ); ?>
        </span>

        <a href="<?php the_permalink(); ?>"
           class="mtm-btn mtm-btn--secondary test-card__btn"
           aria-label="<?php echo esc_attr( sprintf( __( 'View %s', 'math-test-theme' ), get_the_title() ) ); ?>">
            <?php esc_html_e( 'View &amp; Buy', 'math-test-theme' ); ?>
        </a>
    </div>

</article>
