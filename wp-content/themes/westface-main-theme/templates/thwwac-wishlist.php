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
} else {
    echo '<div class="main-title-container">';
    echo '<div class="flex-title">
        <h1 class="entry-title">' . get_the_title() . '</h1>
       <button class="btn btn-primary order-model-pieces-btn" data-type="all">Tilaa toivelistan mallipalat</button>
    </div>';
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




    // === Добавляем таблицу сравнения под списком избранного ===

}





// === Добавляем таблицу сравнения под списком избранного ===
if (class_exists('THWWC\thpublic\THWWC_Public_Settings')) {

    $compare_products = \THWWC\thpublic\THWWC_Public_Settings::get_compare_products();

    if (!empty($compare_products)) {

        // Метки полей
        $meta_labels = [
            '_front_name' => 'Nimi',
            '_ncs_color_etu' => 'NCS-väri',
            '_surface_finish' => 'Pintastruktuuri',
            '_product_pattern' => 'Pintakuvio',
            'mallisto' => 'Mallisto',
            '_back_name' => 'Nimi',
            '_ncs_color_taka' => 'NCS-väri',
            '_available_lengths_mm' => 'Saatavilla olevat pituudet',
            '_available_heights_mm' => 'Saatavilla olevat korkeudet',
            '_area_m2' => 'Ala',
            '_available_thicknesses_mm' => 'Saatavilla olevat paksuudet',
            '_fire_rating' => 'Paloluokka',
            '_impact_resistance' => 'Iskunkestävyys',
            '_structural_durability' => 'Rakenteellinen kestävyys',
            '_maintenance_interval' => 'Huoltoväli',
            '_warranty' => 'Takuu',
            'brand' => 'Valmistaja',
            '_color_durability' => 'Värin kestävyys',
        ];

        // Группы полей
        $group_front = ['_front_name', '_ncs_color_etu', '_surface_finish', '_product_pattern', 'mallisto'];
        $group_back  = ['_back_name', '_ncs_color_taka', '_surface_finish', '_product_pattern', 'mallisto'];
        $group_tech  = ['_available_lengths_mm', '_available_heights_mm', '_area_m2', '_available_thicknesses_mm', '_fire_rating', '_impact_resistance', '_structural_durability', '_maintenance_interval', '_warranty'];
        $group_other = ['brand', '_color_durability'];

        echo '<div class="wishlist-compare-wrapper">';
        echo '<h2 class="compare-title">Vertailu</h2>';
        echo '<div class="westface-compare-table-wrapper">';
        echo '<table class="westface-compare-table" cellspacing="0">';
        echo '<tbody>';

        // Заголовок продуктов с брендом
        echo '<tr class="compare-row compare-row-products-header">';
        echo '<td class="compare-attribute"></td>';
        foreach ($compare_products as $product_id => $timestamp) {
            $product = wc_get_product($product_id);
            if (!$product) continue;

            $brand = get_post_meta($product_id, 'brand', true);
            $title = $product->get_title();

            echo '<td class="compare-value compare-product-cell">';
            echo '<div class="compare-product-wrapper">';
            echo '<div class="compare-product-title">';
            if ($brand) {
                echo '<div class="product-brand">' . esc_html($brand) . '</div>';
            }
            echo '<a href="' . esc_url(get_permalink($product_id)) . '">' . esc_html($title) . '</a>';
            echo '</div>'; // .compare-product-title
            echo '</div>'; // .compare-product-wrapper
            echo '</td>';
        }
        echo '</tr>';

        // Цены
        echo '<tr class="compare-row compare-row-prices">';
        echo '<td class="compare-attribute">Hinta</td>';
        foreach ($compare_products as $product_id => $timestamp) {
            $product = wc_get_product($product_id);
            if (!$product) continue;

            $price_html = wc_price($product->get_price());

            // Цена за м²
            $min_m2_price = PHP_INT_MAX;
            $m2_price_found = false;
            if ($product->is_type('variable')) {
                foreach ($product->get_available_variations() as $variation) {
                    $var_id = $variation['variation_id'];
                    $var_m2_price = get_post_meta($var_id, '_m2_price', true);
                    if ($var_m2_price) {
                        $var_m2_price_float = floatval(str_replace(',', '.', $var_m2_price));
                        if ($var_m2_price_float > 0 && $var_m2_price_float < $min_m2_price) {
                            $min_m2_price = $var_m2_price_float;
                            $m2_price_found = true;
                        }
                    }
                }
            } else {
                $var_m2_price = get_post_meta($product_id, '_m2_price', true);
                if ($var_m2_price) {
                    $min_m2_price = floatval(str_replace(',', '.', $var_m2_price));
                    if ($min_m2_price > 0) $m2_price_found = true;
                }
            }

            $min_m2_price = round($min_m2_price, 2);
            $m2_price_display = ($m2_price_found && $min_m2_price >= 0.01 && $min_m2_price !== PHP_INT_MAX) ? wc_price($min_m2_price) : 'N/A';

            echo '<td class="compare-value">';
            echo '<div class="price-block">';
            echo '<div class="price-levy">' . $price_html . ' /levy</div>';
            echo '<div class="price-m2">' . $m2_price_display . ' /m²</div>';
            echo '</div>';
            echo '</td>';
        }
        echo '</tr>';

        // Функция для форматирования значений с единицами
        $format_value = function ($key, $value) {
            if ($value === '') return 'N/A';
            if ($key === '_area_m2') return round(floatval($value), 2) . ' m²';
            if (in_array($key, ['_available_lengths_mm', '_available_heights_mm', '_available_thicknesses_mm'])) return intval($value) . ' mm';
            if (in_array($key, ['_structural_durability', '_maintenance_interval', '_warranty'])) return intval($value) . ' vuotta';
            return esc_html($value);
        };

        // Функция для вывода строк по группе
        $wf_compare_table_row = function ($group) use ($compare_products, $meta_labels, $format_value) {
            foreach ($group as $key) {
                echo '<tr class="compare-row">';
                echo '<td class="compare-attribute">' . $meta_labels[$key] . '</td>';
                foreach ($compare_products as $product_id => $timestamp) {
                    $product = wc_get_product($product_id);
                    if (!$product) continue;
                    $value = get_post_meta($product_id, $key, true);
                    echo '<td class="compare-value">' . $format_value($key, $value) . '</td>';
                }
                echo '</tr>';
            }
        };

        // Вывод секций
        echo '<tr class="compare-row" style="background-color:#f5f5f5;"><td colspan="' . (count($compare_products) + 1) . '" style="text-align:center;"><b>Etupuoli</b></td></tr>';
        $wf_compare_table_row($group_front);

        echo '<tr class="compare-row" style="background-color:#f5f5f5;"><td colspan="' . (count($compare_products) + 1) . '" style="text-align:center;"><b>Takapuoli</b></td></tr>';
        $wf_compare_table_row($group_back);

        echo '<tr class="compare-row" style="background-color:#f5f5f5;"><td colspan="' . (count($compare_products) + 1) . '" style="text-align:center;"><b>Tekniset tiedot</b></td></tr>';
        $wf_compare_table_row($group_tech);

        echo '<tr class="compare-row" style="background-color:#f5f5f5;"><td colspan="' . (count($compare_products) + 1) . '" style="text-align:center;"><b>Muut tiedot</b></td></tr>';
        $wf_compare_table_row($group_other);

        // Кнопки
        echo '<tr class="compare-row">';
        echo '<td class="compare-attribute">Toiminto</td>';
        foreach ($compare_products as $product_id => $timestamp) {
            $product = wc_get_product($product_id);
            if (!$product) continue;

            $categories = get_the_terms($product_id, 'product_cat');
            $category = $categories ? $categories[0]->name : '';

            echo '<td class="compare-value">';
            echo '<button class="btn btn-secondary order-model-pieces-btn" data-product-title="' . esc_attr($product->get_title()) . '" data-product-category="' . esc_attr($category) . '" data-type="single">Tilaa mallipalat</button>';
            if ($product->is_in_stock()) {
                echo '<a href="' . esc_url($product->add_to_cart_url()) . '" class="btn btn-primary add_to_cart_button">Lisää ostoskoriin</a>';
            } else {
                echo '<a href="' . esc_url(get_permalink($product_id)) . '" class="btn btn-primary">Lisää ostoskoriin</a>';
            }
            echo '</td>';
        }
        echo '</tr>';

        echo '</tbody>';
        echo '</table>';
        echo '</div>'; // .westface-compare-table-wrapper
        echo '</div>'; // .wishlist-compare-wrapper
    }
}









echo '</div>'; // .wishlist-container
echo '</div>'; // .site-content
echo '</div>'; // .wishlist-page

get_footer();
