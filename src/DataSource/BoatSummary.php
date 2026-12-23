<?php
declare(strict_types=1);
namespace MyTrip\CruisesStudio\DataSource;
defined('ABSPATH') || exit;

/** One boat as it appears in a list or search result, from any source. */
final class BoatSummary
{
    public string $id;          // namespaced, e.g. gds:159
    public string $source;      // gds | local
    public string $name;
    public string $thumbnailUrl;
    public ?float $minPrice;
    public string $detailUrl;
    /** @var array<string,mixed> provider-specific extras the templates may read */
    public array $raw;

    /** @param array<string,mixed> $raw */
    public function __construct(string $id, string $source, string $name, string $thumbnailUrl, ?float $minPrice, string $detailUrl, array $raw = [])
    {
        $this->id = $id;
        $this->source = $source;
        $this->name = $name;
        $this->thumbnailUrl = $thumbnailUrl;
        $this->minPrice = $minPrice;
        $this->detailUrl = $detailUrl;
        $this->raw = $raw;
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'source' => $this->source, 'name' => $this->name,
            'thumbnail_url' => $this->thumbnailUrl, 'min_price' => $this->minPrice,
            'detail_url' => $this->detailUrl, 'raw' => $this->raw,
        ];
    }
}
