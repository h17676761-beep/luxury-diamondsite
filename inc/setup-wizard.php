<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'after_switch_theme', function () {
	set_transient( 'mytrip_cruise_activation_redirect', 1, 30 );
} );

add_action( 'admin_init', function () {
	if ( ! get_transient( 'mytrip_cruise_activation_redirect' ) ) { return; }
	if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || is_network_admin() || ! current_user_can( 'manage_options' ) ) { return; }
	delete_transient( 'mytrip_cruise_activation_redirect' );
	wp_safe_redirect( admin_url( 'themes.php?page=mytrip-cruise-setup' ) );
	exit;
} );

add_action( 'admin_menu', function () {
	add_theme_page( __( 'MyTrip Cruise Setup', 'mytrip-cruise' ), __( 'MyTrip Cruise Setup', 'mytrip-cruise' ), 'manage_options', 'mytrip-cruise-setup', 'mytrip_cruise_render_wizard' );
} );

/**
 * Persistent discovery notice: a reliable fallback to the one-shot activation
 * redirect. Shows on admin screens (not the wizard page) for admins until the
 * wizard has run (setup['applied_at'] set), and points at the plugin when it is
 * not active. This is what surfaces the wizard if the redirect is ever missed.
 */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && 'appearance_page_mytrip-cruise-setup' === $screen->id ) { return; }
	$setup = function_exists( 'mytrip_cruise_get_setup' ) ? mytrip_cruise_get_setup() : array();
	if ( ! empty( $setup['applied_at'] ) ) { return; }
	$wizard_url = admin_url( 'themes.php?page=mytrip-cruise-setup' );
	$plugin_ok  = function_exists( 'mytrip_cruise_plugin_active' ) ? mytrip_cruise_plugin_active() : false;
	$msg = sprintf(
		/* translators: %s: setup wizard URL */
		__( '<strong>MyTrip Cruise</strong> is almost ready — <a href="%s">run the setup wizard</a> to brand your site and build its pages.', 'mytrip-cruise' ),
		esc_url( $wizard_url )
	);
	if ( ! $plugin_ok ) {
		$msg .= ' ' . sprintf(
			/* translators: %s: Plugins screen URL */
			__( 'First <a href="%s">activate the MyTrip.AI Cruise Booking Engine plugin</a> so the wizard can build your pages.', 'mytrip-cruise' ),
			esc_url( admin_url( 'plugins.php' ) )
		);
	}
	echo '<div class="notice notice-info is-dismissible"><p>' . wp_kses_post( $msg ) . '</p></div>';
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'appearance_page_mytrip-cruise-setup' !== $hook ) { return; }
	wp_enqueue_media();
	wp_enqueue_style(
		'mytrip-cruise-setup-fonts',
		'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Jost:wght@300;400;500;600&display=swap',
		array(),
		null
	);
} );

/**
 * Values the theme wizard can INHERIT from the CruisePress / GBE plugin, so
 * company details and brand colours entered once in the plugin don't have to be
 * re-typed here. The plugin stores each as its own top-level option (no shared
 * array, no getter) and does not itself consume the brand-colour options — they
 * exist precisely for a consumer like this theme. Returns theme-key => value;
 * an empty string means "the plugin has nothing for this field".
 *
 * @return array<string,string>
 */
function mytrip_cruise_inherited_defaults(): array {
	return array(
		'company_name'    => (string) get_option( 'mytrip_company_name', '' ),
		'company_email'   => (string) get_option( 'mytrip_company_email', '' ),
		'company_phone'   => (string) get_option( 'mytrip_company_phone', '' ),
		'company_address' => (string) get_option( 'mytrip_company_address', '' ),
		'primary'         => (string) get_option( 'mytrip_brand_primary_color', '' ),
		'dark_band'       => (string) get_option( 'mytrip_brand_secondary_color', '' ),
		'accent'          => (string) get_option( 'mytrip_brand_accent_color', '' ),
	);
}

