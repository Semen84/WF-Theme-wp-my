<?php
/**
 * The template for displaying 404 pages (not found)
 *
 * @package WordPress
 * @subpackage westface-main-theme
 */

get_header(); ?>

<div class="container" style="text-align: center; padding: 50px;">
    <main id="main" class="site-main">
        <section class="error-404 not-found">
            <header class="page-header">
                <h1 class="page-title" style="font-size: 3em;"><?php _e( 'Oops! That page can&rsquo;t be found.', 'westface-main-theme' ); ?></h1>
            </header><!-- .page-header -->

            <div class="page-content">
                <p><?php _e( 'It looks like nothing was found at this location. Maybe try one of the links below or a search?', 'westface-main-theme' ); ?></p>

                <?php get_search_form(); ?>

                <div style="margin-top: 20px;">
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="button">Go to Homepage</a>
                </div>

            </div><!-- .page-content -->
        </section><!-- .error-404 -->
    </main><!-- #main -->
</div><!-- .container -->

<?php get_footer(); ?>
