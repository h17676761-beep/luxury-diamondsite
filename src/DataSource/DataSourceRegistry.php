<?php
declare(strict_types=1);
namespace MyTrip\CruisesStudio\DataSource;
defined('ABSPATH') || exit;

final class DataSourceRegistry
{
    private DataSourceConfig $config;
    /** @var array<string,BoatDataSource> */
    private array $sources = [];

    public function __construct(DataSourceConfig $config)
    {
        $this->config = $config;
    }

    public function register(BoatDataSource $source): void
    {
        $this->sources[$source->key()] = $source;
    }

    /** @return array<string,BoatDataSource> */
    public function all(): array
    {
        return $this->sources;
    }

    /** @return BoatDataSource[] providers enabled for this site, config order */
    public function enabled(): array
    {
        $out = [];
        foreach ($this->config->enabledKeys() as $key) {
            if (isset($this->sources[$key])) {
                $out[] = $this->sources[$key];
            }
        }
        return $out;
    }

    public function get(string $key): ?BoatDataSource
    {
        return $this->sources[$key] ?? null;
    }

    /**
     * Resolves the source key a routing repository would send an id to:
     * the id's own `source:` prefix when it has one, otherwise the config's
     * default source (today's bare-id/gds behavior).
     */
    public function sourceKeyForId(string $id): string
    {
        return SourceId::sourceOf($id) ?: $this->config->defaultSource();
    }

    /** @return BoatSummary[] */
    public function listAll(): array
    {
        $out = [];
        foreach ($this->enabled() as $s) {
            $out = array_merge($out, $s->listBoats());
        }
        return $out;
    }

    /** @return BoatSummary[] (Phase 3 will sort/merge; Phase 1 concatenates) */
    public function searchAll(SearchCriteria $criteria): array
    {
        $out = [];
        foreach ($this->enabled() as $s) {
            $out = array_merge($out, $s->search($criteria));
        }
        return $out;
    }
}
