<?php
declare(strict_types=1);

namespace App\Services;

final class TimetableGridBuilder
{
    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    /**
     * Build a 30-minute slot matrix with rowspan metadata for Monday-Saturday.
     *
     * @param array<int, array<string, mixed>> $schedules
     * @return array{slots: array<int, string>, grid: array<string, array<string, mixed>>}
     */
    public static function build(array $schedules, string $minTime = '07:00', string $maxTime = '22:00'): array
    {
        $slots = [];
        $cur = strtotime("1970-01-01 {$minTime}:00");
        $end = strtotime("1970-01-01 {$maxTime}:00");
        while ($cur < $end) {
            $slots[] = date('H:i', $cur);
            $cur += 1800;
        }

        // grid[slot][day] = ['type' => 'empty'] | ['type' => 'cell', 'rowspan' => int, 'items' => [...]] | ['type' => 'skip']
        $grid = [];
        foreach ($slots as $slot) {
            foreach (self::DAYS as $day) {
                $grid[$slot][$day] = ['type' => 'empty'];
            }
        }

        foreach ($schedules as $s) {
            $day = $s['day_of_week'];
            if (!in_array($day, self::DAYS, true)) {
                continue;
            }
            $sStart = substr($s['start_time'], 0, 5);
            $sEnd = substr($s['end_time'], 0, 5);

            // Snap to nearest 30-min slot index
            $startIdx = null;
            $endIdx = count($slots);
            foreach ($slots as $idx => $slot) {
                if ($startIdx === null && $slot >= $sStart) {
                    $startIdx = $idx;
                }
                if ($slot >= $sEnd) {
                    $endIdx = $idx;
                    break;
                }
            }
            if ($startIdx === null) {
                continue;
            }
            $span = max(1, $endIdx - $startIdx);
            $startSlot = $slots[$startIdx];

            if ($grid[$startSlot][$day]['type'] === 'empty') {
                $grid[$startSlot][$day] = [
                    'type' => 'cell',
                    'rowspan' => $span,
                    'items' => [$s],
                ];
                for ($i = 1; $i < $span; $i++) {
                    if (isset($slots[$startIdx + $i])) {
                        $grid[$slots[$startIdx + $i]][$day] = ['type' => 'skip'];
                    }
                }
            } elseif ($grid[$startSlot][$day]['type'] === 'cell') {
                $grid[$startSlot][$day]['items'][] = $s;
                $grid[$startSlot][$day]['rowspan'] = max($grid[$startSlot][$day]['rowspan'], $span);
            }
        }

        return [
            'slots' => $slots,
            'grid' => $grid,
        ];
    }

    public static function formatSlotLabel(string $slot): string
    {
        $start = strtotime("1970-01-01 {$slot}:00");
        $end = $start + 1800;
        return date('g:i', $start) . '–' . date('g:i A', $end);
    }
}
