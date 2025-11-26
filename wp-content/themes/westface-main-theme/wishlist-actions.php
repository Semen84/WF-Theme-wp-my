<?php

/**
 * Добавляет счетчик сравнения товаров в меню с иконкой
 * 
 * Эта функция добавляет элемент меню для сравнения товаров
 * аналогично тому, как плагин добавляет счетчик избранного
 * 
 * @param string $items HTML элементы меню
 * @param object $args Аргументы меню
 * @return string Обновленные элементы меню
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'wishlist-custom-styles', get_template_directory_uri() . '/css/wishlist.css?' . time() );
} );

function westface_add_compare_counter_to_menu($items, $args) {
    // Проверяем, что используется основное меню (primary)
    if ($args->theme_location == 'primary') {
        
        // Получаем список товаров в сравнении через класс плагина
        if (class_exists('THWWC\thpublic\THWWC_Public_Settings')) {
            $compare_products = \THWWC\thpublic\THWWC_Public_Settings::get_compare_products();
        } else {
            // Если класс недоступен, пытаемся получить напрямую
            if (is_user_logged_in() && (($user_id = get_current_user_id()) > 0)) {
                $thwwc_products = get_user_meta($user_id, 'thwwc_compare');
                $compare_products = !empty($thwwc_products) ? $thwwc_products[0] : array();
            } else {
                $thwwc_key = isset($_COOKIE['thwwc_key']) ? sanitize_key($_COOKIE['thwwc_key']) : '#';
                $compare_products = get_option('thwwc_compare_'.$thwwc_key) ? get_option('thwwc_compare_'.$thwwc_key) : array();
            }
        }
        
        // Считаем количество товаров в сравнении
        $count = empty($compare_products) ? 0 : count($compare_products);
        
        // Получаем URL страницы сравнения
        // Пытаемся получить из настроек плагина
        if (class_exists('THWWC\base\THWWC_Utils')) {
            $compare_settings = \THWWC\base\THWWC_Utils::thwwc_get_compare_table_settings();
            $page_id = isset($compare_settings['compare_page']) ? $compare_settings['compare_page'] : '';
            $permalink = $page_id ? get_permalink($page_id) : '#';
        } else {
            // Если класс недоступен, используем заглушку
            $permalink = '#';
        }
        
        // Формируем HTML для счетчика сравнения
        // Используем аналогичную структуру, как у wishlist
        $compare_counter = '<li class="menu-item thwwc-menu-item thwwc-compare-menu-item">';
        $compare_counter .= '<a href="' . esc_url($permalink) . '" class="thwwac-counter-btn thwwac-compare-counter-btn">';
        
        // Добавляем иконку для сравнения (используем иконку из плагина)
        // Можно использовать класс thwwac-icon для единообразия стилей
        $compare_counter .= '<i class="thwwac-icon thwwac-counter-icon thwwac-compare-icon"></i>';
        
        // Добавляем счетчик с количеством товаров
        $compare_counter .= '<span id="thwwac_compare_count" class="button">' . esc_html($count) . '</span>';
        $compare_counter .= '</a>';
        $compare_counter .= '</li>';
        
        // Добавляем счетчик сравнения в конец меню
        $items .= $compare_counter;
    }
    
    return $items;
}
// Подключаем функцию к хуку меню
add_filter('wp_nav_menu_items', 'westface_add_compare_counter_to_menu', 10, 2);

/**
 * Подключает JavaScript для динамического обновления счетчика сравнения
 * 
 * Регистрирует и подключает скрипт compare-counter.js,
 * который обновляет счетчик сравнения при добавлении/удалении товаров
 */
