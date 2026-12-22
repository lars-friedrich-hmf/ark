<?php

// Read by Laravel's TrustProxies middleware. Configure through ARK_TRUSTED_PROXIES.
$proxies = array_values(array_filter(array_map('trim', explode(',', (string) env('ARK_TRUSTED_PROXIES')))));

return [
    'proxies' => $proxies === [] ? null : $proxies,
];
