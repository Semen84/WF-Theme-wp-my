<?php

/**
 * Template for displaying index page
 * Template Name: Simple Page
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
                        <?php the_title('<h1 class="entry-title">', '</h1>'); ?>
                    </header>

                    <div class="entry-content">
                        <?php 
                        // Use proper block rendering to preserve classes
                        if (has_blocks()) {
                            $content = get_the_content();
                            $blocks = parse_blocks($content);
                            foreach ($blocks as $block) {
                                echo render_block($block);
                            }
                        } else {
                            the_content();
                        }
                        ?>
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
<section class="contact-cta-section">
    <div class="contact-overlay"></div>
    <div class="container">
        <h2 class="cta-title">HALUATKO KUULLA LISÄÄ?</h2>
    </div>
</section>
<?php get_footer(); ?>