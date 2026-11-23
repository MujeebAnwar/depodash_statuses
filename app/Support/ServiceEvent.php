<?php

namespace App\Support;

class ServiceEvent
{
    public const BINARY = [
        're_service',
        'speech_tunnel',
        'conf_service',
        'export_service',
        'server_exists',
    ];

    public static function isBinary(string $event): bool
    {
        return in_array($event, self::BINARY, true);
    }

    public static function isOk(string $event, float $value): bool
    {
        if ($event === 'server_exists') {
            return $value >= 100;
        }

        if (self::isBinary($event)) {
            return $value >= 1;
        }

        return false;
    }
}
