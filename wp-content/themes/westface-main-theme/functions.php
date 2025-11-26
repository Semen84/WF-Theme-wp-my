<?php

/**
 * Westface Professional Theme Functions
 * 
 * Professional WordPress theme with enhanced WooCommerce templates
 * featuring color swatches, two-column layouts, and modern design.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Theme Setup
 */
function westface_professional_setup()
{
    // Add theme support for various features
    add_theme_support('post-thumbnails');
    add_theme_support('title-tag');
    add_theme_support('custom-logo');
    add_theme_support('html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
    ));
    add_theme_support('customize-selective-refresh-widgets');

    // Add editor alignment support
    add_theme_support('align-wide');
    add_theme_support('align-full');
    add_theme_support('editor-styles');
    add_theme_support('wp-block-styles');

    // Add responsive embeds
    add_theme_support('responsive-embeds');

    // WooCommerce support
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');

    // Register navigation menus
    register_nav_menus(array(
        'primary' => esc_html__('Primary Menu', 'westface-professional'),
        'secondary' => esc_html__('Info Menu', 'westface-professional'),
        'footer' => esc_html__('Footer Menu', 'westface-professional'),
        'product_menu' => esc_html__('Product Navigation Menu', 'westface-professional'),
    ));
}
add_action('after_setup_theme', 'westface_professional_setup');

/**
 * Enqueue editor styles for WordPress admin
 */
function westface_professional_add_editor_styles()
{
    add_editor_style('css/editor-style.css');
}
add_action('after_setup_theme', 'westface_professional_add_editor_styles');

/**
 * Add custom CSS for WordPress editor alignment classes
 */
function westface_professional_editor_alignment_styles()
{
    $custom_css = "
        /* WordPress Editor Alignment Classes */
        .has-text-align-left { text-align: left !important; }
        .has-text-align-center { text-align: center !important; }
        .has-text-align-right { text-align: right !important; }
        .has-text-align-justify { text-align: justify !important; }
        
        /* Block Editor Specific */
        .wp-block-paragraph.has-text-align-center,
        .wp-block-heading.has-text-align-center { text-align: center !important; }
        .wp-block-paragraph.has-text-align-left,
        .wp-block-heading.has-text-align-left { text-align: left !important; }
        .wp-block-paragraph.has-text-align-right,
        .wp-block-heading.has-text-align-right { text-align: right !important; }
        
        /* Classic Editor Classes */
        .aligncenter { text-align: center !important; margin: 0 auto; }
        .alignleft { text-align: left !important; }
        .alignright { text-align: right !important; }
    ";
    wp_add_inline_style('westface-professional-style', $custom_css);
}
add_action('wp_enqueue_scripts', 'westface_professional_editor_alignment_styles');

/**
 * Ensure WordPress block editor classes are preserved in content
 */
function westface_preserve_block_editor_classes($content)
{
    // Don't process in admin
    if (is_admin()) {
        return $content;
    }

    // Ensure block editor classes are not stripped
    global $post;
    if ($post && has_blocks($post->post_content)) {
        // Parse blocks and ensure classes are preserved
        $blocks = parse_blocks($post->post_content);
        $content = '';
        foreach ($blocks as $block) {
            $content .= render_block($block);
        }
    }

    return $content;
}
add_filter('the_content', 'westface_preserve_block_editor_classes', 8);

/**
 * Ensure block editor CSS classes are not filtered out
 */
function westface_allow_block_editor_classes($allowed_tags, $context)
{
    if ($context === 'post') {
        // Allow class attribute for all HTML tags
        foreach ($allowed_tags as $tag => $attributes) {
            $allowed_tags[$tag]['class'] = true;
        }

        // Specifically allow common block editor classes
        if (isset($allowed_tags['p'])) {
            $allowed_tags['p']['class'] = true;
        }
        if (isset($allowed_tags['div'])) {
            $allowed_tags['div']['class'] = true;
        }
        if (isset($allowed_tags['h1'])) {
            $allowed_tags['h1']['class'] = true;
        }
        if (isset($allowed_tags['h2'])) {
            $allowed_tags['h2']['class'] = true;
        }
        if (isset($allowed_tags['h3'])) {
            $allowed_tags['h3']['class'] = true;
        }
        if (isset($allowed_tags['h4'])) {
            $allowed_tags['h4']['class'] = true;
        }
        if (isset($allowed_tags['h5'])) {
            $allowed_tags['h5']['class'] = true;
        }
        if (isset($allowed_tags['h6'])) {
            $allowed_tags['h6']['class'] = true;
        }
    }
    return $allowed_tags;
}
add_filter('wp_kses_allowed_html', 'westface_allow_block_editor_classes', 10, 2);

/**
 * Force enable block editor support
 */
function westface_force_gutenberg_support()
{
    // Force Gutenberg for all post types
    add_post_type_support('page', 'editor');
    add_post_type_support('post', 'editor');

    // Ensure block editor is enabled
    if (function_exists('use_block_editor_for_post_type')) {
        add_filter('use_block_editor_for_post_type', '__return_true');
    }
}
add_action('init', 'westface_force_gutenberg_support');

/**
 * Debug function to check block content (remove after testing)
 */
function westface_debug_block_content()
{
    if (is_page() && !is_admin() && current_user_can('manage_options')) {
        global $post;
        if ($post && has_blocks($post->post_content)) {
            $blocks = parse_blocks($post->post_content);
            error_log('Block content debug: ' . print_r($blocks, true));
        }
    }
}
add_action('wp_head', 'westface_debug_block_content');

/**
 * Clear all caches to ensure block editor changes take effect
 * DISABLED - Causing header issues
 */
/*
function westface_clear_all_caches() {
    if (!is_admin()) {
        // Clear WordPress object cache
        wp_cache_flush();
        
        // Clear opcache if available
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }
    }
}
add_action('wp_loaded', 'westface_clear_all_caches');
*/

/**
 * Allow assigning different menus to pages and posts.
 */
// Register meta for the block editor
function westface_register_menu_meta()
{
    register_post_meta('post', '_westface_selected_menu', array(
        'show_in_rest' => true,
        'single' => true,
        'type' => 'string',
        'auth_callback' => function () {
            return current_user_can('edit_posts');
        }
    ));
    register_post_meta('page', '_westface_selected_menu', array(
        'show_in_rest' => true,
        'single' => true,
        'type' => 'string',
        'auth_callback' => function () {
            return current_user_can('edit_pages');
        }
    ));
}
add_action('init', 'westface_register_menu_meta');

