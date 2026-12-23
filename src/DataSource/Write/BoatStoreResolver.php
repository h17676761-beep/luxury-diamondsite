<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\DataSource\Write;

defined('ABSPATH') || exit;

use MyTrip\CruisesStudio\Api\BoatsApiClient;
use MyTrip\CruisesStudio\DataSource\DataSourceConfig;

/**
 * Resolves the appropriate BoatWriteStore based on data-source mode.
 *
 * - Mode 'gds': returns GdsBoatStore (proxies to VoyagePort reseller API)
 * - Mode 'local': returns LocalBoatStore (plugin's custom tables)
 * - Mode 'both': returns LocalBoatStore (authoring in My Boats targets the LOCAL store; GDS boats are managed on the reseller side)
 */
final class BoatStoreResolver
{
    public function __construct(private readonly DataSourceConfig $config)
    {
    }

    /**
     * Resolve and return the appropriate write store for the current mode.
     */
    public function resolve(): BoatWriteStore
    {
        $mode = $this->config->getMode();

        return match ($mode) {
            'local', 'both' => $this->getLocalStore(),
            'gds' => $this->getGdsStore(),
            default => $this->getGdsStore(),
        };
    }

    /**
     * Create and return a LocalBoatStore instance.
     */
    private function getLocalStore(): BoatWriteStore
    {
        return new LocalBoatStore();
    }

    /**
     * Create and return a GdsBoatStore instance with a fresh BoatsApiClient.
     */
    private function getGdsStore(): BoatWriteStore
    {
        return new GdsBoatStore(new BoatsApiClient());
    }
}
