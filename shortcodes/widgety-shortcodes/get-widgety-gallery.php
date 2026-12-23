<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode('mytrip_get_widgety_gallery', 'mytrip_get_widgety_gallery');
add_shortcode('gbe_get_widgety_gallery', 'mytrip_get_widgety_gallery');
 // Legacy alias
include_once 'config.php';

function mytrip_get_widgety_gallery()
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
        $arrGalleryImages = [];
        $arrCabionImages = [];
        $arrDiningImages = [];
        $arrEnrichmentImages = [];
        
        foreach ($data['accomodation_types'] as $accommodationType) {
            foreach($accommodationType['images'] as $photo) {
                
                $validExtensions = array("jpg", "jpeg", "png", "gif", "bmp", "webp");
                
                // Extrae la extensi�n del archivo de la URL
                $path = wp_parse_url($photo['href'], PHP_URL_PATH);
                $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                
                // Verifica si la extensi�n es una de las extensiones de imagen v�lidas
                if(in_array($extension, $validExtensions)) {
                    $arrCabinsImages[] = ['href'=>$photo['href'], 'name'=>$photo['name']];
                }
            }
        }
        foreach ($data['dining_options'] as $accommodationType) {
            foreach($accommodationType['images'] as $photo) {
                $arrDiningImages[] = ['href'=>$photo['href'], 'name'=>$photo['name']];
            }
        }
        foreach ($data['enrichment_types'] as $accommodationType) {
            foreach($accommodationType['images'] as $photo) {
                $arrEnrichmentImages[] = ['href'=>$photo['href'], 'name'=>$photo['name']];
            }
        }
        foreach ($data['entertainment_types'] as $accommodationType) {
            foreach($accommodationType['images'] as $photo) {
                $arrEntertainmentImages[] = ['href'=>$photo['href'], 'name'=>$photo['name']];
            }
        }
        
        // Seleccionar 3 im�genes aleatorias de cada array (si hay al menos 3 elementos)
        $randomCabins = array_rand($arrCabinsImages, min(3, count($arrCabinsImages)));
        $randomDining = array_rand($arrDiningImages, min(3, count($arrDiningImages)));
        $randomEnrichment = array_rand($arrEnrichmentImages, min(3, count($arrEnrichmentImages)));
        $randomEntertainment = array_rand($arrEntertainmentImages, min(3, count($arrEntertainmentImages)));
        
        // Combinar las im�genes seleccionadas en el array de galer�a
        foreach ($randomCabins as $index) {
            $arrGalleryImages[] = $arrCabinsImages[$index];
        }
        foreach ($randomDining as $index) {
            $arrGalleryImages[] = $arrDiningImages[$index];
        }
        foreach ($randomEnrichment as $index) {
            $arrGalleryImages[] = $arrEnrichmentImages[$index];
        }
        foreach ($randomEntertainment as $index) {
            $arrGalleryImages[] = $arrEntertainmentImages[$index];
        }
        
        $galleryHtml = '<div class="mytrip-photo-gallery" data-ride="carousel">';
        foreach ($arrGalleryImages as $photo) {
                if($photo['href']) {
                    $galleryHtml .= '<div class="one_fourth">';
                    $galleryHtml .= "<a href='" . esc_url($photo['href']) . "' data-lightbox='deckplan-gallery' data-title='" . esc_attr($photo['name'] ?? '') . "'>";
                    $galleryHtml .= "<img class='d-block w-100' src=\"" . esc_url($photo['href']) . "\" alt='" . esc_attr($photo['name'] ?? '') . "' />";
                    $galleryHtml .= "</a>";
                    $galleryHtml .= '</div>';
                }
        }
        $galleryHtml .= '</div>';
        return $galleryHtml;
    }
    return false;
}