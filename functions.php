<?php
/**
 * MyTrip Cruise theme — setup and assets.
 *
 * Presentation only. All cruise data (boats, departures, prices) comes from the
 * MyTrip.AI Cruise Booking Engine plugin. This theme styles that output and
 * ships the search form pre-placed so the site works on activation.
 *
 * @package MyTripCruise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mytrip_cruise_setup' ) ) {
	function mytrip_cruise_setup() {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
	}
}
add_action( 'after_setup_theme', 'mytrip_cruise_setup' );

/**
 * Fonts (Fraunces + Plus Jakarta Sans) and the theme stylesheet.
 * Google Fonts for development; production should self-host the .woff2 subsets.
 */
if ( ! function_exists( 'mytrip_cruise_assets' ) ) {
	function mytrip_cruise_assets() {
		// Cormorant Garamond ~ Canela (high-contrast display serif); Jost ~ Century Gothic (geometric sans).
		wp_enqueue_style(
			'mytrip-cruise-fonts',
			'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap',
			array(),
			null
		);
		wp_enqueue_style(
			'mytrip-cruise-style',
			get_stylesheet_uri(),
			array( 'mytrip-cruise-fonts' ),
			wp_get_theme()->get( 'Version' )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'mytrip_cruise_assets' );
add_action( 'enqueue_block_editor_assets', 'mytrip_cruise_assets' );

/** Load theme PHP modules (wizard, builder, branding, plugin bridge). */
foreach ( array( 'helpers', 'plugin-bridge', 'elementor-bridge', 'branding', 'builder', 'builder-elementor', 'setup-wizard' ) as $mytrip_cruise_module ) {
	$mytrip_cruise_file = get_theme_file_path( "inc/{$mytrip_cruise_module}.php" );
	if ( is_readable( $mytrip_cruise_file ) ) {
		require_once $mytrip_cruise_file;
	}
}
unset( $mytrip_cruise_module, $mytrip_cruise_file );
