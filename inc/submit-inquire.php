<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

use MyTrip\CruisesStudio\Api\VoyagePortClient;

add_action("wp_ajax_mytrip_submit_inquire", "mytrip_submit_inquire");
add_action("wp_ajax_nopriv_mytrip_submit_inquire", "mytrip_submit_inquire");

function mytrip_submit_inquire() {
    if (!defined('DOING_AJAX') || !DOING_AJAX) {
        wp_die('Not an AJAX request');
    }

    // The nonce is verified before anything reads or logs the payload. It used to be
    // checked further down, after the whole of $_POST had already been written to the
    // debug log — which is passenger data (names, emails, and passport details when the
    // site collects them) landing in a log file on an unauthenticated request.
    if (!wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'mytrip_inquire_nonce')) {
        mytrip_log('MyTrip Inquire: Nonce validation failed');
        wp_send_json_error(['message' => 'Security check failed']);
        return;
    }

    if (empty($_POST['action']) || sanitize_key( wp_unslash( $_POST['action'] ) ) !== 'mytrip_submit_inquire') {
        mytrip_log('MyTrip Inquire: Wrong action or no action');
        wp_send_json_error(['message' => 'Invalid action']);
        return;
    }

    mytrip_log('MyTrip Inquire: nonce and action verified');

    try {

        // Sanitize and validate input data
        $form_data = mytrip_sanitize_inquire_form_data($_POST);
        
        if (empty($form_data['email']) || !is_email($form_data['email'])) {
            wp_send_json_error(['message' => 'Valid email address is required']);
            return;
        }

        // No GDS configured (local mode): the reseller booking API is not
        // available, so capture the lead in WordPress and send the emails with
        // wp_mail() instead of calling booking/save-inquire (which would fail
        // with "Invalid or missing API credentials").
        if (!(new \MyTrip\CruisesStudio\DataSource\DataSourceConfig())->isEnabled('gds')) {
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\RequestsPage')) {
                \MyTrip\CruisesStudio\Admin\RequestsPage::store('inquire', $form_data, 'local', ['local' => true]);
            }

            $mail_ok = mytrip_send_inquire_confirmation_email($form_data);
            mytrip_log('MyTrip Inquire (local mode): lead stored; wp_mail ' . ($mail_ok ? 'sent' : 'not sent — check the site email configuration'));

            // The lead is safely stored even when mail delivery is not set up,
            // so the visitor always gets a success response (the agency sees the
            // lead under Inquiries & Reservations).
            wp_send_json_success([
                'message'      => 'Inquiry submitted successfully!',
                'local'        => true,
                'mail_sent'    => (bool) $mail_ok,
                'redirect_url' => mytrip_get_thank_you_page_url(),
            ]);
            return;
        }

        // Initialize API client
        $api_client = new VoyagePortClient();
        
        // Get email settings for API submission
        $email_to = get_option('mytrip_inquire_email_to', get_option('admin_email'));
        $email_cc = get_option('mytrip_inquire_email_cc', '');
        $reply_to = get_option('mytrip_inquire_email_reply_to', get_option('admin_email'));
        $email_template = get_option('mytrip_inquire_email_template', mytrip_get_default_inquire_template());
        
        // Process email template with variables for API
        $processed_template = mytrip_process_email_template($email_template, $form_data);

        // Agency-configurable subject for the client auto-responder. Falls back to
        // the default when the agency leaves the setting blank. Supports the same
        // {{variables}} as the body template; sanitized to a single plain-text line.
        $email_subject = get_option('mytrip_inquire_email_subject', '');
        if ('' === trim((string) $email_subject)) {
            $email_subject = mytrip_get_default_inquire_subject();
        }
        $processed_subject = sanitize_text_field(mytrip_process_email_template($email_subject, $form_data));

        // Guarantee the agency-facing body always carries the client's contact
        // details. The configurable template may omit {{customer_email}} (it is the
        // customer thank-you template by default), which left the agency without the
        // client's email/phone. Append a contact block if it's not already present.
        if (!empty($form_data['email']) && stripos($processed_template, $form_data['email']) === false) {
            $processed_template .= "\n<hr>\n<p><strong>Client contact</strong><br>"
                . 'Name: ' . esc_html(trim($form_data['first_name'] . ' ' . $form_data['last_name'])) . '<br>'
                . 'Email: ' . esc_html($form_data['email']) . '<br>'
                . 'Phone: ' . esc_html($form_data['phone_number']) . '</p>';
        }

        // Prepare data for API submission (matching cURL format)
        $api_data = [
            'boat_id' => $form_data['boat_id'],
            'tour_id' => $form_data['tour_id'],
            'departure_date' => $form_data['departure_date'],
            'arrival_date' => $form_data['arrival_date'],
            'guests' => $form_data['guests'],
            'first_name' => $form_data['first_name'],
            'last_name' => $form_data['last_name'],
            'client_email' => $form_data['email'],
            'phone_number' => $form_data['phone_number'],
            'comments' => $form_data['comments'],
            'nationality' => $form_data['nationality'],
            'cabins' => $form_data['cabins'],
            'agency_name' => $form_data['agency_name'] ?? '',
            // Website name so the API can send the client auto-responder "From" as
            // the site (e.g. "Galapagos Insiders") instead of the plugin brand.
            'site_name' => get_bloginfo('name'),
            'mail_body' => $processed_template,
            'mail_subject' => $processed_subject,
            'mail_to' => $email_to,
            'mail_cc' => $email_cc,
            // Reply-To must be the CLIENT so the agency can reply directly to them
            // (previously this was the agency's own address, so replies went nowhere).
            'reply_to' => $form_data['email'],
            'referrer' => sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ?? '' ) ),
            'ip_address' => mytrip_get_the_user_ip()
        ];

        // Submit inquiry to API
        $api_response = $api_client->post('booking/save-inquire', $api_data);

        // Keep a local copy in WordPress (admin: Inquiries & Reservations).
        if (class_exists('MyTrip\\CruisesStudio\\Admin\\RequestsPage')) {
            $req_status = (is_array($api_response) && !empty($api_response)
                && !(isset($api_response['success']) && !$api_response['success'])
                && empty($api_response['error'])) ? 'sent' : 'error';
            \MyTrip\CruisesStudio\Admin\RequestsPage::store('inquire', $form_data, $req_status, $api_response);
        }

        // Log API data being sent and response for debugging
        mytrip_log('MyTrip Inquire API Data Sent: ' . wp_json_encode($api_data));
        mytrip_log('MyTrip Inquire API URL: ' . $api_client->getBaseUrl());
        mytrip_log('MyTrip Inquire Email Template Raw: ' . $email_template);
        mytrip_log('MyTrip Inquire Email Template Processed Length: ' . strlen($processed_template));
        mytrip_log('MyTrip Inquire Email Template Processed Content: ' . $processed_template);
        mytrip_log('MyTrip Inquire API Response: ' . wp_json_encode($api_response));
        mytrip_log('MyTrip Inquire API Response Type: ' . gettype($api_response));
        mytrip_log('MyTrip Inquire API Response Empty Check: ' . (empty($api_response) ? 'YES' : 'NO'));
        
        // Check if this looks like a successful API response
        if (is_array($api_response) && !empty($api_response)) {
            mytrip_log('MyTrip Inquire API Response Keys: ' . implode(', ', array_keys($api_response)));
        }
        
        // Check if API response indicates an error (VoyagePortClient returns raw response)
        if (isset($api_response['success']) && !$api_response['success']) {
            // This is an error response from VoyagePortClient
            mytrip_log('MyTrip Inquire API Error (success=false): ' . ($api_response['error'] ?? 'Unknown error'));
            wp_send_json_error(['message' => 'API Error: ' . ($api_response['error'] ?? 'Unknown error')]);
            return;
        } elseif (empty($api_response)) {
            // Handle empty response
            mytrip_log('MyTrip Inquire API Error: Empty response from API');
            wp_send_json_error(['message' => 'Empty response from API']);
            return;
        } elseif (isset($api_response['error']) && !empty($api_response['error'])) {
            // Handle API error field
            mytrip_log('MyTrip Inquire API Error (error field): ' . $api_response['error']);
            wp_send_json_error(['message' => 'API Error: ' . $api_response['error']]);
            return;
        }
        
        // Log successful API response
        mytrip_log('MyTrip Inquire API Success: API call completed successfully');

        // API handles all email sending and CRM database saving
        // No need for WordPress email sending
        
        // Get thank you page URL from settings
        $thank_you_url = mytrip_get_thank_you_page_url();
        
        // Send success response with redirect URL
        wp_send_json_success([
            'message' => 'Inquiry submitted successfully!',
            'api_response' => $api_response,
            'redirect_url' => $thank_you_url
        ]);

    } catch (Exception $e) {
        mytrip_log('MyTrip Inquire Error: ' . $e->getMessage());
        mytrip_log('MyTrip Inquire Stack Trace: ' . $e->getTraceAsString());
        wp_send_json_error(['message' => 'An error occurred while processing your inquiry: ' . $e->getMessage()]);
    }
}

