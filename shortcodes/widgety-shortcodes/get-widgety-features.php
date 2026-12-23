<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode('mytrip_get_widgety_features', 'mytrip_get_widgety_features');
add_shortcode('gbe_get_widgety_features', 'mytrip_get_widgety_features');
 // Legacy alias
include_once 'config.php';

function mytrip_get_widgety_features()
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
        $htmlFeatures = '<ul class="mytrip-features-list">';
        foreach($data["ship_facts"] as $featureName=>$feature) {
            $featureNormalName = ucfirst(str_replace('_', ' ', $featureName));
            $htmlFeatures .= '<li>';
                $htmlFeatures .= '<strong>'. esc_html($featureNormalName) .':</strong> ';
                if(is_array($feature)){
                    foreach ($feature as $subFeatureName=>$subFeature) {
                        if(is_array($subFeature)) {
                            $subFeatureValue = implode(',', $subFeature);
                        } else {
                            $subFeatureValue = $subFeature;
                        }
                        $htmlFeatures .= '<strong>'. esc_html(ucfirst(str_replace('_', ' ', $subFeatureName))) .'</strong> ' . esc_html((string) $subFeatureValue) . '<br />';
                    }
                }else {
                    $htmlFeatures .= esc_html((string) $feature);
                }
            $htmlFeatures .= '</li>';
        }
        $htmlFeatures .= '</div>';
        return $htmlFeatures;
    }
    return false;
}