<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * Manages search parameters in session storage
 * Stores and retrieves search criteria across pages
 */
class SearchSessionManager
{
    private const SESSION_KEY = 'mytrip_search_params';
    private const SESSION_EXPIRY_KEY = 'mytrip_search_params_expiry';
    private const SESSION_DURATION = 3600; // 1 hour

    /**
     * Initialize session if not already started
     */
    public static function initSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            \MyTrip\CruisesStudio\Core\SessionStore::start();
        }
    }

    /**
     * Store search parameters in session
     */
    public static function storeSearchParams(array $params): void
    {
        self::initSession();

        // Clean and validate parameters
        $cleanParams = self::cleanSearchParams($params);

        if (!empty($cleanParams)) {
            $_SESSION[self::SESSION_KEY] = $cleanParams;
            $_SESSION[self::SESSION_EXPIRY_KEY] = time() + self::SESSION_DURATION;
        }
    }

    /**
     * Retrieve search parameters from session
     */
    public static function getSearchParams(): array
    {
        self::initSession();

        // Check if session data exists and is not expired
        if (!isset($_SESSION[self::SESSION_KEY]) ||
            !isset($_SESSION[self::SESSION_EXPIRY_KEY]) ||
            absint( $_SESSION[self::SESSION_EXPIRY_KEY] ?? 0 ) < time()) {

            // Clear expired data
            self::clearSearchParams();
            return [];
        }

        $params = map_deep( wp_unslash( $_SESSION[self::SESSION_KEY] ), 'sanitize_text_field' );
        return $params;
    }

    /**
     * Clear search parameters from session
     */
    public static function clearSearchParams(): void
    {
        self::initSession();

        \MyTrip\CruisesStudio\Core\SessionStore::forget((string) self::SESSION_KEY);
        \MyTrip\CruisesStudio\Core\SessionStore::forget((string) self::SESSION_EXPIRY_KEY);
    }

    /**
     * Check if search parameters exist in session
     */
    public static function hasSearchParams(): bool
    {
        self::initSession();
        
        return isset($_SESSION[self::SESSION_KEY]) && 
               isset($_SESSION[self::SESSION_EXPIRY_KEY]) &&
               absint( $_SESSION[self::SESSION_EXPIRY_KEY] ?? 0 ) >= time();
    }

    /**
     * Update specific search parameter
     */
    public static function updateSearchParam(string $key, $value): void
    {
        $params = self::getSearchParams();
        $params[$key] = $value;
        self::storeSearchParams($params);
    }

    /**
     * Get specific search parameter
     */
    public static function getSearchParam(string $key, $default = null)
    {
        $params = self::getSearchParams();
        return $params[$key] ?? $default;
    }

    /**
     * Clean and validate search parameters
     */
    private static function cleanSearchParams(array $params): array
    {
        $cleanParams = [];
        
        // Clean dates
        if (!empty($params['start_date'])) {
            $cleanParams['start_date'] = sanitize_text_field($params['start_date']);
        }
        if (!empty($params['end_date'])) {
            $cleanParams['end_date'] = sanitize_text_field($params['end_date']);
        }
        
        // Clean cabin configuration
        if (!empty($params['cabin']) && is_array($params['cabin'])) {
            $cleanCabins = [];
            // SECURITY: bound the number of cabins persisted to the (anonymous) session
            // to prevent unbounded-payload memory/storage abuse. Real bookings use few.
            $maxCabins = 20;
            foreach (array_slice($params['cabin'], 0, $maxCabins, true) as $cabinNum => $cabin) {
                if (is_array($cabin)) {
                    $adults = (int) ($cabin['adults'] ?? 0);
                    $children = (int) ($cabin['children'] ?? 0);
                    
                    if ($adults > 0) {
                        $cleanCabins[$cabinNum] = [
                            'adults' => $adults,
                            'children' => $children,
                        ];
                    }
                }
            }
            if (!empty($cleanCabins)) {
                $cleanParams['cabin'] = $cleanCabins;
            }
        }
        
        // Clean filters
        if (!empty($params['cruise_category'])) {
            $cleanParams['cruise_category'] = sanitize_text_field($params['cruise_category']);
        }
        if (!empty($params['cruise_type'])) {
            $cleanParams['cruise_type'] = sanitize_text_field($params['cruise_type']);
        }
        if (!empty($params['tour_length'])) {
            $cleanParams['tour_length'] = sanitize_text_field($params['tour_length']);
        }
        
        // Clean price range
        if (!empty($params['price_from'])) {
            $priceFrom = (int) $params['price_from'];
            if ($priceFrom >= 1000 && $priceFrom <= 18000) {
                $cleanParams['price_from'] = $priceFrom;
            }
        }
        if (!empty($params['price_to'])) {
            $priceTo = (int) $params['price_to'];
            if ($priceTo >= 1000 && $priceTo <= 18000) {
                $cleanParams['price_to'] = $priceTo;
            }
        }
        
        // Store form submission timestamp
        $cleanParams['timestamp'] = time();
        
        return $cleanParams;
    }

    /**
     * Convert session parameters to form-compatible format
     */
    public static function getFormCompatibleParams(): array
    {
        $params = self::getSearchParams();
        
        if (empty($params)) {
            return [];
        }
        
        $formParams = [];
        
        // Convert dates
        if (!empty($params['start_date'])) {
            $formParams['start_date'] = $params['start_date'];
        }
        if (!empty($params['end_date'])) {
            $formParams['end_date'] = $params['end_date'];
        }
        
        // Convert cabin configuration
        if (!empty($params['cabin']) && is_array($params['cabin'])) {
            $formParams['cabin'] = $params['cabin'];
        }
        
        // Convert filters
        if (!empty($params['cruise_category'])) {
            $formParams['cruise_category'] = $params['cruise_category'];
        }
        if (!empty($params['cruise_type'])) {
            $formParams['cruise_type'] = $params['cruise_type'];
        }
        if (!empty($params['tour_length'])) {
            $formParams['tour_length'] = $params['tour_length'];
        }
        
        // Convert price range
        if (!empty($params['price_from'])) {
            $formParams['price_from'] = $params['price_from'];
        }
        if (!empty($params['price_to'])) {
            $formParams['price_to'] = $params['price_to'];
        }
        
        return $formParams;
    }

    /**
     * Get cabin summary text for display
     */
    public static function getCabinSummary(): string
    {
        $params = self::getSearchParams();
        
        if (empty($params['cabin']) || !is_array($params['cabin'])) {
            return '1 Cabin, 1 Adult';
        }
        
        $cabinCount = count($params['cabin']);
        $totalAdults = 0;
        $totalChildren = 0;
        
        foreach ($params['cabin'] as $cabin) {
            $totalAdults += (int) ($cabin['adults'] ?? 0);
            $totalChildren += (int) ($cabin['children'] ?? 0);
        }
        
        $summary = $cabinCount . ' Cabin' . ($cabinCount > 1 ? 's' : '') . ', ';
        $summary .= $totalAdults . ' Adult' . ($totalAdults > 1 ? 's' : '');
        
        if ($totalChildren > 0) {
            $summary .= ', ' . $totalChildren . ' Child' . ($totalChildren > 1 ? 'ren' : '');
        }
        
        return $summary;
    }

    /**
     * Store search parameters from form submission
     */
    public static function storeFromFormSubmission(): void
    {
        // Check if this is a search form submission
        if (empty($_REQUEST['mytrip_nonce']) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['mytrip_nonce'] ) ), 'mytrip_search_form')) {
            return;
        }

        // Extract parameters from request
        $params = [];

        // Get dates
        if (!empty($_REQUEST['start_date'])) {
            $params['start_date'] = sanitize_text_field( wp_unslash( $_REQUEST['start_date'] ) );
        }
        if (!empty($_REQUEST['end_date'])) {
            $params['end_date'] = sanitize_text_field( wp_unslash( $_REQUEST['end_date'] ) );
        }

        // Get cabin configuration
        if (!empty($_REQUEST['cabin']) && is_array($_REQUEST['cabin'])) {
            $params['cabin'] = map_deep( wp_unslash( $_REQUEST['cabin'] ), 'sanitize_text_field' );
        }

        // Get filters
        if (!empty($_REQUEST['cruise_category'])) {
            $params['cruise_category'] = sanitize_text_field( wp_unslash( $_REQUEST['cruise_category'] ) );
        }
        if (!empty($_REQUEST['cruise_type'])) {
            $params['cruise_type'] = sanitize_text_field( wp_unslash( $_REQUEST['cruise_type'] ) );
        }
        if (!empty($_REQUEST['tour_length'])) {
            $params['tour_length'] = sanitize_text_field( wp_unslash( $_REQUEST['tour_length'] ) );
        }

        // Get price range
        if (!empty($_REQUEST['price_from'])) {
            $params['price_from'] = sanitize_text_field( wp_unslash( $_REQUEST['price_from'] ) );
        }
        if (!empty($_REQUEST['price_to'])) {
            $params['price_to'] = sanitize_text_field( wp_unslash( $_REQUEST['price_to'] ) );
        }
        
        // Store in session
        if (!empty($params)) {
            self::storeSearchParams($params);
        }
    }
}
