<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Frontend;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

use MyTrip\CruisesStudio\Core\BoatDataManager;

/**
 * Boat Name Shortcode Handler
 * Displays boat name using stored session/cookie data
 */
class BoatNameShortcode
{
    /**
     * Register the shortcode
     */
    public function register(): void
    {
        add_shortcode('mytrip_boat_name', [$this, 'render']);
        add_shortcode('gbe_boat_name', [$this, 'render']); // Legacy alias
    }

    /**
     * Static register method for Bootstrap compatibility
     */
    public static function registerStatic($apiClient = null, $pluginDir = null): void
    {
        $instance = new self();
        $instance->register();
    }

    /**
     * Render the boat name shortcode
     */
    public function render(array $atts = []): string
    {
        $atts = shortcode_atts([
            'boat_id' => '',
            'fallback_api' => true,
        ], $atts);

        // Get boat ID from various sources
        $boatId = $this->getBoatId($atts['boat_id']);
        
        if (!$boatId) {
            return $this->renderError('No boat ID specified or found.');
        }

        // Get boat data with Meta Box fallback - this will fetch from API if needed
        global $post;
        $boatData = BoatDataManager::getBoatDataWithMetaBoxFallback($boatId, $post ? $post->ID : null);
        
        if (!$boatData) {
            return $this->renderError('No boat data found.');
        }
        
        // Extract name from boat data
        $name = $boatData['name'] ?? $boatData['boat_name'] ?? '';

        if (empty($name)) {
            return $this->renderError('No boat name available.');
        }

        return esc_html($name);
    }

    /**
     * Get boat ID from various sources
     */
    private function getBoatId(string $providedId): string
    {
        // Use provided ID if available
        if (!empty($providedId)) {
            return $providedId;
        }

        // Try URL parameters
        $boatIdFromQuery = mytrip_query_param('boat_id');
        if (!empty($boatIdFromQuery)) {
            return $boatIdFromQuery;
        }

        $boatIdFromRequest = mytrip_request_param('boat_id');
        if (!empty($boatIdFromRequest)) {
            return $boatIdFromRequest;
        }

        // Try post meta (legacy support)
        global $post;
        if ($post) {
            $metaBoatId = get_post_meta($post->ID, '_mytrip_boat_id', true);
            if ($metaBoatId) {
                return $metaBoatId;
            }
        }

        return '';
    }

    /**
     * Fallback to API call if no stored data available
     */
    private function getNameFromAPI(string $boatId): string
    {
        try {
            // Check if credentials are available
            if (!function_exists('mytrip_user_credentials_check')) {
                return '';
            }

            $apiCredentials = mytrip_user_credentials_check();
            if (!$apiCredentials) {
                return '';
            }

            $api_credentials = json_decode($apiCredentials, true);
            if (!$api_credentials || !isset($api_credentials['auth'], $api_credentials['token'])) {
                return '';
            }

            $auth = $api_credentials["auth"];
            
            $headers = array(
                "Token: {$api_credentials['token']}",
                'Content-Type:application/json',
                "REQUEST-TYPE: SEARCH",
                "Authorization: $auth",
            );

            $body = array("boat_id" => $boatId);
            $request = json_encode($body);
            $url = 'https://reseller.voyageport.com/product/description';
            
            $result   = mytrip_http_request($url, 'POST', $request, $headers, 30);
            $response = $result['body'];
            $httpCode = $result['code'];

            if ($httpCode === 200 && $response) {
                $responseData = json_decode($response, true);
                if (isset($responseData['name'])) {
                    mytrip_log("BoatNameShortcode: Fetched name from API for boat {$boatId}");
                    return $responseData['name'];
                }
            }

            mytrip_log("BoatNameShortcode: API call failed for boat {$boatId}, HTTP code: {$httpCode}");
            return '';
        } catch (Exception $e) {
            mytrip_log("BoatNameShortcode: Error fetching name from API: " . $e->getMessage());
            return '';
        }
    }

    /**
     * Render error message
     */
    private function renderError(string $message): string
    {
        return '';
    }

}
