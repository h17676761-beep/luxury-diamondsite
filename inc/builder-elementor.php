<?php
/**
 * Elementor page builder — produces _elementor_data for the same 5 pages the
 * Gutenberg builder makes, from the same token map and the same plugin
 * shortcodes. Classic section/column/widget model (spike-proven valid in both
 * the Elementor editor and the front end). Pages render through the theme's own
 * FSE templates via the_content, so header/footer/nav and full-width behaviour
 * match the Gutenberg build; full-bleed bands use stretch_section.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* -------------------------------------------------------------------------
 * Element helpers. Every element needs a unique id + elType; widgets add a
 * widgetType; unknown settings keys are ignored by Elementor, so a couple of
 * colour keys are set belt-and-braces across control-name variants.
 * ---------------------------------------------------------------------- */

const MYTRIP_EL_SERIF = 'Cormorant Garamond';
const MYTRIP_EL_AQUA  = '#A9D6DA'; // teal-bright: accents on dark
const MYTRIP_EL_INK   = '#20262B'; // ink: body headings
const MYTRIP_EL_DIM   = '#C7CED2'; // muted light text on dark bands

function mytrip_el_id(): string {
	static $n = 0;
	$n++;
	return substr( md5( 'mytrip-el-' . $n . '-' . wp_rand() ), 0, 7 );
}

function mytrip_el_heading( string $text, string $tag = 'h2', string $align = 'left', string $color = '', int $size = 0 ): array {
	$s = array(
		'title'                  => $text,
		'header_size'            => $tag,
		'align'                  => $align,
		'typography_typography'  => 'custom',
		'typography_font_family' => MYTRIP_EL_SERIF,
		'typography_font_weight' => '500',
	);
	if ( '' !== $color ) { $s['title_color'] = $color; }
	if ( $size > 0 ) { $s['typography_font_size'] = array( 'unit' => 'px', 'size' => $size, 'sizes' => array() ); }
	return array( 'id' => mytrip_el_id(), 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => $s, 'elements' => array() );
}

function mytrip_el_eyebrow( string $text, string $align = 'left', string $color = '' ): array {
	$s = array(
		'editor'                     => '<p>' . esc_html( $text ) . '</p>',
		'align'                      => $align,
		'_css_classes'               => 'eyebrow',
		'typography_typography'      => 'custom',
		'typography_font_size'       => array( 'unit' => 'px', 'size' => 12, 'sizes' => array() ),
		'typography_font_weight'     => '500',
		'typography_text_transform'  => 'uppercase',
		'typography_letter_spacing'  => array( 'unit' => 'px', 'size' => 2, 'sizes' => array() ),
	);
	if ( '' !== $color ) { $s['text_color'] = $color; }
	return array( 'id' => mytrip_el_id(), 'elType' => 'widget', 'widgetType' => 'text-editor', 'settings' => $s, 'elements' => array() );
}

function mytrip_el_text( string $html, string $align = 'left', string $color = '' ): array {
	$s = array( 'editor' => '<p>' . $html . '</p>', 'align' => $align );
	if ( '' !== $color ) { $s['text_color'] = $color; }
	return array( 'id' => mytrip_el_id(), 'elType' => 'widget', 'widgetType' => 'text-editor', 'settings' => $s, 'elements' => array() );
}

function mytrip_el_shortcode( string $shortcode ): array {
	return array( 'id' => mytrip_el_id(), 'elType' => 'widget', 'widgetType' => 'shortcode', 'settings' => array( 'shortcode' => $shortcode ), 'elements' => array() );
}

function mytrip_el_button( string $text, string $url, string $align = 'left', string $bg = '#425563', bool $full = false ): array {
	$s = array(
		'text'                     => $text,
		'align'                    => $align,
		'link'                     => array( 'url' => $url, 'is_external' => '', 'nofollow' => '' ),
		// Colour keys across Elementor versions/variants (extras are ignored).
		'background_color'         => $bg,
		'button_background_color'  => $bg,
		'button_text_color'        => '#ffffff',
		'text_color'               => '#ffffff',
		'border_radius'            => array( 'unit' => 'px', 'top' => 2, 'right' => 2, 'bottom' => 2, 'left' => 2, 'isLinked' => true ),
		'typography_typography'    => 'custom',
		'typography_text_transform'=> 'uppercase',
		'typography_letter_spacing'=> array( 'unit' => 'px', 'size' => 2, 'sizes' => array() ),
		'typography_font_size'     => array( 'unit' => 'px', 'size' => 13, 'sizes' => array() ),
	);
	if ( $full ) { $s['width'] = '100'; }
	return array( 'id' => mytrip_el_id(), 'elType' => 'widget', 'widgetType' => 'button', 'settings' => $s, 'elements' => array() );
}

