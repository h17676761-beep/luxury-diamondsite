<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Default token copy (used when the owner leaves a field blank). */
function mytrip_cruise_defaults(): array {
	return array(
		'company_name'       => __( 'Your Cruise Company', 'mytrip-cruise' ),
		'tagline'            => __( 'Small-ship expedition cruises', 'mytrip-cruise' ),
		'company_about'      => __( 'Tell your guests who you are and what makes your voyages special.', 'mytrip-cruise' ),
		'company_email'      => get_option( 'admin_email' ),
		'company_phone'      => '',
		'company_address'    => '',
		'featured_ship_name' => __( 'Our vessel', 'mytrip-cruise' ),
		'featured_ship_copy' => __( 'Describe your flagship vessel here.', 'mytrip-cruise' ),
	);
}

/** Resolve a hero image id → url pair, sideloading the bundled default if none chosen. */
function mytrip_cruise_hero_pair( int $hero_image_id ): array {
	if ( $hero_image_id > 0 && wp_get_attachment_url( $hero_image_id ) ) {
		return array( 'id' => $hero_image_id, 'url' => wp_get_attachment_url( $hero_image_id ) );
	}
	// Sideload the bundled default once; cache its id in setup.
	$setup = mytrip_cruise_get_setup();
	if ( ! empty( $setup['default_hero_id'] ) && wp_get_attachment_url( (int) $setup['default_hero_id'] ) ) {
		$id = (int) $setup['default_hero_id'];
		return array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) );
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$src = get_theme_file_path( 'assets/img/hero-default.jpg' );
	$tmp = wp_tempnam( 'mytrip-hero' );
	$copied = @copy( $src, $tmp );
	$id     = $copied ? media_handle_sideload( array( 'name' => 'hero-default.jpg', 'tmp_name' => $tmp ), 0 ) : 0;
	if ( ! $copied || is_wp_error( $id ) ) {
		@unlink( $tmp );
		return array( 'id' => 0, 'url' => get_theme_file_uri( 'assets/img/hero-default.jpg' ) );
	}
	mytrip_cruise_update_setup( array( 'default_hero_id' => (int) $id ) );
	return array( 'id' => (int) $id, 'url' => wp_get_attachment_url( $id ) );
}

/** Rendered pattern content with tokens filled. */
function mytrip_cruise_page_content( string $pattern_slug, array $tokens ): string {
	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $pattern_slug );
	if ( ! $pattern ) {
		return '';
	}
	return mytrip_cruise_fill_tokens( $pattern['content'], $tokens );
}

/**
 * Create-or-update one page, honouring the no-clobber rule. Returns page id
 * (0 on failure).
 *
 * The no-clobber check is builder-aware: a page's "current representation" is
 * its Gutenberg post_content or its Elementor _elementor_data, whichever
 * builder last wrote it ($setup['builders'][$slug]). An unedited page converts
 * cleanly when the owner switches builders; a hand-edited page (hash mismatch)
 * is skipped and left intact, in either builder.
 *
 * @param string     $builder        'gutenberg' or 'elementor'.
 * @param array|null $elementor_data When building Elementor, the _elementor_data array.
 */
