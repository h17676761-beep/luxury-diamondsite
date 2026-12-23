<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\DataSource\Write;

defined('ABSPATH') || exit;

use MyTrip\CruisesStudio\Api\BoatsApiClient;

/**
 * Thin delegate for BoatWriteStore that forwards all calls to BoatsApiClient.
 *
 * Returns the GDS envelope unchanged from each delegated call.
 */
final class GdsBoatStore implements BoatWriteStore
{
    public function __construct(private readonly BoatsApiClient $client)
    {
    }

    /**
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function listBoats(int $page = 1, int $perPage = 50): array
    {
        return $this->client->listBoats($page, $perPage);
    }

    /**
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getBoat(int $id): array
    {
        return $this->client->getBoat($id);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function createBoat(array $payload): array
    {
        return $this->client->createBoat($payload);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function updateBoat(int $id, array $payload): array
    {
        return $this->client->updateBoat($id, $payload);
    }

    /**
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function deleteBoat(int $id): array
    {
        return $this->client->deleteBoat($id);
    }

    /**
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getTour(int $boatId): array
    {
        return $this->client->getTour($boatId);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function saveTour(int $boatId, array $payload): array
    {
        return $this->client->saveTour($boatId, $payload);
    }

    /**
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function getFixedDepartures(int $boatId): array
    {
        return $this->client->getFixedDepartures($boatId);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
     */
    public function saveFixedDepartures(int $boatId, array $payload): array
    {
        return $this->client->saveFixedDepartures($boatId, $payload);
    }
}
