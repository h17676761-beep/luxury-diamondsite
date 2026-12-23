<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Templates and
// includes are loaded from inside a method (ob_start(); include ...), so their variables are
// function-scoped and never reach global scope. Verified at runtime 2026-08-18: a probe checking
// all 158 flagged names against $GLOBALS on the home, search and vessel pages found zero of them;
// the two that did appear are present with this plugin deactivated, so they belong to other code.
// Narrowed to the variable code on purpose: an unprefixed function or constant added to one of
// these files must still be reported.
/**
 * Template for cruise search form
 * 
 * @var int $form_id Form identifier
 * @var int $max_cabins Maximum number of cabins
 * @var bool $show_filters Whether to show filter options
 * @var array $cruise_categories Available cruise categories
 * @var array $cruise_types Available cruise types
 * @var array $tour_lengths Available tour lengths
 * @var string $nonce Security nonce
 * @var string $layout Layout mode: 'vertical' or 'horizontal'
 * @var string $boat Optional single-boat filter (id or name); '' = search all
 */

defined('ABSPATH') || exit;

// Get saved search parameters from session
use MyTrip\CruisesStudio\Core\SearchSessionManager;
$savedParams = SearchSessionManager::getFormCompatibleParams();
?>

<?php
// Determine if this is AJAX mode
$isAjaxMode = isset($ajax) && $ajax === '1';
$formAction = $isAjaxMode ? '' : \MyTrip\CruisesStudio\Core\Config::getResultsPageUrl();
$formMethod = $isAjaxMode ? 'post' : 'get';

// Get form color settings
$formColors = [
    'border' => get_option('mytrip_form_border_color', '#ddd'),
    'focus' => get_option('mytrip_form_focus_color', '#999'),
    'button_bg' => get_option('mytrip_form_button_bg_color', '#ffffff'),
    'button_text' => get_option('mytrip_form_button_text_color', '#333333'),
    'button_hover_bg' => get_option('mytrip_form_button_hover_bg_color', '#f9f9f9'),
    'button_hover_text' => get_option('mytrip_form_button_hover_text_color', '#333333'),
    'text' => get_option('mytrip_form_text_color', '#333333'),
    'label' => get_option('mytrip_form_label_color', '#333333'),
    'background' => get_option('mytrip_form_background_color', '#ffffff'),
];
?>

<!-- gbe_search_form_ok -->
<div class="mytrip-search mytrip-search-form mytrip-layout-<?php echo esc_attr($layout); ?>" data-form-id="<?php echo esc_attr($form_id); ?>" data-ajax="<?php echo $isAjaxMode ? '1' : '0'; ?>">
    <form id="mytrip-cruise-search" method="<?php echo esc_attr($formMethod); ?>" action="<?php echo esc_url($formAction); ?>">
        <?php wp_nonce_field('mytrip_search_form', 'mytrip_nonce'); ?>
        <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
        <?php if (!empty($boat)) : ?>
        <input type="hidden" name="mytrip_boat" value="<?php echo esc_attr($boat); ?>">
        <?php endif; ?>
        
        <div class="mytrip-form-row">
            <div class="mytrip-form-group">
                <label for="mytrip-start-date"><?php esc_html_e('Start Date:', 'mytrip-cruise-booking-engine'); ?></label>
                <input type="text" id="mytrip-start-date" name="start_date" class="mytrip-date" autocomplete="off" value="<?php echo esc_attr($savedParams['start_date'] ?? ''); ?>">
            </div>
            <div class="mytrip-form-group">
                <label for="mytrip-end-date"><?php esc_html_e('End Date:', 'mytrip-cruise-booking-engine'); ?></label>
                <input type="text" id="mytrip-end-date" name="end_date" class="mytrip-date" autocomplete="off" value="<?php echo esc_attr($savedParams['end_date'] ?? ''); ?>">
            </div>
        </div>