function mytrip_el_image( string $url ): array {
	return array( 'id' => mytrip_el_id(), 'elType' => 'widget', 'widgetType' => 'image', 'settings' => array(
		'image'      => array( 'url' => $url, 'id' => '' ),
		'image_size' => 'full',
		'align'      => 'center',
	), 'elements' => array() );
}

function mytrip_el_column( array $widgets, float $size = 100, array $settings = array() ): array {
	$base = array( '_column_size' => (int) round( $size ), '_inline_size' => $size );
	return array( 'id' => mytrip_el_id(), 'elType' => 'column', 'settings' => array_merge( $base, $settings ), 'elements' => $widgets );
}

function mytrip_el_section( array $columns, array $settings = array() ): array {
	return array( 'id' => mytrip_el_id(), 'elType' => 'section', 'settings' => $settings, 'elements' => $columns );
}

/** Section settings for a padded band (px padding, linked off). */
function mytrip_el_pad( int $top, int $bottom, int $x = 20 ): array {
	return array( 'padding' => array( 'unit' => 'px', 'top' => $top, 'bottom' => $bottom, 'left' => $x, 'right' => $x, 'isLinked' => false ) );
}

/** Section settings for a full-bleed cover (bg image + dark overlay + min-height). */
function mytrip_el_cover( string $image_url, int $vh ): array {
	return array(
		'stretch_section'               => 'section-stretched',
		'layout'                        => 'full_width',
		'height'                        => 'min-height',
		'custom_height'                 => array( 'unit' => 'vh', 'size' => $vh, 'sizes' => array() ),
		'content_position'              => 'middle',
		'background_background'         => 'classic',
		'background_image'              => array( 'url' => $image_url, 'id' => '' ),
		'background_position'           => 'center center',
		'background_size'               => 'cover',
		'background_overlay_background' => 'classic',
		'background_overlay_color'      => MYTRIP_EL_INK,
		'background_overlay_opacity'    => array( 'unit' => 'px', 'size' => 0.6, 'sizes' => array() ),
		'padding'                       => array( 'unit' => 'px', 'top' => 80, 'bottom' => 80, 'left' => 20, 'right' => 20, 'isLinked' => false ),
	);
}

/* -------------------------------------------------------------------------
 * Pages. Each returns a list of top-level sections (the _elementor_data).
 * ---------------------------------------------------------------------- */

function mytrip_cruise_elementor_pages( array $tokens ): array {
	$t        = static function ( string $k, string $d = '' ) use ( $tokens ): string {
		$v = isset( $tokens[ $k ] ) ? (string) $tokens[ $k ] : '';
		return '' !== trim( $v ) ? $v : $d;
	};
	$primary  = $t( 'primary', '#425563' );
	$dark     = $t( 'dark_band', '#3A4A57' );
	$accent   = $t( 'accent', '#C2A878' );
	$theme    = get_stylesheet_directory_uri();
	$cta_url  = $t( 'cta_url', home_url( '/' ) );

	return array(
		'home'           => mytrip_cruise_elementor_home( $t, $primary, $dark, $accent, $theme, $cta_url ),
		'search-results' => mytrip_cruise_elementor_results( $primary, $accent ),
		'boat-details'   => mytrip_cruise_elementor_details( $primary, $accent ),
		'about'          => mytrip_cruise_elementor_about( $t, $accent ),
		'contact'        => mytrip_cruise_elementor_contact( $t, $primary, $accent ),
	);
}

