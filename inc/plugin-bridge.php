<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The booking engine registers [mytrip-search-form]; presence = active+loaded. */
function mytrip_cruise_plugin_active(): bool {
	return shortcode_exists( 'mytrip-search-form' );
}

function mytrip_cruise_results_page_id(): int {
	return (int) get_option( 'mytrip_results_page_id', 0 );
}

function mytrip_cruise_boat_details_page_id(): int {
	return (int) get_option( 'mytrip_boat_details_page_id', 0 );
}

function mytrip_cruise_plugin_wizard_done(): bool {
	return (bool) get_option( 'mytrip_wizard_completed', false );
}