<?php if ($layout === 'horizontal'): ?>
        <!-- Horizontal Layout: Compact cabin button -->
        <div class="mytrip-cabins mytrip-cabins-section mytrip-horizontal-cabins" id="mytrip-cabins">
            <button type="button" id="mytrip-cabin-config-btn" class="mytrip-cabin-config-button">
                <span id="mytrip-cabin-summary"><?php echo esc_html(SearchSessionManager::getCabinSummary()); ?></span>
                <span class="mytrip-cabin-arrow">▼</span>
            </button>
            
            <!-- Hidden cabin configuration popup -->
            <div id="mytrip-cabin-popup" class="mytrip-cabin-popup" style="display: none;">
                <div class="mytrip-cabin-popup-content">
                    <div class="mytrip-cabin-popup-header">
                        <h4><?php esc_html_e('Cabin Configuration', 'mytrip-cruise-booking-engine'); ?></h4>
                        <button type="button" id="mytrip-cabin-popup-close" class="mytrip-popup-close">&times;</button>
                    </div>
                    <div id="mytrip-cabins-list">
                        <?php
                        $savedCabins = $savedParams['cabin'] ?? [1 => ['adults' => 2, 'children' => 0]];
                        foreach ($savedCabins as $cabinNum => $cabin):
                        ?>
                        <div class="mytrip-cabin-config" data-cabin="<?php echo esc_attr($cabinNum); ?>">
                            <div class="mytrip-form-group">
                                <label><?php /* translators: %d: cabin number */ echo esc_html(sprintf(__('Adults in Cabin %d:', 'mytrip-cruise-booking-engine'), $cabinNum)); ?></label>
                                <select name="cabin[<?php echo esc_attr($cabinNum); ?>][adults]" class="mytrip-cabin-adults" required>
                                    <option value=""><?php esc_html_e('Select', 'mytrip-cruise-booking-engine'); ?></option>
                                    <option value="1" <?php selected($cabin['adults'] ?? 2, 1); ?>>1</option>
                                    <option value="2" <?php selected($cabin['adults'] ?? 2, 2); ?>>2</option>
                                </select>
                            </div>
                            <div class="mytrip-form-group">
                                <label><?php /* translators: %d: cabin number */ echo esc_html(sprintf(__('Children in Cabin %d:', 'mytrip-cruise-booking-engine'), $cabinNum)); ?></label>
                                <select name="cabin[<?php echo esc_attr($cabinNum); ?>][children]" class="mytrip-cabin-children">
                                    <option value="0" <?php selected($cabin['children'] ?? 0, 0); ?>>0</option>
                                    <option value="1" <?php selected($cabin['children'] ?? 0, 1); ?>>1</option>
                                    <option value="2" <?php selected($cabin['children'] ?? 0, 2); ?>>2</option>
                                </select>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mytrip-cabin-actions">
                        <button type="button" id="mytrip-add-cabin" data-max-cabins="<?php echo esc_attr($max_cabins); ?>">
                            <?php esc_html_e('Add Cabin', 'mytrip-cruise-booking-engine'); ?>
                        </button>
                        <button type="button" id="mytrip-remove-last-cabin" class="mytrip-cabin-remove-last">
                            <?php esc_html_e('Remove Cabin', 'mytrip-cruise-booking-engine'); ?>
                        </button>
                    </div>
                    <button type="button" id="mytrip-cabin-apply" class="mytrip-cabin-apply-btn">
                        <?php esc_html_e('Apply', 'mytrip-cruise-booking-engine'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php else: ?>
        <!-- Vertical Layout: Original cabin configuration -->
        <div class="mytrip-cabins mytrip-cabins-section" id="mytrip-cabins">
            <h4><?php esc_html_e('Cabin Configuration:', 'mytrip-cruise-booking-engine'); ?></h4>
            <div id="mytrip-cabins-list">
                <?php
                $savedCabins = $savedParams['cabin'] ?? [1 => ['adults' => 2, 'children' => 0]];
                foreach ($savedCabins as $cabinNum => $cabin):
                ?>
                <div class="mytrip-cabin-config" data-cabin="<?php echo esc_attr($cabinNum); ?>">
                    <div class="mytrip-form-group">
                        <label><?php /* translators: %d: cabin number */ echo esc_html(sprintf(__('Adults in Cabin %d:', 'mytrip-cruise-booking-engine'), $cabinNum)); ?></label>
                        <select name="cabin[<?php echo esc_attr($cabinNum); ?>][adults]" class="mytrip-cabin-adults" required>
                            <option value=""><?php esc_html_e('Select', 'mytrip-cruise-booking-engine'); ?></option>
                            <option value="1" <?php selected($cabin['adults'] ?? 2, 1); ?>>1</option>
                            <option value="2" <?php selected($cabin['adults'] ?? 2, 2); ?>>2</option>
                        </select>
                    </div>
                    <div class="mytrip-form-group">
                        <label><?php /* translators: %d: cabin number */ echo esc_html(sprintf(__('Children in Cabin %d:', 'mytrip-cruise-booking-engine'), $cabinNum)); ?></label>
                        <select name="cabin[<?php echo esc_attr($cabinNum); ?>][children]" class="mytrip-cabin-children">
                            <option value="0" <?php selected($cabin['children'] ?? 0, 0); ?>>0</option>
                            <option value="1" <?php selected($cabin['children'] ?? 0, 1); ?>>1</option>
                            <option value="2" <?php selected($cabin['children'] ?? 0, 2); ?>>2</option>
                        </select>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="mytrip-cabin-actions">
                <button type="button" id="mytrip-add-cabin" data-max-cabins="<?php echo esc_attr($max_cabins); ?>">
                    <?php esc_html_e('Add Cabin', 'mytrip-cruise-booking-engine'); ?>
                </button>
                <button type="button" id="mytrip-remove-last-cabin" class="mytrip-cabin-remove-last">
                    <?php esc_html_e('Remove Cabin', 'mytrip-cruise-booking-engine'); ?>
                </button>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($show_filters): ?>
        <div class="mytrip-form-row">
            <div class="mytrip-form-group">
                <button type="button" id="mytrip-filters-toggle" class="mytrip-filters-toggle" aria-expanded="false">
                    <span class="mytrip-filters-toggle-text"><?php esc_html_e('Show Filters', 'mytrip-cruise-booking-engine'); ?></span>
                    <span class="mytrip-filters-toggle-arrow">▼</span>
                </button>
            </div>
        </div>
            <div class="mytrip-filters mytrip-filters-section" id="mytrip-filters" style="display: none;">
                <h4 class="screen-reader-text"><?php esc_html_e('Filter Options', 'mytrip-cruise-booking-engine'); ?></h4>
                <div class="mytrip-form-row">
                    <div class="mytrip-form-group">
                        <label for="mytrip-cruise-category"><?php esc_html_e('Cruise Category:', 'mytrip-cruise-booking-engine'); ?></label>
                        <select id="mytrip-cruise-category" name="cruise_category">
                            <option value=""><?php esc_html_e('Any Category', 'mytrip-cruise-booking-engine'); ?></option>
                            <?php foreach ($cruise_categories as $value => $label): ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($savedParams['cruise_category'] ?? '', $value); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mytrip-form-group">
                        <label for="mytrip-cruise-type"><?php esc_html_e('Cruise Type/Vessel Type:', 'mytrip-cruise-booking-engine'); ?></label>
                        <select id="mytrip-cruise-type" name="cruise_type">
                            <option value=""><?php esc_html_e('Any Type', 'mytrip-cruise-booking-engine'); ?></option>
                            <?php foreach ($cruise_types as $value => $label): ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($savedParams['cruise_type'] ?? '', $value); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mytrip-form-group">
                    <label for="mytrip-tour-length"><?php esc_html_e('Tour Length:', 'mytrip-cruise-booking-engine'); ?></label>
                    <select id="mytrip-tour-length" name="tour_length">
                        <option value=""><?php esc_html_e('Any Length', 'mytrip-cruise-booking-engine'); ?></option>
                        <?php foreach ($tour_lengths as $value => $label): ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($savedParams['tour_length'] ?? '', $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mytrip-form-group mytrip-price-range-group">
                    <label for="mytrip-price-range"><?php esc_html_e('Price Range (USD):', 'mytrip-cruise-booking-engine'); ?></label>
                    <div class="mytrip-price-range-container">
                        <div class="mytrip-price-range-slider">
                            <input type="range" id="mytrip-price-from" name="price_from" 
                                   min="1000" max="18000" step="100" 
                                   value="<?php echo esc_attr($savedParams['price_from'] ?? '1000'); ?>" 
                                   class="mytrip-price-slider mytrip-price-slider-from">
                            <input type="range" id="mytrip-price-to" name="price_to" 
                                   min="1000" max="18000" step="100" 
                                   value="<?php echo esc_attr($savedParams['price_to'] ?? '18000'); ?>" 
                                   class="mytrip-price-slider mytrip-price-slider-to">
                        </div>
                        <div class="mytrip-price-range-display">
                            <span class="mytrip-price-display-from">$<?php echo (int)($savedParams['price_from'] ?? 1000); ?></span>
                            <span class="mytrip-price-display-separator"> - </span>
                            <span class="mytrip-price-display-to">$<?php echo (int)($savedParams['price_to'] ?? 18000); ?></span>
                        </div>
                        <div class="mytrip-price-range-inputs">
                            <input type="number" id="mytrip-price-from-input" 
                                   min="1000" max="18000" step="100" 
                                   value="<?php echo esc_attr($savedParams['price_from'] ?? '1000'); ?>" 
                                   placeholder="Min Price">
                            <input type="number" id="mytrip-price-to-input" 
                                   min="1000" max="18000" step="100" 
                                   value="<?php echo esc_attr($savedParams['price_to'] ?? '18000'); ?>" 
                                   placeholder="Max Price">
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="mytrip-form-row">
            <div class="mytrip-form-group">
                <button type="submit" class="mytrip-search-button">
                    <?php esc_html_e('Search Cruises', 'mytrip-cruise-booking-engine'); ?>
                </button>
            </div>
        </div>
        
        <div id="mytrip-search-loading" class="mytrip-loading" style="display: none;">
            <?php esc_html_e('Searching for cruises...', 'mytrip-cruise-booking-engine'); ?>
        </div>
    </form>
</div>

<?php ob_start(); ?>
/* Horizontal Layout Styles - Ultra Compact Single Line */
.mytrip-layout-horizontal {
    max-width: 100%;
}

.mytrip-layout-horizontal .mytrip-form-row {
    display: flex;
    flex-wrap: nowrap;
    gap: 10px;
    align-items: flex-end;
    margin-bottom: 10px;
}

.mytrip-layout-horizontal .mytrip-form-group {
    flex: 1;
    min-width: 120px;
    margin-bottom: 0;
}

.mytrip-layout-horizontal .mytrip-form-group label {
    font-size: 12px;
    margin-bottom: 4px;
}

.mytrip-layout-horizontal .mytrip-form-group input,
.mytrip-layout-horizontal .mytrip-form-group select {
    padding: 6px 8px;
    font-size: 13px;
    height: 38px;
    box-sizing: border-box;
}

/* Cabin Configuration Button */
.mytrip-horizontal-cabins {
    margin-bottom: 0;
    flex: 1;
    min-width: 200px;
    display: flex;
    align-items: flex-end;
}

.mytrip-cabin-config-button {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding: 8px 12px !important;
    border: 1px solid #ddd !important;
    background: #ffffff !important;
    border-radius: 4px !important;
    cursor: pointer !important;
    font-size: 14px !important;
    width: 100% !important;
    height: 38px !important;
    transition: background-color 0.2s !important;
    box-sizing: border-box !important;
    margin-top: 0px !important;
    vertical-align: top !important;
    color: #333333 !important;
}

.mytrip-layout-horizontal .mytrip-cabin-config-button:hover {
    background: white !important;
}

.mytrip-layout-horizontal .mytrip-cabin-config-button:focus {
    outline: 2px solid #007cba;
    outline-offset: -2px;
}

.mytrip-cabin-arrow {
    margin-left: 8px;
    transition: transform 0.2s;
}

.mytrip-cabin-config-button.active .mytrip-cabin-arrow {
    transform: rotate(180deg);
}

/* Cabin Configuration Popup */
.mytrip-cabin-popup {
    position: absolute;
    top: 100%;
    left: 0;
    right: auto;
    z-index: 9999;
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    margin-top: 4px;
    width: 360px;
    max-width: calc(100vw - 32px);
}

.mytrip-cabin-popup-content {
    padding: 20px;
}

.mytrip-cabin-popup .mytrip-cabin-config {
    display: flex;
    gap: 15px;
    align-items: center;
    margin-bottom: 15px;
    padding: 10px;
    border: 1px solid #eee;
    border-radius: 4px;
    background: #fafafa;
}

.mytrip-cabin-popup .mytrip-cabin-config .mytrip-form-group {
    flex: 1;
    margin: 0;
}

.mytrip-cabin-popup .mytrip-cabin-config label {
    font-size: 12px !important;
    margin-bottom: 4px !important;
    display: block !important;
    color: #333 !important;
    font-weight: 500 !important;
    text-transform: none !important;
    letter-spacing: 0 !important;
    line-height: 1.4 !important;
}

.mytrip-cabin-popup .mytrip-cabin-config select {
    width: 100%;
    padding: 6px 8px;
    font-size: 13px;
    border: 1px solid #ddd;
    border-radius: 3px;
}

.mytrip-cabin-popup .mytrip-cabin-actions {
    display: flex;
    gap: 10px;
    margin-top: 10px;
}

.mytrip-cabin-popup .mytrip-cabin-actions button {
    flex: 1;
    padding: 10px;
    font-size: 13px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.mytrip-cabin-popup #mytrip-add-cabin {
    background: #007cba;
    color: white;
}

.mytrip-cabin-popup #mytrip-add-cabin:hover {
    background: #005a87;
}

.mytrip-cabin-popup #mytrip-add-cabin:disabled {
    background: #ccc;
    cursor: not-allowed;
}