/**
 * Sanitize and validate form data
 */
function mytrip_sanitize_inquire_form_data($post_data) {
    return [
        'boat_id' => sanitize_text_field($post_data['boat_id'] ?? ''),
        'tour_id' => sanitize_text_field($post_data['tour_id'] ?? ''),
        'departure_date' => sanitize_text_field($post_data['departure_date'] ?? ''),
        'arrival_date' => sanitize_text_field($post_data['arrival_date'] ?? ''),
        'guests' => intval($post_data['guests'] ?? 0),
        'first_name' => sanitize_text_field($post_data['first_name'] ?? ''),
        'last_name' => sanitize_text_field($post_data['last_name'] ?? ''),
        'email' => sanitize_email($post_data['email'] ?? ''),
        'phone_number' => sanitize_text_field($post_data['phone_number'] ?? ''),
        'comments' => sanitize_textarea_field($post_data['comments'] ?? ''),
        'nationality' => sanitize_text_field($post_data['nationality'] ?? ''),
        'cabins' => sanitize_textarea_field($post_data['cabins'] ?? ''),
        'agency_name' => sanitize_text_field($post_data['agency_name'] ?? ''),
    ];
}

/**
 * Send confirmation email to customer
 */
function mytrip_send_inquire_confirmation_email($form_data) {
    // Get email settings from admin panel
    $email_to = get_option('mytrip_inquire_email_to', get_option('admin_email'));
    $email_cc = get_option('mytrip_inquire_email_cc', '');
    $reply_to = get_option('mytrip_inquire_email_reply_to', get_option('admin_email'));
    $email_template = get_option('mytrip_inquire_email_template', mytrip_get_default_inquire_template());

    // Process email template with variables
    $processed_template = mytrip_process_email_template($email_template, $form_data);

    // Prepare customer confirmation email headers
    $customer_headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
        'Reply-To: ' . $reply_to
    ];

    // Send confirmation email to customer using the processed template
    $customer_email_sent = wp_mail(
        $form_data['email'],
        'Thank you for your inquiry - ' . get_bloginfo('name'),
        $processed_template,
        $customer_headers
    );

    // Prepare admin notification email headers with CC support
    $admin_headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
        'Reply-To: ' . $form_data['email']
    ];

    // Add CC recipients to admin notification if specified
    if (!empty($email_cc)) {
        $cc_emails = array_map('trim', explode(',', $email_cc));
        foreach ($cc_emails as $cc_email) {
            if (is_email($cc_email)) {
                $admin_headers[] = 'Cc: ' . $cc_email;
            }
        }
    }

    // Generate admin notification template
    $admin_template = mytrip_get_admin_inquiry_notification_template($form_data);
    
    // Send notification email to admin/staff using email_to setting
    $admin_email_sent = wp_mail(
        $email_to, // Use the configured email_to setting
        'New Inquiry Received - ' . $form_data['first_name'] . ' ' . $form_data['last_name'],
        $admin_template,
        $admin_headers
    );

    return $customer_email_sent && $admin_email_sent;
}

