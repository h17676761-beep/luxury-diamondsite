<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- mytrip_local_boats/cabins/boat_photos are this
// plugin's own custom tables (see Core\LocalSchema); there is no wpdb wrapper for arbitrary
// per-boat CRUD against a bespoke schema, so $wpdb->insert/update/delete/get_row/get_results
// (with $wpdb->prepare() for every raw SELECT) are the correct, WordPress-sanctioned tools here.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- these are small, frequently-changing
// per-agency tables (boats/cabins/photos for a single site); object-cache wrapping would add
// invalidation complexity with no measurable benefit at this scale.

declare(strict_types=1);

namespace MyTrip\CruisesStudio\DataSource\Write;

defined('ABSPATH') || exit;

use MyTrip\CruisesStudio\Core\LocalSchema;
use wpdb;

/**
 * Local-tables implementation of BoatWriteStore (Phase 2a of local mode).
 *
 * Boats/cabins/photos are stored in the plugin's own tables (see
 * Core\LocalSchema) instead of being proxied to reseller.voyageport.com.
 * Every method returns the same envelope shape as GdsBoatStore/BoatsApiClient
 * ({ok, status, body, error}) and body['data'] is shaped to match what
 * Admin\BoatsPage reads (renderForm()'s edit-prefill, renderList()'s cards),
 * so the admin screen works unchanged regardless of data-source mode.
 *
 * Tour/itinerary and fixed-departures methods are stubbed here and land in
 * the next task (Task 4) — see the TODO markers below.
 */
final class LocalBoatStore implements BoatWriteStore
{
    /**
     * Photo "type" codes stored in mytrip_local_boat_photos.type. BoatsPage's
     * renderForm() picks the first row of type 'L' as the main listing photo
     * and the first of type 'B' as the banner (confirmed by reading its
     * source; the AgencyBoatsController's own internal code for the main
     * photo is 'P', but the API response BoatsPage actually reads uses 'L').
     * We own both ends of this round trip locally, so we write 'L'/'B'
     * directly rather than adding a translation layer.
     */
    private const PHOTO_TYPE_LIST   = 'L';
    private const PHOTO_TYPE_BANNER = 'B';

    /**
     * Boat columns writable from the payload, mapped to their $wpdb format
     * placeholder. Keys mirror Admin\BoatsPage::SECTIONS field keys 1:1
     * (and therefore the mytrip_local_boats columns in Core\LocalSchema).
     * Unknown payload keys (e.g. 'cabins', 'photo', 'banner') are ignored.
     *
     * @var array<string,string>
     */
    private const BOAT_COLUMNS = [
        'name'                        => '%s',
        'code'                        => '%s',
        'speciality'                  => '%s',
        'unbranded_site'              => '%s',
        'description'                 => '%s',
        'included'                    => '%s',
        'not_included'                => '%s',
        'dinning_resume'              => '%s',
        'ticket_emission_policies'    => '%s',
        'capacity'                    => '%d',
        'construction_year'           => '%d',
        'lentgh'                      => '%s',
        'width'                       => '%s',
        'depth'                       => '%s',
        'max_speed'                   => '%s',
        'exterior_material'           => '%s',
        'electricity'                 => '%s',
        'crew'                        => '%s',
        'departure_days'              => '%s',
        'min_cruise'                  => '%d',
        'price_from'                  => '%f',
        'single_supplement'           => '%d',
        'gds_commission'              => '%d',
        'from_quito_ticket_price'     => '%f',
        'from_guayaquil_ticket_price' => '%f',
        'ticket_emission'             => '%d',
        'min_age'                     => '%d',
        'child_age'                   => '%d',
        'children_policy'             => '%s',
        'child_discount'              => '%d',
        'group_min'                   => '%d',
        'group_discount'              => '%d',
        'cabin_management_type'       => '%d',
        'boat_score'                  => '%d',
        'gds_order'                   => '%d',
        'draft'                       => '%d',
    ];

    // ────────────────────────────────────────────────────────────────────────
    // BoatWriteStore: boats/cabins/photos (this task)
    // ────────────────────────────────────────────────────────────────────────

