<?php
declare(strict_types=1);
namespace MyTrip\CruisesStudio\DataSource;
defined('ABSPATH') || exit;

/** Reads/writes the mytrip_data_source option (gds | local | both). */
final class DataSourceConfig
{
    public const OPTION = 'mytrip_data_source';
    private const VALID = ['gds', 'local', 'both'];

    public function getMode(): string
    {
        $mode = (string) get_option(self::OPTION, 'gds');
        return in_array($mode, self::VALID, true) ? $mode : 'gds';
    }

    public function setMode(string $mode): void
    {
        update_option(self::OPTION, in_array($mode, self::VALID, true) ? $mode : 'gds');
    }

    /** @return string[] */
    public function enabledKeys(): array
    {
        switch ($this->getMode()) {
            case 'local': return ['local'];
            case 'both':  return ['gds', 'local'];
            case 'gds':
            default:      return ['gds'];
        }
    }

    public function isEnabled(string $key): bool
    {
        return in_array($key, $this->enabledKeys(), true);
    }

    public function defaultSource(): string
    {
        $keys = $this->enabledKeys();
        return count($keys) === 1 ? $keys[0] : 'gds';
    }
}
