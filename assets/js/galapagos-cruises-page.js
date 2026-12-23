/**
 * Galapagos Cruises Page - Admin JavaScript
 * Handles boat listing, price adjustment modal, and AJAX operations.
 */
(function ($) {
    'use strict';

    var config = window.mytripGalapagosCruises || {};
    var originalValues = {};
    var isDirty = false;

    function init() {
        loadBoats();
        bindEvents();
    }

    function bindEvents() {
        // Modal open
        $(document).on('click', '.mytrip-gc-edit-prices', function () {
            var $btn = $(this);
            openModal($btn.data('boat-id'), $btn.data('boat-name'));
        });

        // Modal close
        $(document).on('click', '.mytrip-gc-modal-close, .mytrip-gc-modal-cancel, .mytrip-gc-modal-overlay', function () {
            closeModal();
        });

        // Escape key closes modal
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && $('#mytrip-price-modal').is(':visible')) {
                closeModal();
            }
        });

        // Save prices
        $('#mytrip-save-prices').on('click', savePriceAdjustments);

        // Activate / deactivate a boat (instant save on toggle)
        $(document).on('change', '.mytrip-gc-active-toggle', function () {
            setBoatActive($(this));
        });

        // Track dirty state
        $('#mytrip-price-modal').on('input change', 'input[type="number"]', function () {
            isDirty = true;
        });
    }

    function loadBoats() {
        $('#mytrip-boats-loading').show();
        $('#mytrip-boats-container').hide();
        $('#mytrip-boats-error').hide();

        $.ajax({
            url: config.ajaxurl,
            type: 'POST',
            data: {
                action: 'mytrip_get_galapagos_boats',
                nonce: config.nonce
            },
            success: function (response) {
                $('#mytrip-boats-loading').hide();

                if (response.success && response.data) {
                    renderBoats(response.data);
                } else {
                    showError(response.data?.message || config.strings.error);
                }
            },
            error: function () {
                $('#mytrip-boats-loading').hide();
                showError(config.strings.error);
            }
        });
    }

    function renderBoats(boats) {
        var $tbody = $('#mytrip-boats-tbody');
        $tbody.empty();

        if (!boats || boats.length === 0) {
            $tbody.html(
                '<tr><td colspan="10" style="text-align:center;padding:40px 0;color:#666;">' +
                config.strings.noBoats +
                '</td></tr>'
            );
            $('#mytrip-boats-container').show();
            return;
        }

        $.each(boats, function (i, boat) {
            var boatId = boat.id || boat.boat_id || '';
            var boatName = boat.name || boat.boat_name || '';
            var category = boat.category || boat.boat_type || '-';
            var capacity = boat.capacity || boat.max_capacity || '-';
            var adj = boat.price_adjustments || {};
            var rackRate = adj.rack_rate_percentage || 0;
            var promoPct = adj.promo_percentage_off || 0;
            var promoFixed = adj.promo_fixed_off || 0;
            var otherDiscount = adj.other_discount_percentage || 0;
            var hasAdjustments = rackRate > 0 || promoPct > 0 || promoFixed > 0 || otherDiscount > 0;
            var isActive = (boat.is_active === undefined) ? true : !!boat.is_active;

            var rowClasses = [];
            if (hasAdjustments) { rowClasses.push('mytrip-gc-has-adjustments'); }
            if (!isActive) { rowClasses.push('mytrip-gc-inactive'); }
            var classAttr = rowClasses.length ? ' class="' + rowClasses.join(' ') + '"' : '';

            var toggle = '<label class="mytrip-gc-switch" title="' +
                    escAttr(isActive ? 'Active — shown on the website' : 'Inactive — hidden from the website') + '">' +
                '<input type="checkbox" class="mytrip-gc-active-toggle" ' +
                    'data-boat-id="' + escAttr(boatId) + '" ' +
                    'data-boat-name="' + escAttr(boatName) + '"' +
                    (isActive ? ' checked' : '') + '>' +
                '<span class="mytrip-gc-switch-slider"></span>' +
                '</label>';

            var row = '<tr' + classAttr + '>' +
                '<td class="column-boat-name"><strong>' + escHtml(boatName) + '</strong></td>' +
                '<td class="column-boat-id"><code>' + escHtml(boatId) + '</code></td>' +
                '<td class="column-category">' + escHtml(category) + '</td>' +
                '<td class="column-capacity">' + escHtml(String(capacity)) + '</td>' +
                '<td class="column-rack-rate">' + formatPct(rackRate) + '</td>' +
                '<td class="column-promo-pct">' + formatPct(promoPct) + '</td>' +
                '<td class="column-promo-fixed">' + formatPct(promoFixed) + '</td>' +
                '<td class="column-other">' + formatPct(otherDiscount) + '</td>' +
                '<td class="column-active">' + toggle + '</td>' +
                '<td class="column-actions">' +
                    '<button type="button" class="button button-small mytrip-gc-edit-prices" ' +
                        'data-boat-id="' + escAttr(boatId) + '" ' +
                        'data-boat-name="' + escAttr(boatName) + '">' +
                        'Edit Prices' +
                    '</button>' +
                '</td>' +
                '</tr>';

            $tbody.append(row);
        });

        $('#mytrip-boats-count').text(config.strings.totalBoats + ' ' + boats.length);
        $('#mytrip-boats-container').show();
    }

    function setBoatActive($toggle) {
        var boatId = $toggle.data('boat-id');
        var active = $toggle.is(':checked');
        var $row = $toggle.closest('tr');

        $toggle.prop('disabled', true);

        $.ajax({
            url: config.ajaxurl,
            type: 'POST',
            data: {
                action: 'mytrip_set_boat_active',
                nonce: config.nonce,
                boat_id: boatId,
                active: active ? 1 : 0
            },
            success: function (response) {
                if (response && response.success) {
                    $row.toggleClass('mytrip-gc-inactive', !active);
                } else {
                    // Revert on failure
                    $toggle.prop('checked', !active);
                    showError((response && response.data && response.data.message) || config.strings.error);
                }
            },
            error: function () {
                $toggle.prop('checked', !active);
                showError(config.strings.error);
            },
            complete: function () {
                $toggle.prop('disabled', false);
            }
        });
    }

    function openModal(boatId, boatName) {
        isDirty = false;

        $('#mytrip-modal-boat-id').val(boatId);
        $('#mytrip-modal-boat-name').val(boatName);
        $('.mytrip-gc-modal-boat-name').text(boatName);

        // Reset fields
        $('#mytrip-rack-rate').val(0);
        $('#mytrip-promo-pct-off').val(0);
        $('#mytrip-promo-fixed-off').val(0);
        $('#mytrip-other-discount').val(0);

        // Show modal immediately with loading state
        $('#mytrip-price-modal').fadeIn(200);
        $('body').addClass('mytrip-gc-modal-open');

        // Load existing values
        $.ajax({
            url: config.ajaxurl,
            type: 'POST',
            data: {
                action: 'mytrip_get_boat_price_adjustments',
                nonce: config.nonce,
                boat_id: boatId
            },
            success: function (response) {
                if (response.success && response.data) {
                    var adj = response.data;
                    $('#mytrip-rack-rate').val(adj.rack_rate_percentage || 0);
                    $('#mytrip-promo-pct-off').val(adj.promo_percentage_off || 0);
                    $('#mytrip-promo-fixed-off').val(adj.promo_fixed_off || 0);
                    $('#mytrip-other-discount').val(adj.other_discount_percentage || 0);

                    originalValues = {
                        rack_rate: adj.rack_rate_percentage || 0,
                        promo_pct: adj.promo_percentage_off || 0,
                        promo_fixed: adj.promo_fixed_off || 0,
                        other: adj.other_discount_percentage || 0
                    };
                }
                isDirty = false;
            }
        });
    }

    function closeModal() {
        if (isDirty && !confirm(config.strings.confirmClose)) {
            return;
        }
        $('#mytrip-price-modal').fadeOut(200);
        $('body').removeClass('mytrip-gc-modal-open');
        isDirty = false;
    }

    function savePriceAdjustments() {
        var $btn = $('#mytrip-save-prices');
        var $spinner = $btn.find('.spinner');
        var $text = $btn.find('.mytrip-gc-btn-text');

        $btn.prop('disabled', true);
        $spinner.addClass('is-active');
        $text.text(config.strings.saving);

        $.ajax({
            url: config.ajaxurl,
            type: 'POST',
            data: {
                action: 'mytrip_save_boat_price_adjustments',
                nonce: config.nonce,
                boat_id: $('#mytrip-modal-boat-id').val(),
                boat_name: $('#mytrip-modal-boat-name').val(),
                rack_rate_percentage: $('#mytrip-rack-rate').val(),
                promo_percentage_off: $('#mytrip-promo-pct-off').val(),
                promo_fixed_off: $('#mytrip-promo-fixed-off').val(),
                other_discount_percentage: $('#mytrip-other-discount').val()
            },
            success: function (response) {
                $spinner.removeClass('is-active');

                if (response.success) {
                    $text.text(config.strings.saved);
                    isDirty = false;

                    setTimeout(function () {
                        $text.text('Save Changes');
                        $btn.prop('disabled', false);
                        $('#mytrip-price-modal').fadeOut(200);
                        $('body').removeClass('mytrip-gc-modal-open');
                        // Reload the boats table to reflect changes
                        loadBoats();
                    }, 800);
                } else {
                    $text.text('Save Changes');
                    $btn.prop('disabled', false);
                    alert(response.data?.message || config.strings.error);
                }
            },
            error: function () {
                $spinner.removeClass('is-active');
                $text.text('Save Changes');
                $btn.prop('disabled', false);
                alert(config.strings.error);
            }
        });
    }

    // Utility functions
    function escHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    function escAttr(str) {
        return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function formatPct(val) {
        val = parseFloat(val);
        if (val === 0) return '<span class="mytrip-gc-zero">0%</span>';
        return '<span class="mytrip-gc-value">' + val.toFixed(2) + '%</span>';
    }

    function formatMoney(val) {
        val = parseFloat(val);
        if (val === 0) return '<span class="mytrip-gc-zero">$0</span>';
        return '<span class="mytrip-gc-value">$' + val.toFixed(2) + '</span>';
    }

    $(document).ready(init);

})(jQuery);
