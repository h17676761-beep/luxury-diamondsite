<?php
/*
 Plugin Name: MyTrip.AI Cruise Booking Engine
 Plugin URI: https://mytrip.ai/cruise-booking-engine/
 Description: Cruise booking engine for WordPress — sell your own cruises standalone, or connect the Galapagos GDS. Real-time availability, search, vessel pages, cabin selection, and reservation forms.
 Version: 1.1.0
 Author: MyTrip.AI
 Author URI: https://mytrip.ai/
 License: GPLv2 or later
 License URI: https://www.gnu.org/licenses/gpl-2.0.html
 Text Domain: mytrip-cruise-booking-engine
 Domain Path: /languages
 Requires at least: 6.2
 Tested up to: 7.1
 Requires PHP: 8.1
 */

declare(strict_types=1);

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Prevent multiple loading
if (!defined('MYTRIP_LOADED')) {
    define('MYTRIP_LOADED', true);
} else {
    return;
}
// Define canonical plugin constants
if (!defined('MYTRIP_PLUGIN_FILE'))    define('MYTRIP_PLUGIN_FILE', __FILE__);
if (!defined('MYTRIP_PLUGIN_DIR'))     define('MYTRIP_PLUGIN_DIR', plugin_dir_path(MYTRIP_PLUGIN_FILE));
if (!defined('MYTRIP_PLUGIN_URL'))     define('MYTRIP_PLUGIN_URL', plugin_dir_url(MYTRIP_PLUGIN_FILE));
if (!defined('MYTRIP_PLUGIN_BASENAME'))define('MYTRIP_PLUGIN_BASENAME', plugin_basename(MYTRIP_PLUGIN_FILE));

// Agency provisioning API (used by Install Wizard). Override in wp-config.php.
if (!defined('MYTRIP_API_BASE_URL'))    define('MYTRIP_API_BASE_URL', 'https://reseller.voyageport.com');

// Keep in sync with the Version: header above and with readme.txt's Stable tag.
if (!defined('MYTRIP_VERSION')) define('MYTRIP_VERSION', '1.1.0');

/**
 * Absolute filesystem path of the plugin directory (the name says url for historical
 * reasons; it has always returned a path).
 */
if (!function_exists('mytrip_get_plugin_url')) {
    function mytrip_get_plugin_url(): string
    {
        return plugin_dir_path(__FILE__);
    }
}


// Load Composer autoloader
require __DIR__ . '/vendor/autoload.php';

if (!function_exists('mytrip_log')) {
    /**
     * Gated debug logger. Writes to the PHP error log only when WP_DEBUG is enabled,
     * so production installs stay quiet. Accepts the same arguments as error_log().
     *
     * @param mixed ...$args Arguments forwarded to error_log().
     * @return void
     */
    function mytrip_log(...$args)
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(...$args); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- gated debug logger, only runs under WP_DEBUG.
        }
    }
}

if (!function_exists('mytrip_session_allowed_html')) {
    /**
     * Allowlist used when sanitizing session-cached API content.
     *
     * This is wp_kses_post()'s list plus the media and embed markup the cruise
     * vendors actually return: map embeds arrive as <iframe>, gallery images
     * carry srcset/sizes, and some deck plans are inline SVG. wp_kses_post()
     * alone drops all three, which would silently blank out itinerary maps and
     * degrade retina images. Scripts, event handlers and unsafe URI protocols
     * are still stripped, which is the property that matters.
     *
     * @return array<string,array<string,bool>>
     */
    function mytrip_session_allowed_html()
    {
        static $allowed = null;

        if ($allowed !== null) {
            return $allowed;
        }

        $allowed = wp_kses_allowed_html('post');

        $allowed['iframe'] = array(
            'src' => true, 'width' => true, 'height' => true, 'frameborder' => true,
            'allowfullscreen' => true, 'allow' => true, 'loading' => true,
            'style' => true, 'class' => true, 'title' => true, 'referrerpolicy' => true,
        );

        $allowed['img'] = array_merge(
            isset($allowed['img']) ? $allowed['img'] : array(),
            array('srcset' => true, 'sizes' => true, 'loading' => true, 'decoding' => true)
        );

        $allowed['svg']  = array(
            'viewbox' => true, 'xmlns' => true, 'width' => true, 'height' => true,
            'fill' => true, 'class' => true, 'aria-hidden' => true, 'role' => true,
        );
        $allowed['path'] = array('d' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true);
        $allowed['g']    = array('fill' => true, 'transform' => true);

        return $allowed;
    }
}

