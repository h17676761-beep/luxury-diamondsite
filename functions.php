<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/* -------------------------------------------------------------------------
 * Secret-at-rest encryption for stored API credentials.
 *
 * Implemented as transparent WordPress option filters so every existing
 * get_option()/update_option() call keeps working unchanged:
 *   - on write: the value is encrypted (libsodium) before it hits the DB
 *   - on read : it is decrypted back to plaintext
 * Backward compatible: values without the "cpenc1:" marker (legacy plaintext,
 * or when libsodium is unavailable) are returned as-is, so nothing breaks
 * before the next save re-writes the value in encrypted form.
 * ---------------------------------------------------------------------- */
if ( ! function_exists( 'mytrip_secret_key' ) ) {
    function mytrip_secret_key() {
        // 32-byte key derived from the site auth constants defined in wp-config.php
        // (NOT stored in the DB) so a database dump alone cannot decrypt the secrets.
        // We read the AUTH_* constants directly rather than wp_salt(): this code runs
        // during plugin bootstrap, before wp-includes/pluggable.php (where wp_salt()
        // lives) is loaded, so wp_salt() is not yet callable here.
        $len = defined( 'SODIUM_CRYPTO_SECRETBOX_KEYBYTES' ) ? SODIUM_CRYPTO_SECRETBOX_KEYBYTES : 32;
        $material = '';
        foreach ( array( 'AUTH_KEY', 'AUTH_SALT', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY' ) as $const ) {
            if ( defined( $const ) && constant( $const ) ) {
                $material .= (string) constant( $const );
            }
        }
        if ( $material === '' ) {
            // Extremely unlikely on a real install; keeps behaviour deterministic.
            $material = 'cruisepress-static-fallback-key-material';
        }
        // DO NOT REBRAND THE TWO LITERALS ABOVE AND BELOW. They are on-disk format
        // constants, not branding: the domain separator feeds the key derivation, so
        // changing it makes every option already stored as "cpenc1:..." impossible to
        // decrypt — the site's API key and password would be silently lost.
        return substr( hash( 'sha256', 'cruisepress-secret|' . $material, true ), 0, $len );
    }
}

if ( ! function_exists( 'mytrip_encrypt_option' ) ) {
    function mytrip_encrypt_option( $value ) {
        if ( ! is_string( $value ) || $value === '' ) {
            return $value;
        }
        if ( strpos( $value, 'cpenc1:' ) === 0 ) {
            return $value; // already encrypted
        }
        if ( ! function_exists( 'sodium_crypto_secretbox' ) ) {
            return $value; // no libsodium -> store as-is (no regression vs. before)
        }
        $nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
        $cipher = sodium_crypto_secretbox( $value, $nonce, mytrip_secret_key() );
        return 'cpenc1:' . base64_encode( $nonce . $cipher );
    }
}

if ( ! function_exists( 'mytrip_decrypt_option' ) ) {
    function mytrip_decrypt_option( $value ) {
        if ( ! is_string( $value ) || strpos( $value, 'cpenc1:' ) !== 0 ) {
            return $value; // legacy plaintext / empty / non-string -> return unchanged
        }
        if ( ! function_exists( 'sodium_crypto_secretbox_open' ) ) {
            return $value;
        }
        $raw = base64_decode( substr( $value, 7 ), true );
        if ( $raw === false || strlen( $raw ) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
            return '';
        }
        $nonce  = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
        $cipher = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
        $plain  = sodium_crypto_secretbox_open( $cipher, $nonce, mytrip_secret_key() );
        return $plain === false ? '' : $plain;
    }
}

// Encrypt the stored reseller API password (and the one-time wizard password) at rest.
foreach ( array( 'mytrip_api_password', 'mytrip_wizard_last_password' ) as $mytrip_secret_option ) {
    add_filter( "pre_update_option_{$mytrip_secret_option}", 'mytrip_encrypt_option' );
    add_filter( "option_{$mytrip_secret_option}", 'mytrip_decrypt_option' );
}
unset( $mytrip_secret_option );

/* -------------------------------------------------------------------------
 * GalapagosGDS CDN photo URL helper (Phase 2b: Local Mode).
 *
 * GDS photo fields are relative paths on the galapagosgds.voyageport.com CDN,
 * and every render site used to hand-prepend that host itself. Local Mode
 * photos are already absolute WordPress media-library URLs and must NOT get
 * that prefix. This helper centralizes the decision so every call site
 * behaves the same: absolute URLs (http:// or https://) pass through
 * unchanged; anything else gets the CDN host prepended exactly as the old
 * inline concatenation did (verbatim, no slash normalization).
 * ---------------------------------------------------------------------- */
if ( ! function_exists( 'mytrip_photo_src' ) ) {
    function mytrip_photo_src( string $url, string $name = '' ): string {
        $full = $url . $name;
        if ( preg_match( '#^https?://#i', trim( $url ) ) ) {
            return $full;
        }
        return 'https://galapagosgds.voyageport.com' . $full;
    }
}

// Legacy meta box function - replaced by modern MetaBox class
// Keeping for reference but no longer used

// Legacy meta box functions - replaced by modern MetaBox class
// These functions are no longer used but kept for reference

// Settings page is now properly registered in Bootstrap.php
// No need for temporary fix anymore



// Legacy AJAX actions removed: MetaBox::loadToursAjax() owns this now.

// Legacy save action - replaced by modern MetaBox class
// add_action('save_post', 'mytrip_save_postdata');

/* -------------------------------------------------------------------------
 * Optional single-boat (or multi-boat) filter for the search form.
 *
 * The search form may submit a boat id OR a boat name (field names
 * mytrip_boat_id / mytrip_boats / mytrip_boat / mytrip_boat_name). When one is
 * present the search is restricted to that boat; when none is present the
 * search returns every boat exactly as before. Names are resolved to ids the
 * same way [mytrip-boat-next-departures] does (exact then case-insensitive
 * substring match against availability/get-boats).
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'mytrip_read_boat_search_input' ) ) {
    /**
     * Collect the raw boat filter from the request as a single CSV string.
     * Reads $_REQUEST so it works for both the GET search form and the POST
     * (AJAX / Formidable) handlers. Accepts several field names and array
     * values; returns '' when none set.
     */
    function mytrip_read_boat_search_input() {
        $parts = array();
        foreach ( array( 'mytrip_boat_id', 'mytrip_boats', 'mytrip_boat', 'mytrip_boat_name' ) as $field ) {
            $val = mytrip_request_param( $field, null );
            if ( null === $val ) {
                continue;
            }
            if ( is_array( $val ) ) {
                $val = implode( ',', array_map( 'sanitize_text_field', $val ) );
            } else {
                $val = sanitize_text_field( $val );
            }
            if ( $val !== '' ) {
                $parts[] = $val;
            }
        }
        return implode( ',', $parts );
    }
}

