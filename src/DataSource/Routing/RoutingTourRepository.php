<?php
declare(strict_types=1);

namespace MyTrip\CruisesStudio\DataSource\Routing;

defined('ABSPATH') || exit; // Prevent direct file access.

use MyTrip\CruisesStudio\Api\VoyagePortClient;
use MyTrip\CruisesStudio\DataSource\LocalDataSource;
use MyTrip\CruisesStudio\DataSource\SourceId;
use MyTrip\CruisesStudio\Repositories\TourRepository;

/**
 * Routes each per-tour detail read to the owning source based on the id's
 * `source:` prefix (see SourceId). A `local:<id>` id is served entirely from
 * LocalDataSource (zero external HTTP); a `gds:<id>` id or a bare id (no
 * prefix — today's behavior) is forwarded to the parent TourRepository
 * (VoyagePortClient/GDS), unchanged.
 *
 * DORMANT: nothing constructs this class yet (wiring into the service
 * container is Task 5 of PLAN-20260916-local-mode-phase2b).
 */
final class RoutingTourRepository extends TourRepository
{
    private LocalDataSource $local;

    public function __construct(VoyagePortClient $apiClient, LocalDataSource $local, int $cacheExpiration = 3600)
    {
        parent::__construct($apiClient, $cacheExpiration);
        $this->local = $local;
    }

    public function getTourDescription(string $tourId, bool $useCache = true): string
    {
        [$source, $rawId] = SourceId::parse($tourId);
        if ($source === 'local') {
            return $this->local->getTourDescription($rawId);
        }
        return parent::getTourDescription($rawId, $useCache);
    }

    public function getTourHighlights(string $tourId, bool $useCache = true): array
    {
        [$source, $rawId] = SourceId::parse($tourId);
        if ($source === 'local') {
            return $this->local->getTourHighlights($rawId);
        }
        return parent::getTourHighlights($rawId, $useCache);
    }

    public function getTourResume(string $tourId, bool $useCache = true): string
    {
        [$source, $rawId] = SourceId::parse($tourId);
        if ($source === 'local') {
            return $this->local->getTourResume($rawId);
        }
        return parent::getTourResume($rawId, $useCache);
    }
}
