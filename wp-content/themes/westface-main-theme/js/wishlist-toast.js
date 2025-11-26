/**
 * Toast notifications for Wishlist/Compare actions
 * Replaces default plugin popup with modern toast notifications
 */

(function($) {
    'use strict';

    // Create toast container on page load
    $(document).ready(function() {
        if (!$('.westface-toast-container').length) {
            $('body').append('<div class="westface-toast-container"></div>');
        }
        
        // Override plugin's show_popup function
        initializeToastOverride();
    });

    /**
     * Show toast notification
     * @param {string} title - Toast title
     * @param {string} message - Toast message (optional)
     * @param {string} type - Toast type: success, error, info
     * @param {number} duration - Auto-hide duration in ms (0 = no auto-hide)
     */
    window.showWishlistToast = function(title, message, type, duration) {
        type = type || 'success';
        duration = duration !== undefined ? duration : 4000;
        
        // Create toast element
        var $toast = $('<div class="westface-toast ' + type + '"></div>');
        
        // Icon based on type
        var icon = '';
        switch(type) {
            case 'success':
                icon = '✓';
                break;
            case 'error':
                icon = '✕';
                break;
            case 'info':
                icon = 'ℹ';
                break;
        }
        
        // Build toast HTML
        var html = '<div class="westface-toast-icon">' + icon + '</div>';
        html += '<div class="westface-toast-content">';
        html += '<div class="westface-toast-title">' + title + '</div>';
        if (message) {
            html += '<div class="westface-toast-message">' + message + '</div>';
        }
        html += '</div>';
        html += '<button class="westface-toast-close" aria-label="Close">&times;</button>';
        
        if (duration > 0) {
            html += '<div class="westface-toast-progress"></div>';
        }
        
        $toast.html(html);
        
        // Add to container
        $('.westface-toast-container').append($toast);
        
        // Trigger animation
        setTimeout(function() {
            $toast.addClass('show');
        }, 10);
        
        // Progress bar animation
        if (duration > 0) {
            var $progress = $toast.find('.westface-toast-progress');
            $progress.css({
                'animation': 'toast-progress ' + duration + 'ms linear',
                'animation-fill-mode': 'forwards'
            });
            
            // Add keyframes if not exists
            if (!$('#toast-progress-keyframes').length) {
                $('head').append(
                    '<style id="toast-progress-keyframes">' +
                    '@keyframes toast-progress { from { transform: scaleX(1); } to { transform: scaleX(0); } }' +
                    '</style>'
                );
            }
        }
        
        // Auto-hide
        var hideTimeout;
        if (duration > 0) {
            hideTimeout = setTimeout(function() {
                hideToast($toast);
            }, duration);
        }
        
        // Close button
        $toast.find('.westface-toast-close').on('click', function() {
            if (hideTimeout) clearTimeout(hideTimeout);
            hideToast($toast);
        });
        
        // Hide function
        function hideToast($el) {
            $el.addClass('hide').removeClass('show');
            setTimeout(function() {
                $el.remove();
            }, 300);
        }
    };

    /**
     * Initialize toast override for plugin's popup functions
     */
    function initializeToastOverride() {
        // Listen for custom toast event
        $(document).on('westface_show_toast', function(e, data) {
            if (data && data.title) {
                showWishlistToast(
                    data.title,
                    data.message || '',
                    data.type || 'success',
                    data.duration || 4000
                );
            }
        });
        
        // Store original functions if they exist
        var originalShowPopup = window.show_popup;
        var originalClosepopup = window.closepopup;
        
        // Override show_popup function (backup if inline script didn't work)
        window.show_popup = function(product_name) {
            // Hide the modal popup
            $('#thwwc_modal').hide();
            
            // Show our toast instead
            showWishlistToast(
                'Lisätty toivelistalle!',
                product_name || 'Tuote lisätty toivelistallesi',
                'success',
                4000
            );
            
            // Don't call original function
            return false;
        };
        
        // Override closepopup function
        window.closepopup = function(product_id) {
            $('#thwwc_modal').hide();
            return false;
        };
        
        // Also hide any existing popups
        $('#thwwc_modal').hide();
    }
    
    // Additional: Monitor for popup being shown and hide it
    var popupCheckInterval = setInterval(function() {
        var $modal = $('#thwwc_modal');
        if ($modal.length && $modal.is(':visible')) {
            $modal.hide();
        }
    }, 100);

})(jQuery);

