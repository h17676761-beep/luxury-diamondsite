<?php 

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

add_shortcode( 'mytrip_failed_adding_to_cart_message', 'mytrip_show_failure_message' );
add_shortcode( 'gbe_failed_adding_to_cart_message', 'mytrip_show_failure_message' );
 // Legacy alias
function mytrip_show_failure_message() {
    $checkout_url = isset( $_COOKIE['mytrip_settings_routes']['checkout'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['mytrip_settings_routes']['checkout'] ) ) : '';
    $html = '';
    $html .= "
    <div style='float: right;'>
    <div class='mytrip_frm_message' style='float: right;color:#ff2626;margin:5px 0 15px;font-size:14px;-moz-border-radius:4px;
                                        -webkit-border-radius:4px;border-radius:4px;padding:15px;margin-bottom:5px;border:1px solid
                                         #D6E9C6;background-color:#ff8787;color:#d60b0b;border-radius:4px;'>
    <p>Sorry, this item couldn't be added to cart</p>
    </div>
    </div>";
    return $html;
}

?>