function mytrip_cruise_elementor_home( callable $t, string $primary, string $dark, string $accent, string $theme, string $cta_url ): array {
	// 1. HERO — cover + horizontal search form (framed by the theme's .search-topbar).
	$hero_search = mytrip_el_shortcode( '[mytrip-search-form layout="horizontal"]' );
	$hero_search['settings']['_css_classes'] = 'search-topbar mytrip-hero__search';
	$hero = mytrip_el_section(
		array( mytrip_el_column( array(
			mytrip_el_eyebrow( $t( 'tagline', 'Small-ship expedition cruises' ), 'center', MYTRIP_EL_AQUA ),
			mytrip_el_heading( $t( 'company_name', 'Your Cruise Company' ), 'h1', 'center', '#ffffff', 56 ),
			mytrip_el_text( '<span style="font-family:' . MYTRIP_EL_SERIF . ';font-size:34px;line-height:1">in quiet luxury</span>', 'center', '#ffffff' ),
			$hero_search,
		) ) ),
		mytrip_el_cover( $t( 'hero_image_url', $theme . '/assets/img/hero-default.jpg' ), 88 )
	);

	// 2. INTRO — centered.
	$intro = mytrip_el_section(
		array( mytrip_el_column( array(
			mytrip_el_eyebrow( 'A different way to see the islands', 'center', $accent ),
			mytrip_el_heading( 'Fewer guests, closer wildlife, every detail considered', 'h2', 'center', MYTRIP_EL_INK, 36 ),
		) ) ),
		mytrip_el_pad( 90, 50 )
	);

	// 3. MEDIA-TEXT — ship.
	$feature = mytrip_el_section(
		array(
			mytrip_el_column( array(
				mytrip_el_eyebrow( 'The fleet', 'left', $accent ),
				mytrip_el_heading( $t( 'featured_ship_name', 'Our vessel' ), 'h2', 'left', MYTRIP_EL_INK, 36 ),
				mytrip_el_text( $t( 'featured_ship_copy', 'Describe your flagship vessel here.' ), 'left', '#5E6B75' ),
				mytrip_el_button( 'Explore the ship', $cta_url, 'left', $primary ),
			), 50, array( 'content_position' => 'center' ) ),
			mytrip_el_column( array( mytrip_el_image( $theme . '/assets/img/feature-ship.jpg' ) ), 50 ),
		),
		array_merge( array( 'gap' => 'wide' ), mytrip_el_pad( 60, 60, 0 ) )
	);

	// 4. LIFE-ABOARD heading + 5. image strip (3 cols × 2 rows via stacked image widgets).
	$life_head = mytrip_el_section(
		array( mytrip_el_column( array(
			mytrip_el_eyebrow( 'Life aboard', 'center', $accent ),
			mytrip_el_heading( 'Space to breathe, at sea', 'h2', 'center', MYTRIP_EL_INK, 36 ),
		) ) ),
		mytrip_el_pad( 90, 40 )
	);
	$strip = mytrip_el_section(
		array(
			mytrip_el_column( array( mytrip_el_image( $theme . '/assets/img/life-aboard-1.jpg' ), mytrip_el_image( $theme . '/assets/img/life-aboard-4.jpg' ) ), 33.33 ),
			mytrip_el_column( array( mytrip_el_image( $theme . '/assets/img/life-aboard-2.jpg' ), mytrip_el_image( $theme . '/assets/img/life-aboard-5.jpg' ) ), 33.33 ),
			mytrip_el_column( array( mytrip_el_image( $theme . '/assets/img/life-aboard-3.jpg' ), mytrip_el_image( $theme . '/assets/img/life-aboard-6.jpg' ) ), 33.33 ),
		),
		array( 'stretch_section' => 'section-stretched', 'layout' => 'full_width', 'gap' => 'narrow', 'padding' => array( 'unit' => 'px', 'top' => 0, 'bottom' => 0, 'left' => 0, 'right' => 0, 'isLinked' => true ) )
	);

	// 6. DARK BAND — why sail (3 cols).
	$cards   = array(
		array( 'Real availability', 'Every sailing shown is a real, dated departure with a live price — never a brochure guess.' ),
		array( 'Small ships only', 'Expedition yachts and catamarans, not crowded liners — close to the wildlife, light on the islands.' ),
		array( 'Request, then confirm', 'Send a request and a specialist confirms your cabin and dates personally. No surprises at checkout.' ),
	);
	$columns = array();
	foreach ( $cards as $c ) {
		$columns[] = mytrip_el_column( array(
			mytrip_el_heading( $c[0], 'h3', 'left', MYTRIP_EL_AQUA, 20 ),
			mytrip_el_text( $c[1], 'left', MYTRIP_EL_DIM ),
		), 33.33 );
	}
	$band = mytrip_el_section( $columns, array_merge(
		array( 'stretch_section' => 'section-stretched', 'gap' => 'wide', 'background_background' => 'classic', 'background_color' => $dark ),
		mytrip_el_pad( 100, 100 )
	) );

	// 7. CTA — cover.
	$cta = mytrip_el_section(
		array( mytrip_el_column( array(
			mytrip_el_eyebrow( 'Your voyage awaits', 'center', MYTRIP_EL_AQUA ),
			mytrip_el_heading( 'Find the sailing that is yours', 'h2', 'center', '#ffffff', 36 ),
			mytrip_el_button( 'Search cruises', $cta_url, 'center', $primary ),
		) ) ),
		mytrip_el_cover( $theme . '/assets/img/cta.jpg', 60 )
	);

	return array( $hero, $intro, $feature, $life_head, $strip, $band, $cta );
}

