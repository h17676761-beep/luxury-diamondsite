jQuery(document).ready(function($) {
    'use strict';
    
    function loadTours() {
        const boatSelect = $('#mytrip_boat');
        const tourSelect = $('#mytrip_tour');
        const boatId = boatSelect.val();
        
        if (!boatId) {
            tourSelect.html('<option value="">Select one tour (Optional)</option>');
            return;
        }
        
        // Show loading state
        tourSelect.html('<option value="">Loading tours...</option>').prop('disabled', true);
        
        // Check if mytripAjax is available
        if (typeof mytripAjax === 'undefined') {
            console.error('mytripAjax object not found');
            tourSelect.html('<option value="">Error: Script not loaded properly</option>').prop('disabled', false);
            return;
        }
        
        
        $.ajax({
            type: 'POST',
            url: mytripAjax.ajaxUrl,
            data: {
                action: 'mytrip_load_tours',
                boat_id: boatId,
                nonce: mytripAjax.nonce
            },
            success: function(response) {
                if (response && response.success) {
                    tourSelect.html(response.data).prop('disabled', false);
                } else {
                    tourSelect.html('<option value="">Error loading tours</option>').prop('disabled', false);
                }
            },
            error: function(xhr, status, error) {
                tourSelect.html('<option value="">Error loading tours</option>').prop('disabled', false);
            }
        });
    }
    
    // Multiple event bindings for reliability
    $(document).on('change', '#mytrip_boat', function() {
        loadTours();
    });
    
    // Direct binding as backup
    $('#mytrip_boat').on('change', function() {
        loadTours();
    });
    
    // Make function globally available
    window.mytripLoadTours = loadTours;
    
});