.mytrip-cabin-popup .mytrip-cabin-remove-last {
    background: #dc3545;
    color: white;
}

.mytrip-cabin-popup .mytrip-cabin-remove-last:hover {
    background: #c82333;
}

.mytrip-cabin-popup .mytrip-cabin-remove-last:disabled {
    background: #ccc;
    cursor: not-allowed;
}

.mytrip-cabin-popup .mytrip-cabin-apply-btn {
    width: 100%;
    padding: 10px;
    margin-top: 10px;
    background: #28a745;
    color: white;
    border: none;
    border-radius: 4px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

.mytrip-cabin-popup .mytrip-cabin-apply-btn:hover {
    background: #218838;
}

.mytrip-cabin-popup-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.mytrip-cabin-popup-header h4 {
    margin: 0 !important;
    padding: 0 !important;
    font-size: 16px !important;
    color: #333 !important;
    font-weight: 600 !important;
    white-space: nowrap !important;
    line-height: 1.4 !important;
    text-transform: none !important;
    letter-spacing: 0 !important;
}

/* Close button — override theme button styling (gold/big chip from theme CSS) */
.mytrip-cabin-popup .mytrip-popup-close,
.mytrip-cabin-popup button.mytrip-popup-close {
    background: transparent !important;
    background-color: transparent !important;
    background-image: none !important;
    border: none !important;
    box-shadow: none !important;
    color: #666 !important;
    font-size: 22px !important;
    font-weight: normal !important;
    line-height: 1 !important;
    padding: 0 !important;
    margin: 0 !important;
    width: 28px !important;
    height: 28px !important;
    min-width: 0 !important;
    min-height: 0 !important;
    border-radius: 50% !important;
    cursor: pointer !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    text-transform: none !important;
    letter-spacing: 0 !important;
    flex: 0 0 auto !important;
}

.mytrip-cabin-popup .mytrip-popup-close:hover,
.mytrip-cabin-popup button.mytrip-popup-close:hover {
    background: #f0f0f0 !important;
    color: #333 !important;
}

.mytrip-horizontal-cabins {
    position: relative;
}

/* Filters and Actions in Horizontal Layout */
.mytrip-layout-horizontal .mytrip-filters-toggle {
    padding: 8px 12px;
    font-size: 13px;
    height: 38px;
}

.mytrip-filters-row {
    margin-bottom: 0;
}

.mytrip-filters-row .mytrip-form-group {
    margin-bottom: 0;
}

.mytrip-layout-horizontal .mytrip-form-row {
    display: flex;
    align-items: flex-end;
    gap: 15px;
    margin-bottom: 15px;
}

.mytrip-layout-horizontal .mytrip-form-group {
    display: flex;
    flex-direction: column;
    margin-bottom: 0;
}

.mytrip-layout-horizontal .mytrip-cabin-config-button,
.mytrip-layout-horizontal .mytrip-filters-toggle,
.mytrip-layout-horizontal .mytrip-search-button {
    height: 38px;
    margin-top: 0;
    align-self: flex-end;
}

.mytrip-layout-horizontal .mytrip-form-actions {
    margin-top: 0;
    display: flex;
    align-items: stretch;
}

/* Single line layout for horizontal */
.mytrip-layout-horizontal > form {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 10px;
}

.mytrip-layout-horizontal .mytrip-filters-section {
    width: 100%;
    margin-top: 10px;
}

/* Responsive adjustments for horizontal layout */
@media (max-width: 1024px) {
    .mytrip-layout-horizontal .mytrip-form-row {
        flex-wrap: wrap;
    }
    
    .mytrip-layout-horizontal .mytrip-form-group {
        min-width: 100px;
    }
}

@media (max-width: 768px) {
    .mytrip-layout-horizontal > form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .mytrip-layout-horizontal .mytrip-form-row {
        flex-direction: column;
        gap: 10px;
    }
    
    .mytrip-layout-horizontal .mytrip-form-actions {
        margin-left: 0;
        margin-top: 10px;
    }
}

/* Vertical Layout (default) - maintain existing styles */
.mytrip-layout-vertical .mytrip-form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.mytrip-layout-vertical .mytrip-form-group {
    flex: 1;
}

@media (max-width: 768px) {
    .mytrip-layout-vertical .mytrip-form-row {
        flex-direction: column;
        gap: 15px;
    }
}

/* Price Range Slider Styles - Neutral Minimalistic Design */
.mytrip-price-range-group {
    margin-bottom: 20px;
}

.mytrip-price-range-container {
    margin-top: 15px;
}

.mytrip-price-range-slider {
    position: relative;
    height: 30px;
    margin-bottom: 20px;
    background: #f5f5f5;
    border-radius: 15px;
    padding: 0 10px;
}

.mytrip-price-slider {
    position: absolute;
    width: calc(100% - 20px);
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    height: 2px;
    background: transparent;
    outline: none;
    -webkit-appearance: none;
    pointer-events: none;
}

.mytrip-price-slider::-webkit-slider-track {
    height: 2px;
    background: #ddd;
    border-radius: 1px;
}

.mytrip-price-slider::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    height: 16px;
    width: 16px;
    border-radius: 50%;
    background: #666;
    cursor: pointer;
    pointer-events: all;
    border: 2px solid #fff;
    box-shadow: 0 1px 3px rgba(0,0,0,0.15);
    transition: all 0.2s ease;
}

