<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * Configuration management for the plugin
 */
class Config
{
    /**
     * Get the Results Page URL from settings
     */
    public static function getResultsPageUrl(): string
    {
        $pageId = get_option('mytrip_results_page_id');
        if ($pageId) {
            $url = get_permalink($pageId);
            if ($url) {
                return $url;
            }
        }
        
        // Fallback to current permalink
        return get_permalink() ?: home_url();
    }

    /**
     * Get API credentials
     */
    public static function getApiCredentials(): array
    {
        return [
            'user_email' => get_option('mytrip_api_user_email', ''),
            'api_key' => get_option('mytrip_api_key', ''),
            'password' => get_option('mytrip_api_password', ''),
        ];
    }

    /**
     * Get boat details page URL
     */
    public static function getBoatDetailsPageUrl(): string
    {
        $pageId = get_option('mytrip_boat_details_page_id');
        if ($pageId) {
            $url = get_permalink($pageId);
            if ($url) {
                return $url;
            }
        }
        
        return home_url();
    }

    /**
     * Get thank you page URL
     */
    public static function getThankYouPageUrl(): string
    {
        $pageId = get_option('mytrip_thankyou_page_id');
        if ($pageId) {
            $url = get_permalink($pageId);
            if ($url) {
                return $url;
            }
        }
        
        return home_url();
    }

    /**
     * Get plugin directory path
     */
    public static function getPluginDir(): string
    {
        return defined('MYTRIP_PLUGIN_DIR') ? MYTRIP_PLUGIN_DIR : dirname(__DIR__, 2) . '/';
    }

    /**
     * Get plugin URL
     */
    public static function getPluginUrl(): string
    {
        return defined('MYTRIP_PLUGIN_URL') ? MYTRIP_PLUGIN_URL : plugin_dir_url(dirname(__DIR__, 2) . '/mytrip-cruise-booking-engine.php');
    }
}
