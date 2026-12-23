<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Frontend;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

use MyTrip\CruisesStudio\Core\BoatDataManager;
use MyTrip\CruisesStudio\DataSource\SourceId;

/**
 * Boat Capacity Shortcode Handler
 * Displays boat capacity using stored session/cookie data
 */
class BoatCapacityShortcode
{
    /**
     * Register the shortcode
     */
    public function register(): void
    {
        add_shortcode('mytrip_boat_capacity', [$this, 'render']);
        add_shortcode('gbe_boat_capacity', [$this, 'render']); // Legacy alias
        add_shortcode('mytrip-boat-capacity', [$this, 'render']);
        add_shortcode('gbe-boat-capacity', [$this, 'render']); // Legacy alias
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
     * Render the boat capacity shortcode
     */
    public function render(array $atts = []): string
    {
        $atts = shortcode_atts([
            'boat_id' => '',
            'fallback_api' => true,
        ], $atts);

        $boatId = $this->getBoatId($atts['boat_id']);

        if (!$boatId) {
            return '';
        }

        $capacity = $this->getCapacity($boatId, filter_var($atts['fallback_api'], FILTER_VALIDATE_BOOLEAN));

        if (empty($capacity)) {
            return '';
        }

        return '<span class="mytrip-boat-capacity">' . esc_html((string) $capacity) . '</span>';
    }

    /**
     * Get capacity from multiple sources in priority order
     */
    private function getCapacity(string $boatId, bool $fallbackApi): string
    {
        // 1. Check WordPress transient cache (set by BoatRepository API calls)
        $cached = get_transient("mytrip_boat_capacity_{$boatId}");
        if ($cached !== false && $cached !== '') {
            return (string) $cached;
        }

        // 2. Check session (set by legacy CapacityShortcode)
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['boat_capacity'])) {
            return sanitize_text_field( (string) $_SESSION['boat_capacity'] );
        }

        // 3. Check BoatDataManager stored data
        global $post;
        $boatData = BoatDataManager::getBoatDataWithMetaBoxFallback($boatId, $post ? $post->ID : null);
        if ($boatData) {
            $capacity = $boatData['capacity'] ?? $boatData['max_capacity'] ?? '';
            if (!empty($capacity)) {
                return (string) $capacity;
            }
        }

        // 4. Fallback to API
        if ($fallbackApi) {
            return $this->getCapacityFromAPI($boatId);
        }

        return '';
    }

    /**
     * Fetch capacity from VoyagePort API
     */
    private function getCapacityFromAPI(string $boatId): string
    {
        try {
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

            $headers = [
                "Token: {$api_credentials['token']}",
                'Content-Type:application/json',
                "REQUEST-TYPE: SEARCH",
                "Authorization: {$api_credentials['auth']}",
            ];

            // Strip any `gds:` source prefix down to the raw numeric id the
            // reseller API expects (bare ids round-trip unchanged). A
            // `local:` id is left untouched here — this endpoint has no
            // local-mode data source of its own (a pre-existing gap, not
            // introduced by this normalization).
            $rawBoatId = SourceId::sourceOf($boatId) === 'local' ? $boatId : SourceId::rawOf($boatId);
            $result   = mytrip_http_request('https://reseller.voyageport.com/product/capacity', 'POST', json_encode(['boat_id' => $rawBoatId]), $headers, 30);
            $response = $result['body'];
            $httpCode = $result['code'];

            if ($httpCode === 200 && $response) {
                $data = json_decode($response, true);
                $capacity = '';
                if (isset($data['success']) && $data['success']) {
                    $capacity = (string) ($data['data']['capacity'] ?? '');
                } elseif (isset($data['capacity'])) {
                    $capacity = (string) $data['capacity'];
                }

                if (!empty($capacity)) {
                    set_transient("mytrip_boat_capacity_{$boatId}", $capacity, 12 * HOUR_IN_SECONDS);
                }

                return $capacity;
            }
        } catch (\Exception $e) {
            // Silently fail
        }

        return '';
    }

    /**
     * Get boat ID from various sources
     */
    private function getBoatId(string $providedId): string
    {
        if (!empty($providedId)) {
            return $providedId;
        }

        $boatIdFromQuery = mytrip_query_param('boat_id');
        if (!empty($boatIdFromQuery)) {
            return $boatIdFromQuery;
        }

        $boatIdFromRequest = mytrip_request_param('boat_id');
        if (!empty($boatIdFromRequest)) {
            return $boatIdFromRequest;
        }

        global $post;
        if ($post) {
            $metaBoatId = get_post_meta($post->ID, '_mytrip_boat_id', true);
            if ($metaBoatId) {
                return $metaBoatId;
            }
        }

        return '';
    }
}
