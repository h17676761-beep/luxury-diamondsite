<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode('mytrip_get_widgety_cabins', 'mytrip_get_widgety_cabins');
add_shortcode('gbe_get_widgety_cabins', 'mytrip_get_widgety_cabins');
 // Legacy alias
include_once 'config.php';

function mytrip_get_widgety_cabins()
{
    global $post;
    // Token de acceso (reemplaza con tu propio token)
    $accessToken = MYTRIP_WIDGETY_ACCESS_TOKEN;
    $appId = MYTRIP_WIDGETY_APP_ID;
    
    $boatId = get_post_meta($post->ID, '_mytrip_widgety_boat_id', true);
    if ($boatId) {
        
        $apiUrl = 'https://www.widgety.co.uk/api/ships/' . $boatId . '.json?token=' . $accessToken . '&app_id=' . $appId;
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
        
        if (is_array($data["accomodation_types"])) {
            $htmlToReturn = '<div id="carouselExampleControls" class="carousel slide mytrip-cabins" data-ride="carousel">
        <div class="carousel-inner">';
            $deckplans = 1;
            foreach ($data["accomodation_types"] as $cabin) {
                $cabinImage = '';
                if (is_array($cabin["images"])) {
                    foreach ($cabin["images"] as $cabinImg) {
                        if ($cabinImage == '') {
                            $validExtensions = array("jpg", "jpeg", "png", "gif", "bmp", "webp");
                            
                            // Extrae la extensi�n del archivo de la URL
                            $path = wp_parse_url($cabinImg['href'], PHP_URL_PATH);
                            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                            
                            // Verifica si la extensi�n es una de las extensiones de imagen v�lidas
                            if(in_array($extension, $validExtensions)) {
                                $cabinImage = htmlspecialchars($cabinImg['href'], ENT_QUOTES, 'UTF-8');
                            }
                        }
                    }
                }
                $htmlToReturn .= '<div class="carousel-item ' . $active . '">';
                $htmlToReturn .= '<h4>' . esc_html($cabin["name"] ?? '') . '</h4>';
                $htmlToReturn .= "<img class='d-block w-100' src=\"" . esc_url($cabinImage) . "\" alt='" . esc_attr($cabin["name"] ?? '') . "' />";
                $htmlToReturn .= "<br /><span class='mytrip-cabin-description'>" . wp_kses_post($cabin['description'] ?? '') . "</span>";
                $htmlToReturn .= '</div>';
            }
            $htmlToReturn .= '
                                <a class="carousel-control-prev" href="#carouselExampleControls" role="button" data-slide="prev">
    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
    <span class="sr-only">Previous</span>
  </a>
  <a class="carousel-control-next" href="#carouselExampleControls" role="button" data-slide="next">
    <span class="carousel-control-next-icon" aria-hidden="true"></span>
    <span class="sr-only">Next</span>
  </a>
                            </div>
                        </div>';
        }
        return $htmlToReturn;
    }
    return false;
}