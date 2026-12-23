<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode('mytrip_get_widgety_facilities', 'mytrip_get_widgety_facilities');
add_shortcode('gbe_get_widgety_facilities', 'mytrip_get_widgety_facilities');
 // Legacy alias
include_once 'config.php';

function mytrip_get_widgety_facilities()
{
    global $post;
    // Token de acceso (reemplaza con tu propio token)
    $accessToken = MYTRIP_WIDGETY_ACCESS_TOKEN;
    $appId = MYTRIP_WIDGETY_APP_ID;
    
    $boatId = get_post_meta($post->ID, '_mytrip_widgety_boat_id', true);
    if ($boatId) {
        
        $apiUrl = 'https://www.widgety.co.uk/api/ships/'. $boatId .'.json?token=' . $accessToken . '&app_id=' . $appId;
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
        $htmlFacilities = '<ul class="mytrip-facilities">';
        foreach($data['useful_types'] as $facility) {
            $htmlFacilities .= '<strong>' . esc_html($facility['name'] ?? '') . ': </strong>' . wp_kses_post($facility['description'] ?? '');
        }
        $htmlFacilities .= '</ul>';
        return $htmlFacilities;
    }
    return false;
}