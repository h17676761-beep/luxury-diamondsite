<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
// Archivo: config.php

// SECURITY: Widgety credentials come from the plugin options (configurable in the
// admin), never hardcoded in source. Empty when Widgety is not configured/used.
if ( ! defined('MYTRIP_WIDGETY_ACCESS_TOKEN') ) {
    define('MYTRIP_WIDGETY_ACCESS_TOKEN', (string) get_option('mytrip_widgety_token', ''));
}
if ( ! defined('MYTRIP_WIDGETY_APP_ID') ) {
    define('MYTRIP_WIDGETY_APP_ID', (string) get_option('mytrip_widgety_app_id', ''));
}
?>
