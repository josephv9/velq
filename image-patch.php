<?php
declare(strict_types=1);

require_once __DIR__ . '/research-extension.php';
require_once __DIR__ . '/authority-extension.php';
require_once __DIR__ . '/discovery-extension.php';
require_once __DIR__ . '/conversion-extension.php';
require_once __DIR__ . '/home-cover.php';
require_once __DIR__ . '/bag-wordmark.php';
require_once __DIR__ . '/brand-colors.php';
require_once __DIR__ . '/seo-growth-extension.php';
require_once __DIR__ . '/ranking-opportunities-extension.php';
require_once __DIR__ . '/editorial-content-extension.php';
require_once __DIR__ . '/new-journal-extension.php';
require_once __DIR__ . '/agent-readiness.php';
require_once __DIR__ . '/aeo-evidence-extension.php';
require_once __DIR__ . '/schema-completeness.php';
require_once __DIR__ . '/current-storefront-extension.php';

// Negotiate only the public homepage, never APIs or signup requests.
velq_agent_home_headers($_SERVER);

// Advertise one high-resolution, stable, crawlable site icon on HTML responses.
function velq_favicon_response(string $html): string
{
    if (stripos($html, '<html') === false) return $html;
    return preg_replace_callback('~(<head\b[^>]*>)([\s\S]*?)(</head>)~i', static function (array $head): string {
        $contents = preg_replace('~<link\b(?=[^>]*\brel\s*=\s*["\x27](?:icon|shortcut\s+icon|apple-touch-icon(?:-precomposed)?)["\x27])[^>]*>\s*~i', '', $head[2]) ?? $head[2];
        return $head[1] . rtrim($contents)
            . "\n" . '<link rel="icon" type="image/png" sizes="192x192" href="/favicon-192x192.png">'
            . "\n" . '<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">'
            . "\n" . $head[3];
    }, $html, 1) ?? $html;
}

function velq_release_sitemap_dates(string $xml, string $path): string
{
    if ($path !== '/sitemap.xml' || strpos($xml, '</urlset>') === false) return $xml;
    $updated = array_fill_keys([
        'https://velqnutrition.com/media',
        'https://velqnutrition.com/blog/protein-gummies-with-fiber-comparison',
        'https://velqnutrition.com/blog/caffeine-l-theanine-gummies-focus',
        'https://velqnutrition.com/blog/best-energy-gummies-work-travel',
        'https://velqnutrition.com/blog/high-fiber-low-sugar-snacks',
        'https://velqnutrition.com/blog/protein-bar-alternatives',
        'https://velqnutrition.com/products/strawberry-protein-fiber-gummies',
        'https://velqnutrition.com/blog/category/functional-gummies',
        'https://velqnutrition.com/wholesale/',
    ], '2026-12-05');
    foreach ([
        '/blog/protein-gummies-with-fiber-comparison',
        '/blog/best-fiber-gummies-2026',
        '/blog/category/functional-gummies',
        '/blog/high-protein-high-fiber-snacks-no-refrigeration',
        '/blog/caffeine-gummies-vs-energy-drinks',
        '/blog/fiber-gummies-vs-psyllium-husk',
        '/tools/protein-fiber-calculator',
    ] as $page) {
        $updated['https://velqnutrition.com' . $page] = '2026-12-21';
    }
    return preg_replace_callback('~<url(?:\s[^>]*)?>[\s\S]*?</url>~', static function (array $match) use ($updated): string {
        $entry = $match[0];
        if (!preg_match('~<loc>\s*([^<]+?)\s*</loc>~', $entry, $loc)) return $entry;
        $url = trim($loc[1]);
        if (preg_match('~^https://(?:www\.)?velqnutrition\.com/(?:our-story|about)/?$~i', $url)) return '';
        // The packed homepage sitemap has two existing lastmod values. Keep
        // the newest valid date rather than publishing an invalid duplicate or
        // inventing a modification date; preserve entries with zero or one date.
        if (!isset($updated[$url])) {
            preg_match_all('~<lastmod>\s*([^<]+?)\s*</lastmod>~', $entry, $dates);
            if (count($dates[1] ?? []) <= 1) return $entry;
            $valid = array_filter($dates[1], static function (string $date): bool {
                $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                return $parsed !== false && $parsed->format('Y-m-d') === $date;
            });
            if (!$valid) return $entry;
            $entry = preg_replace('~\s*<lastmod>[^<]*</lastmod>~', '', $entry) ?? $entry;
            return preg_replace('~</loc>~', '</loc><lastmod>' . max($valid) . '</lastmod>', $entry, 1) ?? $entry;
        }
        $entry = preg_replace('~\s*<lastmod>[^<]*</lastmod>~', '', $entry) ?? $entry;
        return preg_replace('~</loc>~', '</loc><lastmod>' . $updated[$url] . '</lastmod>', $entry, 1) ?? $entry;
    }, $xml) ?? $xml;
}