// Add meta box for menu selection on pages and posts.
function westface_add_menu_selection_meta_box()
{
    add_meta_box(
        'westface_menu_selection',
        __('Select Menu for this Page/Post', 'westface-professional'),
        'westface_menu_selection_meta_box_callback',
        ['post', 'page'], // Add to both posts and pages
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'westface_add_menu_selection_meta_box');

// Callback function for the menu selection meta box.
function westface_menu_selection_meta_box_callback($post)
{
    wp_nonce_field('westface_menu_selection_nonce', 'westface_menu_selection_nonce');

    $menus = get_terms('nav_menu', array('hide_empty' => false));
    if (is_wp_error($menus)) {
        $menus = array();
    }
    $selected_menu = get_post_meta($post->ID, '_westface_selected_menu', true);

    echo '<p>';
    echo '<label for="westface_menu_selection_dropdown">' . __('Select a menu to display on this page. If "Default Menu" is selected, the menu from the theme location will be used.', 'westface-professional') . '</label>';
    echo '<select name="westface_selected_menu" id="westface_menu_selection_dropdown" class="widefat">';
    echo '<option value="">' . __('Default Menu', 'westface-professional') . '</option>';

    if (!empty($menus) && is_array($menus)) {
        foreach ($menus as $menu) {
            echo '<option value="' . esc_attr($menu->term_id) . '" ' . selected($selected_menu, $menu->term_id, false) . '>' . esc_html($menu->name) . '</option>';
        }
    }

    echo '</select>';
    echo '</p>';
}

// Save the selected menu meta data.
function westface_save_menu_selection_meta($post_id)
{
    if (!isset($_POST['westface_menu_selection_nonce']) || !wp_verify_nonce($_POST['westface_menu_selection_nonce'], 'westface_menu_selection_nonce')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (isset($_POST['post_type']) && ('page' == $_POST['post_type'])) {
        if (!current_user_can('edit_page', $post_id)) {
            return;
        }
    } else {
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
    }

    if (isset($_POST['westface_selected_menu'])) {
        update_post_meta($post_id, '_westface_selected_menu', sanitize_text_field($_POST['westface_selected_menu']));
    }
}
add_action('save_post', 'westface_save_menu_selection_meta');

// Filter wp_nav_menu_args to change the menu based on post meta.
function westface_filter_nav_menu_args($args)
{
    if (is_singular()) { // Check if it's a single post, page, or custom post type
        $post_id = get_queried_object_id();
        $selected_menu = get_post_meta($post_id, '_westface_selected_menu', true);

        if (!empty($selected_menu) && isset($args['theme_location']) && $args['theme_location'] === 'primary') {
            $args['menu'] = $selected_menu;
        }
    }
    return $args;
}
add_filter('wp_nav_menu_args', 'westface_filter_nav_menu_args');

// remove cross-sells from card
function remove_cross_sells_from_cart()
{
    remove_action('woocommerce_cart_collaterals', 'woocommerce_cross_sell_display');
}
add_action('woocommerce_before_cart', 'remove_cross_sells_from_cart');

/**
 * Enqueue theme styles and scripts
 */
function westface_professional_enqueue_styles()
{
    // Enqueue Google Fonts first
    wp_enqueue_style(
        'westface-professional-fonts',
        'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap',
        array(),
        null
    );

    // Enqueue Font Awesome
    wp_enqueue_style(
        'font-awesome',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css',
        array(),
        '6.0.0'
    );

    // Enqueue main theme stylesheet
    wp_enqueue_style(
        'westface-professional-style',
        get_stylesheet_uri(),
        array('westface-professional-fonts', 'font-awesome'),
        wp_get_theme()->get('Version')
    );

    // Enqueue header-footer styles
    wp_enqueue_style(
        'header-footer-styles',
        get_stylesheet_directory_uri() . '/css/header-footer-styles.css',
        array('westface-professional-style'),
        '1.0.0'
    );

    // Enqueue header-footer scripts
    wp_enqueue_script(
        'header-footer-scripts',
        get_stylesheet_directory_uri() . '/js/header-footer-scripts.js',
        array('jquery'),
        '1.0.0',
        true
    );

    // Enqueue navigation scripts
    wp_enqueue_script(
        'navigation-scripts',
        get_stylesheet_directory_uri() . '/js/navigation.js',
        array('jquery'),
        '1.0.0',
        true
    );

    // Enqueue wishlist menu position fix
    wp_enqueue_script(
        'wishlist-menu-fix',
        get_stylesheet_directory_uri() . '/js/wishlist-menu-fix.js',
        array('jquery'),
        '1.0.0',
        true
    );

    // Enqueue wishlist toast styles
    wp_enqueue_style(
        'wishlist-toast-styles',
        get_stylesheet_directory_uri() . '/css/wishlist-toast.css',
        array(),
        '1.0.0'
    );

    // Enqueue WestFace product menu styles
    wp_enqueue_style(
        'wf-product-menu-styles',
        get_stylesheet_directory_uri() . '/css/wf-product-menu.css',
        array('westface-professional-style'),
        '1.0.0'
    );

    // Enqueue wishlist toast scripts (load after plugin's scripts)
    wp_enqueue_script(
        'wishlist-toast-scripts',
        get_stylesheet_directory_uri() . '/js/wishlist-toast.js',
        array('jquery'),
        '1.0.1', // Version bump
        true // Load in footer
    );
}
add_action('wp_enqueue_scripts', 'westface_professional_enqueue_styles');

/**
 * Disable caching for theme development
 */


function referenssit_posts_shortcode($atts)
{
    // Parse shortcode attributes
    $atts = shortcode_atts(array(
        'posts_per_page' => 5, // Default to 5 posts
    ), $atts, 'referenssit_posts');

    ob_start();
    $posts_per_page = intval($atts['posts_per_page']);

    $args = array(
        'category_name'  => 'referenssit',
        'posts_per_page' => $posts_per_page
    );
    $query = new WP_Query($args);

    if ($query->have_posts()) {
        echo '<div class="projects-grid">';

        $args = array(
            'category_name' => 'referenssit',
            'posts_per_page' => $posts_per_page, // Use dynamic posts per page
            'orderby' => 'date',
            'order' => 'DESC'
        );
        $referenssit_query = new WP_Query($args);
        $color_classes = [''];
        $color_index = 0;

        if ($referenssit_query->have_posts()) :
            while ($referenssit_query->have_posts()) : $referenssit_query->the_post();
                $color_class = $color_classes[$color_index % count($color_classes)];
                $image_url = get_the_post_thumbnail_url(get_the_ID(), 'large');
?>
                <a href="<?php the_permalink(); ?>" class="project-item-link" style="text-decoration: none;">
                    <div class="project-item <?php echo esc_attr($color_class); ?>">
                        <div class="project-image" <?php if ($image_url) {
                                                        echo 'style="background-image: url(' . esc_url($image_url) . ');"';
                                                    } ?>></div>
                        <h3 class="project-title"><?php the_title(); ?></h3>
                    </div>
                </a>
    <?php
                $color_index++;
            endwhile;
            wp_reset_postdata();
        else :
            echo '<p>No projects found in the "referenssit" category.</p>';
        endif;
        echo '</div>';
    } else {
        echo '<p>No posts found in referenssit category.</p>';
    }

    wp_reset_postdata();
    return ob_get_clean();
}
add_shortcode('referenssit_posts', 'referenssit_posts_shortcode');

/**
 * Add cache-busting version to stylesheets and scripts
 * DISABLED - Cache is managed by LiteSpeed
 */
/*
function westface_professional_cache_buster($src) {
    if (strpos($src, get_template_directory_uri()) !== false || strpos($src, get_stylesheet_directory_uri()) !== false) {
        $src = add_query_arg('v', time(), $src);
    }
    return $src;
}
add_filter('style_loader_src', 'westface_professional_cache_buster');
add_filter('script_loader_src', 'westface_professional_cache_buster');
*/

/**
 * Enqueue Professional WooCommerce Styles and Scripts
 */
function westface_professional_woocommerce_assets()
{
    // Only load on WooCommerce pages
    if (is_woocommerce() || is_cart() || is_checkout() || is_shop() || is_product_category() || is_product() || is_product_tag()) {

        // Enqueue professional WooCommerce styles
        wp_enqueue_style(
            'professional-woocommerce-styles',
            get_stylesheet_directory_uri() . '/css/professional-woocommerce-styles.css',
            array(),
            '1.0.0'
        );

        // Enqueue Font Awesome for icons
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css',
            array(),
            '6.0.0'
        );

        // Enqueue professional WooCommerce JavaScript
        wp_enqueue_script(
            'professional-woocommerce-scripts',
            get_stylesheet_directory_uri() . '/js/professional-woocommerce-scripts.js',
            array('jquery'),
            '1.0.0',
            true
        );

        // Enqueue quote request JavaScript
        wp_enqueue_script(
            'quote-request-scripts',
            get_stylesheet_directory_uri() . '/js/quote-request.js',
            array('jquery'),
            '1.0.0',
            true
        );

        // Enqueue laminate quiz JavaScript
        wp_enqueue_script(
            'laminate-quiz-scripts',
            get_stylesheet_directory_uri() . '/js/laminate-quiz.js',
            array('jquery'),
            '1.0.0',
            true
        );

        // Localize script for AJAX
        wp_localize_script('professional-woocommerce-scripts', 'professional_woocommerce_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('professional_woocommerce_nonce')
        ));
    }
}
add_action('wp_enqueue_scripts', 'westface_professional_woocommerce_assets');

/**
 * Add theme support for WooCommerce
 */
function westface_professional_woocommerce_support()
{
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
}
add_action('after_setup_theme', 'westface_professional_woocommerce_support');

/**
 * Remove default WooCommerce styles that conflict with professional design
 */
function westface_professional_remove_woocommerce_styles()
{
    // Remove default WooCommerce styles on professional pages
    if (is_woocommerce() || is_shop() || is_product_category() || is_product()) {
        wp_dequeue_style('woocommerce-general');
        wp_dequeue_style('woocommerce-layout');
        wp_dequeue_style('woocommerce-smallscreen');
    }
}
add_action('wp_enqueue_scripts', 'westface_professional_remove_woocommerce_styles', 99);

/**
 * Customize WooCommerce product loop columns
 */
function westface_professional_loop_columns()
{
    return 3; // Display 3 products per row
}
add_filter('loop_shop_columns', 'westface_professional_loop_columns');

/**
 * Customize WooCommerce products per page
 */
function westface_professional_products_per_page()
{
    return 20; // Display 20 products per page
}
add_filter('loop_shop_per_page', 'westface_professional_products_per_page');

/**
 * Add custom body classes for professional styling
 */
function westface_professional_body_classes($classes)
{
    if (is_woocommerce()) {
        $classes[] = 'professional-woocommerce';
    }

    if (is_shop()) {
        $classes[] = 'professional-shop';
    }

    if (is_product()) {
        $classes[] = 'professional-single-product';
    }

    if (is_product_category()) {
        $classes[] = 'professional-product-category';
    }

    return $classes;
}
add_filter('body_class', 'westface_professional_body_classes');

/**
 * Customize WooCommerce breadcrumbs
 */
function westface_professional_breadcrumb_defaults($defaults)
{
    $defaults['delimiter'] = ' <i class="fas fa-chevron-right"></i> ';
    $defaults['home'] = '<i class="fas fa-home"></i> ' . _x('Etusivu', 'breadcrumb', 'westface-professional');
    return $defaults;
}
add_filter('woocommerce_breadcrumb_defaults', 'westface_professional_breadcrumb_defaults');

/**
 * Add custom meta box for product color override
 */
