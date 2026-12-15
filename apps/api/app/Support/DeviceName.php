<?php

namespace App\Support;

/**
 * A short, readable name for the browser and system in a User-Agent
 * header, such as "Chrome on Windows", used to label login sessions.
 */
class DeviceName
{
    public static function from(?string $userAgent): string
    {
        $ua = (string) $userAgent;

        // Order matters: Edge and Opera also say Chrome, Chrome also says Safari
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS/') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => null,
        };

        $system = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => null,
        };

        return match (true) {
            $browser && $system => "{$browser} on {$system}",
            (bool) $browser => $browser,
            (bool) $system => $system,
            default => 'Unknown device',
        };
    }
}
