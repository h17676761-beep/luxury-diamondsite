<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- mytrip_local_boats/cabins/boat_photos/tours are
// this plugin's own custom tables (see Core\LocalSchema); there is no wpdb wrapper for arbitrary
// per-boat/tour SELECTs against a bespoke schema, so $wpdb->get_row()/get_results() with
// $wpdb->prepare() (using %i for identifiers) are the correct, WordPress-sanctioned tools here.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- same small, frequently-changing
// per-agency tables LocalBoatStore already queries uncached; object-cache wrapping would add
// invalidation complexity with no measurable benefit at this scale.

declare(strict_types=1);

namespace MyTrip\CruisesStudio\DataSource;

defined('ABSPATH') || exit;

use MyTrip\CruisesStudio\Core\Config;
use MyTrip\CruisesStudio\Core\LocalSchema;
use wpdb;

/**
 * Local-tables implementation of BoatDataSource + BoatDetailSource (Phase 2b
 * of local mode). Reads the boats/cabins/photos/tours authored via
 * Admin\BoatsPage + Admin\ItineraryPage (persisted by
 * DataSource\Write\LocalBoatStore) back out in the exact shapes
 * Repositories\BoatRepository / Repositories\TourRepository return, so the
 * existing boat/tour shortcode templates render local data unchanged.
 *
 * DORMANT: nothing registers this source with DataSourceRegistry yet (that
 * wiring, and the source-aware detail shortcodes that call these methods,
 * land in a later task — see Task 5/6 of PLAN-20260916-local-mode-phase2b).
 */
final class LocalDataSource implements BoatDataSource, BoatDetailSource
{
    /** @see DataSource\Write\LocalBoatStore::PHOTO_TYPE_LIST — same table, same type codes. */
    private const PHOTO_TYPE_LIST = 'L';
    private const PHOTO_TYPE_BANNER = 'B';

    public function key(): string
    {
        return 'local';
    }

    public function label(): string
    {
        return 'Local cruises';
    }

    /** Local mode needs no external credentials — the tables always exist once LocalSchema::maybeUpgrade() has run. */
    public function isConfigured(): bool
    {
        return true;
    }

    /** @return BoatSummary[] */
    public function listBoats(): array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableBoats();
        $rows  = (array) $wpdb->get_results($wpdb->prepare('SELECT * FROM %i ORDER BY id DESC', $table), ARRAY_A);

        $summaries = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $boatId = (int) $row['id'];