function westface_enqueue_compare_counter_script() {
    // Подключаем jQuery как зависимость
    // Регистрируем скрипт счетчика сравнения
    wp_enqueue_script(
        'westface-compare-counter', // Уникальный идентификатор скрипта
        get_template_directory_uri() . '/js/compare-counter.js', // Путь к файлу
        array('jquery'), // Зависимости (требуется jQuery)
        '1.0.0', // Версия скрипта
        true // Загружать в футере
    );
}
// Подключаем скрипт на фронтенде сайта
add_action('wp_enqueue_scripts', 'westface_enqueue_compare_counter_script');

/**
 * Добавляет AJAX обработчик для обновления счетчика сравнения
 * 
 * Эта функция позволяет динамически обновлять счетчик
 * при добавлении/удалении товаров из сравнения через AJAX
 */
function westface_get_compare_count_ajax() {
    // Получаем список товаров в сравнении
    if (class_exists('THWWC\thpublic\THWWC_Public_Settings')) {
        $compare_products = \THWWC\thpublic\THWWC_Public_Settings::get_compare_products();
    } else {
        if (is_user_logged_in() && (($user_id = get_current_user_id()) > 0)) {
            $thwwc_products = get_user_meta($user_id, 'thwwc_compare');
            $compare_products = !empty($thwwc_products) ? $thwwc_products[0] : array();
        } else {
            $thwwc_key = isset($_COOKIE['thwwc_key']) ? sanitize_key($_COOKIE['thwwc_key']) : '#';
            $compare_products = get_option('thwwc_compare_'.$thwwc_key) ? get_option('thwwc_compare_'.$thwwc_key) : array();
        }
    }
    
    // Отправляем количество товаров
    $count = empty($compare_products) ? 0 : count($compare_products);
    wp_send_json_success(array('count' => $count));
}
// Регистрируем AJAX обработчики для авторизованных и неавторизованных пользователей
add_action('wp_ajax_get_compare_count', 'westface_get_compare_count_ajax');
add_action('wp_ajax_nopriv_get_compare_count', 'westface_get_compare_count_ajax');


/**
 * Проверяет, находимся ли мы на странице сравнения товаров
 * 
 * Функция проверяет наличие шорткода [westface_compare_table] 
 * в содержимом текущей страницы
 * 
 * @return bool true если мы на странице сравнения, иначе false
 */
function westface_is_compare_page() {
    // Проверяем, что мы на странице (не в архиве, не на главной)
    if (!is_page()) {
        return false;
    }
    
    // Получаем текущий пост/страницу
    global $post;
    
    // Проверяем наличие шорткода в содержимом страницы
    if ($post && has_shortcode($post->post_content, 'westface_compare_table')) {
        return true;
    }
    
    return false;
}

/**
 * Custom Shortcode for WooCommerce Samples Form
 * Usage: [wc_billing_form]
 */
