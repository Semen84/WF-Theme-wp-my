<?php
/**
 * Custom Wishlist Template for Westface Theme
 * 
 * This template overrides the default wishlist template from the plugin
 * to use our custom product card design with compare functionality.
 * 
 * @package Westface Professional
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

get_header();

// Get wishlist products
$wishlist_products = array();
if (class_exists('THWWC\thpublic\THWWC_Public_Settings')) {
    $wishlist_products = THWWC\thpublic\THWWC_Public_Settings::get_wishlist_products();
}

echo '<div class="woocommerce-page wishlist-page">';
echo '<div class="site-content">';
echo '<div class="wf-products-container container">';

// Check if we have products
if (empty($wishlist_products)) {
    echo '<div class="wishlist-empty">';
    echo '<h2>Toivelistasi on tyhjä</h2>';
    echo '<p>Lisää tuotteita toivelistaan, jotta ne näkyvät täällä.</p>';
    echo '<a href="' . esc_url(get_permalink(wc_get_page_id('shop'))) . '" class="button">Siirry kauppaan</a>';
    echo '</div>';
}else{
    echo '<div class="main-title-container">';
    echo '<h1 class="entry-title">'. get_the_title(). '</h1>';
    echo '<p>Tuotteita toivelistassa: ' . count($wishlist_products) . '</p>';
    echo '</div>';

    echo '<div class="wf-products-grid wishlist-products-grid">';

    // Loop through products
    foreach ($wishlist_products as $product_id => $product_data) {
        $product = wc_get_product($product_id);
        
        if (!$product || !$product->is_visible()) {
            continue;
        }
        
        // Используем кастомный шаблон товара для избранного
        $template_path = get_template_directory() . '/woocommerce/content-product.php';
        if (file_exists($template_path)) {
            include $template_path;
        } else {
            // Fallback - простой вывод товара
            echo '<div class="wishlist-product-item">';
            echo '<h3>' . esc_html($product->get_name()) . '</h3>';
            echo '<div class="price">' . $product->get_price_html() . '</div>';
            echo '</div>';
        }
    }

    echo '</div>'; // .wishlist-products-grid
}

echo '</div>'; // .wishlist-container
echo '</div>'; // .site-content
echo '</div>'; // .wishlist-page

?>

<style>
    .wf-products-grid.wishlist-products-grid{
        justify-content: start;
    }
    .wishlist-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .wishlist-products-grid {
        display: flex;
        gap: 20px;
    }

    .wishlist-empty {
        text-align: center;
        padding: 50px 20px;
    }

    .wishlist-empty h2 {
        color: #333;
        margin-bottom: 15px;
    }

    .wishlist-empty p {
        color: #666;
        margin-bottom: 20px;
    }
</style>

<?php get_footer(); ?>