function mytrip_cruise_elementor_results( string $primary, string $accent ): array {
	// Horizontal search bar carries the theme's .search-topbar frame so both
	// builders render the top bar identically (white card + re-branded buttons).
	$search = mytrip_el_shortcode( '[mytrip-search-form layout="horizontal"]' );
	$search['settings']['_css_classes'] = 'search-topbar';

	// Full-width header band + horizontal search bar across the top.
	$head = mytrip_el_section(
		array( mytrip_el_column( array(
			mytrip_el_eyebrow( 'Set sail', 'left', $accent ),
			mytrip_el_heading( 'Available sailings', 'h1', 'left', MYTRIP_EL_INK, 40 ),
			$search,
		) ) ),
		array_merge( array( 'stretch_section' => 'section-stretched', 'background_background' => 'classic', 'background_color' => '#F3F5F6' ), mytrip_el_pad( 56, 44 ) )
	);
	// Results take the full width (refine form lives in the top bar).
	$body = mytrip_el_section(
		array(
			mytrip_el_column( array( mytrip_el_shortcode( '[mytrip_search_results]' ) ) ),
		),
		array_merge( array( 'stretch_section' => 'section-stretched' ), mytrip_el_pad( 56, 90 ) )
	);
	return array( $head, $body );
}

function mytrip_cruise_elementor_details( string $primary, string $accent ): array {
	// Full-bleed banner (plugin carousel).
	$banner = mytrip_el_section(
		array( mytrip_el_column( array( mytrip_el_shortcode( '[mytrip-boat-banner-photos]' ) ) ) ),
		array( 'stretch_section' => 'section-stretched', 'layout' => 'full_width', 'padding' => array( 'unit' => 'px', 'top' => 0, 'bottom' => 0, 'left' => 0, 'right' => 0, 'isLinked' => true ) )
	);

	// Main column: stacked sections.
	$block = static function ( string $eyebrow, string $heading, string $shortcode, string $accent, string $anchor = '' ) {
		$widgets = array( mytrip_el_eyebrow( $eyebrow, 'left', $accent ) );
		if ( '' !== $heading ) {
			$h = mytrip_el_heading( $heading, 'h2', 'left', MYTRIP_EL_INK, 32 );
			if ( '' !== $anchor ) { $h['settings']['_element_id'] = $anchor; }
			$widgets[] = $h;
		}
		$widgets[] = mytrip_el_shortcode( $shortcode );
		return $widgets;
	};
	// Each section is its own full-width band; backgrounds alternate white /
	// cloud-grey (the page bg) for visual rhythm. No sticky aside (that needs
	// Elementor Pro and reads badly as a narrow column).
	$defs = array(
		array( 'The ship', 'About this ship', '[mytrip_boat_description]', '' ),
		array( 'At a glance', 'Vessel specifications', '[mytrip-boat-features]', '' ),
		array( 'Accommodation', 'Cabins & availability', '[mytrip-available-cabins]', 'voyage-cabins' ),
		array( 'When to sail', 'Upcoming departures', '[mytrip-boat-next-departures]', '' ),
		array( 'The voyage', '', '[mytrip-boat-itineraries]', '' ),
		array( 'Layout', 'Deck plans', '[mytrip-boat-deckplans]', '' ),
		array( 'Life aboard', 'Gallery', '[mytrip-boat-gallery]', '' ),
		array( 'Your voyage covers', "What's included", '[mytrip_boat_included]', '' ),
		array( 'Plan ahead', 'Not included', '[mytrip_boat_not_included]', '' ),
		array( 'On board', 'Facilities', '[mytrip-boat-facilities]', '' ),
		array( 'Good to know', 'Policies', '[mytrip-boat-policies]', '' ),
	);
	$sections = array( $banner );
	foreach ( $defs as $i => $d ) {
		$settings = array_merge( array( 'stretch_section' => 'section-stretched' ), mytrip_el_pad( 48, 48 ) );
		if ( 1 === $i % 2 ) {
			$settings['background_background'] = 'classic';
			$settings['background_color']      = '#FFFFFF';
		}
		$sections[] = mytrip_el_section(
			array( mytrip_el_column( $block( $d[0], $d[1], $d[2], $accent, $d[3] ) ) ),
			$settings
		);
	}
	return $sections;
}

