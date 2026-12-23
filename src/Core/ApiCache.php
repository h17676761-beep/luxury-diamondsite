<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * Transient-backed cache for vendor API responses.
 *
 * Phase D2 of the session work. Most of what the plugin kept in $_SESSION was
 * never per-visitor state at all — ship content, boat records, itineraries and
 * search payloads are the same for every visitor asking the same question. Once
 * that data lives in transients it is shared across visitors, survives across
 * requests without a session cookie, and stops forcing a session on pages that
 * ought to be fully cacheable.
 *
 * Two properties matter for correctness:
 *
 *  - Keys are derived from the request that produced the data, so two different
 *    searches never collide, and the boat-detail page can rebuild the same key
 *    the results page used (its URL already carries the search parameters).
 *  - A miss is never fatal. Every caller falls back to asking the API again, so
 *    an evicted or disabled cache costs a round trip and nothing else.
 */
final class ApiCache
{
    /** Prefix for every transient this class writes. */
    private const PREFIX = 'mytrip_api_';

    /** Content that changes slowly: ship descriptions, deck plans, galleries. */
    public const TTL_CONTENT = 6 * HOUR_IN_SECONDS;

    /** Availability and pricing, which move often enough to keep short. */
    public const TTL_AVAILABILITY = 15 * MINUTE_IN_SECONDS;

    /**
     * Build a stable cache key from a name plus whatever identifies the request.
     *
     * The parts are normalised — arrays sorted by key, scalars cast to string —
     * so that logically identical requests hash the same regardless of argument
     * order. WordPress caps option names at 191 characters, hence the hash.
     *
     * @param string $name  Logical name, e.g. 'widgety_ship' or 'search'.
     * @param mixed  $parts Anything identifying the request.
     */
    public static function key(string $name, $parts = null): string
    {
        $normalized = self::normalize($parts);

        return self::PREFIX . $name . '_' . substr(hash('sha256', (string) wp_json_encode($normalized)), 0, 24);
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function normalize($value)
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[(string) $k] = self::normalize($v);
            }
            ksort($out);
            return $out;
        }

        if (is_object($value)) {
            return self::normalize(get_object_vars($value));
        }

        return is_scalar($value) || $value === null ? $value : (string) $value;
    }

    /**
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $value = get_transient($key);

        return $value === false ? $default : $value;
    }

    /**
     * @param string $key
     * @param mixed  $value
     * @param int    $ttl
     */
    public static function set(string $key, $value, int $ttl = self::TTL_CONTENT): void
    {
        // A literal false would be indistinguishable from a miss on read.
        if ($value === false) {
            return;
        }

        set_transient($key, $value, $ttl);
    }

    public static function has(string $key): bool
    {
        return get_transient($key) !== false;
    }

    public static function forget(string $key): void
    {
        delete_transient($key);
    }

    /**
     * Fetch through the cache: return the cached value, or run $producer, store
     * its result and return it.
     *
     * @param string   $key
     * @param callable $producer Returns the value to cache.
     * @param int      $ttl
     * @param bool     $useCache Pass false to force a refresh, keeping the
     *                           $useCache flags the repositories already expose.
     * @return mixed
     */
    public static function remember(string $key, callable $producer, int $ttl = self::TTL_CONTENT, bool $useCache = true)
    {
        if ($useCache) {
            $cached = get_transient($key);
            if ($cached !== false) {
                return $cached;
            }
        }

        $value = $producer();
        self::set($key, $value, $ttl);

        return $value;
    }

    /**
     * Drop every transient this class owns.
     *
     * Used by the admin "clear cache" action. Where the entries actually live
     * depends on whether the site runs an object cache, so the work is done by
     * TransientStore rather than assumed here.
     *
     * @return int Entries removed, which is only knowable on the row-sweep route;
     *             use TransientStore::flushByPrefix() directly when the caller
     *             needs to know which route ran.
     */
    public static function flush(): int
    {
        return (int) TransientStore::flushByPrefix(self::PREFIX)['count'];
    }
}