function westface_professional_add_product_color_meta_box()
{
    add_meta_box(
        'professional_product_color',
        __('Professional Color Swatch', 'westface-professional'),
        'westface_professional_product_color_meta_box_callback',
        'product',
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'westface_professional_add_product_color_meta_box');

/**
 * Product color meta box callback
 */
function westface_professional_product_color_meta_box_callback($post)
{
    wp_nonce_field('professional_product_color_nonce', 'professional_product_color_nonce');
    $color = get_post_meta($post->ID, '_professional_product_color', true);
    ?>
    <p>
        <label for="professional_product_color"><?php _e('Custom Color (Hex Code):', 'westface-professional'); ?></label>
        <input type="color" id="professional_product_color" name="professional_product_color" value="<?php echo esc_attr($color ? $color : '#00d4aa'); ?>" />
    </p>
    <p class="description">
        <?php _e('Override automatic color detection with a custom color for this product.', 'westface-professional'); ?>
    </p>
    <?php
}

/**
 * Save product color meta
 */
function westface_professional_save_product_color_meta($post_id)
{
    if (!isset($_POST['professional_product_color_nonce']) || !wp_verify_nonce($_POST['professional_product_color_nonce'], 'professional_product_color_nonce')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (isset($_POST['professional_product_color'])) {
        update_post_meta($post_id, '_professional_product_color', sanitize_hex_color($_POST['professional_product_color']));
    }
}
add_action('save_post', 'westface_professional_save_product_color_meta');

/**
 * AJAX handler for quick view functionality
 */
function westface_professional_quick_view_handler()
{
    check_ajax_referer('professional_woocommerce_nonce', 'nonce');

    $product_id = intval($_POST['product_id']);
    $product = wc_get_product($product_id);

    if (!$product) {
        wp_die('Product not found');
    }

    // Return product data for quick view modal
    wp_send_json_success(array(
        'title' => $product->get_name(),
        'price' => $product->get_price_html(),
        'description' => $product->get_short_description(),
        'image' => wp_get_attachment_image_src(get_post_thumbnail_id($product_id), 'medium'),
        'permalink' => get_permalink($product_id)
    ));
}
add_action('wp_ajax_professional_quick_view', 'westface_professional_quick_view_handler');
add_action('wp_ajax_nopriv_professional_quick_view', 'westface_professional_quick_view_handler');

/**
 * AJAX handler for wishlist functionality
 */
function westface_professional_wishlist_handler()
{
    check_ajax_referer('professional_woocommerce_nonce', 'nonce');

    $product_id = intval($_POST['product_id']);
    $action = sanitize_text_field($_POST['wishlist_action']);

    // Get current wishlist from session/cookie
    $wishlist = isset($_SESSION['professional_wishlist']) ? $_SESSION['professional_wishlist'] : array();

    if ($action === 'add' && !in_array($product_id, $wishlist)) {
        $wishlist[] = $product_id;
        $message = __('Product added to wishlist', 'westface-professional');
    } elseif ($action === 'remove' && in_array($product_id, $wishlist)) {
        $wishlist = array_diff($wishlist, array($product_id));
        $message = __('Product removed from wishlist', 'westface-professional');
    }

    $_SESSION['professional_wishlist'] = $wishlist;

    wp_send_json_success(array(
        'message' => $message,
        'count' => count($wishlist)
    ));
}
add_action('wp_ajax_professional_wishlist', 'westface_professional_wishlist_handler');
add_action('wp_ajax_nopriv_professional_wishlist', 'westface_professional_wishlist_handler');

/**
 * Start session for wishlist functionality
 * DISABLED - Causing headers already sent errors
 */
/*
function westface_professional_start_session() {
    // Не запускать сессию в админке или при AJAX запросах кэширования
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    
    // Проверяем, что headers еще не отправлены
    if (headers_sent()) {
        return;
    }
    
    // Запускаем сессию только если она еще не запущена
    if (!session_id()) {
        @session_start(); // @ подавляет предупреждения
    }
}
add_action('init', 'westface_professional_start_session');
*/

/**
 * Add custom image sizes for professional templates
 */
function westface_professional_image_sizes()
{
    add_image_size('professional-product-thumb', 300, 300, true);
    add_image_size('professional-product-large', 600, 600, true);
    add_image_size('professional-category-hero', 1200, 400, true);
}
add_action('after_setup_theme', 'westface_professional_image_sizes');

/**
 * Customize WooCommerce single product tabs
 */
// function westface_professional_product_tabs($tabs) {
//     // Rename tabs
//     if (isset($tabs['description'])) {
//         $tabs['description']['title'] = __('Tuotekuvaus', 'westface-professional');
//     }
    
//     if (isset($tabs['additional_information'])) {
//         $tabs['additional_information']['title'] = __('Lisätiedot', 'westface-professional');
//     }
    
//     if (isset($tabs['reviews'])) {
//         $tabs['reviews']['title'] = __('Arvostelut', 'westface-professional');
//     }
    
//     // Add custom tab
//     $tabs['professional_info'] = array(
//         'title' => __('Tekninen tieto', 'westface-professional'),
//         'priority' => 25,
//         'callback' => 'westface_professional_info_tab_content'
//     );
    
//     return $tabs;
// }
// add_filter('woocommerce_product_tabs', 'westface_professional_product_tabs');

/**
 * Custom tab content
 */
// function westface_professional_info_tab_content() {
//     echo '<div class="professional-technical-info">';
//     echo '<h3>' . __('Tekninen tieto', 'westface-professional') . '</h3>';
//     echo '<p>' . __('Tässä voit lisätä teknisiä tietoja tuotteesta, kuten asennusohjeita, huolto-ohjeita tai muita tärkeitä tietoja.', 'westface-professional') . '</p>';
//     echo '</div>';
// }

/**
 * Remove WooCommerce generator tag
 */
remove_action('wp_head', 'wc_generator_tag');

/**
 * Optimize WooCommerce scripts loading
 */
function westface_professional_optimize_woocommerce_scripts()
{
    // Remove WooCommerce scripts on non-WooCommerce pages
    if (!is_woocommerce() && !is_cart() && !is_checkout() && !is_account_page()) {
        wp_dequeue_script('wc-cart-fragments');
        wp_dequeue_script('woocommerce');
        wp_dequeue_script('wc-add-to-cart');
    }
}
add_action('wp_enqueue_scripts', 'westface_professional_optimize_woocommerce_scripts', 99);

/**
 * Add professional schema markup for products
 */
function westface_professional_product_schema()
{
    if (is_product()) {
        global $product;

        // Ensure we have a valid product object
        if (!$product || !is_a($product, 'WC_Product')) {
            $product = wc_get_product(get_the_ID());
        }

        // Double check we have a valid product
        if (!$product || !is_a($product, 'WC_Product')) {
            return;
        }

        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->get_name(),
            'description' => $product->get_short_description() ? $product->get_short_description() : $product->get_description(),
            'offers' => array(
                '@type' => 'Offer',
                'priceCurrency' => get_woocommerce_currency(),
                'availability' => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'
            )
        );

        // Add SKU if available
        if ($product->get_sku()) {
            $schema['sku'] = $product->get_sku();
        }

        // Add price if available
        if ($product->get_price()) {
            $schema['offers']['price'] = $product->get_price();
        }

        // Add image if available
        $image_id = $product->get_image_id();
        if ($image_id) {
            $image_url = wp_get_attachment_image_url($image_id, 'full');
            if ($image_url) {
                $schema['image'] = $image_url;
            }
        }

        echo '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES) . '</script>';
    }
}
add_action('wp_head', 'westface_professional_product_schema');

/**
 * Professional theme customizer options
 */
function westface_professional_customizer($wp_customize)
{
    // Add professional section
    $wp_customize->add_section('professional_woocommerce', array(
        'title' => __('Professional WooCommerce', 'westface-professional'),
        'priority' => 120,
    ));

    // Primary color setting
    $wp_customize->add_setting('professional_primary_color', array(
        'default' => '#00d4aa',
        'sanitize_callback' => 'sanitize_hex_color',
    ));

    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'professional_primary_color', array(
        'label' => __('Primary Color', 'westface-professional'),
        'section' => 'professional_woocommerce',
        'settings' => 'professional_primary_color',
    )));

    // Products per page setting
    $wp_customize->add_setting('professional_products_per_page', array(
        'default' => 20,
        'sanitize_callback' => 'absint',
    ));

    $wp_customize->add_control('professional_products_per_page', array(
        'label' => __('Products Per Page', 'westface-professional'),
        'section' => 'professional_woocommerce',
        'type' => 'number',
        'input_attrs' => array(
            'min' => 1,
            'max' => 50,
        ),
    ));
}
add_action('customize_register', 'westface_professional_customizer');

/**
 * Output custom CSS based on customizer settings
 */
function westface_professional_custom_css()
{
    $primary_color = get_theme_mod('professional_primary_color', '#00d4aa');

    // if ($primary_color !== '#00d4aa') {
    //     echo '<style type="text/css">';
    //     echo ':root { --primary-color: ' . esc_attr($primary_color) . '; }';
    //     echo '</style>';
    // }
}
add_action('wp_head', 'westface_professional_custom_css');

// Include custom plugins only if they exist
$quote_plugin_path = get_stylesheet_directory() . '/plugins/quote-request-plugin.php';
$quiz_plugin_path = get_stylesheet_directory() . '/plugins/laminate-quiz-plugin.php';

if (file_exists($quote_plugin_path)) {
    require_once $quote_plugin_path;
}

if (file_exists($quiz_plugin_path)) {
    require_once $quiz_plugin_path;
}

