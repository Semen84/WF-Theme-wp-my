<?php

/**
 * Template for displaying index page
 *
 * @package WordPress
 * @subpackage westface-child
 */

get_header(); ?>

<section class="hero-section">
    <div class="hero-overlay"></div>
</section>
<div class="container">
    <main id="main" class="site-main">
        <?php
        if (have_posts()) :
            while (have_posts()) :
                the_post();
        ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                    <header class="entry-header">
                        <?php 
                        // Проверяем, находимся ли на странице сравнения
                        if (function_exists('westface_is_compare_page') && westface_is_compare_page()) : 
                            // Специальная верстка для страницы сравнения с flex-контейнером
                            ?>
                            <div class="flex-title">
                                <h1 class="entry-title"><?php echo get_the_title(); ?></h1>
                                <button class="btn btn-primary order-model-pieces-btn" data-type="all">Tilaa vertailukorin mallipalat</button>
                            </div>
                            <?php
                        else :
                            // Стандартная верстка заголовка для всех остальных страниц
                            the_title('<h1 class="entry-title">', '</h1>'); 
                        endif;
                        ?>
                    </header>

                    <div class="entry-content">
                        <?php the_content(); ?>
                    </div>
                </article>
            <?php
            endwhile;
        else :
            ?>
            <article class="no-results">
                <header class="entry-header">
                    <h1 class="entry-title"><?php _e('Nothing Found', 'westface-child'); ?></h1>
                </header>

                <div class="entry-content">
                    <p><?php _e('It seems we can&rsquo;t find what you&rsquo;re looking for.', 'westface-child'); ?></p>
                </div>
            </article>
        <?php
        endif;
        ?>
    </main>
</div>
<style>
    .hero-section {
        height: 50vh;
        background: url(<?php echo get_template_directory_uri(); ?>/images/modern.png) center / cover;
        background-attachment: scroll;
        display: flex;
        align-items: center;
        justify-content: flex-start;
        overflow: hidden;
    }
</style>
<?php get_footer(); ?>