/**
 * Process email template variables
 */
function mytrip_process_email_template($template, $form_data) {
    // Get actual boat and tour names from stored data
    $boat_name = mytrip_get_boat_name_from_stored_data($form_data['boat_id']);
    $tour_name = mytrip_get_tour_name_from_stored_data($form_data['tour_id'], $form_data['boat_id'] ?? null);
    
    // Format selected cabins without cabin ID for email display
    $formatted_cabins = mytrip_format_cabins_for_email($form_data['cabins']);
    
    $variables = [
        '{{customer_name}}' => trim($form_data['first_name'] . ' ' . $form_data['last_name']),
        '{{customer_email}}' => $form_data['email'],
        '{{customer_phone}}' => $form_data['phone_number'] ?? '',
        '{{boat_name}}' => $boat_name,
        '{{tour_name}}' => $tour_name,
        '{{departure_date}}' => $form_data['departure_date'],
        '{{arrival_date}}' => $form_data['arrival_date'],
        '{{selected_cabins}}' => $formatted_cabins,
        '{{total_guests}}' => $form_data['guests'],
        '{{comments}}' => $form_data['comments'],
        '{{inquiry_date}}' => gmdate('F j, Y \\a\\t g:i A')
    ];

    return str_replace(array_keys($variables), array_values($variables), $template);
}

