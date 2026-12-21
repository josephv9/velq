<?php
declare(strict_types=1);
require_once __DIR__ . '/current-storefront-extension.php';

// Serve only the approved launch files from private hosting storage.
// Keep these routes in the repository so routine contact/legal page changes cannot revert the launch.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pages = [
    '/' => 'home.html',
    '/products/strawberry-protein-fiber-gummies' => 'product.html',
    '/shipping' => 'shipping.html',
    '/refund' => 'refund.html',
    '/terms' => 'terms.html',
];
$images = [
    '/__velq_gallery_hero_20261216.webp',
    '/__velq_gallery_bag_20261216.webp',
    '/__velq_goals_recovery_v1.webp',
    '/__velq_goals_social_v1.webp',
    '/__velq_goals_energy_v1.webp',
    '/__velq_floating_strawberry_v4.webp',
];
$normalized = preg_replace('~/index\.html$~', '', $path) ?? $path;
$normalized = rtrim($normalized, '/') ?: '/';
$isImage = in_array($path, $images, true);
$name = $isImage ? ltrim($path, '/') : ($pages[$normalized] ?? '');

// The legacy global auto-prepend output filter must never rewrite the approved storefront or image bytes.
while (ob_get_level() > 0 && @ob_end_clean()) {}
header('X-Content-Type-Options: nosniff');
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
if ($name === '') {
    http_response_code(404);
    exit;
}
$release = dirname(__DIR__) . '/private/launch-release-20261216';
$file = $release . '/' . $name;
if (!is_file($file) || !is_readable($file)) {
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'This page is temporarily unavailable.';
    exit;
}
header('Content-Type: ' . ($isImage ? 'image/webp' : 'text/html; charset=utf-8'));
header('Cache-Control: ' . ($isImage ? 'public, max-age=86400' : 'no-cache, must-revalidate'));
if ($method === 'GET') {
    // Add first-party storefront enhancements to the approved page HTML.
    if (!$isImage && in_array($name, ['home.html', 'product.html'], true)) {
        $html = file_get_contents($file);
        if (is_string($html)) {
            $welcomeAvailable = is_file(__DIR__ . '/assets/velq-welcome10-white-v2.js')
                && is_file(__DIR__ . '/assets/velq-welcome10-white-v2.css');
            $styles = '';
            if ($welcomeAvailable) {
                $styles .= '<link rel="stylesheet" href="/assets/velq-welcome10-white-v2.css?v=20261217-teaser">';
            }
            if (is_file(__DIR__ . '/assets/velq-gallery-fullsize-20261217.css')) {
                $styles .= '<link rel="stylesheet" href="/assets/velq-gallery-fullsize-20261217.css?v=2">';
            }
            $headEnd = strripos($html, '</head>');
            if ($headEnd !== false && $styles !== '') {
                $html = substr_replace($html, $styles, $headEnd, 0);
            }
            $bodyEnd = strripos($html, '</body>');
            if ($bodyEnd !== false && $welcomeAvailable) {
                $html = substr_replace($html, '<script src="/assets/velq-welcome10-white-v2.js?v=20261217-brand-logo" defer></script>', $bodyEnd, 0);
                // Both approved product pages use this exact cart handoff. Preserve their
                // existing cart state, validation, analytics and redirect; only add the offer.
                $html = str_replace(
                    "headers:{'Content-Type':'application/json'},body:JSON.stringify(items)",
                    "headers:window.VelqWelcomeOffer ? window.VelqWelcomeOffer.checkoutHeaders(items) : {'Content-Type':'application/json'},body:JSON.stringify(items)",
                    $html
                );
                $html = str_replace(
                    "if(response.ok&&data.url){msg.textContent='Opening Shopify checkout…';",
                    "if(response.ok&&data.url){if(data.welcomeStatus==='unavailable'&&!window.confirm('We could not attach VELQ10 automatically. Continue to checkout and enter the code there?')){msg.textContent='Your welcome code is saved. Please try again.';return}msg.textContent='Opening Shopify checkout…';",
                    $html
                );
            }
            require_once __DIR__ . '/velq-conversion-20261217.php';
            $html = velq_conversion_20261217($html, $name);
            require_once __DIR__ . '/velq-home-sequence-20261217.php';
            $html = velq_home_sequence_20261217($html, $name);
            require_once __DIR__ . '/velq-visual-polish-20261217.php';
            $html = velq_visual_polish_20261217($html, $name);
            echo velq_launch_navigation(velq_launch_gallery_preload($html, $name));
        } else {
            readfile($file);
        }
    } elseif (!$isImage) {
        $html = file_get_contents($file);
        if (is_string($html)) echo velq_launch_navigation($html);
        else readfile($file);
    } else {
        readfile($file);
    }
}
