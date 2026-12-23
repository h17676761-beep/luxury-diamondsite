/**
 * Galapagos Booking Engine Search Form JavaScript
 */
(function($) {
    'use strict';

    let cabinCount = 1;
    const maxCabins = parseInt($('#mytrip-add-cabin').data('max-cabins')) || 10;

    $(document).ready(function() {
        try {
            initializeDatepicker();
            initializeFiltersToggle();
            initializeCabinManagement();
            initializeCabinPopup();
            initializeFormSubmission();
            initializePassengerValidation();
            initializePriceRangeSlider();
            initializePrePopulatedData();
            if (document && document.documentElement) {
                document.documentElement.setAttribute('data-mytrip-search-init', '1');
            }
        } catch (e) {
            // Fail gracefully
            console && console.warn && console.warn('GBE init warning:', e);
        }
    });

    function initializeDatepicker() {
        if (!window.flatpickr) return;
        var $start = $('#mytrip-start-date');
        var $end = $('#mytrip-end-date');
        if (!$start.length && !$end.length) return;

        // Calculate tomorrow's date
        var tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);

        // Initialize end date picker first
        var endFp = window.flatpickr('#mytrip-end-date', {
            dateFormat: 'Y-m-d',
            minDate: tomorrow,
            allowInput: false
        });

        // Initialize start date picker with dynamic end date updates
        var startFp = window.flatpickr('#mytrip-start-date', {
            dateFormat: 'Y-m-d',
            minDate: tomorrow,
            allowInput: false,
            onClose: function(selectedDates) {
                var startDate = selectedDates && selectedDates[0] ? selectedDates[0] : null;

                if (startDate) {
                    // Calculate maximum end date (2 months after start date)
                    var maxEndDate = new Date(startDate);
                    maxEndDate.setMonth(maxEndDate.getMonth() + 2);

                    // Update end date picker constraints
                    endFp.set('minDate', startDate);
                    endFp.set('maxDate', maxEndDate);

                    // Clear end date if it's now invalid
                    var currentEndDate = endFp.selectedDates[0];
                    if (currentEndDate && (currentEndDate < startDate || currentEndDate > maxEndDate)) {
                        endFp.clear();
                    }

                    // Auto-open end date picker
                    setTimeout(function() { endFp.open(); }, 100);
                } else {
                    // Reset end date constraints if no start date selected
                    endFp.set('minDate', tomorrow);
                    endFp.set('maxDate', null);
                }
            }
        });
    }

    function initializeFiltersToggle() {
        // Support ID-based toggle
        $(document).on('click', '#mytrip-filters-toggle', function() {
            var $panel = $('#mytrip-filters');
            var $toggleText = $('.mytrip-filters-toggle-text');
            if (!$panel.length) return;
            
            var expanded = $(this).attr('aria-expanded') === 'true';
            $(this).attr('aria-expanded', String(!expanded));
            
            if (expanded) {
                // Hide filters
                $panel.hide();
                $toggleText.text('Show Filters');
            } else {
                // Show filters
                $panel.show();
                $toggleText.text('Hide Filters');
            }
        });
    }

    function initializeCabinManagement() {
        // Ensure container exists
        var $list = $('#mytrip-cabins-list');
        if (!$list.length) return;

        // Ensure at least one row
        if (!$list.find('.mytrip-cabin-config').length) {
            addCabin(true);
        } else {
            cabinCount = $list.find('.mytrip-cabin-config').length;
            // Ensure defaults for existing row(s)
            $list.find('.mytrip-cabin-config').each(function() {
                var $ad = $(this).find('.mytrip-cabin-adults');
                var $ch = $(this).find('.mytrip-cabin-children');
                if ($ad.length && (!$ad.val() || $ad.val() === '')) $ad.val('1');
                if ($ch.length && (!$ch.val() || $ch.val() === '')) $ch.val('0');
            });
        }

        $('#mytrip-add-cabin').on('click', function() {
            if (cabinCount < maxCabins) {
                addCabin(false);
            }
            updateRemoveCabinState();
        });

        $(document).on('click', '#mytrip-remove-last-cabin', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (cabinCount > 1) {
                var $lastCabin = $('#mytrip-cabins-list .mytrip-cabin-config').last();
                removeCabin($lastCabin);
            }
            updateRemoveCabinState();
        });
    }

    function addCabin(isInitial) {
        if (isInitial) {
            cabinCount = 1;
        } else {
            cabinCount++;
        }
        const cabinHtml = `
            <div class="mytrip-cabin-config" data-cabin="${cabinCount}">
                <div class="mytrip-form-group">
                    <label>Adults in Cabin ${cabinCount}:</label>
                    <select name="cabin[${cabinCount}][adults]" class="mytrip-cabin-adults">
                        <option value="1">1</option>
                        <option value="2" selected>2</option>
                    </select>
                </div>
                <div class="mytrip-form-group">
                    <label>Children in Cabin ${cabinCount}:</label>
                    <select name="cabin[${cabinCount}][children]" class="mytrip-cabin-children">
                        <option value="0">0</option>
                        <option value="1">1</option>
                        <option value="2">2</option>
                    </select>
                </div>
            </div>
        `;
        $('#mytrip-cabins-list').append(cabinHtml);
        
        if (cabinCount >= maxCabins) {
            $('#mytrip-add-cabin').prop('disabled', true);
        }
        
        updateCabinSummary(); // Update the main dropdown summary when adding cabin
    }

    function removeCabin($cabin) {
        $cabin.remove();
        cabinCount--;
        $('#mytrip-add-cabin').prop('disabled', false);
        updateCabinNumbers();
        updateCabinSummary(); // Update the main dropdown summary
    }

    function updateCabinNumbers() {
        let currentCabin = 1;
        $('.mytrip-cabin-config').each(function() {
            $(this).attr('data-cabin', currentCabin);
            $(this).find('label').each(function() {
                const labelText = $(this).text();
                $(this).text(labelText.replace(/Cabin \d+/, `Cabin ${currentCabin}`));
            });
            $(this).find('select').each(function() {
                const name = $(this).attr('name');
                $(this).attr('name', name.replace(/cabin\[\d+\]/, `cabin[${currentCabin}]`));
            });
            currentCabin++;
        });
        cabinCount = currentCabin - 1;
    }

    function initializePassengerValidation() {
        $('#mytrip-passengers').on('change', function() {
            const totalPassengers = parseInt($(this).val());
            validateCabinConfiguration(totalPassengers);
        });

        $(document).on('change', 'select[name*="cabin"][name*="adults"], select[name*="cabin"][name*="children"]', function() {
            const totalPassengers = parseInt($('#mytrip-passengers').val());
            if (totalPassengers) {
                validateCabinConfiguration(totalPassengers);
            }
        });
    }

    function validateCabinConfiguration(totalPassengers) {
        let cabinTotal = 0;
        $('.mytrip-cabin-config').each(function() {
            const adults = parseInt($(this).find('select[name*="adults"]').val()) || 0;
            const children = parseInt($(this).find('select[name*="children"]').val()) || 0;
            cabinTotal += adults + children;
        });

        if (cabinTotal !== totalPassengers) {
            showValidationError('Total passengers in cabins must match the number of passengers selected.');
        } else {
            clearValidationErrors();
        }
    }

    function showValidationError(message) {
        clearValidationErrors();
        $('.mytrip-cabins-section').append(`<div class="mytrip-error">${message}</div>`);
    }

    function clearValidationErrors() {
        $('.mytrip-error').remove();
    }

    function initializeFormSubmission() {
        $('#mytrip-cruise-search').on('submit', function(e) {
            const $form = $(this);
            const ajaxAttr = ($form.closest('.mytrip-search').data('ajax') || '0') + '';
            const isAjaxMode = (ajaxAttr === '1') && $('#mytrip-results').length > 0;
            
            // Clear previous errors
            clearValidationErrors();
            
            // Validate form
            if (!validateForm()) {
                e.preventDefault();
                // If cabins panel is hidden, try to open it and focus first invalid
                openCabinsIfHidden();
                return false;
            }

            if (isAjaxMode) {
                e.preventDefault();
                enableCabinInputs();
                handleAjaxSubmission($form);
            } else {
                // Non-AJAX mode: let form submit normally to Results Page
                $form.attr('method', 'get');
                $form.attr('action', getResultsPageUrl());
                enableCabinInputs();
            }
        });
    }

    function validateForm() {
        const departureDate = $('#mytrip-start-date').val();
        const endDate = $('#mytrip-end-date').val();
        const $pax = $('#mytrip-passengers');
        const passengers = $pax.length ? $pax.val() : '';
        
        if (!departureDate) {
            showValidationError('Please select a departure date.');
            $('#mytrip-start-date').focus();
            return false;
        }
        
        if ($pax.length) {
            if (!passengers) {
                showValidationError('Please select number of passengers.');
                $pax.focus();
                return false;
            }
        }

        // Validate cabin configuration
        const totalPassengers = $pax.length ? parseInt(passengers) : null;
        let cabinTotal = 0;
        let hasEmptyAdults = false;

        $('.mytrip-cabin-config').each(function() {
            const adults = parseInt($(this).find('select[name*="adults"]').val()) || 0;
            const children = parseInt($(this).find('select[name*="children"]').val()) || 0;
            
            if (adults === 0) {
                hasEmptyAdults = true;
            }
            
            cabinTotal += adults + children;
        });

        if (hasEmptyAdults) {
            showValidationError('Each cabin must have at least 1 adult.');
            return false;
        }

        if ($pax.length) {
            if (cabinTotal !== totalPassengers) {
                showValidationError('Total passengers in cabins must match the number of passengers selected.');
                return false;
            }
        }

        return true;
    }

    function openCabinsIfHidden() {
        var $panel = $('#mytrip-cabins-panel');
        if (!$panel.length) $panel = $('#mytrip-cabins');
        if ($panel.is('[hidden]') || $panel.attr('aria-hidden') === 'true') {
            $panel.removeAttr('hidden').attr('aria-hidden', 'false');
        }
    }

    function enableCabinInputs() {
        var $panel = $('#mytrip-cabins-panel');
        if (!$panel.length) $panel = $('#mytrip-cabins');
        $panel.find('select, input').prop('disabled', false);
    }

    function handleAjaxSubmission($form) {
        const formData = $form.serialize();
        
        $('#mytrip-search-loading').show();
        $('.mytrip-search-button').prop('disabled', true);

        $.ajax({
            url: '/wp-json/mytrip/v1/search',
            type: 'POST',
            data: formData,
            success: function(response) {
                displaySearchResults(response);
            },
            error: function(xhr, status, error) {
                showValidationError('Search failed. Please try again.');
                console.error('Search error:', error);
            },
            complete: function() {
                $('#mytrip-search-loading').hide();
                $('.mytrip-search-button').prop('disabled', false);
            }
        });
    }

    function displaySearchResults(results) {
        const $resultsContainer = $('#mytrip-results');
        if ($resultsContainer.length) {
            $resultsContainer.html(results);
        }
    }

    function getResultsPageUrl() {
        // This should be set by the backend
        return (window.mytripConfig && window.mytripConfig.resultsPageUrl) ? window.mytripConfig.resultsPageUrl : window.location.href;
    }

    // Cabin Popup Management for Horizontal Layout
    function initializeCabinPopup() {
        // Open/close cabin popup
        $(document).on('click', '#mytrip-cabin-config-btn', function(e) {
            e.preventDefault();
            const $popup = $('#mytrip-cabin-popup');
            const $button = $(this);
            
            if ($popup.is(':visible')) {
                $popup.hide();
                $button.removeClass('active');
            } else {
                $popup.show();
                $button.addClass('active');
            }
        });

        // Close popup when clicking close button
        $(document).on('click', '#mytrip-cabin-popup-close', function(e) {
            e.preventDefault();
            $('#mytrip-cabin-popup').hide();
            $('#mytrip-cabin-config-btn').removeClass('active');
        });

        // Apply button closes popup and updates summary
        $(document).on('click', '#mytrip-cabin-apply', function(e) {
            e.preventDefault();
            e.stopPropagation();
            updateCabinSummary();
            $('#mytrip-cabin-popup').hide();
            $('#mytrip-cabin-config-btn').removeClass('active');
        });

        // Close popup when clicking outside
        $(document).on('click', function(e) {
            const $target = $(e.target);
            if (!$target.closest('#mytrip-cabin-popup').length && 
                !$target.closest('#mytrip-cabin-config-btn').length) {
                $('#mytrip-cabin-popup').hide();
                $('#mytrip-cabin-config-btn').removeClass('active');
            }
        });

        // Update cabin summary when cabin configuration changes
        $(document).on('change', '.mytrip-cabin-adults, .mytrip-cabin-children', function() {
            updateCabinSummary();
        });

        // Update summary when cabins are added/removed (using MutationObserver for better performance)
        if (window.MutationObserver) {
            const cabinsList = document.getElementById('mytrip-cabins-list');
            if (cabinsList) {
                const observer = new MutationObserver(function(mutations) {
                    let shouldUpdate = false;
                    mutations.forEach(function(mutation) {
                        if (mutation.type === 'childList') {
                            shouldUpdate = true;
                        }
                    });
                    if (shouldUpdate) {
                        setTimeout(updateCabinSummary, 50);
                    }
                });
                observer.observe(cabinsList, { childList: true, subtree: true });
            }
        } else {
            // Fallback for older browsers
            $(document).on('DOMNodeInserted DOMNodeRemoved', '#mytrip-cabins-list', function() {
                setTimeout(updateCabinSummary, 100);
            });
        }
    }

    function updateCabinSummary() {
        const $summary = $('#mytrip-cabin-summary');
        if (!$summary.length) return;

        let totalCabins = 0;
        let totalAdults = 0;
        let totalChildren = 0;

        $('.mytrip-cabin-config').each(function() {
            const adults = parseInt($(this).find('.mytrip-cabin-adults').val()) || 0;
            const children = parseInt($(this).find('.mytrip-cabin-children').val()) || 0;
            
            if (adults > 0) { // Only count cabins with adults
                totalCabins++;
                totalAdults += adults;
                totalChildren += children;
            }
        });

        let summaryText = '';
        if (totalCabins === 1) {
            summaryText = `1 Cabin, ${totalAdults} Adult${totalAdults > 1 ? 's' : ''}`;
            if (totalChildren > 0) {
                summaryText += `, ${totalChildren} Child${totalChildren > 1 ? 'ren' : ''}`;
            }
        } else {
            summaryText = `${totalCabins} Cabins, ${totalAdults} Adult${totalAdults > 1 ? 's' : ''}`;
            if (totalChildren > 0) {
                summaryText += `, ${totalChildren} Child${totalChildren > 1 ? 'ren' : ''}`;
            }
        }

        $summary.text(summaryText);
    }

    function updateRemoveCabinState() {
        var $removeBtn = $('#mytrip-remove-last-cabin');
        if ($removeBtn.length) {
            $removeBtn.prop('disabled', cabinCount <= 1);
        }
    }

    function initializePriceRangeSlider() {
        const $priceFrom = $('#mytrip-price-from');
        const $priceTo = $('#mytrip-price-to');
        const $priceFromInput = $('#mytrip-price-from-input');
        const $priceToInput = $('#mytrip-price-to-input');
        const $displayFrom = $('.mytrip-price-display-from');
        const $displayTo = $('.mytrip-price-display-to');

        if (!$priceFrom.length || !$priceTo.length) return;

        // Initialize display values
        updatePriceDisplay();

        // Handle slider changes
        $priceFrom.on('input', function() {
            const fromValue = parseInt($(this).val());
            const toValue = parseInt($priceTo.val());
            
            // Ensure from value doesn't exceed to value
            if (fromValue >= toValue) {
                $(this).val(toValue - 100);
            }
            
            updatePriceDisplay();
            updatePriceInputs();
        });

        $priceTo.on('input', function() {
            const fromValue = parseInt($priceFrom.val());
            const toValue = parseInt($(this).val());
            
            // Ensure to value doesn't go below from value
            if (toValue <= fromValue) {
                $(this).val(fromValue + 100);
            }
            
            updatePriceDisplay();
            updatePriceInputs();
        });

        // Handle input field changes
        $priceFromInput.on('change', function() {
            let value = parseInt($(this).val()) || 1000;
            const toValue = parseInt($priceTo.val());
            
            // Validate range
            if (value < 1000) value = 1000;
            if (value > 18000) value = 18000;
            if (value >= toValue) value = toValue - 100;
            
            $(this).val(value);
            $priceFrom.val(value);
            updatePriceDisplay();
        });

        $priceToInput.on('change', function() {
            let value = parseInt($(this).val()) || 18000;
            const fromValue = parseInt($priceFrom.val());
            
            // Validate range
            if (value < 1000) value = 1000;
            if (value > 18000) value = 18000;
            if (value <= fromValue) value = fromValue + 100;
            
            $(this).val(value);
            $priceTo.val(value);
            updatePriceDisplay();
        });

        function updatePriceDisplay() {
            const fromValue = parseInt($priceFrom.val());
            const toValue = parseInt($priceTo.val());
            
            $displayFrom.text('$' + fromValue);
            $displayTo.text('$' + toValue);
            
            // Update slider track visual
            updateSliderTrack(fromValue, toValue);
        }

        function updatePriceInputs() {
            $priceFromInput.val($priceFrom.val());
            $priceToInput.val($priceTo.val());
        }

        function updateSliderTrack(fromValue, toValue) {
            const $container = $('.mytrip-price-range-slider');
            const min = 1000;
            const max = 18000;
            
            const fromPercent = ((fromValue - min) / (max - min)) * 100;
            const toPercent = ((toValue - min) / (max - min)) * 100;
            
            // Update the track background to show selected range
            $container.css('background', 
                `linear-gradient(to right, #ddd ${fromPercent}%, #007cba ${fromPercent}%, #007cba ${toPercent}%, #ddd ${toPercent}%)`
            );
        }
    }

    function initializePrePopulatedData() {
        // Update cabin count based on existing cabin configurations
        const existingCabins = $('.mytrip-cabin-config').length;
        if (existingCabins > 0) {
            cabinCount = existingCabins;
            
            // Update cabin summary for horizontal layout
            updateCabinSummary();
            
            // Update add cabin button state
            if (cabinCount >= maxCabins) {
                $('#mytrip-add-cabin').prop('disabled', true);
            }
        }

        updateRemoveCabinState();

        // Store search parameters in session when form changes
        storeSearchParamsInSession();

        // Initialize filters toggle functionality
        initFiltersToggle();
    }

    function storeSearchParamsInSession() {
        // Only store if we have meaningful data
        const startDate = $('#mytrip-start-date').val();
        const endDate = $('#mytrip-end-date').val();
        
        if (!startDate && !endDate) {
            return; // Don't store empty forms
        }

        const formData = {
            start_date: startDate,
            end_date: endDate,
            cabin: {},
            cruise_category: $('#mytrip-cruise-category').val(),
            cruise_type: $('#mytrip-cruise-type').val(),
            tour_length: $('#mytrip-tour-length').val(),
            price_from: $('#mytrip-price-from').val(),
            price_to: $('#mytrip-price-to').val()
        };

        // Collect cabin data
        $('.mytrip-cabin-config').each(function() {
            const cabinNum = $(this).data('cabin');
            const adults = parseInt($(this).find('.mytrip-cabin-adults').val()) || 0;
            const children = parseInt($(this).find('.mytrip-cabin-children').val()) || 0;
            
            if (adults > 0) {
                formData.cabin[cabinNum] = {
                    adults: adults,
                    children: children
                };
            }
        });

        // Store in session via AJAX call
        $.ajax({
            url: '/wp-admin/admin-ajax.php',
            type: 'POST',
            data: {
                action: 'mytrip_store_search_params',
                nonce: $('#mytrip_nonce').val(),
                search_params: JSON.stringify(formData)
            },
            success: function(response) {
            },
            error: function() {
            }
        });
    }


})(jQuery);
