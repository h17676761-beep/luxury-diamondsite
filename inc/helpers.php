<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

const MYTRIP_CRUISE_SETUP_OPTION = 'mytrip_cruise_setup';

function mytrip_cruise_get_setup(): array {
	$data = get_option( MYTRIP_CRUISE_SETUP_OPTION, array() );
	return is_array( $data ) ? $data : array();
}

function mytrip_cruise_update_setup( array $patch ): void {
	update_option( MYTRIP_CRUISE_SETUP_OPTION, array_merge( mytrip_cruise_get_setup(), $patch ) );
}

/**
 * Replace {{key}} tokens in block markup. The caller passes a COMPLETE token
 * map (wizard inputs already merged over defaults in the Builder), so empty
 * strings are intentional. Any token left unresolved is stripped so a literal
 * {{...}} can never reach the front end.
 */
function mytrip_cruise_fill_tokens( string $markup, array $tokens ): string {
	$pairs = array();
	foreach ( $tokens as $key => $value ) {
		$pairs[ '{{' . $key . '}}' ] = (string) $value;
	}
	$out = strtr( $markup, $pairs );
	return preg_replace( '/\{\{[a-z0-9_]+\}\}/i', '', $out );
}

add_action( 'init', function () {
	register_block_pattern_category( 'mytrip-cruise', array( 'label' => __( 'MyTrip Cruise', 'mytrip-cruise' ) ) );
} );