if (!function_exists('mytrip_query_param')) {
    /**
     * Read a query parameter for display: unslashed, sanitized, never trusted.
     *
     * Public pages are addressed by their query string — a search result set, a vessel,
     * an itinerary — so rendering them means reading $_GET. That is a read, not a state
     * change: every write in this plugin goes through a handler that verifies a nonce.
     *
     * The point of this seam is that the claim above is made ONCE, here, where it can be
     * checked, instead of once per call site in a file-level phpcs:disable that also
     * hides anything else the file may be doing with the request.
     *
     * @param string $key     Parameter name.
     * @param mixed  $default Returned when the parameter is absent.
     * @return mixed Sanitized string, or a recursively sanitized array, or $default.
     */
    function mytrip_query_param($key, $default = '')
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only rendering input; see the docblock above.
        if (!isset($_GET[$key])) {
            return $default;
        }
        // Sanitized in the same statement as the read, so the escaping is visible to a
        // scanner instead of happening one line later where it cannot follow it.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only rendering input; see the docblock above.
        return is_array($_GET[$key])
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only rendering input; see the docblock above.
            ? map_deep(wp_unslash($_GET[$key]), 'sanitize_text_field')
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only rendering input; see the docblock above.
            : sanitize_text_field(wp_unslash($_GET[$key]));
    }
}

if (!function_exists('mytrip_request_param')) {
    /**
     * Same as mytrip_query_param(), for the pages that accept their parameters by either
     * method — the search results page is reachable from a GET link and from a POST form.
     *
     * @param string $key     Parameter name.
     * @param mixed  $default Returned when the parameter is absent.
     * @return mixed Sanitized string, or a recursively sanitized array, or $default.
     */
    function mytrip_request_param($key, $default = '')
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only rendering input; see mytrip_query_param().
        if (!isset($_REQUEST[$key])) {
            return $default;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only rendering input; see mytrip_query_param().
        return is_array($_REQUEST[$key])
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only rendering input; see mytrip_query_param().
            ? map_deep(wp_unslash($_REQUEST[$key]), 'sanitize_text_field')
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only rendering input; see mytrip_query_param().
            : sanitize_text_field(wp_unslash($_REQUEST[$key]));
    }
}

if (!function_exists('mytrip_admin_form_allowed_html')) {
    /**
     * Allowlist for admin screens that echo form markup built by a helper method.
     *
     * `wp_kses_post()` is not usable here: its post allowlist drops <select> and
     * <option> entirely and strips attributes like maxlength, so an admin form run
     * through it comes out broken — verified, not assumed.
     *
     * Using this instead of a phpcs:ignore means the escaping is enforced at runtime
     * rather than asserted in a comment. Helpers still escape each value as they build
     * the markup; this is the second line.
     *
     * @return array<string,array<string,bool>>
     */
    function mytrip_admin_form_allowed_html()
    {
        static $allowed = null;

        if ($allowed !== null) {
            return $allowed;
        }

        $allowed = wp_kses_allowed_html('post');

        $common = array(
            'id' => true, 'class' => true, 'name' => true, 'style' => true,
            'title' => true, 'hidden' => true, 'aria-label' => true,
            'aria-hidden' => true, 'aria-describedby' => true, 'role' => true,
            'data-*' => true,
        );

        $allowed['input'] = array_merge($common, array(
            'type' => true, 'value' => true, 'placeholder' => true, 'min' => true,
            'max' => true, 'step' => true, 'maxlength' => true, 'minlength' => true,
            'pattern' => true, 'required' => true, 'readonly' => true,
            'disabled' => true, 'checked' => true, 'autocomplete' => true,
            'size' => true, 'list' => true,
        ));
        $allowed['select'] = array_merge($common, array(
            'multiple' => true, 'required' => true, 'disabled' => true, 'size' => true,
        ));
        $allowed['option'] = array_merge($common, array(
            'value' => true, 'selected' => true, 'disabled' => true, 'label' => true,
        ));
        $allowed['optgroup'] = array_merge($common, array('label' => true, 'disabled' => true));
        $allowed['textarea'] = array_merge($common, array(
            'rows' => true, 'cols' => true, 'placeholder' => true, 'required' => true,
            'readonly' => true, 'disabled' => true, 'maxlength' => true, 'wrap' => true,
        ));
        $allowed['button'] = array_merge($common, array(
            'type' => true, 'value' => true, 'disabled' => true,
        ));
        $allowed['label'] = array_merge($common, array('for' => true));
        $allowed['fieldset'] = $common;
        $allowed['legend'] = $common;

        return $allowed;
    }
}