function mytrip_cruise_elementor_about( callable $t, string $accent ): array {
	return array( mytrip_el_section(
		array( mytrip_el_column( array(
			mytrip_el_eyebrow( 'About us', 'left', $accent ),
			mytrip_el_heading( $t( 'company_name', 'Your Cruise Company' ), 'h2', 'left', MYTRIP_EL_INK, 36 ),
			mytrip_el_text( $t( 'company_about', 'Tell your guests who you are and what makes your voyages special.' ), 'left', '#5E6B75' ),
		) ) ),
		mytrip_el_pad( 56, 72 )
	) );
}

function mytrip_cruise_elementor_contact( callable $t, string $primary, string $accent ): array {
	$email = $t( 'company_email', '' );
	$phone = $t( 'company_phone', '' );
	$lines = '<strong>Email:</strong> ' . esc_html( $email );
	if ( '' !== $phone ) { $lines .= '<br><strong>Phone:</strong> ' . esc_html( $phone ); }
	$widgets = array(
		mytrip_el_eyebrow( 'Get in touch', 'left', $accent ),
		mytrip_el_heading( $t( 'company_name', 'Your Cruise Company' ), 'h2', 'left', MYTRIP_EL_INK, 36 ),
	);
	$address = $t( 'company_address', '' );
	if ( '' !== $address ) { $widgets[] = mytrip_el_text( esc_html( $address ), 'left', '#5E6B75' ); }
	$widgets[] = mytrip_el_text( $lines, 'left', MYTRIP_EL_INK );
	if ( '' !== $email ) { $widgets[] = mytrip_el_button( 'Email us', 'mailto:' . $email, 'left', $primary ); }
	return array( mytrip_el_section( array( mytrip_el_column( $widgets ) ), mytrip_el_pad( 56, 72 ) ) );
}

/* -------------------------------------------------------------------------
 * Meta set / clear.
 * ---------------------------------------------------------------------- */

/** Write Elementor post meta for a page from its data array. Returns the JSON stored. */
function mytrip_cruise_elementor_apply( int $post_id, array $data ): string {
	$json = (string) wp_json_encode( $data );
	// _elementor_data must be stored slashed (Elementor unslashes on read).
	update_post_meta( $post_id, '_elementor_data', wp_slash( $json ) );
	update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $post_id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $post_id, '_elementor_version', mytrip_cruise_elementor_version() );
	return $json;
}

/** Remove Elementor meta so WordPress renders post_content (Gutenberg) again. */
function mytrip_cruise_elementor_clear( int $post_id ): void {
	foreach ( array( '_elementor_data', '_elementor_edit_mode', '_elementor_template_type', '_elementor_version', '_elementor_page_settings', '_elementor_css', '_elementor_page_assets', '_elementor_controls_usage' ) as $key ) {
		delete_post_meta( $post_id, $key );
	}
}
