<?php
/**
 * Title: MyTrip Cruise — Boat Details
 * Slug: mytrip-cruise/boat-details
 * Categories: mytrip-cruise
 * Inserter: true
 */
?>
<!-- wp:group {"align":"full","className":"boat-detail","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull boat-detail">

	<!-- wp:group {"align":"full","className":"boat-detail__banner","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull boat-detail__banner">
		<!-- wp:shortcode -->
		[mytrip-boat-banner-photos]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">The ship</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"large"} -->
		<h2 class="wp-block-heading has-large-font-size">About this ship</h2>
		<!-- /wp:heading -->
		<!-- wp:shortcode -->
		[mytrip_boat_description]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","backgroundColor":"paper-2","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band has-paper-2-background-color has-background" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">At a glance</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"large"} -->
		<h2 class="wp-block-heading has-large-font-size">Vessel specifications</h2>
		<!-- /wp:heading -->
		<!-- wp:shortcode -->
		[mytrip-boat-features]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","anchor":"voyage-cabins","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band" id="voyage-cabins" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">Accommodation</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"large"} -->
		<h2 class="wp-block-heading has-large-font-size">Cabins &amp; availability</h2>
		<!-- /wp:heading -->
		<!-- wp:shortcode -->
		[mytrip-available-cabins]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","backgroundColor":"paper-2","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band has-paper-2-background-color has-background" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">When to sail</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"large"} -->
		<h2 class="wp-block-heading has-large-font-size">Upcoming departures</h2>
		<!-- /wp:heading -->
		<!-- wp:shortcode -->
		[mytrip-boat-next-departures]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">The voyage</p>
		<!-- /wp:paragraph -->
		<!-- wp:shortcode -->
		[mytrip-boat-itineraries]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","backgroundColor":"paper-2","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band has-paper-2-background-color has-background" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">Layout</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"large"} -->
		<h2 class="wp-block-heading has-large-font-size">Deck plans</h2>
		<!-- /wp:heading -->
		<!-- wp:shortcode -->
		[mytrip-boat-deckplans]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">Life aboard</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"large"} -->
		<h2 class="wp-block-heading has-large-font-size">Gallery</h2>
		<!-- /wp:heading -->
		<!-- wp:shortcode -->
		[mytrip-boat-gallery]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","backgroundColor":"paper-2","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band has-paper-2-background-color has-background" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">Your voyage covers</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"large"} -->
		<h2 class="wp-block-heading has-large-font-size">What&#8217;s included</h2>
		<!-- /wp:heading -->
		<!-- wp:shortcode -->
		[mytrip_boat_included]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">Plan ahead</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"large"} -->
		<h2 class="wp-block-heading has-large-font-size">Not included</h2>
		<!-- /wp:heading -->
		<!-- wp:shortcode -->
		[mytrip_boat_not_included]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","backgroundColor":"paper-2","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band has-paper-2-background-color has-background" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">On board</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"large"} -->
		<h2 class="wp-block-heading has-large-font-size">Facilities</h2>
		<!-- /wp:heading -->
		<!-- wp:shortcode -->
		[mytrip-boat-facilities]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"boat-band","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull boat-band" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">Good to know</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"large"} -->
		<h2 class="wp-block-heading has-large-font-size">Policies</h2>
		<!-- /wp:heading -->
		<!-- wp:shortcode -->
		[mytrip-boat-policies]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

</div>
<!-- /wp:group -->