if (!function_exists('mytrip_sanitize_session_data')) {
    /**
     * Recursively sanitize a value read out of $_SESSION.
     *
     * Session payloads hold decoded API responses (search results, boat and
     * cabin records), so they mix strings with ints, floats, bools and nulls.
     * Non-strings are returned untouched so numeric prices and capacities keep
     * their type. Strings run through wp_kses() against the allowlist above,
     * which removes scripts, event handlers and dangerous protocols while
     * leaving the vendor's descriptive markup, map embeds and images intact.
     * Strings containing no markup characters take a fast path, which keeps
     * large result sets cheap to sanitize.
     *
     * Note: wp_kses() normalises a bare "&" to "&amp;". Every consumer of these
     * values echoes them into HTML, where the two render identically.
     *
     * @param mixed $value Raw session value.
     * @return mixed Sanitized value of the same shape.
     */
    function mytrip_sanitize_session_data($value)
    {
        if (is_array($value)) {
            $clean = array();
            foreach ($value as $key => $item) {
                $clean[is_string($key) ? sanitize_text_field($key) : $key] = mytrip_sanitize_session_data($item);
            }
            return $clean;
        }

        if (is_string($value)) {
            if (strpos($value, '<') === false && strpos($value, '&') === false) {
                return $value;
            }
            return wp_kses($value, mytrip_session_allowed_html());
        }

        return $value;
    }
}

if (!function_exists('mytrip_session_get')) {
    /**
     * Read a sanitized value from $_SESSION, or $default when it is not set.
     *
     * @param string $key     Session key.
     * @param mixed  $default Returned when the key is absent.
     * @return mixed
     */
    function mytrip_session_get($key, $default = null)
    {
        // Kept as the procedural entry point the legacy files already call, but the
        // logic lives in SessionStore so there is exactly one path to session data.
        if (class_exists('MyTrip\\CruisesStudio\\Core\\SessionStore')) {
            return \MyTrip\CruisesStudio\Core\SessionStore::get((string) $key, $default);
        }

        if (!isset($_SESSION[$key])) {
            return $default;
        }

        return mytrip_sanitize_session_data($_SESSION[$key]); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by the call itself.
    }
}

if (!function_exists('mytrip_normalize_headers')) {
    /**
     * Convert cURL-style header lines ("Key: Value") to the associative array
     * the WordPress HTTP API expects. Already-associative entries pass through.
     *
     * @param array $headers cURL-style and/or associative headers.
     * @return array<string,string>
     */
    function mytrip_normalize_headers(array $headers)
    {
        $normalized = array();
        foreach ($headers as $key => $value) {
            if (is_int($key) && is_string($value) && strpos($value, ':') !== false) {
                $parts = explode(':', $value, 2);
                $normalized[trim($parts[0])] = trim($parts[1]);
            } elseif (is_string($key)) {
                $normalized[$key] = $value;
            }
        }
        return $normalized;
    }
}

if (!function_exists('mytrip_http_request')) {
    /**
     * Drop-in replacement for the plugin's legacy raw-cURL blocks, built on the
     * WordPress HTTP API (wp_remote_*) so no raw cURL ships. Preserves each call
     * site's own URL, body and headers for byte-for-byte behavioral parity.
     *
     * @param string            $url     Request URL.
     * @param string            $method  HTTP method (POST, GET, ...).
     * @param string|array|null $body    Request body (CURLOPT_POSTFIELDS equivalent).
     * @param array             $headers cURL-style or associative headers.
     * @param int               $timeout Timeout in seconds.
     * @return array{body:string,code:int,error:string}
     */
    function mytrip_http_request($url, $method = 'POST', $body = null, array $headers = array(), $timeout = 30)
    {
        $args = array(
            'method'    => strtoupper((string) $method),
            'timeout'   => (int) $timeout,
            'sslverify' => true,
            'headers'   => mytrip_normalize_headers($headers),
        );

        if ($body !== null && $body !== '') {
            $args['body'] = $body;
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return array('body' => '', 'code' => 0, 'error' => $response->get_error_message());
        }

        return array(
            'body'  => (string) wp_remote_retrieve_body($response),
            'code'  => (int) wp_remote_retrieve_response_code($response),
            'error' => '',
        );
    }
}

