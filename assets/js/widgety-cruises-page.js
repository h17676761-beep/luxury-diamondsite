jQuery(document).ready(function($) {
    'use strict';

    const $operatorFilter = $('#filter-operator');
    const $shipFilter = $('#filter-ship');
    const $regionFilter = $('#filter-region');
    const $dateFromFilter = $('#filter-date-from');
    const $dateToFilter = $('#filter-date-to');
    const $applyButton = $('#apply-filters');
    const $resetButton = $('#reset-filters');
    const $cruisesContainer = $('#cruises-container');
    const $cruisesStats = $('#cruises-stats');
    const $totalCruises = $('#total-cruises');
    const $operatorSpinner = $('#operator-filter-spinner');
    const $shipSpinner = $('#ship-filter-spinner');
    const $cruisesSpinner = $('#cruises-spinner');
    const $bulkActionsBar = $('#bulk-actions-bar');
    const $bulkActionSelector = $('#bulk-action-selector');
    const $applyBulkAction = $('#apply-bulk-action');

    let operatorsData = [];
    let isLoadingOperators = false;
    let isLoadingCruises = false;
    let selectedCruises = [];

    function showSpinner($spinner) {
        $spinner.addClass('is-active');
    }

    function hideSpinner($spinner) {
        $spinner.removeClass('is-active');
    }

    function loadOperators() {
        if (isLoadingOperators) {
            return;
        }

        isLoadingOperators = true;
        showSpinner($operatorSpinner);

        $.ajax({
            url: mytripWidgetyCruises.ajaxurl,
            type: 'POST',
            data: {
                action: 'mytrip_get_widgety_operators',
                nonce: mytripWidgetyCruises.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    operatorsData = response.data;
                    populateOperators(response.data);
                } else {
                    console.error('Error loading operators:', response.data ? response.data.message : 'Unknown error');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error loading operators:', error);
            },
            complete: function() {
                hideSpinner($operatorSpinner);
                isLoadingOperators = false;
            }
        });
    }

    function populateOperators(operators) {
        $operatorFilter.empty();
        $operatorFilter.append('<option value="">' + mytripWidgetyCruises.strings.allOperators + '</option>');

        operators.forEach(function(operator) {
            const $option = $('<option></option>')
                .val(operator.id)
                .text(operator.title)
                .data('operator', operator);
            
            $operatorFilter.append($option);
        });
    }

    function loadShips(operatorId) {
        $shipFilter.empty();
        $shipFilter.append('<option value="">' + mytripWidgetyCruises.strings.allShips + '</option>');

        if (!operatorId) {
            $shipFilter.prop('disabled', true);
            return;
        }

        const operator = operatorsData.find(op => op.id === operatorId);
        
        if (!operator || !operator.ships || operator.ships.length === 0) {
            $shipFilter.prop('disabled', true);
            return;
        }

        operator.ships.forEach(function(ship) {
            const $option = $('<option></option>')
                .val(ship.id)
                .text(ship.name);
            
            $shipFilter.append($option);
        });

        $shipFilter.prop('disabled', false);
    }

    function loadCruises() {
        if (isLoadingCruises) {
            return;
        }

        isLoadingCruises = true;
        showSpinner($cruisesSpinner);
        $applyButton.prop('disabled', true);

        const filters = {
            action: 'mytrip_get_all_widgety_cruises',
            nonce: mytripWidgetyCruises.nonce,
            operator_id: $operatorFilter.val(),
            ship_id: $shipFilter.val(),
            region: $regionFilter.val(),
            date_from: $dateFromFilter.val(),
            date_to: $dateToFilter.val()
        };

        $.ajax({
            url: mytripWidgetyCruises.ajaxurl,
            type: 'POST',
            data: filters,
            success: function(response) {
                if (response.success && response.data) {
                    displayCruises(response.data);
                } else {
                    console.error('Error loading cruises:', response.data ? response.data.message : 'Unknown error');
                    showError(response.data ? response.data.message : mytripWidgetyCruises.strings.error);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error loading cruises:', error);
                showError(mytripWidgetyCruises.strings.error);
            },
            complete: function() {
                hideSpinner($cruisesSpinner);
                isLoadingCruises = false;
                $applyButton.prop('disabled', false);
            }
        });
    }

    function displayCruises(cruises) {
        $cruisesContainer.empty();
        selectedCruises = [];

        if (cruises.length === 0) {
            $cruisesContainer.html(
                '<p style="text-align: center; color: #666; padding: 40px 0;">' + 
                mytripWidgetyCruises.strings.noCruises + 
                '</p>'
            );
            $cruisesStats.hide();
            $bulkActionsBar.hide();
            return;
        }

        $totalCruises.text(cruises.length);
        $cruisesStats.show();
        $bulkActionsBar.css('display', 'flex');

        const $table = $('<table class="wp-list-table widefat fixed striped"></table>');
        
        const $thead = $('<thead><tr>' +
            '<th class="check-column"><input type="checkbox" id="select-all-cruises"></th>' +
            '<th style="width: 25%;">Cruise Name</th>' +
            '<th style="width: 12%;">Operator</th>' +
            '<th style="width: 12%;">Ship</th>' +
            '<th style="width: 12%;">Regions</th>' +
            '<th style="width: 18%;">Dates</th>' +
            '<th style="width: 10%;">Cruise URL</th>' +
            '<th style="width: 8%;">Status</th>' +
            '</tr></thead>');
        
        $table.append($thead);

        const $tbody = $('<tbody></tbody>');

        cruises.forEach(function(cruise, index) {
            const $tr = $('<tr></tr>');
            $tr.data('cruise', cruise);

            // Checkbox
            const $checkboxTd = $('<td class="check-column"></td>');
            const $checkbox = $('<input type="checkbox" class="cruise-checkbox">');
            $checkbox.val(cruise.holiday_ref);
            $checkbox.data('index', index);
            $checkboxTd.append($checkbox);
            $tr.append($checkboxTd);

            // Cruise Name
            const $nameTd = $('<td></td>');
            $nameTd.append('<strong>' + cruise.name + '</strong>');
            if (cruise.description) {
                $nameTd.append('<br><small style="color: #666;">' + cruise.description + '</small>');
            }
            $nameTd.append('<br><code style="font-size: 11px; color: #999;">Ref: ' + cruise.holiday_ref + '</code>');
            $tr.append($nameTd);

            // Operator
            $tr.append('<td>' + cruise.operator_title + '</td>');

            // Ship
            $tr.append('<td>' + cruise.ship_title + '</td>');

            // Regions
            const $regionsTd = $('<td></td>');
            if (cruise.regions && cruise.regions.length > 0) {
                const regionsList = cruise.regions.join(', ');
                $regionsTd.text(regionsList);
            } else {
                $regionsTd.text('N/A');
            }
            $tr.append($regionsTd);

            // Dates
            const $datesTd = $('<td></td>');
            if (cruise.dates && cruise.dates.length > 0) {
                const $datesList = $('<ul style="margin: 0; padding-left: 20px;"></ul>');
                cruise.dates.slice(0, 3).forEach(function(date) {
                    $datesList.append('<li style="font-size: 12px;">' + date.from_formatted + ' - ' + date.to_formatted + '</li>');
                });
                if (cruise.dates.length > 3) {
                    $datesList.append('<li style="font-size: 12px; color: #666;"><em>... and ' + (cruise.dates.length - 3) + ' more</em></li>');
                }
                $datesTd.append($datesList);
            } else {
                $datesTd.text('No dates available');
            }
            $tr.append($datesTd);

            // Cruise URL
            const $urlTd = $('<td></td>');
            if (cruise.post_url && cruise.post_id) {
                $urlTd.html('<a href="' + cruise.post_url + '" target="_blank" title="View post">' +
                    '<span class="dashicons dashicons-external" style="font-size: 16px; width: 16px; height: 16px;"></span>' +
                    '</a> ' +
                    '<a href="/wp-admin/post.php?post=' + cruise.post_id + '&action=edit" title="Edit post">' +
                    '<span class="dashicons dashicons-edit" style="font-size: 16px; width: 16px; height: 16px;"></span>' +
                    '</a>');
            } else {
                $urlTd.html('<span style="color: #999;">—</span>');
            }
            $tr.append($urlTd);

            // Status
            const $statusTd = $('<td></td>');
            if (cruise.post_status_label) {
                let statusClass = 'status-' + cruise.post_status;
                let statusColor = '#999';
                
                switch(cruise.post_status) {
                    case 'publish':
                        statusColor = '#00a32a';
                        break;
                    case 'draft':
                        statusColor = '#996800';
                        break;
                    case 'pending':
                        statusColor = '#d63638';
                        break;
                    case 'private':
                        statusColor = '#2271b1';
                        break;
                    case 'trash':
                        statusColor = '#646970';
                        break;
                    case 'future':
                        statusColor = '#8c8f94';
                        break;
                }
                
                $statusTd.html('<span class="' + statusClass + '" style="color: ' + statusColor + '; font-weight: 600;">' + 
                    cruise.post_status_label + '</span>');
            } else {
                $statusTd.html('<span style="color: #999;">—</span>');
            }
            $tr.append($statusTd);

            $tbody.append($tr);
        });

        $table.append($tbody);
        $cruisesContainer.append($table);

        // Attach checkbox event handlers
        attachCheckboxHandlers();
    }

    function showError(message) {
        $cruisesContainer.html(
            '<div class="notice notice-error" style="margin: 20px 0; padding: 15px;">' +
            '<p><strong>Error:</strong> ' + message + '</p>' +
            '</div>'
        );
        $cruisesStats.hide();
    }

    function resetFilters() {
        $operatorFilter.val('');
        $shipFilter.empty().append('<option value="">' + mytripWidgetyCruises.strings.allShips + '</option>').prop('disabled', true);
        $regionFilter.val('');
        $dateFromFilter.val('');
        $dateToFilter.val('');
        
        $cruisesContainer.html(
            '<p style="text-align: center; color: #666; padding: 40px 0;">' +
            'Select filters and click "Apply Filters" to load cruises.' +
            '</p>'
        );
        $cruisesStats.hide();
        $bulkActionsBar.hide();
        selectedCruises = [];
    }

    function attachCheckboxHandlers() {
        // Select all checkbox
        $('#select-all-cruises').on('change', function() {
            const isChecked = $(this).prop('checked');
            $('.cruise-checkbox').prop('checked', isChecked);
            updateSelectedCruises();
        });

        // Individual checkboxes
        $('.cruise-checkbox').on('change', function() {
            updateSelectedCruises();
            
            // Update select-all checkbox state
            const totalCheckboxes = $('.cruise-checkbox').length;
            const checkedCheckboxes = $('.cruise-checkbox:checked').length;
            $('#select-all-cruises').prop('checked', totalCheckboxes === checkedCheckboxes);
        });
    }

    function updateSelectedCruises() {
        selectedCruises = [];
        $('.cruise-checkbox:checked').each(function() {
            const $row = $(this).closest('tr');
            const cruise = $row.data('cruise');
            if (cruise) {
                selectedCruises.push(cruise);
            }
        });

        // Enable/disable Apply button based on selection
        $applyBulkAction.prop('disabled', selectedCruises.length === 0);
    }

    function applyBulkAction() {
        const action = $bulkActionSelector.val();
        
        if (!action) {
            alert('Please select an action.');
            return;
        }

        if (selectedCruises.length === 0) {
            alert('Please select at least one cruise.');
            return;
        }

        // Placeholder for future implementation
        console.log('Bulk action:', action);
        console.log('Selected cruises:', selectedCruises);
        alert('Action "' + action + '" will be implemented in the future.\nSelected ' + selectedCruises.length + ' cruise(s).');
    }

    // Event Handlers
    $operatorFilter.on('change', function() {
        const operatorId = $(this).val();
        loadShips(operatorId);
    });

    $applyButton.on('click', function() {
        loadCruises();
    });

    $resetButton.on('click', function() {
        resetFilters();
    });

    // Bulk action selector change
    $bulkActionSelector.on('change', function() {
        // Enable Apply button only if action is selected and cruises are selected
        const hasAction = $(this).val() !== '';
        const hasCruises = selectedCruises.length > 0;
        $applyBulkAction.prop('disabled', !(hasAction && hasCruises));
    });

    // Apply bulk action button
    $applyBulkAction.on('click', function() {
        applyBulkAction();
    });

    // Initialize
    loadOperators();
});
