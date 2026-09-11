<?php

namespace App\Reports;

/**
 * The handful of date expressions that differ between engines.
 *
 * Production runs on MySQL/MariaDB; the test suite runs on SQLite locally and on
 * MySQL in CI, so every report query is exercised against both.
 */
final class SqlDialect
{
    public function __construct(private string $driver) {}

    /** 'YYYY-MM' for the given date/datetime column. */
    public function yearMonth(string $column): string
    {
        return match ($this->driver) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "to_char({$column}, 'YYYY-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }

    public function date(string $expression): string
    {
        return match ($this->driver) {
            'sqlite' => "date({$expression})",
            default => "CAST({$expression} AS DATE)",
        };
    }

    public function addMonth(string $column): string
    {
        return match ($this->driver) {
            'sqlite' => "date({$column}, '+1 month')",
            'pgsql' => "CAST({$column} + INTERVAL '1 month' AS DATE)",
            default => "DATE_ADD({$column}, INTERVAL 1 MONTH)",
        };
    }

    /** Whole days from $from to $to. */
    public function daysBetween(string $from, string $to): string
    {
        return match ($this->driver) {
            'sqlite' => "CAST(julianday({$to}) - julianday({$from}) AS INTEGER)",
            'pgsql' => "(CAST({$to} AS DATE) - CAST({$from} AS DATE))",
            default => "DATEDIFF({$to}, {$from})",
        };
    }
}
