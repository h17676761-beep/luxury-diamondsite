<?php
/**
 * Title: MyTrip Cruise — Home
 * Slug: mytrip-cruise/home
 * Categories: mytrip-cruise
 * Inserter: false
 */
?>
<!-- wp:cover {"url":"{{hero_image_url}}","dimRatio":60,"overlayColor":"ink","isUserOverlayColor":true,"minHeight":88,"minHeightUnit":"vh","contentPosition":"center center","align":"full","className":"mytrip-hero has-custom-content-position is-position-center-center","layout":{"type":"constrained"}} -->
<div class="wp-block-cover alignfull mytrip-hero has-custom-content-position is-position-center-center" style="min-height:88vh"><img class="wp-block-cover__image-background" alt="" src="{{hero_image_url}}" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-ink-background-color has-background-dim-60 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","className":"eyebrow mytrip-hero__kicker","textColor":"teal-bright"} -->
<p class="has-text-align-center eyebrow mytrip-hero__kicker has-teal-bright-color has-text-color">{{tagline}}</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"textAlign":"center","level":1,"style":{"color":{"text":"#ffffff"},"spacing":{"margin":{"top":"10px","bottom":"0"}}},"fontSize":"x-large"} -->
<h1 class="wp-block-heading has-text-align-center has-text-color has-x-large-font-size" style="color:#ffffff;margin-top:10px;margin-bottom:0">{{company_name}}</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","className":"mytrip-hero__script","style":{"typography":{"fontSize":"clamp(2rem, 1.4rem + 2.2vw, 3.2rem)","lineHeight":"1"},"spacing":{"margin":{"top":"4px","bottom":"26px"}}}} -->
<p class="has-text-align-center mytrip-hero__script" style="margin-top:4px;margin-bottom:26px;font-size:clamp(2rem, 1.4rem + 2.2vw, 3.2rem);line-height:1">in quiet luxury</p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"search-topbar mytrip-hero__search","layout":{"type":"constrained","contentSize":"1080px"}} -->
<div class="wp-block-group search-topbar mytrip-hero__search"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">Find your sailing</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[mytrip-search-form layout="horizontal"]
<!-- /wp:shortcode --></div>
<!-- /wp:group --></div></div>
<!-- /wp:cover -->

<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"780px"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:paragraph {"align":"center","className":"eyebrow"} -->
<p class="has-text-align-center eyebrow">A different way to see the islands</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"textAlign":"center","style":{"spacing":{"margin":{"top":"14px"}}},"fontSize":"large"} -->
<h2 class="wp-block-heading has-text-align-center has-large-font-size" style="margin-top:14px">Fewer guests, closer wildlife, every detail considered</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:media-text {"align":"full","mediaPosition":"right","mediaType":"image","mediaWidth":52,"verticalAlignment":"center","className":"mytrip-feature"} -->
<div class="wp-block-media-text alignfull has-media-on-the-right is-stacked-on-mobile is-vertically-aligned-center mytrip-feature" style="grid-template-columns:auto 52%"><div class="wp-block-media-text__content"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">The fleet</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"spacing":{"margin":{"top":"10px","bottom":"18px"}}},"fontSize":"large"} -->
<h2 class="wp-block-heading has-large-font-size" style="margin-top:10px;margin-bottom:18px">{{featured_ship_name}}</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"1.1rem","lineHeight":"1.8"}},"textColor":"ink-soft"} -->
<p class="has-ink-soft-color has-text-color" style="font-size:1.1rem;line-height:1.8">{{featured_ship_copy}}</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"mytrip-feature__meta","style":{"spacing":{"margin":{"top":"20px","bottom":"24px"}}}} -->
<p class="mytrip-feature__meta" style="margin-top:20px;margin-bottom:24px"><strong>Signature voyage</strong>&nbsp;&nbsp;·&nbsp;&nbsp;Ask us about dates and fares</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{cta_url}}">Explore the ship</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div><figure class="wp-block-media-text__media"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/feature-ship.jpg' ) ); ?>" alt=""/></figure></div>
<!-- /wp:media-text -->

<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:paragraph {"align":"center","className":"eyebrow"} -->
<p class="has-text-align-center eyebrow">Life aboard</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"textAlign":"center","style":{"spacing":{"margin":{"top":"12px"}}},"fontSize":"large"} -->
<h2 class="wp-block-heading has-text-align-center has-large-font-size" style="margin-top:12px">Space to breathe, at sea</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:gallery {"columns":3,"linkTo":"none","align":"full","className":"mytrip-lifestrip","style":{"spacing":{"blockGap":{"top":"10px","left":"10px"},"margin":{"bottom":"0"}}}} -->
<figure class="wp-block-gallery alignfull has-nested-images columns-3 is-cropped mytrip-lifestrip" style="margin-bottom:0"><!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/life-aboard-1.jpg' ) ); ?>" alt=""/></figure>
<!-- /wp:image -->

