/**
 * WestFace Product Menu - Admin JavaScript
 * 
 * Handles the media uploader functionality and icon management
 * in the WordPress admin menu editor.
 */

(function ($) {
    'use strict';

    /**
     * Initialize menu icon functionality
     */
    function initMenuIconUploader() {

        // Handle upload button clicks
        $(document).on('click', '.wf-upload-icon-btn', function (e) {
            e.preventDefault();

            var button = $(this);
            var targetInput = $('#' + button.data('target'));
            var previewContainer = $('#' + button.data('preview'));

            // Create the media frame
            var mediaFrame = wp.media({
                title: wf_menu_admin.upload_title,
                button: {
                    text: wf_menu_admin.upload_button
                },
                multiple: false,
                library: {
                    type: ['image']
                }
            });

            // When an image is selected in the media frame
            mediaFrame.on('select', function () {
                var selection = mediaFrame.state().get('selection');
                var attachment = selection.first().toJSON();

                // Set the URL in the input field
                targetInput.val(attachment.url).trigger('change');

                // Update the preview
                updateIconPreview(previewContainer, attachment.url, attachment.alt || '');
            });

            // Open the media frame
            mediaFrame.open();
        });

        // Handle remove button clicks
        $(document).on('click', '.wf-remove-icon-btn', function (e) {
            e.preventDefault();

            var button = $(this);
            var targetInput = $('#' + button.data('target'));
            var previewContainer = $('#' + button.data('preview'));

            // Clear the input field
            targetInput.val('').trigger('change');

            // Hide the preview
            previewContainer.hide();
        });

        // Handle manual URL input changes
        $(document).on('input change', '.edit-menu-item-custom-icon', function () {
            var input = $(this);
            var itemId = input.attr('id').replace('wf-menu-icon-', '');
            var previewContainer = $('#wf-icon-preview-' + itemId);
            var url = $.trim(input.val());

            if (url) {
                updateIconPreview(previewContainer, url);
            } else {
                previewContainer.hide();
            }
        });
    }

    /**
     * Update icon preview
     */
    function updateIconPreview(previewContainer, url, alt) {
        alt = alt || '';

        if (url) {
            var img = previewContainer.find('img');
            if (img.length === 0) {
                // Create image element if it doesn't exist
                previewContainer.append('<img src="" alt="" style="max-width: 50px; max-height: 50px; margin-top: 5px; border: 1px solid #ddd; background: white; padding: 5px; border-radius: 3px;" />');
                img = previewContainer.find('img');
            }

            img.attr('src', url).attr('alt', alt);
            previewContainer.show();
        } else {
            previewContainer.hide();
        }
    }

    /**
     * Add validation for image URLs
     */
    function validateImageUrl(url) {
        var imageExtensions = /\.(jpg|jpeg|png|gif|svg|webp)$/i;
        return imageExtensions.test(url) || url.includes('wp-content/uploads/');
    }

    /**
     * Show helpful messages
     */
    function showMessage(text, type) {
        type = type || 'info';

        var messageClass = 'notice notice-' + type;
        var message = $('<div class="' + messageClass + ' is-dismissible"><p>' + text + '</p></div>');

        $('.nav-menus-php .wrap > h1').after(message);

        // Auto-dismiss after 3 seconds
        setTimeout(function () {
            message.fadeOut(function () {
                message.remove();
            });
        }, 3000);
    }

    /**
     * Initialize when document is ready
     */
    $(document).ready(function () {
        initMenuIconUploader();

        // Add some helpful text to the menu editor
        if ($('#menu-management').length) {
            $('#menu-management').before(
                '<div class="notice notice-info">' +
                '<p><strong>Product Menu Icons:</strong> You can upload custom icons for each menu item below. These will be displayed in the product navigation section of your website.</p>' +
                '</div>'
            );
        }

        // Enhance the accordion behavior for our custom fields
        $(document).on('click', '.item-edit', function () {
            setTimeout(function () {
                $('.wf-menu-item-custom-fields').show();
            }, 100);
        });
    });

    /**
     * Handle menu item additions
     */
    $(document).on('DOMNodeInserted', function (e) {
        if ($(e.target).hasClass('menu-item')) {
            setTimeout(function () {
                initMenuIconUploader();
            }, 100);
        }
    });

})(jQuery);