            $summaries[] = new BoatSummary(
                SourceId::make('local', $boatId),
                'local',
                (string) ($row['name'] ?? ''),
                $this->thumbnailFor($boatId),
                $this->minPriceFromRow($row),
                $this->buildDetailUrl($boatId),
                $row
            );
        }

        return $summaries;
    }

    /**
     * Mixed local+GDS search (date/availability-aware) is Phase 3 work; local
     * boats have no departures-based availability search yet. Returning an
     * empty result keeps DataSourceRegistry::searchAll() safe to call today.
     *
     * @return BoatSummary[]
     */
    // Phase 3
    public function search(SearchCriteria $criteria): array
    {
        return [];
    }

    public function getBoatDescription(string $rawId): string
    {
        $row = $this->fetchBoatRow((int) $rawId);
        return $row !== null ? (string) ($row['description'] ?? '') : '';
    }

    public function getBoatCapacity(string $rawId): string
    {
        $row = $this->fetchBoatRow((int) $rawId);
        return ($row !== null && $row['capacity'] !== null) ? (string) $row['capacity'] : '';
    }

    /** @return array<int,array<string,mixed>> */
    public function getBoatGallery(string $rawId): array
    {
        return $this->mapPhotos($this->fetchPhotosByType((int) $rawId, self::PHOTO_TYPE_LIST));
    }

    /** @return array<int,array<string,mixed>> */
    public function getBoatCabins(string $rawId): array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableCabins();
        $rows  = (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT id, name, description, single_supplement, allow_extra_bed FROM %i WHERE boat_id = %d ORDER BY sort_order ASC, id ASC',
                $table,
                (int) $rawId
            ),
            ARRAY_A
        );

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'                => (int) $r['id'],
                'name'              => (string) $r['name'],
                'description'       => (string) $r['description'],
                'single_supplement' => $r['single_supplement'] !== null ? (int) $r['single_supplement'] : null,
                'allow_extra_bed'   => !empty($r['allow_extra_bed']),
            ];
        }
        return $out;
    }

    /**
     * Spaces available on a specific local departure (whole-boat availability
     * managed in the Availability screen). Matches on boat + date, and on
     * tour_id too when one is given (an itinerary can share a date with
     * another). Returns null when no such departure exists, so the caller can
     * distinguish "not tracked / no departure" from a real 0.
     */
    public function findDepartureAvailable(int $boatId, int $tourId, string $date): ?int
    {
        if ($boatId <= 0 || $date === '') {
            return null;
        }

        $wpdb  = $this->db();
        $table = LocalSchema::tableDepartures();

        if ($tourId > 0) {
            $val = $wpdb->get_var($wpdb->prepare(
                'SELECT available FROM %i WHERE boat_id = %d AND tour_id = %d AND departure_date = %s ORDER BY id ASC LIMIT 1',
                $table,
                $boatId,
                $tourId,
                $date
            ));
        } else {
            $val = $wpdb->get_var($wpdb->prepare(
                'SELECT available FROM %i WHERE boat_id = %d AND departure_date = %s ORDER BY id ASC LIMIT 1',
                $table,
                $boatId,
                $date
            ));
        }

        if ($val === null) {
            return null;
        }
        return (int) $val;
    }

    /**
     * Local mode's Phase 2a schema (Core\LocalSchema) has no structured
     * features table/column — Admin\BoatsPage only captures free-text
     * description/included/not_included/dinning_resume fields. Until a
     * features table exists this mirrors "no data authored" (the same
     * empty-array outcome BoatRepository::getBoatFeatures() produces when
     * the GDS response carries none).
     *
     * @return array<int,array<string,mixed>>
     */
    public function getBoatFeatures(string $rawId): array
    {
        return [];
    }

    /**
     * @see getBoatFeatures() — same schema gap for facilities.
     * @return array<int,array<string,mixed>>
     */
    public function getBoatFacilities(string $rawId): array
    {
        return [];
    }

    /** @return array<int,array<string,mixed>> */
    public function getBoatItineraries(string $rawId): array
    {
        $out = [];
        foreach ($this->fetchAllTourRowsByBoat((int) $rawId) as $tour) {
            $out[] = $this->shapeItinerary($tour);
        }
        return $out;
    }

    public function getBoatMinPrice(string $rawId): float
    {
        $row = $this->fetchBoatRow((int) $rawId);
        return ($row !== null && $row['price_from'] !== null) ? (float) $row['price_from'] : 0.0;
    }

    /** @return array<int,array<string,mixed>> */
    public function getBoatBannerPhotos(string $rawId): array
    {
        return $this->mapPhotos($this->fetchPhotosByType((int) $rawId, self::PHOTO_TYPE_BANNER));
    }

    /**
     * Local mode stores no separate tour narrative: mytrip_local_tours.data
     * only carries the fields Admin\ItineraryPage's editor collects
     * (tour_name/days/destination ids/embed_map_code/itinerary[] — see
     * DataSource\Write\LocalBoatStore::saveTour()). No description field is
     * authored yet, so this mirrors "no data" rather than guessing content.
     */
    public function getTourDescription(string $rawId): string
    {
        return '';
    }

    /**
     * @see getTourDescription() — same gap; no highlights field is authored locally yet.
     * @return array<int,array<string,mixed>>
     */
    public function getTourHighlights(string $rawId): array
    {
        return [];
    }

    /** @see getTourDescription() — same gap; no resume field is authored locally yet. */
    public function getTourResume(string $rawId): string
    {
        return '';
    }

    // ────────────────────────────────────────────────────────────────────────
    // Helpers
    // ────────────────────────────────────────────────────────────────────────

    /**
     * Prefers the banner photo, then the first gallery photo, matching
     * LocalBoatStore's own "listing photo" precedence (renderForm() picks
     * type 'L' first, but a banner is the more representative thumbnail when
     * one exists). Absent => '' (no thumbnail), never guessed.
     */
    private function thumbnailFor(int $boatId): string
    {
        $banner = $this->fetchPhotosByType($boatId, self::PHOTO_TYPE_BANNER);
        if (!empty($banner)) {
            return (string) $banner[0]['url'];
        }

        $listed = $this->fetchPhotosByType($boatId, self::PHOTO_TYPE_LIST);
        if (!empty($listed)) {
            return (string) $listed[0]['url'];
        }

        return '';
    }

    /**
     * @param array<string,mixed> $row
     */
    private function minPriceFromRow(array $row): ?float
    {
        if (!isset($row['price_from']) || $row['price_from'] === null) {
            return null;
        }
        $price = (float) $row['price_from'];
        return $price > 0 ? $price : null;
    }

    /**
     * Mirrors GdsDataSource::buildDetailUrl()'s base page + boat_id query arg
     * (same Config::getBoatDetailsPageUrl() page every boat detail link uses).
     */
    private function buildDetailUrl(int $boatId): string
    {
        return add_query_arg(['boat_id' => $boatId], Config::getBoatDetailsPageUrl());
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
     * @return array<int,array<string,mixed>>
     */
    private function fetchPhotosByType(int $boatId, string $type): array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tablePhotos();
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT url, caption FROM %i WHERE boat_id = %d AND type = %s ORDER BY sort_order ASC, id ASC',
                $table,
                $boatId,
                $type
            ),
            ARRAY_A
        );
    }

    /**
     * Shapes photo rows into the {url, caption, alt_text} keys the
     * gallery/banner-photos templates read (templates/shortcodes/boat/gallery.php
     * and banner-photos.php both fall through to `$photo['url']` directly when
     * `$photo['name']` is absent, and read `$photo['caption']`/`alt_text` for
     * captions). `url` is already an absolute media-library URL —
     * LocalBoatStore::storeImage() stores wp_get_attachment_url()'s return —
     * so the templates' "prefix the GDS host if not absolute" fallback is a
     * no-op here, which is exactly the point: the same template renders
     * local media unchanged.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    private function mapPhotos(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $caption = (string) ($r['caption'] ?? '');
            $out[]   = [
                'url'      => (string) ($r['url'] ?? ''),
                'caption'  => $caption,
                'alt_text' => $caption,
            ];
        }
        return $out;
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
     * All itineraries for a boat (a boat can own several). Used by
     * getBoatItineraries(); the frontend BoatItinerariesShortcode iterates the
     * returned array.
     *
     * @return array<int,array<string,mixed>>
     */
    private function fetchAllTourRowsByBoat(int $boatId): array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableTours();
        return (array) $wpdb->get_results(
            $wpdb->prepare('SELECT * FROM %i WHERE boat_id = %d ORDER BY id ASC', $table, $boatId),
            ARRAY_A
        );
    }

    /**
     * Reshapes the tour JSON LocalBoatStore::saveTour() stored (verbatim
     * Admin\ItineraryPage payload: tour_name/days/departure_destination_id/
     * arrival_destination_id/embed_map_code/itinerary[{tour_day,
     * destination_id, description}]) into the nested days/activities/am/pm
     * shape templates/shortcodes/boat/itinerary-single.php reads (it walks
     * $itinerary['days'][n]['activities']['am'|'pm'][]['destination_title'|
     * 'destination_description']). Local mode's editor collects one
     * destination + description per day with no AM/PM split, so each day's
     * single entry is placed under 'am' and 'pm' is left empty — the template
     * already tolerates an empty pm array (its `!empty()` guard just skips
     * rendering that half of the day).
     *
     * @param array<string,mixed> $tourRow raw mytrip_local_tours row
     * @return array<string,mixed>
     */
    private function shapeItinerary(array $tourRow): array
    {
        $decoded = json_decode((string) ($tourRow['data'] ?? ''), true);
        $data    = is_array($decoded) ? $decoded : [];

        $rows = (array) ($data['itinerary'] ?? []);
        usort($rows, static function ($a, $b) {
            $aDay = is_array($a) ? (int) ($a['tour_day'] ?? 0) : 0;
            $bDay = is_array($b) ? (int) ($b['tour_day'] ?? 0) : 0;
            return $aDay <=> $bDay;
        });

        $days = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $days[] = [
                'activities' => [
                    'am' => [[
                        'destination_title'       => (string) ($row['destination_id'] ?? ''),
                        'destination_description' => (string) ($row['description'] ?? ''),
                    ]],
                    'pm' => [],
                ],
            ];
        }

        return [
            'tour_id'                => (int) ($tourRow['id'] ?? 0),
            'tour_name'              => (string) ($data['tour_name'] ?? ($tourRow['name'] ?? '')),
            'departure_destination'  => (string) ($data['departure_destination_id'] ?? ''),
            'arrival_destination'    => (string) ($data['arrival_destination_id'] ?? ''),
            'map_embed_code'         => (string) ($data['embed_map_code'] ?? ''),
            'days'                   => $days,
        ];
    }

    private function db(): wpdb
    {
        global $wpdb;
        return $wpdb;
    }
}