<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/life-aboard-2.jpg' ) ); ?>" alt=""/></figure>
<!-- /wp:image -->

<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/life-aboard-3.jpg' ) ); ?>" alt=""/></figure>
<!-- /wp:image -->

<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/life-aboard-4.jpg' ) ); ?>" alt=""/></figure>
<!-- /wp:image -->

<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/life-aboard-5.jpg' ) ); ?>" alt=""/></figure>
<!-- /wp:image -->

<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/life-aboard-6.jpg' ) ); ?>" alt=""/></figure>
<!-- /wp:image --></figure>
<!-- /wp:gallery -->

<!-- wp:group {"align":"full","className":"is-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"backgroundColor":"deep","textColor":"paper","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull is-dark has-paper-color has-deep-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:paragraph {"align":"center","className":"eyebrow"} -->
<p class="has-text-align-center eyebrow">Why sail with us</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"textAlign":"center","style":{"spacing":{"margin":{"top":"12px","bottom":"var:preset|spacing|60"}}},"textColor":"paper","fontSize":"large"} -->
<h2 class="wp-block-heading has-text-align-center has-paper-color has-text-color has-large-font-size" style="margin-top:12px;margin-bottom:var(--wp--preset--spacing--60)">An expedition, considered in every detail</h2>
<!-- /wp:heading -->

<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:separator {"opacity":"css","className":"section-rule is-style-wide"} -->
<hr class="wp-block-separator has-css-opacity section-rule is-style-wide"/>
<!-- /wp:separator -->

<!-- wp:heading {"level":3,"textColor":"teal-bright","fontSize":"medium"} -->
<h3 class="wp-block-heading has-teal-bright-color has-text-color has-medium-font-size">Real availability</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"color":{"text":"#C7CED2"}}} -->
<p class="has-text-color" style="color:#C7CED2">Every sailing shown is a real, dated departure with a live price — never a brochure guess.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:separator {"opacity":"css","className":"section-rule is-style-wide"} -->
<hr class="wp-block-separator has-css-opacity section-rule is-style-wide"/>
<!-- /wp:separator -->

<!-- wp:heading {"level":3,"textColor":"teal-bright","fontSize":"medium"} -->
<h3 class="wp-block-heading has-teal-bright-color has-text-color has-medium-font-size">Small ships only</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"color":{"text":"#C7CED2"}}} -->
<p class="has-text-color" style="color:#C7CED2">Expedition yachts and catamarans, not crowded liners — close to the wildlife, light on the islands.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:separator {"opacity":"css","className":"section-rule is-style-wide"} -->
<hr class="wp-block-separator has-css-opacity section-rule is-style-wide"/>
<!-- /wp:separator -->

<!-- wp:heading {"level":3,"textColor":"teal-bright","fontSize":"medium"} -->
<h3 class="wp-block-heading has-teal-bright-color has-text-color has-medium-font-size">Request, then confirm</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"color":{"text":"#C7CED2"}}} -->
<p class="has-text-color" style="color:#C7CED2">Send a request and a specialist confirms your cabin and dates personally. No surprises at checkout.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:cover {"url":"<?php echo esc_url( get_theme_file_uri( 'assets/img/cta.jpg' ) ); ?>","dimRatio":60,"overlayColor":"ink","isUserOverlayColor":true,"minHeight":60,"minHeightUnit":"vh","contentPosition":"center center","align":"full","className":"mytrip-cta has-custom-content-position is-position-center-center","layout":{"type":"constrained"}} -->
<div class="wp-block-cover alignfull mytrip-cta has-custom-content-position is-position-center-center" style="min-height:60vh"><img class="wp-block-cover__image-background" alt="" src="<?php echo esc_url( get_theme_file_uri( 'assets/img/cta.jpg' ) ); ?>" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-ink-background-color has-background-dim-60 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","className":"eyebrow","textColor":"teal-bright"} -->
<p class="has-text-align-center eyebrow has-teal-bright-color has-text-color">Your voyage awaits</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"textAlign":"center","style":{"color":{"text":"#ffffff"},"spacing":{"margin":{"top":"10px","bottom":"24px"}}},"textColor":"paper","fontSize":"large"} -->
<h2 class="wp-block-heading has-text-align-center has-paper-color has-text-color has-large-font-size" style="color:#ffffff;margin-top:10px;margin-bottom:24px">Find the sailing that is yours</h2>
<!-- /wp:heading -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#top">Search cruises</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></div>
<!-- /wp:cover -->
