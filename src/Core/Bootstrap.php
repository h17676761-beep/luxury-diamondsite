<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

use MyTrip\CruisesStudio\Frontend\BoatNameShortcode;
use MyTrip\CruisesStudio\Frontend\BoatDescriptionShortcode;
use MyTrip\CruisesStudio\Frontend\BoatCabinsShortcode;
use MyTrip\CruisesStudio\Frontend\BoatItinerariesShortcode;
use MyTrip\CruisesStudio\Frontend\BoatDeckplansShortcode;
use MyTrip\CruisesStudio\Frontend\BoatPoliciesShortcode;
use MyTrip\CruisesStudio\Frontend\BoatFacilitiesShortcode;
use MyTrip\CruisesStudio\Frontend\BoatFeaturesShortcode;
use MyTrip\CruisesStudio\Frontend\BoatIncludedShortcode;
use MyTrip\CruisesStudio\Frontend\BoatNotIncludedShortcode;
use MyTrip\CruisesStudio\Frontend\BoatGalleryShortcode;
use MyTrip\CruisesStudio\Frontend\NextDeparturesShortcode;
use MyTrip\CruisesStudio\Api\VoyagePortClient;
use MyTrip\CruisesStudio\Core\Config;

/**
 * Bootstrap class for the MyTrip.AI Cruise Booking Engine plugin
 */
final class Bootstrap
{
    private static ?self $instance = null;
    private bool $initialized = false;
    private ?VoyagePortClient $apiClient = null;
    private ?Config $config = null;

