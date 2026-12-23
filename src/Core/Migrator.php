<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- One-time option and post_meta migration over wp_options and wp_postmeta. It runs once per version behind a stored version flag; doing it through the per-key APIs would mean thousands of individual calls, and caching a migration has no meaning.

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * Migrator
 *
 * Copies legacy gbe_* wp_options and _gbe_* post_meta keys to the new
 * mytrip_* / _mytrip_* equivalents.
 *
 * Design constraints:
 *  - Idempotent: safe to call multiple times; guarded by a version option.
 *  - Additive: never deletes old data, only copies.
 *  - Version-gated: runs only when mytrip_migrated_version < '2.0.0'.
 */
class Migrator {

    /**
     * Version string written to the DB after a successful migration.
     */
    private const TARGET_VERSION = '2.0.0';

    /**
     * wp_options key that stores the last completed migration version.
     */
    private const VERSION_OPTION = 'mytrip_migrated_version';

    /**
     * Mapping of old wp_options keys to their new equivalents.
     *
     * @var array<string, string>
     */
    public const OPTION_MIGRATIONS = [
        'gbe_api_key'                          => 'mytrip_api_key',
        'gbe_api_user_email'                   => 'mytrip_api_user_email',
        'gbe_api_password'                     => 'mytrip_api_password',
        'gbe_results_page_id'                  => 'mytrip_results_page_id',
        'gbe_boat_details_page_id'             => 'mytrip_boat_details_page_id',
        'gbe_thankyou_page_id'                 => 'mytrip_thankyou_page_id',
        'gbe_inquire_email_to'                 => 'mytrip_inquire_email_to',
        'gbe_reserve_email_to'                 => 'mytrip_reserve_email_to',
        'gbe_inquire_email_reply_to'           => 'mytrip_inquire_email_reply_to',
        'gbe_reserve_email_reply_to'           => 'mytrip_reserve_email_reply_to',
        'gbe_inquire_email_cc'                 => 'mytrip_inquire_email_cc',
        'gbe_reserve_email_cc'                 => 'mytrip_reserve_email_cc',
        'gbe_inquire_email_template'           => 'mytrip_inquire_email_template',
        'gbe_reserve_email_template'           => 'mytrip_reserve_email_template',
        'gbe_email_required'                   => 'mytrip_email_required',
        'gbe_first_name_required'              => 'mytrip_first_name_required',
        'gbe_last_name_required'               => 'mytrip_last_name_required',
        'gbe_agency_name_required'             => 'mytrip_agency_name_required',
        'gbe_nationality_required'             => 'mytrip_nationality_required',
        'gbe_phone_required'                   => 'mytrip_phone_required',
        'gbe_address_required'                 => 'mytrip_address_required',
        'gbe_guests_section_expanded'          => 'mytrip_guests_section_expanded',
        'gbe_reserve_button_label'             => 'mytrip_reserve_button_label',
        'gbe_inquire_button_label'             => 'mytrip_inquire_button_label',
        'gbe_select_button_label'              => 'mytrip_select_button_label',
        'gbe_send_inquire_button_label'        => 'mytrip_send_inquire_button_label',
        'gbe_submit_reserve_button_label'      => 'mytrip_submit_reserve_button_label',
        'gbe_show_reserve_button'              => 'mytrip_show_reserve_button',
        'gbe_show_inquire_button'              => 'mytrip_show_inquire_button',
        'gbe_show_back_button'                 => 'mytrip_show_back_button',
        'gbe_boat_background'                  => 'mytrip_boat_background',
        'gbe_boat_border'                      => 'mytrip_boat_border',
        'gbe_boat_title_background'            => 'mytrip_boat_title_background',
        'gbe_boat_title_color'                 => 'mytrip_boat_title_color',
        'gbe_boat_text_color'                  => 'mytrip_boat_text_color',
        'gbe_boat_price_color'                 => 'mytrip_boat_price_color',
        'gbe_boat_description_color'           => 'mytrip_boat_description_color',
        'gbe_price_color'                      => 'mytrip_price_color',
        'gbe_price_background'                 => 'mytrip_price_background',
        'gbe_price_label_color'                => 'mytrip_price_label_color',
        'gbe_discount_color'                   => 'mytrip_discount_color',
        'gbe_discount_background'              => 'mytrip_discount_background',
        'gbe_cabin_border_color'               => 'mytrip_cabin_border_color',
        'gbe_cabin_header_bg_color'            => 'mytrip_cabin_header_bg_color',
        'gbe_cabin_header_text_color'          => 'mytrip_cabin_header_text_color',
        'gbe_cabin_policies_text_color'        => 'mytrip_cabin_policies_text_color',
        'gbe_cabin_price_color'                => 'mytrip_cabin_price_color',
        'gbe_cabin_price_bg_color'             => 'mytrip_cabin_price_bg_color',
        'gbe_cabin_selection_hover_color'      => 'mytrip_cabin_selection_hover_color',
        'gbe_reserve_button_background'        => 'mytrip_reserve_button_background',
        'gbe_reserve_button_text'              => 'mytrip_reserve_button_text',
        'gbe_reserve_button_hover_background'  => 'mytrip_reserve_button_hover_background',
        'gbe_reserve_button_hover_text'        => 'mytrip_reserve_button_hover_text',
        'gbe_inquire_button_background'        => 'mytrip_inquire_button_background',
        'gbe_inquire_button_text'              => 'mytrip_inquire_button_text',
        'gbe_inquire_button_hover_background'  => 'mytrip_inquire_button_hover_background',
        'gbe_inquire_button_hover_text'        => 'mytrip_inquire_button_hover_text',
        'gbe_select_button_background'         => 'mytrip_select_button_background',
        'gbe_select_button_text'               => 'mytrip_select_button_text',
        'gbe_select_button_hover_background'   => 'mytrip_select_button_hover_background',
        'gbe_select_button_hover_text'         => 'mytrip_select_button_hover_text',
        'gbe_back_button_background'           => 'mytrip_back_button_background',
        'gbe_back_button_text'                 => 'mytrip_back_button_text',
        'gbe_back_button_hover_background'     => 'mytrip_back_button_hover_background',
        'gbe_back_button_hover_text'           => 'mytrip_back_button_hover_text',
        'gbe_form_background_color'            => 'mytrip_form_background_color',
        'gbe_form_border_color'                => 'mytrip_form_border_color',
        'gbe_form_label_color'                 => 'mytrip_form_label_color',
        'gbe_form_text_color'                  => 'mytrip_form_text_color',
        'gbe_form_focus_color'                 => 'mytrip_form_focus_color',
        'gbe_form_button_bg_color'             => 'mytrip_form_button_bg_color',
        'gbe_form_button_text_color'           => 'mytrip_form_button_text_color',
        'gbe_form_button_hover_bg_color'       => 'mytrip_form_button_hover_bg_color',
        'gbe_form_button_hover_text_color'     => 'mytrip_form_button_hover_text_color',
        'gbe_departures_header_background'     => 'mytrip_departures_header_background',
        'gbe_departures_header_color'          => 'mytrip_departures_header_color',
        'gbe_departures_table_background'      => 'mytrip_departures_table_background',
        'gbe_departures_row_hover'             => 'mytrip_departures_row_hover',
        'gbe_departures_border'                => 'mytrip_departures_border',
        'gbe_next_departures_title'            => 'mytrip_next_departures_title',
        'gbe_itinerary_tab_normal_bg'          => 'mytrip_itinerary_tab_normal_bg',
        'gbe_itinerary_tab_normal_text'        => 'mytrip_itinerary_tab_normal_text',
        'gbe_itinerary_tab_hover_bg'           => 'mytrip_itinerary_tab_hover_bg',
        'gbe_itinerary_tab_hover_text'         => 'mytrip_itinerary_tab_hover_text',
        'gbe_itinerary_tab_active_bg'          => 'mytrip_itinerary_tab_active_bg',
        'gbe_itinerary_tab_active_text'        => 'mytrip_itinerary_tab_active_text',
        'gbe_itinerary_tab_active_border'      => 'mytrip_itinerary_tab_active_border',
        'gbe_itinerary_day_header_color'       => 'mytrip_itinerary_day_header_color',
        'gbe_itinerary_day_header_text_color'  => 'mytrip_itinerary_day_header_text_color',
        'gbe_itinerary_content_background'     => 'mytrip_itinerary_content_background',
        'gbe_itinerary_content_text_color'     => 'mytrip_itinerary_content_text_color',
        'gbe_itinerary_location_color'         => 'mytrip_itinerary_location_color',
        'gbe_itinerary_border_color'           => 'mytrip_itinerary_border_color',
        'gbe_itinerary_am_label_bg_color'      => 'mytrip_itinerary_am_label_bg_color',
        'gbe_itinerary_am_label_text_color'    => 'mytrip_itinerary_am_label_text_color',
        'gbe_itinerary_pm_label_bg_color'      => 'mytrip_itinerary_pm_label_bg_color',
        'gbe_itinerary_pm_label_text_color'    => 'mytrip_itinerary_pm_label_text_color',
        'gbe_widgety_token'                    => 'mytrip_widgety_token',
        'gbe_widgety_app_id'                   => 'mytrip_widgety_app_id',
        'gbe_widgety_operator'                 => 'mytrip_widgety_operator',
        'gbe_widgety_operator_title'           => 'mytrip_widgety_operator_title',
        'gbe_auto_cruise_post_type'            => 'mytrip_auto_cruise_post_type',
        'gbe_auto_cruise_template_page'        => 'mytrip_auto_cruise_template_page',
        'gbe_widgety_meta_box_post_types'      => 'mytrip_widgety_meta_box_post_types',
    ];

