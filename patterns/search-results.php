<?php
/**
 * Title: MyTrip Cruise — Search Results
 * Slug: mytrip-cruise/search-results
 * Categories: mytrip-cruise
 * Inserter: true
 */
?>
<!-- wp:group {"align":"full","className":"listing","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull listing">

	<!-- wp:group {"align":"full","className":"listing__head","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|50"}}},"backgroundColor":"paper-2","layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull listing__head has-paper-2-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--50)">
		<!-- wp:paragraph {"className":"eyebrow"} -->
		<p class="eyebrow">Set sail</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"level":1,"fontSize":"large","style":{"spacing":{"margin":{"top":"8px","bottom":"0"}}}} -->
		<h1 class="wp-block-heading has-large-font-size" style="margin-top:8px;margin-bottom:0">Available sailings</h1>
		<!-- /wp:heading -->

		<!-- wp:group {"className":"search-topbar","style":{"spacing":{"margin":{"top":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
		<div class="wp-block-group search-topbar" style="margin-top:var(--wp--preset--spacing--50)">
			<!-- wp:shortcode -->
			[mytrip-search-form layout="horizontal"]
			<!-- /wp:shortcode -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--70)">
		<!-- wp:shortcode -->
		[mytrip_search_results]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

</div>
<!-- /wp:group -->
