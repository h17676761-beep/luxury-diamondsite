<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

use MyTrip\CruisesStudio\Api\VoyagePortClient;

add_action("wp_ajax_mytrip_submit_reserve", "mytrip_submit_reserve");
add_action("wp_ajax_nopriv_mytrip_submit_reserve", "mytrip_submit_reserve");

function mytrip_submit_reserve() {
    if (!defined('DOING_AJAX') || !DOING_AJAX) {
        wp_die('Not an AJAX request');
    }

    // Nonce first, before anything reads or logs the payload — this is the reservation
    // form, so $_POST carries passenger names, emails and, where the site collects them,
    // passport numbers and dates of birth. None of that should reach the debug log on an
    // unauthenticated request.
    if (!wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'mytrip_reserve_nonce')) {
        mytrip_log('MyTrip Reserve: Nonce validation failed');
        wp_send_json_error(['message' => 'Security check failed']);
        return;
    }

    if (empty($_POST['action']) || sanitize_key( wp_unslash( $_POST['action'] ) ) !== 'mytrip_submit_reserve') {
        mytrip_log('MyTrip Reserve: Wrong action or no action');
        wp_send_json_error(['message' => 'Invalid action']);
        return;
    }

    mytrip_log('MyTrip Reserve: nonce and action verified');

    try {

        // Sanitize and validate input data
        $form_data = mytrip_sanitize_reserve_form_data($_POST);
        
        if (empty($form_data['email']) || !is_email($form_data['email'])) {
            wp_send_json_error(['message' => 'Valid email address is required']);
            return;
        }

        // Initialize API client
        $api_client = new VoyagePortClient();
        
        // Get email settings for API submission
        $email_to = get_option('mytrip_reserve_email_to', get_option('admin_email'));
        $email_cc = get_option('mytrip_reserve_email_cc', '');
        $reply_to = get_option('mytrip_reserve_reply_to', get_option('admin_email'));
        $email_template = get_option('mytrip_reserve_email_template', mytrip_get_default_reserve_template());
        
        // Process email template with variables for API
        $processed_template = mytrip_process_reserve_email_template($email_template, $form_data);

        // Agency-configurable subject for the client auto-responder. Falls back to
        // the default when blank. Supports the same {{variables}} as the body
        // template; sanitized to a single plain-text line.
        $email_subject = get_option('mytrip_reserve_email_subject', '');
        if ('' === trim((string) $email_subject)) {
            $email_subject = mytrip_get_default_reserve_subject();
        }
        $processed_subject = sanitize_text_field(mytrip_process_reserve_email_template($email_subject, $form_data));

        // Guarantee the agency-facing body carries the client's contact details
        // (the template may omit {{customer_email}}), so the agency can reach the client.
        if (!empty($form_data['email']) && stripos($processed_template, $form_data['email']) === false) {
            $processed_template .= "\n<hr>\n<p><strong>Client contact</strong><br>"
                . 'Name: ' . esc_html(trim($form_data['first_name'] . ' ' . $form_data['last_name'])) . '<br>'
                . 'Email: ' . esc_html($form_data['email']) . '<br>'
                . 'Phone: ' . esc_html($form_data['phone_number']) . '</p>';
        }

        // Prepare cabin_details in the format expected by the API
        $cabin_details_formatted = '';
        if (!empty($form_data['cabinDetails'])) {
            $cabin_data = json_decode($form_data['cabinDetails'], true);
            if ($cabin_data && isset($cabin_data['cabins'])) {
                // Convert from {cabins: [...]} to [{cabins: [...]}] format expected by API
                $cabin_details_formatted = json_encode([$cabin_data]);
            } else {
                $cabin_details_formatted = $form_data['cabinDetails'];
            }
        }
        
        // Ensure total_ammount is numeric and not zero
        $total_amount = floatval($form_data['totalAmmount'] ?? 0);
        if ($total_amount <= 0) {
            // Try to calculate from cabin data if total is missing/zero
            if (!empty($form_data['cabinDetails'])) {
                $cabin_data = json_decode($form_data['cabinDetails'], true);
                if ($cabin_data && isset($cabin_data['cabins'])) {
                    $calculated_total = 0;
                    foreach ($cabin_data['cabins'] as $cabin) {
                        $adult_price = floatval($cabin['adult_price'] ?? 0);
                        $children_price = floatval($cabin['children_price'] ?? 0);
                        $adults = intval($cabin['total_adults'] ?? 0);
                        $children = intval($cabin['total_children'] ?? 0);
                        $calculated_total += ($adult_price * $adults) + ($children_price * $children);
                    }
                    if ($calculated_total > 0) {
                        $total_amount = $calculated_total;
                    }
                }
            }
        }

        // Prepare API data
        $api_data = [
            'boat_id' => $form_data['boat_id'],
            'tour_id' => $form_data['tour_id'],
            'departure_date' => $form_data['departure_date'],
            'arrival_date' => $form_data['arrival_date'],
            'guests' => $form_data['totalAdults'] + $form_data['totalChildren'],
            'first_name' => $form_data['first_name'],
            'last_name' => $form_data['last_name'],
            'contact_email' => $form_data['email'],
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
            // Reply-To must be the CLIENT so the agency can reply directly to them.
            'reply_to' => $form_data['email'],
            'referrer' => sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ?? '' ) ),
            'ip_address' => mytrip_get_the_user_ip(),
            // Reserve-specific fields
            'address' => $form_data['address'],
            'cabin_details' => $cabin_details_formatted,
            'total_ammount' => $total_amount,
            'total_amount' => $total_amount,
            'total_adults' => intval($form_data['totalAdults'] ?? 0),
            'total_children' => intval($form_data['totalChildren'] ?? 0)
        ];

        // Submit reservation to API
        $api_response = $api_client->post('booking/save-request', $api_data);

        // Keep a local copy in WordPress (admin: Inquiries & Reservations).
        if (class_exists('MyTrip\\CruisesStudio\\Admin\\RequestsPage')) {
            $req_status = (is_array($api_response) && !empty($api_response)
                && !(isset($api_response['success']) && !$api_response['success'])
                && empty($api_response['error'])) ? 'sent' : 'error';
            \MyTrip\CruisesStudio\Admin\RequestsPage::store('reserve', $form_data, $req_status, $api_response);
        }
        
        // Log API data being sent and response for debugging
        mytrip_log('MyTrip Reserve API Data Sent: ' . wp_json_encode($api_data));
        mytrip_log('MyTrip Reserve Email Settings - To: ' . $email_to . ', CC: ' . $email_cc . ', Reply-To: ' . $reply_to);
        mytrip_log('MyTrip Reserve Email Template Raw: ' . $email_template);
        mytrip_log('MyTrip Reserve Email Template Processed Length: ' . strlen($processed_template));
        mytrip_log('MyTrip Reserve Email Template Processed Content: ' . $processed_template);
        mytrip_log('MyTrip Reserve Original Cabin Details: ' . $form_data['cabinDetails']);
        mytrip_log('MyTrip Reserve Formatted Cabin Details: ' . $cabin_details_formatted);
        mytrip_log('MyTrip Reserve Original Total: ' . ($form_data['totalAmmount'] ?? 'NULL'));
        mytrip_log('MyTrip Reserve Final Total Amount: ' . $total_amount);
        mytrip_log('MyTrip Reserve API URL: ' . $api_client->getBaseUrl() . 'booking/save-request');
        mytrip_log('MyTrip Reserve API Response: ' . wp_json_encode($api_response));
        mytrip_log('MyTrip Reserve API Response Type: ' . gettype($api_response));
        mytrip_log('MyTrip Reserve API Response Empty Check: ' . (empty($api_response) ? 'YES' : 'NO'));
        
        // Check if this looks like a successful API response
        if (is_array($api_response) && !empty($api_response)) {
            mytrip_log('MyTrip Reserve API Response Keys: ' . implode(', ', array_keys($api_response)));
        }
        
        // Check if API response indicates an error (VoyagePortClient returns raw response)
        if (isset($api_response['success']) && !$api_response['success']) {
            // This is an error response from VoyagePortClient
            mytrip_log('MyTrip Reserve API Error (success=false): ' . ($api_response['error'] ?? 'Unknown error'));
            wp_send_json_error(['message' => 'API Error: ' . ($api_response['error'] ?? 'Unknown error')]);
            return;
        } elseif (empty($api_response)) {
            // Handle empty response
            mytrip_log('MyTrip Reserve API Error: Empty response from API');
            wp_send_json_error(['message' => 'Empty response from API']);
            return;
        } elseif (isset($api_response['error']) && !empty($api_response['error'])) {
            // Handle API error field
            mytrip_log('MyTrip Reserve API Error (error field): ' . $api_response['error']);
            wp_send_json_error(['message' => 'API Error: ' . $api_response['error']]);
            return;
        }
        
        // Log successful API response
        mytrip_log('MyTrip Reserve API Success: API call completed successfully');

        // API handles all email sending and CRM database saving
        // No need for WordPress email sending
        
        // Get thank you page URL from settings
        $thank_you_url = mytrip_get_thank_you_page_url();
        
        // Send success response with redirect URL
        wp_send_json_success([
            'message' => 'Reservation request submitted successfully!',
            'api_response' => $api_response,
            'redirect_url' => $thank_you_url
        ]);

    } catch (Exception $e) {
        mytrip_log('MyTrip Reserve Error: ' . $e->getMessage());
        mytrip_log('MyTrip Reserve Stack Trace: ' . $e->getTraceAsString());
        wp_send_json_error(['message' => 'An error occurred while processing your reservation: ' . $e->getMessage()]);
    }
}

