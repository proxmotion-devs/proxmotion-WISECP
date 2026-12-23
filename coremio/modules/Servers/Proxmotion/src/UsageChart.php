<?php

declare(strict_types=1);

namespace Proxmotion\Wisecp;

use Closure;

/**
 * Usage charts (Proxmotion docs/adr/0050) as inline SVG: lines of averages and
 * stacked bars of traffic, with the values in each point's title (shown on
 * hover). No external library.
 */
final class UsageChart
{
    private const WIDTH = 600;

    private const HEIGHT = 140;

    /** The panel's two series colours. */
    private const COLORS = ['#2a78d6', '#eb6834'];

    /**
     * Lines of one or two figures; a gap longer than one and a half points breaks a line.
     *
     * @param list<array<string, mixed>> $points with "time" (ISO 8601) and the series' keys
     * @param array<string, string> $series key => label
     * @param Closure(float): string $format
     * @param Closure(string): string $time
     */
    public static function line(array $points, array $series, string $from, string $to, int $intervalSeconds, ?float $max, Closure $format, Closure $time): string
    {
        $start = (int) strtotime($from);
        $span = max(1, (int) strtotime($to) - $start);
        $top = $max ?? self::top($points, array_keys($series), false);
        $width = max(1.0, $intervalSeconds / $span * self::WIDTH);
        $paths = '';
        // An invisible column per point carries its values as a tooltip.
        $columns = '';

        foreach (array_keys($series) as $index => $key) {
            $d = '';
            $previous = null;

            foreach ($points as $point) {
                $value = self::number($point, $key);

                if ($value === null || ! is_string($point['time'] ?? null)) {
                    $previous = null;

                    continue;
                }

                $at = (int) strtotime($point['time']);
                $d .= ($previous !== null && $at - $previous <= $intervalSeconds * 1.5 ? 'L' : 'M') . self::x($at, $start, $span) . ',' . self::y($value, $top);
                $previous = $at;
            }

            $paths .= '<path d="' . $d . '" fill="none" stroke="' . self::COLORS[$index % 2] . '" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>';
        }

        foreach ($points as $point) {
            if (is_string($point['time'] ?? null)) {
                $left = self::x((int) strtotime($point['time']), $start, $span) - $width / 2;
                $columns .= '<rect x="' . round($left, 1) . '" y="0" width="' . round($width, 1) . '" height="' . self::HEIGHT . '" fill="transparent"><title>' . self::title($point, $point['time'], $series, $format, $time) . '</title></rect>';
            }
        }

        return self::frame($paths . $columns, $format($top), $time($from), $time($to));
    }

    /**
     * Stacked bars of traffic buckets.
     *
     * @param list<array<string, mixed>> $buckets with "start" and "end" (ISO 8601) and the series' keys
     * @param array<string, string> $series key => label
     * @param Closure(float): string $format
     * @param Closure(string): string $time
     */
    public static function bars(array $buckets, array $series, string $from, string $to, Closure $format, Closure $time): string
    {
        $start = (int) strtotime($from);
        $span = max(1, (int) strtotime($to) - $start);
        $top = self::top($buckets, array_keys($series), true);
        $bars = '';

        foreach ($buckets as $bucket) {
            if (! is_string($bucket['start'] ?? null) || ! is_string($bucket['end'] ?? null)) {
                continue;
            }

            $left = self::x((int) strtotime($bucket['start']), $start, $span);
            $width = max(1.0, self::x((int) strtotime($bucket['end']), $start, $span) - $left - 1);
            $base = 0.0;
            $bars .= '<g><title>' . self::title($bucket, $bucket['start'], $series, $format, $time) . '</title>';

            foreach (array_keys($series) as $index => $key) {
                $bottom = self::y($base, $top);
                $base += self::number($bucket, $key) ?? 0.0;
                $y = self::y($base, $top);
                $bars .= '<rect x="' . $left . '" y="' . $y . '" width="' . round($width, 1) . '" height="' . round(max(0.0, $bottom - $y), 1) . '" fill="' . self::COLORS[$index % 2] . '"/>';
            }

            $bars .= '</g>';
        }

        return self::frame($bars, $format($top), $time($from), $time($to));
    }

    /**
     * The largest value (or stack of values), at least 1.
     *
     * @param list<array<string, mixed>> $rows
     * @param list<string> $keys
     */
    private static function top(array $rows, array $keys, bool $stacked): float
    {
        $top = 1.0;

        foreach ($rows as $row) {
            $values = array_map(static fn (string $key): float => self::number($row, $key) ?? 0.0, $keys);
            $top = max($top, $stacked ? array_sum($values) : max([0.0, ...$values]));
        }

        return $top;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function number(array $row, string $key): ?float
    {
        return is_numeric($row[$key] ?? null) ? (float) $row[$key] : null;
    }

    private static function x(int $at, int $start, int $span): float
    {
        return round(min(max(($at - $start) / $span, 0), 1) * self::WIDTH, 1);
    }

    private static function y(float $value, float $top): float
    {
        return round(self::HEIGHT - 1 - min($value, $top) / $top * (self::HEIGHT - 2), 1);
    }

    /**
     * "time — label value, label value", escaped for the SVG.
     *
     * @param array<string, mixed> $row
     * @param array<string, string> $series
     * @param Closure(float): string $format
     * @param Closure(string): string $time
     */
    private static function title(array $row, string $at, array $series, Closure $format, Closure $time): string
    {
        $values = [];

        foreach ($series as $key => $label) {
            $value = self::number($row, $key);
            $values[] = (count($series) > 1 ? $label . ' ' : '') . ($value === null ? '—' : $format($value));
        }

        return htmlspecialchars($time($at) . ' — ' . implode(', ', $values), ENT_QUOTES);
    }

    private static function frame(string $content, string $top, string $from, string $to): string
    {
        $grid = '';

        foreach ([0.5, self::HEIGHT / 2 + 0.5, self::HEIGHT - 0.5] as $y) {
            $grid .= '<line x1="0" x2="' . self::WIDTH . '" y1="' . $y . '" y2="' . $y . '" stroke="#8885" vector-effect="non-scaling-stroke"/>';
        }

        return '<div style="position: relative;">'
            . '<small class="text-muted" style="position: absolute; top: 0; left: 4px;">' . htmlspecialchars($top, ENT_QUOTES) . '</small>'
            . '<svg viewBox="0 0 ' . self::WIDTH . ' ' . self::HEIGHT . '" preserveAspectRatio="none" style="display: block; width: 100%; height: ' . self::HEIGHT . 'px;" role="img">' . $grid . $content . '</svg>'
            . '<div class="text-muted small d-flex justify-content-between"><span>' . htmlspecialchars($from, ENT_QUOTES) . '</span><span>' . htmlspecialchars($to, ENT_QUOTES) . '</span></div>'
            . '</div>';
    }
}
