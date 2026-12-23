<?php
declare(strict_types=1);
namespace MyTrip\CruisesStudio\DataSource;
defined('ABSPATH') || exit;

/**
 * Read interface for per-boat/tour detail data, keyed off a source's own
 * RAW id (the source prefix, e.g. "gds:", is stripped by the router before
 * the source is called). Mirrors the public surface of BoatRepository and
 * TourRepository so a BoatDataSource can serve detail pages/shortcodes
 * without callers knowing which repository (or backend) is behind it.
 *
 * DORMANT: nothing consumes this interface yet. It is the foundation for
 * source-aware detail shortcodes in a later task.
 */
interface BoatDetailSource
{
    /** @param string $rawId */
    public function getBoatDescription(string $rawId): string;

    /** @param string $rawId */
    public function getBoatCapacity(string $rawId): string;

    /**
     * @param string $rawId
     * @return array<int|string,mixed>
     */
    public function getBoatGallery(string $rawId): array;

    /**
     * @param string $rawId
     * @return array<int|string,mixed>
     */
    public function getBoatCabins(string $rawId): array;

    /**
     * @param string $rawId
     * @return array<int|string,mixed>
     */
    public function getBoatFeatures(string $rawId): array;

    /**
     * @param string $rawId
     * @return array<int|string,mixed>
     */
    public function getBoatFacilities(string $rawId): array;

    /**
     * @param string $rawId
     * @return array<int|string,mixed>
     */
    public function getBoatItineraries(string $rawId): array;

    /** @param string $rawId */
    public function getBoatMinPrice(string $rawId): float;

    /**
     * @param string $rawId
     * @return array<int|string,mixed>
     */
    public function getBoatBannerPhotos(string $rawId): array;

    /** @param string $rawId */
    public function getTourDescription(string $rawId): string;

    /**
     * @param string $rawId
     * @return array<int|string,mixed>
     */
    public function getTourHighlights(string $rawId): array;

    /** @param string $rawId */
    public function getTourResume(string $rawId): string;
}
