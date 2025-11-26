<?php
/**
 * Исправление для отображения атрибутов на странице сравнения
 * 
 * Проблема: Плагин показывает N/A для всех атрибутов, потому что
 * не может правильно сопоставить названия атрибутов
 * 
 * Решение: Переопределяем метод через фильтр для правильной обработки
 * как глобальных, так и кастомных атрибутов
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Улучшенная функция для получения значений атрибутов товара
 * 
 * Работает с:
 * - Глобальными атрибутами WooCommerce (таксономии)
 * - Кастомными атрибутами товара
 * - Вариативными товарами
 * 
 * @param object $product Объект товара WooCommerce
 * @param string $attribute_slug Slug атрибута (например: 'pa_color' или просто 'color')
 * @return string Значение атрибута или пустая строка
 */
function westface_get_product_attribute_value($product, $attribute_slug) {
    if (!$product) {
        return '';
    }
    
    // Получаем все атрибуты товара
    $attributes = $product->get_attributes();
    
    if (empty($attributes)) {
        return '';
    }
    
    // Нормализуем slug атрибута (убираем pa_ если есть)
    $normalized_slug = str_replace('pa_', '', $attribute_slug);
    $normalized_slug = sanitize_title($normalized_slug);
    
    // Перебираем все атрибуты
    foreach ($attributes as $attribute) {
        // Получаем имя атрибута
        $attr_name = $attribute->get_name();
        $attr_slug = sanitize_title(str_replace('pa_', '', $attr_name));
        
        // Проверяем совпадение
        if ($attr_slug === $normalized_slug || $attr_name === $attribute_slug) {
            // Если это таксономия (глобальный атрибут)
            if ($attribute->is_taxonomy()) {
                $terms = wp_get_post_terms($product->get_id(), $attr_name);
                if (!is_wp_error($terms) && !empty($terms)) {
                    $term_names = array();
                    foreach ($terms as $term) {
                        $term_names[] = $term->name;
                    }
                    return implode(', ', $term_names);
                }
            } else {
                // Если это кастомный атрибут
                $options = $attribute->get_options();
                if (is_array($options)) {
                    return implode(', ', $options);
                } else {
                    return $options;
                }
            }
        }
    }
    
    return '';
}

/**
 * Расширенная функция для получения всех атрибутов товара
 * для таблицы сравнения
 * 
 * @param int $product_id ID товара
 * @return array Массив атрибутов [slug => value]
 */
function westface_get_all_product_attributes($product_id) {
    $product = wc_get_product($product_id);
    if (!$product) {
        return array();
    }
    
    $result = array();
    $attributes = $product->get_attributes();
    
    if (empty($attributes)) {
        return array();
    }
    
    foreach ($attributes as $attribute) {
        $attr_name = $attribute->get_name();
        
        // Получаем label атрибута
        if ($attribute->is_taxonomy()) {
            $label = wc_attribute_label($attr_name);
            $terms = wp_get_post_terms($product->get_id(), $attr_name);
            if (!is_wp_error($terms) && !empty($terms)) {
                $term_names = array();
                foreach ($terms as $term) {
                    $term_names[] = $term->name;
                }
                $value = implode(', ', $term_names);
            } else {
                $value = '';
            }
        } else {
            // Для кастомных атрибутов label = name
            $label = $attribute->get_name();
            $options = $attribute->get_options();
            if (is_array($options)) {
                $value = implode(', ', $options);
            } else {
                $value = $options;
            }
        }
        
        if (!empty($value)) {
            $result[$label] = $value;
        }
    }
    
    return $result;
}

/**
 * Фильтр для исправления вывода атрибутов в таблице сравнения
 * 
 * Подключается к контенту страницы сравнения и
 * заменяет N/A на реальные значения атрибутов
 */
add_filter('the_content', 'westface_fix_compare_attributes', 999);

