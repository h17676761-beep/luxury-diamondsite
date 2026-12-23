<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- mytrip_local_departures/boats/boat_photos/tours
// are this plugin's own custom tables (see Core\LocalSchema); there is no wpdb wrapper for an
// arbitrary date-range/boat search against a bespoke schema, so $wpdb->get_results()/get_row() with
// $wpdb->prepare() (using %i for identifiers) are the correct, WordPress-sanctioned tools here.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- same small, frequently-changing
// per-agency tables LocalDataSource/LocalBoatStore already query uncached; object-cache wrapping
// would add invalidation complexity with no measurable benefit at this scale.

declare(strict_types=1);

namespace MyTrip\CruisesStudio\DataSource\Search;

defined('ABSPATH') || exit;

use MyTrip\CruisesStudio\Admin\GalapagosCruisesPage;
use MyTrip\CruisesStudio\Core\LocalSchema;
use MyTrip\CruisesStudio\DataSource\SourceId;
use wpdb;

/**
 * Finds LOCAL boats (Core\LocalSchema tables) matching a cruise-search
 * date window and returns result ENTRIES in the exact shape
 * Frontend\SearchResultsShortcode::transformResults() produces per boat, so
 * the existing search-results templates
 * (templates/shortcodes/search-engine/search-results.php and
 * search-results-cards.php) render local entries unchanged.
 *
 * Top-level entry keys mirror SearchResultsShortcode::transformResults()'s
 * $boatData: id, name, description, image, min_price, currency, departures.
 * Each departures[] entry mirrors ::transformDeparture()'s return: date_range,
 * departure_date, arrival_date, itinerary, availability, price,
 * original_price, discount, tour_id, boat_id, departure_key,
 * departure_timestamp, departure_promo, departure_promo_label.
 *
 * Wired into Frontend\SearchResultsShortcode::render() via a mode-gated
 * merge (DataSource\DataSourceConfig::getMode(): local|both call this; gds
 * never constructs this class) — see PLAN-20260916-local-mode-phase3 task 2.
 *
 * ZERO outbound HTTP: every method here only reads this site's own
 * mytrip_local_* tables via $wpdb.
 */
final class LocalSearch
{
    /** @see DataSource\Write\LocalBoatStore::PHOTO_TYPE_LIST — same table, same type codes. */
    private const PHOTO_TYPE_LIST = 'L';
    private const PHOTO_TYPE_BANNER = 'B';

