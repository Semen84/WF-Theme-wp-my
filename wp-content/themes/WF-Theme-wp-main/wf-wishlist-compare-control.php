<?php
/**
 * Wishlist and Compare Control
 * 
 * Управляет отображением кнопок избранного и сравнения
 * на основе настроек и контекста страницы
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

class WF_Wishlist_Compare_Control {
    
    private $wishlist_page_id;
    private $show_compare_button;
    private $show_wishlist_button;
    
    public function __construct() {
        $this->wishlist_page_id = $this->get_wishlist_page_id();
        $this->show_compare_button = $this->get_compare_button_setting();
        $this->show_wishlist_button = $this->get_wishlist_button_setting();
        
        // Инициализируем хуки
        $this->init_hooks();
    }
    
    /**
     * Инициализируем хуки
     */
    private function init_hooks() {
        // Управляем кнопками сравнения
        add_filter('thwwc_show_compare_button', array($this, 'control_compare_button'), 10, 2);
        
        // Управляем кнопками избранного
        add_filter('thwwc_show_wishlist_button', array($this, 'control_wishlist_button'), 10, 2);
        
        // Добавляем стили и скрипты
        add_action('wp_enqueue_scripts', array($this, 'add_custom_styles'));
        add_action('wp_enqueue_scripts', array($this, 'add_custom_scripts'));
        
        // Настройка шаблона для страницы избранного
        add_action('template_redirect', array($this, 'setup_wishlist_template'));
        add_filter('template_include', array($this, 'use_wishlist_template'));
        add_filter('wc_get_template', array($this, 'locate_wishlist_template'), 10, 5);
        
        // Добавляем класс к body для страницы избранного
        add_filter('body_class', array($this, 'add_wishlist_body_class'));
        
        // Добавляем стили для страницы избранного
        add_action('wp_enqueue_scripts', array($this, 'add_wishlist_styles'));
        
        // Переопределяем шаблон плагина
        add_action('template_redirect', array($this, 'override_plugin_template'));
        
        // Принудительно применяем шаблон
        add_action('template_redirect', array($this, 'force_wishlist_template'));
        add_filter('template_include', array($this, 'force_wishlist_template_override'));
        
    }
    
    /**
     * Получаем ID страницы избранного
     */
    private function get_wishlist_page_id() {
        // Сначала пробуем получить из настроек плагина
        if (class_exists('THWWC\base\THWWC_Utils')) {
            $plugin_options = THWWC\base\THWWC_Utils::thwwc_get_general_settings();
            if (isset($plugin_options['wishlist_page']) && !empty($plugin_options['wishlist_page'])) {
                return intval($plugin_options['wishlist_page']);
            }
        }
        
        // Fallback - ищем страницу по slug
        $wishlist_page = get_page_by_path('suosikkeihin');
        if ($wishlist_page) {
            return $wishlist_page->ID;
        }
        
        return null;
    }
    
    /**
     * Получаем настройку для кнопки сравнения
     */
    private function get_compare_button_setting() {
        return get_option('wf_show_compare_button', 'wishlist_only');
    }
    
    /**
     * Получаем настройку для кнопки избранного
     */
    private function get_wishlist_button_setting() {
        return get_option('wf_show_wishlist_button', 'everywhere');
    }
    
    /**
     * Проверяем, что мы на странице избранного
     */
    private function is_wishlist_page() {
        return is_page($this->wishlist_page_id);
    }
    
    /**
     * Управляем отображением кнопки сравнения
     */
    public function control_compare_button($show, $product_id) {
        // На странице избранного всегда показываем кнопку сравнения
        if ($this->is_wishlist_page()) {
            return true;
        }
        
        // В других местах скрываем кнопку сравнения
        if ($this->show_compare_button === 'wishlist_only') {
            return false;
        }
        
        return $show;
    }
    
    /**
     * Управляем отображением кнопки избранного
     */
    public function control_wishlist_button($show, $product_id) {
        // На странице избранного показываем кнопку удаления
        if ($this->is_wishlist_page()) {
            return true;
        }
        
        // В других местах показываем кнопку добавления
        if ($this->show_wishlist_button === 'everywhere') {
            return true;
        }
        
        return $show;
    }
    
    /**
     * Добавляем кастомные стили
     */
    public function add_custom_styles() {
        if (!$this->is_wishlist_page()) {
            return;
        }
        
        wp_add_inline_style('woocommerce-general', $this->get_custom_styles());
    }
    
    /**
     * Добавляем кастомные скрипты
     */
    public function add_custom_scripts() {
        if (!$this->is_wishlist_page()) {
            return;
        }
        
        wp_add_inline_script('jquery', $this->get_custom_scripts());
    }
    
    /**
     * Получаем кастомные стили
     */
    private function get_custom_styles() {
        return '
        .wishlist-product-item {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            background: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .wishlist-product-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .wishlist-product-price {
            font-size: 16px;
            color: #007cba;
            margin-bottom: 15px;
        }
        
        .wishlist-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .wishlist-compare-btn {
            background: #007cba;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .wishlist-compare-btn:hover {
            background: #005a87;
            color: white;
        }
        
        .wishlist-remove-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .wishlist-remove-btn:hover {
            background: #c82333;
            color: white;
        }
        
        .wishlist-add-to-cart-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .wishlist-add-to-cart-btn:hover {
            background: #218838;
            color: white;
        }
        ';
    }
    
    /**
     * Получаем кастомные скрипты
     */
    private function get_custom_scripts() {
        return '
        jQuery(document).ready(function($) {
            // НЕ обрабатываем кнопки сравнения - позволяем плагину работать
            // Плагин сам обработает клик и откроет попап
            
            // НЕ обрабатываем кнопки удаления здесь - они обрабатываются в wf-wishlist-template-override.php
            // Это предотвращает дублирование обработчиков и множественные confirm() окна
        });
        ';
    }
    
    /**
     * Настройка шаблона для страницы избранного
     */
    public function setup_wishlist_template() {
        if (!$this->is_wishlist_page()) {
            return;
        }
        
        // Принудительно применяем наш шаблон
        add_filter('template_include', array($this, 'force_wishlist_template_override'));
    }
    
    /**
     * Используем шаблон для страницы избранного
     */
    public function use_wishlist_template($template) {
        if (!$this->is_wishlist_page()) {
            return $template;
        }
        
        $custom_template = get_template_directory() . '/templates/thwwac-wishlist.php';
        if (file_exists($custom_template)) {
            return $custom_template;
        }
        
        return $template;
    }
    
    /**
     * Локализуем шаблон для страницы избранного
     */
    public function locate_wishlist_template($template, $template_name, $args, $template_path, $default_path) {
        if (!$this->is_wishlist_page()) {
            return $template;
        }
        
        if ($template_name === 'content-product.php') {
            $custom_template = get_template_directory() . '/woocommerce/content-wishlist-product.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        
        return $template;
    }
    
    /**
     * Добавляем класс к body для страницы избранного
     */
    public function add_wishlist_body_class($classes) {
        if ($this->is_wishlist_page()) {
            $classes[] = 'wishlist-page';
        }
        
        return $classes;
    }
    
    /**
     * Добавляем стили для страницы избранного
     */
    public function add_wishlist_styles() {
        if (!$this->is_wishlist_page()) {
            return;
        }
        
        wp_add_inline_style('woocommerce-general', $this->get_wishlist_styles());
    }
    
    /**
     * Получаем стили для страницы избранного
     */
    private function get_wishlist_styles() {
        return '
        .wishlist-page .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        
        .wishlist-page .wishlist-product-item {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            background: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        ';
    }
    
    /**
     * Переопределяем шаблон плагина
     */
    public function override_plugin_template() {
        if (!$this->is_wishlist_page()) {
            return;
        }
        
        // Принудительно применяем наш шаблон
        add_filter('template_include', array($this, 'force_wishlist_template_override'));
    }
    
    /**
     * Принудительно применяем шаблон
     */
    public function force_wishlist_template() {
        if (!$this->is_wishlist_page()) {
            return;
        }
        
        // Принудительно применяем наш шаблон
        add_filter('template_include', array($this, 'force_wishlist_template_override'));
    }
    
    /**
     * Принудительно переопределяем шаблон
     */
    public function force_wishlist_template_override($template) {
        if (!$this->is_wishlist_page()) {
            return $template;
        }
        
        $custom_template = get_template_directory() . '/templates/thwwac-wishlist.php';
        if (file_exists($custom_template)) {
            return $custom_template;
        }
        
        return $template;
    }
    
    /**
     * Получаем путь к шаблону избранного
     */
    private function get_wishlist_template_path() {
        return get_template_directory() . '/templates/thwwac-wishlist.php';
    }
    
    /**
     * Получаем контент шаблона избранного
     */
    private function get_wishlist_product_content($product) {
        ob_start();
        include $this->get_wishlist_template_path();
        return ob_get_clean();
    }
    
    /**
     * Получаем кастомный шаблон избранного
     */
    public function get_custom_wishlist_template() {
        if (!$this->is_wishlist_page()) {
            return null;
        }
        
        $template_path = get_template_directory() . '/templates/thwwac-wishlist.php';
        if (file_exists($template_path)) {
            return $template_path;
        }
        
        return null;
    }
    
    /**
     * Получаем товары из избранного
     */
    private function get_wishlist_products() {
        if (class_exists('THWWC\thpublic\THWWC_Public_Settings')) {
            return THWWC\thpublic\THWWC_Public_Settings::get_wishlist_products();
        }
        
        return array();
    }
}

// Инициализируем класс
new WF_Wishlist_Compare_Control();
