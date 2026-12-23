<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode( 'mytrip-boat-capacity', 'mytrip_boat_capacity' );
add_shortcode( 'gbe-boat-capacity', 'mytrip_boat_capacity' ); // Legacy alias
function mytrip_boat_capacity() {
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
    $boatId = get_post_meta( $post->ID, '_mytrip_boat_id', true );
    if( ( session_status() !== PHP_SESSION_ACTIVE ) || ( session_status() == 1 ) ) \MyTrip\CruisesStudio\Core\SessionStore::start();
    $body = array(
        "boat_id"=> $boatId
    );
    $request = json_encode($body, true);
    $url = 'https://reseller.voyageport.com/product/get-boat';
    $result   = mytrip_http_request( $url, 'POST', $request, $headers, 30 );
    $response = json_decode( $result['body'], true );
    if (!empty($response['boat']['features'])) {
        foreach ($response['boat']['features'] as $feature) {
            if ($feature['name'] === 'Capacity') {
                return $feature['value'];
            }
        }
    }
}