$plugin_cat_imgs = get_stylesheet_directory() . '/plugins/product-cat-extra-images.php';
if (file_exists($plugin_cat_imgs)) {
    require_once $plugin_cat_imgs;
}

// Add shortcode for laminate quiz in sample request sections
function westface_add_sample_request_button()
{
    echo '<div class="sample-request-section">';
    echo '<button class="btn btn-secondary sample-quiz-btn" onclick="showLaminateQuiz();">';
    echo '<i class="fas fa-puzzle-piece"></i> Tilaa mallipalat';
    echo '</button>';
    echo '</div>';

    // Add the quiz modal
    echo '<div id="laminate-quiz-modal" class="quiz-modal-overlay" style="display: none;">';
    echo '<div class="quiz-modal-content">';
    echo '<button class="quiz-modal-close" onclick="hideLaminateQuiz();">&times;</button>';
    echo do_shortcode('[laminate_quiz]');
    echo '</div>';
    echo '</div>';

    // Add JavaScript for quiz modal
    echo '<script>
    function showLaminateQuiz() {
        document.getElementById("laminate-quiz-modal").style.display = "flex";
    }
    function hideLaminateQuiz() {
        document.getElementById("laminate-quiz-modal").style.display = "none";
    }
    </script>';
}

// Add sample request button to single product pages
add_action('woocommerce_single_product_summary', 'westface_add_sample_request_button', 35);

// Ensure Font Awesome is loaded
function westface_enqueue_font_awesome()
{
    wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css', array(), '6.0.0');
}
add_action('wp_enqueue_scripts', 'westface_enqueue_font_awesome');

// Add custom body classes for better styling
function westface_custom_body_classes($classes)
{
    if (is_woocommerce()) {
        $classes[] = 'westface-woocommerce';
    }
    if (is_shop()) {
        $classes[] = 'westface-shop';
    }
    if (is_product()) {
        $classes[] = 'westface-single-product';
    }
    if (is_product_category()) {
        $classes[] = 'westface-product-category';
    }
    return $classes;
}
add_filter('body_class', 'westface_custom_body_classes');

// Customize WooCommerce pagination
function westface_woocommerce_pagination_args($args)
{
    $args['prev_text'] = '<i class="fas fa-chevron-left"></i> Edellinen';
    $args['next_text'] = 'Seuraava <i class="fas fa-chevron-right"></i>';
    return $args;
}
add_filter('woocommerce_pagination_args', 'westface_woocommerce_pagination_args');

// Custom AJAX handler for add to cart (moved from content-single-product.php)
add_action('wp_ajax_custom_add_to_cart', 'custom_add_to_cart_handler');
add_action('wp_ajax_nopriv_custom_add_to_cart', 'custom_add_to_cart_handler');
function custom_add_to_cart_handler()
{
    // Debug: log incoming POST data
    error_log('DEBUG custom_add_to_cart_handler called');
    error_log('POST: ' . print_r($_POST, true));
    if (!isset($_POST['product_id'], $_POST['variation_id'], $_POST['quantity'])) {
        error_log('DEBUG missing data');
        wp_send_json_error(['message' => 'Missing data']);
    }
    $product_id = intval($_POST['product_id']);
    $variation_id = intval($_POST['variation_id']);
    $quantity = intval($_POST['quantity']);
    $attributes = isset($_POST['attributes']) ? (array) $_POST['attributes'] : array();
    error_log("DEBUG product_id=$product_id, variation_id=$variation_id, quantity=$quantity");
    $cart = WC()->cart;
    if (!$cart) {
        error_log('DEBUG WC()->cart not available');
        wp_send_json_error(['message' => 'Cart not available']);
    }
    $result = $cart->add_to_cart($product_id, $quantity, $variation_id, $attributes);
    error_log('DEBUG add_to_cart result: ' . print_r($result, true));
    if ($result) {
        // Return fragments for cart update
        WC_AJAX::get_refreshed_fragments();
    } else {
        error_log('DEBUG Could not add to cart');
        wp_send_json_error(['message' => 'Could not add to cart']);
    }
    wp_die();
}

// Add this to the end of your theme's functions.php file
require_once get_template_directory() . '/custom-add-to-cart-functions.php';
require_once get_template_directory() . '/wf-ajax-functions.php';

require_once get_template_directory() . '/helpers-format.php';
require_once get_template_directory() . '/woocommerce-actions.php';
require_once get_template_directory() . '/wishlist-actions.php';
require_once get_template_directory() . '/wf-wishlist-compare-control.php';
require_once get_template_directory() . '/wf-wishlist-template-override.php';

// Подключаем исправление для отображения атрибутов на странице сравнения
require_once get_template_directory() . '/wishlist-compare-fix.php';

// Подключаем табличную версию страницы сравнения
require_once get_template_directory() . '/compare-table-template.php';

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('wishlist-custom-styles', get_template_directory_uri() . '/css/wishlist.css?' . time());
});

// Include WestFace Product Menu functionality
require_once get_template_directory() . '/includes/class-wf-product-menu-walker.php';
require_once get_template_directory() . '/includes/class-wf-product-menu-admin.php';

/**
 * Fallback for product menu when no menu is assigned
 */
function wf_product_menu_fallback($args)
{
    // Check if we're in admin or if a menu exists
    if (is_admin()) {
        return false;
    }

    // Display a helpful message for administrators
    if (current_user_can('manage_options')) {
        echo '<div class="wf-menu-fallback" style="padding: 20px; background: #f0f0f0; border: 1px dashed #ccc; text-align: center;">';
        echo '<p><strong>' . esc_html__('Product Menu Not Set', 'westface-professional') . '</strong></p>';
        echo '<p>' . esc_html__('Please go to Appearance > Menus and assign a menu to the "Product Navigation Menu" location.', 'westface-professional') . '</p>';
        echo '<a href="' . admin_url('nav-menus.php') . '" class="button button-primary">' . esc_html__('Manage Menus', 'westface-professional') . '</a>';
        echo '</div>';
    } else {
        // For regular visitors, show nothing or a simple message
        echo '<nav class="wf-product-nav container">';
        echo '<ul class="wf-nav-list">';
        echo '<li class="wf-nav-item">';
        echo '<span class="wf-nav-link">' . esc_html__('Navigation menu is being updated...', 'westface-professional') . '</span>';
        echo '</li>';
        echo '</ul>';
        // Keep the mobile menu toggle
        echo '<button class="wf-mobile-menu-toggle" aria-label="' . esc_attr__('Avaa tuotevalikko', 'westface-professional') . '">';
        echo '<i class="fas fa-bars"></i>';
        echo '<span>' . esc_html__('Tuotteet', 'westface-professional') . '</span>';
        echo '</button>';
        echo '</nav>';
    }
}

/**
 * Add helpful admin notice for menu setup
 */
function wf_product_menu_admin_notice()
{
    $screen = get_current_screen();
    if ($screen->id === 'nav-menus') {
        $locations = get_theme_mod('nav_menu_locations');
        if (empty($locations['product_menu'])) {
            echo '<div class="notice notice-info is-dismissible">';
            echo '<p><strong>' . esc_html__('WestFace Product Menu', 'westface-professional') . '</strong></p>';
            echo '<p>' . esc_html__('Don\'t forget to assign a menu to the "Product Navigation Menu" location to display your product categories with custom icons.', 'westface-professional') . '</p>';
            echo '</div>';
        }
    }
}
add_action('admin_notices', 'wf_product_menu_admin_notice');

/**
 * Helper function to check if product menu has items
 */
function wf_has_product_menu()
{
    $locations = get_nav_menu_locations();
    $menu_id = isset($locations['product_menu']) ? $locations['product_menu'] : 0;
    return $menu_id && wp_get_nav_menu_items($menu_id);
}

/**
 * Исправляет позицию wishlist элемента в меню
 * Перемещает wishlist ссылку на первый уровень меню
 */
function westface_fix_wishlist_menu_position($items, $args)
{
    // Работаем только с основным меню
    if ($args->theme_location !== 'primary') {
        return $items;
    }

    // Ищем wishlist элемент в структуре меню
    $pattern = '/<li[^>]*class="[^"]*thwwc-menu-item[^"]*"[^>]*>.*?<\/li>/s';

    if (preg_match($pattern, $items, $matches)) {
        $wishlist_item = $matches[0];

        // Проверяем, что это не элемент сравнения
        if ($wishlist_item && strpos($wishlist_item, 'thwwc-compare-menu-item') === false) {
            // Удаляем wishlist элемент из текущей позиции
            $items = preg_replace($pattern, '', $items, 1);

            // Ищем позицию для вставки (после Shop элемента)
            $shop_pattern = '/<li[^>]*id="menu-item-125658"[^>]*>.*?<\/li>/s';

            if (preg_match($shop_pattern, $items)) {
                // Вставляем wishlist после Shop
                $items = preg_replace($shop_pattern, '$0' . $wishlist_item, $items, 1);
            } else {
                // Если Shop не найден, добавляем в конец перед compare
                $compare_pattern = '/<li[^>]*class="[^"]*thwwc-compare-menu-item[^"]*"[^>]*>.*?<\/li>/s';
                if (preg_match($compare_pattern, $items)) {
                    $items = preg_replace($compare_pattern, $wishlist_item . '$0', $items, 1);
                } else {
                    // Если compare тоже не найден, добавляем в конец
                    $items .= $wishlist_item;
                }
            }
        }
    }

    return $items;
}
add_filter('wp_nav_menu_items', 'westface_fix_wishlist_menu_position', 99, 2);

