<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
require_once mytrip_get_plugin_url()."inc/submit-inquire.php";
add_shortcode( 'mytrip-date-departures', 'mytrip_show_date_departures' );
add_shortcode( 'gbe-date-departures', 'mytrip_show_date_departures' );
 // Legacy alias
add_action("wp_ajax_mytrip_date_departures", "mytrip_show_date_departures");
add_action("wp_ajax_nopriv_mytrip_date_departures", "mytrip_show_date_departures");
function mytrip_show_date_departures($atts) {
    global $post;

    // This callback serves double duty: shortcode render and AJAX month filter.
    // On the AJAX path verify the nonce the front-end already sends before doing
    // any work, so the endpoint cannot be used to drive vendor API calls at will.
    if ( wp_doing_ajax() ) {
        check_ajax_referer( 'next_departures_nonce', 'nonce' );
    }
    $apiCredentials = mytrip_user_credentials_check();
    mytrip_check_if_routes_are_entered();
    
    $api_credentials = json_decode( $apiCredentials, true );
        
    if(isset($atts["days"])) {
        $days = $atts["days"];
    } elseif(isset($_POST["days"])) {
        $days = sanitize_text_field( wp_unslash( $_POST["days"] ) );
    } else {
        $days = null;
    }
    if(isset($atts["boats"])) {
        $boats = $atts["boats"];
    } else {
        $boats = null;
    }
    if ( isset( $_POST['boats'] ) && ! empty( $_POST['boats'] ) ) {
        $boats = sanitize_text_field( wp_unslash( $_POST['boats'] ) );
    }
    if(isset($atts['start_date'])) {
        if(strtotime($atts['start_date'])<time()) {
            $dateFrom = gmdate('m/d/Y', time());
        } else {
            $dateFrom = $atts['start_date'];
        }
    } else {
        $dateFrom = gmdate('m/d/Y', time());
    }
    
    if(isset($atts['end_date'])) {
        $dateTo = $atts['end_date'];
    } else {
        $dateTo = gmdate('m/d/Y', time() + (3600 * 24 * 30));
    }
    $auth = $api_credentials["auth"];
    
    $headers = array(
        "Token: {$api_credentials['token']}",
        'Content-Type:application/json',
        "REQUEST-TYPE: SEARCH",
        "Authorization: $auth",
    );
    if ( empty( $_POST["boatId"] ) ) {
        $boatId = get_post_meta( $post->ID, '_mytrip_boat_id', true );
        if(!$boatId) {
            if(isset($atts["boat_id"])) {
                $boatId = $atts["boat_id"];
            }
        }
    }else {
        $boatId = sanitize_text_field( wp_unslash( $_POST["boatId"] ) );
    }
    if( ( session_status() !== PHP_SESSION_ACTIVE ) || ( session_status() == 1 ) ) \MyTrip\CruisesStudio\Core\SessionStore::start();
    $post_month = isset( $_POST["month"] ) ? sanitize_text_field( wp_unslash( $_POST["month"] ) ) : '';
    if ( empty( $post_month ) || strlen( $post_month ) < 5 ) {
        $dateFrom = gmdate('m/d/Y', time());
        $dateTo = gmdate('m/d/Y', time() + (3600 * 24 * 30));
    } else {
        $dates = explode(" to ", $post_month);
        $dateFrom = $dates[0];
        $dateTo = $dates[1];
    }
    $minMonth = gmdate("m", time());
    
    $fechaInicial = new \DateTime(gmdate("Y-m-d", time()));
    $fechaFinal = new \DateTime(gmdate("Y-m-d", time() + 3600 * 24 * 365));
    
    $diff = $fechaInicial->diff($fechaFinal);
    $months = ($diff->y * 12) + $diff->m;
    $currentMonth = $minMonth;
    $currentYear = gmdate("Y", time());
    $firstMonthDay = gmdate("m/d/Y", time());
    $lastMonthDay = gmdate("m/t/Y", time());
    $values = [];
    for ($i = 0; $i <= $months; $i++) {
        $dateObj = \DateTime::createFromFormat('!m', $currentMonth);
        $monthName = $dateObj->format('F'); // March
        $values[$firstMonthDay . " to " . $lastMonthDay]=  $monthName . " - " . $currentYear;
        if ($currentMonth == 12) {
            $currentMonth = 1;
            $currentYear++;
        } else {
            $currentMonth++;
        }
        $dateObj = \DateTime::createFromFormat('!m', $currentMonth);
        $monthName = $dateObj->format('F'); // March
        $firstMonthDay = gmdate("m/d/Y", strtotime($monthName . " 01, " . $currentYear));
        $lastMonthDay = gmdate("m/t/Y", strtotime($monthName . " 10," . $currentYear));
    }
    $htmlOptions = "<option value=''>Select a Month</option>";
    if(is_array($values)) {
        foreach($values as $month=>$dates) {
            $htmlOptions .= "<option value='". esc_attr( $month ) ."'>". esc_html( $dates ) ."</option>";
        }
    };
    $body = array(
        'boat_id'=> null,
        'from' => $dateFrom,
        'to' => $dateTo,
        'guests' => 2,
        'boats' => $boats,
        'days' => $days,
        'cabins' => [0=>["adults"=>"2","children"=>[],"min_age"=>17,"whole_number"=>2]]
    );
    if ( ! empty( $_POST['loadGBE'] ) ) {
        $request = json_encode($body, true);
        $url = 'https://reseller.voyageport.com/availability/next-departures';
        $result   = mytrip_http_request($url, 'POST', $request, $headers, 30);
        $response = $result['body'];
        $response = json_decode( $response, true );
    }
    if ( empty( $_POST["loadGBE"] ) ) {
        $htmlToReturn = "<div class='mytrip-next-departures'><h2 class='mytrip_next_departures_title'></h2><input type='hidden' value='$boats' id='txtGBEBoats' />";
    } else if(isset($response['boats'][0]['available_tours']) && is_array($response['boats'][0]['available_tours'])) {
        $nextDeparturesTitle = "Next Departures";
        \MyTrip\CruisesStudio\Frontend\Assets::addInlineScript("jQuery('.gbe_next_departures_title').html('Next departures');");
        $htmlToReturn = "<div class='mytrip-next-departures'>";
    } elseif ( empty( $post_month ) || strlen( $post_month ) < 5 ) {
        \MyTrip\CruisesStudio\Frontend\Assets::addInlineScript("jQuery('.mytrip-next-departures').html('');");
        $htmlToReturn = "<div class='mytrip-next-departures'>";
    } else {
        \MyTrip\CruisesStudio\Frontend\Assets::addInlineScript("jQuery('.mytrip-next-departures table').remove();");
        $htmlToReturn = "<div class='mytrip-next-departures'>
                        <br /><br /><h3 style='display:block;'>There are no trips scheduled during this period.</h3>";
    }
    $nonce = wp_create_nonce("next_departures_nonce");
    if(!isset($_POST["month"])) {
        $htmlToReturn .= '<div class="mytrip-departures-selector" id="mytripDeparturesSelector" data-boat_id="'. $boatId.'" data-nonce="'. $nonce .'">
                        <div class="input-group-prepend">
                            <label class="input-group-text" for="inputMonthSelect01">Monthly Departures</label>
                        </div>
                        <select class="custom-select" id="inputMonthSelect01">
                            '. $htmlOptions .'
                        </select>
                        <button class="btn mytrip-filter-btn" onclick="loadDateDepartures()"><i class="fa fa-search"></i></button>
                        </div>';
        $htmlToReturn .= '<div class="mytrip-next-departures-wrapper">';
    }
    $htmlToReturn .= "<table class='table table-bordered table-hover mytrip-responsive-table' id='mytripNextDeparturesTable'>";
    $htmlToReturn .= "<thead><tr>
                          <th>Boat</th>
                          <th>Tour Name</th>
                          <th class='text-center'>Start Date</th>
                          <th class='text-center'>End Date</th>
                          <th class='text-center'>Spaces Left</th>
                          <th class='text-center'>Price From</th>
                          <th></th>
                          <th style='width:175px;'></th>
                      </tr></thead><tbody>";
    if ( isset( $_COOKIE['mytrip_settings_routes']['boat_summary'] ) && ! empty( $_COOKIE['mytrip_settings_routes']['boat_summary'] ) ) {
        $boat_summary_url = sanitize_text_field( wp_unslash( $_COOKIE['mytrip_settings_routes']['boat_summary'] ) );
    } else {
        
        // get_option() reads the same row through the options cache, so this no longer
        // costs a query on every render, and it returns '' instead of raising a notice
        // when the option has never been saved.
        $result = (string) get_option( 'mytrip_settings_routes', '' );
        setcookie( 'mytrip_settings_routes', $result, time() + (10 * 365 * 24 * 60 * 60), "/" );
        $boat_summary_url = json_decode($result)->boat_summary;
    }
    if(!empty($response) && !empty($response['boats']) && is_array($response['boats'])) {
    for($i=0; $i<count($response['boats']); $i++) {
        if(isset($response['boats'][$i]['available_tours']) && is_array($response['boats'][$i]['available_tours'])) {
            foreach($response['boats'][$i]['available_tours'] as $tour) {
                
                $promoName = "";
                if(is_array($tour["available_cabins"])) {
                    foreach ($tour["available_cabins"] as $cabin_id => $available_cabin) {
                        $min_price = 0;
                        $available += $available_cabin["available"];
                        if($min_price == 0 || $available_cabin["adult_price"]<$min_price) {
                            $min_price = $available_cabin["adult_price"];
                        }
                        if($minBoatPrice == 0 || $available_cabin["adult_price"]<$minBoatPrice) {
                            $minBoatPrice = $available_cabin["adult_price"];
                        }
                        if(isset($available_cabin["promotion"]))
                        {
                            if(isset($available_cabin["promotion"]["adult_price"]) && $available_cabin["promotion"]["adult_price"] > 0) {
                                $min_price = $available_cabin["promotion"]["adult_price"];
                            }
                            if($available_cabin["promotion"]["promotion_name"]) {
                                $promoName = "<span class='mytrip-promo-label'>". $available_cabin["promotion"]["promotion_name"] . "</span>";
                            }
                        }
                    }
                } else {
                    $min_price = $tour["min_price"];
                }
                if($min_price == 0) {
                    $min_price = "--";
                } else {
                    $min_price = "$" . $min_price;
                }
                
                $tour['min_price'] = $min_price;
                $tour['promotion_name'] = $promoName;
                
                $tourToPrint[$tour['departure_date']][$j] = $tour;
                $tourToPrint[$tour['departure_date']][$j]['boat_id'] = $response['boats'][$i]['id'];
                $tourToPrint[$tour['departure_date']][$j]['boat_name'] = $response['boats'][$i]['name'];
                $j++;
            }
        }
    }
    ksort($tourToPrint); 
    
    foreach($tourToPrint as $tourTP) {
        foreach($tourTP as $tour) {
            $htmlToReturn .= "<tr class='tr-date'>
            <td>{$tour['boat_name']}</td>
            <td>{$tour["name"]}</td>
            <td class='text-right'>{$tour["departure_date"]}</td>
            <td class='text-right'>{$tour["arrival_date"]}</td>
            <td class='text-right'>{$tour["available"]}</td>
            <td class='text-right'>{$tour["min_price"]}{$tour['promotion_name']}</td>
            <td><button class='button btn' onclick='showInquireForm(".$tour['boat_id'].", ". $tour["id"] .", \"". $tour["departure_date"] ."\", \"". $tour["arrival_date"] ."\")'>Inquire Now</button></td>
                      </tr>";
        }
    }
    
    } else {
        //return false;
    }
    $htmlToReturn .= "</tbody>";
    $htmlToReturn .= "</table>";
    if(!isset($_POST["month"])) {
        $htmlToReturn .= "</div>";
        $htmlToReturn .= "</div>
    <div class='mytrip-loading hidden'>
        <img src='". plugin_dir_url( __FILE__ ) ."../assets/loading.gif' alt='Loading'/>
        <span>Loading your trip options...</span>
    </div>";
        $htmlToReturn .= do_shortcode(mytrip_rendering_inquire_form());
        // date-departures.js calls .stacktable() and .simpleLoadMore(); both are declared
        // as dependencies so the libraries actually load before it runs.
        wp_enqueue_script( 'mytrip-date-departures', MYTRIP_PLUGIN_URL . 'js/date-departures.js', array( 'jquery', 'mytrip-stacktable', 'mytrip-simple-load-more' ), '969875', true );
    } else {
        echo wp_kses_post( $htmlToReturn );
        wp_die();
    }
    return $htmlToReturn;
}