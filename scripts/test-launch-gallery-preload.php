<?php
require __DIR__ . '/../current-storefront-extension.php';
function check($value, $message) { if (!$value) throw new RuntimeException($message); }
$body = '<body><main id="velq-checkout"><img class="vt-main" src="/__velq_gallery_hero_20261216.webp" width="1254" height="1254" fetchpriority="high"><button id="vqs-add">Buy</button></main></body>';
$old = '<html><head><link data-velq-responsive-preload rel="preload" as="image" href="/obsolete.jpg"><link data-velq-responsive-preload rel="preload" as="image" href="/obsolete.jpg" media="(min-width: 1024px)"><link rel="preload" as="font" href="/keep.woff2"></head>' . $body . '</html>';
$new = velq_launch_gallery_preload($old, 'home.html');
check(!str_contains($new, 'obsolete.jpg'), 'Obsolete hero preload survived');
check(substr_count($new, 'data-velq-launch-gallery-preload') === 1, 'Expected exactly one gallery preload');
check(str_contains($new, 'href="/__velq_gallery_hero_20261216.webp" type="image/webp" fetchpriority="high"'), 'Gallery preload must match displayed image');
check(str_contains($new, '<link rel="preload" as="font" href="/keep.woff2">'), 'Unrelated preload changed');
check(str_ends_with($new, $body . '</html>'), 'Storefront body or checkout changed');
check(velq_launch_gallery_preload($new, 'home.html') === $new, 'Preload filter is not idempotent');
check(velq_launch_gallery_preload($old, 'product.html') === $old, 'Product HTML must remain unchanged');
$missing = str_replace('/__velq_gallery_hero_20261216.webp', '/different.webp', $old);
check(velq_launch_gallery_preload($missing, 'home.html') === $missing, 'Unexpected gallery must remain unchanged');
echo "PASS: launch gallery preload, idempotence, scope, and checkout preservation.\n";