/**
 * Удаляет wishlist элемент из подменю через DOM манипуляции
 */
function westface_remove_wishlist_from_submenu()
{
    if (!is_admin()) {
    ?>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function() {
                // Удаляем wishlist элементы из подменю
                const submenuWishlistItems = document.querySelectorAll('.sub-menu .thwwc-menu-item:not(.thwwc-compare-menu-item)');
                submenuWishlistItems.forEach(function(item) {
                    item.remove();
                });
            });
        </script>
    <?php
    }
}
add_action('wp_footer', 'westface_remove_wishlist_from_submenu');

/**
 * Add custom meta boxes for Referenssit posts
 */
function westface_add_referenssit_meta_boxes()
{
    add_meta_box(
        'referenssit_hero_summary',
        __('Hero Summary', 'westface-professional'),
        'westface_referenssit_hero_summary_callback',
        'post',
        'normal',
        'high'
    );

    add_meta_box(
        'referenssit_project_details',
        __('Project Details', 'westface-professional'),
        'westface_referenssit_project_details_callback',
        'post',
        'normal',
        'high'
    );

    add_meta_box(
        'referenssit_challenge',
        __('Challenge Section', 'westface-professional'),
        'westface_referenssit_challenge_callback',
        'post',
        'normal',
        'high'
    );

    add_meta_box(
        'referenssit_hero_overlay',
        __('Hero Overlay Image', 'westface-professional'),
        'westface_referenssit_hero_overlay_callback',
        'post',
        'normal',
        'high'
    );
}

// Only add meta boxes for posts in Referenssit category
function westface_conditionally_add_referenssit_meta_boxes()
{
    global $post;
    if ($post && has_category('referenssit', $post)) {
        westface_add_referenssit_meta_boxes();
    }
}
add_action('add_meta_boxes', 'westface_conditionally_add_referenssit_meta_boxes');

/**
 * Hero Summary meta box callback
 */
function westface_referenssit_hero_summary_callback($post)
{
    wp_nonce_field('referenssit_meta_nonce', 'referenssit_meta_nonce');
    $hero_summary = get_post_meta($post->ID, '_referenssit_hero_summary', true);
    ?>
    <p>
        <label for="referenssit_hero_summary"><?php _e('Hero Summary Text:', 'westface-professional'); ?></label><br>
        <textarea name="referenssit_hero_summary" id="referenssit_hero_summary" rows="4" cols="50" style="width: 100%;"><?php echo esc_textarea($hero_summary); ?></textarea>
    </p>
    <p class="description"><?php _e('Enter the hero summary paragraph for this case study.', 'westface-professional'); ?></p>
<?php
}

/**
 * Project Details meta box callback
 */
function westface_referenssit_project_details_callback($post)
{
    $location = get_post_meta($post->ID, '_referenssit_location', true);
    $project_type = get_post_meta($post->ID, '_referenssit_project_type', true);
    $duration = get_post_meta($post->ID, '_referenssit_duration', true);
    $team_info = get_post_meta($post->ID, '_referenssit_team_info', true);
    $tools_used = get_post_meta($post->ID, '_referenssit_tools_used', true);
?>
    <table class="form-table">
        <tr>
            <th><label for="referenssit_location"><?php _e('SIJAINTI:', 'westface-professional'); ?></label></th>
            <td><input type="text" name="referenssit_location" id="referenssit_location" value="<?php echo esc_attr($location); ?>" style="width: 100%;"></td>
        </tr>
        <tr>
            <th><label for="referenssit_project_type"><?php _e('TOTEUTUS:', 'westface-professional'); ?></label></th>
            <td><input type="text" name="referenssit_project_type" id="referenssit_project_type" value="<?php echo esc_attr($project_type); ?>" style="width: 100%;"></td>
        </tr>
        <tr>
            <th><label for="referenssit_duration"><?php _e('VUOSI:', 'westface-professional'); ?></label></th>
            <td><input type="text" name="referenssit_duration" id="referenssit_duration" value="<?php echo esc_attr($duration); ?>" style="width: 100%;"></td>
        </tr>
        <tr>
            <th><label for="referenssit_team_info"><?php _e('LAAJUUS:', 'westface-professional'); ?></label></th>
            <td><input type="text" name="referenssit_team_info" id="referenssit_team_info" value="<?php echo esc_attr($team_info); ?>" style="width: 100%;"></td>
        </tr>
        <tr>
            <th><label for="referenssit_tools_used"><?php _e('MITTAKAAVA:', 'westface-professional'); ?></label></th>
            <td><input type="text" name="referenssit_tools_used" id="referenssit_tools_used" value="<?php echo esc_attr($tools_used); ?>" style="width: 100%;"></td>
        </tr>
    </table>
<?php
}

/**
 * Challenge Section meta box callback
 */
function westface_referenssit_challenge_callback($post)
{
    $challenge_intro = get_post_meta($post->ID, '_referenssit_challenge_intro', true);
    $challenge_list = get_post_meta($post->ID, '_referenssit_challenge_list', true);
    $challenge_quote = get_post_meta($post->ID, '_referenssit_challenge_quote', true);
    $challenge_author = get_post_meta($post->ID, '_referenssit_challenge_author', true);
?>
    <p>
        <label for="referenssit_challenge_intro"><?php _e('Challenge Introduction:', 'westface-professional'); ?></label><br>
        <textarea name="referenssit_challenge_intro" id="referenssit_challenge_intro" rows="3" cols="50" style="width: 100%;"><?php echo esc_textarea($challenge_intro); ?></textarea>
    </p>

    <p>
        <label for="referenssit_challenge_list"><?php _e('Challenge List (one per line):', 'westface-professional'); ?></label><br>
        <textarea name="referenssit_challenge_list" id="referenssit_challenge_list" rows="6" cols="50" style="width: 100%;"><?php echo esc_textarea($challenge_list); ?></textarea>
        <span class="description"><?php _e('Enter each challenge on a new line. Format: <strong>Title:</strong> Description', 'westface-professional'); ?></span>
    </p>

    <p>
        <label for="referenssit_challenge_quote"><?php _e('Challenge Quote:', 'westface-professional'); ?></label><br>
        <textarea name="referenssit_challenge_quote" id="referenssit_challenge_quote" rows="3" cols="50" style="width: 100%;"><?php echo esc_textarea($challenge_quote); ?></textarea>
    </p>

    <p>
        <label for="referenssit_challenge_author"><?php _e('Quote Author:', 'westface-professional'); ?></label><br>
        <input type="text" name="referenssit_challenge_author" id="referenssit_challenge_author" value="<?php echo esc_attr($challenge_author); ?>" style="width: 100%;">
    </p>
<?php
}

/**
 * Hero Overlay Image meta box callback
 */
function westface_referenssit_hero_overlay_callback($post)
{
    $hero_overlay_image = get_post_meta($post->ID, '_referenssit_hero_overlay_image', true);
?>
    <p>
        <label for="referenssit_hero_overlay_image"><?php _e('Hero Overlay Image URL:', 'westface-professional'); ?></label><br>
        <input type="url" name="referenssit_hero_overlay_image" id="referenssit_hero_overlay_image" value="<?php echo esc_attr($hero_overlay_image); ?>" style="width: 100%;" placeholder="https://wf.gromi.fi/wp-content/uploads/2025/10/Modern_20Residential_20Tower_20with_20Greenery.png" />
    </p>
    <p class="description"><?php _e('Enter the URL for the hero overlay background image. This will be used as the background image for the .hero-overlay CSS class.', 'westface-professional'); ?></p>
    <?php
}

/**
 * Save Referenssit meta box data
 */
