<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * WordPress hooks for search session management
 * Handles AJAX requests and automatic session storage
 */
class SearchSessionHooks
{
    /**
     * Register WordPress hooks
     */
    public function register(): void
    {
        // AJAX handlers for storing search parameters
        add_action('wp_ajax_mytrip_store_search_params', [$this, 'handleStoreSearchParams']);
        add_action('wp_ajax_nopriv_mytrip_store_search_params', [$this, 'handleStoreSearchParams']);
        
        // Start session early before any output
        add_action('init', [SearchSessionManager::class, 'initSession'], 0);

        // Hook into form submissions to automatically store parameters
        add_action('init', [$this, 'handleFormSubmission'], 1);
        
        // Clear session on logout
        add_action('wp_logout', [$this, 'clearSessionOnLogout']);
    }

    /**
     * Handle AJAX request to store search parameters
     */
    public function handleStoreSearchParams(): void
    {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'mytrip_search_form')) {
            wp_die('Security check failed', 'Unauthorized', ['response' => 403]);
        }

        // Get search parameters from POST data
        $searchParamsJson = sanitize_text_field( wp_unslash( $_POST['search_params'] ?? '' ) );
        if (empty($searchParamsJson)) {
            wp_send_json_error('No search parameters provided');
            return;
        }

        $searchParams = json_decode(stripslashes($searchParamsJson), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            wp_send_json_error('Invalid JSON data');
            return;
        }

        // Store parameters in session
        SearchSessionManager::storeSearchParams($searchParams);

        wp_send_json_success('Search parameters stored successfully');
    }

    /**
     * Handle form submission to automatically store parameters
     */
    public function handleFormSubmission(): void
    {
        // Check if this is a search form submission
        if (sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) !== 'POST' && sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) !== 'GET') {
            return;
        }

        // Check for search form indicators
        if (empty($_REQUEST['mytrip_nonce']) && empty($_REQUEST['start_date']) && empty($_REQUEST['form_id'])) {
            return;
        }

        // Verify nonce if present
        if (!empty($_REQUEST['mytrip_nonce']) && !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['mytrip_nonce'] ) ), 'mytrip_search_form')) {
            return;
        }

        // Store search parameters from form submission
        SearchSessionManager::storeFromFormSubmission();
    }

    /**
     * Clear search session on user logout
     */
    public function clearSessionOnLogout(): void
    {
        SearchSessionManager::clearSearchParams();
    }

    /**
     * Get search parameters for JavaScript
     */
    public static function getSearchParamsForJs(): array
    {
        return SearchSessionManager::getFormCompatibleParams();
    }

    /**
     * Enqueue search session script data
     */
    public function enqueueSearchSessionData(): void
    {
        $searchParams = self::getSearchParamsForJs();
        
        wp_localize_script('mytrip-search-js', 'mytripSearchSession', [
            'hasParams' => !empty($searchParams),
            'params' => $searchParams,
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mytrip_search_form')
        ]);
    }
}
