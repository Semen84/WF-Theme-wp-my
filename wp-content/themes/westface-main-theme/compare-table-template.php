<?php

/**
 * Табличная версия страницы сравнения товаров
 * 
 * Альтернативный шорткод: [westface_compare_table]
 * 
 * Использует данные плагина Wishlist and Compare,
 * но выводит их в виде нормальной HTML-таблицы
 * вместо div-верстки
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Шорткод для вывода таблицы сравнения
 * 
 * Использование: [westface_compare_table]
 * 
 * @return string HTML таблица сравнения
 */

/**
 * Get product category with priority: 2nd level (child) or 1st level (parent)
 * 
 * @param array|false $categories Array of category terms
 * @return object|null Category object or null if not found
 */

function getCategory($categories)
{
    if ($categories && !is_wp_error($categories)) {
        // Try to find a 2nd level category (child category)
        $child_category = null;
        $parent_category = null;

        foreach ($categories as $category) {
            if ($category->parent != 0) {
                // This is a child category (2nd level)
                $child_category = $category;
                break; // Use first child category found
            } else {
                // This is a parent category (1st level)
                if (!$parent_category) {
                    $parent_category = $category;
                }
            }
        }

        // Show 2nd level if exists, otherwise 1st level
        $category_to_show = $child_category ? $child_category : $parent_category;

        return $category_to_show;
    }
    return null;
}

