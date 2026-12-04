<?php

return [
    // Only explicit reverse proxies may supply a forwarded IP for attendance.
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('ATTENDANCE_TRUSTED_PROXIES', ''))))),
];
