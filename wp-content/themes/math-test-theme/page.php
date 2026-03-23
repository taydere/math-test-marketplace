<?php
/**
 * Generic page template.
 *
 * @package Math_Test_Theme
 */

get_header();
?>

<div class="page-template-default">
    <div class="container">
        <?php mtm_breadcrumbs(); ?>
        <?php while ( have_posts() ) : the_post(); ?>
            <article id="page-<?php the_ID(); ?>" <?php post_class( 'page-content' ); ?>>
                <header class="page-content__header">
                    <h1 class="page-content__title"><?php the_title(); ?></h1>
                </header>
                <div class="page-content__body">
                    <?php the_content(); ?>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
</div>

<?php get_footer(); ?>
