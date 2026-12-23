<?php
declare(strict_types=1);

namespace MyTrip\CruisesStudio\DataSource\Routing;

defined('ABSPATH') || exit; // Prevent direct file access.

use MyTrip\CruisesStudio\Api\VoyagePortClient;
use MyTrip\CruisesStudio\DataSource\LocalDataSource;
use MyTrip\CruisesStudio\DataSource\SourceId;
use MyTrip\CruisesStudio\Repositories\BoatRepository;

/**
 * Routes each per-boat detail read to the owning source based on the id's
 * `source:` prefix (see SourceId). A `local:<id>` id is served entirely from
 * LocalDataSource (zero external HTTP); a `gds:<id>` id or a bare id (no
 * prefix — today's behavior) is forwarded to the parent BoatRepository
 * (VoyagePortClient/GDS), unchanged.
 *
 * Only the 9 per-boat detail methods are overridden. getAllBoats() and
 * getBoatData() are left to the parent — they are not id-routed reads.
 *
 * DORMANT: nothing constructs this class yet (wiring into the service
 * container is Task 5 of PLAN-20260916-local-mode-phase2b).
 */
final class RoutingBoatRepository extends BoatRepository
{
    private LocalDataSource $local;

    public function __construct(VoyagePortClient $apiClient, LocalDataSource $local, int $cacheExpiration = 3600)
    {
        parent::__construct($apiClient, $cacheExpiration);
        $this->local = $local;
    }

    public function getBoatDescription(string $boatId, bool $useCache = true): string
    {
        [$source, $rawId] = SourceId::parse($boatId);
        if ($source === 'local') {
            return $this->local->getBoatDescription($rawId);
        }
        return parent::getBoatDescription($rawId, $useCache);
    }

    public function getBoatCapacity(string $boatId, bool $useCache = true): string
    {
        [$source, $rawId] = SourceId::parse($boatId);
        if ($source === 'local') {
            return $this->local->getBoatCapacity($rawId);
        }
        return parent::getBoatCapacity($rawId, $useCache);
    }

    public function getBoatGallery(string $boatId, bool $useCache = true): array
    {
        [$source, $rawId] = SourceId::parse($boatId);
        if ($source === 'local') {
            return $this->local->getBoatGallery($rawId);
        }
        return parent::getBoatGallery($rawId, $useCache);
    }

    public function getBoatCabins(string $boatId, bool $useCache = true): array
    {
        [$source, $rawId] = SourceId::parse($boatId);
        if ($source === 'local') {
            return $this->local->getBoatCabins($rawId);
        }
        return parent::getBoatCabins($rawId, $useCache);
    }

    public function getBoatFeatures(string $boatId, bool $useCache = true): array
    {
        [$source, $rawId] = SourceId::parse($boatId);
        if ($source === 'local') {
            return $this->local->getBoatFeatures($rawId);
        }
        return parent::getBoatFeatures($rawId, $useCache);
    }

    public function getBoatFacilities(string $boatId, bool $useCache = true): array
    {
        [$source, $rawId] = SourceId::parse($boatId);
        if ($source === 'local') {
            return $this->local->getBoatFacilities($rawId);
        }
        return parent::getBoatFacilities($rawId, $useCache);
    }

    public function getBoatItineraries(string $boatId, bool $useCache = true): array
    {
        [$source, $rawId] = SourceId::parse($boatId);
        if ($source === 'local') {
            return $this->local->getBoatItineraries($rawId);
        }
        return parent::getBoatItineraries($rawId, $useCache);
    }

    public function getBoatMinPrice(string $boatId, bool $useCache = true): float
    {
        [$source, $rawId] = SourceId::parse($boatId);
        if ($source === 'local') {
            return $this->local->getBoatMinPrice($rawId);
        }
        return parent::getBoatMinPrice($rawId, $useCache);
    }

    public function getBoatBannerPhotos(string $boatId, bool $useCache = true): array
    {
        [$source, $rawId] = SourceId::parse($boatId);
        if ($source === 'local') {
            return $this->local->getBoatBannerPhotos($rawId);
        }
        return parent::getBoatBannerPhotos($rawId, $useCache);
    }
}
