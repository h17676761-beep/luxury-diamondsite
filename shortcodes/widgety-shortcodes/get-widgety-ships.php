<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode( 'mytrip_get_widgety_ships', 'mytrip_get_widgety_ships' );
add_shortcode( 'gbe_get_widgety_ships', 'mytrip_get_widgety_ships' );
 // Legacy alias
include_once 'config.php';
function mytrip_get_widgety_ships() {    
    // Token de acceso (reemplaza con tu propio token)
    $accessToken = MYTRIP_WIDGETY_ACCESS_TOKEN;
    $appId = MYTRIP_WIDGETY_APP_ID;
    $apiUrl = 'https://www.widgety.co.uk/api/ships.json?token='. $accessToken .'&app_id='. $appId;
    $result   = mytrip_http_request($apiUrl, 'GET', null, [
        'Authorization: Bearer ' . $accessToken,
        'App_id: ' . $appId,
        'Accept: application/json;api_version=2'
    ], 30);
    $response = $result['body'];
    if ($result['error'] !== '') {
        echo 'Error:' . esc_html( $result['error'] );
    }
    
    // Decodificar el JSON
    $data = json_decode($response, true);
    $shipsHtml = '';
    foreach ($data['ships'] as $ship) {
        $shipsHtml .= esc_html($ship['title'] ?? '') . '<br />';
    }
    return $shipsHtml;
}