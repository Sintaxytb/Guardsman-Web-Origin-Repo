<?php

namespace App\Console;

class StatisticsManager
{
    private const POINTS = 5;
    private const SERIES = ["users", "servers", "players"];

    public static function path(): string
    {
        return public_path("statistics.json");
    }

    /**
     * Appends a value to one series and drops its oldest one. Every point holds every
     * series, oldest first, because the dashboard reads them all from each point.
     */
    public static function shiftDataByIndex(int $value, string $index): void
    {
        $stored = is_file(self::path()) ? json_decode(file_get_contents(self::path()), true) : null;
        $points = array_slice(is_array($stored) ? $stored : [], -self::POINTS);
        $points = array_pad($points, -self::POINTS, []);

        foreach ($points as $position => $point) {
            foreach (self::SERIES as $series) {
                $points[$position][$series] = $point[$series] ?? 0;
            }
        }

        $values = [...array_slice(array_column($points, $index), 1), $value];

        foreach ($values as $position => $current) {
            $points[$position][$index] = $current;
        }

        file_put_contents(self::path(), json_encode($points), LOCK_EX);
    }
}