    private function __construct()
    {
        // Private constructor to prevent direct instantiation
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function init(): void
    {
        if ($this->initialized) {
            return;
        }

        $this->initialized = true;

        // MUST come first: loadDependencies() pulls in legacy includes that call
        // SessionStore::start() at file scope, so the policy has to be in place
        // before anything can ask for a session.
        (new SessionPolicy())->register();

        $this->loadDependencies();
        $this->initHooks();
        $this->initServices();
    }

    private function loadDependencies(): void
    {
        // Load legacy includes for backward compatibility
        $this->loadLegacyIncludes();
        
        // Load AJAX handlers
        $this->loadAjaxHandlers();
    }

    private function initHooks(): void
    {
        add_action('plugins_loaded', [$this, 'loadTextDomain'], 10);
        add_action('init', [$this, 'registerShortcodes'], 10);
        add_action('wp_enqueue_scripts', [$this, 'conditionallyEnqueueAssets'], 10);
        add_action('wp_enqueue_scripts', [$this, 'registerAssets'], 10);
        add_action('plugins_loaded', [$this, 'registerAdmin'], 5);
        add_action('plugins_loaded', [LocalSchema::class, 'maybeUpgrade'], 5);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminScreenStyles'], 10);
        add_filter('do_shortcode_tag', [$this, 'enqueueStylesForRenderedShortcode'], 10, 2);
        add_action('init', [$this, 'registerRedirectHandler'], 10);

        register_activation_hook(MYTRIP_PLUGIN_FILE, [$this, 'activate']);
        register_deactivation_hook(MYTRIP_PLUGIN_FILE, [$this, 'deactivate']);
    }

    private function initServices(): void
    {
        // Initialize config and API client
        $this->config = new Config();
        $this->apiClient = new VoyagePortClient();

        // Wire up the DI container (boat/tour/search repositories, the
        // data-source registry, and the boat store resolver). This call was
        // missing: initializeServiceContainer() existed but nothing invoked
        // it, so ServiceContainer::getInstance()->get(...) threw "Service
        // not found" for every consumer (Admin\BoatsPage, the Boat/Tour
        // shortcodes) on every real request.
        $this->initializeServiceContainer();

        // Initialize search session hooks
        $searchSessionHooks = new SearchSessionHooks();
        $searchSessionHooks->register();
    }

    public function conditionallyEnqueueAssets(): void
    {
        global $post;

        if (!is_a($post, 'WP_Post')) {
            return;
        }

        // Shortcodes that require the search form/results assets.
        // NOTE: the registered form tag is hyphenated ('mytrip-search-form');
        // both hyphen and underscore variants are listed to be safe.
        $tags = [
            'mytrip-search-form', 'gbe-search-form',
            'mytrip_search_form', 'gbe_search_form',
            'mytrip_search_results', 'gbe_search_results',
        ];

        // Build a haystack from classic post_content AND page builders that
        // store their markup OUTSIDE post_content (Oxygen -> ct_builder_shortcodes,
        // Elementor -> _elementor_data). Without this, has_shortcode() against
        // post_content alone returns false on builder pages and the assets
        // (including the jQuery dependency) are never enqueued early.
        $haystack  = (string) $post->post_content;
        $haystack .= ' ' . (string) get_post_meta($post->ID, 'ct_builder_shortcodes', true);
        $haystack .= ' ' . (string) get_post_meta($post->ID, '_elementor_data', true);

        foreach ($tags as $tag) {
            if (strpos($haystack, $tag) !== false) {
                \MyTrip\CruisesStudio\Frontend\Assets::enqueueSearchFormAssets();
                return;
            }
        }
    }

    /**
     * Enqueue the consolidated shortcode stylesheet the moment one of this
     * plugin's shortcodes actually renders.
     *
     * Sniffing post_content is not enough: page builders keep their markup
     * elsewhere, and the Cruise Details page in particular has empty content
     * because an Oxygen template renders it. Hooking the render itself catches
     * every entry point — page content, builder templates, widgets, theme files
     * — and still loads nothing on pages where no shortcode of ours ran.
     *
     * @param string $output Shortcode output, returned untouched.
     * @param string $tag    Shortcode tag being rendered.
     * @return string
     */
    public function enqueueStylesForRenderedShortcode($output, $tag = '')
    {
        if (is_string($tag) && preg_match('/^(mytrip|gbe)[-_]/i', $tag)) {
            \MyTrip\CruisesStudio\Frontend\Assets::enqueueShortcodeStyles();
        }

        return $output;
    }

    /**
     * Enqueue the consolidated admin stylesheet on this plugin's screens only.
     *
     * Replaces the static <style> blocks the admin screens used to echo inline.
     * The post editor is included because the meta box carries its own styling.
     */
    public function enqueueAdminScreenStyles(string $hookSuffix = ''): void
    {
        $isPluginScreen = strpos($hookSuffix, 'mytrip') !== false
            || in_array($hookSuffix, ['post.php', 'post-new.php'], true);

        if (!$isPluginScreen) {
            return;
        }

        $rel  = 'assets/css/mytrip-admin-screens.css';
        $path = MYTRIP_PLUGIN_DIR . $rel;

        wp_enqueue_style(
            'mytrip-admin-screens',
            MYTRIP_PLUGIN_URL . $rel,
            [],
            file_exists($path) ? (string) filemtime($path) : '1.0.0'
        );

        // The screen chrome used to be echoed as a <style> block at the top of each
        // render callback. wp-admin prints styles in the head, before those callbacks
        // run, so the CSS is attached here instead — it is deterministic per screen
        // and needs no render-time data.
        $screenCss = '';
        if (class_exists('MyTrip\\CruisesStudio\\Admin\\AdminStyle')) {
            $screenCss .= \MyTrip\CruisesStudio\Admin\AdminStyle::baseCss();
        }
        if (strpos($hookSuffix, 'mytrip-boats') !== false
            && class_exists('MyTrip\\CruisesStudio\\Admin\\BoatsPage')) {
            $screenCss .= \MyTrip\CruisesStudio\Admin\BoatsPage::extraCss();
        }
        if (strpos($hookSuffix, 'mytrip-cruise-lines') !== false
            && class_exists('MyTrip\\CruisesStudio\\Admin\\CruiseLinesPage')) {
            $screenCss .= \MyTrip\CruisesStudio\Admin\CruiseLinesPage::extraCss();
        }
        if (strpos($hookSuffix, 'mytrip-install-wizard') !== false
            && class_exists('MyTrip\\CruisesStudio\\Admin\\InstallWizard')) {
            $screenCss .= \MyTrip\CruisesStudio\Admin\InstallWizard::getCss();
        }

        if (trim($screenCss) !== '') {
            wp_add_inline_style('mytrip-admin-screens', $screenCss);
        }
    }

    public function loadTextDomain(): void
    {
        // Plugins hosted on WordPress.org have their translations loaded
        // automatically since WP 4.6, so no manual load_plugin_textdomain() call
        // is needed here.
    }

    public function registerAssets(): void
    {
        // Bundled jQuery plugins used by the departures/promotions tables. They are
        // only REGISTERED here; the shortcodes that need them list the handles as
        // dependencies, so nothing is emitted on pages that do not use those tables.
        // Registering once beats enqueueing at each of the three call sites.
        wp_register_script(
            'mytrip-stacktable',
            MYTRIP_PLUGIN_URL . 'js/stacktable.js',
            ['jquery'],
            '1.0.2',
            true
        );
        wp_register_script(
            'mytrip-simple-load-more',
            MYTRIP_PLUGIN_URL . 'js/jquery.simpleLoadMore.js',
            ['jquery'],
            '1.5.2',
            true
        );
    }

    public function registerAdmin(): void
    {
        if (is_admin()) {
            // Initialize services if not already done
            if ($this->apiClient === null) {
                $this->config = new Config();
                $this->apiClient = new VoyagePortClient();
            }
            
            // Register modern settings page
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\SettingsPage')) {
                $settings = new \MyTrip\CruisesStudio\Admin\SettingsPage();
                $settings->register();
            }

            // Register install wizard
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\InstallWizard')) {
                $wizard = new \MyTrip\CruisesStudio\Admin\InstallWizard();
                $wizard->register();
            }
            
            // Register meta box
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\MetaBox')) {
                $metaBox = new \MyTrip\CruisesStudio\Admin\MetaBox($this->apiClient);
                $metaBox->register();
            }
            
