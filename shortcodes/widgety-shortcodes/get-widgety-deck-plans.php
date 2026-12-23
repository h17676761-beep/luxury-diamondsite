<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode('mytrip_get_widgety_deck_plans', 'mytrip_get_widgety_deck_plans');
add_shortcode('gbe_get_widgety_deck_plans', 'mytrip_get_widgety_deck_plans');
 // Legacy alias
include_once 'config.php';

function mytrip_get_widgety_deck_plans()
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
        $deckplansHtml = '<div id="carouselExampleControls" class="carousel slide mytrip-deck-plans" data-ride="carousel">
        <div class="carousel-inner">';
        foreach ($data['deckplans'] as $deckplan) {
            $deckplansHtml .= '<div class="carousel-item">';
            foreach($deckplan['images'] as $plan) {
                $deckplansHtml .= "<a href='" . esc_url($plan['href']) . "' data-lightbox='deckplan-gallery' data-title='" . esc_attr($deckplan['name'] ?? '') . "'>";
                $deckplansHtml .= '<img class="d-block w-100" src="'. esc_url($plan['href']) .'" alt="'. esc_attr($deckplan['name'] ?? '') .'" />';
                $deckplansHtml .= "</a>";
                $deckplansHtml .= '<h3>'. esc_html($deckplan['name'] ?? '') .'</h3>';
                $deckplansHtml .= '<p>'. wp_kses_post($deckplan['description'] ?? '') .'</p>';
            }
            $deckplansHtml .= '</div>';
        }
        $deckplansHtml .= '</div>';
        return $deckplansHtml;
    }
    return false;
}