function mytrip_cruise_render_wizard(): void {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Not allowed.', 'mytrip-cruise' ) ); }
	$setup          = mytrip_cruise_get_setup();
	$plugin_ok      = mytrip_cruise_plugin_active();
	$done_notice    = ( isset( $_GET['done'] ) && '1' === $_GET['done'] );
	$builder_choice = ( ( $setup['builder'] ?? 'gutenberg' ) === 'elementor' ) ? 'elementor' : 'gutenberg';
	$el_active      = function_exists( 'mytrip_cruise_elementor_active' ) && mytrip_cruise_elementor_active();

	$logo_id  = (int) ( $setup['logo_id'] ?? 0 );
	$hero_id  = (int) ( $setup['hero_image_id'] ?? 0 );
	$logo_url = $logo_id ? (string) wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
	$hero_url = $hero_id ? (string) wp_get_attachment_image_url( $hero_id, 'medium' ) : '';

	// Resolve each field: the theme's own saved value always wins; otherwise
	// fall back to the plugin's value (flagged as inherited); otherwise a
	// hard default. Keeps a prior theme-wizard choice from being clobbered.
	$inherited = mytrip_cruise_inherited_defaults();
	$resolve   = function ( string $key, string $fallback = '' ) use ( $setup, $inherited ): array {
		$own = isset( $setup[ $key ] ) ? (string) $setup[ $key ] : '';
		if ( '' !== trim( $own ) ) {
			return array( 'value' => $own, 'inherited' => false );
		}
		$src = $inherited[ $key ] ?? '';
		if ( '' !== trim( (string) $src ) ) {
			return array( 'value' => (string) $src, 'inherited' => true );
		}
		return array( 'value' => $fallback, 'inherited' => false );
	};
	$inherited_tag = ' <span class="mt-inherited">' . esc_html__( 'from your plugin', 'mytrip-cruise' ) . '</span>';

	echo '<div class="wrap mytrip-setup">';

	// Scoped styles — nowdoc keeps the CSS braces literal (no PHP interpolation).
	echo "\n<style>\n";
	echo <<<'MYTRIPCSS'
.mytrip-setup{max-width:1040px;margin:22px auto 70px;font-family:'Jost',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;color:#22303a}
.mytrip-setup *{box-sizing:border-box}
.mt-hero{background:linear-gradient(135deg,#2f3e49 0%,#425563 100%);color:#f6f3ee;border-radius:16px;padding:40px 44px;box-shadow:0 14px 34px rgba(34,48,58,.20)}
.mt-hero__kicker{font-size:12px;letter-spacing:.24em;text-transform:uppercase;color:#A9D6DA;margin:0 0 12px;font-weight:500}
.mt-hero h1{font-family:'Cormorant Garamond',Georgia,serif;font-weight:600;font-size:42px;line-height:1.04;margin:0 0 10px;color:#fff;padding:0}
.mt-hero p{margin:0;max-width:62ch;font-size:15px;line-height:1.65;color:rgba(246,243,238,.86);font-weight:300}
.mt-banner{display:flex;gap:11px;align-items:flex-start;border-radius:11px;padding:14px 18px;margin:18px 0 0;font-size:14px;line-height:1.55}
.mt-banner .dashicons{flex:0 0 auto;margin-top:1px}
.mt-banner--warn{background:#fdf6e7;border:1px solid #e8d6a8;color:#6b4e12}
.mt-banner--ok{background:#edf6ef;border:1px solid #b9e0c4;color:#1d5b33}
.mt-banner a{color:inherit;font-weight:600}
.mt-grid{display:grid;grid-template-columns:1fr 1fr;gap:22px;margin-top:24px;align-items:start}
@media(max-width:860px){.mt-grid{grid-template-columns:1fr}.mt-hero{padding:30px 24px}.mt-hero h1{font-size:32px}}
.mt-card{background:#fff;border:1px solid #e9e3d8;border-radius:16px;padding:28px 30px;box-shadow:0 2px 12px rgba(34,48,58,.055)}
.mt-card__title{font-family:'Cormorant Garamond',Georgia,serif;font-size:24px;font-weight:600;margin:0 0 4px;color:#2f3e49;padding:0}
.mt-card__hint{margin:0 0 22px;font-size:13px;color:#7b8891;font-weight:300}
.mt-field{margin:0 0 18px}
.mt-field label{display:block;font-size:11.5px;letter-spacing:.07em;text-transform:uppercase;font-weight:500;color:#55636c;margin:0 0 7px}
.mt-inherited{display:inline-block;margin-left:7px;font-size:10px;letter-spacing:.04em;text-transform:none;color:#3f6a52;background:#e9f3ec;border:1px solid #c5e0cf;border-radius:10px;padding:1px 8px;font-weight:500;vertical-align:middle}
.mt-field input[type=text],.mt-field input[type=email],.mt-field textarea{width:100%;border:1px solid #d7cfc1;border-radius:9px;padding:11px 13px;font-size:14px;font-family:inherit;color:#22303a;background:#fcfbf8;transition:border-color .15s,box-shadow .15s}
.mt-field input:focus,.mt-field textarea:focus{outline:none;border-color:#425563;box-shadow:0 0 0 3px rgba(66,85,99,.15);background:#fff}
.mt-field textarea{resize:vertical;min-height:62px}
.mt-media{display:flex;align-items:center;gap:16px;margin:0 0 20px}
.mt-media__preview{width:72px;height:72px;border-radius:11px;border:1px dashed #cfc6b6;background:#faf8f3 center/cover no-repeat;flex:0 0 auto;display:flex;align-items:center;justify-content:center;color:#b0a593;font-size:11px;text-align:center;line-height:1.2;padding:4px}
.mt-media__preview.has-img{border-style:solid;border-color:#e0d8c8}
.mt-media__meta{display:flex;flex-direction:column;gap:8px;min-width:0}
.mt-media__meta label{display:block;font-size:11.5px;letter-spacing:.07em;text-transform:uppercase;font-weight:500;color:#55636c;margin:0}
.mt-media__buttons{display:flex;gap:12px;align-items:center}
.mt-btn-ghost{background:#fff;border:1px solid #cdbf9a;color:#6b5a2f;border-radius:8px;padding:7px 15px;font-size:13px;font-weight:500;cursor:pointer;font-family:inherit}
.mt-btn-ghost:hover{background:#faf5ea}
.mt-media__remove{background:none;border:none;color:#a7524c;font-size:12px;cursor:pointer;padding:0;display:none;font-family:inherit}
.mt-media__remove.show{display:inline}
.mt-colors{display:flex;flex-direction:column;gap:15px;margin-top:4px}
.mt-color{display:flex;align-items:center;gap:15px}
.mt-color input[type=color]{-webkit-appearance:none;-moz-appearance:none;appearance:none;width:46px;height:46px;border:none;border-radius:50%;padding:0;cursor:pointer;box-shadow:0 0 0 1px #d7cfc1,0 2px 7px rgba(0,0,0,.14);background:none}
.mt-color input[type=color]::-webkit-color-swatch-wrapper{padding:0}
.mt-color input[type=color]::-webkit-color-swatch{border:none;border-radius:50%}
.mt-color input[type=color]::-moz-color-swatch{border:none;border-radius:50%}
.mt-color__labels{display:flex;flex-direction:column}
.mt-color__name{font-size:13.5px;font-weight:500;color:#2f3e49}
.mt-color__role{font-size:12px;color:#8a949c;font-weight:300}
.mt-actions{display:flex;justify-content:flex-end;align-items:center;gap:18px;margin-top:26px;flex-wrap:wrap}
.mt-actions .note{font-size:12.5px;color:#7b8891;font-weight:300;max-width:46ch;text-align:right;flex:1 1 auto}
.mt-build{background:#C2A878;color:#2a2112;border:none;border-radius:11px;padding:14px 32px;font-size:15px;font-weight:600;letter-spacing:.015em;cursor:pointer;font-family:inherit;box-shadow:0 6px 16px rgba(194,168,120,.35);transition:transform .08s,box-shadow .15s,background .15s;flex:0 0 auto}
.mt-build:hover{background:#b89a63;box-shadow:0 9px 22px rgba(194,168,120,.46)}
.mt-build:active{transform:translateY(1px)}
.mt-card--wide{grid-column:1 / -1}
.mt-builder{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:4px}
@media(max-width:620px){.mt-builder{grid-template-columns:1fr}}
.mt-builder__opt{position:relative;display:block;cursor:pointer}
.mt-builder__opt input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer}
.mt-builder__card{display:block;border:1.5px solid #ddd5c6;border-radius:12px;padding:16px 18px;background:#fcfbf8;transition:border-color .15s,box-shadow .15s,background .15s}
.mt-builder__opt input:checked + .mt-builder__card{border-color:#425563;background:#fff;box-shadow:0 0 0 3px rgba(66,85,99,.14)}
.mt-builder__opt input:focus-visible + .mt-builder__card{border-color:#425563}
.mt-builder__name{display:block;font-size:15px;font-weight:600;color:#2f3e49}
.mt-builder__desc{display:block;margin-top:4px;font-size:12.5px;line-height:1.5;color:#7b8891;font-weight:300}
MYTRIPCSS;
	echo "\n</style>\n";

	// Branded header.
	echo '<div class="mt-hero">'
		. '<p class="mt-hero__kicker">' . esc_html__( 'Theme setup', 'mytrip-cruise' ) . '</p>'
		. '<h1>' . esc_html__( 'Set up your cruise site', 'mytrip-cruise' ) . '</h1>'
		. '<p>' . esc_html__( 'Add your company details and brand. We’ll build a set of fully editable pages — hero, search results, boat details, about and contact — styled and ready to go.', 'mytrip-cruise' ) . '</p>'
		. '</div>';
	echo '<hr class="wp-header-end" style="display:none">';

	if ( $done_notice ) {
		echo '<div class="mt-banner mt-banner--ok"><span class="dashicons dashicons-yes-alt"></span><div>'
			. wp_kses_post( sprintf(
				/* translators: 1: site URL, 2: Pages admin URL */
				__( 'Your site is built. <a href="%1$s">View your site</a>, edit any page under <a href="%2$s">Pages</a>, or restyle under Appearance → Editor → Styles.', 'mytrip-cruise' ),
				esc_url( home_url( '/' ) ),
				esc_url( admin_url( 'edit.php?post_type=page' ) )
			) ) . '</div></div>';
	}
	if ( ! $plugin_ok ) {
		echo '<div class="mt-banner mt-banner--warn"><span class="dashicons dashicons-warning"></span><div>'
			. wp_kses_post( sprintf(
				/* translators: %s: Plugins admin URL */
				__( 'The <strong>MyTrip.AI Cruise Booking Engine</strong> plugin isn’t active yet. <a href="%s">Activate it</a> so the wizard can build your pages — you can still save your details below.', 'mytrip-cruise' ),
				esc_url( admin_url( 'plugins.php' ) )
			) ) . '</div></div>';
	}
	// Elementor chosen but not installed/active: prompt to add it, mirroring the plugin prompt.
	$el_banner_hidden = ( 'elementor' === $builder_choice && ! $el_active ) ? '' : ' style="display:none"';
	echo '<div class="mt-banner mt-banner--warn" id="mt-el-banner"' . $el_banner_hidden . '><span class="dashicons dashicons-warning"></span><div>'
		. wp_kses_post( sprintf(
			/* translators: 1: Install/Activate Elementor URL, 2: action label */
			__( 'You chose <strong>Elementor</strong>, but the Elementor page builder isn’t active yet. <a href="%1$s">%2$s</a> so the wizard can build your Elementor pages — you can still save your details below.', 'mytrip-cruise' ),
			esc_url( function_exists( 'mytrip_cruise_elementor_action_url' ) ? mytrip_cruise_elementor_action_url() : admin_url( 'plugins.php' ) ),
			esc_html( function_exists( 'mytrip_cruise_elementor_action_label' ) ? mytrip_cruise_elementor_action_label() : __( 'Install Elementor', 'mytrip-cruise' ) )
		) ) . '</div></div>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'mytrip_cruise_setup' );
	echo '<input type="hidden" name="action" value="mytrip_cruise_setup">';

	echo '<div class="mt-grid">';

	// --- Company card ---
	echo '<section class="mt-card">';
	echo '<h2 class="mt-card__title">' . esc_html__( 'Company', 'mytrip-cruise' ) . '</h2>';
	echo '<p class="mt-card__hint">' . esc_html__( 'Used across your site and on the contact page.', 'mytrip-cruise' ) . '</p>';
	foreach ( array(
		'company_name'  => array( __( 'Company name', 'mytrip-cruise' ), 'text' ),
		'tagline'       => array( __( 'Tagline', 'mytrip-cruise' ), 'text' ),
		'company_email' => array( __( 'Contact email', 'mytrip-cruise' ), 'email' ),
		'company_phone' => array( __( 'Phone', 'mytrip-cruise' ), 'text' ),
	) as $key => $meta ) {
		$r = $resolve( $key );
		printf(
			'<div class="mt-field"><label for="mt-%1$s">%2$s%5$s</label><input type="%3$s" id="mt-%1$s" name="%1$s" value="%4$s"></div>',
			esc_attr( $key ),
			esc_html( $meta[0] ),
			esc_attr( $meta[1] ),
			esc_attr( $r['value'] ),
			$r['inherited'] ? $inherited_tag : ''
		);
	}
	$addr = $resolve( 'company_address' );
	printf(
		'<div class="mt-field"><label for="mt-company_address">%1$s%3$s</label><textarea id="mt-company_address" name="company_address" rows="2">%2$s</textarea></div>',
		esc_html__( 'Address', 'mytrip-cruise' ),
		esc_textarea( $addr['value'] ),
		$addr['inherited'] ? $inherited_tag : ''
	);
	printf(
		'<div class="mt-field"><label for="mt-company_about">%s</label><textarea id="mt-company_about" name="company_about" rows="3">%s</textarea></div>',
		esc_html__( 'About your company', 'mytrip-cruise' ),
		esc_textarea( $setup['company_about'] ?? '' )
	);
	echo '</section>';

	// --- Brand card ---
	echo '<section class="mt-card">';
	echo '<h2 class="mt-card__title">' . esc_html__( 'Brand', 'mytrip-cruise' ) . '</h2>';
	echo '<p class="mt-card__hint">' . esc_html__( 'Your logo, a hero image, and three colours applied across the site.', 'mytrip-cruise' ) . '</p>';

	foreach ( array(
		'logo_id'       => array( __( 'Logo', 'mytrip-cruise' ), $logo_url, __( 'Logo', 'mytrip-cruise' ) ),
		'hero_image_id' => array( __( 'Hero image', 'mytrip-cruise' ), $hero_url, __( 'Hero', 'mytrip-cruise' ) ),
	) as $key => $meta ) {
		$has_class   = $meta[1] ? ' has-img' : '';
		$bg_style    = $meta[1] ? ' style="background-image:url(' . esc_url( $meta[1] ) . ')"' : '';
		$placeholder = $meta[1] ? '' : esc_html( $meta[2] );
		printf(
			'<div class="mt-media">'
				. '<div class="mt-media__preview%1$s"%2$s>%3$s</div>'
				. '<div class="mt-media__meta">'
					. '<label>%4$s</label>'
					. '<input type="hidden" name="%5$s" id="%5$s" value="%6$d">'
					. '<div class="mt-media__buttons">'
						. '<button type="button" class="mt-btn-ghost mt-media__pick">%7$s</button>'
						. '<button type="button" class="mt-media__remove%8$s">%9$s</button>'
					. '</div>'
				. '</div>'
			. '</div>',
			esc_attr( $has_class ),
			$bg_style,
			$placeholder,
			esc_html( $meta[0] ),
			esc_attr( $key ),
			(int) ( $setup[ $key ] ?? 0 ),
			esc_html__( 'Choose image…', 'mytrip-cruise' ),
			$meta[1] ? ' show' : '',
			esc_html__( 'Remove', 'mytrip-cruise' )
		);
	}

	echo '<div class="mt-colors">';
	foreach ( array(
		'primary'   => array( __( 'Primary', 'mytrip-cruise' ), __( 'Buttons, links & primary accents', 'mytrip-cruise' ), '#425563' ),
		'dark_band' => array( __( 'Dark band', 'mytrip-cruise' ), __( 'Dark section backgrounds', 'mytrip-cruise' ), '#3A4A57' ),
		'accent'    => array( __( 'Accent', 'mytrip-cruise' ), __( 'Highlights & metallic touches', 'mytrip-cruise' ), '#C2A878' ),
	) as $key => $meta ) {
		$r = $resolve( $key, $meta[2] );
		printf(
			'<div class="mt-color"><input type="color" name="%1$s" id="mt-%1$s" value="%2$s"><div class="mt-color__labels"><span class="mt-color__name">%3$s%5$s</span><span class="mt-color__role">%4$s</span></div></div>',
			esc_attr( $key ),
			esc_attr( $r['value'] ),
			esc_html( $meta[0] ),
			esc_html( $meta[1] ),
			$r['inherited'] ? $inherited_tag : ''
		);
	}
	echo '</div>'; // .mt-colors

	echo '</section>'; // brand card

	// --- Page builder card (full-width row) ---
	echo '<section class="mt-card mt-card--wide">';
	echo '<h2 class="mt-card__title">' . esc_html__( 'Page builder', 'mytrip-cruise' ) . '</h2>';
	echo '<p class="mt-card__hint">' . esc_html__( 'Choose how your pages are built. Either way they stay fully editable afterwards.', 'mytrip-cruise' ) . '</p>';
	echo '<div class="mt-builder" data-el-active="' . ( $el_active ? '1' : '0' ) . '">';
	foreach ( array(
		'gutenberg' => array( __( 'WordPress (Gutenberg)', 'mytrip-cruise' ), __( 'The native block editor. No extra plugin needed — recommended.', 'mytrip-cruise' ) ),
		'elementor' => array( __( 'Elementor', 'mytrip-cruise' ), __( 'Build and edit your pages with Elementor. Requires the free Elementor plugin.', 'mytrip-cruise' ) ),
	) as $value => $meta ) {
		printf(
			'<label class="mt-builder__opt"><input type="radio" name="builder" value="%1$s"%2$s><span class="mt-builder__card"><span class="mt-builder__name">%3$s</span><span class="mt-builder__desc">%4$s</span></span></label>',
			esc_attr( $value ),
			checked( $builder_choice, $value, false ),
			esc_html( $meta[0] ),
			esc_html( $meta[1] )
		);
	}
	echo '</div>';
	echo '</section>';

	echo '</div>'; // .mt-grid

	echo '<div class="mt-actions">';
	echo '<span class="note">' . esc_html__( 'Re-run this anytime from Appearance → MyTrip Cruise Setup. Pages you’ve edited are never overwritten.', 'mytrip-cruise' ) . '</span>';
	echo '<button type="submit" class="mt-build">' . esc_html__( 'Build my site', 'mytrip-cruise' ) . '</button>';
	echo '</div>';

	echo '</form>';

	// Media picker JS (nowdoc: contains $( which a double-quoted string would interpolate).
	echo <<<'MYTRIPJS'
<script>
jQuery(function($){
	function setMedia($root, a){
		var $prev = $root.find('.mt-media__preview');
		$root.find('input[type=hidden]').val(a ? a.id : 0);
		if (a) {
			var url = (a.sizes && a.sizes.medium && a.sizes.medium.url) ? a.sizes.medium.url : a.url;
			$prev.addClass('has-img').css('background-image', 'url(' + url + ')').text('');
			$root.find('.mt-media__remove').addClass('show');
		} else {
			$prev.removeClass('has-img').css('background-image', '').text('');
			$root.find('.mt-media__remove').removeClass('show');
		}
	}
	$('.mt-media__pick').on('click', function(e){
		e.preventDefault();
		var $root = $(this).closest('.mt-media');
		var frame = wp.media({ multiple: false });
		frame.on('select', function(){ setMedia($root, frame.state().get('selection').first().toJSON()); });
		frame.open();
	});
	$('.mt-media__remove').on('click', function(e){ e.preventDefault(); setMedia($(this).closest('.mt-media'), null); });

	// Show the "install/activate Elementor" banner the moment Elementor is picked (unless it's already active).
	var elActive = $('.mt-builder').data('el-active') == 1;
	$('input[name=builder]').on('change', function(){
		var wantEl = $('input[name=builder]:checked').val() === 'elementor';
		$('#mt-el-banner').toggle(wantEl && !elActive);
	});
});
</script>
MYTRIPJS;

	echo '</div>'; // .wrap
}

add_action( 'admin_post_mytrip_cruise_setup', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Not allowed.', 'mytrip-cruise' ) ); }
	check_admin_referer( 'mytrip_cruise_setup' );

	$inputs = array(
		'company_name'    => sanitize_text_field( wp_unslash( $_POST['company_name'] ?? '' ) ),
		'tagline'         => sanitize_text_field( wp_unslash( $_POST['tagline'] ?? '' ) ),
		'company_email'   => sanitize_email( wp_unslash( $_POST['company_email'] ?? '' ) ),
		'company_phone'   => sanitize_text_field( wp_unslash( $_POST['company_phone'] ?? '' ) ),
		'company_address' => sanitize_textarea_field( wp_unslash( $_POST['company_address'] ?? '' ) ),
		'company_about'   => sanitize_textarea_field( wp_unslash( $_POST['company_about'] ?? '' ) ),
		'primary'         => sanitize_hex_color( wp_unslash( $_POST['primary'] ?? '' ) ) ?: '#425563',
		'dark_band'       => sanitize_hex_color( wp_unslash( $_POST['dark_band'] ?? '' ) ) ?: '#3A4A57',
		'accent'          => sanitize_hex_color( wp_unslash( $_POST['accent'] ?? '' ) ) ?: '#C2A878',
		'logo_id'         => (int) ( $_POST['logo_id'] ?? 0 ),
		'hero_image_id'   => (int) ( $_POST['hero_image_id'] ?? 0 ),
		'builder'         => ( isset( $_POST['builder'] ) && 'elementor' === $_POST['builder'] ) ? 'elementor' : 'gutenberg',
	);
	mytrip_cruise_update_setup( $inputs );

	// Block the build (no fatal, details still saved) when a required builder/plugin
	// isn't ready: Gutenberg needs the booking plugin; Elementor needs it + Elementor.
	$needs_el   = ( 'elementor' === $inputs['builder'] );
	$el_ready   = ( function_exists( 'mytrip_cruise_elementor_active' ) && mytrip_cruise_elementor_active() );
	if ( ! mytrip_cruise_plugin_active() || ( $needs_el && ! $el_ready ) ) {
		wp_safe_redirect( admin_url( 'themes.php?page=mytrip-cruise-setup' ) );
		exit;
	}

	mytrip_cruise_apply_branding( array(
		'primary'      => $inputs['primary'],
		'dark_band'    => $inputs['dark_band'],
		'accent'       => $inputs['accent'],
		'logo_id'      => $inputs['logo_id'],
		'company_name' => $inputs['company_name'],
		'tagline'      => $inputs['tagline'],
	) );
	mytrip_cruise_build( $inputs );
	mytrip_cruise_update_setup( array( 'applied_at' => time(), 'version' => wp_get_theme()->get( 'Version' ) ) );

	wp_safe_redirect( admin_url( 'themes.php?page=mytrip-cruise-setup&done=1' ) );
	exit;
} );
