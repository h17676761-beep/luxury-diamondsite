<?php
declare(strict_types=1);
namespace MyTrip\CruisesStudio\DataSource;
defined('ABSPATH') || exit;

/** A cruise data backend (GDS today, local in Phase 2). */
interface BoatDataSource
{
    public function key(): string;    // 'gds' | 'local'
    public function label(): string;  // human label for admin UI
    public function isConfigured(): bool;

    /** @return BoatSummary[] */
    public function listBoats(): array;

    /** @return BoatSummary[] */
    public function search(SearchCriteria $criteria): array;
}