if ( ! function_exists( 'mytrip_get_all_boats_catalog' ) ) {
    /**
     * Fetch the full boat catalog (id + name) via the same repository the
     * next-departures shortcode uses. Returns [] on any failure.
     */
    function mytrip_get_all_boats_catalog() {
        if ( ! class_exists( '\MyTrip\CruisesStudio\Repositories\BoatRepository' ) ) {
            return array();
        }
        try {
            $client = new \MyTrip\CruisesStudio\Api\VoyagePortClient();
            $repo   = new \MyTrip\CruisesStudio\Repositories\BoatRepository( $client );
            return $repo->getAllBoats();
        } catch ( \Throwable $e ) {
            mytrip_log( 'MyTrip.AI search: getAllBoats failed — ' . $e->getMessage() );
            return array();
        }
    }
}

if ( ! function_exists( 'mytrip_map_boat_names_to_ids' ) ) {
    /**
     * Map boat names to their API ids. Exact match first (case-insensitive),
     * then substring fallback (e.g. "Endemic" matches "M/C Endemic"). Unknown
     * names are skipped and logged. Mirrors NextDeparturesShortcode.
     *
     * @param string[] $names
     * @return string[] resolved ids, de-duplicated
     */
    function mytrip_map_boat_names_to_ids( array $names ) {
        $names = array_filter( array_map(
            static function ( $n ) {
                return trim( sanitize_text_field( $n ) );
            },
            $names
        ) );
        if ( empty( $names ) ) {
            return array();
        }

        $boats = mytrip_get_all_boats_catalog();
        if ( empty( $boats ) ) {
            return array();
        }

        $exact   = array();
        $catalog = array();
        foreach ( $boats as $boat ) {
            if ( ! isset( $boat['id'], $boat['name'] ) ) {
                continue;
            }
            $key             = strtolower( trim( (string) $boat['name'] ) );
            $exact[ $key ]   = (string) $boat['id'];
            $catalog[]       = array( 'id' => (string) $boat['id'], 'lower' => $key );
        }

        $ids = array();
        foreach ( $names as $name ) {
            $key = strtolower( $name );
            if ( isset( $exact[ $key ] ) ) {
                $ids[] = $exact[ $key ];
                continue;
            }
            $matched = false;
            foreach ( $catalog as $entry ) {
                if ( $key !== '' && strpos( $entry['lower'], $key ) !== false ) {
                    $ids[]   = $entry['id'];
                    $matched = true;
                    break;
                }
            }
            if ( ! $matched ) {
                mytrip_log( 'MyTrip.AI search: unknown boat name "' . $name . '" — skipped' );
            }
        }
        return array_values( array_unique( $ids ) );
    }
}

