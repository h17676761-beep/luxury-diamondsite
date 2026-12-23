jQuery(document).ready(function($) {
    
    // Force load wp-color-picker if not available
    if (typeof $.fn.wpColorPicker === 'undefined') {
        $.getScript('/wp-admin/js/color-picker.min.js', function() {
            initializeColorPickers();
        });
    } else {
        initializeColorPickers();
    }
    
    function initializeColorPickers() {
        // Wait a bit for DOM to be fully ready
        setTimeout(function() {
            // Initialize color pickers
            $('.mytrip-color-picker').each(function() {
                try {
                    $(this).wpColorPicker({
                        change: function(event, ui) {
                            updatePreview();
                        },
                        clear: function() {
                            updatePreview();
                        }
                    });
                } catch (error) {
                    console.error('Error initializing color picker:', error);
                }
            });
        }, 500);
    }

    // Update preview when colors change
    function updatePreview() {
        var colors = {};
        $('.mytrip-color-picker').each(function() {
            var name = $(this).attr('name');
            if (name) {
                var key = name.replace('mytrip_color_settings[', '').replace(']', '');
                colors[key] = $(this).val() || $(this).data('default-color');
            }
        });

        // Apply colors to preview
        var $preview = $('.mytrip-preview-container');
        
        // Boat container
        if (colors.boat_background) {
            $preview.find('.mytrip-yacht-listing').css('background-color', colors.boat_background);
        }
        if (colors.boat_border) {
            $preview.find('.mytrip-yacht-listing').css('border-color', colors.boat_border);
        }
        
        // Boat header
        if (colors.boat_title_background) {
            $preview.find('.mytrip-yacht-header').css('background-color', colors.boat_title_background);
        }
        if (colors.boat_title_border) {
            $preview.find('.mytrip-yacht-header').css('border-color', colors.boat_title_border);
        }
        
        // Boat title
        if (colors.boat_title_color) {
            $preview.find('.mytrip-yacht-name').css('color', colors.boat_title_color);
        }
        
        // Description
        if (colors.boat_description_color) {
            $preview.find('.mytrip-yacht-text p').css('color', colors.boat_description_color);
        }
        
        // Price
        if (colors.price_color) {
            $preview.find('.mytrip-price-amount').css('color', colors.price_color);
        }
        if (colors.price_label_color) {
            $preview.find('.mytrip-price-label, .mytrip-price-currency').css('color', colors.price_label_color);
        }
        
        // Departures table
        if (colors.departures_header_background) {
            $preview.find('.mytrip-departures-table th').css('background-color', colors.departures_header_background);
        }
        if (colors.departures_header_color) {
            $preview.find('.mytrip-departures-table th').css('color', colors.departures_header_color);
        }
        if (colors.departures_border) {
            $preview.find('.mytrip-departures-table td').css('border-color', colors.departures_border);
        }
        
        // Discount
        if (colors.discount_background) {
            $preview.find('.mytrip-price-discount').css('background-color', colors.discount_background);
        }
        if (colors.discount_color) {
            $preview.find('.mytrip-price-discount').css('color', colors.discount_color);
        }
        
        // Select button
        if (colors.select_button_background) {
            $preview.find('.mytrip-select-btn').css('background-color', colors.select_button_background);
        }
        if (colors.select_button_color) {
            $preview.find('.mytrip-select-btn').css('color', colors.select_button_color);
        }
        
        // Add hover effect
        if (colors.select_button_hover) {
            $preview.find('.mytrip-select-btn').off('mouseenter mouseleave').on({
                mouseenter: function() {
                    $(this).css('background-color', colors.select_button_hover);
                },
                mouseleave: function() {
                    $(this).css('background-color', colors.select_button_background);
                }
            });
        }
    }

    // Initial preview update
    updatePreview();

    // Add reset to defaults button
    if ($('.mytrip-color-picker').length > 0) {
        $('<button type="button" class="button button-secondary mytrip-reset-colors" style="margin-left: 10px;">Reset to Defaults</button>')
            .insertAfter('.submit input[type="submit"]')
            .on('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to reset all colors to their default values?')) {
                    $('.mytrip-color-picker').each(function() {
                        var defaultColor = $(this).data('default-color');
                        $(this).val(defaultColor).trigger('change');
                        $(this).closest('.wp-picker-container').find('.wp-color-result').css('background-color', defaultColor);
                    });
                    updatePreview();
                }
            });
    }
});
