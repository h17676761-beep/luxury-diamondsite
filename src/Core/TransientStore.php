<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * Clears this plugin's cached API responses, whatever is storing them.
 *
 * Every "clear cache" path in this plugin used to be a DELETE against wp_options
 * matching '_transient_mytrip_%'. That is correct on a plain install and does
 * nothing at all on a site with an external object cache: set_transient() branches
 * on wp_using_ext_object_cache() (wp-includes/option.php) and, when one is active,
 * stores the value in the object cache without ever writing a row. Sweeping the
 * table then deletes zero rows, reports success, and leaves every stale response in
 * place until its TTL runs out.
 *
 * The object cache cannot be enumerated by key prefix, so there is no way to delete
 * exactly our keys from it. What the platform offers instead is a group flush, and
 * transients live in the 'transient' group. That drops other plugins' transients
 * too, which is why it is only reached on an explicit clear-cache action and why
 * the caller is told which route was taken.
 */
final class TransientStore
{
    /** Rows were enumerated from wp_options and deleted individually. */
    public const METHOD_ROWS = 'rows';

    /** The object cache's whole transient group was flushed. */
    public const METHOD_GROUP = 'group';

    /** Nothing could be cleared; the entries expire on their own TTL. */
    public const METHOD_TTL = 'ttl';

    /**
     * Delete every transient whose key starts with one of the given prefixes.
     *
     * @param string ...$prefixes Key prefixes, without the '_transient_' part.
     * @return array{method: string, count: int} How it was cleared, and how many
     *                                           keys went when that is knowable.
     */
    public static function flushByPrefix(string ...$prefixes): array
    {
        if ($prefixes === []) {
            return ['method' => self::METHOD_TTL, 'count' => 0];
        }

        if (wp_using_ext_object_cache()) {
            if (function_exists('wp_cache_supports')
                && wp_cache_supports('flush_group')
                && function_exists('wp_cache_flush_group')
            ) {
                wp_cache_flush_group('transient');

                return ['method' => self::METHOD_GROUP, 'count' => 0];
            }

            return ['method' => self::METHOD_TTL, 'count' => 0];
        }

        global $wpdb;

        $count = 0;

        foreach ($prefixes as $prefix) {
            $like = $wpdb->esc_like('_transient_' . $prefix) . '%';

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Enumerating transient rows by key prefix against wp_options; core exposes no API for it, and this branch only runs when there is no object cache to read instead.
            $names = $wpdb->get_col(
                $wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $like)
            );

            foreach ($names as $optionName) {
                // delete_transient() removes the value and its timeout row together,
                // which a LIKE delete has to match separately and can get wrong.
                if (delete_transient(substr($optionName, strlen('_transient_')))) {
                    $count++;
                }
            }
        }

        return ['method' => self::METHOD_ROWS, 'count' => $count];
    }

    /**
     * A sentence describing what a flushByPrefix() result actually did, for an
     * admin notice. The distinction matters: on a site whose object cache cannot
     * flush a group, "cache cleared" would be a lie.
     *
     * @param array{method: string, count: int} $result
     */
    public static function describe(array $result): string
    {
        switch ($result['method'] ?? self::METHOD_TTL) {
            case self::METHOD_ROWS:
                return sprintf(
                    /* translators: %d: number of cached entries removed. */
                    _n('Cleared %d cached entry.', 'Cleared %d cached entries.', (int) $result['count'], 'mytrip-cruise-booking-engine'),
                    (int) $result['count']
                );

            case self::METHOD_GROUP:
                return __('Cleared the cached entries from the object cache.', 'mytrip-cruise-booking-engine');

            default:
                return __('This site uses an object cache that cannot clear entries selectively, so nothing was removed. Cached data will refresh on its own within a few hours.', 'mytrip-cruise-booking-engine');
        }
    }
}