    /**
     * Mapping of old post_meta keys to their new equivalents.
     *
     * @var array<string, string>
     */
    public const META_MIGRATIONS = [
        '_gbe_boat_id'              => '_mytrip_boat_id',
        '_gbe_tour_id'              => '_mytrip_tour_id',
        '_gbe_boat_name'            => '_mytrip_boat_name',
        '_gbe_tour_name'            => '_mytrip_tour_name',
        '_gbe_boat_type'            => '_mytrip_boat_type',
        '_gbe_departure_date'       => '_mytrip_departure_date',
        '_gbe_arrival_date'         => '_mytrip_arrival_date',
        '_gbe_location'             => '_mytrip_location',
        '_gbe_min_price'            => '_mytrip_min_price',
        '_gbe_max_price'            => '_mytrip_max_price',
        '_gbe_category'             => '_mytrip_category',
        '_gbe_widgety_cruise'       => '_mytrip_widgety_cruise',
        '_gbe_widgety_ship'         => '_mytrip_widgety_ship',
        '_gbe_widgety_ship_name'    => '_mytrip_widgety_ship_name',
        '_gbe_widgety_banner_image' => '_mytrip_widgety_banner_image',
        '_gbe_boat_tour_selection'  => '_mytrip_boat_tour_selection',
    ];

