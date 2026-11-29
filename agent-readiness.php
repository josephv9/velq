<?php
declare(strict_types=1);

/** Explicit text/markdown opt-in. Wildcard-only and q=0 requests keep HTML. */
function velq_agent_prefers_markdown(string $accept): bool
{
    $qualities = [];
    foreach (explode(',', strtolower($accept)) as $item) {
        $parts = array_map('trim', explode(';', $item));
        $type = array_shift($parts);
        if (!in_array($type, ['text/markdown', 'text/html', 'text/*', '*/*'], true)) continue;
        $q = 1.0;
        foreach ($parts as $part) {
            if (preg_match('/^q\s*=\s*(.*)$/D', $part, $m)) {
                $q = preg_match('/^(?:0(?:\.[0-9]{0,3})?|1(?:\.0{0,3})?)$/D', $m[1]) ? (float)$m[1] : 0.0;
                break;
            }
        }
        $qualities[$type] = max($qualities[$type] ?? 0.0, $q);
    }
    $md = $qualities['text/markdown'] ?? 0.0;
    $html = $qualities['text/html'] ?? $qualities['text/*'] ?? $qualities['*/*'] ?? 0.0;
    return $md > 0 && $md >= $html;
}

/** All homepage representations advertise the same public resources. */
function velq_agent_home_headers(array $server): void
{
    $path = parse_url($server['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $method = $server['REQUEST_METHOD'] ?? '';
    if ($path !== '/' || !in_array($method, ['GET', 'HEAD'], true)) return;

    header('Vary: Accept', false);
    header('Link: <https://velqnutrition.com/llms.txt>; rel="describedby"; type="text/plain", <https://velqnutrition.com/ai/home.md>; rel="alternate"; type="text/markdown"', false);

    if (!velq_agent_prefers_markdown((string)($server['HTTP_ACCEPT'] ?? ''))) return;
    $file = __DIR__ . '/ai/home.md';
    if (!is_readable($file)) return; // Preserve HTML when a deployment is incomplete.
    header('Content-Type: text/markdown; charset=utf-8');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    if ($method === 'GET') readfile($file);
    exit;
}

/** Enrich the existing canonical organization node, not unrelated entities. */
function velq_agent_org_data(array $node): array
{
    $types = (array)($node['@type'] ?? []);
    if (($node['@id'] ?? '') === 'https://velqnutrition.com/#organization'
        && in_array('Organization', $types, true)) {
        $node['name'] = 'Velq';
        $node['legalName'] = 'Velq Nutrition LLC';
        $node['description'] = 'Velq Nutrition LLC is developing strawberry protein and prebiotic fiber gummies with caffeine and L-theanine for adults. Prelaunch; final label and pricing pending.';
        $node['email'] = 'support@velqnutrition.com';
        $profiles = array_values(array_filter((array)($node['sameAs'] ?? []), 'is_string'));
        $node['sameAs'] = array_values(array_unique(array_merge($profiles, [
            'https://www.instagram.com/eatvelq/',
            'https://www.tiktok.com/@velqnutrition'
        ])));
        // Owner-approved public business contact details (mailing address, not a storefront).
        $node['telephone'] = '+1 747-324-2077';
        $node['address'] = [
            '@type' => 'PostalAddress',
            'streetAddress' => '10847 Moorpark',
            'addressLocality' => 'North Hollywood',
            'addressRegion' => 'CA',
            'postalCode' => '91602',
            'addressCountry' => 'US'
        ];
    }
    foreach ($node as $key => $value) {
        if (is_array($value)) $node[$key] = velq_agent_org_data($value);
    }
    return $node;
}

/** Same factual content for humans and crawlers; preserve canonical and conversion code. */
function velq_agent_home_response(string $html, string $path): string
{
    if (!in_array($path, ['/', '/index.html'], true) || stripos($html, '<html') === false) return $html;
    $html = preg_replace_callback(
        '~(<script\b[^>]*\btype\s*=\s*["\x27]application/ld\+json["\x27][^>]*>)([\s\S]*?)(</script>)~i',
        static function (array $match): string {
            $data = json_decode($match[2], true);
            if (!is_array($data)) return $match[0];
            $json = json_encode(velq_agent_org_data($data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
            return is_string($json) ? $match[1] . $json . $match[3] : $match[0];
        },
        $html
    ) ?? $html;
    $html = str_replace(
        ['Each individual packet contains 10 strawberry gummies. Follow the serving instructions on the product label.',
         'Each packet includes 80mg caffeine and 200mg L-theanine. Check the product label for serving directions and caffeine warnings.',
         'Velq creates strawberry protein + fiber gummies designed to fit into your everyday routine.'],
        ['The planned packet contains 10 strawberry gummies. Final serving directions will be published on the finished label.',
         'The current development targets are 80 mg caffeine and 200 mg L-theanine per packet. Check the finished label for serving directions and warnings.',
         'Velq is developing strawberry protein and fiber gummies for adults, with caffeine and L-theanine. The finished retail label is pending.'],
        $html
    );
    if (!str_contains($html, 'id="velq-agent-pricing"') && str_contains($html, '</footer>')) {
        $html = str_replace('<div class="black-footer-copyright">', '<p id="velq-agent-pricing" class="black-footer-copyright">Prelaunch: ordering is not open; final retail pricing has not been announced. <a href="/products/strawberry-protein-fiber-gummies#product-questions">Product and pricing details</a>.</p><div class="black-footer-copyright">', $html);
    }
    return $html;
}