.mytrip-price-slider::-webkit-slider-thumb:hover {
    background: #555;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.mytrip-price-slider::-moz-range-track {
    height: 2px;
    background: #ddd;
    border-radius: 1px;
    border: none;
}

.mytrip-price-slider::-moz-range-thumb {
    height: 16px;
    width: 16px;
    border-radius: 50%;
    background: #666;
    cursor: pointer;
    pointer-events: all;
    border: 2px solid #fff;
    box-shadow: 0 1px 3px rgba(0,0,0,0.15);
    transition: all 0.2s ease;
}

.mytrip-price-slider::-moz-range-thumb:hover {
    background: #555;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.mytrip-price-slider-from {
    z-index: 1;
}

.mytrip-price-slider-to {
    z-index: 2;
}

.mytrip-price-range-display {
    text-align: center;
    margin-bottom: 15px;
    font-size: 15px;
    font-weight: 500;
    color: #333;
    letter-spacing: 0.3px;
}

.mytrip-price-display-separator {
    margin: 0 8px;
    color: #999;
    font-weight: 300;
}

.mytrip-price-range-inputs {
    display: flex;
    gap: 12px;
    justify-content: space-between;
}

.mytrip-price-range-inputs input[type="number"] {
    flex: 1;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    text-align: center;
    background: #fff;
    color: #333;
    transition: border-color 0.2s ease;
}