/**
 * Sanitize and validate form data
 */
function mytrip_sanitize_reserve_form_data($post_data) {
    return [
        'boat_id' => sanitize_text_field($post_data['boat_id'] ?? ''),
        'tour_id' => sanitize_text_field($post_data['tour_id'] ?? ''),
        'departure_date' => sanitize_text_field($post_data['departure_date'] ?? ''),
        'arrival_date' => sanitize_text_field($post_data['arrival_date'] ?? ''),
        'first_name' => sanitize_text_field($post_data['first_name'] ?? ''),
        'last_name' => sanitize_text_field($post_data['last_name'] ?? ''),
        'email' => sanitize_email($post_data['email'] ?? ''),
        'phone_number' => sanitize_text_field($post_data['phone_number'] ?? ''),
        'address' => sanitize_text_field($post_data['address'] ?? ''),
        'nationality' => sanitize_text_field($post_data['nationality'] ?? ''),
        'comments' => sanitize_textarea_field($post_data['comments'] ?? ''),
        'cabins' => sanitize_textarea_field($post_data['cabins'] ?? ''),
        'cabinDetails' => $post_data['cabin_details'] ?? '',
        'totalAmmount' => floatval($post_data['totalAmmount'] ?? 0),
        'totalAdults' => intval($post_data['totalAdults'] ?? 0),
        'totalChildren' => intval($post_data['totalChildren'] ?? 0),
    ];
}

