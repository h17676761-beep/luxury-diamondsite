<?php
declare(strict_types=1);
namespace MyTrip\CruisesStudio\DataSource;
defined('ABSPATH') || exit;

/** Normalized search input, provider-agnostic. */
final class SearchCriteria
{
    public string $startDate;
    public string $endDate;
    public int $adults;
    /** @var array<int,array<string,int>> */
    public array $cabins;
    /** @var array<string,mixed> */
    public array $filters;

    /**
     * @param array<int,array<string,int>> $cabins
     * @param array<string,mixed> $filters
     */
    public function __construct(string $startDate, string $endDate, int $adults, array $cabins = [], array $filters = [])
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->adults = $adults;
        $this->cabins = $cabins;
        $this->filters = $filters;
    }

    /** @param array<string,mixed> $query already-sanitized request values */
    public static function fromRequest(array $query): self
    {
        $cabins = isset($query['cabin']) && is_array($query['cabin']) ? $query['cabin'] : [];
        $adults = 0;
        foreach ($cabins as $cabin) {
            $adults += (int) ($cabin['adults'] ?? 0);
        }
        $filters = [];
        foreach (['category', 'boat_type', 'length', 'price', 'boat'] as $k) {
            if (isset($query[$k]) && $query[$k] !== '') {
                $filters[$k] = $query[$k];
            }
        }
        return new self(
            (string) ($query['start_date'] ?? ''),
            (string) ($query['end_date'] ?? ''),
            $adults,
            $cabins,
            $filters
        );
    }

    /** @return array<string,mixed> shape SearchRepository::searchCruises() consumes */
    public function toArray(): array
    {
        return array_merge([
            'start_date' => $this->startDate,
            'end_date'   => $this->endDate,
            'cabin'      => $this->cabins,
        ], $this->filters);
    }
}
