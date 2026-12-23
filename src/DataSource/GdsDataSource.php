<?php
declare(strict_types=1);
namespace MyTrip\CruisesStudio\DataSource;
defined('ABSPATH') || exit;

use MyTrip\CruisesStudio\Core\Config;
use MyTrip\CruisesStudio\Repositories\BoatRepository;
use MyTrip\CruisesStudio\Repositories\SearchRepository;
use MyTrip\CruisesStudio\Repositories\TourRepository;

/**
 * Wraps the plugin's existing GDS repositories (BoatRepository,
 * SearchRepository, TourRepository — backed by VoyagePortClient) behind the
 * BoatDataSource/BoatDetailSource interfaces. Read-only: it does not modify
 * the repositories or any rendered behavior. Every id it returns is
 * namespaced via SourceId::make('gds', ...).
 */
final class GdsDataSource implements BoatDataSource, BoatDetailSource
{
    private BoatRepository $boats;
    private SearchRepository $search;
    private TourRepository $tours;

    public function __construct(BoatRepository $boats, SearchRepository $search, TourRepository $tours)
    {
        $this->boats = $boats;
        $this->search = $search;
        $this->tours = $tours;
    }

    public function key(): string
    {
        return 'gds';
    }

    public function label(): string
    {
        return 'Galapagos GDS';
    }

    /**
     * Mirrors BoatsApiClient::hasCredentials() semantics for the VoyagePort
     * credentials that BoatRepository/SearchRepository actually run on
     * (Config::get() / VoyagePortClient read the same two options).
     */
    public function isConfigured(): bool
    {
        $key = (string) get_option('mytrip_api_key', '');
        $password = (string) get_option('mytrip_api_password', '');
        return $key !== '' && $password !== '';
    }

    /** @return BoatSummary[] */
    public function listBoats(): array
    {
        return $this->mapBoats($this->boats->getAllBoats());
    }

    /** @return BoatSummary[] */
    public function search(SearchCriteria $criteria): array
    {
        $result = $this->search->searchCruises($criteria->toArray());
        $boats = $result['boats'] ?? [];

        return $this->mapBoats($boats);
    }

    public function getBoatDescription(string $rawId): string
    {
        return $this->boats->getBoatDescription($rawId);
    }

    public function getBoatCapacity(string $rawId): string
    {
        return $this->boats->getBoatCapacity($rawId);
    }

    public function getBoatGallery(string $rawId): array
    {
        return $this->boats->getBoatGallery($rawId);
    }

    public function getBoatCabins(string $rawId): array
    {
        return $this->boats->getBoatCabins($rawId);
    }

    public function getBoatFeatures(string $rawId): array
    {
        return $this->boats->getBoatFeatures($rawId);
    }

    public function getBoatFacilities(string $rawId): array
    {
        return $this->boats->getBoatFacilities($rawId);
    }

    public function getBoatItineraries(string $rawId): array
    {
        return $this->boats->getBoatItineraries($rawId);
    }

    public function getBoatMinPrice(string $rawId): float
    {
        return $this->boats->getBoatMinPrice($rawId);
    }

    public function getBoatBannerPhotos(string $rawId): array
    {
        return $this->boats->getBoatBannerPhotos($rawId);
    }

    public function getTourDescription(string $rawId): string
    {
        return $this->tours->getTourDescription($rawId);
    }

    public function getTourHighlights(string $rawId): array
    {
        return $this->tours->getTourHighlights($rawId);
    }

    public function getTourResume(string $rawId): string
    {
        return $this->tours->getTourResume($rawId);
    }

    /**
     * @param array<int,mixed> $rows
     * @return BoatSummary[]
     */
    private function mapBoats(array $rows): array
    {
        $summaries = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rawId = $row['id'] ?? $row['boat_id'] ?? null;
            if ($rawId === null || $rawId === '') {
                continue;
            }
            $name = (string) ($row['name'] ?? $row['boat_name'] ?? 'Unknown Yacht');

            $summaries[] = new BoatSummary(
                SourceId::make('gds', $rawId),
                'gds',
                $name,
                $this->extractThumbnail($row),
                $this->extractMinPrice($row),
                $this->buildDetailUrl((string) $rawId, $row),
                $row
            );
        }

        return $summaries;
    }

    /**
     * BoatRepository::getAllBoats() (availability/get-boats) returns only
     * id/name per row — no image. SearchRepository::searchCruises() rows may
     * carry an image directly; use it when present rather than firing an
     * extra getBoatGallery() API call per boat (would be N extra calls for
     * a list of ~75 boats). Absent => '' (no thumbnail), never guessed.
     *
     * @param array<string,mixed> $row
     */
    private function extractThumbnail(array $row): string
    {
        $image = $row['image'] ?? $row['thumbnail'] ?? null;
        if (is_string($image)) {
            return $image;
        }
        if (is_array($image)) {
            $first = $image[0] ?? null;
            if (is_string($first)) {
                return $first;
            }
            if (is_array($first) && isset($first['url']) && is_string($first['url'])) {
                return $first['url'];
            }
        }

        return '';
    }

    /**
     * Only reads a flat price already present on the row. Deliberately does
     * NOT replicate SearchResultsShortcode::getMinPrice()'s walk over
     * tours/cabins with promotion + discount-by-type logic — that is
     * display-layer business logic, not a cheap field read, and duplicating
     * it here would risk drifting from the rendered price. Absent/zero => null.
     *
     * @param array<string,mixed> $row
     */
    private function extractMinPrice(array $row): ?float
    {
        $price = $row['min_price'] ?? $row['price_from'] ?? null;
        if (is_numeric($price) && (float) $price > 0) {
            return (float) $price;
        }

        return null;
    }

    /**
     * Mirrors SearchResultsShortcode::generateBoatDetailsUrl() /
     * NextDeparturesShortcode's select-url builder: same base page
     * (Config::getBoatDetailsPageUrl()) and the same boat_id (+ tour_id when
     * a departure is available) query args, so existing links are unchanged.
     *
     * @param array<string,mixed> $row
     */
    private function buildDetailUrl(string $rawId, array $row): string
    {
        $base = Config::getBoatDetailsPageUrl();
        $args = ['boat_id' => $rawId];

        $tour = null;
        if (!empty($row['tours']) && is_array($row['tours'])) {
            $tour = $row['tours'][0] ?? null;
        } elseif (!empty($row['departures']) && is_array($row['departures'])) {
            $tour = $row['departures'][0] ?? null;
        }
        if (is_array($tour)) {
            $tourId = $tour['tour_id'] ?? $tour['id'] ?? null;
            if ($tourId !== null && $tourId !== '') {
                $args['tour_id'] = $tourId;
            }
        }

        return add_query_arg($args, $base);
    }
}