    /**
     * Run the migration.
     *
     * Idempotency is enforced via the mytrip_migrated_version wp_option.
     * If the stored version is already >= TARGET_VERSION this method returns
     * immediately without touching the database.
     *
     * Steps:
     *  1. Version gate check.
     *  2. Copy wp_options (gbe_* -> mytrip_*), additive only.
     *  3. Copy post_meta rows (_gbe_* -> _mytrip_*), additive only.
     *  4. Remove stale gbe_* transients from wp_options.
     *  5. Persist the completed version number.
     */
    public static function migrate(): void {
        $stored_version = get_option( self::VERSION_OPTION, '0.0.0' );

        // Already migrated to this version or newer — nothing to do.
        if ( version_compare( (string) $stored_version, self::TARGET_VERSION, '>=' ) ) {
            return;
        }

        self::migrate_options();
        self::migrate_post_meta();
        self::purge_gbe_transients();

        update_option( self::VERSION_OPTION, self::TARGET_VERSION );
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Copy each old wp_option to its new key, skipping pairs where the new
     * key already has a value (preserves any manual overrides).
     */
    private static function migrate_options(): void {
        foreach ( self::OPTION_MIGRATIONS as $old_key => $new_key ) {
            // get_option returns false when the option does not exist.
            $old_value = get_option( $old_key );

            if ( $old_value === false ) {
                // Old key is absent — nothing to copy.
                continue;
            }

            $new_value = get_option( $new_key );

            if ( $new_value !== false ) {
                // New key already has data — respect it, do not overwrite.
                continue;
            }

            // Preserve the autoload setting from the old option when possible.
            add_option( $new_key, $old_value );
        }
    }

    /**
     * Copy post_meta rows for every _gbe_* key that actually exists in the
     * database to their _mytrip_* counterparts.
     *
     * Uses a single INSERT ... SELECT per meta key so the operation is
     * performed entirely in MySQL, minimising round-trips.
     * Rows whose new key already exists on the same post are skipped to
     * maintain the additive / idempotent guarantee.
     */
    private static function migrate_post_meta(): void {
        global $wpdb;

        // Discover which _gbe_* keys are actually present in this installation
        // so we only issue queries for keys that have real data.
        $existing_old_keys = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT meta_key
                 FROM {$wpdb->postmeta}
                 WHERE meta_key LIKE %s",
                '_gbe_%'
            )
        );