function westface_save_referenssit_meta($post_id)
{
    if (!isset($_POST['referenssit_meta_nonce']) || !wp_verify_nonce($_POST['referenssit_meta_nonce'], 'referenssit_meta_nonce')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // Save hero summary
    if (isset($_POST['referenssit_hero_summary'])) {
        update_post_meta($post_id, '_referenssit_hero_summary', sanitize_textarea_field($_POST['referenssit_hero_summary']));
    }

    // Save project details
    $project_fields = array('location', 'project_type', 'duration', 'team_info', 'tools_used');
    foreach ($project_fields as $field) {
        if (isset($_POST['referenssit_' . $field])) {
            update_post_meta($post_id, '_referenssit_' . $field, sanitize_text_field($_POST['referenssit_' . $field]));
        }
    }

    // Save challenge section
    $challenge_fields = array('challenge_intro', 'challenge_list', 'challenge_quote', 'challenge_author');
    foreach ($challenge_fields as $field) {
        if (isset($_POST['referenssit_' . $field])) {
            if ($field === 'challenge_intro' || $field === 'challenge_list' || $field === 'challenge_quote') {
                update_post_meta($post_id, '_referenssit_' . $field, sanitize_textarea_field($_POST['referenssit_' . $field]));
            } else {
                update_post_meta($post_id, '_referenssit_' . $field, sanitize_text_field($_POST['referenssit_' . $field]));
            }
        }
    }

    // Save hero overlay image
    if (isset($_POST['referenssit_hero_overlay_image'])) {
        update_post_meta($post_id, '_referenssit_hero_overlay_image', esc_url_raw($_POST['referenssit_hero_overlay_image']));
    }
}
add_action('save_post', 'westface_save_referenssit_meta');

/**
 * Filter content for Referenssit posts to display custom fields
 */
function westface_display_referenssit_content($content)
{
    if (is_single() && has_category('referenssit')) {
        $hero_summary = get_post_meta(get_the_ID(), '_referenssit_hero_summary', true);
        $hero_overlay_image = get_post_meta(get_the_ID(), '_referenssit_hero_overlay_image', true);
        $custom_content = '';

        // Add hero overlay CSS if image is provided
        if ($hero_overlay_image) {
            $custom_content .= '<style>.hero-overlay:before {background:unset} .hero-overlay { background: url(' . esc_url($hero_overlay_image) . ') center no-repeat; background-size: cover; }</style>';
        }

        // Add hero summary
        if ($hero_summary) {
            $custom_content .= '<div class="hero-summary has-text-align-center">';
            $custom_content .= '<p class="lead-paragraph">' . wp_kses_post($hero_summary) . '</p>';
            $custom_content .= '</div>';
        }

        // Add project details
        $custom_content .= westface_get_project_details_html();

        // Add challenge section
        $custom_content .= westface_get_challenge_section_html();

        // Add custom content before the main Gutenberg content
        return $custom_content . $content;
    }

    return $content;
}
add_filter('the_content', 'westface_display_referenssit_content');

/**
 * Generate project details HTML
 */
function westface_get_project_details_html()
{
    $location = get_post_meta(get_the_ID(), '_referenssit_location', true);
    $project_type = get_post_meta(get_the_ID(), '_referenssit_project_type', true);
    $duration = get_post_meta(get_the_ID(), '_referenssit_duration', true);
    $team_info = get_post_meta(get_the_ID(), '_referenssit_team_info', true);
    $tools_used = get_post_meta(get_the_ID(), '_referenssit_tools_used', true);

    $html = '<div class="project-details">';
    $html .= '';
    $html .= '<div class="details-grid">';

    if ($location) {
        $html .= '<div class="detail-item"><strong>SIJAINTI</strong> ' . esc_html($location) . '</div>';
    }
    if ($project_type) {
        $html .= '<div class="detail-item"><strong>TOTEUTUS</strong> ' . esc_html($project_type) . '</div>';
    }
    if ($duration) {
        $html .= '<div class="detail-item"><strong>VUOSI</strong> ' . esc_html($duration) . '</div>';
    }
    if ($team_info) {
        $html .= '<div class="detail-item"><strong>LAAJUUS</strong> ' . esc_html($team_info) . '</div>';
    }
    if ($tools_used) {
        $html .= '<div class="detail-item"><strong>MITTAKAAVA</strong> ' . esc_html($tools_used) . '</div>';
    }

    $html .= '</div></div>';

    return $html;
}

/**
 * Generate challenge section HTML
 */
function westface_get_challenge_section_html()
{
    $challenge_intro = get_post_meta(get_the_ID(), '_referenssit_challenge_intro', true);
    $challenge_list = get_post_meta(get_the_ID(), '_referenssit_challenge_list', true);
    $challenge_quote = get_post_meta(get_the_ID(), '_referenssit_challenge_quote', true);
    $challenge_author = get_post_meta(get_the_ID(), '_referenssit_challenge_author', true);
}

/**
 * =============================================================================
 * WOOCOMMERCE PERMALINK COLLISION FIX
 * =============================================================================
 * 
 * This section resolves the conflict between the shop page (/shop/) 
 * and product category base (shop) that causes 404 errors.
 * 
 * After adding this code:
 * 1. Go to WP Admin > Settings > Permalinks
 * 2. Set "Product category base" to: shop
 * 3. Set "Custom Base" to: /shop/%product_cat%/
 * 4. Click "Save Changes" to flush rewrite rules
 * 
 * Result URLs:
 * - Shop page: example.com/shop/
 * - Category: example.com/shop/category-name/
 * - Subcategory: example.com/shop/parent-cat/sub-cat/
 * - Deep subcategory: example.com/shop/parent-cat/sub-cat/deep-cat/
 * - Product: example.com/shop/category-path/product-name/
 * =============================================================================
 */

/**
 * Helper function to get full category path including parent categories
 */
function westface_get_category_path($category)
{
    if (!$category) {
        return '';
    }

    $path_parts = array();
    $current_category = $category;

    // Build path from child to parent
    while ($current_category && !is_wp_error($current_category)) {
        array_unshift($path_parts, $current_category->slug);

        if ($current_category->parent == 0) {
            break;
        }

        $parent_term = get_term($current_category->parent, 'product_cat');
        if (is_wp_error($parent_term)) {
            break;
        }
        $current_category = $parent_term;
    }

    return implode('/', $path_parts);
}

/**
 * Helper function to find category by nested path
 */
function westface_get_category_by_path($path)
{
    if (!$path) {
        return null;
    }

    $path_parts = explode('/', trim($path, '/'));

    // Try to find the exact category by building from parent to child
    $parent_id = 0;
    $found_category = null;

    foreach ($path_parts as $slug) {
        $category = get_term_by('slug', $slug, 'product_cat');

        if ($category && !is_wp_error($category) && $category->parent == $parent_id) {
            $found_category = $category;
            $parent_id = $category->term_id;
        } else {
            // Try to find with correct parent
            $categories = get_terms(array(
                'taxonomy' => 'product_cat',
                'slug' => $slug,
                'parent' => $parent_id,
                'hide_empty' => false
            ));

            // Check if get_terms returned an error
            if (is_wp_error($categories)) {
                return null;
            }

            if (!empty($categories) && is_array($categories)) {
                $found_category = $categories[0];
                $parent_id = $found_category->term_id;
            } else {
                // Path doesn't match exactly, return null
                return null;
            }
        }
    }

    return $found_category;
}

/**
 * Fix WooCommerce permalink collision between shop page and category base
 */
function westface_fix_woocommerce_permalink_collision()
{
    // Only run on frontend and when WooCommerce is active
    if (is_admin() || !class_exists('WooCommerce')) {
        return;
    }

    // Get the shop page ID
    $shop_page_id = wc_get_page_id('shop');
    if (!$shop_page_id) {
        return;
    }

    // Get the current request URI
    $request_uri = trim($_SERVER['REQUEST_URI'], '/');
    $shop_slug = get_post_field('post_name', $shop_page_id);

    // If accessing exactly /shop/, ensure it goes to shop page
    if ($request_uri === $shop_slug) {
        return; // Let WordPress handle this normally
    }

    // If it's /shop/something/, check if it's a category or product
    if (strpos($request_uri, $shop_slug . '/') === 0) {
        $path_after_shop = substr($request_uri, strlen($shop_slug) + 1);
        $path_parts = explode('/', trim($path_after_shop, '/'));

        if (!empty($path_parts[0])) {
            // Check if the last part is a product
            $last_part = end($path_parts);
            $potential_product = get_page_by_path($last_part, OBJECT, 'product');

            if ($potential_product) {
                // It's a product, let WooCommerce handle it
                return;
            }

            // Check if it's a category path by trying to build the path
            $full_path = implode('/', $path_parts);
            $category = westface_get_category_by_path($full_path);

            if ($category && !is_wp_error($category)) {
                // It's a category path, let WooCommerce handle it
                return;
            }

            // Check if removing the last part gives us a valid category (for products)
            if (count($path_parts) > 1) {
                array_pop($path_parts); // Remove last part
                $category_path = implode('/', $path_parts);
                $category = westface_get_category_by_path($category_path);

                if ($category && !is_wp_error($category) && $potential_product) {
                    // It's a product in a category, let WooCommerce handle it
                    return;
                }
            }
        }
    }
}
// DISABLED - Causing homepage redirects
// add_action('init', 'westface_fix_woocommerce_permalink_collision', 1);

/**
 * Custom rewrite rules for shop/category structure
 */
function westface_add_shop_category_rewrite_rules()
{
    if (!class_exists('WooCommerce')) {
        return;
    }

    $shop_page_id = wc_get_page_id('shop');
    if (!$shop_page_id) {
        return;
    }

    $shop_slug = get_post_field('post_name', $shop_page_id);

    // Add rewrite rules for nested categories with pagination
    add_rewrite_rule(
        '^' . $shop_slug . '/(.+)/page/([0-9]+)/?$',
        'index.php?westface_category_path=$matches[1]&paged=$matches[2]',
        'top'
    );

    // Add rewrite rule for products with infinite nested categories: shop/cat1/cat2/.../catN/product-name
    add_rewrite_rule(
        '^' . $shop_slug . '/(.+)/([^/]+)/?$',
        'index.php?westface_category_path=$matches[1]&westface_product_name=$matches[2]',
        'top'
    );

    // Add rewrite rule for categories only: shop/cat1/cat2/cat3 (when it ends with trailing slash)
    add_rewrite_rule(
        '^' . $shop_slug . '/([^/]+(?:/[^/]+)*)/??$',
        'index.php?westface_category_path=$matches[1]',
        'top'
    );

    // Add rewrite rule for shop page itself
    add_rewrite_rule(
        '^' . $shop_slug . '/?$',
        'index.php?page_id=' . $shop_page_id,
        'top'
    );

    // Add rewrite rule for shop pagination
    add_rewrite_rule(
        '^' . $shop_slug . '/page/([0-9]+)/?$',
        'index.php?page_id=' . $shop_page_id . '&paged=$matches[1]',
        'top'
    );
}
// DISABLED - Causing URL conflicts
// add_action('init', 'westface_add_shop_category_rewrite_rules', 10);

/**
 * Parse nested category URLs for WooCommerce with infinite subcategories
 */
function westface_parse_nested_category_request($query_vars)
{
    // Handle custom westface query vars
    if (isset($query_vars['westface_category_path']) || isset($query_vars['westface_product_name'])) {
        $category_path = isset($query_vars['westface_category_path']) ? $query_vars['westface_category_path'] : '';
        $product_name = isset($query_vars['westface_product_name']) ? $query_vars['westface_product_name'] : '';

        // If we have a product name, check if it's actually a product
        if ($product_name) {
            $product = get_page_by_path($product_name, OBJECT, 'product');

            if ($product) {
                // It's a product - set up product query
                $query_vars['product'] = $product_name;
                $query_vars['post_type'] = 'product';
                $query_vars['name'] = $product_name;

                // Clean up custom vars
                unset($query_vars['westface_category_path']);
                unset($query_vars['westface_product_name']);
            } else {
                // It's not a product, treat the whole path as category
                $full_category_path = $category_path . '/' . $product_name;
                $category = westface_get_category_by_path($full_category_path);

                if ($category && !is_wp_error($category)) {
                    $query_vars['product_cat'] = $category->slug;
                    $query_vars['taxonomy'] = 'product_cat';
                    $query_vars['term'] = $category->slug;
                }

                // Clean up custom vars
                unset($query_vars['westface_category_path']);
                unset($query_vars['westface_product_name']);
            }
        } else if ($category_path) {
            // Only category path - it's a category page
            $category = westface_get_category_by_path($category_path);

            if ($category && !is_wp_error($category)) {
                $query_vars['product_cat'] = $category->slug;
                $query_vars['taxonomy'] = 'product_cat';
                $query_vars['term'] = $category->slug;
            }

            // Clean up custom vars
            unset($query_vars['westface_category_path']);
        }
    }

    // Handle legacy product_cat queries
    if (isset($query_vars['product_cat'])) {
        $category_path = $query_vars['product_cat'];

        // If it contains slashes, it's a nested category path
        if (strpos($category_path, '/') !== false) {
            $category = westface_get_category_by_path($category_path);

            if ($category && !is_wp_error($category)) {
                // Set the category to the deepest one
                $query_vars['product_cat'] = $category->slug;
                // Also set the term for proper query handling
                $query_vars['term'] = $category->slug;
                $query_vars['taxonomy'] = 'product_cat';
            }
        }
    }

    return $query_vars;
}
// DISABLED - Interfering with normal WooCommerce URLs
// add_filter('request', 'westface_parse_nested_category_request');

/**
 * Ensure proper query handling for shop/category URLs
 */
function westface_handle_shop_category_query($query)
{
    if (is_admin() || !$query->is_main_query()) {
        return;
    }

    // Handle shop page with pagination
    if ($query->is_page() && $query->get('page_id') == wc_get_page_id('shop')) {
        $query->set('post_type', 'product');
        $query->set('wc_query', 'product_query');
        $query->is_home = false;
        $query->is_page = false;
        $query->is_singular = false;
        $query->is_post_type_archive = true;
    }

    // Handle single product queries
    if ($query->get('product') || $query->get('name')) {
        $product_slug = $query->get('product') ?: $query->get('name');
        $product = get_page_by_path($product_slug, OBJECT, 'product');

        if ($product) {
            $query->set('post_type', 'product');
            $query->set('p', $product->ID);
            $query->is_home = false;
            $query->is_singular = true;
            $query->is_single = true;
        }
    }

    // Handle product category queries (including nested categories)
    if ($query->get('product_cat')) {
        $category_path = $query->get('product_cat');

        // Find the category by path or slug
        $category = null;
        if (strpos($category_path, '/') !== false) {
            $category = westface_get_category_by_path($category_path);
        } else {
            $category = get_term_by('slug', $category_path, 'product_cat');
        }

        if ($category) {
            $query->set('product_cat', $category->slug);
            // Set the tax_query for proper filtering
            $query->set('tax_query', array(
                array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $category->term_id,
                )
            ));
        }

        $query->set('post_type', 'product');
        $query->is_home = false;
        $query->is_tax = true;
        $query->is_archive = true;
    }
}
// DISABLED - Modifying WooCommerce queries incorrectly
// add_action('pre_get_posts', 'westface_handle_shop_category_query', 1);