.mytrip-price-range-inputs input[type="number"]:focus {
    outline: none;
    border-color: #999;
}

.mytrip-price-range-inputs input[type="number"]::placeholder {
    color: #999;
}

/* Range slider track styling for selected range */
.mytrip-price-range-slider::before {
    content: '';
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    left: 10px;
    right: 10px;
    height: 2px;
    background: #ccc !important;
    border-radius: 1px;
    z-index: 0;
}

/* Complete override of all slider styling - force gray colors */
.mytrip-price-slider,
.mytrip-price-slider:focus,
.mytrip-price-slider:active {
    outline: none !important;
    box-shadow: none !important;
    border: none !important;
    background: transparent !important;
}

/* WebKit slider track - force gray */
.mytrip-price-slider::-webkit-slider-track {
    height: 2px !important;
    background: #ddd !important;
    border-radius: 1px !important;
    border: none !important;
    box-shadow: none !important;
}

/* WebKit slider thumb - force gray */
.mytrip-price-slider::-webkit-slider-thumb {
    -webkit-appearance: none !important;
    appearance: none !important;
    height: 16px !important;
    width: 16px !important;
    border-radius: 50% !important;
    background: #666 !important;
    cursor: pointer !important;
    pointer-events: all !important;
    border: 2px solid #fff !important;
    box-shadow: 0 1px 3px rgba(0,0,0,0.15) !important;
    transition: all 0.2s ease !important;
}

