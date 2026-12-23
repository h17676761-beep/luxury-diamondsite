<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode( 'mytrip-min-price', 'mytrip_min_price' );
add_shortcode( 'gbe-min-price', 'mytrip_min_price' ); // Legacy alias
function mytrip_min_price($args = null) {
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
    if(!isset($args['id']) || !$args['id']) {
        $boatId = get_post_meta( $post->ID, '_mytrip_boat_id', true );
    } else {
        $boatId = $args['id'];
    }
    
    if( ( session_status() !== PHP_SESSION_ACTIVE ) || ( session_status() == 1 ) ) \MyTrip\CruisesStudio\Core\SessionStore::start();
    $body = array(
        "boat_id"=> $boatId
    );
    $request = json_encode($body, true);
    $url = 'https://reseller.voyageport.com/product/get-boat';
    $result   = mytrip_http_request( $url, 'POST', $request, $headers, 30 );
    $response = json_decode( $result['body'], true );
    $_SESSION['boat_min_price'] = $response['min_price'];
    if (!empty($response['boat']['price_from'])) {
        return $response['boat']['price_from'];
    }
}