/**
 * Format cabin selection for email display (without cabin ID)
 */
if (!function_exists('mytrip_format_cabins_for_email')) {
    function mytrip_format_cabins_for_email($cabins_string) {
        if (empty($cabins_string)) {
            return '';
        }
        
        // Remove cabin_id from the cabin string using regex
        // Pattern matches: { cabin_id: 123, ... } and removes the cabin_id part
        $formatted = preg_replace('/\{\s*cabin_id:\s*\d+,\s*/', '{ ', $cabins_string);
        
        return $formatted;
    }
}

/**
 * Get default inquiry client-email subject
 */
function mytrip_get_default_inquire_subject() {
    return 'Thank you for your inquiry about {{boat_name}}';
}

/**
 * Get default inquiry email template
 */
function mytrip_get_default_inquire_template() {
    return '<h2>Thank you for your inquiry!</h2>
<p>Dear {{customer_name}},</p>
<p>Thank you for your interest in our cruise aboard the <strong>{{boat_name}}</strong>.</p>
<p><strong>Your inquiry details:</strong></p>
<ul>
<li><strong>Departure Date:</strong> {{departure_date}}</li>
<li><strong>Arrival Date:</strong> {{arrival_date}}</li>
<li><strong>Total Guests:</strong> {{total_guests}}</li>
<li><strong>Selected Cabins:</strong> {{selected_cabins}}</li>
</ul>
<p>We will review your inquiry and get back to you within 24 hours with availability and pricing information.</p>
<p>If you have any immediate questions, please don\'t hesitate to contact us.</p>
<p>Best regards,<br>
The ' . get_bloginfo('name') . ' Team</p>';
}

/**
 * Get admin notification template
 */
function mytrip_get_admin_inquiry_notification_template($form_data) {
    return '<h2>New Inquiry Received</h2>
<p><strong>Customer Information:</strong></p>
<ul>
<li><strong>Name:</strong> ' . esc_html($form_data['first_name'] . ' ' . $form_data['last_name']) . '</li>
<li><strong>Email:</strong> ' . esc_html($form_data['email']) . '</li>
<li><strong>Phone:</strong> ' . esc_html($form_data['phone_number']) . '</li>
<li><strong>Nationality:</strong> ' . esc_html($form_data['nationality']) . '</li>
</ul>
<p><strong>Trip Details:</strong></p>
<ul>
<li><strong>Boat ID:</strong> ' . esc_html($form_data['boat_id']) . '</li>
<li><strong>Tour ID:</strong> ' . esc_html($form_data['tour_id']) . '</li>
<li><strong>Departure Date:</strong> ' . esc_html($form_data['departure_date']) . '</li>
<li><strong>Arrival Date:</strong> ' . esc_html($form_data['arrival_date']) . '</li>
<li><strong>Total Guests:</strong> ' . esc_html($form_data['guests']) . '</li>
<li><strong>Selected Cabins:</strong> ' . esc_html($form_data['cabins']) . '</li>
</ul>
<p><strong>Comments:</strong></p>
<p>' . nl2br(esc_html($form_data['comments'])) . '</p>
<p><strong>Inquiry Date:</strong> ' . gmdate('F j, Y \a\t g:i A') . '</p>';
}

/**
 * Get boat name from stored data (helper function)
 */
function mytrip_get_boat_name_from_stored_data($boat_id) {
    // Try to get from stored boat data using BoatDataManager
    try {
        $boat_name = MyTrip\CruisesStudio\Core\BoatDataManager::extractBoatName((string)$boat_id);
        
        if (!empty($boat_name)) {
            mytrip_log('GBE Boat name found in stored data for ID ' . $boat_id . ': ' . $boat_name);
            return $boat_name;
        }
    } catch (Exception $e) {
        mytrip_log('GBE Error fetching boat name from stored data: ' . $e->getMessage());
    }
    
    // Fallback to placeholder
    mytrip_log('GBE Boat name not found for ID ' . $boat_id . ', using fallback');
    return 'Cruise';
}

