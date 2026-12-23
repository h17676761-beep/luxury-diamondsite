<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- dbDelta() is the WordPress-sanctioned API for
// creating/upgrading custom tables; there is no wpdb wrapper for CREATE TABLE, and nothing here is
// cacheable (the query IS the schema).

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * LocalSchema
 *
 * Creates and upgrades the custom tables that back locally-authored cruises
 * (Phase 2a of local mode): boats, cabins, boat photos, tours and
 * departures. Column layout for `mytrip_local_boats` mirrors the admin
 * payload produced by Admin\BoatsPage::SECTIONS field-by-field, including
 * the intentional `lentgh` misspelling (kept to match the existing payload
 * key so no translation layer is needed between the admin form and this
 * table).
 *
 * Idempotency is enforced via the mytrip_local_schema_version wp_option,
 * following the same pattern as Migrator::migrate().
 */
final class LocalSchema
{
    /**
     * Schema version. Bump this whenever a table definition below changes;
     * dbDelta() only runs again when the stored option is behind this value.
     */
    public const VERSION = '1.2.0';

    /**
     * wp_options key that stores the last applied schema version.
     */
    private const VERSION_OPTION = 'mytrip_local_schema_version';

    public static function tableBoats(): string
    {
        return $GLOBALS['wpdb']->prefix . 'mytrip_local_boats';
    }

    public static function tableCabins(): string
    {
        return $GLOBALS['wpdb']->prefix . 'mytrip_local_cabins';
    }

    public static function tablePhotos(): string
    {
        return $GLOBALS['wpdb']->prefix . 'mytrip_local_boat_photos';
    }

    public static function tableTours(): string
    {
        return $GLOBALS['wpdb']->prefix . 'mytrip_local_tours';
    }

    public static function tableDepartures(): string
    {
        return $GLOBALS['wpdb']->prefix . 'mytrip_local_departures';
    }

    /**
     * Run dbDelta() against every local table, but only when the stored
     * schema version is behind VERSION. Safe to call on every request
     * (e.g. from plugins_loaded) — the version guard makes repeat calls a
     * cheap get_option() no-op.
     */
    public static function maybeUpgrade(): void
    {
        $storedVersion = get_option(self::VERSION_OPTION, '0.0.0');

        if (version_compare((string) $storedVersion, self::VERSION, '>=')) {
            return;
        }

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charsetCollate = $GLOBALS['wpdb']->get_charset_collate();

        dbDelta(self::sqlBoats($charsetCollate));
        dbDelta(self::sqlCabins($charsetCollate));
        dbDelta(self::sqlPhotos($charsetCollate));
        dbDelta(self::sqlTours($charsetCollate));
        dbDelta(self::sqlDepartures($charsetCollate));

        update_option(self::VERSION_OPTION, self::VERSION);
    }

    private static function sqlBoats(string $charsetCollate): string
    {
        $table = self::tableBoats();

        return "CREATE TABLE {$table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(255) NULL DEFAULT NULL,
  code VARCHAR(255) NULL DEFAULT NULL,
  speciality VARCHAR(255) NULL DEFAULT NULL,
  unbranded_site VARCHAR(255) NULL DEFAULT NULL,
  description LONGTEXT NULL,
  included LONGTEXT NULL,
  not_included LONGTEXT NULL,
  dinning_resume LONGTEXT NULL,
  ticket_emission_policies LONGTEXT NULL,
  capacity INT NULL DEFAULT NULL,
  construction_year INT NULL DEFAULT NULL,
  lentgh VARCHAR(255) NULL DEFAULT NULL,
  width VARCHAR(255) NULL DEFAULT NULL,
  depth VARCHAR(255) NULL DEFAULT NULL,
  max_speed VARCHAR(255) NULL DEFAULT NULL,
  exterior_material VARCHAR(255) NULL DEFAULT NULL,
  electricity VARCHAR(255) NULL DEFAULT NULL,
  crew LONGTEXT NULL,
  departure_days VARCHAR(255) NULL DEFAULT NULL,
  min_cruise INT NULL DEFAULT NULL,
  price_from DECIMAL(10,2) NULL DEFAULT NULL,
  single_supplement INT NULL DEFAULT NULL,
  gds_commission INT NULL DEFAULT NULL,
  from_quito_ticket_price DECIMAL(10,2) NULL DEFAULT NULL,
  from_guayaquil_ticket_price DECIMAL(10,2) NULL DEFAULT NULL,
  ticket_emission TINYINT NULL DEFAULT NULL,
  min_age INT NULL DEFAULT NULL,
  child_age INT NULL DEFAULT NULL,
  children_policy VARCHAR(255) NULL DEFAULT NULL,
  child_discount INT NULL DEFAULT NULL,
  group_min INT NULL DEFAULT NULL,
  group_discount INT NULL DEFAULT NULL,
  cabin_management_type INT NULL DEFAULT NULL,
  boat_score INT NULL DEFAULT NULL,
  gds_order INT NULL DEFAULT NULL,
  draft TINYINT NULL DEFAULT NULL,
  created_at DATETIME NULL DEFAULT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY  (id)
) {$charsetCollate};";
    }

    private static function sqlCabins(string $charsetCollate): string
    {
        $table = self::tableCabins();

        return "CREATE TABLE {$table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  boat_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NULL DEFAULT NULL,
  description TEXT NULL,
  single_supplement INT NULL DEFAULT NULL,
  allow_extra_bed TINYINT NULL DEFAULT NULL,
  photo_attachment_id BIGINT UNSIGNED NULL DEFAULT NULL,
  sort_order INT NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY boat_id (boat_id)
) {$charsetCollate};";
    }

    private static function sqlPhotos(string $charsetCollate): string
    {
        $table = self::tablePhotos();

        return "CREATE TABLE {$table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  boat_id BIGINT UNSIGNED NOT NULL,
  type CHAR(1) NOT NULL,
  attachment_id BIGINT UNSIGNED NULL DEFAULT NULL,
  url TEXT NULL,
  caption VARCHAR(255) NULL DEFAULT NULL,
  sort_order INT NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY boat_id (boat_id)
) {$charsetCollate};";
    }

    private static function sqlTours(string $charsetCollate): string
    {
        $table = self::tableTours();

        return "CREATE TABLE {$table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  boat_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NULL DEFAULT NULL,
  days INT NULL DEFAULT NULL,
  data LONGTEXT NULL,
  created_at DATETIME NULL DEFAULT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY boat_id (boat_id)
) {$charsetCollate};";
    }

    private static function sqlDepartures(string $charsetCollate): string
    {
        $table = self::tableDepartures();

        return "CREATE TABLE {$table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  boat_id BIGINT UNSIGNED NOT NULL,
  tour_id BIGINT UNSIGNED NULL DEFAULT NULL,
  departure_date DATE NOT NULL,
  price DECIMAL(10,2) NULL DEFAULT NULL,
  capacity INT NULL DEFAULT NULL,
  available INT NULL DEFAULT NULL,
  cabin_type VARCHAR(100) NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY boat_id (boat_id),
  KEY tour_id (tour_id),
  KEY departure_date (departure_date)
) {$charsetCollate};";
    }
}
