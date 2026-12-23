<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
function mytrip_get_widgety_day_by_day()
{
    global $post;
    $accessToken = MYTRIP_WIDGETY_ACCESS_TOKEN;
    $appId = MYTRIP_WIDGETY_APP_ID;
    $boatId = get_post_meta($post->ID, '_mytrip_widgety_boat_id', true);
    $tourId = get_post_meta($post->ID, '_mytrip_widgety_tour_id', true) ?? null;

    if ($tourId) {
        $apiUrl = 'https://www.widgety.co.uk/api/cruises/' . $tourId . '/port_visits.json?token=' . $accessToken . '&app_id=' . $appId;
        $result   = mytrip_http_request($apiUrl, 'GET', null, [
            'Authorization: Bearer ' . $accessToken,
            'App_id: ' . $appId,
            'Accept: application/json;api_version=2'
        ], 30);
        $response = $result['body'];
        if ($result['error'] !== '') {
            echo 'Error:' . esc_html( $result['error'] );
        }

        $data = json_decode($response, true);

        $html = '';
        
        $html .= '<ul class="mytrip-ul">';
        
        $totalDays = count($data); // Total de d�as
        
        foreach ($data as $index => $entry) {
            $dayTitle = 'Day ' . htmlspecialchars($entry['day']) . ' - ' . htmlspecialchars($entry['port']['name']) . ', ' . htmlspecialchars($entry['port']['country']);

            // Si es el �ltimo d�a y el nombre del puerto es 'Day at Sea', cambiar el t�tulo
            if ($index === $totalDays - 1 && htmlspecialchars($entry['port']['name']) === 'Day at Sea') {
                $dayTitle = 'Departure Day - ' . htmlspecialchars($entry['port']['country']);
            }

            $html .= '<li class="mytrip-li">';
            $html .= '<div class="mytrip-day-title">' . esc_html($dayTitle) . '</div>';
            if (isset($entry['arrives_on'])) {
                $html .= '<p class="mytrip-text"><strong>Arrival Date:</strong> ' . mytrip_format_date($entry['arrives_on']) . '</p>';
            }
            if (isset($entry['departs_on'])) {
                $html .= '<p class="mytrip-text"><strong>Departure Date:</strong> ' . mytrip_format_date($entry['departs_on']) . '</p>';
            }
            if (isset($entry['port'])) {
                $html .= '<p class="mytrip-port-summary">' . esc_html($entry['port']['summary']) . '</p>';
            } else {
                $html .= '<p class="mytrip-text"><strong>Location:</strong> N/A</p>';
            }
            if (isset($entry['notes']) && strlen($entry['notes']) > 5) {
                $html .= '<p class="mytrip-text"><strong>Notes:</strong> ' . esc_html($entry['notes']) . '</p>';
            }
            if (isset($entry['images']) && count($entry['images']) > 0) {
                $html .= '<div class="mytrip-photo-grid">';
                foreach ($entry['images'] as $image) {
                    $html .= '<a href="' . esc_url($image['href']) . '" data-lightbox="day-' . esc_attr($entry['day']) . '"><img src="' . esc_url($image['href']) . '" alt="' . esc_attr($image['name'] ?? '') . '"></a>';
                }
                $html .= '</div>';
            }
            $html .= '</li>';
        }

        $html .= '</ul>';

        return $html;
    }
}

function mytrip_format_date($dateString)
{
    $date = new DateTime($dateString);
    return $date->format('M d, Y');
}
