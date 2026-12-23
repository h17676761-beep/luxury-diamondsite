<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mytrip_cruise_apply_branding( array $brand ): void {
	// Site identity.
	if ( isset( $brand['company_name'] ) && '' !== $brand['company_name'] ) {
		update_option( 'blogname', sanitize_text_field( $brand['company_name'] ) );
	}
	if ( isset( $brand['tagline'] ) ) {
		update_option( 'blogdescription', sanitize_text_field( $brand['tagline'] ) );
	}
	// Logo.
	if ( ! empty( $brand['logo_id'] ) ) {
		set_theme_mod( 'custom_logo', (int) $brand['logo_id'] );
	}
	// Colors → user Global Styles (merge only teal/deep/brass).
	$map = array(
		'teal'  => isset( $brand['primary'] )   ? sanitize_hex_color( $brand['primary'] )   : '',
		'deep'  => isset( $brand['dark_band'] ) ? sanitize_hex_color( $brand['dark_band'] ) : '',
		'brass' => isset( $brand['accent'] )    ? sanitize_hex_color( $brand['accent'] )    : '',
	);
	$map = array_filter( $map ); // drop empties
	if ( empty( $map ) ) {
		return;
	}

	$post_id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
	if ( ! $post_id ) {
		return;
	}
	$post = get_post( $post_id );
	if ( ! $post ) {
		return;
	}
	$raw = (string) $post->post_content;
	if ( '' === trim( $raw ) ) {
		$data = array(
			'version'                   => 2,
			'isGlobalStylesUserThemeJSON' => true,
		);
	} else {
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			// Unparsable existing record: never overwrite the user's data.
			return;
		}
	}
	if ( ! isset( $data['settings']['color']['palette'] ) || ! is_array( $data['settings']['color']['palette'] ) ) {
		$data['settings']['color']['palette'] = array();
	}
	$palette = $data['settings']['color']['palette'];

	// Human names for the three slugs, matching theme.json.
	$names = array( 'teal' => 'Slate (primary)', 'deep' => 'Slate dark (bands)', 'brass' => 'Champagne (metallic accent)' );
	foreach ( $map as $slug => $hex ) {
		$found = false;
		foreach ( $palette as &$entry ) {
			if ( isset( $entry['slug'] ) && $entry['slug'] === $slug ) {
				$entry['color'] = $hex;
				$found          = true;
				break;
			}
		}
		unset( $entry );
		if ( ! $found ) {
			$palette[] = array( 'slug' => $slug, 'color' => $hex, 'name' => $names[ $slug ] );
		}
	}
	$data['settings']['color']['palette'] = $palette;

	$result = wp_update_post(
		array(
			'ID'           => $post_id,
			'post_content' => wp_slash( wp_json_encode( $data ) ),
		),
		true
	);
	if ( ! $result || is_wp_error( $result ) ) {
		return;
	}
	WP_Theme_JSON_Resolver::clean_cached_data();
}