    /**
     * @param array<string,mixed> $filters Only 'boat' (a raw or "local:<id>"
     *                                     boat id) is honoured; every other
     *                                     key is ignored (see class docblock
     *                                     / task report for the full list of
     *                                     filters this intentionally skips).
     * @return array<int,array<string,mixed>> result entries, one per matching boat
     */
    public function search(string $startDate, string $endDate, int $pax, array $filters = []): array
    {
        $departureRows = $this->fetchDeparturesInWindow($startDate, $endDate, $this->resolveBoatFilter($filters));
        if (empty($departureRows)) {
            return [];
        }

        $byBoat = [];
        foreach ($departureRows as $row) {
            if (!is_array($row) || !isset($row['boat_id'])) {
                continue;
            }

            // available is nullable: NULL means unlimited/unknown capacity and
            // always matches; a non-null value must cover the requested party
            // size, otherwise the departure is excluded (and its price does
            // not count toward the boat's min_price).
            $available = array_key_exists('available', $row) && $row['available'] !== null
                ? (int) $row['available']
                : null;
            if ($available !== null && $available < $pax) {
                continue;
            }

            $byBoat[(int) $row['boat_id']][] = $row;
        }

        // Side-form filters that map to local data. category/type are not stored
        // on local vessels, so they are intentionally ignored here (the side form
        // hides those selects in local-only mode).
        $priceFrom = isset($filters['price_from']) && $filters['price_from'] !== '' ? (float) $filters['price_from'] : null;
        $priceTo   = isset($filters['price_to'])   && $filters['price_to']   !== '' ? (float) $filters['price_to']   : null;
        $length    = isset($filters['length'])     && $filters['length']     !== '' ? (int) $filters['length']       : 0;

        $results = [];
        foreach ($byBoat as $boatId => $rowsForBoat) {
            $boatRow = $this->fetchBoatRow($boatId);
            if ($boatRow === null) {
                // Departure rows with no owning boat (e.g. left behind by an
                // incomplete delete) can't be rendered as a result card.
                continue;
            }

            $entry = $this->buildResultEntry($boatId, $boatRow, $rowsForBoat, $priceFrom, $priceTo, $length);
            if ($entry !== null) {
                $results[] = $entry;
            }
        }

        return $results;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function fetchDeparturesInWindow(string $startDate, string $endDate, ?int $boatId): array
    {
        $wpdb          = $this->db();
        $departures    = LocalSchema::tableDepartures();
        $boats         = LocalSchema::tableBoats();

        // Normalize the window to the Y-m-d that the DATE column stores. The
        // search form emits Y-m-d, but alternate entry points (the
        // departure_date/return_date query params SearchResultsShortcode also
        // accepts) may supply m/d/Y — which the GDS path tolerates but MySQL
        // coerces to an invalid DATE, silently dropping every local result in
        // `both` mode. Mirror NextDeparturesShortcode::getLocalDepartures()'s
        // strtotime normalization; no past-clamp, because a search window is
        // caller-chosen (unlike the inherently-future next-departures widget).
        //
        // Open-ended handling (usability RUN-20260924 finding #1): visitors
        // routinely enter ONLY a departure/start date and leave the end blank,
        // or pick a single exact day. A blank end made `BETWEEN start AND ''`
        // match nothing, so the boat "existed" but never appeared — two testers
        // abandoned here. Treat a missing/unparseable end as open-ended and a
        // missing/unparseable start as "from today", so one date means "from
        // that date onward" and an exact day still matches that day.
        $startTs   = strtotime($startDate);
        $endTs     = strtotime($endDate);
        $startDate = $startTs !== false ? gmdate('Y-m-d', $startTs) : gmdate('Y-m-d');
        $endDate   = $endTs   !== false ? gmdate('Y-m-d', $endTs)   : '9999-12-31';

        // INNER JOIN to mytrip_local_boats so a DRAFT boat's departures never
        // reach the byBoat grouping in search() — draft = 0/NULL matches the
        // column's default (never explicitly set = not a draft).
        if ($boatId !== null) {
            return (array) $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT d.id, d.boat_id, d.tour_id, d.departure_date, d.price, d.available'
                    . ' FROM %i d INNER JOIN %i b ON b.id = d.boat_id'
                    . ' WHERE d.departure_date BETWEEN %s AND %s AND d.boat_id = %d'
                    . ' AND (b.draft = 0 OR b.draft IS NULL)'
                    . ' ORDER BY d.boat_id ASC, d.departure_date ASC',
                    $departures,
                    $boats,
                    $startDate,
                    $endDate,
                    $boatId
                ),
                ARRAY_A
            );
        }

        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT d.id, d.boat_id, d.tour_id, d.departure_date, d.price, d.available'
                . ' FROM %i d INNER JOIN %i b ON b.id = d.boat_id'
                . ' WHERE d.departure_date BETWEEN %s AND %s'
                . ' AND (b.draft = 0 OR b.draft IS NULL)'
                . ' ORDER BY d.boat_id ASC, d.departure_date ASC',
                $departures,
                $boats,
                $startDate,
                $endDate
            ),
            ARRAY_A
        );
    }

    /**
     * @param array<string,mixed> $boatRow
     * @param array<int,array<string,mixed>> $departureRows all already inside the search window
     * @param float|null $priceFrom Side-form min price (per person); null = no min.
     * @param float|null $priceTo   Side-form max price (per person); null = no max.
     * @param int        $length    Side-form tour length in days; 0 = any length.
     * @return array<string,mixed>|null null when no departure survives the filters.
     */
    private function buildResultEntry(int $boatId, array $boatRow, array $departureRows, ?float $priceFrom = null, ?float $priceTo = null, int $length = 0): ?array
    {
        $sourceId = SourceId::make('local', $boatId);

        // A boat can own several itineraries; each departure names its own via
        // tour_id. Resolve names/days from a per-boat tour map, falling back to
        // the boat's first tour for legacy departures with no tour_id.
        $tourMap     = $this->fetchTourMap($boatId);
        $firstTourId = !empty($tourMap) ? (string) array_key_first($tourMap) : '';

        $departures = [];
        $minPrice   = null;

        foreach ($departureRows as $row) {
            $departureDate = (string) ($row['departure_date'] ?? '');
            $price         = isset($row['price']) && $row['price'] !== null ? (float) $row['price'] : 0.0;
            // Availability resolution (usability RUN-20260928 finding #1):
            //  - an explicit per-departure number wins;
            //  - otherwise fall back to the vessel's CURRENT capacity, read live,
            //    so setting capacity after creating dates takes effect without
            //    re-saving each date;
            //  - otherwise null = "unknown", which the card renders as "Inquire
            //    for availability" rather than the old, wrong "Sold Out".
            if (isset($row['available']) && $row['available'] !== null) {
                $available = (int) $row['available'];
            } elseif (isset($boatRow['capacity']) && $boatRow['capacity'] !== null && $boatRow['capacity'] !== '') {
                $available = (int) $boatRow['capacity'];
            } else {
                $available = null;
            }

            $rowTourId = (isset($row['tour_id']) && $row['tour_id'] !== null && (int) $row['tour_id'] > 0)
                ? (string) (int) $row['tour_id']
                : $firstTourId;
            $tourEntry = $rowTourId !== '' && isset($tourMap[$rowTourId]) ? $tourMap[$rowTourId] : null;
            $itinerary = $tourEntry !== null ? (string) $tourEntry['name'] : '';
            $tourDays  = $tourEntry !== null ? (int) $tourEntry['days'] : 0;

            // Side-form filters (local data only): price range on the per-person
            // price, and tour length on the itinerary's days. A departure with no
            // price (0) is not excluded by a price filter.
            if ($priceFrom !== null && $price > 0 && $price < $priceFrom) {
                continue;
            }
            if ($priceTo !== null && $price > 0 && $price > $priceTo) {
                continue;
            }
            if ($length > 0 && $tourDays !== $length) {
                continue;
            }

            if ($price > 0 && ($minPrice === null || $price < $minPrice)) {
                $minPrice = $price;
            }

            $departures[] = [
                'date_range'             => $this->formatSingleDate($departureDate),
                'departure_date'         => $departureDate,
                'arrival_date'           => '',
                'itinerary'              => $itinerary,
                'availability'           => $available,
                'price'                  => $price,
                'original_price'         => $price,
                'discount'               => '',
                'tour_id'                => $rowTourId,
                'boat_id'                => $sourceId,
                'departure_key'          => $this->buildLocalDepartureKey($boatId, $rowTourId, $departureDate),
                'departure_timestamp'    => (string) strtotime($departureDate),
                'departure_promo'        => null,
                'departure_promo_label'  => '',
            ];
        }

        // Every departure was filtered out → this vessel doesn't match; drop it.
        if (empty($departures)) {
            return null;
        }

        return [
            'id'          => $sourceId,
            'name'        => (string) ($boatRow['name'] ?? 'Unknown Yacht'),
            'description' => (string) ($boatRow['description'] ?? ''),
            'image'       => $this->thumbnailFor($boatId),
            'min_price'   => $minPrice ?? 0.0,
            'currency'    => 'USD',
            'departures'  => $departures,
        ];
    }

    /**
     * Namespaces the departure key with the local boat id so two local
     * departures can never collide: GalapagosCruisesPage::buildDepartureKey()
     * degrades to "_<date>" (tour_id is empty) for any local boat with no
     * tour row, which would otherwise be the SAME key for every boat sailing
     * on that date. The "local:<boatId>:" prefix also guarantees the key
     * never matches a GDS departure_key (plain "<tourId>_<date>", no colon).
     */
    private function buildLocalDepartureKey(int $boatId, string $tourId, string $departureDate): string
    {
        return 'local:' . $boatId . ':' . GalapagosCruisesPage::buildDepartureKey($tourId, $departureDate);
    }

    /**
     * Local mode's departures table stores a single whole-boat date (no
     * separate return date), unlike the GDS tour/date-range model
     * SearchResultsShortcode::transformDeparture() formats. A single-date
     * label ("February 04, 2027") is what search-results.php/-cards.php's
     * "Sep 05-09, 2025" placeholder pattern degrades to when no
     * arrival_date is present, so it's covered by the existing template.
     */
    private function formatSingleDate(string $departureDate): string
    {
        $ts = strtotime($departureDate);
        return $ts !== false ? gmdate('F d, Y', $ts) : $departureDate;
    }

    /**
     * Accepts either a bare numeric boat id or a namespaced "local:<id>" id
     * (SourceId::make('local', $id)); any other filter shape (a boat name,
     * for instance) is intentionally ignored — see class docblock.
     *
     * @param array<string,mixed> $filters
     */
    private function resolveBoatFilter(array $filters): ?int
    {
        if (!isset($filters['boat']) || $filters['boat'] === '' || $filters['boat'] === null) {
            return null;
        }

        $raw = (string) $filters['boat'];
        if (SourceId::sourceOf($raw) === 'local') {
            $raw = SourceId::rawOf($raw);
        }

        return ctype_digit($raw) ? (int) $raw : null;
    }

    /**
     * Prefers the banner photo, then the first gallery photo — same
     * precedence as LocalDataSource::thumbnailFor(). Photo `url` values are
     * already absolute media-library URLs (LocalBoatStore::storeImage()
     * stores wp_get_attachment_url()'s return), so no host-prefixing is
     * needed here, unlike GDS's relative photo_url/photo_name pairs.
     */
    private function thumbnailFor(int $boatId): string
    {
        $banner = $this->fetchPhotoUrl($boatId, self::PHOTO_TYPE_BANNER);
        if ($banner !== '') {
            return $banner;
        }

        return $this->fetchPhotoUrl($boatId, self::PHOTO_TYPE_LIST);
    }

    private function fetchPhotoUrl(int $boatId, string $type): string
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tablePhotos();
        $row   = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT url FROM %i WHERE boat_id = %d AND type = %s ORDER BY sort_order ASC, id ASC LIMIT 1',
                $table,
                $boatId,
                $type
            ),
            ARRAY_A
        );

        return is_array($row) ? (string) ($row['url'] ?? '') : '';
    }

    /**
     * @return array<string,mixed>|null
     */
    private function fetchBoatRow(int $id): ?array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableBoats();
        $row   = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d', $table, $id), ARRAY_A);
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function fetchTourRowByBoat(int $boatId): ?array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableTours();
        $row   = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE boat_id = %d ORDER BY id ASC LIMIT 1', $table, $boatId), ARRAY_A);
        return is_array($row) ? $row : null;
    }

    /**
     * Map of tour_id (as string) => tour name for a boat, ordered by id, so a
     * result's departures can each show their own itinerary.
     *
     * @return array<string,string>
     */
    private function fetchTourMap(int $boatId): array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableTours();
        $rows  = (array) $wpdb->get_results(
            $wpdb->prepare('SELECT id, name, days FROM %i WHERE boat_id = %d ORDER BY id ASC', $table, $boatId),
            ARRAY_A
        );
        $map = [];
        foreach ($rows as $r) {
            $map[(string) (int) $r['id']] = [
                'name' => (string) ($r['name'] ?? ''),
                'days' => isset($r['days']) && $r['days'] !== null ? (int) $r['days'] : 0,
            ];
        }
        return $map;
    }

    private function db(): wpdb
    {
        global $wpdb;
        return $wpdb;
    }
}
