<?php
/**
 * Elementor bridge — detect Elementor and point the owner at it, mirroring the
 * Cruise Booking Engine plugin bridge. The theme only *builds* Elementor pages
 * when the owner picks the Elementor builder AND Elementor is active; everything
 * here is detection + links + cache housekeeping, never a hard dependency.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Elementor loaded and ready (its API is available). */
function mytrip_cruise_elementor_active(): bool {
	return defined( 'ELEMENTOR_VERSION' ) || did_action( 'elementor/loaded' ) > 0;
}

/** Elementor present on disk (installed, possibly inactive). */
function mytrip_cruise_elementor_installed(): bool {
	return file_exists( WP_PLUGIN_DIR . '/elementor/elementor.php' );
}

/**
 * Where to send the owner to make Elementor usable: the Plugins screen to
 * activate it if it's installed, otherwise the plugin-install search so they
 * can add it. (Free plugin from wordpress.org, same flow as any other.)
 */
function mytrip_cruise_elementor_action_url(): string {
	if ( mytrip_cruise_elementor_installed() ) {
		return self_admin_url( 'plugins.php' );
	}
	return self_admin_url( 'plugin-install.php?tab=search&type=term&s=' . rawurlencode( 'Elementor Website Builder' ) );
}

/** Human label for the action the owner needs to take. */
function mytrip_cruise_elementor_action_label(): string {
	return mytrip_cruise_elementor_installed()
		? __( 'Activate Elementor', 'mytrip-cruise' )
		: __( 'Install Elementor', 'mytrip-cruise' );
}

/** Elementor's running version, or a safe floor for the meta stamp. */
function mytrip_cruise_elementor_version(): string {
	return defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0';
}

/**
 * Ask Elementor to drop its generated CSS so freshly built pages regenerate
 * their styles on the next view. No-op when Elementor isn't loaded.
 */
function mytrip_cruise_elementor_regen_css(): void {
	if ( class_exists( '\Elementor\Plugin' )
		&& isset( \Elementor\Plugin::$instance )
		&& isset( \Elementor\Plugin::$instance->files_manager ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
}