/**
 * Fix canonical URLs for shop/category structure
 */
function westface_fix_shop_category_canonical($canonical_url, $post)
{
    if (!class_exists('WooCommerce') || !is_woocommerce()) {
        return $canonical_url;
    }

    $shop_page_id = wc_get_page_id('shop');
    $shop_slug = get_post_field('post_name', $shop_page_id);

    // Fix category canonical URLs
    if (is_product_category()) {
        $term = get_queried_object();
        if ($term && isset($term->slug)) {
            $category_path = westface_get_category_path($term);
            return home_url('/' . $shop_slug . '/' . $category_path . '/');
        }
    }

    // Fix single product canonical URLs
    if (is_product()) {
        global $post;
        $product_categories = get_the_terms($post->ID, 'product_cat');
        if ($product_categories && !is_wp_error($product_categories)) {
            $primary_category = $product_categories[0];
            $category_path = westface_get_category_path($primary_category);
            return home_url('/' . $shop_slug . '/' . $category_path . '/' . $post->post_name . '/');
        }
    }

    return $canonical_url;
}
// DISABLED - Interfering with normal URLs
// add_filter('get_canonical_url', 'westface_fix_shop_category_canonical', 10, 2);

/**
 * Update WooCommerce product permalinks to include category
 */
function westface_custom_product_permalink($permalink, $post, $leavename)
{
    if (!class_exists('WooCommerce') || $post->post_type !== 'product') {
        return $permalink;
    }

    $shop_page_id = wc_get_page_id('shop');
    $shop_slug = get_post_field('post_name', $shop_page_id);

    // Get product categories
    $product_categories = get_the_terms($post->ID, 'product_cat');

    if ($product_categories && !is_wp_error($product_categories)) {
        $primary_category = $product_categories[0];
        $category_path = westface_get_category_path($primary_category);

        // Replace %product_cat% with actual category path
        if (strpos($permalink, '%product_cat%') !== false) {
            $permalink = str_replace('%product_cat%', $category_path, $permalink);
        } else {
            // Fallback: construct the URL manually
            $permalink = home_url('/' . $shop_slug . '/' . $category_path . '/' . $post->post_name . '/');
        }
    }

    return $permalink;
}
// DISABLED - Interfering with WooCommerce product URLs
// add_filter('post_link', 'westface_custom_product_permalink', 10, 3);
// add_filter('post_type_link', 'westface_custom_product_permalink', 10, 3);

/**
 * Fix WooCommerce breadcrumbs for shop/category structure
 */
function westface_fix_woocommerce_breadcrumbs($crumbs, $breadcrumb)
{
    if (!class_exists('WooCommerce')) {
        return $crumbs;
    }

    $shop_page_id = wc_get_page_id('shop');
    $shop_slug = get_post_field('post_name', $shop_page_id);

    // Update shop URL in breadcrumbs
    foreach ($crumbs as $key => $crumb) {
        if (isset($crumb[1]) && $crumb[1] === wc_get_page_permalink('shop')) {
            $crumbs[$key][1] = home_url('/' . $shop_slug . '/');
        }
    }

    return $crumbs;
}
// DISABLED - Let WooCommerce handle breadcrumbs normally
// add_filter('woocommerce_get_breadcrumb', 'westface_fix_woocommerce_breadcrumbs', 10, 2);

/**
 * Force flush rewrite rules when needed
 */
function westface_flush_rewrite_rules_on_activation()
{
    westface_add_shop_category_rewrite_rules();
    flush_rewrite_rules();
}

/**
 * Admin notice to remind about flushing rewrite rules
 */
function westface_permalink_admin_notice()
{
    $screen = get_current_screen();
    if ($screen && $screen->id === 'options-permalink') {
    ?>
        <div class="notice notice-info">
            <p><strong>WestFace Permalink Fix:</strong> After changing WooCommerce permalink settings, make sure to click "Save Changes" to flush rewrite rules. For the shop/category structure to work properly, set:</p>
            <ul>
                <li><strong>Product category base:</strong> shop</li>
                <li><strong>Custom Base:</strong> /shop/%product_cat%/</li>
            </ul>
        </div>
    <?php
    }
}
add_action('admin_notices', 'westface_permalink_admin_notice');

/**
 * Manual flush rewrite rules function (for debugging)
 * Call this function if URLs are not working: westface_manual_flush_rewrite_rules();
 */