function westface_wc_billing_form_shortcode($atts) {
    // Parse shortcode attributes
    $atts = shortcode_atts(array(
        'button_text' => __('Send', 'woocommerce'),
        'class' => ''
    ), $atts);
    
    // Start output buffering
    ob_start();
    
    // Get checkout object
    $checkout = WC()->checkout();
    
    ?>
    <div class="wc-billing-form-wrapper <?php echo esc_attr($atts['class']); ?>">
        
        <form class="wc-billing-form" id="wc-billing-form-popup" method="post">
            <?php wp_nonce_field('wc_billing_form_submit', 'wc_billing_form_nonce'); ?>
            
            <!-- Hidden field for product/sample names (filled dynamically via JavaScript) -->
            <input type="hidden" name="product_samples" id="product_samples" value="" />
            
            <div class="wc-billing-fields">
                <?php
                // Get billing fields
                $billing_fields = $checkout->get_checkout_fields('billing');
                
                // Remove unnecessary fields if you want
                // unset($billing_fields['billing_company']);
                
                foreach ($billing_fields as $key => $field) {
                    // Skip email confirmation or other fields you don't need
                    if (isset($field['type']) && $field['type'] === 'email') {
                        // Keep email field
                    }
                    
                    woocommerce_form_field($key, $field, $checkout->get_value($key));
                }
                ?>
                
                <!-- Order Notes -->
                <div class="form-row wc-billing-order-notes">
                    <label for="order_notes"><?php _e('Additional information', 'woocommerce'); ?> <span class="optional"><?php _e('(optional)', 'woocommerce'); ?></span></label>
                    <textarea name="order_notes" id="order_notes" class="input-text" placeholder="<?php esc_attr_e('Notes about your order, e.g. special notes for delivery.', 'woocommerce'); ?>" rows="4"></textarea>
                </div>
                
                <!-- Privacy Policy Checkbox -->
                <div class="form-row wc-billing-privacy-checkbox">
                    <label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
                        <input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="privacy_policy" id="privacy_policy" required />
                        <span class="woocommerce-terms-and-conditions-checkbox-text">
                            <?php 
                            $privacy_page_id = wc_privacy_policy_page_id();
                            if ($privacy_page_id) {
                                printf(
                                    __('I have read and agree to the website %s', 'woocommerce'),
                                    '<a href="' . esc_url(get_permalink($privacy_page_id)) . '" class="woocommerce-privacy-policy-link" target="_blank">' . __('privacy policy', 'woocommerce') . '</a>'
                                );
                            } else {
                                _e('I agree to the privacy policy', 'woocommerce');
                            }
                            ?>
                            <span class="required">*</span>
                        </span>
                    </label>
                </div>
            </div>
            
            <div class="wc-billing-form-actions">
                <button type="submit" class="button wc-billing-submit-btn">
                    <?php echo esc_html($atts['button_text']); ?>
                </button>
            </div>
            
            <div class="wc-billing-form-response" style="display:none;"></div>
        </form>
    </div>
    
    <style>
        .wc-billing-form-wrapper {
            max-width: 600px;
            margin: 0 auto;
            padding: 40px 0 20px;
        }
        
        .wc-billing-fields {
            display: grid;
            gap: 15px;
            grid-template-columns: repeat(2, 1fr);
        }
        
        .wc-billing-fields .form-row {
            margin-bottom: 0;
            grid-column: 1 / -1;
        }
        
        .wc-billing-fields label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        
        .wc-billing-fields input[type="text"],
        .wc-billing-fields input[type="email"],
        .wc-billing-fields input[type="tel"],
        .wc-billing-fields select,
        .wc-billing-fields textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-light);
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .wc-billing-fields input:focus,
        .wc-billing-fields select:focus,
        .wc-billing-fields textarea:focus {
            outline: none;
            border-color: #00d4aa;
        }
        
        .wc-billing-fields .required {
            color: #ff0000;
        }
        
        .wc-billing-order-notes {
            margin-top: 15px;
        }
        
        .wc-billing-order-notes label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .wc-billing-order-notes .optional {
            font-weight: 400;
            color: #999;
            font-size: 0.9em;
        }
        
        .wc-billing-order-notes textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-light, #ddd);
            border-radius: 4px;
            font-size: 14px;
            font-family: inherit;
            resize: vertical;
            transition: border-color 0.3s;
        }
        
        .wc-billing-order-notes textarea:focus {
            outline: none;
            border-color: #00d4aa;
        }
        
        .wc-billing-privacy-checkbox {
            margin-top: 20px;
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 4px;
            border: 1px solid #ddd;
        }
        
        .wc-billing-privacy-checkbox label {
            display: flex;
            align-items: flex-start;
            cursor: pointer;
            margin: 0;
        }
        
        .wc-billing-privacy-checkbox input[type="checkbox"] {
            width: auto;
            margin-right: 10px;
            margin-top: 3px;
            flex-shrink: 0;
        }
        
        .wc-billing-privacy-checkbox .woocommerce-terms-and-conditions-checkbox-text {
            font-size: 14px;
            line-height: 1.5;
        }
        
        .wc-billing-privacy-checkbox .woocommerce-privacy-policy-link {
            color: #00d4aa;
            text-decoration: underline;
        }
        
        .wc-billing-privacy-checkbox .woocommerce-privacy-policy-link:hover {
            color: #00b894;
        }
        
        .wc-billing-form-actions {
            margin-top: 20px;
        }
        
        .wc-billing-submit-btn {
            width: 100%;
            padding: 12px 24px;
            background-color: #00d4aa;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .wc-billing-submit-btn:hover {
            background-color: #00b894;
        }
        
        .wc-billing-form-response {
            margin-top: 15px;
            padding: 12px;
            border-radius: 4px;
        }
        
        .wc-billing-form-response.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .wc-billing-form-response.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Two column layout for some fields */
        @media (min-width: 768px) {

            .form-row-last {
                grid-column: 2 / 3 !important;
            }
            
            .form-row-first {
                grid-column: 1 / 2 !important;
            }
        }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        $('#wc-billing-form-popup').on('submit', function(e) {
            e.preventDefault();
            
            var form = $(this);
            var submitBtn = form.find('.wc-billing-submit-btn');
            var responseDiv = form.find('.wc-billing-form-response');
            var privacyCheckbox = form.find('#privacy_policy');
            
            // Check if privacy policy is accepted
            if (!privacyCheckbox.is(':checked')) {
                responseDiv.show().removeClass('success').addClass('error');
                responseDiv.html('<?php echo esc_js(__('You must agree to the privacy policy.', 'woocommerce')); ?>');
                
                // Highlight checkbox
                privacyCheckbox.closest('.wc-billing-privacy-checkbox').css('border-color', '#ff0000');
                
                setTimeout(function() {
                    privacyCheckbox.closest('.wc-billing-privacy-checkbox').css('border-color', '');
                }, 3000);
                
                return false;
            }
            
            // Disable submit button
            submitBtn.prop('disabled', true).text('<?php echo esc_js(__('Sending...', 'woocommerce')); ?>');
            responseDiv.hide();
            
            // Collect form data
            var formData = form.serialize();
            formData += '&action=submit_wc_billing_form';
            
            console.log('Submitting billing form...');
            
            // Send AJAX request
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: formData,
                success: function(response) {
                    console.log('Response received:', response);
                    responseDiv.show();
                    
                    if (response.success) {
                        responseDiv.removeClass('error').addClass('success');
                        responseDiv.html(response.data.message);
                        
                        // Log order ID if available
                        if (response.data.order_id) {
                            console.log('Order created with ID:', response.data.order_id);
                        }
                        
                        form[0].reset();
                        
                        // Close popup after 3 seconds if using Popup Maker
                        setTimeout(function() {
                            if (PUM && typeof PUM == 'object') {
                                PUM.close(window.popupID || null);
                            }
                        }, 2000);
                    } else {
                        responseDiv.removeClass('success').addClass('error');
                        responseDiv.html(response.data.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error:', status, error);
                    responseDiv.show().removeClass('success').addClass('error');
                    responseDiv.html('<?php echo esc_js(__('An error occurred. Please try again.', 'woocommerce')); ?>');
                },
                complete: function() {
                    submitBtn.prop('disabled', false).text('<?php echo esc_js($atts['button_text']); ?>');
                }
            });
        });
        
        // Remove error highlight when checkbox is clicked
        $('#privacy_policy').on('change', function() {
            $(this).closest('.wc-billing-privacy-checkbox').css('border-color', '');
        });
    });
    </script>
    <?php
    
    return ob_get_clean();
}
add_shortcode('wc_billing_form', 'westface_wc_billing_form_shortcode');

