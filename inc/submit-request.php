<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_action("wp_ajax_mytrip_submit_request", "mytrip_submit_request");
add_action("wp_ajax_nopriv_mytrip_submit_request", "mytrip_submit_request");
function mytrip_submit_request() {
    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'mytrip_inquire_nonce' ) ) {
        wp_die( esc_html__( 'Security check failed', 'mytrip-cruise-booking-engine' ) );
    }
    global $post;

    // No GDS configured (local mode): capture the reservation request as a
    // local lead and confirm by wp_mail instead of calling the reseller
    // booking API (which has no credentials and would fail).
    if ( ! ( new \MyTrip\CruisesStudio\DataSource\DataSourceConfig() )->isEnabled( 'gds' ) ) {
        $lead = array(
            'boat_id'        => sanitize_text_field( wp_unslash( $_POST['boat_id'] ?? '' ) ),
            'tour_id'        => sanitize_text_field( wp_unslash( $_POST['tour_id'] ?? '' ) ),
            'departure_date' => sanitize_text_field( wp_unslash( $_POST['departure_date'] ?? '' ) ),
            'arrival_date'   => sanitize_text_field( wp_unslash( $_POST['arrival_date'] ?? '' ) ),
            'guests'         => absint( $_POST['guests'] ?? 0 ),
            'first_name'     => sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) ),
            'last_name'      => sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) ),
            'email'          => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
            'phone_number'   => sanitize_text_field( wp_unslash( $_POST['phone_number'] ?? '' ) ),
            'nationality'    => sanitize_text_field( wp_unslash( $_POST['nationality'] ?? '' ) ),
            'comments'       => sanitize_textarea_field( wp_unslash( $_POST['comments'] ?? '' ) ),
            'cabins'         => sanitize_textarea_field( wp_unslash( $_POST['cabins'] ?? '' ) ),
            'totalAdults'    => absint( $_POST['totalAdults'] ?? 0 ),
            'totalChildren'  => absint( $_POST['totalChildren'] ?? 0 ),
        );

        if ( class_exists( 'MyTrip\\CruisesStudio\\Admin\\RequestsPage' ) ) {
            \MyTrip\CruisesStudio\Admin\RequestsPage::store( 'reserve', $lead, 'local', array( 'local' => true ) );
        }

        $extraSettings = json_decode( get_option( 'mytrip_extra_settings' ) );
        if ( is_object( $extraSettings ) && ! empty( $extraSettings->hold_request_mail_body ) ) {
            $mailBody = (string) $extraSettings->hold_request_mail_body;
        } else {
            $mailBody = '<h3>Thank you for your reservation request</h3><br /><h4>We will keep in touch with you as soon as possible.</h4>';
        }
        $emailHeaders = array( 'Content-Type: text/html; charset=UTF-8', 'From: ' . get_bloginfo( 'name' ) . '<' . get_bloginfo( 'admin_email' ) . '>' );
        if ( ! empty( $lead['email'] ) && is_email( $lead['email'] ) ) {
            wp_mail( $lead['email'], 'Thank you for your reservation request', $mailBody, $emailHeaders );
        }
        // Notify the agency too, so a local reservation request is not missed.
        $adminTo = get_option( 'mytrip_inquire_email_to', get_option( 'admin_email' ) );
        if ( ! empty( $adminTo ) && is_email( (string) $adminTo ) ) {
            $adminBody = '<h3>New reservation request</h3>'
                . '<p>Name: ' . esc_html( trim( $lead['first_name'] . ' ' . $lead['last_name'] ) ) . '<br>'
                . 'Email: ' . esc_html( $lead['email'] ) . '<br>'
                . 'Phone: ' . esc_html( $lead['phone_number'] ) . '<br>'
                . 'Guests: ' . esc_html( (string) $lead['guests'] ) . '<br>'
                . 'Departure: ' . esc_html( $lead['departure_date'] ) . '</p>'
                . '<p>' . nl2br( esc_html( $lead['comments'] ) ) . '</p>';
            wp_mail( (string) $adminTo, 'New reservation request', $adminBody, $emailHeaders );
        }

        mytrip_log( 'MyTrip submit_request (local mode): reservation lead stored + wp_mail sent' );

        $results_url = sanitize_text_field( wp_unslash( $_COOKIE['mytrip_settings_routes']['thankyou_page'] ?? '' ) );
        echo esc_url( '/' . $results_url );
        wp_die();
        return;
    }


    $apiCredentials = mytrip_user_credentials_check();
    mytrip_check_if_routes_are_entered();
    
    $api_credentials = json_decode( $apiCredentials, true );
    
    $auth = $api_credentials["auth"];
    
    $headers = array(
        "Token: {$api_credentials['token']}",
        'Content-Type:application/json',
        "REQUEST-TYPE: SEARCH",
        "Authorization: $auth",
    );
    $body = array(
        'boat_id'        => sanitize_text_field( wp_unslash( $_POST['boat_id'] ?? '' ) ),
        'tour_id'        => sanitize_text_field( wp_unslash( $_POST['tour_id'] ?? '' ) ),
        'departure_date' => sanitize_text_field( wp_unslash( $_POST['departure_date'] ?? '' ) ),
        'arrival_date'   => sanitize_text_field( wp_unslash( $_POST['arrival_date'] ?? '' ) ),
        'guests'         => absint( $_POST['guests'] ?? 0 ),
        'first_name'     => sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) ),
        'last_name'      => sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) ),
        'contact_email'  => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
        'phone_number'   => sanitize_text_field( wp_unslash( $_POST['phone_number'] ?? '' ) ),
        'address'        => sanitize_text_field( wp_unslash( $_POST['address'] ?? '' ) ),
        'phone_number'   => sanitize_text_field( wp_unslash( $_POST['phone_number'] ?? '' ) ),
        'comments'       => sanitize_text_field( wp_unslash( $_POST['comments'] ?? '' ) ),
        'nationality'    => sanitize_text_field( wp_unslash( $_POST['nationality'] ?? '' ) ),
        'cabins'         => sanitize_text_field( wp_unslash( $_POST['cabins'] ?? '' ) ),
        'cabin_details'  => sanitize_text_field( wp_unslash( $_POST['cabinDetails'] ?? '' ) ),
        // NOTE: client-supplied total is advisory only; the reseller API must
        // recompute/validate the authoritative price server-side (price-tampering guard).
        'total_ammount'  => (float) sanitize_text_field( wp_unslash( $_POST['totalAmmount'] ?? '0' ) ),
        'total_adults'   => absint( $_POST['totalAdults'] ?? 0 ),
        'total_children' => absint( $_POST['totalChildren'] ?? 0 ),
        'ip_address'     => mytrip_get_the_user_ip(),
        'referrer'       => sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ?? '' ) ),
    );
    $request = json_encode($body, true);
    $url = 'https://reseller.voyageport.com/booking/save-request';
    $result   = mytrip_http_request( $url, 'POST', $request, $headers, 30 );
    $response = $result['body'];
    mytrip_log( 'MyTrip submit_request response: ' . $response );
    $response = json_decode( $response, true );
    
    $extraSettings = json_decode(get_option('mytrip_extra_settings'));
    if(is_object($extraSettings) && $extraSettings->hold_request_mail_body) {
        $mailBody .= $extraSettings->hold_request_mail_body;
    } else {
        $mailBody = "<h3>Thank you for your reservation request</h3><br /><h4>We will keep in touch with you as soon as possible.</h4>";
    }
    $emailHeaders = array('Content-Type: text/html; charset=UTF-8', 'From: ' . get_bloginfo('name') .'<'. get_bloginfo('admin_email') .'>');
    wp_mail( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ), 'Thank you for your reservation request', $mailBody, $emailHeaders);
    
    $results_url = sanitize_text_field( wp_unslash( $_COOKIE['mytrip_settings_routes']['thankyou_page'] ?? '' ) );
    echo esc_url( '/' . $results_url );
    wp_die();
    return $htmlToReturn;
}