function westface_manual_flush_rewrite_rules()
{
    westface_add_shop_category_rewrite_rules();
    flush_rewrite_rules(true); // Hard flush

    // Log for debugging
    if (current_user_can('manage_options')) {
        error_log('WestFace: Rewrite rules manually flushed');
    }
}

/**
 * AJAX handler to flush rewrite rules from admin
 */
function westface_ajax_flush_rewrite_rules()
{
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    check_ajax_referer('westface_flush_rules', 'nonce');

    westface_manual_flush_rewrite_rules();

    wp_send_json_success('Rewrite rules flushed successfully');
}
add_action('wp_ajax_westface_flush_rewrite_rules', 'westface_ajax_flush_rewrite_rules');

/**
 * Add flush rewrite rules button to admin bar (for administrators)
 */
function westface_add_flush_rules_admin_bar($wp_admin_bar)
{
    if (!current_user_can('manage_options') || is_admin()) {
        return;
    }

    $wp_admin_bar->add_node(array(
        'id' => 'westface-flush-rules',
        'title' => 'Flush Permalink Rules',
        'href' => '#',
        'meta' => array(
            'onclick' => 'westfaceFlushRules(); return false;'
        )
    ));
}
add_action('admin_bar_menu', 'westface_add_flush_rules_admin_bar', 999);

/**
 * Add JavaScript for admin bar flush button
 */
function westface_flush_rules_admin_script()
{
    if (!current_user_can('manage_options') || is_admin()) {
        return;
    }
    ?>
    <script>
        function westfaceFlushRules() {
            if (confirm('Flush permalink rules? This may take a moment.')) {
                fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'action=westface_flush_rewrite_rules&nonce=<?php echo wp_create_nonce('westface_flush_rules'); ?>'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Permalink rules flushed successfully!');
                            location.reload();
                        } else {
                            alert('Error flushing rules. Check console for details.');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error flushing rules. Check console for details.');
                    });
            }
        }
    </script>
<?php
}
add_action('wp_footer', 'westface_flush_rules_admin_script');

/**
 * ESSENTIAL: WooCommerce category rewrite rules with unlimited depth
 * This ensures /shop/category-name/ URLs work properly for any level of nesting
 */
function westface_add_basic_category_rules()
{
    if (!class_exists('WooCommerce')) {
        return;
    }

    // Category pagination: /shop/category/path/page/N/
    add_rewrite_rule(
        '^shop/(.+)/page/([0-9]+)/?$',
        'index.php?product_cat=$matches[1]&paged=$matches[2]',
        'top'
    );

    // Generic handler for /shop/path/segment/ - let the parse function determine if it's a product or category
    add_rewrite_rule(
        '^shop/([^/]+(?:/[^/]+)*)/?$',
        'index.php?westface_shop_path=$matches[1]',
        'top'
    );
}
add_action('init', 'westface_add_basic_category_rules');

/**
 * Add custom query var for shop path handling
 */
function westface_add_query_vars($vars)
{
    $vars[] = 'westface_shop_path';
    return $vars;
}
add_filter('query_vars', 'westface_add_query_vars');

/**
 * Handle shop URLs by determining if they're products or categories
 */
function westface_parse_shop_path($query)
{
    if (is_admin() || !$query->is_main_query()) {
        return;
    }

    // Handle our custom shop path query var
    $shop_path = $query->get('westface_shop_path');
    if (!$shop_path) {
        // Also handle standard product_cat with nested paths
        $product_cat = $query->get('product_cat');
        if ($product_cat && strpos($product_cat, '/') !== false) {
            $shop_path = $product_cat;
        }
    }

    if ($shop_path) {
        $path_parts = explode('/', trim($shop_path, '/'));
        $final_slug = end($path_parts);

        // First, check if the final slug is a product
        $product = get_page_by_path($final_slug, OBJECT, 'product');

        if ($product) {
            // It's a product - set up product query
            $query->set('post_type', 'product');
            $query->set('name', $final_slug);
            $query->set('westface_shop_path', ''); // Clear our custom var
            $query->is_singular = true;
            $query->is_single = true;
            $query->is_home = false;
            $query->is_archive = false;
        } else {
            // Check if it's a category by testing the final slug
            $category = get_term_by('slug', $final_slug, 'product_cat');

            if ($category && !is_wp_error($category)) {
                // It's a category - set up category query
                $query->set('product_cat', $final_slug);
                $query->set('post_type', 'product');
                $query->set('tax_query', array(
                    array(
                        'taxonomy' => 'product_cat',
                        'field' => 'slug',
                        'terms' => $final_slug
                    )
                ));
                $query->set('westface_shop_path', ''); // Clear our custom var
                $query->is_tax = true;
                $query->is_archive = true;
                $query->is_home = false;
            } else {
                // Try to find category by full path (nested categories)
                $found_category = westface_get_category_by_path($shop_path);
                if ($found_category && !is_wp_error($found_category)) {
                    $query->set('product_cat', $found_category->slug);
                    $query->set('post_type', 'product');
                    $query->set('tax_query', array(
                        array(
                            'taxonomy' => 'product_cat',
                            'field' => 'slug',
                            'terms' => $found_category->slug
                        )
                    ));
                    $query->set('westface_shop_path', ''); // Clear our custom var
                    $query->is_tax = true;
                    $query->is_archive = true;
                    $query->is_home = false;
                }
            }
        }
    }
}
add_action('pre_get_posts', 'westface_parse_shop_path');

/**
 * Force flush rewrite rules on theme activation
 */
function westface_flush_rules_on_activation()
{
    westface_add_basic_category_rules();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'westface_flush_rules_on_activation');

/**
 * ONE-TIME: Flush rewrite rules to activate new category rules
 * This will run once and then disable itself
 */
function westface_one_time_flush()
{
    if (get_option('westface_rules_flushed_v7') !== 'yes') {
        westface_add_basic_category_rules();
        flush_rewrite_rules();
        update_option('westface_rules_flushed_v7', 'yes');
        // Clear old flags
        delete_option('westface_rules_flushed');
        delete_option('westface_rules_flushed_v2');
        delete_option('westface_rules_flushed_v3');
        delete_option('westface_rules_flushed_v4');
        delete_option('westface_rules_flushed_v5');
        delete_option('westface_rules_flushed_v6');
    }
}
add_action('init', 'westface_one_time_flush', 999);



/* ENSURE TO DISABLE THE WP UNIQUE TERM SLUG FOR CORRECT CATEGORY HANDLIN */

/**
 * Allow duplicate slugs for WooCommerce product categories only.
 * This version includes strict context checks to prevent breaking the WP Admin UI.
 */

// --- 1. Disable the WP slug uniqueness check during term creation/update. ---
// add_filter('wp_unique_term_slug', 'custom_allow_duplicate_slug_wp_check', 9999, 3);
// function custom_allow_duplicate_slug_wp_check($slug, $term, $taxonomy) {
//     if ($taxonomy === 'product_cat') {
//         return $slug;
//     }
//     return $slug;
// }

// // --- 2. Disable the "slug already exists" validation for new terms. ---
// add_filter('pre_insert_term', 'custom_allow_duplicate_slug_pre_insert', 9999, 2);
// function custom_allow_duplicate_slug_pre_insert($term, $taxonomy) {
//     if ($taxonomy === 'product_cat') {
//         return $term;
//     }
//     return $term;
// }

// // --- 3. Force WP to report that no term exists with that slug during lookup. ---
// add_filter('term_exists', 'custom_allow_duplicate_slug_term_exists', 9999, 3);
// function custom_allow_duplicate_slug_term_exists($exists, $term, $taxonomy) {
//     if ($taxonomy === 'product_cat') {
//         // Only run this when we are NOT in the Admin area for a general check,
//         // or ensure it runs during a specific term save action.
//         if (is_admin() && !defined('DOING_AJAX')) {
//             // A safer approach: only manipulate the term query (Filter 4)
//             // for the slug check. Returning $exists here might be safer
//             // unless we are certain it's a slug validation check.
//             return $exists;
//         }
//         return 0; // The core action for term existence check
//     }
//     return $exists;
// }

// // --- 4. Intercept the database query to ensure slug existence checks fail (Most Effective and now safer). ---
// add_filter('terms_clauses', 'custom_allow_duplicate_product_cat_slugs_query', 10, 3);
// function custom_allow_duplicate_product_cat_slugs_query($clauses, $taxonomies, $args) {
    
//     // Check 1: Must be querying for 'product_cat'
//     if (!in_array('product_cat', $taxonomies)) {
//         return $clauses;
//     }
    
//     // Check 2: Must be a slug-based existence check
//     // We look for a slug being passed, AND the limit being set to 1 
//     // (a common sign of WP checking if 'one' term exists with the slug).
//     if (!empty($args['slug']) && isset($clauses['limits']) && $clauses['limits'] === 'LIMIT 1') {
        
//         // This is the specific scenario where WP/WC checks for slug uniqueness.
//         // We override the limit to 0 to force the query to return zero results.
//         $clauses['limits'] = 'LIMIT 0';
//     }

//     // Additionally, prevent any queries with a slug parameter from returning an existing term (safer fallback)
//     elseif ( !empty($args['slug']) && empty($args['object_ids']) ) {
//         $clauses['limits'] = 'LIMIT 0';
//     }

//     return $clauses;
// }

/* End of file */