function westface_compare_table_shortcode()
{
    // Check if plugin is active
    if (
        !class_exists('THWWC\thpublic\THWWC_Public_Settings') ||
        !class_exists('THWWC\base\THWWC_Utils')
    ) {
        return '<p>Wishlist and Compare plugin is not active.</p>';
    }

    // Define meta labels
    $meta_labels = array(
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
    );

    // Group definitions (order matters)
    $group_front = array(
        '_front_name',
        '_ncs_color_etu',
        '_surface_finish',
        '_product_pattern',
        'mallisto',
    );
    $group_back  = array(
        '_back_name',
        '_ncs_color_taka',
        '_surface_finish',
        '_product_pattern',
        'mallisto',
    );
    $group_tech  = array(
        '_available_lengths_mm',
        '_available_heights_mm',
        '_area_m2',
        '_available_thicknesses_mm',
        '_fire_rating',
        '_impact_resistance',
        '_structural_durability',
        '_maintenance_interval',
        '_warranty'
    );
    $group_other = array(
        'brand',
        '_color_durability',
    );


    // Get compare products
    $compare_products = \THWWC\thpublic\THWWC_Public_Settings::get_compare_products();

    if (empty($compare_products)) {
        return westface_compare_table_empty();
    }

    // Get plugin settings
    $table_options = \THWWC\base\THWWC_Utils::thwwc_get_compare_table_settings();
    $show_fields = ($table_options && isset($table_options['fields']))
        ? $table_options['fields']
        : array(
            'show_image' => 'true',
            'show_title' => 'true',
            'show_price' => 'true',
            'show_description' => 'true',
            'show_addtocart' => 'true'
        );
    $show_remove = ($table_options && isset($table_options['remove_button'])) ? $table_options['remove_button'] : 'true';

    // Start building table
    ob_start();
?>
    <div class="westface-compare-table-wrapper">
        <table class="westface-compare-table" cellspacing="0">
            <tbody>
                <tr class="compare-row compare-row-products-header">
                    <td class="compare-attribute"></td>
                    <?php foreach ($compare_products as $product_id => $timestamp):
                        $product = wc_get_product($product_id);
                        if (!$product) continue;

                        $product_color = get_post_meta($product->get_id(), 'rgb_color_etu', true);
                        $product_color_back = get_post_meta($product->get_id(), 'rgb_color_taka', true);
                        $brand = get_post_meta($product->get_id(), 'brand', true);
                        $mallisto = get_post_meta($product->get_id(), 'mallisto', true);

                        // Get product images
                        $thumbnail_id = get_post_thumbnail_id($product->get_id());
                        $gallery_image_ids = $product->get_gallery_image_ids();
                        $second_image_id = !empty($gallery_image_ids) ? $gallery_image_ids[0] : null;

                        // Get image URLs
                        $thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'woocommerce_thumbnail') : '';
                        $second_image_url = $second_image_id ? wp_get_attachment_image_url($second_image_id, 'woocommerce_thumbnail') : '';
                    ?>
                        <td class="compare-value compare-product-cell" data-product-id="<?php echo esc_attr($product_id); ?>">
                            <div class="compare-product-wrapper">
                                <div class="compare-product-image">
                                    <div class="product-color-container">
                                        <a href="<?php echo esc_url(get_permalink($product_id)); ?>">
                                            <div class="product-color-div product-color-front" style="<?php
                                                                                                        if ($thumbnail_url) {
                                                                                                            echo 'background-image: url(' . esc_url($thumbnail_url) . '); background-size: cover; background-position: center;';
                                                                                                        } else {
                                                                                                            echo 'background-color: ' . esc_attr($product_color) . ';';
                                                                                                        }
                                                                                                        ?>">
                                                <span class="swatch-label">ETUPUOLI</span>
                                            </div>
                                            <div class="product-color-div product-color-back" style="<?php
                                                                                                        if ($second_image_url) {
                                                                                                            echo 'background-image: url(' . esc_url($second_image_url) . '); background-size: cover; background-position: center;';
                                                                                                        } else {
                                                                                                            echo 'background-color: ' . esc_attr($product_color_back) . ';';
                                                                                                        }
                                                                                                        ?>">
                                                <span class="swatch-label">TAKAPUOLI</span>
                                            </div>
                                        </a>
                                    </div>
                                    <?php if ($show_remove == 'true'): ?>
                                        <button class="compare-remove-btn" data-product-id="<?php echo esc_attr($product_id); ?>" title="Remove from comparison">
                                            <i class="thwwac-bin thwwac-remove-icon"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div class="compare-product-title">
                                    <?php
                                    // Get product categories
                                    $categories = get_the_terms($product_id, 'product_cat');
                                    $category = getCategory($categories);
                                    if ($category) {
                                        echo '<span class="compare-product-category">' . esc_html($category->name) . '</span>';
                                    }
                                    ?>
                                    <a href="<?php echo esc_url(get_permalink($product_id)); ?>"><strong><?php echo esc_html($product->get_title()); ?></strong></a>
                                </div>
                            </div>
                        </td>
                    <?php endforeach; ?>
                </tr>

                <?php
                // Price
                if (isset($show_fields['show_price']) && $show_fields['show_price'] == 'true') {
                    westface_compare_table_row_prices($compare_products);
                }
                ?>

                <tr class="compare-row" style="background-color: var(--secondary-bg);">
                    <td colspan="<?= count($compare_products) + 1; ?>" style="text-align: center;"><b>Etupuoli</b></td>
                </tr>
                <?php foreach ($group_front as $key): ?>
                    <tr class="compare-row">
                        <td class="compare-attribute"><?= $meta_labels[$key]; ?></td>
                        <?php foreach ($compare_products as $product_id => $timestamp):
                            $product = wc_get_product($product_id);
                            if (!$product) continue;
                            $value = get_post_meta($product->get_id(), $key, true);
                            if (!empty($value) || $value === '0' || $value === 0) {
                                $formatted = wf_format_meta_value($key, $value);
                                if ($formatted !== '') {
                                    echo '<td class="compare-value">' . $formatted . '</td>';
                                }
                            } else {
                                echo '<td class="compare-value">N/A</td>';
                            }
                        endforeach; ?>
                    </tr>
                <?php endforeach; ?>

                <tr class="compare-row" style="background-color: var(--secondary-bg);">
                    <td colspan="<?= count($compare_products) + 1; ?>" style="text-align: center;"><b>Takapuoli</b></td>
                </tr>
                <?php foreach ($group_back as $key): ?>
                    <tr class="compare-row">
                        <td class="compare-attribute"><?= $meta_labels[$key]; ?></td>
                        <?php foreach ($compare_products as $product_id => $timestamp):
                            $product = wc_get_product($product_id);
                            if (!$product) continue;
                            $value = get_post_meta($product->get_id(), $key, true);
                            if (!empty($value) || $value === '0' || $value === 0) {
                                $formatted = wf_format_meta_value($key, $value);
                                if ($formatted !== '') {
                                    echo '<td class="compare-value">' . $formatted . '</td>';
                                }
                            } else {
                                echo '<td class="compare-value">N/A</td>';
                            }
                        endforeach; ?>
                    </tr>
                <?php endforeach; ?>

                <tr class="compare-row" style="background-color: var(--secondary-bg);">
                    <td colspan="<?= count($compare_products) + 1; ?>" style="text-align: center;"><b>Tekniset tiedot</b></td>
                </tr>
                <?php foreach ($group_tech as $key): ?>
                    <tr class="compare-row">
                        <td class="compare-attribute"><?= $meta_labels[$key]; ?></td>
                        <?php foreach ($compare_products as $product_id => $timestamp):
                            $product = wc_get_product($product_id);
                            if (!$product) continue;
                            $value = get_post_meta($product->get_id(), $key, true);
                            if (!empty($value) || $value === '0' || $value === 0) {
                                $formatted = wf_format_meta_value($key, $value);
                                if ($formatted !== '') {
                                    echo '<td class="compare-value">' . $formatted . '</td>';
                                }
                            } else {
                                echo '<td class="compare-value">N/A</td>';
                            }
                        endforeach; ?>
                    </tr>
                <?php endforeach; ?>

                <tr class="compare-row" style="background-color: var(--secondary-bg);">
                    <td colspan="<?= count($compare_products) + 1; ?>" style="text-align: center;"><b>Muut tiedot</b></td>
                </tr>
                <?php foreach ($group_other as $key): ?>
                    <tr class="compare-row">
                        <td class="compare-attribute"><?= $meta_labels[$key]; ?></td>
                        <?php foreach ($compare_products as $product_id => $timestamp):
                            $product = wc_get_product($product_id);
                            if (!$product) continue;
                            $value = get_post_meta($product->get_id(), $key, true);
                            if (!empty($value) || $value === '0' || $value === 0) {
                                $formatted = wf_format_meta_value($key, $value);
                                if ($formatted !== '') {
                                    echo '<td class="compare-value">' . $formatted . '</td>';
                                }
                            } else {
                                echo '<td class="compare-value">N/A</td>';
                            }
                        endforeach; ?>
                    </tr>
                <?php endforeach; ?>

                <tr class="compare-row">
                    <td class="compare-value compare-product-cell">
                        <?php foreach ($compare_products as $product_id => $timestamp):
                            $product = wc_get_product($product_id);
                            if (!$product) continue;
                            $categories = get_the_terms($product_id, 'product_cat');
                            $category = getCategory($categories);
                        ?>
                    <td class="compare-value compare-product-cell">
                        <div class="compare-product-btns">
                            <button type="button" class="btn btn-secondary action-button-sample order-model-pieces-btn" data-product-title="<?php echo esc_attr($product->get_title()); ?>" data-product-category="<?php echo esc_attr($category ? $category->name : ''); ?>" data-type="single"><?= __("Tilaa mallipalat", "woocommerce"); ?></button>
                            <?php westface_compare_table_cell_addtocart($product); ?>
                        </div>
                    </td>
                <?php endforeach; ?>
                </tr>
            </tbody>
        </table>
    </div>

    <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('.compare-remove-btn').on('click', function(e) {
                e.preventDefault();
                var productId = $(this).data('product-id');
                var $button = $(this);

                $button.prop('disabled', true).css('opacity', '0.5');

                $.ajax({
                    type: 'POST',
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    data: {
                        action: 'remove_compare',
                        product_id: productId,
                        remcmpnonce: '<?php echo wp_create_nonce('thwwac_remcmp_security'); ?>'
                    },
                    success: function(response) {
                        var $table = $('.westface-compare-table');
                        var columnIndex = $button.closest('td').index();

                        // Remove all cells in that column across all rows
                        $table.find('tr').each(function() {
                            $(this).find('td').eq(columnIndex).fadeOut(300, function() {
                                $(this).remove();
                            });
                        });

                        // Also remove from cloned row if exists
                        if ($clonedRow) {
                            $clonedRow.find('td').eq(columnIndex).fadeOut(300, function() {
                                $(this).remove();
                            });

                            // Recalculate widths after removal animation completes
                            setTimeout(function() {
                                updateCloneWidths();
                            }, 350);
                        }

                        // Check if table is empty (using plugin's response)
                        if (response.count === 0) {
                            setTimeout(function() {
                                location.reload();
                            }, 400);
                        }

                        // Update compare counter if exists
                        if (typeof update_compare_count === 'function') {
                            update_compare_count();
                        }
                    },
                    error: function() {
                        $button.prop('disabled', false).css('opacity', '1');
                        alert('Error removing product from comparison');
                    }
                });
            });

            // Sticky row with cloning approach
            var $originalRow = $('.compare-sticky-row');
            var $clonedRow = null;
            var $cloneWrapper = null;
            var headerHeight = 0;

            // Calculate header height (adjust selector to your header)
            if ($('header').length) {
                headerHeight = $('header').outerHeight();
            }
            // Alternative: if header has specific class
            if ($('.site-header').length) {
                headerHeight = $('.site-header').outerHeight();
            }

            // Function to update column widths in clone
            function updateCloneWidths() {
                if (!$clonedRow || !$originalRow.length) return;

                $originalRow.find('td').each(function(index) {
                    var $originalCell = $(this);
                    var $clonedCell = $clonedRow.find('td').eq(index);

                    if ($clonedCell.length) {
                        var width = $originalCell.outerWidth();
                        $clonedCell.css({
                            'width': width + 'px',
                            'min-width': width + 'px',
                            'max-width': width + 'px'
                        });
                    }
                });
            }

        });
    </script>