ob_start(static function (string $html): string {
    // The packed analytics-config.js still contains an obsolete GA4 stream ID.
    // Correct only this script response, before the deferred /analytics.js reads
    // the configuration. Keep all other event/pixel settings unchanged.
    $assetPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if ($assetPath === '/analytics-config.js') {
        return str_replace('G-KTHFTZ9XEM', 'G-F93RK1P0H5', $html);
    }
    // MILESTONE3_RESEARCH: include generated sitemap and script responses before
    // the HTML-only image/SEO filter; the waitlist API remains byte-for-byte.
    $html = velq_research_response($html, $assetPath);
    $html = velq_authority_response($html, $assetPath);
    $html = velq_conversion_response($html, $assetPath);
    if ($assetPath === '/sitemap.xml') {

    // Owner-approved white packet across product imagery, responsive sources and metadata.
    $html = preg_replace(
        '~(?:https?://(?:cdn\\.shopify\\.com/s/files/[^"\\s<>]+/files/|(?:www\\.)?velqnutrition\\.com/))?(?:/?assets/)?(?:velq-(?:approved-strawberry-packet-20261020|gummies-packshot-20261015-v2|strawberry-gummies-(?:hero-20261015-v3|product-20261015|target-20261015|10-pack(?:-2026101[45])?|primary)|white-strawberry-product-20261031|strawberry-white-product-20261031|red-white-strawberry-final-hero-oct-2026|strawberry-gummies-pedestal-packshot-oct2026|fruit-snacks-original|neutral-product))(?:-(?:480|800|1200))?\\.(?:jpe?g|webp|png)(?:\\?[^"\\s<>]*)?~i',
        ($assetPath === '/' ? '/assets/velq-white-pack-approved-20261031.jpg' : '/assets/velq-white-pack-strawberry-label-20261031.jpg'),
        $html
    ) ?? $html;
    $html = str_replace('approved red and white 10-pack pouch', 'approved white 10-pack pouch', $html);

    }
    // Sitemap URL fields must remain absolute after the image override above.
    if ($assetPath === '/sitemap.xml') {
        $html = preg_replace('~(<(?:[A-Za-z_][A-Za-z0-9_.-]*:)?loc>)/~', '$1https://velqnutrition.com/', $html) ?? $html;
    }
    if (substr($assetPath, -4) === '.css') $html = velq_brand_red_css($html);
    if (stripos($html, '<html') === false) {
        return velq_release_sitemap_dates(velq_favicon_response(velq_new_journal_response(velq_discovery_response(velq_growth_response($html, $assetPath), $assetPath), $assetPath)), $assetPath);
    }

    // Remove the Compare labels tab from both header navigation variants.
    $html = preg_replace_callback(
        '~<nav\b[^>]*\bclass="(?:desktop-nav|mobile-nav)"[^>]*>.*?</nav>~is',
        static fn(array $nav): string => str_replace(
            '<a href="/tools/nutrition-label-value-calculator">Compare labels</a>',
            '',
            $nav[0]
        ),
        $html
    ) ?? $html;

    // Refresh the homepage stylesheet for visitors with the previous palette cached.
    $html = str_replace('href="/home.css?v=40"', 'href="/home.css?v=light-gray-20261020"', $html);

    $heroImage = '/assets/velq-strawberry-gummies-hero-20261015-v3.jpeg';
    $productImage = '/assets/velq-gummies-packshot-20261015-v2.jpeg';
    $html = str_replace(
        'https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-strawberry-gummies-primary.jpg?v=1791932884',
        $heroImage,
        $html
    );
    $html = str_replace(
        'https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-strawberry-gummies-pedestal-packshot-oct2026.jpg?v=1791939285',
        $productImage,
        $html
    );
    // Approved Velq Journal editorial cover refresh. Keep retired articles untouched.
    $html = strtr($html, [
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/protein-vs-fiber-why-your-body-needs-both-cover-oct2026-v3.jpg?v=1791935150" => "https://velqnutrition.com/assets/journal/velq-journal-protein-vs-fiber-20261020-v6.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/how-much-fiber-do-you-need-every-day-cover-oct2026-v3.jpg?v=1791935155" => "https://velqnutrition.com/assets/journal/velq-journal-fiber-daily-20261020-v4.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/simple-daily-wellness-routine-that-sticks-cover-oct2026-v3.jpg?v=1791935160" => "https://velqnutrition.com/assets/journal/velq-journal-wellness-routine-20261020-v6.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/articles/velq-caffeine-coffee-cover.jpg?v=1791605986" => "https://velqnutrition.com/assets/journal/velq-journal-coffee-20261020-v6.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/articles/velq-protein-daily-cover.jpg?v=1791605989" => "https://velqnutrition.com/assets/journal/velq-journal-protein-needs-20261020-v4.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/articles/velq-caffeine-energy-drinks-cover.jpg?v=1791606001" => "https://velqnutrition.com/assets/journal/velq-journal-energy-drinks-20261020-v6.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/articles/velq-separate-supplements-cover.jpg?v=1791606004" => "https://velqnutrition.com/assets/journal/velq-journal-gummies-vs-supplements-20261020-v4.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/articles/velq-buying-guide-cover.jpg?v=1791606007" => "https://velqnutrition.com/assets/journal/velq-journal-buyer-guide-20261020-v4.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-journal-fiber-gummies-vs-powder-oct2026.jpg?v=1792109205" => "https://velqnutrition.com/assets/journal/velq-journal-fiber-gummies-vs-powder-20261020-v4.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/articles/velq-protein-bars-cover.jpg?v=1791605998" => "https://velqnutrition.com/assets/journal/velq-journal-protein-gummies-vs-bars-20261020-v4.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-journal-fiber-daily-oct2026.jpg?v=1792109193" => "https://velqnutrition.com/assets/journal/velq-journal-fiber-daily-20261020-v4.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-journal-buyer-guide-oct2026.jpg?v=1792109222" => "https://velqnutrition.com/assets/journal/velq-journal-buyer-guide-20261020-v4.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-journal-gummies-vs-supplements-oct2026.jpg?v=1792109244" => "https://velqnutrition.com/assets/journal/velq-journal-gummies-vs-supplements-20261020-v4.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-journal-protein-needs-oct2026.jpg?v=1792109233" => "https://velqnutrition.com/assets/journal/velq-journal-protein-needs-20261020-v4.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-journal-wellness-routine-oct2026.jpg?v=1792109238" => "https://velqnutrition.com/assets/journal/velq-journal-wellness-routine-20261020-v6.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-tired_on_glp1-2026-10.webp?v=1792103374" => "https://velqnutrition.com/assets/journal/velq-journal-glp1-tired-20261020-v5.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-glp1_low_appetite-2026-10.webp?v=1792103442" => "https://velqnutrition.com/assets/journal/velq-journal-glp1-not-hungry-20261020-v5.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-30g_fiber-2026-10.webp?v=1792103452" => "https://velqnutrition.com/assets/journal/velq-journal-fiber-thirty-20261020-v5.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-build_muscle_food_first-2026-10-v2.webp?v=1792103819" => "https://velqnutrition.com/assets/journal/velq-journal-build-muscle-20261020-v5.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-maintain_muscle_glp1-2026-10.webp?v=1792103429" => "https://velqnutrition.com/assets/journal/velq-journal-glp1-keep-muscle-20261020-v5.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-glp1_constipation_fiber-2026-10.webp?v=1792103433" => "https://velqnutrition.com/assets/journal/velq-journal-glp1-constipation-20261020-v5.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-protein_fiber_snacks-2026-10.webp?v=1792103513" => "https://velqnutrition.com/assets/journal/velq-journal-snacks-to-go-20261020-v5.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-portion_sizes_muscle-2026-10.webp?v=1792103448" => "https://velqnutrition.com/assets/journal/velq-journal-portions-muscle-20261020-v5.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-journal-caffeine-vs-energy-drinks-oct2026.jpg?v=1792109254" => "https://velqnutrition.com/assets/journal/velq-journal-energy-drinks-20261020-v6.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-journal-caffeine-vs-coffee-oct2026.jpg?v=1792109249" => "https://velqnutrition.com/assets/journal/velq-journal-coffee-20261020-v6.jpg",
        "https://velqnutrition.com/assets/journal/velq-journal-wellness-routine-20261020-v4.jpg" => "https://velqnutrition.com/assets/journal/velq-journal-wellness-routine-20261020-v6.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-journal-protein-vs-fiber-oct2026.jpg?v=1792109199" => "https://velqnutrition.com/assets/journal/velq-journal-protein-vs-fiber-20261020-v6.jpg",
        "https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-glp1_protein_snacks-2026-10.webp?v=1792103438" => "https://velqnutrition.com/assets/journal/velq-journal-glp1-protein-snacks-20261020-v6.jpg",
    ]);

    // The approved full-width covers are 1536 x 864. Match intrinsic
    // dimensions without cropping or changing any other Journal artwork.
    $approvedCoverPattern = '~https://velqnutrition\.com/assets/journal/velq-journal-[a-z0-9-]+-20261020-v[456]\.jpg~';
    $html = preg_replace_callback(
        '~<img\b[^>]*>~i',
        static function (array $match) use ($approvedCoverPattern): string {
            if (preg_match($approvedCoverPattern, $match[0]) !== 1) return $match[0];
            $tag = preg_replace('~\bwidth="\\d+"~i', 'width="1536"', $match[0]);
            return preg_replace('~\bheight="\\d+"~i', 'height="864"', $tag) ?? $match[0];
        },
        $html
    ) ?? $html;
    // Keep the fiber-powder article's ImageObject dimensions accurate, too.
    $html = preg_replace_callback(
        '~\{[^{}]*"@type"\s*:\s*"ImageObject"[^{}]*\}~',
        static function (array $match) use ($approvedCoverPattern): string {
            if (preg_match($approvedCoverPattern, $match[0]) !== 1) return $match[0];
            $object = preg_replace('~"width"\s*:\s*\\d+~', '"width":1536', $match[0]);
            return preg_replace('~"height"\s*:\s*\\d+~', '"height":864', $object) ?? $match[0];
        },
        $html
    ) ?? $html;

    // Buyer-intent SEO is applied to rendered HTML only, leaving the waitlist API,
    // packed PHP asset maps, consent and conversion logic unmodified.
    $seoPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $seoPath = preg_replace('~/index\\.html$~', '', $seoPath) ?: '/';
    $seoPath = rtrim($seoPath, '/') ?: '/';

    switch ($seoPath) {
        case '/':
            $html = strtr($html, [
                'Protein and Fiber Gummies | Strawberry | Velq'
                    => 'Strawberry Protein &amp; Prebiotic Fiber Gummies | Velq',
                'Meet Velq strawberry protein and prebiotic fiber gummies, currently in development. Explore gummy buying guides and join the launch waitlist for early access.'
                    => 'Velq strawberry protein and prebiotic fiber gummies are in development, with caffeine and L-theanine planned. Compare gummy servings and join the waitlist.',
            ]);
            // Remove the homepage label-comparison promotion and its supporting copy.
            $html = preg_replace(
                '~<section\b[^>]*class="finder-promo section"[^>]*>.*?</section>~is',
                '',
                $html
            ) ?? $html;
            // Put each buying-guide link on its own row, without stray separators.
            $html = preg_replace_callback(
                '~<nav aria-label="Product buying guides">.*?</nav>~is',
                static function (array $nav): string {
                    preg_match_all('~<a\b[^>]*>.*?</a>~is', $nav[0], $links);
                    $rows = '';
                    foreach ($links[0] as $link) {
                        $rows .= '<li>' . $link . '</li>';
                    }
                    return '<nav aria-label="Product buying guides" class="velq-buying-guide-nav">'
                        . '<p>Compare before you choose:</p><ul>' . $rows . '</ul></nav>';
                },
                $html
            ) ?? $html;
            if (!str_contains($html, '/assets/velq-buying-guide-spacing.css')) {
                $html = str_replace('</head>', '<link rel="stylesheet" href="/assets/velq-buying-guide-spacing.css?v=1"></head>', $html);
            }
            break;

        case '/guides':
            $html = strtr($html, [
                'Protein &amp; Fiber Gummy Guides | Velq'
                    => 'Protein &amp; Prebiotic Fiber Gummy Guides | Velq',
                'Explore protein and fiber gummies, nutrition labels, serving sizes and practical everyday snack ideas.'
                    => 'Explore protein and prebiotic fiber gummy buying guides. Compare full servings, protein sources, sugar, caffeine and current label examples.',
                'Explore protein and fiber gummy buying guides and practical routines. Compare <a href="/blog/protein-gummies-with-fiber-comparison">protein gummies with fiber</a> across current brands, or see the'
                    => 'Start with the <a href="/blog/protein-and-fiber-gummies-buying-guide">protein and prebiotic fiber gummy buying checklist</a>, then <a href="/blog/protein-gummies-with-fiber-comparison">compare protein gummies with fiber by complete serving</a> across current brands. Or see the',
            ]);
            break;

        case '/compare':
            $html = strtr($html, [
                'Protein and Fiber Gummy Comparisons | Velq'
                    => 'Protein &amp; Fiber Gummies: Serving Comparisons | Velq',
                'Compare protein and fiber gummies with bars and separate supplements. Explore gummy ingredients, labels and the Velq strawberry gummy launch waitlist.'
                    => 'Compare complete protein and prebiotic fiber gummy servings, protein sources, sugar, caffeine and availability. Meet prelaunch Velq strawberry gummies.',
                '<p><a href="/blog/protein-and-fiber-gummies-buying-guide">Read the protein and fiber gummies buying guide →</a></p>'
                    => '<p><a href="/blog/protein-and-fiber-gummies-buying-guide">Learn how to choose protein and prebiotic fiber gummies →</a> · <a href="/blog/protein-gummies-with-fiber-comparison">Compare protein, fiber and caffeine on published serving labels →</a></p>',
            ]);
            break;

        case '/blog/protein-and-fiber-gummies-buying-guide':
            // Keep the snippet compelling and the examples consistent with the
            // October 20 manufacturer-label comparison. PROTEDY quantities were
            // not reverified, so do not state them as current product facts.
            $html = strtr($html, [
                'Shopping for protein and fiber gummies? Compare serving sizes, protein source, prebiotic fiber, caffeine, sugar and cost before buying.'
                    => 'Protein and fiber gummy buying guide: compare full servings, protein sources, fiber types, sugar, caffeine and price. Explore published labels and Velq launch updates.',
                'while PROTEDY lists 8 g protein and 4 g fiber across eight gummies.'
                    => 'while Kuma\'s checked Berry Fusion pouch label lists 20 g protein and 3.5 g fiber per pouch.',
                'Compare Cutfruit, PROTEDY, Kuma and Velq in our protein-gummy label table'
                    => 'Compare Cutfruit, Kuma and OAKA serving labels alongside the Velq prelaunch target',
            ]);
            break;

        case '/blog/protein-gummies-with-fiber-comparison':
            $html = strtr($html, [
                'Compare protein gummies with fiber from Cutfruit, PROTEDY, Kuma, OAKA and Velq by protein grams, fiber, sugar, serving size, caffeine and availability.'
                    => 'Compare protein gummies with fiber using published protein, prebiotic fiber, sugar and caffeine labels from Cutfruit, PROTEDY, Kuma, OAKA and prelaunch Velq.',
                'Compare protein gummies with fiber from Cutfruit, PROTEDY, Kuma and Velq by protein grams, fiber, sugar, serving size, caffeine and availability.'
                    => 'Compare gummy protein, prebiotic fiber, sugar and caffeine per labeled serving from Cutfruit, PROTEDY, Kuma, OAKA and prelaunch Velq.',
            ]);
            break;
    }


    // MILESTONE2_NAV: link established commercial pages by real buying intent.
    // No new keyword doorway URLs, changes to analytics events, or waitlist logic.
    $buyerPaths = [
        '/compare' => [
            'Explore the right comparison for your goal',
            'A fiber-only gummy, a protein gummy and fiber powder are different buying decisions. Check full-serving labels, ingredients and current availability.',
            [
                ['/blog/fiber-gummies-vs-fiber-powder', 'Fiber powder vs gummies: serving, ingredients and cost'],
                ['/blog/protein-gummies-for-adults', 'Protein gummies for adults: buying checklist'],
                ['/blog/fiber-gummies-for-adults-guide', 'Fiber gummies for adults: label checklist']
            ]
        ],
        '/guides' => [
            'Choose a focused gummy buying guide',
            'Start with the question that matches your needs. Compare actual labels rather than relying on front-of-pack claims.',
            [
                ['/blog/protein-gummies-for-adults', 'Choosing adult protein gummies'],
                ['/blog/fiber-gummies-for-adults-guide', 'Choosing adult fiber gummies'],
                ['/blog/fiber-gummies-vs-fiber-powder', 'Fiber gummies vs fiber powder']
            ]
        ],
        '/blog/best-fiber-gummies-2026' => [
            'Compare fiber-only gummies with alternative formats',
            'This shortlist uses brand-published label facts, not independently tested product outcomes. Fiber type and directions matter.',
            [
                ['/blog/fiber-gummies-vs-psyllium-husk', 'Fiber gummies vs psyllium: ingredient differences'],
                ['/blog/fiber-gummies-vs-fiber-powder', 'Fiber gummies vs fiber powder: cost and serving size'],
                ['/blog/protein-gummies-with-fiber-comparison', 'Protein gummies with fiber: named-brand comparison']
            ]
        ],
        '/blog/protein-gummies-with-fiber-comparison' => [
            'Continue the protein gummy comparison',
            'Read protein source, sugar, fiber, caffeine and serving size together. The same protein grams do not guarantee equivalent nutrition.',
            [
                ['/blog/protein-and-fiber-gummies-buying-guide', 'Protein and prebiotic fiber gummy buying guide'],
                ['/blog/protein-gummies-vs-protein-bars', 'Protein gummies vs protein bars'],
                ['/blog/protein-and-fiber-gummies-vs-separate-supplements', 'Combined gummies vs separate supplements']
            ]
        ],
        '/blog/protein-and-fiber-gummies-buying-guide' => [
            'Turn the checklist into a buying decision',
            'Compare marketed fiber-only products, combined formulas and the option of taking ingredients separately.',
            [
                ['/blog/best-fiber-gummies-2026', '2026 fiber gummy buyer shortlist'],
                ['/blog/protein-gummies-with-fiber-comparison', 'Named protein and fiber gummy brands'],
                ['/blog/protein-and-fiber-gummies-vs-separate-supplements', 'Combined gummies vs separate protein and fiber']
            ]
        ],
        '/blog/protein-gummies-vs-protein-bars' => [
            'Compare actual labels after choosing your format',
            'A gummy is not automatically a meal replacement. Check the complete serving, protein source, calories, fiber, allergens and caffeine.',
            [
                ['/blog/protein-gummies-with-fiber-comparison', 'Current protein gummy labels and servings'],
                ['/blog/protein-and-fiber-gummies-buying-guide', 'Protein and fiber gummy buyer checklist'],
                ['/blog/protein-and-fiber-gummies-vs-separate-supplements', 'Combined gummies vs separate supplements']
            ]
        ],
        '/blog/fiber-gummies-vs-psyllium-husk' => [
            'Compare the fiber ingredient, not just the format',
            'Psyllium has specific fluid directions. Different fibers are not interchangeable even when their labeled gram amounts match.',
            [
                ['/blog/fiber-gummies-vs-fiber-powder', 'Fiber powder vs gummies: label comparison'],
                ['/blog/best-fiber-gummies-2026', 'Best fiber gummies 2026: buyer shortlist'],
                ['/blog/fiber-gummies-for-adults-guide', 'Fiber gummies for adults: ingredients and servings']
            ]
        ],
        '/blog/protein-and-fiber-gummies-vs-separate-supplements' => [
            'Explore finished product labels before choosing',
            'One combined product may be convenient; separate ingredients may offer more control over serving amounts.',
            [
                ['/blog/protein-gummies-with-fiber-comparison', 'Protein gummies with fiber: brand comparison'],
                ['/blog/protein-and-fiber-gummies-buying-guide', 'Gummy buying checklist'],
                ['/tools/nutrition-label-value-calculator', 'Free calculator: price per complete serving']
            ]
        ],
        '/blog/protein-gummies-for-adults' => [
            'Compare protein gummy buying options',
            'Identify protein source, complete serving, allergens and any declared caffeine before choosing.',
            [
                ['/blog/protein-gummies-with-fiber-comparison', 'Protein gummies with fiber: current brand labels'],
                ['/blog/protein-gummies-vs-protein-bars', 'Protein gummies vs bars'],
                ['/blog/protein-and-fiber-gummies-buying-guide', 'Protein and fiber gummy checklist']
            ]
        ],
        '/blog/fiber-gummies-for-adults-guide' => [
            'Choose a fiber buying comparison',
            'Check the named fiber source, grams per serving, sweeteners and product directions.',
            [
                ['/blog/best-fiber-gummies-2026', 'Fiber gummy buyer shortlist'],
                ['/blog/fiber-gummies-vs-psyllium-husk', 'Fiber gummies vs psyllium'],
                ['/blog/fiber-gummies-vs-fiber-powder', 'Fiber gummies vs powder']
            ]
        ]
    ];
    if (isset($buyerPaths[$seoPath]) && !str_contains($html, 'id="velq-m2-related"')) {
        [$buyerHeading, $buyerIntro, $buyerLinks] = $buyerPaths[$seoPath];
        $safeBuyerText = static fn(string $text): string =>
            htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $buyerBlock = '<section id="velq-m2-related" class="velq-m2-related" aria-labelledby="velq-m2-heading">'
            . '<p class="velq-m2-kicker">COMPARE BEFORE YOU CHOOSE</p>'
            . '<h2 id="velq-m2-heading">' . $safeBuyerText($buyerHeading) . '</h2>'
            . '<p>' . $safeBuyerText($buyerIntro) . '</p><ul class="velq-m2-links">';
        foreach ($buyerLinks as [$url, $label]) {
            $buyerBlock .= '<li><a href="' . $safeBuyerText($url) . '">'
                . $safeBuyerText($label) . ' <span aria-hidden="true">→</span></a></li>';
        }
        $buyerBlock .= '</ul><p class="velq-m2-note">'
            . 'Velq gummies are prelaunch; retail labeling, pricing and availability are not yet published. '
            . '<a href="/#waitlist" data-waitlist-cta="commercial-journey">Get free launch updates</a>'
            . ' — this is not a preorder.</p></section>';
        $buyerOutput = preg_replace('~</main>~i', $buyerBlock . '</main>', $html, 1, $buyerCount);
        if ($buyerCount === 1 && is_string($buyerOutput)) {
            $html = $buyerOutput;
            $html = preg_replace('~</head>~i',
                '<link rel="stylesheet" href="/assets/velq-commercial-m2.css"></head>',
                $html, 1) ?? $html;
        }
    }

    // Bust Hostinger CDN's old /app.js cache on the homepage so visitors load
    // the consented popup and confirmed-receipt logic immediately after deploy.
    if ($seoPath === '/') {
        $html = str_replace('src="/app.js"', 'src="/app.js?v=early-access-20261019"', $html);
    }

    // VELQ_GA4_BOOTSTRAP: exactly one GA4 initializer for each HTML response.
    // The packed /analytics-config.js can be deferred by the upstream.
    // Inject a deferred ID override before /analytics.js so config (G-K),
    // bridge (G-F), then tracker run in the correct order.
    if (stripos($html, '/velq-analytics.js') === false
        && stripos($html, 'gtag/js?id=G-F93RK1P0H5') === false
        && stripos($html, "gtag('config', 'G-F93RK1P0H5'") === false) {
        if (strpos($html, 'src="/analytics.js"') !== false) {
            $withGa4 = preg_replace(
                '~(<script\b[^>]*src="/analytics\.js"[^>]*></script>)~i',
                '<script src="/velq-analytics.js" defer></script>' . "\n" . '$1',
                $html,
                1
            );
        } else {
            // Standalone Journal pages still require ordinary GA4 page views.
            $withGa4 = preg_replace(
                '~(<head\b[^>]*>)~i',
                '$1' . "\n" . '<script src="/velq-analytics.js"></script>',
                $html,
                1
            );
        }
        if (is_string($withGa4)) {
            $html = $withGa4;
        }
    }

    // The approved visual assets now have 480/800/1200 px WebP variants.
    // These are HTML-only replacements; schema and social images remain unchanged.
    if ($seoPath === '/' && strpos($html, 'data-velq-responsive-preload') === false) {
        $preload = '<link data-velq-responsive-preload rel="preload" as="image" href="/assets/velq-strawberry-gummies-hero-20261015-v3-800.webp" imagesrcset="/assets/velq-strawberry-gummies-hero-20261015-v3-480.webp 480w, /assets/velq-strawberry-gummies-hero-20261015-v3-800.webp 800w, /assets/velq-strawberry-gummies-hero-20261015-v3-1200.webp 1200w" imagesizes="(max-width: 650px) 90vw, (max-width: 1100px) 48vw, 560px" fetchpriority="high">';
        $html = preg_replace('~</head>~i', $preload . "\n" . '</head>', $html, 1) ?? $html;
    }

    $html = (string) preg_replace_callback(
        '~<img\b[^>]*>~i',
        static function (array $match): string {
            $variants = [
                '/assets/velq-strawberry-gummies-hero-20261015-v3.jpeg'
                    => '/assets/velq-strawberry-gummies-hero-20261015-v3',
                '/assets/velq-gummies-packshot-20261015-v2.jpeg'
                    => '/assets/velq-gummies-packshot-20261015-v2',
            ];
            foreach ($variants as $original => $base) {
                if (strpos($match[0], $original) === false) {
                    continue;
                }
                $tag = preg_replace('~\s+srcset="[^"]*"~i', '', $match[0]);
                $tag = preg_replace('~\s+sizes="[^"]*"~i', '', $tag);
                $tag = str_replace('src="' . $original . '"', 'src="' . $base . '-800.webp"', $tag);
                $responsive = ' srcset="' . $base . '-480.webp 480w, ' . $base . '-800.webp 800w, ' . $base . '-1200.webp 1200w"'
                    . ' sizes="(max-width: 650px) 90vw, (max-width: 1100px) 48vw, 560px"';
                return preg_replace('~\s*(/?>)$~', $responsive . '$1', $tag, 1) ?? $tag;
            }
            return $match[0];
        },
        $html
    );
    // Use the owner-supplied packet photo on the four homepage buying-guide links.
    $packetRoutes = ['/blog/protein-gummies-for-adults', '/blog/fiber-gummies-for-adults-guide', '/blog/caffeine-gummies-vs-coffee-whats-the-difference', '/guides/protein-and-fiber-snacks'];
    $packetPath = preg_replace('~/index\.html$~', '', rtrim($assetPath, '/'));
    if (in_array($packetPath, $packetRoutes, true)) {
        $packetTag = '<img src="/assets/velq-approved-strawberry-packet-20261020.webp" width="1254" height="1254" decoding="async" alt="Velq strawberry protein and fiber gummies: approved red and white 10-pack pouch and individual packet">';
        if (strpos($html, '<img') !== false) {
            $html = preg_replace('~<img\b[^>]*>~i', $packetTag, $html, 1) ?? $html;
        } else {
            $html = preg_replace('~</h1>~i', '</h1><figure>'.$packetTag.'</figure>', $html, 1) ?? $html;
        }
    }
    $html = velq_home_cover($html, $assetPath);

    // Owner-approved white packet across product imagery, responsive sources and metadata.
    $html = preg_replace(
        '~(?:https?://(?:cdn\\.shopify\\.com/s/files/[^"\\s<>]+/files/|(?:www\\.)?velqnutrition\\.com/))?(?:/?assets/)?(?:velq-(?:approved-strawberry-packet-20261020|gummies-packshot-20261015-v2|strawberry-gummies-(?:hero-20261015-v3|product-20261015|target-20261015|10-pack(?:-2026101[45])?|primary)|white-strawberry-product-20261031|strawberry-white-product-20261031|red-white-strawberry-final-hero-oct-2026|strawberry-gummies-pedestal-packshot-oct2026|fruit-snacks-original|neutral-product))(?:-(?:480|800|1200))?\\.(?:jpe?g|webp|png)(?:\\?[^"\\s<>]*)?~i',
        ($assetPath === '/' ? '/assets/velq-white-pack-approved-20261031.jpg' : '/assets/velq-white-pack-strawberry-label-20261031.jpg'),
        $html
    ) ?? $html;
    $html = str_replace('approved red and white 10-pack pouch', 'approved white 10-pack pouch', $html);

    // Apply the existing page transformations first. Social preview metadata is
    // overridden only on the homepage; its layout, CSS and visible images stay intact.
    $html = velq_brand_red_html(velq_bag_wordmark(velq_discovery_response(velq_growth_response($html, $assetPath), $assetPath)));
    if ($assetPath === '/' || $assetPath === '/index.html') {
        $preview = 'https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-link-preview-woman-strawberry-gummies-20261117.jpg?v=1794937877';
        // Remove old homepage social-image tags so crawlers see one canonical image.
        $html = preg_replace(
            '~<meta\\b(?=[^>]*\\b(?:property|name)\\s*=\\s*["\\x27](?:og:image(?::(?:secure_url|width|height|type|alt))?|twitter:(?:card|image(?::alt)?))["\\x27])[^>]*>\\s*~i',
            '',
            $html
        ) ?? $html;
        $social = '<meta property="og:image" content="' . $preview . '">'
            . '<meta property="og:image:secure_url" content="' . $preview . '">'
            . '<meta property="og:image:type" content="image/jpeg">'
            . '<meta property="og:image:width" content="1122">'
            . '<meta property="og:image:height" content="1402">'
            . '<meta property="og:image:alt" content="Smiling woman holding the Velq strawberry protein, fiber and energy gummies packet">'
            . '<meta name="twitter:card" content="summary_large_image">'
            . '<meta name="twitter:image" content="' . $preview . '">'
            . '<meta name="twitter:image:alt" content="Smiling woman holding the Velq strawberry protein, fiber and energy gummies packet">';
        $html = str_replace('</head>', $social . '</head>', $html);
    }
    if (stripos($html, '<html') !== false) {
        if ($assetPath === '/') {
            $html = str_replace('</head>', '<meta name="google-site-verification" content="KRq9XnauMAaQd1DaRWBjyPZW1Prvu2KWSwkl9-seDzk"></head>', $html);
            $html = str_replace('href="/wholesale/">WHOLESALE', 'href="/wholesale/" data-wholesale-cta="footer">STOCK VELQ', $html);
        }
        $html = str_replace('</head>', '<link rel="stylesheet" href="/assets/velq-channel-tracking.css?v=20261102"><script src="/assets/velq-channel-tracking.js?v=20261102" defer></script></head>', $html);
    }
    // Update product photography on inner pages only; preserve every homepage image.
    if (!in_array($assetPath, ['/', '/index.html', '/index.php'], true)) {
        $html = preg_replace(
            '~(?:https?://(?:cdn\.shopify\.com/s/files/[^"\s<>]+/files/|(?:www\.)?velqnutrition\.com/))?(?:/?assets/)?velq-(?:white-pack-(?:approved|strawberry-label)-20261031|approved-strawberry-packet-20261020|gummies-packshot-20261015-v2|strawberry-gummies-(?:hero-20261015-v3|product-20261015|target-20261015|10-pack(?:-2026101[45])?|primary)|white-strawberry-product-20261031|strawberry-white-product-20261031|red-white-strawberry-final-hero-oct-2026|strawberry-gummies-pedestal-packshot-oct2026|fruit-snacks-original|neutral-product)(?:-(?:480|800|1200))?\.(?:jpe?g|webp|png)(?:\?[^"\s<>]*)?~i',
            'https://velqnutrition.com/assets/velq-strawberry-pouches-20261103.webp',
            $html
        ) ?? $html;
    }
    $html = velq_ranking_opportunity_response($html, $assetPath);
    $html = velq_editorial_content_response($html, $assetPath);
    $html = velq_aeo_evidence_response($html, $assetPath);
    $html = velq_agent_home_response(velq_favicon_response(velq_new_journal_response($html, $assetPath)), $assetPath);
    $html = velq_brand_editorial_response($html, $assetPath);
    $html = velq_schema_completeness($html, $assetPath);
    // Remove legacy story links from packed and generated page navigation.
    $html = preg_replace('~<a\b[^>]*\bhref=["\x27](?:https?://(?:www\.)?velqnutrition\.com)?/(?:our-story|about)(?:/index\.html)?/?["\x27][^>]*>\s*(?:Our\s+story|About\s+Velq|Story)\s*</a>~i', '', $html) ?? $html;
    $html = preg_replace('~<a\b[^>]*\bhref=["\x27](?:/)?#story["\x27][^>]*>\s*(?:Our\s+story|Story)\s*</a>~i', '', $html) ?? $html;
    $html = preg_replace('~<a\b[^>]*\bhref=["\x27](?:/)?#story["\x27][^>]*>(.*?)</a>~is', '$1', $html) ?? $html;
    $html = velq_current_storefront_html($html, $assetPath);
    // Keep legacy bundled public HTML contact links and provisional formula wording consistent.
    return str_replace(
        ['support@velqnutrition.com', 'support%40velqnutrition.com', 'Development targets', 'development targets', 'Development target', 'development target'],
        ['hello@velqnutrition.com', 'hello%40velqnutrition.com', 'Provisional formula figures', 'provisional formula figures', 'Provisional formula figure', 'provisional formula figure'],
        $html
    );
});
