<?php
/**
 * WestFace Product Menu - Admin functionality
 * 
 * Adds custom fields to menu items in the WordPress admin
 * to allow uploading icons/images for each menu item.
 * 
 * @package WestFace Professional Theme
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class WF_Product_Menu_Admin {
    
    public function __construct() {
        add_action('wp_nav_menu_item_custom_fields', array($this, 'add_custom_nav_fields'), 10, 4);
        add_action('wp_update_nav_menu_item', array($this, 'save_custom_nav_fields'), 10, 3);
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('admin_footer', array($this, 'add_media_uploader_script'));
    }
    
    /**
     * Add custom fields to navigation menu items
     *
     * @param int $item_id Menu item ID
     * @param WP_Post $item Menu item data
     * @param int $depth Menu item depth
     * @param stdClass $args Menu item args
     */
    public function add_custom_nav_fields($item_id, $item, $depth, $args) {
        $custom_icon = get_post_meta($item_id, '_wf_menu_icon', true);
        $icon_alt = get_post_meta($item_id, '_wf_menu_icon_alt', true);
        ?>
        
        <div class="wf-menu-item-custom-fields" style="margin: 10px 0; padding: 10px; border: 1px solid #ddd; background: #f9f9f9;">
            <h4 style="margin-top: 0;">
                <i class="dashicons dashicons-format-image"></i>
                <?php esc_html_e('Product Menu Icon', 'westface-professional'); ?>
            </h4>
            
            <p class="field-custom-icon description-wide">
                <label for="wf-menu-icon-<?php echo $item_id; ?>">
                    <?php esc_html_e('Menu Icon/Image URL:', 'westface-professional'); ?><br />
                    <input type="text" 
                           id="wf-menu-icon-<?php echo $item_id; ?>" 
                           class="widefat code edit-menu-item-custom-icon" 
                           name="wf_menu_icon[<?php echo $item_id; ?>]" 
                           value="<?php echo esc_attr($custom_icon); ?>" 
                           placeholder="<?php esc_attr_e('Enter image URL or use upload button', 'westface-professional'); ?>" />
                </label>
                <br />
                <button type="button" 
                        class="button wf-upload-icon-btn" 
                        data-target="wf-menu-icon-<?php echo $item_id; ?>"
                        data-preview="wf-icon-preview-<?php echo $item_id; ?>">
                    <?php esc_html_e('Upload Icon', 'westface-professional'); ?>
                </button>
                <button type="button" 
                        class="button wf-remove-icon-btn" 
                        data-target="wf-menu-icon-<?php echo $item_id; ?>"
                        data-preview="wf-icon-preview-<?php echo $item_id; ?>"
                        style="margin-left: 5px;">
                    <?php esc_html_e('Remove', 'westface-professional'); ?>
                </button>
            </p>
            
            <p class="field-custom-icon-alt description-wide">
                <label for="wf-menu-icon-alt-<?php echo $item_id; ?>">
                    <?php esc_html_e('Icon Alt Text (for accessibility):', 'westface-professional'); ?><br />
                    <input type="text" 
                           id="wf-menu-icon-alt-<?php echo $item_id; ?>" 
                           class="widefat code edit-menu-item-custom-icon-alt" 
                           name="wf_menu_icon_alt[<?php echo $item_id; ?>]" 
                           value="<?php echo esc_attr($icon_alt); ?>" 
                           placeholder="<?php esc_attr_e('Describe the icon (optional)', 'westface-professional'); ?>" />
                </label>
            </p>
            
            <?php if ($custom_icon): ?>
                <div class="wf-icon-preview" id="wf-icon-preview-<?php echo $item_id; ?>" style="margin-top: 10px;">
                    <strong><?php esc_html_e('Current Icon:', 'westface-professional'); ?></strong><br />
                    <img src="<?php echo esc_url($custom_icon); ?>" 
                         alt="<?php echo esc_attr($icon_alt); ?>" 
                         style="max-width: 50px; max-height: 50px; margin-top: 5px; border: 1px solid #ddd; background: white; padding: 5px;" />
                </div>
            <?php else: ?>
                <div class="wf-icon-preview" id="wf-icon-preview-<?php echo $item_id; ?>" style="display: none; margin-top: 10px;">
                    <strong><?php esc_html_e('Current Icon:', 'westface-professional'); ?></strong><br />
                    <img src="" alt="" style="max-width: 50px; max-height: 50px; margin-top: 5px; border: 1px solid #ddd; background: white; padding: 5px;" />
                </div>
            <?php endif; ?>
            
            <p class="description">
                <?php esc_html_e('Upload an icon/image for this menu item. Recommended size: 64x64px PNG with transparent background.', 'westface-professional'); ?>
            </p>
        </div>
        
        <?php
    }
    
    /**
     * Save custom navigation menu item fields
     *
     * @param int $menu_id Menu ID
     * @param int $menu_item_db_id Menu item ID
     * @param array $menu_item_args Menu item arguments
     */
    public function save_custom_nav_fields($menu_id, $menu_item_db_id, $menu_item_args) {
        // Save custom icon URL
        if (isset($_POST['wf_menu_icon'][$menu_item_db_id])) {
            $custom_icon = sanitize_url($_POST['wf_menu_icon'][$menu_item_db_id]);
            update_post_meta($menu_item_db_id, '_wf_menu_icon', $custom_icon);
        } else {
            delete_post_meta($menu_item_db_id, '_wf_menu_icon');
        }
        
        // Save custom icon alt text
        if (isset($_POST['wf_menu_icon_alt'][$menu_item_db_id])) {
            $icon_alt = sanitize_text_field($_POST['wf_menu_icon_alt'][$menu_item_db_id]);
            update_post_meta($menu_item_db_id, '_wf_menu_icon_alt', $icon_alt);
        } else {
            delete_post_meta($menu_item_db_id, '_wf_menu_icon_alt');
        }
    }
    
    /**
     * Enqueue admin scripts for menu editing
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook === 'nav-menus.php') {
            wp_enqueue_media();
            wp_enqueue_script('wf-menu-admin', get_stylesheet_directory_uri() . '/js/wf-menu-admin.js', array('jquery'), '1.0.0', true);
            wp_localize_script('wf-menu-admin', 'wf_menu_admin', array(
                'upload_title' => esc_html__('Select Menu Icon', 'westface-professional'),
                'upload_button' => esc_html__('Use This Image', 'westface-professional'),
            ));
        }
    }
    
    /**
     * Add JavaScript for media uploader functionality
     */
    public function add_media_uploader_script() {
        global $pagenow;
        if ($pagenow === 'nav-menus.php') {
            ?>
            <script type="text/javascript">
            jQuery(document).ready(function($) {
                // Handle upload button click
                $(document).on('click', '.wf-upload-icon-btn', function(e) {
                    e.preventDefault();
                    
                    var button = $(this);
                    var targetInput = $('#' + button.data('target'));
                    var previewContainer = $('#' + button.data('preview'));
                    
                    // Create media uploader
                    var mediaUploader = wp.media({
                        title: wf_menu_admin.upload_title,
                        button: {
                            text: wf_menu_admin.upload_button
                        },
                        multiple: false,
                        library: {
                            type: ['image']
                        }
                    });
                    
                    // When image is selected
                    mediaUploader.on('select', function() {
                        var attachment = mediaUploader.state().get('selection').first().toJSON();
                        
                        // Update input field
                        targetInput.val(attachment.url);
                        
                        // Update preview
                        previewContainer.find('img').attr('src', attachment.url);
                        previewContainer.find('img').attr('alt', attachment.alt || '');
                        previewContainer.show();
                    });
                    
                    mediaUploader.open();
                });
                
                // Handle remove button click
                $(document).on('click', '.wf-remove-icon-btn', function(e) {
                    e.preventDefault();
                    
                    var button = $(this);
                    var targetInput = $('#' + button.data('target'));
                    var previewContainer = $('#' + button.data('preview'));
                    
                    // Clear input and hide preview
                    targetInput.val('');
                    previewContainer.hide();
                });
                
                // Handle manual URL input changes
                $(document).on('input', '.edit-menu-item-custom-icon', function() {
                    var input = $(this);
                    var itemId = input.attr('id').replace('wf-menu-icon-', '');
                    var previewContainer = $('#wf-icon-preview-' + itemId);
                    var url = input.val();
                    
                    if (url) {
                        previewContainer.find('img').attr('src', url);
                        previewContainer.show();
                    } else {
                        previewContainer.hide();
                    }
                });
            });
            </script>
            
            <style type="text/css">
            .wf-menu-item-custom-fields {
                border-radius: 3px;
            }
            .wf-menu-item-custom-fields h4 {
                color: #333;
                font-size: 13px;
            }
            .wf-menu-item-custom-fields .dashicons {
                color: #666;
            }
            .wf-icon-preview img {
                border-radius: 3px;
            }
            .wf-upload-icon-btn,
            .wf-remove-icon-btn {
                margin-top: 5px !important;
            }
            </style>
            <?php
        }
    }
}

// Initialize the admin functionality
new WF_Product_Menu_Admin();