function mytrip_cruise_upsert_page( string $slug, string $title, string $template, string $content, int $reuse_id = 0, string $builder = 'gutenberg', ?array $elementor_data = null ): int {
	$setup    = mytrip_cruise_get_setup();
	$is_el    = ( 'elementor' === $builder && is_array( $elementor_data ) );

	$valid = static function ( $candidate ) {
		$post = $candidate ? get_post( $candidate ) : null;
		return ( $post && 'page' === $post->post_type && 'trash' !== $post->post_status ) ? $post : null;
	};

	// Is $post unchanged since WE last wrote it? Compare the representation the
	// recorded builder wrote. For an Elementor page we ALSO require post_content
	// to still be empty (we always write it empty): that catches a Gutenberg edit
	// made while Elementor was deactivated — which fills post_content but leaves
	// the stale _elementor_data untouched — so the owner's edit stays protected.
	$matches_stored = static function ( $post, $prev_hash ) use ( $setup, $slug ) {
		$last = $setup['builders'][ $slug ] ?? 'gutenberg';
		if ( 'elementor' === $last ) {
			return md5( (string) get_post_meta( $post->ID, '_elementor_data', true ) ) === $prev_hash
				&& '' === trim( (string) $post->post_content );
		}
		return md5( (string) $post->post_content ) === $prev_hash;
	};

	$page           = null;
	$wizard_adopted = false;
	if ( $reuse_id && ( $found = $valid( $reuse_id ) ) ) {
		$page           = $found;
		$wizard_adopted = true;
	} elseif ( ! empty( $setup['pages'][ $slug ] ) && ( $found = $valid( $setup['pages'][ $slug ] ) ) ) {
		$page           = $found;
		$wizard_adopted = true;
	} else {
		$by_path = get_page_by_path( $slug );
		$page    = ( $by_path && 'trash' !== $by_path->post_status ) ? $by_path : null;
	}

	$may_write = true;
	if ( $page ) {
		$prev_hash = $setup['hashes'][ $slug ] ?? '';
		if ( '' !== $prev_hash ) {
			$may_write = $matches_stored( $page, $prev_hash );
		} else {
			$may_write = ( $wizard_adopted || '' === trim( $page->post_content ) );
		}
	}

	$did_write = false;
	if ( ! $page ) {
		$id        = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => wp_slash( $content ),
		) );
		$did_write = ( $id && ! is_wp_error( $id ) );
	} elseif ( $may_write ) {
		wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( $content ) ) );
		$id        = $page->ID;
		$did_write = true;
	} else {
		$id = $page->ID;
	}

	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	if ( $template ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}

	// Builder meta: write Elementor data, or clear it so post_content renders.
	$stored_json = '';
	if ( $did_write ) {
		if ( $is_el ) {
			$stored_json = mytrip_cruise_elementor_apply( (int) $id, $elementor_data );
		} elseif ( function_exists( 'mytrip_cruise_elementor_clear' ) ) {
			mytrip_cruise_elementor_clear( (int) $id );
		}
	}

	// Record state. Only refresh the hash when WE wrote, so a skipped owner edit stays protected.
	$setup = mytrip_cruise_get_setup();
	// A skipped, never-written owner page is NOT recorded as ours, or the next run would adopt and overwrite it.
	if ( $did_write || ! empty( $setup['hashes'][ $slug ] ) ) {
		$setup['pages'][ $slug ] = $id;
	}
	if ( $did_write ) {
		$setup['hashes'][ $slug ]   = $is_el ? md5( $stored_json ) : md5( get_post( $id )->post_content );
		$setup['builders'][ $slug ] = $is_el ? 'elementor' : 'gutenberg';
	}
	mytrip_cruise_update_setup( $setup );
	return (int) $id;
}

