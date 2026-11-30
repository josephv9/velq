<?php
declare(strict_types=1);

function wl_route_to_candidate(bool $active, mixed $receipt): bool
{
    if (is_string($receipt)) {
        // Keep both receipt namespaces on their original backends.
        return str_starts_with($receipt, 'v2_');
    }

    return $active;
}

if (defined('VELQ_WAITLIST_UNIT_TEST')) {
    return;
}

// Intended for /api/waitlist only. No production rewrite is installed yet.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if ($path !== '/api/waitlist') {
    http_response_code(404);
    exit;
}

$storage = '/home/u747823683/domains/velqnutrition.com/private';
$config = $storage . '/waitlist-config.php';
$settings = is_file($config) && !is_link($config) ? require $config : [];
$active = is_array($settings) && ($settings['enabled'] ?? false) === true
    && ($settings['migration_verified'] ?? false) === true;
$raw = file_get_contents('php://input', false, null, 0, 4097);
$body = is_string($raw) && strlen($raw) <= 4096 ? json_decode($raw, true) : null;
$receipt = is_array($body) ? ($body['receipt'] ?? null) : null;

if (wl_route_to_candidate($active, $receipt)) {
    require __DIR__ . '/waitlist-v2-candidate.php';
} else {
    require __DIR__ . '/velq-site.php';
}