<?php
    $output = ob_get_clean();
    return $output;
}
add_shortcode('westface_compare_table', 'westface_compare_table_shortcode');

/**
 * Empty state for comparison table
 */
function westface_compare_table_empty()
{
    ob_start(); ?>
    <div class="wishlist-empty">
        <h2>Vertailukori on tyhjä</h2>
        <p>Ei tuotteita vertailussa.</p>
        <a href="http://localhost/shop/" class="button">Siirry kauppaan</a>
    </div>
    <script>
        document.querySelector('.entry-header').style.display = 'none';
    </script>
<?php return ob_get_clean();
}

/**
 * Table row: Prices
 */
function westface_compare_table_row_prices($products)
{ ?>
    <tr class="compare-row compare-row-prices">
        <td class="compare-attribute"><?= __("Hinta: ", "woocommerce"); ?></td>
        <?php foreach ($products as $product_id => $timestamp):
            $product = wc_get_product($product_id);
            if (!$product) continue;
        ?>
            <td class="compare-value">
                <div class="professional-pricing-container">
                    <div class="pricing-card primary-pricing">
                        <div class="price-display">
                            <?php
                            $min_price = PHP_INT_MAX;
                            $price_found = false;

                            if ($product->is_type('variable')) {
                                $available_variations = $product->get_available_variations();
                                foreach ($available_variations as $variation) {
                                    $var_price = floatval($variation['display_price']);
                                    if ($var_price > 0 && $var_price < $min_price) {
                                        $min_price = $var_price;
                                        $price_found = true;
                                    }
                                }
                            } else {
                                // For simple products, use the product price
                                $price = $product->get_price();
                                if ($price) {
                                    $min_price = floatval(str_replace(',', '.', $price));
                                    if ($min_price > 0) {
                                        $price_found = true;
                                    }
                                }
                            }

                            if ($price_found && $min_price >= 0.01 && $min_price !== PHP_INT_MAX) {
                                echo wc_price($min_price);
                            } else {
                                echo "N/A";
                            }
                            ?>
                            <span class="price-unit">/levy</span>
                        </div>
                    </div>
                    <div class="pricing-card secondary-pricing">
                        <div class="price-display">
                            <?php
                            $min_m2_price = PHP_INT_MAX;
                            $m2_price_found = false;

                            // Get minimal m2 price from variations
                            if ($product->is_type('variable')) {
                                $available_variations = $product->get_available_variations();
                                foreach ($available_variations as $variation) {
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
                                // For simple products, use the product m2 price
                                $m2_price = get_post_meta($product->get_id(), '_m2_price', true);
                                if ($m2_price) {
                                    $min_m2_price = floatval(str_replace(',', '.', $m2_price));
                                    if ($min_m2_price > 0) {
                                        $m2_price_found = true;
                                    }
                                }
                            }

                            // Only show if price is >= 0.01 and was found
                            if ($m2_price_found && $min_m2_price >= 0.01 && $min_m2_price !== PHP_INT_MAX) {
                                echo wc_price($min_m2_price);
                            } else {
                                echo "N/A";
                            }
                            ?>
                            <span class="price-unit">/m²</span>
                        </div>
                    </div>
                </div>
            </td>
        <?php endforeach; ?>
    </tr><?php
        }

        /**
         * Table row: Add to cart
         */
        function westface_compare_table_cell_addtocart($product)
        {
            if ($product->is_in_stock()): ?>
        <a href="<?php echo esc_url($product->add_to_cart_url()); ?>" class="btn btn-primaty add_to_cart_button" data-product_id="<?php echo esc_attr($product_id); ?>"><?= __(esc_html($product->add_to_cart_text()), "woocommerce"); ?></a>
    <?php else: ?>
        <a href="<?php echo esc_url(get_permalink($product->get_id())); ?>" class="btn btn-primary"><?= __("Lisää ostoskoriin", "woocommerce"); ?></a>
<?php endif;
        }
