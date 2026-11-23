<?php

namespace App\Support;

class StatusState
{
    public const RANK = [
        'unknown' => -1,
        'operational' => 0,
        'maintenance' => 1,
        'degraded' => 2,
        'partial' => 3,
        'major' => 4,
    ];

    public const LABELS = [
        'unknown' => 'No data',
        'operational' => 'Operational',
        'degraded' => 'Degraded Performance',
        'partial' => 'Partial Outage',
        'major' => 'Major Outage',
        'maintenance' => 'Maintenance',
    ];

    public const BANNERS = [
        'operational' => 'All Systems Operational',
        'degraded' => 'Degraded Performance',
        'partial' => 'Partial System Outage',
        'major' => 'Major System Outage',
        'maintenance' => 'Scheduled Maintenance',
    ];

    public const INCIDENT_STATUS = [
        'investigating' => 'Investigating',
        'identified' => 'Identified',
        'monitoring' => 'Monitoring',
        'resolved' => 'Resolved',
    ];

    public const IMPACTS = [
        'degraded' => 'Degraded Performance',
        'partial' => 'Partial Outage',
        'major' => 'Major Outage',
        'maintenance' => 'Maintenance',
    ];

    public static function worse(string $left, string $right): string
    {
        return (self::RANK[$left] ?? 0) >= (self::RANK[$right] ?? 0) ? $left : $right;
    }

    public static function banner(array $states): string
    {
        $worst = 'operational';

        foreach ($states as $state) {
            if ($state === 'unknown') {
                continue;
            }

            $worst = self::worse($worst, $state);
        }

        return $worst;
    }
}
