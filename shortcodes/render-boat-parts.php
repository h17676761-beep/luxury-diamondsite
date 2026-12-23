<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
add_shortcode('mytrip-itinerary', 'mytrip_render_itinerary');
add_shortcode('gbe-itinerary', 'mytrip_render_itinerary');
function mytrip_render_itinerary()
{
    if( ( session_status() !== PHP_SESSION_ACTIVE ) || ( session_status() == 1 ) ) \MyTrip\CruisesStudio\Core\SessionStore::start();
    try {
        $boats = isset( $_SESSION['response'] ) ? map_deep( $_SESSION['response'], 'sanitize_text_field' ) : array();
    } catch( Exception $e ) {
        die( json_encode( array( $e->getMessage(), $e->getFile(), $e->getLine() ) ) );
    }
    $boat_id_param = mytrip_query_param('boat_id');
    if ( '' !== $boat_id_param ) {
        $boat_id = $boat_id_param;
    }
    $_SESSION['boat_id'] = $boat_id_param;
    $tour_id_param = mytrip_query_param('tour_id', null);
    if( null !== $tour_id_param ) {
        $tour_id = $tour_id_param;
        //$the_tour = array_slice(array_filter($the_boat['available_tours'], function ($el) {return $el['id']==$_GET['tour_id'];}), 0, 1)[0];
        $_SESSION['tour_id'] = $tour_id;
    }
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
    
    if( ( session_status() !== PHP_SESSION_ACTIVE ) || ( session_status() == 1 ) ) \MyTrip\CruisesStudio\Core\SessionStore::start();
    
    if( isset( $_SESSION['itinerary_response'] ) ) {
        \MyTrip\CruisesStudio\Core\SessionStore::forget('itinerary_response');
    }
    $body = array(
        'boat_id' => $boat_id,
        'tour_id' => $tour_id
    );
    $url = 'https://reseller.voyageport.com/product/get-itineraries';
    $request = json_encode($body);
    
    $result   = mytrip_http_request($url, 'POST', $request, $headers, 30);
    $response = $result['body'];
    $response = json_decode( $response, true );
    if(is_array($response)) {
        $htmlItinerary = "<div class='mytrip-itineraries'>";
        foreach($response as $itinerary) {
            $htmlItinerary .= "<div class='mytrip-title title mytrip-title-3 mytrip-title-text mytrip-title-size-three' style='margin-top:0px;margin-bottom:31px;'><h3 class='mytrip-tour-name title-heading-left' style='margin:0;color:#222222;'>{$itinerary['tour_name']}</h3></div>";
            //$htmlItinerary .= "<strong>Departure: </strong>{$itinerary['departure_destination']} - <strong>Arrival: </strong>{$itinerary['arrival_destination']}";
            $htmlItinerary .= "<div class='mytrip-itinerary-map'>{$itinerary['map_embed_code']}</div>";
            $htmlItinerary .= "<h4 class='mytrip-itinerary-details'>Day by Day Details</h4>";
            if(isset($itinerary["days"]) && is_array($itinerary["days"])) {
                $totalDays = 1;
                foreach($itinerary["days"] as $day) {
                    $htmlItineraryDayTitle = "";
                    if(is_array($day["activities"]["am"])) {
                        foreach($day["activities"]["am"] as $amActivity) {
                            $htmlItineraryDayTitle .= " - {$amActivity["destination_title"]}";
                        }
                    }
                    if(isset($day["activities"]["pm"]) && is_array($day["activities"]["pm"])) {
                        foreach($day["activities"]["pm"] as $pmActivity) {
                            $htmlItineraryDayTitle .= " - {$pmActivity["destination_title"]}";
                        }
                    }
                    $htmlItinerary .= "<strong class='mytrip-itinerary-day'>Day $totalDays $htmlItineraryDayTitle</strong>";
                    if(is_array($day["activities"]["am"])) {
                        $htmlItinerary .= "<span class='mytrip-itinerary-am'>AM</span>";
                        foreach($day["activities"]["am"] as $amActivity) {
                            $htmlItinerary .= "<span class='mytrip-visitor-point'>{$amActivity["destination_title"]}</span>";
                            $htmlItinerary .= "<p class='mytrip-visitor-point-description'>{$amActivity["destination_description"]}</p>";
                        }
                    }
                    if(isset($day["activities"]["pm"]) && is_array($day["activities"]["pm"])) {
                        $htmlItinerary .= "<span class='mytrip-itinerary-am'>PM</span>";
                        foreach($day["activities"]["pm"] as $pmActivity) {
                            $htmlItinerary .= "<span class='mytrip-visitor-point'>{$pmActivity["destination_title"]}</span>";
                            $htmlItinerary .= "<p class='mytrip-visitor-point-description'>{$pmActivity["destination_description"]}</p>";
                        }
                    }
                    $htmlItinerary .= "<br />";
                    $totalDays++;
                }
            }
            
        }
        $htmlItinerary .= "</div>";
    }
    return $htmlItinerary;
}
?>