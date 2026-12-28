<?php
declare(strict_types=1);
require __DIR__ . '/../current-storefront-extension.php';
function check(bool $ok, string $message): void {
    if (!$ok) { fwrite(STDERR, $message . PHP_EOL); exit(1); }
}
$routes = [
    '/compare' => 'velq-dec28-choice-map',
    '/blog/protein-gummies-for-adults' => 'velq-dec28-protein-source',
    '/blog/caffeine-l-theanine-vs-caffeine' => 'velq-dec28-dose-disclosure',
    '/blog/protein-gummies-vs-protein-bars' => '',
    '/blog/protein-and-fiber-gummies-buying-guide' => '',
];
$fixture = '<html><head><link rel="canonical" href="https://velqnutrition.com/example"></head><body><main><h1>Guide</h1><p>GET ON THE LIST. Be first to know when Velq launches.</p><a href="/products/strawberry-protein-fiber-gummies">Product details</a></main></body></html>';
foreach ($routes as $route => $marker) {
    $actual = velq_current_storefront_html($fixture, $route);
    check(!str_contains($actual, 'Be first to know when Velq launches.'), "Stale CTA: $route");
    check(str_contains($actual, 'current product and ordering details'), "Missing CTA: $route");
    check(substr_count($actual, '<h1>') === 1, "Heading changed: $route");
    check(str_contains($actual, 'href="https://velqnutrition.com/example"'), "Canonical changed: $route");
    if ($marker !== '') {
        check(substr_count($actual, 'id="' . $marker . '"') === 1, "Section missing or duplicated: $route");
        check(velq_current_storefront_html($actual, $route) === $actual, "Not idempotent: $route");
    }
    echo "PASS fixture $route\n";
}
foreach (['/', '/api/waitlist', '/products/strawberry-protein-fiber-gummies'] as $route) {
    check(velq_current_storefront_html($fixture, $route) === $fixture, "Unrelated route changed: $route");
}
check(velq_current_storefront_html('{"ok":true}', '/api/waitlist') === '{"ok":true}', 'API response changed');
