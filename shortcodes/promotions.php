<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
require_once mytrip_get_plugin_url()."inc/submit-inquire.php";
require_once mytrip_get_plugin_url()."inc/submit-request.php";
add_shortcode( 'mytrip-promotions', 'mytrip_promotions' );
add_shortcode( 'gbe-promotions', 'mytrip_promotions' );
 // Legacy alias
add_action("wp_ajax_mytrip_promotions", "mytrip_promotions");
add_action("wp_ajax_nopriv_mytrip_promotions", "mytrip_promotions");
function mytrip_promotions($atts) {

    // Shortcode render and AJAX month/charter filter share this callback. On the
    // AJAX path verify the nonce the front-end already sends before doing any
    // work, so the endpoint cannot be used to drive vendor API calls at will.
    if ( wp_doing_ajax() ) {
        check_ajax_referer( 'next_departures_nonce', 'nonce' );
    }

    global $post;
    $hide_prices = get_option('mytrip_hide_prices', false);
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
        $dateTo = gmdate('m/d/Y', time() + (3600 * 24 * 90));
    }
    
    if(isset($atts['charters']) || (isset($_POST["promo"]) && $_POST["promo"] == "charter")) {
        $charterOnly = true;
        $promoType = "charter";
    } else {
        $charterOnly = false;
        $promoType = "";
    }
    
    
    $auth = $api_credentials["auth"];
    
    $headers = array(
        "Token: {$api_credentials['token']}",
        'Content-Type:application/json',
        "REQUEST-TYPE: SEARCH",
        "Authorization: $auth",
    );
    if(!isset($_POST["boatId"])) {
        $boatId = get_post_meta( $post->ID, '_mytrip_boat_id', true );
        if(!$boatId && isset($atts["boat_id"])) {
            $boatId = $atts["boat_id"];
        } else {
            $boatId = null;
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
    $fechaFinal = new \DateTime(gmdate("Y-m-d", time() + 3600 * 24 * 620));
    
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
        'boat_id'=> $boatId,
        'from' => $dateFrom,
        'to' => $dateTo,
        'guests' => 1,
        'boats' => $boats,
        'cabins' => [0=>["adults"=>"1","children"=>[],"min_age"=>13,"whole_number"=>1]],
        'charterOnly'=>$charterOnly
    );
    if(isset($_POST["loadTable"])) {
    $request = json_encode($body, true);
    $url = 'https://reseller.voyageport.com/availability/promotions';
    $result   = mytrip_http_request($url, 'POST', $request, $headers, 30);
    $response = $result['body'];
    $response = json_decode( $response, true );
    }
    if(isset($_POST)) {
        $htmlToReturn = "<div class='mytrip-next-departures'><h2 class='mytrip_next_departures_title'></h2>";
    } else if(isset($response['boats'][0]['available_tours']) && is_array($response['boats'][0]['available_tours'])) {
        $nextDeparturesTitle = "Promotions";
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
                        </select><input type="hidden" id="inputCharterOnly" value="'. $promoType .'" />
                        <button class="btn mytrip-filter-btn" onclick="loadPromotions()"><i class="fa fa-search"></i></button>
                        </div>';
        $htmlToReturn .= '<div class="mytrip-next-departures-wrapper">';
    }
    $htmlToReturn .= "<table class='table table-bordered table-hover mytrip-responsive-table' id='mytripNextDeparturesTable'>";
    $htmlToReturn .= "<thead><tr>
                          <th>Boat</th>
                          <th>Itinerary</th>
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
    
    $j=0;
    if(isset($response["boats"]) && is_countable($response["boats"])) {
    for($i=0; $i<count($response['boats']); $i++) {
        if(isset($response['boats'][$i]['available_tours']) && is_array($response['boats'][$i]['available_tours'])) {
            foreach($response['boats'][$i]['available_tours'] as $tour) {
                $tourToPrint[$tour['departure_date']][$j] = $tour;
                $tourToPrint[$tour['departure_date']][$j]['boat_id'] = $response['boats'][$i]['id'];
                $tourToPrint[$tour['departure_date']][$j]['boat_name'] = $response['boats'][$i]['name'];
                $j++;
            }
        }
    }
    }
    if(isset($tourToPrint) && is_array($tourToPrint)) {
    ksort($tourToPrint);
    } else {
        $tourToPrint = [];
    }
    
    foreach($tourToPrint as $tourTP) {
        foreach($tourTP as $tour) {
            
            $promoName = "";
            if(is_array($tour["available_cabins"])) {
                $available = 0;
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
                        $rawPromoName = strtolower(trim($available_cabin["promotion"]["promotion_name"]));
                        if($available_cabin["promotion"]["promotion_name"] && $rawPromoName !== 'season price' && $rawPromoName !== 'season_price') {
                            $promoName = "<span class='mytrip-promo-label'>". esc_html( stripslashes($available_cabin["promotion"]["promotion_name"]) ) . "</span>";
                        }
                        if( isset($available_cabin["promotion"]["charter_price"]) && $available_cabin["promotion"]["charter_price"] > 0) {
                            $promoName .= "<small>Charter Price: ". esc_html( (string) $available_cabin["promotion"]["charter_price"] ) ."</small>";
                        }
                    }
                }
            } else {
                $min_price = $tour["min_price"];
            }
            if($min_price == 0) {
                $min_price = "--";
            } else {
                $min_price = "$ " . $min_price;
            }
            $htmlToReturn .= "<tr class='tr-date'>
            <td>". esc_html( (string) $tour['boat_name'] ) ."</td>
            <td>". esc_html( (string) $tour["name"] ) ."</td>
            <td class='text-right'>". esc_html( (string) $tour["departure_date"] ) ."</td>
            <td class='text-right'>". esc_html( (string) $tour["arrival_date"] ) ."</td>
            <td class='text-right'>". esc_html( (string) $available ) ."</td>
            <td class='text-right'>" . ($hide_prices ? '' : esc_html( (string) $min_price ) . " $promoName") . "";
            
            $htmlToReturn .= "</td>
                          <td><button class='button btn' onclick='showInquireForm(".$tour['boat_id'].", ". $tour["id"] .", \"". $tour["departure_date"] ."\", \"". $tour["arrival_date"] ."\")'>Inquire</button></td>
                          <td><button class='button btn' onclick='window.location.href=\"". $boat_summary_url ."&boat_id=". $tour['boat_id'] ."&tour_id=".$tour["id"]."&departure_date=". strtotime($tour["departure_date"]) ."&arrival_date=". strtotime($tour["arrival_date"]) ."&min_price=". $tour["min_price"] ."&from_table=1\"'>". esc_html(get_option('mytrip_select_button_label', 'Select')) ."</button></td>
                      </tr>";
        }
    }
    $htmlToReturn .= "</tbody>";
    $htmlToReturn .= "</table>";
    if(!isset($_POST["loadTable"])) {
        $htmlToReturn .= "</div>";
        $htmlToReturn .= "</div>
    <div class='mytrip-loading hidden'>
        <img src='". plugin_dir_url( __FILE__ ) ."../assets/loading.gif' alt='Loading'/>
        <span>Loading your trip options...</span>
    </div>";
        $htmlToReturn .= do_shortcode(mytrip_rendering_inquire_form());
        // promotions.js calls .stacktable() and .simpleLoadMore(); both are declared
        // as dependencies so the libraries actually load before it runs.
        wp_enqueue_script( 'mytrip-promotions', MYTRIP_PLUGIN_URL . 'js/promotions.js', array( 'jquery', 'mytrip-stacktable', 'mytrip-simple-load-more' ), '9875', true );
    } else {
        echo wp_kses_post( $htmlToReturn );
        wp_die();
    }
    return $htmlToReturn;
}