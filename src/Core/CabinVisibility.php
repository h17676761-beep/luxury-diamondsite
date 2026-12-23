<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * Business rule for "All Boat" (whole-boat) cabins.
 *
 * When a departure/boat is bookable as a whole boat ("Cabins All Boat ...") and
 * that option has real availability and a price, individual cabins must NOT be
 * offered — only the All Boat option is shown. This keeps the search results
 * price and the boat-details cabin list consistent.
 */
final class CabinVisibility
{
    /**
     * Whether a cabin entry represents a whole-boat ("All Boat") option.
     * Matches on any of the common name/type fields, case-insensitively.
     */
    public static function isAllBoatCabin(array $cabin): bool
    {
        $haystack = strtolower(trim(implode(' ', [
            (string) ($cabin['name'] ?? ''),
            (string) ($cabin['cabin_name'] ?? ''),
            (string) ($cabin['type'] ?? ''),
            (string) ($cabin['cabin_type'] ?? ''),
        ])));

        if ($haystack === '') {
            return false;
        }

        // "All Boat" is the reseller's term; local whole-boat vessels use the
        // "All Vessel" synthetic cabin (and owners may type "whole boat/vessel").
        foreach (['all boat', 'all vessel', 'whole boat', 'whole vessel'] as $needle) {
            if (strpos($haystack, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * If the set contains at least one bookable All Boat cabin (availability > 0
     * AND price > 0), return ONLY the All Boat cabins. Otherwise return the set
     * unchanged.
     *
     * Field names differ between the raw search API shape (adult_price/available)
     * and the normalized details shape (price/spaces_available), so both sets of
     * candidate keys are checked by default.
     *
     * @param array $cabins   List (or id-keyed map) of cabin arrays.
     * @param array $priceKeys Candidate keys holding the price.
     * @param array $availKeys Candidate keys holding the availability count.
     * @return array
     */
    public static function applyAllBoatPrecedence(
        array $cabins,
        array $priceKeys = ['adult_price', 'price', 'original_price'],
        array $availKeys = ['available', 'spaces_available', 'availability']
    ): array {
        if (count($cabins) < 2) {
            // Nothing to hide when there is a single (or no) cabin.
            return $cabins;
        }

        $allBoat = [];
        foreach ($cabins as $cabin) {
            if (!is_array($cabin) || !self::isAllBoatCabin($cabin)) {
                continue;
            }

            $price = self::firstNumeric($cabin, $priceKeys);
            $avail = self::firstNumeric($cabin, $availKeys);

            if ($price > 0 && $avail > 0) {
                $allBoat[] = $cabin;
            }
        }

        return !empty($allBoat) ? $allBoat : $cabins;
    }

    /**
     * First numeric value found among the candidate keys, as float (0.0 if none).
     */
    private static function firstNumeric(array $row, array $keys): float
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && is_numeric($row[$key])) {
                return (float) $row[$key];
            }
        }

        return 0.0;
    }
}