/**
 * Process email template variables
 */
function mytrip_process_reserve_email_template($template, $form_data) {
    // Debug cabin details structure
    mytrip_log('GBE Template Processing - Raw cabinDetails: ' . $form_data['cabinDetails']);
    
    // Process cabin details for guest information
    $guest_details = '';
    if (!empty($form_data['cabinDetails'])) {
        // Clean the JSON string (remove extra characters that might cause issues)
        $clean_json = str_replace(['+', ',]', '\\'], ['', ']', ''], $form_data['cabinDetails']);
        mytrip_log('GBE Template Processing - Cleaned JSON: ' . $clean_json);
        
        $cabin_data = json_decode($clean_json, true);
        mytrip_log('GBE Template Processing - Decoded data: ' . wp_json_encode($cabin_data));
        
        if (is_array($cabin_data) && !empty($cabin_data)) {
            $guest_details = "<h3>Cabin and Guest Details:</h3>\n";
            $cabin_number = 1;
            
            // Handle different JSON structures
            $cabins_array = [];
            if (isset($cabin_data[0]['cabins'])) {
                $cabins_array = $cabin_data[0]['cabins'];
            } elseif (isset($cabin_data['cabins'])) {
                $cabins_array = $cabin_data['cabins'];
            } else {
                $cabins_array = $cabin_data;
            }
            
            foreach ($cabins_array as $cabin) {
                $guest_details .= "<div style='margin-bottom: 15px; padding: 10px; background: #f9f9f9; border-left: 3px solid #0073aa;'>\n";
                
                // Compact cabin header with key info in one line
                $cabin_header = "<strong>Cabin ". (int) $cabin_number .":</strong> " . esc_html( (string) ($cabin['cabin_name'] ?? 'N/A') );
                $cabin_header .= " | Adults: " . esc_html( (string) ($cabin['total_adults'] ?? 0) );
                $cabin_header .= " | Children: " . esc_html( (string) ($cabin['total_children'] ?? 0) );
                $cabin_header .= " | Price: $" . number_format(floatval($cabin['adult_price'] ?? 0), 2);
                $guest_details .= "<p>{$cabin_header}</p>\n";
                
                // Compact passenger list
                $passengers = [];
                
                // Add adults
                if (!empty($cabin['adults']) && is_array($cabin['adults'])) {
                    foreach ($cabin['adults'] as $adult) {
                        $passenger_name = trim(($adult['first_name'] ?? '') . ' ' . ($adult['last_name'] ?? ''));
                        if (!empty($passenger_name)) {
                            $passenger_info = $passenger_name;
                            if (!empty($adult['passport_number'])) {
                                $passenger_info .= " (Passport: " . $adult['passport_number'];
                                if (!empty($adult['passport_country'])) {
                                    $passenger_info .= "/" . $adult['passport_country'];
                                }
                                $passenger_info .= ")";
                            }
                            if (!empty($adult['date_of_birth'])) {
                                $passenger_info .= " DOB: " . $adult['date_of_birth'];
                            }
                            if (!empty($adult['comments'])) {
                                $passenger_info .= " | Special: " . $adult['comments'];
                            }
                            $passengers[] = "• " . $passenger_info;
                        }
                    }
                }
                
                // Add children
                if (!empty($cabin['children']) && is_array($cabin['children'])) {
                    foreach ($cabin['children'] as $child) {
                        $passenger_name = trim(($child['first_name'] ?? '') . ' ' . ($child['last_name'] ?? ''));
                        if (!empty($passenger_name)) {
                            $passenger_info = $passenger_name . " (Child)";
                            if (!empty($child['passport_number'])) {
                                $passenger_info .= " (Passport: " . $child['passport_number'];
                                if (!empty($child['passport_country'])) {
                                    $passenger_info .= "/" . $child['passport_country'];
                                }
                                $passenger_info .= ")";
                            }
                            if (!empty($child['date_of_birth'])) {
                                $passenger_info .= " DOB: " . $child['date_of_birth'];
                            }
                            if (!empty($child['comments'])) {
                                $passenger_info .= " | Special: " . $child['comments'];
                            }
                            $passengers[] = "• " . $passenger_info;
                        }
                    }
                }
                
                if (!empty($passengers)) {
                    $guest_details .= "<p style='margin: 5px 0; font-size: 14px;'>" . implode("<br>", $passengers) . "</p>\n";
                } else {
                    $guest_details .= "<p style='margin: 5px 0; font-size: 14px; color: #666;'><em>Passenger details will be collected separately.</em></p>\n";
                }
                
                $guest_details .= "</div>\n";
                $cabin_number++;
            }
        } else {
            mytrip_log('GBE Template Processing - Failed to decode cabin data or empty array');
            $guest_details = "<p><em>Cabin details will be processed separately.</em></p>\n";
        }
    }
    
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
        '{{total_guests}}' => ($form_data['totalAdults'] + $form_data['totalChildren']),
        '{{comments}}' => $form_data['comments'],
        '{{inquiry_date}}' => gmdate('F j, Y \\a\\t g:i A'),
        '{{guest_details}}' => $guest_details,
        '{{total_amount}}' => '$' . number_format(floatval($form_data['totalAmmount'] ?? 0), 2)
    ];

    // Convert template to proper HTML with line breaks
    $processed = str_replace(array_keys($variables), array_values($variables), $template);
    
    // Convert newlines to HTML breaks for proper email formatting
    $processed = nl2br($processed);
    
    return $processed;
}