    /**
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function listBoats(int $page = 1, int $perPage = 50): array
    {
        $page    = max(1, $page);
        $perPage = max(1, $perPage);
        $offset  = ($page - 1) * $perPage;

        $wpdb  = $this->db();
        $table = LocalSchema::tableBoats();

        $total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i", $table));
        $rows  = (array) $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM %i ORDER BY id DESC LIMIT %d OFFSET %d", $table, $perPage, $offset),
            ARRAY_A
        );

        $data = [];
        foreach ($rows as $row) {
            $data[] = $this->assembleBoat($row);
        }

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => [
                'success'  => true,
                'data'     => $data,
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
            ],
            'error'  => null,
        ];
    }

    /**
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getBoat(int $id): array
    {
        $row = $this->fetchBoatRow($id);
        if ($row === null) {
            return $this->notFoundEnvelope();
        }

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => ['success' => true, 'data' => $this->assembleBoat($row)],
            'error'  => null,
        ];
    }

    /**
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function createBoat(array $payload): array
    {
        $name = isset($payload['name']) ? trim((string) $payload['name']) : '';
        if ($name === '') {
            return $this->validationErrorEnvelope();
        }

        [$data, $formats] = $this->extractBoatColumns($payload);
        $now                = current_time('mysql');
        $data['created_at'] = $now;
        $data['updated_at'] = $now;
        $formats[]          = '%s';
        $formats[]          = '%s';

        $wpdb    = $this->db();
        $table   = LocalSchema::tableBoats();
        $ok      = $wpdb->insert($table, $data, $formats);
        if ($ok === false) {
            return $this->dbErrorEnvelope('Could not create boat.');
        }
        $boatId = (int) $wpdb->insert_id;

        if (isset($payload['cabins']) && is_array($payload['cabins'])) {
            $this->insertCabins($boatId, $payload['cabins']);
        }
        if (isset($payload['photo']) && is_array($payload['photo'])) {
            $this->addPhoto($boatId, $payload['photo'], self::PHOTO_TYPE_LIST);
        }
        if (isset($payload['banner']) && is_array($payload['banner'])) {
            $this->replaceBanner($boatId, $payload['banner']);
        }

        return [
            'ok'     => true,
            'status' => 201,
            'body'   => ['success' => true, 'data' => ['id' => $boatId]],
            'error'  => null,
        ];
    }

    /**
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function updateBoat(int $id, array $payload): array
    {
        $existing = $this->fetchBoatRow($id);
        if ($existing === null) {
            return $this->notFoundEnvelope();
        }

        $incomingName = array_key_exists('name', $payload) ? trim((string) $payload['name']) : null;
        $effectiveName = $incomingName !== null ? $incomingName : trim((string) ($existing['name'] ?? ''));
        if ($effectiveName === '') {
            return $this->validationErrorEnvelope();
        }

        [$data, $formats] = $this->extractBoatColumns($payload);
        $data['updated_at'] = current_time('mysql');
        $formats[]          = '%s';

        $wpdb  = $this->db();
        $table = LocalSchema::tableBoats();
        $ok    = $wpdb->update($table, $data, ['id' => $id], $formats, ['%d']);
        if ($ok === false) {
            return $this->dbErrorEnvelope('Could not update boat.');
        }

        if (array_key_exists('cabins', $payload) && is_array($payload['cabins'])) {
            $this->replaceCabins($id, $payload['cabins']);
        }
        if (isset($payload['photo']) && is_array($payload['photo'])) {
            $this->addPhoto($id, $payload['photo'], self::PHOTO_TYPE_LIST);
        }
        if (isset($payload['banner']) && is_array($payload['banner'])) {
            $this->replaceBanner($id, $payload['banner']);
        }

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => ['success' => true, 'data' => ['id' => $id]],
            'error'  => null,
        ];
    }

    /**
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function deleteBoat(int $id): array
    {
        $existing = $this->fetchBoatRow($id);
        if ($existing === null) {
            return $this->notFoundEnvelope();
        }

        $wpdb = $this->db();

        $this->deletePhotosAndAttachments($id);
        $wpdb->delete(LocalSchema::tableCabins(), ['boat_id' => $id], ['%d']);
        $wpdb->delete(LocalSchema::tableDepartures(), ['boat_id' => $id], ['%d']);
        $wpdb->delete(LocalSchema::tableTours(), ['boat_id' => $id], ['%d']);
        $wpdb->delete(LocalSchema::tableBoats(), ['id' => $id], ['%d']);

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => ['success' => true, 'data' => ['id' => $id]],
            'error'  => null,
        ];
    }

    // ────────────────────────────────────────────────────────────────────────
    // BoatWriteStore: tours / fixed departures
    // ────────────────────────────────────────────────────────────────────────

    /**
     * Admin\ItineraryPage::render() reads body['data'] directly as $tour and
     * pulls tour_name / days / departure_destination_id /
     * arrival_destination_id / embed_map_code / itinerary (array of
     * {tour_day, destination_id, description}) straight off it — exactly the
     * keys Admin\ItineraryPage::handleAjaxSave() puts into the payload we
     * store below — so decoding the stored JSON verbatim round-trips those
     * reads unchanged. When there is no row yet we return ok=true with a
     * null data, which ItineraryPage already tolerates (it only guards with
     * is_array($tour) before reading $tour['itinerary']).
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getTour(int $boatId): array
    {
        $row = $this->fetchTourRow($boatId);
        if ($row === null) {
            return [
                'ok'     => true,
                'status' => 200,
                'body'   => ['success' => true, 'data' => null],
                'error'  => null,
            ];
        }

        $decoded = json_decode((string) $row['data'], true);
        $tour    = is_array($decoded) ? $decoded : [];
        $tour['tour_id'] = (int) $row['id'];

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => ['success' => true, 'data' => $tour],
            'error'  => null,
        ];
    }

    /**
     * Upserts the single mytrip_local_tours row for this boat: the whole
     * payload is stored verbatim as JSON in `data` (so getTour() above can
     * hand it back to ItineraryPage unchanged), and the `name`/`days`
     * columns are additionally populated for admin-side browsing/reporting.
     * ItineraryPage's payload uses the key `tour_name` (not `name`) for the
     * tour's title, so that's what we map onto the `name` column here.
     *
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function saveTour(int $boatId, array $payload): array
    {
        // A boat can own several itineraries. When the payload names a
        // tour_id that belongs to this boat we UPDATE it; otherwise we INSERT
        // a new itinerary. (The tour_id is a row identifier, not tour content,
        // so it is stripped before the payload is stored as JSON.)
        $requestedTourId = isset($payload['tour_id']) ? (int) $payload['tour_id'] : 0;
        unset($payload['tour_id']);

        $json = wp_json_encode($payload);
        if ($json === false) {
            return $this->dbErrorEnvelope('Could not encode tour payload.');
        }

        $name = null;
        if (isset($payload['tour_name'])) {
            $name = (string) $payload['tour_name'];
        } elseif (isset($payload['name'])) {
            $name = (string) $payload['name'];
        }
        $days = isset($payload['days']) ? (int) $payload['days'] : null;

        $wpdb  = $this->db();
        $table = LocalSchema::tableTours();
        $now   = current_time('mysql');

        $existing = $requestedTourId > 0 ? $this->fetchTourRowById($boatId, $requestedTourId) : null;

        if ($existing === null) {
            $ok = $wpdb->insert(
                $table,
                [
                    'boat_id'    => $boatId,
                    'name'       => $name,
                    'days'       => $days,
                    'data'       => $json,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                ['%d', '%s', '%d', '%s', '%s', '%s']
            );
            if ($ok === false) {
                return $this->dbErrorEnvelope('Could not save tour.');
            }
            $tourId = (int) $wpdb->insert_id;
        } else {
            $tourId = (int) $existing['id'];
            $ok     = $wpdb->update(
                $table,
                [
                    'name'       => $name,
                    'days'       => $days,
                    'data'       => $json,
                    'updated_at' => $now,
                ],
                ['id' => $tourId],
                ['%s', '%d', '%s', '%s'],
                ['%d']
            );
            if ($ok === false) {
                return $this->dbErrorEnvelope('Could not save tour.');
            }
        }

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => ['success' => true, 'data' => ['tour_id' => $tourId]],
            'error'  => null,
        ];
    }

    /**
     * Admin\FixedDatesPage::render() reads body['data'] as $fd and pulls
     * capacity / has_tour / departures (array of {date,price}) off it; this
     * shapes the response to match those exact keys. `capacity` mirrors the
     * boat's own capacity column (FixedDatesPage displays it as "the boat
     * capacity"); `cabin_id` isn't read by FixedDatesPage today but is kept
     * for parity with the reseller's response shape, set to the boat's
     * first cabin when one exists.
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getFixedDepartures(int $boatId): array
    {
        $boatRow  = $this->fetchBoatRow($boatId);
        $capacity = ($boatRow !== null && $boatRow['capacity'] !== null) ? (int) $boatRow['capacity'] : 0;

        $wpdb = $this->db();

        $cabinTable = LocalSchema::tableCabins();
        $cabinRow   = $wpdb->get_row(
            $wpdb->prepare("SELECT id FROM %i WHERE boat_id = %d ORDER BY sort_order ASC, id ASC LIMIT 1", $cabinTable, $boatId),
            ARRAY_A
        );
        $cabinId = is_array($cabinRow) ? (int) $cabinRow['id'] : null;

        $hasTour = $this->fetchTourRow($boatId) !== null;

        $depTable = LocalSchema::tableDepartures();
        $rows     = (array) $wpdb->get_results(
            $wpdb->prepare("SELECT departure_date, price FROM %i WHERE boat_id = %d ORDER BY departure_date ASC", $depTable, $boatId),
            ARRAY_A
        );

        $departures = [];
        foreach ($rows as $r) {
            $departures[] = [
                'date'  => (string) $r['departure_date'],
                'price' => $r['price'] !== null ? (float) $r['price'] : 0.0,
            ];
        }

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => [
                'success' => true,
                'data'    => [
                    'capacity'   => $capacity,
                    'cabin_id'   => $cabinId,
                    'has_tour'   => $hasTour,
                    'departures' => $departures,
                ],
            ],
            'error'  => null,
        ];
    }

    /**
     * Replaces every mytrip_local_departures row for this boat with
     * $payload['departures'] (each {date,price,...}), mirroring the
     * reseller's "saving fixed dates REPLACES existing dates" semantics
     * (see Admin\FixedDatesPage::handleAjaxSave(), which already dedupes
     * and validates date/price before calling us). capacity/available are
     * stamped from the boat's own capacity column, matching the "whole-unit
     * departure" model FixedDatesPage describes to the admin.
     *
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function saveFixedDepartures(int $boatId, array $payload): array
    {
        $departures = (isset($payload['departures']) && is_array($payload['departures'])) ? $payload['departures'] : [];

        // A tour_id scopes the fixed dates to one itinerary: only that
        // itinerary's departures are replaced, and each new row is stamped
        // with the tour_id. Without a tour_id we fall back to the legacy
        // boat-wide replace (tour_id stays NULL).
        $tourId = isset($payload['tour_id']) ? (int) $payload['tour_id'] : 0;

        $boatRow  = $this->fetchBoatRow($boatId);
        $capacity = ($boatRow !== null && $boatRow['capacity'] !== null) ? (int) $boatRow['capacity'] : null;

        $wpdb  = $this->db();
        $table = LocalSchema::tableDepartures();

        if ($tourId > 0) {
            $wpdb->delete($table, ['boat_id' => $boatId, 'tour_id' => $tourId], ['%d', '%d']);
        } else {
            $wpdb->delete($table, ['boat_id' => $boatId], ['%d']);
        }

        $count = 0;
        foreach ($departures as $row) {
            if (!is_array($row)) {
                continue;
            }
            $date = isset($row['date']) ? trim((string) $row['date']) : '';
            if ($date === '') {
                continue;
            }
            $price = isset($row['price']) ? (float) $row['price'] : 0.0;

            $ok = $wpdb->insert(
                $table,
                [
                    'boat_id'        => $boatId,
                    'tour_id'        => $tourId > 0 ? $tourId : null,
                    'departure_date' => $date,
                    'price'          => $price,
                    'capacity'       => $capacity,
                    'available'      => $capacity,
                    'cabin_type'     => null,
                ],
                ['%d', '%d', '%s', '%f', '%d', '%d', '%s']
            );
            if ($ok !== false) {
                $count++;
            }
        }

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => ['success' => true, 'data' => ['count' => $count]],
            'error'  => null,
        ];
    }

    /**
     * @return array<string,mixed>|null
     */
    private function fetchTourRow(int $boatId): ?array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableTours();
        $row   = $wpdb->get_row($wpdb->prepare("SELECT * FROM %i WHERE boat_id = %d ORDER BY id ASC LIMIT 1", $table, $boatId), ARRAY_A);
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function fetchTourRowById(int $boatId, int $tourId): ?array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableTours();
        $row   = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM %i WHERE id = %d AND boat_id = %d", $table, $tourId, $boatId),
            ARRAY_A
        );
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function fetchAllTourRows(int $boatId): array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableTours();
        return (array) $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM %i WHERE boat_id = %d ORDER BY id ASC", $table, $boatId),
            ARRAY_A
        );
    }

    // ────────────────────────────────────────────────────────────────────────
    // Multi-itinerary (local-only; NOT part of the shared BoatWriteStore
    // interface — GDS keeps its own reseller-backed multi-itinerary handling).
    // ────────────────────────────────────────────────────────────────────────

    /**
     * All itineraries for a boat, each shaped like getTour()'s data plus a
     * departure_count, for the itinerary list screen.
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function listTours(int $boatId): array
    {
        $wpdb     = $this->db();
        $depTable = LocalSchema::tableDepartures();

        $tours = [];
        foreach ($this->fetchAllTourRows($boatId) as $row) {
            $decoded = json_decode((string) $row['data'], true);
            $tour    = is_array($decoded) ? $decoded : [];
            $tourId  = (int) $row['id'];
            $tour['tour_id']         = $tourId;
            $tour['name']            = (string) ($row['name'] ?? ($tour['tour_name'] ?? ''));
            $tour['days']            = $row['days'] !== null ? (int) $row['days'] : ($tour['days'] ?? null);
            $tour['departure_count'] = (int) $wpdb->get_var(
                $wpdb->prepare("SELECT COUNT(*) FROM %i WHERE boat_id = %d AND tour_id = %d", $depTable, $boatId, $tourId)
            );
            $tours[] = $tour;
        }

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => ['success' => true, 'data' => $tours],
            'error'  => null,
        ];
    }

    /**
     * One itinerary by id (scoped to the boat), shaped like getTour().
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getTourById(int $boatId, int $tourId): array
    {
        $row = $this->fetchTourRowById($boatId, $tourId);
        if ($row === null) {
            return ['ok' => false, 'status' => 404, 'body' => [], 'error' => 'Itinerary not found.'];
        }
        $decoded = json_decode((string) $row['data'], true);
        $tour    = is_array($decoded) ? $decoded : [];
        $tour['tour_id'] = (int) $row['id'];

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => ['success' => true, 'data' => $tour],
            'error'  => null,
        ];
    }

    /**
     * Delete one itinerary and its fixed departures (scoped to the boat).
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function deleteTour(int $boatId, int $tourId): array
    {
        if ($this->fetchTourRowById($boatId, $tourId) === null) {
            return ['ok' => false, 'status' => 404, 'body' => [], 'error' => 'Itinerary not found.'];
        }

        $wpdb = $this->db();
        $wpdb->delete(LocalSchema::tableDepartures(), ['boat_id' => $boatId, 'tour_id' => $tourId], ['%d', '%d']);
        $wpdb->delete(LocalSchema::tableTours(), ['id' => $tourId, 'boat_id' => $boatId], ['%d', '%d']);

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => ['success' => true, 'data' => ['deleted' => $tourId]],
            'error'  => null,
        ];
    }

    /**
     * Fixed departures for one itinerary, shaped like getFixedDepartures().
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getFixedDeparturesByTour(int $boatId, int $tourId): array
    {
        $boatRow  = $this->fetchBoatRow($boatId);
        $capacity = ($boatRow !== null && $boatRow['capacity'] !== null) ? (int) $boatRow['capacity'] : 0;

        $wpdb     = $this->db();
        $depTable = LocalSchema::tableDepartures();
        $rows     = (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT departure_date, price FROM %i WHERE boat_id = %d AND tour_id = %d ORDER BY departure_date ASC",
                $depTable,
                $boatId,
                $tourId
            ),
            ARRAY_A
        );

        $departures = [];
        foreach ($rows as $r) {
            $departures[] = [
                'date'  => (string) $r['departure_date'],
                'price' => $r['price'] !== null ? (float) $r['price'] : 0.0,
            ];
        }

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => [
                'success' => true,
                'data'    => [
                    'capacity'   => $capacity,
                    'has_tour'   => true,
                    'departures' => $departures,
                ],
            ],
            'error'  => null,
        ];
    }

    // ────────────────────────────────────────────────────────────────────────
    // Availability (local-only): the daily per-boat grid over every itinerary's
    // fixed departures within a date window. Reuses mytrip_local_departures
    // (available/price); no schema change. GDS availability lives on the reseller.
    // ────────────────────────────────────────────────────────────────────────

    private const AVAIL_CHECKED_OPTION = 'mytrip_local_avail_checked';

    /**
     * Every fixed departure of a boat within [fromYmd, toYmd], with its
     * itinerary name, for the availability grid. Also returns the boat's tours
     * (for the "add date" itinerary picker), capacity, and the last "checked"
     * timestamp.
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getAvailabilityRows(int $boatId, string $fromYmd, string $toYmd): array
    {
        $wpdb     = $this->db();
        $depTable = LocalSchema::tableDepartures();
        $boatRow  = $this->fetchBoatRow($boatId);
        $capacity = ($boatRow !== null && $boatRow['capacity'] !== null) ? (int) $boatRow['capacity'] : 0;

        $tourNames = [];
        $tours     = [];
        foreach ($this->fetchAllTourRows($boatId) as $t) {
            $tid = (int) $t['id'];
            $nm  = (string) ($t['name'] ?? '');
            $tourNames[$tid] = $nm;
            $tours[] = ['tour_id' => $tid, 'name' => $nm];
        }

        $rows = (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, tour_id, departure_date, price, available FROM %i"
                . " WHERE boat_id = %d AND departure_date BETWEEN %s AND %s"
                . " ORDER BY departure_date ASC, id ASC",
                $depTable,
                $boatId,
                $fromYmd,
                $toYmd
            ),
            ARRAY_A
        );

        $out = [];
        foreach ($rows as $r) {
            $tid = (int) ($r['tour_id'] ?? 0);
            $out[] = [
                'id'        => (int) $r['id'],
                'tour_id'   => $tid,
                'tour_name' => $tourNames[$tid] ?? '',
                'date'      => (string) $r['departure_date'],
                'available' => $r['available'] !== null ? (int) $r['available'] : 0,
                'price'     => $r['price'] !== null ? (float) $r['price'] : 0.0,
            ];
        }

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => [
                'success' => true,
                'data'    => [
                    'capacity'   => $capacity,
                    'checked_at' => $this->getAvailabilityCheckedAt($boatId),
                    'tours'      => $tours,
                    'rows'       => $out,
                ],
            ],
            'error'  => null,
        ];
    }

    /**
     * Per-row upsert/delete of a boat's fixed departures for the availability
     * grid (unlike saveFixedDepartures which replaces a whole tour's dates).
     * Each row: {id?, tour_id, date, available, price, delete?}. Rows are
     * scoped to the boat; a tour_id that does not belong to the boat is skipped.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function saveAvailabilityRows(int $boatId, array $rows): array
    {
        $wpdb     = $this->db();
        $table    = LocalSchema::tableDepartures();
        $boatRow  = $this->fetchBoatRow($boatId);
        $capacity = ($boatRow !== null && $boatRow['capacity'] !== null) ? (int) $boatRow['capacity'] : null;

        $validTours = [];
        foreach ($this->fetchAllTourRows($boatId) as $t) {
            $validTours[(int) $t['id']] = true;
        }

        $created = 0;
        $updated = 0;
        $deleted = 0;

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = isset($row['id']) ? (int) $row['id'] : 0;

            if (!empty($row['delete'])) {
                if ($id > 0) {
                    $deleted += (int) (bool) $wpdb->delete($table, ['id' => $id, 'boat_id' => $boatId], ['%d', '%d']);
                }
                continue;
            }

            $date = isset($row['date']) ? trim((string) $row['date']) : '';
            if ($date === '') {
                continue;
            }
            $available = isset($row['available']) && $row['available'] !== '' ? max(0, (int) $row['available']) : 0;
            $price     = isset($row['price']) ? (float) $row['price'] : 0.0;

            if ($id > 0) {
                $ok = $wpdb->update(
                    $table,
                    ['departure_date' => $date, 'available' => $available, 'price' => $price],
                    ['id' => $id, 'boat_id' => $boatId],
                    ['%s', '%d', '%f'],
                    ['%d', '%d']
                );
                if ($ok !== false) {
                    $updated++;
                }
                continue;
            }

            // New departure: must name an itinerary that belongs to the boat.
            $tourId = isset($row['tour_id']) ? (int) $row['tour_id'] : 0;
            if ($tourId <= 0 || !isset($validTours[$tourId])) {
                continue;
            }
            $ok = $wpdb->insert(
                $table,
                [
                    'boat_id'        => $boatId,
                    'tour_id'        => $tourId,
                    'departure_date' => $date,
                    'price'          => $price,
                    'capacity'       => $capacity,
                    'available'      => $available,
                    'cabin_type'     => null,
                ],
                ['%d', '%d', '%s', '%f', '%d', '%d', '%s']
            );
            if ($ok !== false) {
                $created++;
            }
        }

        $this->markAvailabilityChecked($boatId);

        return [
            'ok'     => true,
            'status' => 200,
            'body'   => [
                'success' => true,
                'data'    => [
                    'created'    => $created,
                    'updated'    => $updated,
                    'deleted'    => $deleted,
                    'checked_at' => $this->getAvailabilityCheckedAt($boatId),
                ],
            ],
            'error'  => null,
        ];
    }

    /**
     * Stamp "availability checked now" for a boat and return the timestamp.
     */
    public function markAvailabilityChecked(int $boatId): string
    {
        $map = get_option(self::AVAIL_CHECKED_OPTION, []);
        if (!is_array($map)) {
            $map = [];
        }
        $now = current_time('mysql');
        $map[(string) $boatId] = $now;
        update_option(self::AVAIL_CHECKED_OPTION, $map);
        return $now;
    }

    /** Last "availability checked" timestamp for a boat, or '' if never. */
    public function getAvailabilityCheckedAt(int $boatId): string
    {
        $map = get_option(self::AVAIL_CHECKED_OPTION, []);
        if (!is_array($map)) {
            return '';
        }
        return (string) ($map[(string) $boatId] ?? '');
    }

    /**
     * How far a local boat is from being visible in search. A boat only shows
     * up when it has at least one itinerary AND at least one future departure
     * with spaces (mirrors LocalSearch: future date + available NULL/>0). This
     * is the single source of truth the admin UI uses to tell the owner the ONE
     * next step (usability findings F1/F4).
     *
     * @return array{state:string, has_itinerary:bool, bookable_departures:int}
     *   state ∈ 'needs_itinerary' | 'needs_availability' | 'live'
     */
    public function getBoatReadiness(int $boatId): array
    {
        $hasItinerary = count($this->fetchAllTourRows($boatId)) > 0;

        $wpdb     = $this->db();
        $depTable = LocalSchema::tableDepartures();
        $today    = gmdate('Y-m-d');
        $bookable = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM %i WHERE boat_id = %d AND departure_date >= %s"
            . " AND (available IS NULL OR available > 0)",
            $depTable,
            $boatId,
            $today
        ));

        if (!$hasItinerary) {
            $state = 'needs_itinerary';
        } elseif ($bookable === 0) {
            $state = 'needs_availability';
        } else {
            $state = 'live';
        }

        return [
            'state'               => $state,
            'has_itinerary'       => $hasItinerary,
            'bookable_departures' => $bookable,
        ];
    }

    // ────────────────────────────────────────────────────────────────────────
    // Boat row helpers
    // ────────────────────────────────────────────────────────────────────────

    /**
     * @return array<string,mixed>|null
     */
    private function fetchBoatRow(int $id): ?array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableBoats();
        $row   = $wpdb->get_row($wpdb->prepare("SELECT * FROM %i WHERE id = %d", $table, $id), ARRAY_A);
        return is_array($row) ? $row : null;
    }

    /**
     * Merges a boats row with its cabins + photos, shaped for BoatsPage's
     * edit-prefill (renderForm()) and list view (renderListCard()).
     *
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function assembleBoat(array $row): array
    {
        $boatId          = (int) $row['id'];
        $row['id']       = $boatId;
        $row['cabins']   = $this->fetchCabins($boatId);
        $row['photos']   = $this->fetchPhotos($boatId);
        return $row;
    }

    /**
     * Maps known payload keys onto mytrip_local_boats columns/formats.
     * Unknown keys are ignored (e.g. 'cabins', 'photo', 'banner').
     *
     * @param array<string,mixed> $payload
     * @return array{0:array<string,mixed>,1:array<int,string>}
     */
    private function extractBoatColumns(array $payload): array
    {
        $data    = [];
        $formats = [];

        foreach (self::BOAT_COLUMNS as $key => $format) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }
            $value = $payload[$key];

            if ($value === null || $value === '') {
                // $wpdb->insert()/update() detect null values and emit "IS NULL"
                // regardless of the declared format, so '%s' here is safe.
                $data[$key] = null;
                $formats[]  = '%s';
                continue;
            }

            if ($format === '%d') {
                $data[$key] = (int) $value;
            } elseif ($format === '%f') {
                $data[$key] = (float) $value;
            } else {
                $data[$key] = (string) $value;
            }
            $formats[] = $format;
        }

        return [$data, $formats];
    }

    // ────────────────────────────────────────────────────────────────────────
    // Cabins
    // ────────────────────────────────────────────────────────────────────────

    /**
     * @param array<int,array<string,mixed>> $cabins
     */
    private function insertCabins(int $boatId, array $cabins): void
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableCabins();
        $order = 0;

        foreach ($cabins as $cabin) {
            if (!is_array($cabin)) {
                continue;
            }
            $name = isset($cabin['name']) ? trim((string) $cabin['name']) : '';
            if ($name === '') {
                continue;
            }

            $supplement = null;
            if (isset($cabin['single_supplement']) && $cabin['single_supplement'] !== null && $cabin['single_supplement'] !== '') {
                $supplement = (int) $cabin['single_supplement'];
            }

            $photoId = isset($cabin['photo_id']) && (int) $cabin['photo_id'] > 0 ? (int) $cabin['photo_id'] : null;

            $wpdb->insert(
                $table,
                [
                    'boat_id'             => $boatId,
                    'name'                => $name,
                    'description'         => isset($cabin['description']) ? (string) $cabin['description'] : '',
                    'single_supplement'   => $supplement,
                    'allow_extra_bed'     => !empty($cabin['allow_extra_bed']) ? 1 : 0,
                    'photo_attachment_id' => $photoId,
                    'sort_order'          => $order,
                ],
                ['%d', '%s', '%s', '%d', '%d', '%d', '%d']
            );
            $order++;
        }
    }

    /**
     * Deletes all existing cabins for the boat, then inserts the given rows.
     * Mirrors the reseller's "saving the boat REPLACES existing cabins"
     * semantics (see Admin\BoatsPage::renderCabinsSection()).
     *
     * @param array<int,array<string,mixed>> $cabins
     */
    private function replaceCabins(int $boatId, array $cabins): void
    {
        $wpdb = $this->db();
        $wpdb->delete(LocalSchema::tableCabins(), ['boat_id' => $boatId], ['%d']);
        $this->insertCabins($boatId, $cabins);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function fetchCabins(int $boatId): array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tableCabins();
        $rows  = (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, name, description, single_supplement, allow_extra_bed, photo_attachment_id FROM %i WHERE boat_id = %d ORDER BY sort_order ASC, id ASC",
                $table,
                $boatId
            ),
            ARRAY_A
        );

        $out = [];
        foreach ($rows as $r) {
            $photoId  = isset($r['photo_attachment_id']) && (int) $r['photo_attachment_id'] > 0 ? (int) $r['photo_attachment_id'] : 0;
            // Resolve the URL fresh from the attachment on every read so a
            // re-cropped or replaced media item is always reflected, and a
            // deleted one degrades to an empty string rather than a stale URL.
            $photoUrl = $photoId > 0 ? (string) (wp_get_attachment_image_url($photoId, 'large') ?: wp_get_attachment_url($photoId)) : '';
            $out[] = [
                'id'                => (int) $r['id'],
                'name'              => (string) $r['name'],
                'description'       => (string) $r['description'],
                'single_supplement' => $r['single_supplement'] !== null ? (int) $r['single_supplement'] : null,
                'allow_extra_bed'   => !empty($r['allow_extra_bed']),
                'photo_id'          => $photoId,
                'photo_url'         => $photoUrl,
            ];
        }
        return $out;
    }

    // ────────────────────────────────────────────────────────────────────────
    // Photos (media library)
    // ────────────────────────────────────────────────────────────────────────

    /**
     * @return array<int,array<string,mixed>>
     */
    private function fetchPhotos(int $boatId): array
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tablePhotos();
        $rows  = (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, type, attachment_id, url, caption FROM %i WHERE boat_id = %d ORDER BY sort_order ASC, id ASC",
                $table,
                $boatId
            ),
            ARRAY_A
        );

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'            => (int) $r['id'],
                'type'          => (string) $r['type'],
                'attachment_id' => $r['attachment_id'] !== null ? (int) $r['attachment_id'] : null,
                'url'           => (string) $r['url'],
                'caption'       => (string) $r['caption'],
                // Aliases matching the key names Admin\BoatsPage::renderForm() reads
                // (photo_url/photo_name/photo_caption). BoatsPage concatenates
                // 'https://galapagosgds.voyageport.com' . photo_url . photo_name for
                // the reseller, which assumes a GDS-relative path; local-mode media
                // lives on this site instead, so we put the ready-to-use absolute
                // URL in `url` (and `photo_url` for callers that read that key) and
                // leave `photo_name` empty so BoatsPage's concatenation is skipped
                // rather than producing a broken <img src>. Known cosmetic gap:
                // BoatsPage's inline thumbnail preview won't render for local-mode
                // photos until it's taught to prefer `url` directly (out of scope
                // for this task).
                'photo_url'     => (string) $r['url'],
                'photo_name'    => '',
                'photo_caption' => (string) $r['caption'],
            ];
        }
        return $out;
    }

    /**
     * Adds a photo row (type 'L'), without removing previously-added photos.
     *
     * @param array<string,mixed> $photoPayload Shape: ['data'=>base64, 'name'=>filename, 'caption'=>string]
     */
    private function addPhoto(int $boatId, array $photoPayload, string $type): void
    {
        $stored = $this->storeImage($photoPayload);
        if ($stored === null) {
            return;
        }

        $this->db()->insert(
            LocalSchema::tablePhotos(),
            [
                'boat_id'       => $boatId,
                'type'          => $type,
                'attachment_id' => $stored['attachment_id'],
                'url'           => $stored['url'],
                'caption'       => isset($photoPayload['caption']) ? (string) $photoPayload['caption'] : '',
                'sort_order'    => 0,
            ],
            ['%d', '%s', '%d', '%s', '%s', '%d']
        );
    }

    /**
     * Deletes any existing banner (type 'B') row + its attachment for this
     * boat, then stores the new one. Mirrors AgencyBoatsController's "1
     * banner per boat, replace on re-upload" semantics.
     *
     * @param array<string,mixed> $bannerPayload Shape: ['data'=>base64, 'name'=>filename, 'caption'=>string]
     */
    private function replaceBanner(int $boatId, array $bannerPayload): void
    {
        $stored = $this->storeImage($bannerPayload);
        if ($stored === null) {
            return;
        }

        $wpdb  = $this->db();
        $table = LocalSchema::tablePhotos();

        $existing = (array) $wpdb->get_results(
            $wpdb->prepare("SELECT id, attachment_id FROM %i WHERE boat_id = %d AND type = %s", $table, $boatId, self::PHOTO_TYPE_BANNER),
            ARRAY_A
        );
        foreach ($existing as $row) {
            $attId = isset($row['attachment_id']) ? (int) $row['attachment_id'] : 0;
            if ($attId > 0) {
                wp_delete_attachment($attId, true);
            }
        }
        $wpdb->delete($table, ['boat_id' => $boatId, 'type' => self::PHOTO_TYPE_BANNER], ['%d', '%s']);

        $wpdb->insert(
            $table,
            [
                'boat_id'       => $boatId,
                'type'          => self::PHOTO_TYPE_BANNER,
                'attachment_id' => $stored['attachment_id'],
                'url'           => $stored['url'],
                'caption'       => isset($bannerPayload['caption']) ? (string) $bannerPayload['caption'] : '',
                'sort_order'    => 0,
            ],
            ['%d', '%s', '%d', '%s', '%s', '%d']
        );
    }

    /**
     * Deletes every photo row for the boat and the media-library attachments
     * this store created for them.
     */
    private function deletePhotosAndAttachments(int $boatId): void
    {
        $wpdb  = $this->db();
        $table = LocalSchema::tablePhotos();

        $rows = (array) $wpdb->get_results(
            $wpdb->prepare("SELECT id, attachment_id FROM %i WHERE boat_id = %d", $table, $boatId),
            ARRAY_A
        );
        foreach ($rows as $r) {
            $attId = isset($r['attachment_id']) ? (int) $r['attachment_id'] : 0;
            if ($attId > 0) {
                wp_delete_attachment($attId, true);
            }
        }

        $wpdb->delete($table, ['boat_id' => $boatId], ['%d']);
    }

    /**
     * Decodes a base64 image payload into the WP media library.
     *
     * @param array<string,mixed> $imagePayload Shape: ['data'=>base64, 'name'=>filename, 'caption'=>string]
     * @return array{attachment_id:int,url:string}|null
     */
    private function storeImage(array $imagePayload): ?array
    {
        $base64 = isset($imagePayload['data']) ? (string) $imagePayload['data'] : '';
        if ($base64 === '') {
            return null;
        }

        $bytes = base64_decode($base64, true);
        if ($bytes === false || $bytes === '') {
            return null;
        }

        $name = isset($imagePayload['name']) && (string) $imagePayload['name'] !== ''
            ? sanitize_file_name((string) $imagePayload['name'])
            : 'boat-image.jpg';

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $upload = wp_upload_bits($name, null, $bytes);
        if (!empty($upload['error'])) {
            return null;
        }

        $filetype     = wp_check_filetype($upload['file'], null);
        $attachmentId = wp_insert_attachment(
            [
                'post_mime_type' => $filetype['type'] !== '' ? $filetype['type'] : 'application/octet-stream',
                'post_title'     => preg_replace('/\.[^.]+$/', '', $name),
                'post_content'   => '',
                'post_status'    => 'inherit',
            ],
            (string) $upload['file']
        );

        if (!$attachmentId || is_wp_error($attachmentId)) {
            // wp_upload_bits() already wrote the file to disk before this insert ran;
            // without this cleanup it would be orphaned (no photos-table row exists yet
            // to let deleteBoat()'s attachment cleanup ever find it).
            if (!empty($upload['file'])) {
                wp_delete_file((string) $upload['file']);
            }
            return null;
        }

        $attachmentId = (int) $attachmentId;
        $metadata     = wp_generate_attachment_metadata($attachmentId, (string) $upload['file']);
        wp_update_attachment_metadata($attachmentId, $metadata);

        $url = wp_get_attachment_url($attachmentId);

        return [
            'attachment_id' => $attachmentId,
            'url'           => $url !== false ? $url : (string) $upload['url'],
        ];
    }

    // ────────────────────────────────────────────────────────────────────────
    // Envelope helpers
    // ────────────────────────────────────────────────────────────────────────

    /**
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    private function notFoundEnvelope(): array
    {
        return [
            'ok'     => false,
            'status' => 404,
            'body'   => ['success' => false, 'error' => 'Boat not found.'],
            'error'  => 'Boat not found.',
        ];
    }

    /**
     * Mirrors the reseller's Laravel-style validation envelope (a `fields`
     * map of field => messages, as BoatsApiClient::request() already parses)
     * so BoatsPage's error path (which just surfaces $resp['error']) behaves
     * identically regardless of data-source mode.
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    private function validationErrorEnvelope(): array
    {
        $message = 'The name field is required.';
        return [
            'ok'     => false,
            'status' => 422,
            'body'   => [
                'success' => false,
                'error'   => $message,
                'fields'  => ['name' => [$message]],
            ],
            'error'  => $message . ' (name: ' . $message . ')',
        ];
    }

    /**
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    private function dbErrorEnvelope(string $message): array
    {
        return [
            'ok'     => false,
            'status' => 500,
            'body'   => ['success' => false, 'error' => $message],
            'error'  => $message,
        ];
    }

    private function db(): wpdb
    {
        global $wpdb;
        return $wpdb;
    }
}
