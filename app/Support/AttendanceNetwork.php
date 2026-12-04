<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

class AttendanceNetwork
{
    public static function valid(string $network): bool
    {
        $parts = explode('/', $network);
        if (count($parts) > 2 || ! filter_var($parts[0], FILTER_VALIDATE_IP)) return false;
        if (count($parts) === 1) return true;
        return ctype_digit($parts[1]) && (int) $parts[1] > 0
            && (int) $parts[1] <= (str_contains($parts[0], ':') ? 128 : 32);
    }

    public static function clientIp(Request $request): string
    {
        $peer = (string) $request->server('REMOTE_ADDR');
        $trusted = array_values(array_filter(config('attendance.trusted_proxies', []), self::valid(...)));
        if (! filter_var($peer, FILTER_VALIDATE_IP)) return '';
        if (! $trusted || ! IpUtils::checkIp($peer, $trusted)) return $peer;
        $chain = array_map('trim', explode(',', (string) $request->header('X-Forwarded-For', '')));
        $chain[] = $peer;
        foreach (array_reverse($chain) as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP)) return '';
            if (! IpUtils::checkIp($ip, $trusted)) return $ip;
        }
        return '';
    }

    public static function allowed(string $ip, array $networks): bool
    {
        $networks = array_values(array_filter($networks, fn ($network) => is_string($network) && self::valid($network)));
        return filter_var($ip, FILTER_VALIDATE_IP) && $networks && IpUtils::checkIp($ip, $networks);
    }
}