/**
 * Get default reserve client-email subject
 */
function mytrip_get_default_reserve_subject() {
    return 'Your reservation request for {{boat_name}}';
}

/**
 * Get default reserve email template
 */
function mytrip_get_default_reserve_template() {
    return '<h2>Thank you for your reservation request!</h2>
<p>Dear {{customer_name}},</p>
<p>Thank you for your reservation request for our cruise aboard the <strong>{{boat_name}}</strong>.</p>
<p><strong>Your reservation details:</strong></p>
<ul>
<li><strong>Departure Date:</strong> {{departure_date}}</li>
<li><strong>Arrival Date:</strong> {{arrival_date}}</li>
<li><strong>Total Guests:</strong> {{total_guests}}</li>
<li><strong>Total Amount:</strong> {{total_amount}}</li>
<li><strong>Selected Cabins:</strong> {{selected_cabins}}</li>
</ul>

{{guest_details}}

<p><strong>Comments:</strong> {{comments}}</p>
<p>Your reservation request has been received on {{inquiry_date}}. Our reservations team will process your request and contact you within 24 hours to confirm availability and provide payment instructions.</p>
<p>We look forward to welcoming you aboard!</p>
<p>Best regards,<br>
The MyTrip Cruises Team</p>';
}

/**
 * Get boat name from stored data (helper function)
 */
if (!function_exists('mytrip_get_boat_name_from_stored_data')) {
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
}

/**
 * Get tour name from stored data (helper function)
 */
if (!function_exists('mytrip_get_tour_name_from_stored_data')) {
    function mytrip_get_tour_name_from_stored_data($tour_id, $boat_id = null) {
        // $boat_id comes from the caller, which read it from the already-verified request.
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
}

/**
 * Get thank you page URL
 */
if (!function_exists('mytrip_get_thank_you_page_url')) {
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
}

/**
 * Get user IP address (helper function)
 */
?>