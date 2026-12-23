<?php 

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

add_shortcode( 'mytrip_product_successfully_added_to_cart', 'mytrip_show_success_message' );
add_shortcode( 'gbe_product_successfully_added_to_cart', 'mytrip_show_success_message' );
 // Legacy alias
function mytrip_show_success_message() {
    $checkout_url = isset( $_COOKIE['mytrip_settings_routes']['checkout'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['mytrip_settings_routes']['checkout'] ) ) : '';
    $items_count = isset( $_SESSION['amount_of_items_in_cart'] ) ? sanitize_text_field( (string) $_SESSION['amount_of_items_in_cart'] ) : '';
    $html = '';
    $html .= "
    <div style='float: right;'>
    <div class='mytrip_frm_message' style='float: right;color:#468847;margin:5px 0 15px;font-size:14px;-moz-border-radius:4px;-webkit-border-radius:4px;border-radius:4px;padding:15px;margin-bottom:5px;border:1px solid #D6E9C6;background-color:#DFF0D8;color:#468847;border-radius:4px;'>
    <p>You have ". esc_html( $items_count ) ." items in your cart</p>
    <div class='mytrip-button-wrapper mytrip-alignleft'>
    
    <a class='mytrip-button button-flat mytrip-button-default-size button-custom button-1 mytrip-button-default-span mytrip-button-default-type' target='_self' href='". esc_url( '/' . ltrim( $checkout_url, '/' ) ) ."'  style='text-decoration:none' >
    <span class='mytrip-button-text'>Proceed to payment</span>
    </a>
    </div>
    </div>
    </div>";
    return $html;
}
?>