/**
 * Get tour name from stored data (helper function)
 */
function mytrip_get_tour_name_from_stored_data($tour_id, $boat_id = null) {
    // $boat_id arrives from the caller, which read it from the already-verified request.
    // This helper used to reach into $_POST/$_GET itself, which put a request read in a
    // scope that has no idea whether the nonce was checked.
    try {
        $boat_id = ($boat_id === null || $boat_id === '') ? null : sanitize_text_field( (string) $boat_id );
        
        if ($boat_id) {
            $boat_data = MyTrip\CruisesStudio\Core\BoatDataManager::getBoatData((string)$boat_id);
            
            if ($boat_data) {
                // Check available_tours first (most common structure)
                if (!empty($boat_data['available_tours']) && is_array($boat_data['available_tours'])) {
                    foreach ($boat_data['available_tours'] as $tour) {
                        $current_tour_id = $tour['id'] ?? $tour['tour_id'] ?? null;
                        if ($current_tour_id && (string)$current_tour_id === (string)$tour_id) {
                            $tour_name = $tour['name'] ?? $tour['tour_name'] ?? $tour['title'] ?? $tour['itinerary_name'] ?? null;
                            if ($tour_name) {
                                mytrip_log('GBE Tour name found in available_tours for ID ' . $tour_id . ': ' . $tour_name);
                                return $tour_name;
                            }
                        }
                    }
                }
                
                // Fallback to tours array
                if (!empty($boat_data['tours']) && is_array($boat_data['tours'])) {
                    foreach ($boat_data['tours'] as $tour) {
                        $current_tour_id = $tour['id'] ?? $tour['tour_id'] ?? null;
                        if ($current_tour_id && (string)$current_tour_id === (string)$tour_id) {
                            $tour_name = $tour['name'] ?? $tour['tour_name'] ?? $tour['title'] ?? $tour['itinerary_name'] ?? null;
                            if ($tour_name) {
                                mytrip_log('GBE Tour name found in tours for ID ' . $tour_id . ': ' . $tour_name);
                                return $tour_name;
                            }
                        }
                    }
                }
                
                // Debug: Log the boat data structure to understand what's available
                mytrip_log('GBE Boat data keys for boat_id ' . $boat_id . ': ' . implode(', ', array_keys($boat_data)));
                if (!empty($boat_data['available_tours'])) {
                    mytrip_log('GBE Available tours count: ' . count($boat_data['available_tours']));
                    if (!empty($boat_data['available_tours'][0])) {
                        mytrip_log('GBE First tour keys: ' . implode(', ', array_keys($boat_data['available_tours'][0])));
                    }
                }
            }
        }
    } catch (Exception $e) {
        mytrip_log('GBE Error fetching tour name from stored data: ' . $e->getMessage());
    }
    
    // Fallback to placeholder
    mytrip_log('GBE Tour name not found for ID ' . $tour_id . ', using fallback');
    return 'Tour';
}

/**
 * Get thank you page URL
 */
function mytrip_get_thank_you_page_url() {
    // Log for debugging
    mytrip_log('GBE Getting thank you page URL...');
    
    // Try to get from cookie first (legacy support)
    if (isset($_COOKIE['mytrip_settings_routes']['thankyou_page'])) {
        $cookie_url = '/' . sanitize_text_field( wp_unslash( $_COOKIE['mytrip_settings_routes']['thankyou_page'] ?? '' ) );
        mytrip_log('GBE Thank you URL from cookie: ' . $cookie_url);
        return $cookie_url;
    }
    
    // Get from WordPress options
    $thank_you_page_id = get_option('mytrip_thankyou_page_id');
    mytrip_log('GBE Thank you page ID from options: ' . ($thank_you_page_id ?: 'not set'));
    
    if ($thank_you_page_id) {
        $permalink = get_permalink($thank_you_page_id);
        mytrip_log('GBE Thank you URL from permalink: ' . $permalink);
        return $permalink;
    }
    
    // Check for thank you page URL option
    $thank_you_url = get_option('mytrip_thankyou_page_url');
    if ($thank_you_url) {
        mytrip_log('GBE Thank you URL from direct option: ' . $thank_you_url);
        return $thank_you_url;
    }
    
    // Fallback to home page
    $home_url = home_url();
    mytrip_log('GBE Thank you URL fallback to home: ' . $home_url);
    return $home_url;
}

/**
 * Get user IP address (helper function)
 */