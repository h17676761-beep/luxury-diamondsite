<?php

declare(strict_types=1);

namespace MyTrip\CruisesStudio\Core;

defined( 'ABSPATH' ) || exit; // Prevent direct file access.

/**
 * The single place this plugin touches PHP session state.
 *
 * Phases D1-D3 of the session work.
 *
 * D1 gave the lifecycle a single owner: all 58 session_start() calls, previously
 * spread across 27 files behind two different guard styles, come through here.
 *
 * D2 moved the vendor-content and boat-record caches to transients (see ApiCache),
 * because that data was never per-visitor — every visitor asking the same question
 * gets the same answer.
 *
 * D3 refuses the session entirely on plain front-end browsing (see SessionPolicy).
 * That is the point the WordPress.org objection turns on: a session on every page
 * load makes every visitor unique to Nginx, Varnish and the managed hosts' page
 * caches, and plugins that do it get disallowed there.
 *
 * Refusing is safe because of the request-scoped fallback below: a write followed
 * by a read inside the same request behaves identically with or without a session,
 * and anything that wanted cross-request state degrades to its API path, which D2
 * now backs with transients.
 *
 * D4, still open, would move the remaining booking-funnel state to a cookie-keyed
 * transient and drop session_start() altogether.
 */
final class SessionStore
{
    /** Set once a start has been attempted this request, to keep the work idempotent. */
    private static bool $attempted = false;

    /** True when this class actually opened the session in this request. */
    private static bool $started = false;

    /**
     * Request-scoped fallback used when no session is available or wanted.
     *
     * This is what makes D3 safe. On a page where the session is vetoed, code
     * that writes and then reads within the same request still behaves exactly
     * as before — it simply does not persist to the next request, and no cookie
     * is issued. Anything that genuinely needed cross-request state falls back
     * to its API path, which D2 now backs with transients.
     *
     * @var array<string,mixed>
     */
    private static array $memory = [];

    /**
     * Open the session if it is safe and wanted.
     *
     * Replaces the two guard styles that were scattered through the codebase —
     * a bare session_start() and the
     * "session_status() !== PHP_SESSION_ACTIVE || session_status() == 1" dance,
     * which reduce to the same condition.
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::$attempted = true;
            return;
        }

        if (self::$attempted && !self::$started) {
            // A previous attempt this request was refused; do not retry on every call.
            return;
        }

        self::$attempted = true;

        // WP-CLI and other non-web SAPIs have no session to speak of, and starting
        // one there leaves stray files behind.
        if (PHP_SAPI === 'cli') {
            return;
        }

        // Sessions cannot be opened once output has begun; the raw calls that used
        // to do this emitted a warning and carried on.
        if (headers_sent()) {
            return;
        }

        /**
         * Allow a request to refuse a session.
         *
         * D3 uses this to keep the cacheable public routes session-free. Returning
         * false must always be safe: every read falls back to its default.
         *
         * @param bool $should_start Whether a session may be opened.
         */
        if (!apply_filters('mytrip_session_should_start', true)) {
            return;
        }

        session_start();
        self::$started = (session_status() === PHP_SESSION_ACTIVE);
    }

    /** Whether a usable session exists right now. */
    public static function isActive(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    /**
     * Read a value, sanitized, or $default when absent.
     *
     * Sanitizing on read is what mytrip_session_get() already did; this keeps
     * that behaviour and gives it a home.
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $raw = self::getRaw($key, null);

        return $raw === null ? $default : mytrip_sanitize_session_data($raw);
    }

    /**
     * Read a value without sanitizing.
     *
     * Only for values this plugin wrote itself and consumes as structured data
     * rather than rendering — credentials blobs, for instance, where entity
     * encoding would corrupt them.
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function getRaw(string $key, $default = null)
    {
        self::start();

        if (self::isActive() && isset($_SESSION[$key])) {
            return $_SESSION[$key]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- deliberate raw read; see docblock.
        }

        return self::$memory[$key] ?? $default;
    }

    /**
     * @param string $key
     * @param mixed  $value
     */
    public static function set(string $key, $value): void
    {
        self::start();

        // Always mirror into the request-scoped store so a write followed by a
        // read inside the same request behaves identically with or without a
        // session behind it.
        self::$memory[$key] = $value;

        if (self::isActive()) {
            $_SESSION[$key] = $value;
        }
    }

    public static function has(string $key): bool
    {
        self::start();

        return (self::isActive() && isset($_SESSION[$key])) || isset(self::$memory[$key]);
    }

    /** Mirrors empty($_SESSION[$key]) for call sites that used it. */
    public static function isEmpty(string $key): bool
    {
        return empty(self::getRaw($key, null));
    }

    public static function forget(string $key): void
    {
        self::start();

        unset(self::$memory[$key]);

        if (self::isActive()) {
            unset($_SESSION[$key]);
        }
    }

    /**
     * Release the session write lock while keeping the data readable.
     *
     * Several call sites did start-then-immediately-close so concurrent requests
     * would not block on the session file.
     */
    public static function closeWrite(): void
    {
        if (self::isActive()) {
            session_write_close();
        }
    }
}