.mytrip-price-slider::-webkit-slider-thumb:hover {
    background: #555 !important;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2) !important;
}

.mytrip-price-slider::-webkit-slider-thumb:focus,
.mytrip-price-slider::-webkit-slider-thumb:active {
    outline: none !important;
    background: #555 !important;
    box-shadow: 0 1px 3px rgba(0,0,0,0.15) !important;
}

/* Mozilla slider track - force gray */
.mytrip-price-slider::-moz-range-track {
    height: 2px !important;
    background: #ddd !important;
    border-radius: 1px !important;
    border: none !important;
    box-shadow: none !important;
}

/* Mozilla slider thumb - force gray */
.mytrip-price-slider::-moz-range-thumb {
    height: 16px !important;
    width: 16px !important;
    border-radius: 50% !important;
    background: #666 !important;
    cursor: pointer !important;
    pointer-events: all !important;
    border: 2px solid #fff !important;
    box-shadow: 0 1px 3px rgba(0,0,0,0.15) !important;
    transition: all 0.2s ease !important;
}

.mytrip-price-slider::-moz-range-thumb:hover {
    background: #555 !important;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2) !important;
}

.mytrip-price-slider::-moz-range-thumb:focus,
.mytrip-price-slider::-moz-range-thumb:active {
    outline: none !important;
    background: #555 !important;
    box-shadow: 0 1px 3px rgba(0,0,0,0.15) !important;
}