if ( ! function_exists( 'mytrip_resolve_boat_search_params' ) ) {
    /**
     * Turn a raw boat filter (CSV of ids and/or names) into the API body
     * fragment to merge into an availability/search request.
     *
     * Returns:
     *   []                     when no boat was requested        -> search all
     *   ['boat_id' => id]      for a single boat                 -> one boat
     *   ['boats'   => 'a,b']   for multiple boats                -> those boats
     *
     * A non-empty filter that resolves to no known boat falls back to [] (all
     * boats) so a typo never yields an empty result page; the miss is logged.
     */
    function mytrip_resolve_boat_search_params( $raw ) {
        if ( ! is_string( $raw ) ) {
            $raw = '';
        }
        $tokens = array_filter(
            array_map( 'trim', explode( ',', $raw ) ),
            static function ( $v ) {
                return $v !== '';
            }
        );
        if ( empty( $tokens ) ) {
            return array();
        }

        $ids   = array();
        $names = array();
        foreach ( $tokens as $token ) {
            if ( ctype_digit( $token ) ) {
                $ids[] = $token;
            } else {
                $names[] = $token;
            }
        }

        if ( ! empty( $names ) ) {
            $ids = array_merge( $ids, mytrip_map_boat_names_to_ids( $names ) );
        }

        $ids = array_values( array_unique( array_filter(
            $ids,
            static function ( $v ) {
                return $v !== '';
            }
        ) ) );

        if ( empty( $ids ) ) {
            mytrip_log( 'MyTrip.AI search: boat filter "' . $raw . '" resolved to no known boat; searching all boats.' );
            return array();
        }

        if ( count( $ids ) === 1 ) {
            return array( 'boat_id' => $ids[0] );
        }
        return array( 'boats' => implode( ',', $ids ) );
    }
}

/**
 * Best-effort client IP for the request records shown in the admin.
 *
 * Proxy headers are attacker-supplied, so this value is evidence for a human reading a
 * booking request, never an access-control input.
 */
function mytrip_get_the_user_ip()
{
    if (! empty($_SERVER['HTTP_CLIENT_IP'])) {
        // check ip from share internet
        $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
    } elseif (! empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // to check ip is pass from proxy
        $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
    } else {
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
    }
    // Renamed from the unprefixed 'wpb_get_ip' this function was copied in with: that
    // name comes from a widely-published tutorial, so any other plugin carrying the same
    // snippet would have been filtering ours and vice versa.
    return apply_filters('mytrip_get_the_user_ip', $ip);
}



/* -------------------------------------------------------------------------
 * noindex for the parameterized cruise-details page.
 *
 * The Search results and Next-Departures "Select" buttons link to the boat
 * details page with booking query parameters (boat_id, tour_id, dates, …).
 * Google Search Console was indexing every parameter permutation and flooding
 * the client's coverage report. We emit `noindex` ONLY on those parameterized
 * variants; the clean details-page URL (no params) stays indexable.
 * ---------------------------------------------------------------------- */
if ( ! function_exists( 'mytrip_boat_details_is_parameterized' ) ) {
    function mytrip_boat_details_is_parameterized() {
        $page_id = (int) get_option( 'mytrip_boat_details_page_id' );
        if ( $page_id <= 0 || ! is_page( $page_id ) ) {
            return false;
        }
        foreach ( array( 'boat_id', 'tour_id', 'departure_date', 'arrival_date', 'min_price', 'from_table' ) as $param ) {
            if ( '' !== mytrip_query_param( $param ) ) {
                return true;
            }
        }
        return false;
    }
}

// Preferred path (WP 5.7+): integrates with core/Yoast robots output, no duplicate tag.
add_filter( 'wp_robots', function ( $robots ) {
    if ( mytrip_boat_details_is_parameterized() ) {
        $robots['noindex'] = true;
        $robots['follow']  = true;
    }
    return $robots;
} );

// Yoast SEO takes over the robots meta and overrides the core wp_robots array,
// so we must also force noindex through Yoast's own filters or it wins.
// Modern Yoast (>= 14.1): associative array, e.g. ['index' => 'index', ...].
add_filter( 'wpseo_robots_array', function ( $robots ) {
    if ( is_array( $robots ) && mytrip_boat_details_is_parameterized() ) {
        $robots['index'] = 'noindex';
    }
    return $robots;
}, 99 );

// Legacy Yoast (< 14.1): comma-separated string, e.g. "index, follow".
add_filter( 'wpseo_robots', function ( $robots ) {
    if ( ! is_string( $robots ) || ! mytrip_boat_details_is_parameterized() ) {
        return $robots;
    }
    if ( stripos( $robots, 'index' ) !== false ) {
        return preg_replace( '/\bindex\b/i', 'noindex', $robots );
    }
    return $robots === '' ? 'noindex' : 'noindex, ' . $robots;
}, 99 );

// Fallback for themes/WP that never call wp_robots() and have no Yoast: print the
// tag directly, but skip it when the core wp_robots hook is wired (or Yoast is
// present) so we never emit a duplicate robots tag.
add_action( 'wp_head', function () {
    if ( has_filter( 'wp_head', 'wp_robots' ) || defined( 'WPSEO_VERSION' ) ) {
        return;
    }
    if ( mytrip_boat_details_is_parameterized() ) {
        echo '<meta name="robots" content="noindex,follow" />' . "\n";
    }
}, 1 );