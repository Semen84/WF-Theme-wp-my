<?php

/**
 * Template for blog archive page
 * Template Name: Blog Archive
 */

get_header('secondary'); ?>

<section class="hero-section">
    <div class="hero-overlay"></div>
</section>

<div class="container">
    <main id="main" class="site-main blog-listing">

        <header class="page-header">
            <h1 class="page-title">Blogi</h1>
        </header>

        <?php 
        // Query posts from category ID 7 only
        $category_posts = new WP_Query(array(
            'cat' => 7,
            'posts_per_page' => get_option('posts_per_page'),
            'paged' => get_query_var('paged') ? get_query_var('paged') : 1
        ));
        
        if ($category_posts->have_posts()) : ?>

            <div class="blog-posts-container">

                <?php while ($category_posts->have_posts()) : $category_posts->the_post(); ?>

                    <?php
                    // Get required variables
                    $post_title = get_the_title(); // Blog post title
                    $post_link = get_permalink(); // Link to blog post
                    $post_date = get_the_date('d.m.Y'); // Date in dd.mm.yyyy format
                    $post_image = get_the_post_thumbnail_url(get_the_ID(), 'medium'); // Post featured image
                    $post_content = get_the_content(); // Full content

                    // Get first 300 characters with ellipsis
                    $post_excerpt = wp_strip_all_tags($post_content); // Remove HTML tags
                    if (strlen($post_excerpt) > 300) {
                        $post_excerpt = substr($post_excerpt, 0, 300) . '...';
                    }

                    // If no featured image, use empty string
                    if (!$post_image) {
                        $post_image = ''; // or can add placeholder image
                    }
                    ?>

                    <article id="post-<?php the_ID(); ?>" <?php post_class('blog-post-item'); ?>>

                        <div class="post-content-wrapper">

                            <?php if ($post_image) : ?>
                                <div class="post-thumbnail">
                                    <a href="<?php echo esc_url($post_link); ?>">
                                        <img src="<?php echo esc_url($post_image); ?>" alt="<?php echo esc_attr($post_title); ?>">
                                    </a>
                                </div>
                            <?php endif; ?>

                            <div class="post-content">

                                <header class="post-header">
                                    <h2 class="post-title">
                                        <a href="<?php echo esc_url($post_link); ?>">
                                            <?php echo esc_html($post_title); ?>
                                        </a>
                                    </h2>
                                    <div class="post-meta">
                                        <span class="post-date"><?php echo esc_html($post_date); ?></span>
                                    </div>
                                </header>

                                <div class="post-excerpt">
                                    <p><?php echo esc_html($post_excerpt); ?></p>
                                </div>

                                <div class="post-link-wrapper">
                                    <a href="<?php echo esc_url($post_link); ?>" class="read-more-link">
                                        Lue lisää →
                                    </a>
                                </div>

                            </div>

                        </div>

                    </article>

                <?php endwhile; ?>

            </div>

            <?php
            // Pagination for custom query
            echo paginate_links(array(
                'total' => $category_posts->max_num_pages,
                'current' => max(1, get_query_var('paged')),
                'mid_size' => 2,
                'prev_text' => '← Edellinen',
                'next_text' => 'Seuraava →',
                'type' => 'list'
            ));
            
            // Reset post data
            wp_reset_postdata();
            ?>

        <?php else : ?>

            <div class="no-posts-found">
                <h2>Artikkeleita ei löytynyt</h2>
                <p>Valitettavasti blogissa ei ole tällä hetkellä julkaistuja artikkeleita.</p>
            </div>

        <?php endif; ?>

    </main>
</div>

<style>
    /* Minimal styles for blog */
    .hero-section {
        height: 30vh;
        background: url(<?php echo get_template_directory_uri(); ?>/images/modern.png) center / cover;
        background-attachment: scroll;
        display: flex;
        align-items: center;
        justify-content: flex-start;
        overflow: hidden;
    }

    .blog-listing {
        padding: 40px 0;
    }

    .page-header {
        text-align: center;
        margin-bottom: 40px;
    }

    .page-title {
        font-size: 2.5rem;
        color: #333;
        margin-bottom: 20px;
    }

    .blog-posts-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .blog-post-item {
        margin-bottom: 40px;
        padding-bottom: 40px;
        border-bottom: 1px solid #eee;
    }

    .blog-post-item:last-child {
        border-bottom: none;
    }

    .post-content-wrapper {
        display: flex;
        gap: 20px;
        align-items: flex-start;
        flex-direction: row-reverse;
    }

    .post-thumbnail {
        flex-shrink: 0;
        width: 350px;
    }

    .post-thumbnail img {
        width: 100%;
        height: auto;
        border-radius: 0px;
    }

    .post-content {
        flex: 1;
    }

    .post-title {
        font-size: 1.5rem;
        margin-bottom: 10px;
    }

    .post-title a {
        color: #333;
        text-decoration: none;
        font-size: 30px;
        font-weight: 400;
        line-height: normal;
    }

    span.post-date {
        color: #bababa;
    }

    .post-title a:hover {
        color: #000;
    }

    .post-meta {
        margin-bottom: 15px;
        color: #666;
        font-size: 0.9rem;
    }

    .post-excerpt {
        margin-bottom: 15px;
        line-height: 1.6;
        color: #555;
    }

    .read-more-link {
        color: #000;
        text-decoration: none;
        font-weight: 500;
    }

    .read-more-link:hover {
        text-decoration: underline;
    }

    .no-posts-found {
        text-align: center;
        padding: 60px 20px;
    }

    /* Pagination */
    .navigation.pagination {
        text-align: center;
        margin-top: 40px;
    }

    .page-numbers {
        display: inline-block;
        padding: 8px 12px;
        margin: 0 4px;
        text-decoration: none;
        border: 1px solid #ddd;
        color: #333;
    }

    .page-numbers:hover,
    .page-numbers.current {
        background-color: #000;
        color: #fff;
        border-color: #000;
    }

    /* Mobile adaptation */
    @media (max-width: 768px) {
        .post-content-wrapper {
            flex-direction: column;
        }

        .post-thumbnail {
            width: 100%;
        }

        .page-title {
            font-size: 2rem;
        }
    }
</style>

<?php get_footer(); ?>