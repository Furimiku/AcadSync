<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;

final class DurationService
{
    public static function calculateSubjectDurationMinutes(array $subject, ?int $unitMinutes = null): int
    {
        $mode = $subject['duration_mode'] ?? 'unit_based';
        if ($mode === 'fixed' && !empty($subject['default_duration_minutes'])) {
            return (int) $subject['default_duration_minutes'];
        }
        $perUnit = $unitMinutes ?? (int) (Env::get('UNIT_DURATION_MINUTES', '60') ?? 60);
        $units = (float) ($subject['units'] ?? 0);
        return (int) round($units * $perUnit);
    }

    public static function minutesBetween(string $startTime, string $endTime): int
    {
        $start = strtotime($startTime);
        $end = strtotime($endTime);
        if ($start === false || $end === false || $end <= $start) {
            return 0;
        }
        return (int) round(($end - $start) / 60);
    }

    public static function hoursBetween(string $startTime, string $endTime): float
    {
        return round(self::minutesBetween($startTime, $endTime) / 60, 2);
    }
}
