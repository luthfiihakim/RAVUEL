<?php

return [
    'csp_mode' => env('CSP_MODE', 'report-only'),
    'hsts' => (bool) env('SECURITY_HSTS', true),
    'force_https' => (bool) env('FORCE_HTTPS', false),
    'token_ttl_minutes' => (int) env('API_TOKEN_TTL_MINUTES', 10080),
];
