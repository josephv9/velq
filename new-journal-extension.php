<?php
declare(strict_types=1);

/** Discoverability for the first two new Journal articles. */
function velq_new_journal_response(string $html, string $requestPath): string {
    $path = rtrim(preg_replace('~/index\\.html$~', '', $requestPath) ?? $requestPath, '/');
    $articles = [
        '/blog/portable-protein-snacks-glp1-low-appetite' => 'Portable Protein Snacks for Low-Appetite GLP-1 Days',
        '/blog/caffeine-l-theanine-gummies-focus' => 'How Caffeine and L-Theanine Gummies Support Focus',
        '/blog/best-energy-gummies-work-travel' => 'Best Energy Gummies Compared for Work and Travel',
        '/blog/high-fiber-low-sugar-snacks' => 'What to Check in High-Fiber Low-Sugar Snacks',
        '/blog/protein-bar-alternatives' => 'Things to Know About Protein Bar Alternatives',
        '/blog/sugar-free-gummies-vs-no-added-sugar' => 'Sugar-free gummies vs. no added sugar: how to read the label',
        '/blog/high-protein-snacks-to-buy' => 'High-protein snacks to buy: compare six everyday formats',
    ];
    if ($path === '/sitemap.xml') {
        if (!str_contains($html, '</urlset>')) return $html;
        foreach ($articles as $route => $title) {
            $loc = '<loc>https://velqnutrition.com' . $route . '</loc>';
            if (!str_contains($html, $loc)) $html = str_replace('</urlset>', '<url>' . $loc . '</url>' . "\n</urlset>", $html);
        }
        return $html;
    }
    if (stripos($html, '<html') === false || stripos($html, '</main>') === false || str_contains($html, 'id="velq-new-journal-guides"')) return $html;
    $targets = [
        '/blog' => array_keys($articles),
        '/blog/category/protein' => ['/blog/high-protein-snacks-to-buy','/blog/protein-bar-alternatives'],
        '/blog/category/glp-1' => ['/blog/portable-protein-snacks-glp1-low-appetite'],
        '/blog/glp1-protein-snacks-without-shakes' => ['/blog/portable-protein-snacks-glp1-low-appetite'],
        '/blog/what-to-eat-glp1-not-hungry' => ['/blog/portable-protein-snacks-glp1-low-appetite'],
        '/blog/category/fiber' => ['/blog/high-fiber-low-sugar-snacks'],
        '/blog/category/energy' => ['/blog/caffeine-l-theanine-gummies-focus','/blog/best-energy-gummies-work-travel'],
        '/blog/caffeine-l-theanine-vs-caffeine' => ['/blog/caffeine-l-theanine-gummies-focus','/blog/best-energy-gummies-work-travel'],
        '/blog/protein-gummies-vs-protein-bars' => ['/blog/protein-bar-alternatives'],
        '/blog/high-protein-high-fiber-snacks-no-refrigeration' => ['/blog/high-fiber-low-sugar-snacks','/blog/protein-bar-alternatives'],
        '/blog/category/functional-gummies' => ['/blog/sugar-free-gummies-vs-no-added-sugar'],
        '/blog/protein-gummies-for-adults' => ['/blog/high-protein-snacks-to-buy'],
        '/blog/protein-and-fiber-gummies-buying-guide' => ['/blog/sugar-free-gummies-vs-no-added-sugar','/blog/high-protein-snacks-to-buy'],
        '/guides/protein-and-fiber-snacks' => ['/blog/high-protein-snacks-to-buy'],
    ];
    if (!isset($targets[$path])) return $html;
    $links = [];
    foreach ($targets[$path] as $route) {
        if (!str_contains($html, 'href="' . $route . '"')) $links[] = '<a href="' . $route . '">' . htmlspecialchars($articles[$route], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a>';
    }
    if (!$links) return $html;
    $section = '<section class="growth-related" id="velq-new-journal-guides" aria-labelledby="new-journal-guides-heading"><h2 id="new-journal-guides-heading">Explore more label-reading and shopping guides</h2><p>' . implode(' · ', $links) . '</p></section>';
    return preg_replace_callback('~</main>~i', static fn(array $m): string => $section . "\n" . $m[0], $html, 1) ?? $html;
}