/** Build everything. Returns map of page ids. */
function mytrip_cruise_build( array $inputs ): array {
	$tokens = array_merge( mytrip_cruise_defaults(), array_filter( $inputs, static function ( $v ) {
		return null !== $v && '' !== trim( (string) $v );
	} ) );
	$hero                     = mytrip_cruise_hero_pair( (int) ( $inputs['hero_image_id'] ?? 0 ) );
	$tokens['hero_image_id']  = $hero['id'];
	$tokens['hero_image_url'] = $hero['url'];

	// Which builder: wizard input wins, else the saved choice, else Gutenberg.
	// If Elementor is chosen but not active, fall back to Gutenberg (the wizard
	// handler already blocks the build in that case; this is belt-and-braces).
	$setup   = mytrip_cruise_get_setup();
	$builder = (string) ( $inputs['builder'] ?? ( $setup['builder'] ?? 'gutenberg' ) );
	if ( 'elementor' === $builder && ( ! function_exists( 'mytrip_cruise_elementor_active' ) || ! mytrip_cruise_elementor_active() ) ) {
		$builder = 'gutenberg';
	}
	$use_el = ( 'elementor' === $builder );

	$ids = array();

	if ( $use_el ) {
		// Results + details don't need the CTA permalink, so build them first.
		$pages          = mytrip_cruise_elementor_pages( $tokens );
		$ids['results'] = mytrip_cruise_upsert_page( 'search-results', __( 'Search Results', 'mytrip-cruise' ), 'page-search-results', '', mytrip_cruise_results_page_id(), 'elementor', $pages['search-results'] );
		$ids['details'] = mytrip_cruise_upsert_page( 'boat-details', __( 'Boat Details', 'mytrip-cruise' ), 'page-boat-details', '', mytrip_cruise_boat_details_page_id(), 'elementor', $pages['boat-details'] );

		$results_url       = get_permalink( $ids['results'] );
		$tokens['cta_url'] = $results_url ? $results_url : home_url( '/' );
		$pages             = mytrip_cruise_elementor_pages( $tokens ); // regen so Home's CTA points at results

		$ids['home']    = mytrip_cruise_upsert_page( 'home', __( 'Home', 'mytrip-cruise' ), 'front-page', '', 0, 'elementor', $pages['home'] );
		$ids['about']   = mytrip_cruise_upsert_page( 'about', __( 'About', 'mytrip-cruise' ), '', '', 0, 'elementor', $pages['about'] );
		$ids['contact'] = mytrip_cruise_upsert_page( 'contact', __( 'Contact', 'mytrip-cruise' ), '', '', 0, 'elementor', $pages['contact'] );

		if ( function_exists( 'mytrip_cruise_elementor_regen_css' ) ) {
			mytrip_cruise_elementor_regen_css();
		}
	} else {
		// Results + details first: Home's CTA needs the results permalink.
		$ids['results'] = mytrip_cruise_upsert_page( 'search-results', __( 'Search Results', 'mytrip-cruise' ), 'page-search-results', mytrip_cruise_page_content( 'mytrip-cruise/search-results', $tokens ), mytrip_cruise_results_page_id() );
		$ids['details'] = mytrip_cruise_upsert_page( 'boat-details', __( 'Boat Details', 'mytrip-cruise' ), 'page-boat-details', mytrip_cruise_page_content( 'mytrip-cruise/boat-details', $tokens ), mytrip_cruise_boat_details_page_id() );

		$results_url       = get_permalink( $ids['results'] );
		$tokens['cta_url'] = $results_url ? $results_url : home_url( '/' );

		$ids['home']    = mytrip_cruise_upsert_page( 'home', __( 'Home', 'mytrip-cruise' ), 'front-page', mytrip_cruise_page_content( 'mytrip-cruise/home', $tokens ) );
		$ids['about']   = mytrip_cruise_upsert_page( 'about', __( 'About', 'mytrip-cruise' ), '', mytrip_cruise_page_content( 'mytrip-cruise/about', $tokens ) );
		$ids['contact'] = mytrip_cruise_upsert_page( 'contact', __( 'Contact', 'mytrip-cruise' ), '', mytrip_cruise_page_content( 'mytrip-cruise/contact', $tokens ) );
	}

	// Repoint plugin options only at pages the wizard owns (wrote/adopted); never at a skipped owner page.
	$owned       = mytrip_cruise_get_setup();
	$owned_pages = isset( $owned['pages'] ) && is_array( $owned['pages'] ) ? $owned['pages'] : array();
	if ( ! empty( $owned_pages['search-results'] ) ) {
		update_option( 'mytrip_results_page_id', (int) $owned_pages['search-results'] );
	}
	if ( ! empty( $owned_pages['boat-details'] ) ) {
		update_option( 'mytrip_boat_details_page_id', (int) $owned_pages['boat-details'] );
	}

	// Static front page = Home.
	if ( $ids['home'] > 0 ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
	}

	mytrip_cruise_build_menu( $ids );
	return $ids;
}

/** Primary nav: Home / Cruises(search results) / About / Contact, assigned to a wp_navigation. */
function mytrip_cruise_build_menu( array $ids ): void {
	$items = '';
	$map   = array(
		array( esc_attr__( 'Home', 'mytrip-cruise' ), $ids['home'] ),
		array( esc_attr__( 'Cruises', 'mytrip-cruise' ), $ids['results'] ),
		array( esc_attr__( 'About', 'mytrip-cruise' ), $ids['about'] ),
		array( esc_attr__( 'Contact', 'mytrip-cruise' ), $ids['contact'] ),
	);
	foreach ( $map as $row ) {
		if ( empty( $row[1] ) ) {
			continue;
		}
		$items .= sprintf( '<!-- wp:navigation-link {"label":"%s","type":"page","kind":"post-type","id":%d,"url":"%s"} /-->', $row[0], $row[1], esc_url( get_permalink( $row[1] ) ) );
	}

	$setup  = mytrip_cruise_get_setup();
	$nav_id = $setup['nav_id'] ?? 0;
	$nav    = $nav_id ? get_post( $nav_id ) : null;
	if ( $nav ) {
		// Stamp to "now" so the ref-less header navigation (newest wp_navigation) binds to this menu.
		wp_update_post( wp_slash( array(
			'ID'            => $nav_id,
			'post_content'  => $items,
			'post_date'     => current_time( 'mysql' ),
			'post_date_gmt' => current_time( 'mysql', true ),
			'edit_date'     => true,
		) ) );
	} else {
		$nav_id = wp_insert_post( wp_slash( array(
			'post_type'    => 'wp_navigation',
			'post_status'  => 'publish',
			'post_title'   => __( 'Primary', 'mytrip-cruise' ),
			'post_content' => $items,
		) ) );
		mytrip_cruise_update_setup( array( 'nav_id' => $nav_id ) );
	}
}
