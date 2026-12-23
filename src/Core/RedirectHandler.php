<?php
// phpcs:disable WordPressVIPMinimum.Performance.WPQueryParams -- post exclusion is required here.
// phpcs:disable WordPress.DB.SlowDBQuery -- meta query is required by this feature.

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * Handles 301 redirects for deleted cruise posts
 */
final class RedirectHandler
{
    public function register(): void
    {
        add_action('template_redirect', [$this, 'handleDeletedCruiseRedirects'], 1);
    }

    public function handleDeletedCruiseRedirects(): void
    {
        // Only handle 404 errors
        if (!is_404()) {
            return;
        }

        $requestUri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
        if (empty($requestUri)) {
            return;
        }

        // Get current URL
        $currentUrl = home_url($requestUri);
        
        // Get deleted cruises with redirect mappings
        $deletedCruises = get_option('mytrip_deleted_cruises', []);
        
        if (empty($deletedCruises)) {
            return;
        }

        // Find matching deleted cruise by URL
        foreach ($deletedCruises as $cruise) {
            $oldUrl = $cruise['old_url'] ?? '';
            $redirectUrl = $cruise['redirect_url'] ?? '';
            
            if (empty($oldUrl) || empty($redirectUrl)) {
                continue;
            }

            // Normalize URLs for comparison
            $oldUrlPath = wp_parse_url($oldUrl, PHP_URL_PATH);
            $currentUrlPath = wp_parse_url($currentUrl, PHP_URL_PATH);
            
            // Match by path
            if ($oldUrlPath === $currentUrlPath) {
                // Perform 301 redirect (safe: restricts to allowed hosts)
                wp_safe_redirect($redirectUrl, 301);
                exit;
            }
        }
    }

    /**
     * Rebuild redirect mappings for existing deleted cruises
     * This is useful when redirects need to be recalculated
     */
    public function rebuildRedirectMappings(): array
    {
        $deletedCruises = get_option('mytrip_deleted_cruises', []);
        
        if (empty($deletedCruises)) {
            return ['updated' => 0, 'message' => 'No deleted cruises found.'];
        }

        $updated = 0;
        $postType = get_option('mytrip_auto_cruise_post_type', '');
        
        if (empty($postType)) {
            return ['updated' => 0, 'message' => 'Post type not configured.'];
        }

        foreach ($deletedCruises as &$cruise) {
            // Skip if already has redirect URL
            if (!empty($cruise['redirect_url'])) {
                continue;
            }

            $cruiseName = $cruise['cruise_name'] ?? '';
            $shipName = $cruise['ship_name'] ?? '';
            $shipId = $cruise['ship_id'] ?? '';
            $postId = $cruise['post_id'] ?? 0;

            // Find redirect target
            $redirectUrl = $this->findRedirectTarget($cruiseName, $shipName, $shipId, $postType, $postId);
            
            if (!empty($redirectUrl)) {
                $cruise['redirect_url'] = $redirectUrl;
                $updated++;
            }
        }

        if ($updated > 0) {
            update_option('mytrip_deleted_cruises', $deletedCruises);
        }

        return [
            'updated' => $updated,
            'message' => sprintf(
                /* translators: %d: number of redirect mappings updated */
                _n(
                    '%d redirect mapping updated.',
                    '%d redirect mappings updated.',
                    $updated,
                    'mytrip-cruise-booking-engine'
                ),
                $updated
            )
        ];
    }

    /**
     * Find redirect target for a deleted cruise
     * Priority: 1) Same name different date, 2) Same ship, 3) Home page
     */
    private function findRedirectTarget(string $cruiseName, string $shipName, string $shipId, string $postType, int $excludePostId): string
    {
        // Try to find cruise with same name (different date/ref)
        if (!empty($cruiseName)) {
            $sameName = get_posts([
                'post_type' => $postType,
                'posts_per_page' => 1,
                'post_status' => 'publish',
                'exclude' => [$excludePostId],
                'meta_query' => [
                    [
                        'key' => '_mytrip_widgety_cruise_name',
                        'value' => $cruiseName,
                        'compare' => '='
                    ]
                ]
            ]);
            
            if (!empty($sameName)) {
                return get_permalink($sameName[0]->ID);
            }
        }
        
        // Try to find cruise with same ship
        if (!empty($shipId)) {
            $sameShip = get_posts([
                'post_type' => $postType,
                'posts_per_page' => 1,
                'post_status' => 'publish',
                'exclude' => [$excludePostId],
                'meta_query' => [
                    [
                        'key' => '_mytrip_widgety_ship_id',
                        'value' => $shipId,
                        'compare' => '='
                    ]
                ]
            ]);
            
            if (!empty($sameShip)) {
                return get_permalink($sameShip[0]->ID);
            }
        }
        
        // Fallback to home page
        return home_url('/');
    }
}
