<?php
/**
 * Refactored WooCommerce AJAX Product Filtering with all filters and sort functionality
 */

if (!defined('ABSPATH'))
    exit;

/**
 * AJAX handler
 */
function wf_ajax_filter_products()
{
    // 1) Security
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wf_filter_nonce')) {
        wp_send_json_error('Security check failed.', 403);
    }

    // 2) Sanitize POST (аккуратно, сохраняем массивы)
    $post_data = [];
    foreach ($_POST as $k => $v) {
        if (is_array($v)) {
            $post_data[$k] = array_map('sanitize_text_field', wp_unslash($v));
        } else {
            $post_data[$k] = sanitize_text_field(wp_unslash($v));
        }
    }

    // 3) Базовые аргументы запроса
    $current_category_id = isset($post_data['current_category_id']) ? (int) $post_data['current_category_id'] : 0;

    // Принимаем и paged, и page (на всякий)
    $paged = 1;
    if (!empty($post_data['paged'])) {
        $paged = max(1, (int) $post_data['paged']);
    } elseif (!empty($post_data['page'])) {
        $paged = max(1, (int) $post_data['page']);
    }

    $args = [
        'post_type' => 'product',
        'post_status' => 'publish',
        'posts_per_page' => 12,
        'paged' => $paged,
        'meta_query' => ['relation' => 'AND'],
        'tax_query' => ['relation' => 'AND'],
    ];

    if ($current_category_id > 0) {
        $args['tax_query'][] = [
            'taxonomy' => 'product_cat',
            'field' => 'term_id',
            'terms' => $current_category_id,
            'include_children' => true,
            'operator' => 'IN',
        ];
    }

    // 4) Сортировка (все кейсы из ТЗ + зеркальные варианты)
    if (!empty($post_data['sort_by'])) {
        switch ($post_data['sort_by']) {
            // price
            case 'price-asc':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_price';
                $args['order'] = 'ASC';
                break;
            case 'price-desc':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_price';
                $args['order'] = 'DESC';
                break;

            // m2 price
            case '_m2_price-asc':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_m2_price';
                $args['order'] = 'ASC';
                break;
            case '_m2_price-desc':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_m2_price';
                $args['order'] = 'DESC';
                break;

            // NCS lightness
            case 'lightness-asc':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_ncs_lightness';
                $args['order'] = 'ASC';
                break;
            case 'lightness-desc':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_ncs_lightness';
                $args['order'] = 'DESC';
                break;

            // Title
            case 'title-asc':
                $args['orderby'] = 'title';
                $args['order'] = 'ASC';
                break;
            case 'title-desc':
                $args['orderby'] = 'title';
                $args['order'] = 'DESC';
                break;

            // Warranty
            case 'warranty-asc':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_warranty';
                $args['order'] = 'ASC';
                break;
            case 'warranty-desc':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_warranty';
                $args['order'] = 'DESC';
                break;

            // Алиасы (если кнопки SISÄ/ULKO пока мапятся на одно и то же)
            case 'indoor-first':
            case 'outdoor-first':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_warranty';
                $args['order'] = 'DESC';
                break;
        }
    }

    // 5) Цвета (категории + пресеты чёрности)
    $color_meta_group = ['relation' => 'AND'];

    if (!empty($post_data['_color_category']) && is_array($post_data['_color_category'])) {
        $vals = array_values(array_unique(array_filter($post_data['_color_category'], fn($v) => $v !== '')));
        if ($vals) {
            $color_meta_group[] = [
                'key' => '_color_category',
                'value' => $vals,
                'compare' => 'IN',
            ];
        }
    }

    if (!empty($post_data['blackness_preset']) && is_array($post_data['blackness_preset'])) {
        $blackness_ranges = [
            'valkoinen' => [0, 25],
            'vaaleanharmaa' => [26, 49],
            'tummanharmaa' => [50, 74],
            'musta' => [75, 100],
        ];
        $neutral_or = ['relation' => 'OR'];
        foreach ($post_data['blackness_preset'] as $preset) {
            if (isset($blackness_ranges[$preset])) {
                $neutral_or[] = [
                    'key' => '_ncs_blackness',
                    'value' => $blackness_ranges[$preset],
                    'type' => 'NUMERIC',
                    'compare' => 'BETWEEN',
                ];
            }
        }
        if (count($neutral_or) > 1) {
            $color_meta_group[] = $neutral_or;
        }
    }

    if (count($color_meta_group) > 1) {
        $args['meta_query'][] = $color_meta_group;
    }

    // 6) Материал (у тебя это чекбоксы по product_cat — оставляю как есть)
    if (!empty($post_data['material']) && is_array($post_data['material'])) {
        $terms = array_map('intval', array_filter($post_data['material'], fn($v) => $v !== ''));
        if ($terms) {
            $args['tax_query'][] = [
                'taxonomy' => 'product_cat',
                'field' => 'term_id',
                'terms' => $terms,
                'operator' => 'IN',
                'include_children' => true,
            ];
        }
    }

    // 7) БРЕНД (важно: у тебя brand хранится в postmeta 'brand', не в таксономии)
    if (!empty($post_data['brand']) && is_array($post_data['brand'])) {
        $brands = array_values(array_unique(array_filter(array_map(
            fn($v) => sanitize_text_field(trim($v)),
            $post_data['brand']
        ), fn($v) => $v !== '')));
        if ($brands) {
            $args['meta_query'][] = [
                'key' => 'brand',
                'value' => $brands,
                'compare' => 'IN',
            ];
        }
    }

    // 8) Прочие чекбоксы-меты
    // koot[] у тебя формируется из meta 'attribute_thickness' (по факту – строковые значения)
    $custom_meta_fields = [
        '_fire_rating',
        '_surface_finish',
        'koot', // см. ниже: обработаем как IN по 'attribute_thickness'
    ];

    foreach ($custom_meta_fields as $field) {
        if (!empty($post_data[$field]) && is_array($post_data[$field])) {
            $vals = array_values(array_unique(array_filter($post_data[$field], fn($v) => $v !== '')));
            if (!$vals)
                continue;

            if ($field === 'koot') {
                // koot[] -> мета-ключ attribute_thickness
                $args['meta_query'][] = [
                    'key' => 'attribute_thickness',
                    'value' => $vals,
                    'compare' => 'IN',
                ];
            } else {
                $args['meta_query'][] = [
                    'key' => $field,
                    'value' => $vals,
                    'compare' => 'IN',
                ];
            }
        }
    }

    // 9) Stock status
    if (!empty($post_data['stock_status'])) {
        $args['meta_query'][] = [
            'key' => '_stock_status',
            'value' => $post_data['stock_status'], // instock
            'compare' => '=',
        ];
    }

    // 10) Диапазоны Width/Length
    $range_map = [
        ['min' => 'width_min', 'max' => 'width_max', 'meta' => '_width'],
        ['min' => 'length_min', 'max' => 'length_max', 'meta' => '_length'],
    ];
    foreach ($range_map as $rm) {
        $min = $post_data[$rm['min']] ?? '';
        $max = $post_data[$rm['max']] ?? '';
        if ($min !== '' && $max !== '') {
            $minf = (float) $min;
            $maxf = (float) $max;
            if ($maxf >= $minf) {
                $args['meta_query'][] = [
                    'key' => $rm['meta'],
                    'value' => [$minf, $maxf],
                    'type' => 'NUMERIC',
                    'compare' => 'BETWEEN',
                ];
            }
        }
    }

    // 11) Слайдеры NCS (chromaticness/blackness)
    if ($post_data['chromaticness-min'] !== '' && $post_data['chromaticness-max'] !== '') {
        $args['meta_query'][] = [
            'key' => '_ncs_chromaticness',
            'value' => [(int) $post_data['chromaticness-min'], (int) $post_data['chromaticness-max']],
            'type' => 'NUMERIC',
            'compare' => 'BETWEEN',
        ];
    }
    if ($post_data['blackness-min'] !== '' && $post_data['blackness-max'] !== '') {
        $args['meta_query'][] = [
            'key' => '_ncs_blackness',
            'value' => [(int) $post_data['blackness-min'], (int) $post_data['blackness-max']],
            'type' => 'NUMERIC',
            'compare' => 'BETWEEN',
        ];
    }

    // 12) Точка NCS (окончание)
    if (!empty($post_data['_ncs_ending'])) {
        $args['meta_query'][] = [
            'key' => '_ncs_ending',
            'value' => $post_data['_ncs_ending'],
            'compare' => '=',
        ];
    }

    // 13) Комбинированный фильтр "Käyttöikä suositus" (warranty / structural_durability)
    // В форме ты отдаёшь значения вида "12 / 30" (либо "12 / " и т.п.)
    if (!empty($post_data['lifetime_recommendation']) && is_array($post_data['lifetime_recommendation'])) {
        $or_group = ['relation' => 'OR'];

        foreach ($post_data['lifetime_recommendation'] as $raw) {
            $raw = trim((string) $raw);
            if ($raw === '' || $raw === ' / ')
                continue;

            // Разделяем по " / "
            $parts = array_map('trim', explode('/', $raw, 2));
            $w = isset($parts[0]) ? trim($parts[0]) : '';
            $sd = isset($parts[1]) ? trim($parts[1]) : '';

            // На один чек — AND-группа
            $and = ['relation' => 'AND'];
            if ($w !== '') {
                $and[] = [
                    'key' => '_warranty',
                    'value' => $w,
                    'compare' => '=',  // точное совпадение строки
                ];
            }
            if ($sd !== '') {
                $and[] = [
                    'key' => '_structural_durability',
                    'value' => $sd,
                    'compare' => '=',  // точное совпадение строки
                ];
            }

            if (count($and) > 1) {
                $or_group[] = $and;
            }
        }

        if (count($or_group) > 1) {
            $args['meta_query'][] = $or_group;
        }
    }

    // 14) Запрос товаров
    $q = new WP_Query($args);

    ob_start();
    if ($q->have_posts()) {
        woocommerce_product_loop_start();
        while ($q->have_posts()) {
            $q->the_post();
            wc_get_template_part('content', 'product');
        }
        woocommerce_product_loop_end();
    } else {
        echo '<div class="wf-no-products-found"><p>No products found matching your selection.</p></div>';
    }
    $html = ob_get_clean();
    wp_reset_postdata();

    // 15) Ответ
    wp_send_json_success([
        'products' => $html,
        'visible_count' => (int) $q->found_posts,
    ]);
}

add_action('wp_ajax_wf_filter_products', 'wf_ajax_filter_products');
add_action('wp_ajax_nopriv_wf_filter_products', 'wf_ajax_filter_products');

/**
 * Enqueue
 */
function wf_enqueue_filter_scripts()
{
    if (is_shop() || is_product_category() || is_product_taxonomy()) {
        wp_enqueue_script(
            'wf-product-filters',
            get_template_directory_uri() . '/js/wf-product-filters.js',
            ['jquery'],
            '1.0.2',
            true
        );
        wp_localize_script('wf-product-filters', 'wf_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wf_filter_nonce'),
        ]);
    }
}
add_action('wp_enqueue_scripts', 'wf_enqueue_filter_scripts');