if (!function_exists('mytrip_collect_passenger_documents')) {
    /**
     * Whether the reservation form collects passport number, passport country and
     * date of birth for each passenger.
     *
     * This is a property of the operator, not of any subscription: some cruise
     * operators require passenger documents to confirm a booking and some do not.
     * The site owner decides, under MyTrip.AI → Settings → Form Field Requirements.
     *
     * Defaults to OFF so a fresh install transmits no passport or date-of-birth data,
     * which is what the External Services disclosure in readme.txt promises.
     *
     * @return bool
     */
    function mytrip_collect_passenger_documents()
    {
        $enabled = (bool) get_option('mytrip_collect_passenger_documents', false);

        return (bool) apply_filters('mytrip_collect_passenger_documents', $enabled);
    }
}

// Plugin activation hook
register_activation_hook(__FILE__, function() {
    // Set default settings on first activation
    $defaults = [
        // Email settings - use API user email if available, fallback to admin email
        'mytrip_inquire_email_to' => get_option('mytrip_api_user_email') ?: get_option('admin_email'),
        'mytrip_reserve_email_to' => get_option('mytrip_api_user_email') ?: get_option('admin_email'),
        'mytrip_inquire_email_reply_to' => get_option('mytrip_api_user_email') ?: get_option('admin_email'),
        'mytrip_reserve_email_reply_to' => get_option('mytrip_api_user_email') ?: get_option('admin_email'),

        // Form settings
        'mytrip_email_required' => true,
        'mytrip_first_name_required' => true,
        'mytrip_last_name_required' => true,
        'mytrip_agency_name_required' => false,
        'mytrip_nationality_required' => true,
        'mytrip_phone_required' => true,
        'mytrip_address_required' => false,
        'mytrip_guests_section_expanded' => false,

        // Button labels
        'mytrip_reserve_button_label' => 'Reserve Now!',
        'mytrip_inquire_button_label' => 'Inquire Now!',
        'mytrip_select_button_label' => 'Select',
        'mytrip_search_results_layout' => 'default',
        'mytrip_send_inquire_button_label' => 'Send Inquire',
        'mytrip_submit_reserve_button_label' => 'Reserve',

        // Color settings
        'mytrip_boat_background' => '#ffffff',
        'mytrip_boat_border' => '#e0e0e0',
        'mytrip_boat_title_background' => '#f8f9fa',
        'mytrip_boat_title_color' => '#333333',
        'mytrip_boat_text_color' => '#666666',
        'mytrip_boat_price_color' => '#2c5aa0',
        'mytrip_cabin_background' => '#ffffff',
        'mytrip_cabin_border' => '#ddd',
        'mytrip_cabin_title_background' => '#f0f0f0',
        'mytrip_cabin_title_color' => '#333',
        'mytrip_cabin_text_color' => '#666',
        'mytrip_cabin_price_color' => '#e74c3c',

        // Email templates
        'mytrip_inquire_email_template' => '<h2>Thank you for your inquiry!</h2>
<p>Dear {{customer_name}},</p>
<p>Thank you for your interest in our cruise aboard the <strong>{{boat_name}}</strong>.</p>
<p><strong>Your inquiry details:</strong></p>
<ul>
<li>Departure Date: {{departure_date}}</li>
<li>Arrival Date: {{arrival_date}}</li>
<li>Selected Cabins: {{selected_cabins}}</li>
<li>Total Guests: {{total_guests}}</li>
</ul>
<p>We have received your inquiry on {{inquiry_date}} and our team will contact you within 24 hours with detailed information and availability.</p>
<p>If you have any immediate questions, please don\'t hesitate to contact us.</p>
<p>Best regards,<br>The MyTrip Cruises Team</p>',

        'mytrip_reserve_email_template' => '<h2>Reservation Confirmation</h2>
<p>Dear {{customer_name}},</p>
<p>Thank you for your reservation request for the <strong>{{boat_name}}</strong>!</p>
<p><strong>Reservation details:</strong></p>
<ul>
<li>Departure Date: {{departure_date}}</li>
<li>Arrival Date: {{arrival_date}}</li>
<li>Selected Cabins: {{selected_cabins}}</li>
<li>Total Guests: {{total_guests}}</li>
</ul>
<p><strong>Guest Information:</strong></p>
{{guest_details}}
<p>Your reservation request has been received on {{inquiry_date}}. Our reservations team will process your request and contact you within 24 hours to confirm availability and provide payment instructions.</p>
<p>We look forward to welcoming you aboard!</p>
<p>Best regards,<br>The MyTrip Cruises Team</p>'
    ];

    foreach ($defaults as $option => $value) {
        if (get_option($option) === false) {
            add_option($option, $value);
        }
    }
});

// Initialize the plugin
\MyTrip\CruisesStudio\Core\Bootstrap::getInstance()->init();