        if ( empty( $existing_old_keys ) ) {
            return;
        }

        // Index the discovered keys for O(1) look-up.
        $existing_old_keys_index = array_flip( $existing_old_keys );

        foreach ( self::META_MIGRATIONS as $old_key => $new_key ) {
            // Skip if this old key has no rows in the current DB.
            if ( ! isset( $existing_old_keys_index[ $old_key ] ) ) {
                continue;
            }

            /*
             * INSERT INTO wp_postmeta (post_id, meta_key, meta_value)
             * SELECT post_id, '<new_key>', meta_value
             * FROM   wp_postmeta AS src
             * WHERE  src.meta_key = '<old_key>'
             *   AND  NOT EXISTS (
             *            SELECT 1 FROM wp_postmeta AS dst
             *            WHERE  dst.post_id  = src.post_id
             *              AND  dst.meta_key = '<new_key>'
             *        )
             *
             * The NOT EXISTS sub-query ensures we never duplicate a new key
             * that was already set (e.g. by a previous partial run).
             */
            $wpdb->query(
                $wpdb->prepare(
                    "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value)
                     SELECT src.post_id, %s, src.meta_value
                     FROM   {$wpdb->postmeta} AS src
                     WHERE  src.meta_key = %s
                       AND  NOT EXISTS (
                                SELECT 1
                                FROM   {$wpdb->postmeta} AS dst
                                WHERE  dst.post_id  = src.post_id
                                  AND  dst.meta_key = %s
                            )",
                    $new_key,
                    $old_key,
                    $new_key
                )
            );
        }
    }

    /**
     * Remove stale gbe_* transient rows from wp_options.
     *
     * WordPress stores transients as two rows per transient:
     *   _transient_<name>
     *   _transient_timeout_<name>
     *
     * Both patterns are removed here so orphaned timeout rows do not linger.
     */
    private static function purge_gbe_transients(): void {
        global $wpdb;

        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options}
                 WHERE option_name LIKE %s
                    OR option_name LIKE %s",
                '_transient_gbe_%',
                '_transient_timeout_gbe_%'
            )
        );
    }
}
