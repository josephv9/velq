<?php
declare(strict_types=1);
require __DIR__ . '/../aeo-evidence-extension.php';
function check(bool $ok, string $msg): void {
    if (!$ok) { fwrite(STDERR, $msg . "\n"); exit(1); }
}
$seed = '<html><head><title>Original</title></head><body><main><article><h1>Original</h1></article></main></body></html>';
foreach ([
 '/blog/protein-gummies-for-adults' => 'https://cutfruit.co/',
 '/blog/caffeine-l-theanine-vs-caffeine' => 'https://properwild.com/',
 '/blog/protein-and-fiber-gummies-buying-guide' => 'https://goodgummies.com/'
] as $route => $source) {
    $out = velq_aeo_evidence_response($seed, $route);
    check(substr_count($out, 'id="velq-aeo-evidence"') === 1, "Missing section: $route");
    check(str_contains($out, $source), "Missing source: $route");
    check(str_contains($out, 'provisional formula figures') || str_contains($out, 'prelaunch') || str_contains($out, 'in development'), "Missing development disclosure: $route");
    check(str_contains($out, '<title>Original</title>'), "Title changed");
    check(velq_aeo_evidence_response($out, $route) === $out, "Duplicate section");
    check(velq_aeo_evidence_response($seed, $route . '/') === $out, "Trailing slash mismatch");
}
foreach (['/', '/api/waitlist', '/media', '/blog/other', '/sitemap.xml'] as $route) check(velq_aeo_evidence_response($seed, $route) === $seed, "Unrelated route changed");
check(velq_aeo_evidence_response('{"ok":true}', '/api/waitlist') === '{"ok":true}', 'API changed');
check(str_contains(file_get_contents(__DIR__ . '/../blog/protein-gummies-with-fiber-comparison/index.html'), 'id="november-label-evidence"'), 'Comparison evidence missing');
check(str_contains(file_get_contents(__DIR__ . '/../blog/category/functional-gummies/index.html'), 'id="energy-fiber-evidence"'), 'Energy evidence missing');
check(!str_contains(file_get_contents(__DIR__ . '/../media/index.html'), 'The ingredient formula is set.'), 'Media overstates development status');
echo "PASS: AEO evidence, source links, route isolation and development disclosures.\n";
