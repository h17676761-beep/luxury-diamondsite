<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * Decides which requests are allowed to open a PHP session (phase D3).
 *
 * The WordPress.org objection is specific: a session started on every front-end
 * page load makes every visitor look unique to Nginx, Varnish and the managed
 * hosts' page caches, so the page can never be served from cache. Plugins that
 * do it get disallowed on those platforms.
 *
 * The fix is not to remove state, it is to notice that the browsing pages never
 * needed per-visitor state in the first place. Search results, vessel pages and
 * itineraries are driven entirely by the URL — the results page links carry
 * boat_id, tour_id, the dates and the cabin configuration — and the data behind
 * them is vendor content, which D2 moved into transients. Only the booking
 * funnel genuinely needs to remember something between requests.
 *
 * So: sessions are refused by default on the front end and allowed only where
 * the funnel actually runs. Refusing is always safe — SessionStore falls back to
 * a request-scoped store, so a write followed by a read in the same request
 * still works, and anything expecting cross-request state degrades to its API
 * path rather than breaking.
 */
final class SessionPolicy
{
    /**
     * Request parameters that mark a request as part of the booking funnel
     * rather than plain browsing.
     */
    private const FUNNEL_MARKERS = [
        'add-to-cart',
        'mytrip_form_id',
        'cabins',
        'requested_cabins',
        'booking_type',
    ];

    public function register(): void
    {
        add_filter('mytrip_session_should_start', [$this, 'shouldStart'], 10, 1);
    }

    /**
     * @param bool $allowed Incoming decision.
     */
    public function shouldStart($allowed): bool
    {
        if (!$allowed) {
            return false;
        }

        // Admin screens and the plugin's AJAX endpoints are never page-cached, and
        // the funnel's handlers run there.
        if (is_admin() || wp_doing_ajax()) {
            return true;
        }

        // Anything that is not a plain GET is a submission, not browsing.
        $method = isset($_SERVER['REQUEST_METHOD'])
            ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])))
            : 'GET';
        if ($method !== 'GET') {
            return true;
        }

        // A logged-in visitor is already uncacheable, so a session costs nothing.
        //
        // This runs during plugin load — legacy includes ask for a session at file
        // scope — which is before pluggable.php exists, so is_user_logged_in() is
        // not callable yet. Detect the auth cookie directly, and only use the
        // function when it is genuinely available.
        if (function_exists('is_user_logged_in')) {
            if (is_user_logged_in()) {
                return true;
            }
        } elseif (self::hasLoggedInCookie()) {
            return true;
        }

        // WooCommerce's own cart and checkout are uncacheable by definition, but
        // the conditional tags need the main query, so they are only meaningful
        // once WordPress has parsed the request.
        if (did_action('wp') && function_exists('is_cart') && function_exists('is_checkout')) {
            if (is_cart() || is_checkout()) {
                return true;
            }
        }

        // A visitor with something in the WooCommerce cart is mid-funnel.
        foreach (array_keys($_COOKIE) as $cookieName) {
            if (strpos((string) $cookieName, 'woocommerce_items_in_cart') === 0) {
                return true;
            }
        }

        foreach (self::FUNNEL_MARKERS as $marker) {
            if (null !== mytrip_request_param($marker, null)) {
                return true;
            }
        }

        // Plain front-end browsing: stay session-free so the page can be cached.
        return false;
    }

    /**
     * Whether the request carries a WordPress logged-in auth cookie.
     *
     * Cookie-name only; the value is never read or trusted. A forged cookie name
     * would at worst grant a session, which is the pre-existing behaviour, so
     * this cannot be used to gain anything.
     */
    private static function hasLoggedInCookie(): bool
    {
        foreach (array_keys($_COOKIE) as $cookieName) {
            if (strpos((string) $cookieName, 'wordpress_logged_in_') === 0) {
                return true;
            }
        }

        return false;
    }
}
