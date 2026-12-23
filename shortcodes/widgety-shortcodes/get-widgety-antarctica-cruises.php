<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode( 'mytrip_get_widgety_cruises', 'mytrip_get_widgety_cruises' );
add_shortcode( 'gbe_get_widgety_cruises', 'mytrip_get_widgety_cruises' );
 // Legacy alias
function mytrip_get_widgety_cruises() {
    // URL de la API de Widgety
    
    // SECURITY: credentials come from the plugin options store, never hardcoded.
    $accessToken = (string) get_option('mytrip_widgety_token', '');
    $appId       = (string) get_option('mytrip_widgety_app_id', '');
    if ( $accessToken === '' || $appId === '' ) {
        return ''; // Widgety not configured — render nothing.
    }
    $apiUrl = 'https://www.widgety.co.uk/api/cruises.json?token='. $accessToken .'&app_id='. $appId . '&ship=sylvia-earle';
    $result = mytrip_http_request($apiUrl, 'GET', null, [
        'Authorization: Bearer ' . $accessToken,
        'App_id: ' . $appId,
        'Accept: application/json;api_version=2'
    ], 30);
    $response = $result['body'];

    // Comprobar si hubo errores
    if ($result['error'] !== '') {
        echo 'Error:' . esc_html( $result['error'] );
    }
    
    // Decodificar el JSON
    $data = json_decode($response, true);
    
    // Ordenar los cruceros por fecha de inicio (del m�s cercano al m�s lejano)
    usort($data['cruises'], function($a, $b) {
        return strtotime($a['starts_on']) - strtotime($b['starts_on']);
    });
        
        // Generar la tabla HTML
        $table = '<table border="1" cellpadding="10">';
        $table .= '<tr>';
        $table .= '<th>Cruise Name</th>';
        $table .= '<th>Nights</th>';
        $table .= '<th>Start</th>';
        $table .= '<th>End</th>';
        $table .= '<th>Start Date</th>';
        $table .= '<th>End Date</th>';
        $table .= '<th>Cruise Only Price</th>';
        $table .= '<th>Balcony Price</th>';
        $table .= '<th>Suite Price</th>';
        $table .= '<th>Official Link</th>';
        $table .= '</tr>';
        
        foreach ($data['cruises'] as $cruise) {
            // Formatear las fechas
            $start_date = DateTime::createFromFormat('Y-m-d\TH:i:s.u\Z', $cruise['starts_on'])->format('M d, Y');
            $end_date = DateTime::createFromFormat('Y-m-d\TH:i:s.u\Z', $cruise['ends_on'])->format('M d, Y');
            
            // Formatear los precios
            $cruise_only_price = '$' . number_format((float)$cruise['cruise_only_price'], 2);
            $balcony_price = '$' . number_format((float)$cruise['balcony_price'], 2);
            $suite_price = '$' . number_format((float)$cruise['suite_price'], 2);
            
            $table .= '<tr>';
            $table .= '<td>' . esc_html($cruise['name'] ?? '') . '</td>';
            $table .= '<td>' . esc_html((string) ($cruise['cruise_nights'] ?? '')) . '</td>';
            $table .= '<td>' . esc_html($cruise['starts_at'] ?? '') . '</td>';
            $table .= '<td>' . esc_html($cruise['ends_at'] ?? '') . '</td>';
            $table .= '<td>' . esc_html($start_date) . '</td>';
            $table .= '<td>' . esc_html($end_date) . '</td>';
            $table .= '<td>' . esc_html($cruise_only_price) . '</td>';
            $table .= '<td>' . esc_html($balcony_price) . '</td>';
            $table .= '<td>' . esc_html($suite_price) . '</td>';
            $table .= '<td><a href="' . esc_url($cruise['official_link'] ?? '') . '">View More</a></td>';
            $table .= '</tr>';
        }
        
        $table .= '</table>';
    return $table;
}