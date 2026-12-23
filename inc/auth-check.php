<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Reads the stored API credentials row from wp_usermeta directly because the lookup is by meta_key alone, with no user id to hand to get_user_meta().

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
// Start session only if needed, and release lock immediately to avoid blocking concurrent requests
if( !is_admin() && ( session_status() !== PHP_SESSION_ACTIVE ) && !headers_sent() ) {
    \MyTrip\CruisesStudio\Core\SessionStore::start();
    session_write_close();
}
if(!function_exists('mytrip_user_credentials_check')) {
function mytrip_user_credentials_check() {
    $apiCredentials = mytrip_check_api_key_for_validity();
    if(!$apiCredentials ) {
        // Log error instead of displaying it to avoid overlay message
        mytrip_log('MyTrip: API credentials not found or invalid');
        return false;
    }
    return $apiCredentials[0]['meta_value'];
}
}
if(!function_exists('mytrip_check_api_key_for_validity')) {
function mytrip_check_api_key_for_validity() {
    global $wpdb;
    if( !is_admin() && ( session_status() !== PHP_SESSION_ACTIVE ) && !headers_sent() ) {
        \MyTrip\CruisesStudio\Core\SessionStore::start();
        session_write_close();
    }
    
    if(is_multisite()) {
        $apiCredentials = $wpdb->get_results( "SELECT meta_value FROM {$wpdb->base_prefix}usermeta WHERE meta_key = 'mytrip_api_credentials'", ARRAY_A );
    } else {
        $apiCredentials = $wpdb->get_results( "SELECT meta_value FROM {$wpdb->prefix}usermeta WHERE meta_key = 'mytrip_api_credentials'", ARRAY_A );
    }
   
    if( !isset( $apiCredentials ) ) return 1;
    return $apiCredentials;
}
}
if(!function_exists('mytrip_check_if_routes_are_entered')) {
// Retained no-op: the legacy route-cookie gate was removed. Kept because many
// shortcodes and AJAX handlers still call it; it now always returns true.
function mytrip_check_if_routes_are_entered() {
    return true;
}
}
?>