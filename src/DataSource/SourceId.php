<?php
declare(strict_types=1);
namespace MyTrip\CruisesStudio\DataSource;
defined('ABSPATH') || exit;

/** Namespaced cruise ids: "<source>:<rawId>", e.g. "gds:159". */
final class SourceId
{
    public static function make(string $source, $rawId): string
    {
        return $source . ':' . (string) $rawId;
    }

    /** @return array{0:string,1:string} [source, rawId]; bare id => ['', $id]. */
    public static function parse(string $namespaced): array
    {
        $pos = strpos($namespaced, ':');
        if ($pos === false) {
            return ['', $namespaced];
        }
        return [substr($namespaced, 0, $pos), substr($namespaced, $pos + 1)];
    }

    public static function sourceOf(string $namespaced): string
    {
        return self::parse($namespaced)[0];
    }

    public static function rawOf(string $namespaced): string
    {
        return self::parse($namespaced)[1];
    }
}