/**
 * AJAX Handler for Samples Form Submission
 */
function westface_handle_billing_form_submission() {
    // Log start of function
    error_log('=== Samples Form Submission Started ===');
    
    // Verify nonce
    if (!isset($_POST['wc_billing_form_nonce']) || !wp_verify_nonce($_POST['wc_billing_form_nonce'], 'wc_billing_form_submit')) {
        error_log('Samples Form: Security check failed');
        wp_send_json_error(array('message' => __('Security check failed.', 'woocommerce')));
    }
    
    // Check privacy policy checkbox
    if (!isset($_POST['privacy_policy']) || $_POST['privacy_policy'] !== 'on') {
        error_log('Samples Form: Privacy policy not accepted');
        wp_send_json_error(array('message' => __('You must agree to the privacy policy.', 'woocommerce')));
    }
    
    // Validate and sanitize fields
    $billing_data = array();
    $required_fields = array('billing_first_name', 'billing_last_name', 'billing_email', 'billing_address_1', 'billing_city', 'billing_postcode');
    $errors = array();
    
    // Check required fields
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $errors[] = sprintf(__('The %s field is required.', 'woocommerce'), str_replace('billing_', '', $field));
        } else {
            $billing_data[$field] = sanitize_text_field($_POST[$field]);
        }
    }
    
    // Validate email
    if (!empty($_POST['billing_email']) && !is_email($_POST['billing_email'])) {
        $errors[] = __('Invalid email format.', 'woocommerce');
    }
    
    // If there are errors, return them
    if (!empty($errors)) {
        error_log('Samples Form: Validation errors: ' . implode(', ', $errors));
        wp_send_json_error(array('message' => implode('<br>', $errors)));
    }
    
    // Collect all billing fields
    $all_billing_fields = array(
        'billing_first_name',
        'billing_last_name',
        'billing_company',
        'billing_address_1',
        'billing_address_2',
        'billing_city',
        'billing_state',
        'billing_postcode',
        'billing_country',
        'billing_email',
        'billing_phone'
    );
    
    foreach ($all_billing_fields as $field) {
        if (isset($_POST[$field])) {
            $billing_data[$field] = sanitize_text_field($_POST[$field]);
        }
    }
    
    // Get product samples field
    $product_samples = '';
    if (isset($_POST['product_samples']) && !empty($_POST['product_samples'])) {
        $product_samples = sanitize_textarea_field($_POST['product_samples']);
    }
    
    // Get order notes field
    $order_notes = '';
    if (isset($_POST['order_notes']) && !empty($_POST['order_notes'])) {
        $order_notes = sanitize_textarea_field($_POST['order_notes']);
    }
    
    error_log('Samples Form: Data collected: ' . print_r($billing_data, true));
    error_log('Samples Form: Product samples: ' . $product_samples);
    error_log('Samples Form: Order notes: ' . $order_notes);
    
    // Create WooCommerce Order
    try {
        $order = wc_create_order();
        
        if (is_wp_error($order)) {
            error_log('Samples Form: Failed to create order: ' . $order->get_error_message());
            throw new Exception(__('Failed to create order.', 'woocommerce'));
        }
        
        // Prepare billing address without 'billing_' prefix for set_address()
        $address_data = array();
        foreach ($billing_data as $key => $value) {
            // Remove 'billing_' prefix
            $new_key = str_replace('billing_', '', $key);
            $address_data[$new_key] = $value;
        }
        
        error_log('Samples Form: Address data prepared: ' . print_r($address_data, true));
        
        // Set billing address using set_address() method
        $order->set_address($address_data, 'billing');
        
        // Alternative: Set each field individually (more reliable)
        // This ensures all fields are saved correctly
        if (isset($billing_data['billing_first_name'])) {
            $order->set_billing_first_name($billing_data['billing_first_name']);
        }
        if (isset($billing_data['billing_last_name'])) {
            $order->set_billing_last_name($billing_data['billing_last_name']);
        }
        if (isset($billing_data['billing_company'])) {
            $order->set_billing_company($billing_data['billing_company']);
        }
        if (isset($billing_data['billing_address_1'])) {
            $order->set_billing_address_1($billing_data['billing_address_1']);
        }
        if (isset($billing_data['billing_address_2'])) {
            $order->set_billing_address_2($billing_data['billing_address_2']);
        }
        if (isset($billing_data['billing_city'])) {
            $order->set_billing_city($billing_data['billing_city']);
        }
        if (isset($billing_data['billing_state'])) {
            $order->set_billing_state($billing_data['billing_state']);
        }
        if (isset($billing_data['billing_postcode'])) {
            $order->set_billing_postcode($billing_data['billing_postcode']);
        }
        if (isset($billing_data['billing_country'])) {
            $order->set_billing_country($billing_data['billing_country']);
        }
        if (isset($billing_data['billing_email'])) {
            $order->set_billing_email($billing_data['billing_email']);
        }
        if (isset($billing_data['billing_phone'])) {
            $order->set_billing_phone($billing_data['billing_phone']);
        }
        
        error_log('Samples Form: Billing address set individually');
        
        // Set order meta
        $order->update_meta_data('_billing_form_submission', 'yes');
        $order->update_meta_data('_billing_form_date', current_time('mysql'));
        
        // Save product samples if provided
        if (!empty($product_samples)) {
            $order->update_meta_data('_product_samples', $product_samples);
            error_log('Samples Form: Product samples saved: ' . $product_samples);
        }
        
        // Save order notes if provided
        if (!empty($order_notes)) {
            $order->update_meta_data('_order_notes', $order_notes);
            $order->set_customer_note($order_notes);
            error_log('Samples Form: Order notes saved: ' . $order_notes);
        }
        
        // Add a note to the order
        $order_note = __('Order created from billing form submission.', 'woocommerce');
        if (!empty($product_samples)) {
            $order_note .= "\n" . __('Requested samples:', 'woocommerce') . "\n" . $product_samples;
        }
        if (!empty($order_notes)) {
            $order_note .= "\n" . __('Customer notes:', 'woocommerce') . "\n" . $order_notes;
        }
        $order->add_order_note($order_note);
        
        // Set order status to 'processing' or 'pending'
        $order->set_status('pending', __('Awaiting confirmation', 'woocommerce'));
        
        // Save the order
        $order->save();
        
        $order_id = $order->get_id();
        error_log('Samples Form: Order created successfully with ID: ' . $order_id);
        
    } catch (Exception $e) {
        error_log('Samples Form: Exception creating order: ' . $e->getMessage());
        wp_send_json_error(array('message' => __('Error creating order. Please try again.', 'woocommerce')));
        return;
    }
    
    // Send email notification with better headers
    $to = get_option('admin_email');
    $subject = sprintf(__('New Request from Samples Form - Order #%s', 'woocommerce'), $order_id);
    
    // Build HTML email
    $message = '<html><body style="font-family: Arial, sans-serif;">';
    $message .= '<h2>' . __('New Request Received from Form', 'woocommerce') . '</h2>';
    $message .= '<p><strong>' . __('Order Number:', 'woocommerce') . '</strong> #' . $order_id . '</p>';
    $message .= '<p><a href="' . admin_url('post.php?post=' . $order_id . '&action=edit') . '">' . __('View Order in Admin', 'woocommerce') . '</a></p>';
    $message .= '<hr>';
    $message .= '<h3>' . __('Customer Details:', 'woocommerce') . '</h3>';
    $message .= '<table style="border-collapse: collapse; width: 100%;">';
    
    foreach ($billing_data as $key => $value) {
        if (!empty($value)) {
            $field_name = str_replace('billing_', '', $key);
            $field_name = ucfirst(str_replace('_', ' ', $field_name));
            $message .= '<tr>';
            $message .= '<td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">' . esc_html($field_name) . ':</td>';
            $message .= '<td style="padding: 8px; border: 1px solid #ddd;">' . esc_html($value) . '</td>';
            $message .= '</tr>';
        }
    }
    
    $message .= '</table>';
    
    // Add product samples if provided
    if (!empty($product_samples)) {
        $message .= '<hr>';
        $message .= '<h3>' . __('Requested Samples:', 'woocommerce') . '</h3>';
        $message .= '<div style="padding: 15px; background-color: #f9f9f9; border-left: 4px solid #00d4aa; margin: 15px 0;">';
        $message .= '<pre style="margin: 0; font-family: Arial, sans-serif; white-space: pre-wrap; word-wrap: break-word;">' . esc_html($product_samples) . '</pre>';
        $message .= '</div>';
    }
    
    // Add order notes if provided
    if (!empty($order_notes)) {
        $message .= '<hr>';
        $message .= '<h3>' . __('Order Notes:', 'woocommerce') . '</h3>';
        $message .= '<div style="padding: 15px; background-color: #fff3cd; border-left: 4px solid #ffc107; margin: 15px 0;">';
        $message .= '<p style="margin: 0; white-space: pre-wrap; word-wrap: break-word;">' . esc_html($order_notes) . '</p>';
        $message .= '</div>';
    }
    
    $message .= '<hr>';
    $message .= '<p style="color: #666; font-size: 12px;">' . __('This is an automatic notification.', 'woocommerce') . ' ' . __('Date:', 'woocommerce') . ' ' . current_time('d.m.Y H:i:s') . '</p>';
    $message .= '</body></html>';
    
    // Set email headers
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
        'Reply-To: ' . $billing_data['billing_email']
    );
    
    // Send email
    $mail_sent = wp_mail($to, $subject, $message, $headers);
    
    if ($mail_sent) {
        error_log('Samples Form: Email sent successfully to ' . $to);
    } else {
        error_log('Samples Form: Failed to send email to ' . $to);
        // Log mail error if available
        global $phpmailer;
        if (isset($phpmailer)) {
            error_log('Samples Form: PHPMailer error: ' . $phpmailer->ErrorInfo);
        }
    }
    
    // Send confirmation email to customer
    $customer_subject = __('Thank you for your request', 'woocommerce');
    $customer_message = '<html><body style="font-family: Arial, sans-serif;">';
    $customer_message .= '<h2>' . sprintf(__('Hello, %s!', 'woocommerce'), esc_html($billing_data['billing_first_name'])) . '</h2>';
    $customer_message .= '<p>' . __('Thank you for your request. We have received your information and will contact you shortly.', 'woocommerce') . '</p>';
    $customer_message .= '<p><strong>' . __('Your Request Number:', 'woocommerce') . '</strong> #' . $order_id . '</p>';
    
    // Add product samples if provided
    if (!empty($product_samples)) {
        $customer_message .= '<hr>';
        $customer_message .= '<h3>' . __('You Requested Samples:', 'woocommerce') . '</h3>';
        $customer_message .= '<div style="padding: 15px; background-color: #f9f9f9; border-left: 4px solid #00d4aa; margin: 15px 0;">';
        $customer_message .= '<pre style="margin: 0; font-family: Arial, sans-serif; white-space: pre-wrap; word-wrap: break-word;">' . esc_html($product_samples) . '</pre>';
        $customer_message .= '</div>';
    }
    
    // Add order notes if provided
    if (!empty($order_notes)) {
        $customer_message .= '<hr>';
        $customer_message .= '<h3>' . __('Your Notes:', 'woocommerce') . '</h3>';
        $customer_message .= '<div style="padding: 15px; background-color: #fff3cd; border-left: 4px solid #ffc107; margin: 15px 0;">';
        $customer_message .= '<p style="margin: 0; white-space: pre-wrap; word-wrap: break-word;">' . esc_html($order_notes) . '</p>';
        $customer_message .= '</div>';
    }
    
    $customer_message .= '<hr>';
    $customer_message .= '<p>' . __('Best regards,', 'woocommerce') . '<br>' . get_bloginfo('name') . '</p>';
    $customer_message .= '</body></html>';
    
    $customer_headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
    );
    
    $customer_mail_sent = wp_mail($billing_data['billing_email'], $customer_subject, $customer_message, $customer_headers);
    
    if ($customer_mail_sent) {
        error_log('Samples Form: Confirmation email sent to customer: ' . $billing_data['billing_email']);
    } else {
        error_log('Samples Form: Failed to send confirmation email to customer');
    }
    
    // Save to user meta if user is logged in
    if (is_user_logged_in()) {
        $user_id = get_current_user_id();
        foreach ($billing_data as $key => $value) {
            update_user_meta($user_id, $key, $value);
        }
        error_log('Samples Form: User meta updated for user ID: ' . $user_id);
    }
    
    error_log('=== Samples Form Submission Completed Successfully ===');
    
    wp_send_json_success(array(
        'message' => __('Thanks! Your data has been successfully sent. Order #', 'woocommerce') . $order_id,
        'order_id' => $order_id
    ));
}
add_action('wp_ajax_submit_wc_billing_form', 'westface_handle_billing_form_submission');
add_action('wp_ajax_nopriv_submit_wc_billing_form', 'westface_handle_billing_form_submission');

