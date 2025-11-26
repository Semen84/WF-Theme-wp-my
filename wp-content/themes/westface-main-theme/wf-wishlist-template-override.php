<?php
/**
 * Wishlist Template Override
 * 
 * Переопределяет шаблон страницы избранного для использования
 * кастомного дизайна карточек товаров
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

class WF_Wishlist_Template_Override {
    
    private $wishlist_page_id;
    
    public function __construct() {
        $this->wishlist_page_id = $this->get_wishlist_page_id();
        
        if (!$this->wishlist_page_id) {
            return;
        }
        
        // Переопределяем шорткод плагина
        add_action('init', array($this, 'override_wishlist_shortcode'));
        
        // Добавляем стили и скрипты для страницы избранного
        add_action('wp_enqueue_scripts', array($this, 'add_wishlist_styles'));
        add_action('wp_enqueue_scripts', array($this, 'add_wishlist_scripts'));
        
        // Добавляем попапы сравнения
        add_action('wp_footer', array($this, 'add_compare_popups'));
        
        // Убеждаемся, что скрипты плагина загружены
        add_action('wp_enqueue_scripts', array($this, 'ensure_plugin_scripts'));
        
        // Добавляем AJAX обработчики
        add_action('wp_ajax_remove_wishlist', array($this, 'ajax_remove_wishlist'));
        add_action('wp_ajax_nopriv_remove_wishlist', array($this, 'ajax_remove_wishlist'));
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
     * Проверяем, что мы на странице избранного
     */
    private function is_wishlist_page() {
        return is_page($this->wishlist_page_id);
    }
    
    /**
     * Переопределяем шорткод плагина
     */
    public function override_wishlist_shortcode() {
        if (!$this->wishlist_page_id) {
            return;
        }
        
        // Удаляем оригинальный шорткод
        remove_shortcode('thwwac_wishlist');
        
        // Добавляем наш кастомный шорткод
        add_shortcode('thwwac_wishlist', array($this, 'custom_wishlist_shortcode'));
    }
    
    /**
     * Кастомный шорткод для страницы избранного
     */
    public function custom_wishlist_shortcode($atts) {
        // Получаем товары из избранного
        $wishlist_products = array();
        if (class_exists('THWWC\thpublic\THWWC_Public_Settings')) {
            $wishlist_products = THWWC\thpublic\THWWC_Public_Settings::get_wishlist_products();
        }
        
        if (empty($wishlist_products)) {
            return $this->render_empty_wishlist();
        }
        
        return $this->render_wishlist_products($wishlist_products);
    }
    
    /**
     * Рендерим пустую страницу избранного
     */
    private function render_empty_wishlist() {
        ob_start();
        ?>
        <div class="wishlist-empty">
            <h2>Ваш список избранного пуст</h2>
            <p>Добавьте товары в избранное, чтобы они появились здесь.</p>
            <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>" class="button">
                Перейти в магазин
            </a>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Рендерим товары из избранного
     */
    private function render_wishlist_products($wishlist_products) {
        ob_start();
        ?>
        <div class="wishlist-products">
            <div class="wishlist-grid">
                <?php foreach ($wishlist_products as $product_id => $product_data): ?>
                    <?php $product = wc_get_product($product_id); ?>
                    <?php if ($product): ?>
                        <?php $this->render_wishlist_product($product); ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Рендерим отдельный товар из избранного
     */
    private function render_wishlist_product($product) {
        // Используем наш кастомный шаблон
        $template_path = get_template_directory() . '/woocommerce/content-product.php';
        if (file_exists($template_path)) {
            include $template_path;
        }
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
     * Добавляем скрипты для страницы избранного
     */
    public function add_wishlist_scripts() {
        if (!$this->is_wishlist_page()) {
            return;
        }
        
        wp_add_inline_script('jquery', $this->get_wishlist_scripts());
    }
    
    /**
     * Получаем стили для страницы избранного
     */
    private function get_wishlist_styles() {
        return '
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        
        .wishlist-product-item {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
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
     * Получаем скрипты для страницы избранного
     */
    private function get_wishlist_scripts() {
        return '
        jQuery(document).ready(function($) {
            // НЕ обрабатываем кнопки удаления - плагин сам обработает клики
            // Плагин использует оригинальные кнопки с функциями openpopup() и thwwc_browse_action()
            
            // ПОЛНОСТЬЮ УБИРАЕМ обработчики для кнопок сравнения
            // Плагин сам обработает клик и откроет попап
            
            // Добавляем обработчик для наших кнопок, если кнопки плагина не найдены
            if ($(".thwwc-compare-btn").length === 0 && $(".wishlist-compare-btn").length > 0) {
                $(".wishlist-compare-btn").on("click", function(e) {
                    e.preventDefault();
                    var productId = $(this).data("product-id");
                    
                    // Используем функцию плагина для добавления в сравнение
                    if (typeof compare_add === "function") {
                        compare_add(productId, true); // true = открыть попап
                    } else {
                        alert("Функция сравнения недоступна");
                    }
                });
            }
        });
        ';
    }
    
    /**
     * Добавляем попапы сравнения
     */
    public function add_compare_popups() {
        if (!$this->is_wishlist_page()) {
            return;
        }
        
        // Включаем фильтр для показа попапов сравнения
        add_filter('thwwc_show_comparepopup', '__return_true');
        
        // Подключаем шаблон попапа сравнения
        if (class_exists('THWWC\thpublic\THWWC_Public_Settings')) {
            $template_path = THWWC_PATH . '/templates/thwwac-comparepopup.php';
            if (file_exists($template_path)) {
                include $template_path;
            }
        }
    }
    
    /**
     * Убеждаемся, что скрипты плагина загружены
     */
    public function ensure_plugin_scripts() {
        if (!$this->is_wishlist_page()) {
            return;
        }
        
        // Проверяем, загружены ли скрипты плагина
        if (!wp_script_is('thwwac-public-script', 'enqueued')) {
            $plugin_url = plugin_dir_url(THWWC_FILE);
            wp_enqueue_script('thwwac-public-script', $plugin_url . 'assets/public/js/thwwac-public.js', array('jquery'), '1.3.3', true);
            wp_enqueue_style('thwwac-public-style', $plugin_url . 'assets/public/css/thwwac-public.css', array(), '1.3.3');
        }
    }
    
    /**
     * AJAX обработчик для удаления из избранного
     */
    public function ajax_remove_wishlist() {
        // Проверяем nonce
        if (!wp_verify_nonce($_POST['removewishnonce'], 'thwwac_removewish_security')) {
            wp_die('Security check failed');
        }
        
        $product_id = intval($_POST['product_id']);
        
        if (!$product_id) {
            wp_send_json_error('Invalid product ID');
        }
        
        // Используем функцию плагина для удаления из избранного
        if (class_exists('THWWC\thpublic\THWWC_Public_Wishlist')) {
            $wishlist_class = new THWWC\thpublic\THWWC_Public_Wishlist();
            
            // Получаем текущие товары в избранном
            $wishlist_products = THWWC\thpublic\THWWC_Public_Settings::get_wishlist_products();
            
            // Удаляем товар из избранного
            if (isset($wishlist_products[$product_id])) {
                unset($wishlist_products[$product_id]);
                
                // Сохраняем обновленный список
                if (is_user_logged_in()) {
                    update_user_meta(get_current_user_id(), 'thwwac_wishlist_products', $wishlist_products);
                } else {
                    // Для гостей используем сессию
                    if (!session_id()) {
                        session_start();
                    }
                    $_SESSION['thwwac_wishlist_products'] = $wishlist_products;
                }
                
                wp_send_json_success('Product removed from wishlist');
            } else {
                wp_send_json_error('Product not found in wishlist');
            }
        } else {
            wp_send_json_error('Wishlist plugin not available');
        }
    }
    
}

// Инициализируем класс
new WF_Wishlist_Template_Override();