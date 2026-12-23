<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode( 'mytrip-tour-description', 'mytrip_tour_description' );
add_shortcode( 'gbe-tour-description', 'mytrip_tour_description' );
 // Legacy alias
function mytrip_tour_description() {
    global $post;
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
    $tourId = get_post_meta( $post->ID, '_mytrip_tour_id', true );
    if( ( session_status() !== PHP_SESSION_ACTIVE ) || ( session_status() == 1 ) ) \MyTrip\CruisesStudio\Core\SessionStore::start();
    $body = array(
        "tour_id"=> $tourId
    );
    $request = json_encode($body, true);
    $url = 'https://reseller.voyageport.com/product/tour/description';
    $result   = mytrip_http_request( $url, 'POST', $request, $headers, 30 );
    $response = json_decode( $result['body'], true );
    $_SESSION['tour_description'] = $response['description'];
    return $response['description'];
}