/**
 * Display Product Samples in WooCommerce Order Admin
 */
add_action('woocommerce_admin_order_data_after_billing_address', 'display_product_samples_in_admin_order');
function display_product_samples_in_admin_order($order) {
    $product_samples = $order->get_meta('_product_samples');
    $order_notes = $order->get_meta('_order_notes');
    
    if (!empty($product_samples)) {
        ?>
        <div class="" style="margin-top: 20px;">
            <h3><?php _e('Requested Samples', 'woocommerce'); ?></h3>
            <div style="padding: 15px; background-color: #f9f9f9; border-left: 4px solid #00d4aa; margin-top: 10px;">
                <div style="white-space: pre-wrap; word-wrap: break-word;"><?php echo esc_html($product_samples); ?></div>
            </div>
        </div>
        <?php
    }
    
    if (!empty($order_notes)) {
        ?>
        <div class="" style="margin-top: 20px;">
            <h3><?php _e('Customer Notes', 'woocommerce'); ?></h3>
            <div style="padding: 15px; background-color: #fff3cd; border-left: 4px solid #ffc107; margin-top: 10px;">
                <div style="white-space: pre-wrap; word-wrap: break-word;"><?php echo esc_html($order_notes); ?></div>
            </div>
        </div>
        <?php
    }
}