            // Register Widgety Cruises page
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\WidgetyCruisesPage')) {
                $widgetyCruisesPage = new \MyTrip\CruisesStudio\Admin\WidgetyCruisesPage();
                $widgetyCruisesPage->register();
            }

            // Register Galapagos Cruises page
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\GalapagosCruisesPage')) {
                $galapagosCruisesPage = new \MyTrip\CruisesStudio\Admin\GalapagosCruisesPage();
                $galapagosCruisesPage->register();
            }

            // Register My Boats page
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\BoatsPage')) {
                $boatsPage = new \MyTrip\CruisesStudio\Admin\BoatsPage();
                $boatsPage->register();
            }

            // Register Itinerary editor (AJAX save handler)
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\ItineraryPage')) {
                $itineraryPage = new \MyTrip\CruisesStudio\Admin\ItineraryPage();
                $itineraryPage->register();
            }

            // Register Fixed dates editor (AJAX save handler)
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\FixedDatesPage')) {
                $fixedDatesPage = new \MyTrip\CruisesStudio\Admin\FixedDatesPage();
                $fixedDatesPage->register();
            }

            // Register Availability manager (AJAX save + mark-checked handlers)
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\AvailabilityPage')) {
                $availabilityPage = new \MyTrip\CruisesStudio\Admin\AvailabilityPage();
                $availabilityPage->register();
            }

            // Register Cruise Lines catalog page
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\CruiseLinesPage')) {
                $cruiseLinesPage = new \MyTrip\CruisesStudio\Admin\CruiseLinesPage();
                $cruiseLinesPage->register();
            }

            // Register Inquiries & Reservations page (local copy of submitted requests)
            if (class_exists('MyTrip\\CruisesStudio\\Admin\\RequestsPage')) {
                $requestsPage = new \MyTrip\CruisesStudio\Admin\RequestsPage();
                $requestsPage->register();
            }

            // Migrate legacy option keys to canonical ones if needed
            $this->migrateSettingsOptions();

            // Run gbe_ → mytrip_ database migration (idempotent, version-gated)
            Migrator::migrate();
        }
    }

    public function registerRedirectHandler(): void
    {
        if (class_exists('MyTrip\\CruisesStudio\\Core\\RedirectHandler')) {
            $redirectHandler = new \MyTrip\CruisesStudio\Core\RedirectHandler();
            $redirectHandler->register();
        }
    }

    /**
     * Migrate legacy option keys to canonical ones
     */
    private function migrateSettingsOptions(): void
    {
        $migrations = [
            'galapagos_search_engine_api_key' => 'mytrip_api_key',
            'galapagos_search_engine_user_email' => 'mytrip_api_user_email',
            'galapagos_search_engine_user_password' => 'mytrip_api_password',
        ];

        foreach ($migrations as $oldKey => $newKey) {
            $oldValue = get_option($oldKey);
            if ($oldValue && !get_option($newKey)) {
                update_option($newKey, $oldValue);
            }
        }

        // Migrate routing settings from cookies to options
        if (isset($_COOKIE['mytrip_settings_routes'])) {
            $routes = json_decode( sanitize_text_field( wp_unslash( $_COOKIE['mytrip_settings_routes'] ) ), true);
            if (is_array($routes)) {
                if (isset($routes['results']) && !get_option('mytrip_results_page_id')) {
                    update_option('mytrip_results_page_id', intval($routes['results']));
                }
                if (isset($routes['boat_summary']) && !get_option('mytrip_boat_details_page_id')) {
                    update_option('mytrip_boat_details_page_id', intval($routes['boat_summary']));
                }
                if (isset($routes['thankyou_page']) && !get_option('mytrip_thankyou_page_id')) {
                    update_option('mytrip_thankyou_page_id', intval($routes['thankyou_page']));
                }
            }
        }
    }

    public function activate(): void
    {
        // Plugin activation logic
        flush_rewrite_rules();

        // Create/upgrade local-mode tables immediately on activation, rather
        // than waiting for the next plugins_loaded request.
        LocalSchema::maybeUpgrade();

        if (class_exists('MyTrip\\CruisesStudio\\Admin\\InstallWizard')) {
            \MyTrip\CruisesStudio\Admin\InstallWizard::flagPostActivationRedirect();
        }
    }

    public function deactivate(): void
    {
        // Plugin deactivation logic
        flush_rewrite_rules();
    }

    private function loadLegacyIncludes(): void
    {
        $pluginDir = MYTRIP_PLUGIN_DIR;
        
        // Load functions.php for backward compatibility
        require_once $pluginDir . 'functions.php';
        
        // Load auth-check functions (needed for admin meta boxes)
        require_once $pluginDir . 'inc/auth-check.php';
        
        // Load legacy shortcodes (will be refactored later)
        $this->loadLegacyShortcodes($pluginDir);
    }

    private function loadLegacyShortcodes(string $pluginDir): void
    {
        // Skip loading shortcodes in admin to prevent session conflicts
        if (is_admin()) {
            return;
        }

        // Initialize dependencies if not already done
        if (!$this->config) {
            $this->config = new Config();
        }
        if (!$this->apiClient) {
            $this->apiClient = new VoyagePortClient();
        }

        // Register boat shortcodes with proper error handling
        $boatFacilitiesShortcode = new BoatFacilitiesShortcode($this->apiClient, $this->config);
        $boatFacilitiesShortcode->register();
        
        $boatFeaturesShortcode = new BoatFeaturesShortcode($this->apiClient, $this->config);
        $boatFeaturesShortcode->register();
        
        $boatIncludedShortcode = new BoatIncludedShortcode($this->apiClient, $this->config);
        $boatIncludedShortcode->register();
        
        $boatNotIncludedShortcode = new BoatNotIncludedShortcode($this->apiClient, $this->config);
        $boatNotIncludedShortcode->register();
        
        $boatGalleryShortcode = new BoatGalleryShortcode();
        $boatGalleryShortcode->register();

        // Register other shortcodes
        $shortcodesToRegister = [
            'BoatNameShortcode',
            'BoatDescriptionShortcode',
            'BoatCapacityShortcode',
            'BoatCategoryShortcode',
            'BoatCabinsShortcode',
            'BoatCabinsDisplayShortcode',
            'BoatItinerariesShortcode',
            'BoatDeckplansShortcode',
            'BoatPoliciesShortcode',
            'SelectedDateShortcode',
        ];

        foreach ($shortcodesToRegister as $shortcodeClass) {
            $fullClassName = "MyTrip\\CruisesStudio\\Frontend\\{$shortcodeClass}";
            if (class_exists($fullClassName)) {
                try {
                    // Use registerStatic for classes that have instance-based register methods
                    if (method_exists($fullClassName, 'registerStatic')) {
                        $fullClassName::registerStatic($this->apiClient, $this->config->getPluginDir());
                    } elseif (method_exists($fullClassName, 'register') && (new \ReflectionMethod($fullClassName, 'register'))->isStatic()) {
                        // Call static register method with parameters
                        $fullClassName::register($this->apiClient, $this->config->getPluginDir());
                    } else {
                        // Create instance and call register method
                        $instance = new $fullClassName($this->apiClient, $this->config->getPluginDir());
                        $instance->register();
                    }
                } catch (\Throwable $e) {
                    mytrip_log("MyTrip: Failed to register {$shortcodeClass}: " . $e->getMessage());
                }
            }
        }

        $shortcodeFiles = [
            // 'shortcodes/render-search-results.php', // Replaced with modern SearchResultsShortcode
            'shortcodes/mytrip-side-form.php',
            'shortcodes/render-boat-parts.php',
            'shortcodes/mytrip-inquire-form.php',
            'shortcodes/mytrip-booking-forms.php',
            'shortcodes/gbe_product_successfully_added_to_cart.php',
            'shortcodes/mytrip-failed-adding-to-cart-message.php',
            'shortcodes/show-date-departures.php',
            'shortcodes/promotions.php',
        ];

        // Load boat shortcodes (restore original functionality)
        // Note: 'features', 'facilities', 'included', 'not-included', 'gallery' removed as they're now handled by modern shortcode classes
        // Note: 'description', 'cabins', 'deck-plans', 'policies' removed as they're now handled by modern shortcode classes
        $boatShortcodes = [
            'capacity', 'min-price'
        ];

        foreach ($boatShortcodes as $shortcode) {
            $shortcodeFiles[] = "shortcodes/boat-shortcodes/{$shortcode}.php";
        }

        // Load tour shortcodes
        $tourShortcodes = ['description', 'resume', 'highlights'];
        foreach ($tourShortcodes as $shortcode) {
            $shortcodeFiles[] = "shortcodes/tour-shortcodes/{$shortcode}.php";
        }

        // Load widgety shortcodes
        $widgetyShortcodes = [
            'get-widgety-antarctica-cruises', 'get-widgety-ships', 'get-widgety_day_by_day',
            'get-widgety-deck-plans', 'get_widgety_description', 'get-widgety-cabins',
            'get-widgety-gallery', 'get-widgety-features', 'get-widgety-facilities'
        ];

        foreach ($widgetyShortcodes as $shortcode) {
            $shortcodeFiles[] = "shortcodes/widgety-shortcodes/{$shortcode}.php";
        }

        // Load all shortcode files
        foreach ($shortcodeFiles as $file) {
            $filePath = $pluginDir . $file;
            if (file_exists($filePath)) {
                require_once $filePath;
            }
        }

        // Do not load legacy admin settings; replaced by Admin\SettingsPage
    }

    /**
     * Load AJAX handlers
     */
    private function loadAjaxHandlers(): void
    {
        $pluginDir = MYTRIP_PLUGIN_DIR;
        
        // Load AJAX handler files
        $ajaxFiles = [
            'inc/submit-inquire.php',
            'inc/submit-request.php',
            'inc/submit-reserve.php'
        ];
        
        foreach ($ajaxFiles as $file) {
            $filePath = $pluginDir . $file;
            if (file_exists($filePath)) {
                require_once $filePath;
            }
        }
    }

    public function __clone()
    {
        // Prevent cloning
    }

    public function __wakeup()
    {
        // Prevent unserialization
    }

    /**
     * Initialize service container
     */
    private function initializeServiceContainer(): void
    {
        $container = \MyTrip\CruisesStudio\Services\ServiceContainer::getInstance();
        $container->initializeDefaults();
    }

    /**
     * Register all shortcode classes
     */
    public function registerShortcodes(): void
    {
        // Search engine shortcodes (priority)
        if (class_exists('\MyTrip\CruisesStudio\Shortcodes\SearchEngine\SearchFormShortcode')) {
            $searchForm = new \MyTrip\CruisesStudio\Shortcodes\SearchEngine\SearchFormShortcode('mytrip_search_form');
            $searchForm->register();
            // Legacy alias
            $searchFormLegacy = new \MyTrip\CruisesStudio\Shortcodes\SearchEngine\SearchFormShortcode('gbe_search_form');
            $searchFormLegacy->register();
        }
        
        // Register the new SearchResultsShortcode with proper dependencies
        if (class_exists('\MyTrip\CruisesStudio\Frontend\SearchResultsShortcode')) {
            $apiClient = new \MyTrip\CruisesStudio\Api\VoyagePortClient();
            $searchRepository = new \MyTrip\CruisesStudio\Repositories\SearchRepository($apiClient);
            $searchResults = new \MyTrip\CruisesStudio\Frontend\SearchResultsShortcode($searchRepository);
            $searchResults->register();
        }

        // Register new session-based boat shortcodes with different names to avoid conflicts
        if (class_exists('\MyTrip\CruisesStudio\Frontend\BannerPhotosShortcode')) {
            $bannerPhotos = new \MyTrip\CruisesStudio\Frontend\BannerPhotosShortcode();
            $bannerPhotos->register();
        }

        // Register NextDeparturesShortcode (needs to be here for AJAX to work)
        if (class_exists('\MyTrip\CruisesStudio\Frontend\NextDeparturesShortcode')) {
            $nextDepartures = new \MyTrip\CruisesStudio\Frontend\NextDeparturesShortcode(
                new \MyTrip\CruisesStudio\Api\VoyagePortClient(),
                new \MyTrip\CruisesStudio\Core\Config()
            );
            $nextDepartures->register();
        }

        // Note: Boat shortcodes are now registered in loadLegacyShortcodes() method
        // to avoid duplicate registration and constructor parameter issues

        // Note: BoatCabinsShortcode and BoatGalleryShortcode are also registered 
        // in loadLegacyShortcodes() method to avoid duplicate registration

        if (class_exists('\MyTrip\CruisesStudio\Frontend\BoatItinerariesShortcode')) {
            $boatItineraries = new \MyTrip\CruisesStudio\Frontend\BoatItinerariesShortcode();
            $boatItineraries->register();
        }

        // Register BoatMinPriceShortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\BoatMinPriceShortcode')) {
            $apiClient = new \MyTrip\CruisesStudio\Api\VoyagePortClient();
            $boatRepository = new \MyTrip\CruisesStudio\Repositories\BoatRepository($apiClient);
            $boatMinPrice = new \MyTrip\CruisesStudio\Frontend\BoatMinPriceShortcode(
                $boatRepository,
                new \MyTrip\CruisesStudio\Core\Config()
            );
            $boatMinPrice->register();
        }
        
        // Register Widgety shortcodes
        $this->registerWidgetyShortcodes();

        // Boat shortcodes (excluding those replaced by session-based ones)
        $boatShortcodes = [
            'mytrip-available-cabins' => \MyTrip\CruisesStudio\Shortcodes\Boat\AvailableCabinsShortcode::class,
        ];

        // Tour shortcodes
        $tourShortcodes = [
            'mytrip-tour-description' => \MyTrip\CruisesStudio\Shortcodes\Tour\DescriptionShortcode::class,
            'mytrip-tour-highlights' => \MyTrip\CruisesStudio\Shortcodes\Tour\HighlightsShortcode::class,
            'mytrip-tour-resume' => \MyTrip\CruisesStudio\Shortcodes\Tour\ResumeShortcode::class,
        ];

        // Search engine shortcodes
        $searchEngineShortcodes = [
            'mytrip-search-form' => \MyTrip\CruisesStudio\Shortcodes\SearchEngine\SearchFormShortcode::class,
            'mytrip-side-form' => \MyTrip\CruisesStudio\Shortcodes\SearchEngine\SideFormShortcode::class,
        ];

        // Combine all shortcodes
        $allShortcodes = array_merge($boatShortcodes, $tourShortcodes, $searchEngineShortcodes);

        // Register each shortcode with backward-compatible alias
        foreach ($allShortcodes as $tag => $className) {
            if (class_exists($className)) {
                $shortcode = new $className($tag);
                $shortcode->register();

                // Register legacy gbe-* alias
                $legacyTag = str_replace('mytrip-', 'gbe-', $tag);
                $legacyShortcode = new $className($legacyTag);
                $legacyShortcode->register();
            }
        }

    }

    /**
     * Register Widgety shortcodes
     */
    private function registerWidgetyShortcodes(): void
    {
        // Check if Widgety credentials are configured
        $token = get_option('mytrip_widgety_token', '');
        $appId = get_option('mytrip_widgety_app_id', '');
        
        if (empty($token) || empty($appId)) {
            return;
        }
        
        // Initialize Widgety dependencies
        if (!class_exists('\MyTrip\CruisesStudio\Api\WidgetyClient')) {
            return;
        }
        
        $widgetyClient = new \MyTrip\CruisesStudio\Api\WidgetyClient($token, $appId);
        $widgetyRepository = new \MyTrip\CruisesStudio\Repositories\WidgetyRepository($widgetyClient);
        $config = new \MyTrip\CruisesStudio\Core\Config();
        
        // Register Widgety Boat Name shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\BoatNameShortcode')) {
            $boatName = new \MyTrip\CruisesStudio\Frontend\Widgety\BoatNameShortcode($widgetyRepository, $config);
            $boatName->register();
        }
        
        // Register Widgety Boat Description shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\BoatDescriptionShortcode')) {
            $boatDescription = new \MyTrip\CruisesStudio\Frontend\Widgety\BoatDescriptionShortcode($widgetyRepository, $config);
            $boatDescription->register();
        }
        
        // Register Widgety Banner shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\BannerShortcode')) {
            $banner = new \MyTrip\CruisesStudio\Frontend\Widgety\BannerShortcode($widgetyRepository, $config);
            $banner->register();
        }
        
        // Register Widgety Gallery shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\GalleryShortcode')) {
            $gallery = new \MyTrip\CruisesStudio\Frontend\Widgety\GalleryShortcode($widgetyRepository, $config);
            $gallery->register();
        }
        
        // Register Widgety Cabins shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\CabinsShortcode')) {
            $cabins = new \MyTrip\CruisesStudio\Frontend\Widgety\CabinsShortcode($widgetyRepository, $config);
            $cabins->register();
        }
        
        // Register Widgety DeckPlans shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\DeckPlansShortcode')) {
            $deckPlans = new \MyTrip\CruisesStudio\Frontend\Widgety\DeckPlansShortcode($widgetyRepository, $config);
            $deckPlans->register();
        }
        
        // Register Widgety Features shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\FeaturesShortcode')) {
            $features = new \MyTrip\CruisesStudio\Frontend\Widgety\FeaturesShortcode($widgetyRepository, $config);
            $features->register();
        }
        
        // Register Widgety Facilities shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\FacilitiesShortcode')) {
            $facilities = new \MyTrip\CruisesStudio\Frontend\Widgety\FacilitiesShortcode($widgetyRepository, $config);
            $facilities->register();
        }
        
        // Register Widgety Cruise Name shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\CruiseNameShortcode')) {
            $cruiseName = new \MyTrip\CruisesStudio\Frontend\Widgety\CruiseNameShortcode($widgetyRepository, $config);
            $cruiseName->register();
        }
        
        // Register Widgety Cruise Description shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\CruiseDescriptionShortcode')) {
            $cruiseDescription = new \MyTrip\CruisesStudio\Frontend\Widgety\CruiseDescriptionShortcode($widgetyRepository, $config);
            $cruiseDescription->register();
        }
        
        // Register Widgety Cruise Dates shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\CruiseDatesShortcode')) {
            $cruiseDates = new \MyTrip\CruisesStudio\Frontend\Widgety\CruiseDatesShortcode($widgetyRepository, $config);
            $cruiseDates->register();
        }
        
        // Register Widgety Cruise Pricing shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\CruisePricingShortcode')) {
            $cruisePricing = new \MyTrip\CruisesStudio\Frontend\Widgety\CruisePricingShortcode($widgetyRepository, $config);
            $cruisePricing->register();
        }
        
        // Register Widgety Cruise Itinerary shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\CruiseItineraryShortcode')) {
            $cruiseItinerary = new \MyTrip\CruisesStudio\Frontend\Widgety\CruiseItineraryShortcode($widgetyRepository, $config);
            $cruiseItinerary->register();
        }

        // Register Widgety Cruise Banner shortcode
        if (class_exists('\MyTrip\CruisesStudio\Frontend\Widgety\CruiseBannerShortcode')) {
            $cruiseBanner = new \MyTrip\CruisesStudio\Frontend\Widgety\CruiseBannerShortcode($widgetyRepository, $config);
            $cruiseBanner->register();
        }
    }
}
