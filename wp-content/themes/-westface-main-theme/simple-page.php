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
<section class="contact-cta-section">
    <div class="contact-overlay"></div>
    <div class="container">
        <h2 class="cta-title">HALUATKO KUULLA LISÄÄ?</h2>
    </div>
</section>
<style>
    .hero-section {
        height: 50vh;
        background: url('<?php echo get_template_directory_uri(); ?>/images/modern.png') center / cover;
        background-attachment: scroll;
        display: flex;
        align-items: center;
        justify-content: flex-start;
        overflow: hidden;
    }

    .contact-cta-section {
        position: relative;
        height: 400px;
        background: url('<?php echo get_template_directory_uri(); ?>/images/modern2.png') center/cover;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .contact-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('https://wf.gromi.fi/wp-content/uploads/2025/10/Modern_20Residential_20Tower_20with_20Greenery.png') center no-repeat;
        background-size: cover;
        z-index: 1;
    }

    .contact-overlay:before {
        background: rgba(0, 0, 0, 0.6);
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1;
        width: 100%;
        height: 100%;
    }

    .cta-title {
        position: relative;
        z-index: 2;
        font-size: 3rem;
        font-weight: 700;
        color: white;
        text-align: center;
        letter-spacing: 3px;
        font-family: 'Montserrat', sans-serif;
    }

    @media (max-width: 480px) {
        .cta-title {
            font-size: 1.5rem;
            letter-spacing: 1px;
        }
    }
</style>
<?php get_footer(); ?>