/**
 * Add Product Samples column to Orders list in admin
 */
add_filter('manage_edit-shop_order_columns', 'add_product_samples_column_to_orders');
function add_product_samples_column_to_orders($columns) {
    // Add after order number
    $new_columns = array();
    foreach ($columns as $key => $column) {
        $new_columns[$key] = $column;
        if ($key === 'order_number') {
            $new_columns['product_samples'] = __('Samples', 'woocommerce');
        }
    }
    return $new_columns;
}

/**
 * Display Product Samples in Orders list column
 */
add_action('manage_shop_order_posts_custom_column', 'display_product_samples_in_orders_column', 10, 2);
function display_product_samples_in_orders_column($column, $post_id) {
    if ($column === 'product_samples') {
        $order = wc_get_order($post_id);
        $product_samples = $order->get_meta('_product_samples');
        
        if (!empty($product_samples)) {
            // Count lines
            $lines = explode("\n", $product_samples);
            $count = count($lines);
            
            echo '<span class="has-samples" style="color: #00d4aa; font-weight: bold;" title="' . esc_attr($product_samples) . '">';
            echo '📦 ' . $count . ' ' . ($count === 1 ? 'sample' : 'samples');
            echo '</span>';
        } else {
            echo '<span style="color: #999;">-</span>';
        }
    }
}