/* Override any possible blue progress/fill styling */
.mytrip-price-slider::-webkit-slider-runnable-track {
    background: #ddd !important;
}

.mytrip-price-slider::-moz-range-progress {
    background: #ccc !important;
    height: 2px !important;
}

/* Force container styling */
.mytrip-price-range-slider {
    background: #f5f5f5 !important;
}

/* Filters Toggle Button Styling */
.mytrip-filters-toggle {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 8px 12px;
    border: 1px solid #ddd;
    background: #fff;
    color: #333;
    cursor: pointer;
    border-radius: 4px;
    font-size: 14px;
    transition: all 0.2s ease;
    height: 38px;
    margin-top: 0;
}

.mytrip-filters-toggle:hover {
    border-color: #999;
    background: #f9f9f9;
}

.mytrip-filters-toggle-arrow {
    font-size: 12px;
    transition: transform 0.2s ease;
}

.mytrip-filters-toggle[aria-expanded="true"] .mytrip-filters-toggle-arrow {
    transform: rotate(180deg);
}

/* Dynamic Form Colors from Admin Settings */
.mytrip-search-form {
    background-color: <?php echo esc_attr($formColors['background']); ?> !important;
}

.mytrip-search-form input[type="text"],
.mytrip-search-form input[type="number"],
.mytrip-search-form select {
    border-color: <?php echo esc_attr($formColors['border']); ?> !important;
    color: <?php echo esc_attr($formColors['text']); ?> !important;
    background-color: <?php echo esc_attr($formColors['background']); ?> !important;
}

