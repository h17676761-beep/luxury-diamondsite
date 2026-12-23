<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\DataSource\Write;

defined('ABSPATH') || exit;

/**
 * Interface for writing boat data to the GDS (via BoatsApiClient).
 *
 * All methods return the GDS envelope:
 * array{ok: bool, status: int, body: array<string,mixed>, error: ?string}
 *
 * - ok: true if the request succeeded (2xx HTTP + success flag)
 * - status: HTTP status code
 * - body: decoded JSON response body
 * - error: human-readable error message (null if ok=true)
 */
interface BoatWriteStore
{
    /**
     * List all boats for the authenticated agency.
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function listBoats(int $page = 1, int $perPage = 50): array;

    /**
     * Fetch a single boat by ID.
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getBoat(int $id): array;

    /**
     * Create a new boat.
     *
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function createBoat(array $payload): array;

    /**
     * Update an existing boat.
     *
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function updateBoat(int $id, array $payload): array;

    /**
     * Delete a boat.
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function deleteBoat(int $id): array;

    /**
     * Fetch the boat's single tour + itinerary.
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getTour(int $boatId): array;

    /**
     * Save the boat's tour + itinerary.
     *
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function saveTour(int $boatId, array $payload): array;

    /**
     * Fetch the boat's fixed departures.
     *
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getFixedDepartures(int $boatId): array;

    /**
     * Save the boat's fixed departures.
     *
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function saveFixedDepartures(int $boatId, array $payload): array;
}