function westface_fix_compare_attributes($content) {
    // Проверяем, что мы на странице сравнения
    if (!is_page() || strpos($content, 'thwwc-compare-page') === false) {
        return $content;
    }
    
    // Получаем товары из сравнения
    if (!class_exists('THWWC\thpublic\THWWC_Public_Settings')) {
        return $content;
    }
    
    $compare_products = \THWWC\thpublic\THWWC_Public_Settings::get_compare_products();
    
    if (empty($compare_products)) {
        return $content;
    }
    
    // Для каждого товара получаем его атрибуты
    $products_data = array();
    foreach ($compare_products as $product_id => $timestamp) {
        $products_data[$product_id] = westface_get_all_product_attributes($product_id);
    }
    
    // Используем JavaScript для замены N/A на реальные значения
    // и скрытия пустых строк атрибутов
    ob_start();
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Данные атрибутов товаров
        var productsData = <?php echo json_encode($products_data); ?>;
        
        // Массив для отслеживания пустых строк (где у всех товаров N/A)
        var rowsToHide = [];
        
        // Проходим по всем ячейкам таблицы сравнения
        $('.thwwc-compare-row').each(function() {
            var $row = $(this);
            var attributeName = $row.find('.thwwac_headcol').text().trim();
            
            // Пропускаем системные поля
            if (['', 'Title', 'Price', 'Description', 'SKU', 'Availability', 
                 'Weight', 'Dimensions', 'Add to cart'].indexOf(attributeName) >= 0) {
                return;
            }
            
            // Счетчик: сколько ячеек имеют реальные значения
            var hasRealValues = 0;
            var totalCells = 0;
            
            // Проходим по ячейкам товаров в этой строке
            $row.find('.thwwac_compare_fields').each(function() {
                var $cell = $(this);
                var cellContent = $cell.find('.thwwac-compare-cell span').text().trim();
                
                totalCells++;
                
                // Если ячейка содержит N/A
                if (cellContent === 'N/A') {
                    // Извлекаем ID товара из класса ячейки
                    var classes = $cell.attr('class').split(' ');
                    var productId = null;
                    
                    for (var i = 0; i < classes.length; i++) {
                        if (classes[i].indexOf('thwwc_col_') === 0) {
                            productId = classes[i].replace('thwwc_col_', '');
                            break;
                        }
                    }
                    
                    if (productId && productsData[productId]) {
                        // Ищем значение атрибута для этого товара
                        var attributeValue = productsData[productId][attributeName];
                        
                        if (attributeValue) {
                            // Заменяем N/A на реальное значение
                            $cell.find('.thwwac-compare-cell span').text(attributeValue);
                            hasRealValues++;
                        } else {
                            // Атрибут действительно отсутствует у этого товара
                            // Оставляем N/A, но с пометкой для отладки
                            if (console.debug) {
                                console.debug('Westface: Атрибут "' + attributeName + '" отсутствует у товара ' + productId);
                            }
                        }
                    }
                } else {
                    // Ячейка уже имеет значение
                    hasRealValues++;
                }
            });
            
            // Если ни один товар не имеет этого атрибута - скрываем всю строку
            if (hasRealValues === 0 && totalCells > 0) {
                $row.hide();
                rowsToHide.push(attributeName);
                // console.log('Westface: Скрыта пустая строка атрибута "' + attributeName + '"');
            }
        });
        
        // Выводим итоговую информацию
        if (rowsToHide.length > 0) {
            // console.log('Westface: Скрыто пустых строк атрибутов: ' + rowsToHide.length);
            // console.log('Westface: Скрытые атрибуты:', rowsToHide);
        }
        
        // console.log('Westface: Атрибуты сравнения обновлены');
    });
    </script>
    <?php
    $script = ob_get_clean();
    
    // Добавляем скрипт в конец контента
    $content .= $script;
    
    return $content;
}

/**
 * Альтернативный метод: Добавляем данные атрибутов через data-атрибуты
 * для более надежной работы
 */
add_action('wp_footer', 'westface_add_compare_attributes_data', 100);

function westface_add_compare_attributes_data() {
    // Проверяем, что мы на странице сравнения
    if (!is_page()) {
        return;
    }
    
    global $post;
    if (!$post || strpos($post->post_content, '[thwwac_compare_list]') === false) {
        return;
    }
    
    // Выводим дополнительную информацию для отладки
    if (class_exists('THWWC\thpublic\THWWC_Public_Settings')) {
        $compare_products = \THWWC\thpublic\THWWC_Public_Settings::get_compare_products();
        
        if (!empty($compare_products)) {
            echo '<!-- Westface Compare Debug: Products in comparison: ' . implode(', ', array_keys($compare_products)) . ' -->';
        }
    }
}