.mytrip-search-form input[type="text"]:focus,
.mytrip-search-form input[type="number"]:focus,
.mytrip-search-form select:focus {
    border-color: <?php echo esc_attr($formColors['focus']); ?> !important;
    outline: none !important;
}

.mytrip-search-form label {
    color: <?php echo esc_attr($formColors['label']); ?> !important;
}

.mytrip-search-form button,
.mytrip-search-form input[type="submit"] {
    background-color: <?php echo esc_attr($formColors['button_bg']); ?> !important;
    color: <?php echo esc_attr($formColors['button_text']); ?> !important;
    border-color: <?php echo esc_attr($formColors['border']); ?> !important;
}

.mytrip-search-form button:hover,
.mytrip-search-form input[type="submit"]:hover {
    background-color: <?php echo esc_attr($formColors['button_hover_bg']); ?> !important;
    color: <?php echo esc_attr($formColors['button_hover_text']); ?> !important;
}

.mytrip-filters-toggle {
    background-color: <?php echo esc_attr($formColors['button_bg']); ?> !important;
    color: <?php echo esc_attr($formColors['button_text']); ?> !important;
    border-color: <?php echo esc_attr($formColors['border']); ?> !important;
}

.mytrip-filters-toggle:hover {
    background-color: <?php echo esc_attr($formColors['button_hover_bg']); ?> !important;
    color: <?php echo esc_attr($formColors['button_hover_text']); ?> !important;
    border-color: <?php echo esc_attr($formColors['focus']); ?>
}

.mytrip-cabin-config-button,
.mytrip-cabin-config-button:not(:hover):not(:focus):not(:active) {
    background-color: #ffffff !important;
    color: #333333 !important;
    border: 1px solid #ddd !important;
    height: 38px !important;
    padding: 8px 12px !important;
    font-size: 14px !important;
    border-radius: 4px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    width: 100% !important;
    box-sizing: border-box !important;
}

.mytrip-cabin-config-button:hover {
    background-color: #ffffff !important;
    color: #333333 !important;
    border-color: #999 !important;
}

.mytrip-price-range-inputs input[type="number"] {
    border-color: <?php echo esc_attr($formColors['border']); ?> !important;
    color: <?php echo esc_attr($formColors['text']); ?> !important;
    background-color: <?php echo esc_attr($formColors['background']); ?> !important;
}

.mytrip-price-range-inputs input[type="number"]:focus {
    border-color: <?php echo esc_attr($formColors['focus']); ?> !important;
}

@media (max-width: 768px) {
    .mytrip-price-range-inputs {
        flex-direction: column;
        gap: 10px;
    }
    
    .mytrip-price-range-display {
        font-size: 14px;
    }
}
<?php \MyTrip\CruisesStudio\Frontend\Assets::addInlineStyle( (string) ob_get_clean() ); ?>
