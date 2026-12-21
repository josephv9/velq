<?php
declare(strict_types=1);

/** Search-snippet and content-accuracy improvements; no changes to the waitlist API. */
function velq_growth_meta(string $html, string $keyType, string $key, string $value): string
{
    $pattern = '~<meta\b[^>]*\b' . preg_quote($keyType, '~') . '=["\']' . preg_quote($key, '~') . '["\'][^>]*>~i';
    $safe = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return preg_replace_callback($pattern, static function (array $match) use ($safe): string {
        $changed = preg_replace('~\bcontent=(["\']).*?\1~is', 'content="' . $safe . '"', $match[0], 1, $count);
        return $count === 1 && is_string($changed) ? $changed : $match[0];
    }, $html, 1) ?? $html;
}

function velq_growth_snippet(string $html, string $title, string $description): string
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = preg_replace('~<title(?:\s[^>]*)?>.*?</title>~is', '<title>' . $safeTitle . '</title>', $html, 1) ?? $html;
    foreach ([['name', 'description', $description], ['property', 'og:title', $title],
              ['property', 'og:description', $description], ['name', 'twitter:title', $title],
              ['name', 'twitter:description', $description]] as [$type, $key, $value]) {
        $html = velq_growth_meta($html, $type, $key, $value);
    }
    return $html;
}


/** Link existing research and buying pages without changing waitlist behavior. */
function velq_growth_related_links(string $html, string $path): string
{
    $heading = '';
    $intro = '';
    $links = [];
    if ($path === '/products/strawberry-protein-fiber-gummies') {
        $heading = 'Compare before you choose';
        $intro = 'Velq is in development and is not yet available to order. Use these free resources to understand gummy serving labels.';
        $links = [
            ['/blog/protein-gummies-with-fiber-comparison', 'Protein gummies with fiber: label comparison'],
            ['/blog/protein-and-fiber-gummies-buying-guide', 'Protein and fiber gummies buying guide'],
            ['/research/gummy-serving-study-2026', 'Original gummy serving-size research'],
        ];
    } elseif ($path === '/blog/protein-and-fiber-gummies-buying-guide') {
        $heading = 'Explore the Velq product and research';
        $intro = 'The product is prelaunch; the research compares current manufacturer labels, not Velq laboratory results.';
        $links = [
            ['/products/strawberry-protein-fiber-gummies', 'See Velq strawberry protein and fiber gummies'],
            ['/blog/protein-gummies-with-fiber-comparison', 'Compare protein gummy label examples'],
            ['/research/gummy-serving-study-2026', 'Inspect sources and download serving data'],
        ];
    }
    if ($path === '/blog/sugar-free-gummies-vs-no-added-sugar') {
        $heading = 'Compare sugar-free gummies before choosing';
        $intro = 'Check total sugars, sugar alcohols, serving size and other ingredients. Velq is developing an adult gummy snack with caffeine; its final label is pending.';
        $links = [
            ['/products/strawberry-protein-fiber-gummies', 'Explore Velq’s prelaunch strawberry gummy formula'],
            ['/blog/protein-gummies-for-adults', 'Compare protein gummies for adults'],
            ['/blog/protein-and-fiber-gummies-buying-guide', 'Read the protein and fiber gummy buying guide'],
        ];
    } elseif ($path === '/blog/high-protein-snacks-to-buy') {
        $heading = 'Compare portable protein and fiber snack formats';
        $intro = 'Compare full serving sizes and ingredients rather than relying on a single front-of-pack number.';
        $links = [
            ['/guides/protein-and-fiber-snacks', 'Explore high-fiber and protein snack ideas'],
            ['/blog/protein-gummies-vs-protein-bars', 'Compare protein gummies and bars'],
            ['/blog/protein-gummies-for-adults', 'Read the adult protein gummy label guide'],
        ];
    } elseif ($path === '/blog/caffeine-gummies-vs-energy-drinks') {
        $heading = 'Compare energy gummies and other caffeine formats';
        $intro = 'Check caffeine per complete serving and count caffeine from all sources. Velq is in development and not yet available to order.';
        $links = [
            ['/blog/caffeine-gummies-vs-coffee-whats-the-difference', 'Compare caffeine gummies and coffee'],
            ['/blog/caffeine-l-theanine-vs-caffeine', 'Review caffeine and L-theanine evidence'],
            ['/products/strawberry-protein-fiber-gummies', 'Explore the Velq prelaunch formula'],
        ];
    }
    if ($links === [] || str_contains($html, 'id="velq-seo-related"')) return $html;
    $escape = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $items = '';
    foreach ($links as [$href, $label]) {
        $items .= '<li><a href="' . $escape($href) . '">' . $escape($label) . '</a></li>';
    }
    $section = '<section class="velq-seo-related" id="velq-seo-related" aria-labelledby="velq-seo-related-heading">'
        . '<h2 id="velq-seo-related-heading">' . $escape($heading) . '</h2>'
        . '<p>' . $escape($intro) . '</p><ul>' . $items . '</ul></section>';
    $updated = preg_replace('~</main>~i', $section . '</main>', $html, 1, $count);
    if ($count !== 1 || !is_string($updated)) return $html;
    if (!str_contains($updated, '/assets/velq-seo-related.css')) {
        $updated = preg_replace('~</head>~i', '<link rel="stylesheet" href="/assets/velq-seo-related.css?v=20261111"></head>', $updated, 1) ?? $updated;
    }
    return $updated;
}

/** Refresh high-impression pages using the actual query/page matches in GSC. */
function velq_growth_search_opportunities(string $html, string $path): string
{
    if ($path === '/blog/protein-gummies-vs-protein-bars') {
        $html = velq_growth_snippet(
            $html,
            'Protein Gummies vs. Protein Bars: Calories, Protein & Cost',
            'Compare protein gummies and protein bars by calories, protein, fiber, and cost per serving. See which option fits your everyday snack.'
        );
        if (!str_contains($html, 'data-velq-query-answer="protein-bars"')) {
            $heading = 'Protein Gummies vs. Protein Bars: Which Is Better for Everyday Snacking?';
            $answer = <<<'HTML'
<section data-velq-query-answer="protein-bars" class="velq-search-answer" aria-labelledby="velq-protein-bar-answer">
<h2 id="velq-protein-bar-answer">How do protein gummies compare with protein bars for calories?</h2>
<p>Compare one full pouch of gummies with one full bar. In the examples below, the bar has more calories and fiber, while all three servings provide 20–21 g of protein. The numbers vary by product, so check the full serving before choosing a snack.</p>
<div class="article-table-wrap" style="overflow-x:auto">
<table>
<caption>Manufacturer label examples per full serving</caption>
<thead><tr><th scope="col">Product</th><th scope="col">Full serving</th><th scope="col">Calories</th><th scope="col">Protein</th><th scope="col">Fiber</th><th scope="col">Example price per serving</th></tr></thead>
<tbody>
<tr><th scope="row"><a href="https://kumasupps.com/">Kuma Berry Fusion</a> (<a href="https://www.kumasupps.com/images/gallery-facts.jpg">archived label</a>)</th><td>1 pouch (10 gummies, 30 g)</td><td>85</td><td>20 g</td><td>3.5 g</td><td>Check the current pack and purchase terms</td></tr>
<tr><th scope="row"><a href="https://cutfruit.co/">Cutfruit Wild Berry</a></th><td>1 pouch (12 gummies, 60 g)</td><td>140</td><td>20 g</td><td>5 g</td><td>Check current pouch offer</td></tr>
<tr><th scope="row"><a href="https://www.questnutrition.com/collections/protein-bars/products/chocolate-chip-cookie-dough-protein-bar">Quest Chocolate Chip Cookie Dough</a></th><td>1 bar (60 g)</td><td>190</td><td>21 g</td><td>12 g</td><td>$3.12 (4 bars for $12.49)</td></tr>
</tbody>
</table>
</div>
<h3>Why choose protein gummies or bars for everyday snacking?</h3>
<p>Choose a pouch if you prefer smaller chewy pieces you can eat without mixing. Choose a bar if you prefer a single wrapped snack. Compare the amount you actually plan to eat, then check protein source, fiber, allergens and whether the product lists added caffeine.</p>
<h3>How do protein gummies compare with protein bars for value?</h3>
<p>Divide package price by the number of servings, then multiply that result by 10 and divide by grams of protein per serving. At $12.49 for four bars, the Quest example costs about $3.12 per serving and $1.49 per 10 g of labeled protein. Prices exclude taxes and shipping. Use the <a href="/tools/nutrition-label-value-calculator">label-value calculator</a> with current prices, or see the <a href="/research/gummy-serving-study-2026#per-20g-protein">comparison per 20 g of protein</a>.</p>
<p>Shopping for gummies? See the <a href="/blog/protein-gummies-for-adults">adult protein gummy buying guide</a>.</p>
</section>
HTML;
            $html = preg_replace_callback(
                '~(<h1[^>]*>).*?(</h1\s*>)~is',
                static fn(array $match): string => $match[1] . $heading . $match[2] . $answer,
                $html,
                1
            ) ?? $html;
        }
        return $html;
    }

    if ($path === '/blog/fiber-gummies-vs-psyllium-husk') {
        $html = velq_growth_snippet(
            $html,
            'Fiber Gummies vs Psyllium Husk: Fiber Type & Cost | Velq',
            'Compare fiber gummies with psyllium husk by fiber source, grams per serving, preparation directions and cost. Read the label before choosing.'
        );
        if (!str_contains($html, 'data-velq-query-answer="fiber-psyllium"')) {
            $answer = '<section data-velq-query-answer="fiber-psyllium" class="velq-search-answer" aria-labelledby="velq-fiber-psyllium-answer">'
                . '<h2 id="velq-fiber-psyllium-answer">Fiber gummies or psyllium: what should you compare?</h2>'
                . '<p>Start with the named fiber ingredient and the full labeled serving. Psyllium is a specific fiber with product directions that may require mixing with adequate fluid; gummy products can use other fibers and have different directions. Matching grams on two labels does not make the fibers interchangeable.</p>'
                . '<p>For a fair price comparison, divide the package price by the number of complete servings; then compare the fiber grams in one serving. For example, a hypothetical $15 package with 30 servings costs 50 cents per serving. Use the <a href="/tools/nutrition-label-value-calculator">free label-value calculator</a> with real labels and prices. See also <a href="/blog/fiber-gummies-vs-fiber-powder">fiber gummies versus fiber powder</a>, or <a href="/blog/best-fiber-gummies-2026">compare fiber gummy labels</a>. Cost alone does not make two fibers interchangeable.</p>'
                . '</section>';
            $html = preg_replace_callback('~</h1\s*>~i', static fn(array $m): string => $m[0] . $answer, $html, 1) ?? $html;
        }
        return $html;
    }

    if ($path === '/blog/high-protein-high-fiber-snacks-no-refrigeration') {
        $html = velq_growth_snippet(
            $html,
            'High-Protein High-Fiber Snacks That Need No Refrigeration | Velq',
            'Compare portable protein and fiber snacks for work, travel and the gym. Find shelf-stable combinations and learn how to read serving labels.'
        );
        if (!str_contains($html, 'data-velq-query-answer="portable-combination"')) {
            $answer = <<<'HTML'
<section data-velq-query-answer="portable-combination" class="velq-search-answer" aria-labelledby="velq-portable-answer"><h2 id="velq-portable-answer">What protein and fiber snacks can I carry without refrigeration?</h2><p>For an unopened, shelf-stable snack, compare options such as roasted edamame, chickpeas with seeds, a labeled shelf-stable protein bar or a packaged protein-and-fiber gummy. Choose a format that fits your routine, check the complete serving for both nutrients, and follow storage and use instructions on the package. A product that requires refrigeration should not be treated as shelf-stable.</p><p>If you prefer a ready-to-eat gummy, use our <a href="/blog/protein-gummies-with-fiber-comparison">protein and fiber gummy label comparisons</a>. For a broader view of ready-to-buy formats, see <a href="/blog/high-protein-snacks-to-buy">high-protein snacks to buy</a>.</p></section>
HTML;
            $html = preg_replace_callback('~</h1\s*>~i', static fn(array $m): string => $m[0] . $answer, $html, 1) ?? $html;
        }
        return $html;
    }

    if ($path === '/blog/caffeine-gummies-vs-energy-drinks') {
        $html = velq_growth_snippet(
            $html,
            'Caffeine Gummies vs Energy Drinks: Compare Dose and Cost | Velq',
            'Compare caffeine gummies and energy drinks by caffeine per serving, price, sugar, ingredients and portability. See what to check before buying.'
        );
        if (!str_contains($html, 'data-velq-query-answer="energy-value"')) {
            $answer = <<<'HTML'
<section data-velq-query-answer="energy-value" class="velq-search-answer" aria-labelledby="velq-energy-value"><h2 id="velq-energy-value">Are caffeine gummies cheaper than energy drinks?</h2><p>It depends on the current package price, complete labeled servings and caffeine amount. Compare the price per serving first, then check how much caffeine and what other ingredients are listed. For example, a hypothetical $12 pack with six labeled servings costs $2 per serving; a hypothetical $3 single-serving drink costs $3. That comparison is about price, not a recommendation to match or increase caffeine intake.</p><p>Use our <a href="/tools/nutrition-label-value-calculator">label value calculator</a> to compare the exact packages. If you are looking for a gummy with several nutritional ingredients, see the <a href="/blog/category/functional-gummies#protein-fiber-energy-combinations">functional gummy ingredient guide</a>.</p></section>
HTML;
            $html = preg_replace_callback('~</h1\s*>~i', static fn(array $m): string => $m[0] . $answer, $html, 1) ?? $html;
        }
        return $html;
    }

    if ($path === '/tools/protein-fiber-calculator') {
        $html = velq_growth_snippet(
            $html,
            'Free Protein & Fiber Intake Calculator | Velq',
            'Free protein and fiber calculator for adults. Estimate general daily reference ranges, see the calculation method and compare nutrition labels. No signup.'
        );
        if (!str_contains($html, 'data-velq-query-answer="protein-fiber-tools"')) {
            $section = '<section data-velq-query-answer="protein-fiber-tools" aria-labelledby="velq-calculator-next-steps">'
                . '<h2 id="velq-calculator-next-steps">How to use these protein and fiber estimates</h2>'
                . '<p>Use body weight and activity settings for a general protein reference range, and calorie intake for a general fiber estimate. Results are educational estimates, not personal medical targets or a recommendation to take a Velq serving. The calculator does not estimate calorie needs or recommend a diet.</p><p>Compare the nutrients in one complete serving using the <a href="/tools/nutrition-label-value-calculator">cost-per-serving calculator</a> and the <a href="/blog/protein-gummies-with-fiber-comparison">protein and fiber gummy label comparison</a>. Prefer a portable gummy? <a href="/products/strawberry-protein-fiber-gummies">See Velq product details, ingredients and current purchase options</a>. Refer to the finished package label, including caffeine and allergen information.</p>'
                . '</section>';
            $html = preg_replace('~</h1\s*>~i', '$0' . $section, $html, 1) ?? $html;
        }
    }

    return $html;
}

/** Disclose the existing editorial policy without claiming medical review. */
function velq_growth_editorial_link(string $html, string $path): string
{
    if (!preg_match('~^/blog/(?:what-to-eat-glp1-not-hungry|glp1-protein-snacks-without-shakes|glp1-constipation-fiber|maintain-muscle-glp1-low-appetite|tired-on-glp1-food-fluids-causes)$~', $path)) return $html;
    if (str_contains($html, 'href="/blog/editorial-policy"') || str_contains($html, 'id="velq-editorial-standards"')) return $html;
    $note = '<aside id="velq-editorial-standards" aria-label="Editorial standards"><p><strong>How this article was prepared:</strong> '
        . 'Read our <a href="/blog/editorial-policy">editorial policy and clinical review status</a>. '
        . 'This content is educational and does not replace advice from your clinician or registered dietitian.</p></aside>';
    return preg_replace('~</main>~i', $note . '</main>', $html, 1) ?? $html;
}

/** Deliver source-sized WebP assets to narrow screens without changing hero art or waitlist code. */
function velq_growth_responsive_home_media(string $html): string
{
    $hero = '/assets/velq-cover-cyan-stems-20261104';
    $gym = '/assets/velq-gym-small-packet-20261104';
    $heroSet = $hero . '-480.webp 480w, ' . $hero . '-800.webp 800w, ' . $hero . '.webp 1122w';
    $gymSet = $gym . '-480.webp 480w, ' . $gym . '-800.webp 800w, '
        . $gym . '-1200.webp 1200w, ' . $gym . '.webp 1536w';
    $heroSizes = '(max-width: 700px) 100vw, (max-width: 1200px) 50vw, 560px';
    $gymSizes = '(max-width: 700px) 90vw, 360px';
    $html = preg_replace_callback('~<img\\b[^>]*>~i', static function (array $m) use ($hero, $gym, $heroSet, $gymSet, $heroSizes, $gymSizes): string {
        $tag = $m[0];
        if (preg_match('~\\ssrcset\\s*=~i', $tag)) return $tag;
        if (str_contains($tag, 'src="' . $hero . '.webp"') && str_contains($tag, 'approved-cover-art')) {
            return preg_replace('~\\s*(/?>)$~', ' srcset="' . $heroSet . '" sizes="' . $heroSizes . '"$1', $tag, 1) ?? $tag;
        }
        if (str_contains($tag, 'src="' . $gym . '.webp"')) {
            return preg_replace('~\\s*(/?>)$~', ' srcset="' . $gymSet . '" sizes="' . $gymSizes . '"$1', $tag, 1) ?? $tag;
        }
        return $tag;
    }, $html) ?? $html;

    if (!str_contains($html, 'src="' . $hero . '.webp"')) return $html;
    $preload = '<link data-velq-responsive-preload rel="preload" as="image" href="' . $hero . '-800.webp"'
        . ' imagesrcset="' . $heroSet . '" imagesizes="' . $heroSizes . '" fetchpriority="high">';
    if (preg_match('~<link\\b[^>]*data-velq-responsive-preload[^>]*>~i', $html)) {
        return preg_replace('~<link\\b[^>]*data-velq-responsive-preload[^>]*>~i', $preload, $html, 1) ?? $html;
    }
    return preg_replace('~</head>~i', $preload . '</head>', $html, 1) ?? $html;
}

function velq_growth_response(string $html, string $requestPath): string
{
    $path = preg_replace('~/index\.html$~', '', $requestPath) ?? $requestPath;
    $path = rtrim($path, '/') ?: '/';
    if ($path === '/sitemap.xml') {
        // The four consumer guides were substantively edited on November 16.
        foreach ([
            '/blog/protein-gummies-for-adults',
            '/blog/fiber-gummies-for-adults-guide',
            '/blog/caffeine-gummies-vs-coffee-whats-the-difference',
            '/blog/caffeine-l-theanine-vs-caffeine'
        ] as $consumerPage) {
            $url = 'https://velqnutrition.com' . $consumerPage;
            $pattern = '~(<url>\s*<loc>' . preg_quote($url, '~') . '</loc>\s*)(?:<lastmod>[^<]*</lastmod>)?~';
            $html = preg_replace_callback($pattern, static fn(array $m): string => $m[1] . '<lastmod>2026-11-16</lastmod>', $html, 1) ?? $html;
        }

        // Report substantive page edits with accurate modification dates.
        foreach (['/', '/products/strawberry-protein-fiber-gummies', '/blog/protein-and-fiber-gummies-buying-guide', '/blog/best-fiber-gummies-2026', '/blog/what-to-eat-glp1-not-hungry', '/blog/glp1-protein-snacks-without-shakes', '/blog/glp1-constipation-fiber', '/blog/maintain-muscle-glp1-low-appetite', '/blog/tired-on-glp1-food-fluids-causes'] as $page) {
            $url = 'https://velqnutrition.com' . $page;
            $pattern = '~(<url>\s*<loc>' . preg_quote($url, '~') . '</loc>\s*)(?:<lastmod>[^<]*</lastmod>)?~';
            $html = preg_replace_callback($pattern, static fn(array $m): string => $m[1] . '<lastmod>2026-11-11</lastmod>', $html, 1) ?? $html;
        }
        // Surface the canonical wholesale inquiry page in the generated sitemap.
        $wholesaleUrl = 'https://velqnutrition.com/wholesale/';
        if (str_contains($html, '</urlset>') && !str_contains($html, '<loc>' . $wholesaleUrl . '</loc>')) {
            $html = str_replace('</urlset>', '<url><loc>' . $wholesaleUrl . '</loc><lastmod>2026-11-17</lastmod></url>' . "\n" . '</urlset>', $html);
        }
        // Keep the wholesale last-modified date accurate when earlier filters generated the URL.
        $wholesalePattern = '~(<url>\\s*<loc>' . preg_quote($wholesaleUrl, '~') . '</loc>\\s*)(?:<lastmod>[^<]*</lastmod>)?~';
        $html = preg_replace_callback($wholesalePattern, static fn(array $m): string => $m[1] . '<lastmod>2026-11-17</lastmod>', $html, 1) ?? $html;
        // Only these pages are substantively updated in the November 14 release.
        foreach (['/', '/compare', '/blog/protein-and-fiber-gummies-buying-guide'] as $updatedPage) {
            $loc = 'https://velqnutrition.com' . $updatedPage;
            $pattern = '~(<url>\\s*<loc>' . preg_quote($loc, '~') . '</loc>\\s*)(?:<lastmod>[^<]*</lastmod>)?~';
            $html = preg_replace_callback($pattern, static fn(array $m): string => $m[1] . '<lastmod>2026-11-14</lastmod>', $html, 1) ?? $html;
        }
        return $html;
    }
    if (stripos($html, '<html') === false) return $html;
    $html = preg_replace('~(src="/analytics\.js)(?:\?[^"]*)?"~', '$1?v=product-journey-20261209"', $html, 1) ?? $html;

    if (in_array($path, ['/blog/category/protein', '/blog/category/fitness'], true)
        && !str_contains($html, 'aria-label="Protein gummy buying resources"')) {
        $resources = '<nav aria-label="Protein gummy buying resources"><ul>'
            . '<li><a href="/blog/protein-gummies-vs-protein-bars">Compare protein gummies and bars by calories and cost</a></li>'
            . '<li><a href="/blog/protein-gummies-for-adults">Read the high-protein gummy buying guide for adults</a></li>'
            . ($path === '/blog/category/fitness' ? '<li><a href="/wholesale/">Request wholesale information for your gym or studio</a></li>' : '')
            . '</ul></nav>';
        $html = preg_replace_callback('~</main\s*>~i', static fn(array $m): string => $resources . $m[0], $html, 1) ?? $html;
    }

    $barsGuide = '/blog/protein-gummies-vs-protein-bars';
    $study = '/research/gummy-serving-study-2026';
    if (in_array($path, ['/compare', $study, '/blog/high-protein-high-fiber-snacks-no-refrigeration'], true)
        && !str_contains($html, 'href="' . $barsGuide . '"')) {
        $link = '<p><a href="' . $barsGuide . '">Compare protein gummies and bars for calories, fiber and value</a>.</p>';
        $html = preg_replace_callback('~</main\s*>~i', static fn(array $m): string => $link . $m[0], $html, 1) ?? $html;
    }
    if ($path === $study && !str_contains($html, 'id="per-20g-protein"')) {
        $normalized = <<<'HTML'
<section class="research-section" id="per-20g-protein">
<h2>Protein gummies vs. bars per 20 g of protein</h2>
<p>Among these three examples, manufacturer-published values work out to about 85–181 calories per 20 g of protein. Normalizing to the same amount of protein makes the comparison easier across different serving sizes.</p>
<figure id="protein-calorie-chart">
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 280" width="640" height="280" style="display:block;width:100%;height:auto" role="img" aria-labelledby="protein-calorie-title protein-calorie-desc">
<title id="protein-calorie-title">Calories per 20 g protein across three snack labels</title>
<desc id="protein-calorie-desc">Kuma Berry Fusion gummies, 85 calories. Cutfruit Wild Berry gummies, 140 calories. Quest Chocolate Chip Cookie Dough bar, 181 calories.</desc>
<rect width="640" height="280" fill="#fff8f1"/>
<g font-family="system-ui,sans-serif" fill="#262022">
<text x="22" y="36" font-size="24" font-weight="700">Calories per 20 g protein</text>
<text x="22" y="61" font-size="14">Three manufacturer label examples · rounded to whole calories</text>
<text x="22" y="102" font-size="17">Kuma Berry Fusion · 1 pouch</text>
<text x="22" y="158" font-size="17">Cutfruit Wild Berry · 1 pouch</text>
<text x="22" y="214" font-size="17">Quest Chocolate Chip Cookie Dough · 1 bar</text>
<text x="280" y="126" font-size="16" font-weight="700">85</text>
<text x="445" y="182" font-size="16" font-weight="700">140</text>
<text x="568" y="238" font-size="16" font-weight="700">181</text>
<text x="22" y="267" font-size="14">Velq Nutrition · Sources and calculation below</text>
</g>
<g fill="#b51d36"><rect x="22" y="112" width="255" height="16"/><rect x="22" y="168" width="420" height="16"/><rect x="22" y="224" width="543" height="16"/></g>
</svg>
<p><a href="/assets/velq-calories-per-20g-protein.svg" download>Download the chart</a></p>
<figcaption>Source: Velq Nutrition, <a href="https://velqnutrition.com/research/gummy-serving-study-2026#per-20g-protein">Protein &amp; Fiber Gummies: 2026 Serving-Size Study, matched-protein comparison</a> (December 9, 2026). Bars start at zero. Multiply labeled calories by 20 and divide by labeled grams of protein per serving. The table below links to the manufacturer sources.</figcaption>
</figure>
<div class="article-table-wrap">
<table>
<caption>Three label examples, shown by full serving and normalized to 20 g of protein</caption>
<thead><tr><th scope="col">Product and source</th><th scope="col">Full serving</th><th scope="col">Protein per serving</th><th scope="col">Calories per serving</th><th scope="col">Calories per 20 g protein</th><th scope="col">Example cost per 20 g protein</th></tr></thead>
<tbody>
<tr><th scope="row"><a href="https://www.kumasupps.com/images/gallery-facts.jpg">Kuma Berry Fusion, archived label version</a></th><td>1 pouch</td><td>20 g</td><td>85</td><td>85</td><td>—</td></tr>
<tr><th scope="row"><a href="https://cutfruit.co/">Cutfruit Wild Berry</a></th><td>1 pouch</td><td>20 g</td><td>140</td><td>140</td><td>—</td></tr>
<tr><th scope="row"><a href="https://www.questnutrition.com/collections/protein-bars/products/chocolate-chip-cookie-dough-protein-bar">Quest Chocolate Chip Cookie Dough</a></th><td>1 bar</td><td>21 g</td><td>190</td><td>181</td><td>$2.97</td></tr>
</tbody>
</table>
</div>
<p>Multiply calories or price per full serving by 20 ÷ grams of protein per serving. The Quest example uses the manufacturer's $12.49 four-bar listing observed December 9, 2026, before taxes or shipping. Dashes indicate that a comparable price was omitted. The gummy rows use the dated study labels above. This companion comparison leaves the original seven-product dataset intact.</p>
<p>Use the <a href="/tools/nutrition-label-value-calculator">label-value calculator</a> to plug in current package prices and servings.</p>
</section>
HTML;
        $html = str_replace('<section class="research-section" id="cite">', $normalized . '<section class="research-section" id="cite">', $html);
    }

    // Refresh retired MyPlate links only on the six audited editorial routes.
    // Keep historic citations historic and link current guidance separately.
    if (in_array($path, [
        '/guides/protein-and-fiber-snacks-without-refrigeration',
        '/guides/protein-and-fiber-snacks-for-work',
        '/guides/protein-and-fiber-snacks-for-travel',
        '/guides/plant-based-protein-and-fiber-snacks',
        '/blog/high-protein-high-fiber-snacks-no-refrigeration',
        '/blog/build-muscle-without-protein-shakes'
    ], true)) {
        $archive = 'https://odphp.health.gov/our-work/nutrition-physical-activity/dietary-guidelines/previous-dietary-guidelines/2020';
        $html = str_replace([
            'https://www.myplate.gov/web/web/eat-healthy/protein-foods',
            'https://www.myplate.gov/web/eat-healthy/dairy',
            'https://www.myplate.gov/eat-healthy/protein-foods'
        ], $archive, $html);
        $html = str_replace(
            'https://www.myplate.gov/sites/default/files/2024-06/TipSheet-12-Healthy-Snacking-With-MyPlate.pdf',
            'https://myplate-prod.azureedge.us/sites/default/files/2024-06/TipSheet-12-Healthy-Snacking-With-MyPlate.pdf',
            $html
        );
        $html = str_replace('USDA MyPlate encourages combining food groups', 'The earlier USDA MyPlate guidance encouraged combining food groups', $html);
        if (!str_contains($html, 'data-velq-current-guidance')) {
            $note = '<aside data-velq-current-guidance><p>Some references on this page are historical MyPlate materials. For current federal guidance, see <a href="https://odphp.health.gov/our-work/nutrition-physical-activity/dietary-guidelines/current-dietary-guidelines">Dietary Guidelines for Americans, 2025–2030</a>.</p></aside>';
            $html = preg_replace_callback('~</main>~i', static fn(array $m): string => $note . $m[0], $html, 1) ?? $html;
        }
    }
    // Link directly to canonical destinations, preserving existing anchors and query parameters.
    if (in_array($path, ['/terms', '/shipping', '/refund', '/privacy'], true)) {
        $html = str_replace('href="/guides/"', 'href="/guides"', $html);
    }
    if (in_array($path, ['/blog/protein-gummies-for-adults', '/blog/fiber-gummies-for-adults-guide'], true)) {
        $html = str_replace(['href="/privacy"', 'href="/contact"'], ['href="/privacy/"', 'href="/contact/"'], $html);
    }
    if ($path === '/blog') $html = str_replace('href="/tools/protein-fiber-calculator/"', 'href="/tools/protein-fiber-calculator"', $html);

    $html = velq_growth_related_links($html, $path);
    $html = velq_growth_editorial_link($html, $path);
    $html = velq_growth_search_opportunities($html, $path);
    // Existing consumer search pages: answer-first copy and metadata.
    if (in_array($path, [
        '/blog/protein-gummies-for-adults',
        '/blog/fiber-gummies-for-adults-guide',
        '/blog/caffeine-gummies-vs-coffee-whats-the-difference',
        '/blog/caffeine-l-theanine-vs-caffeine'
    ], true)) return velq_growth_consumer_page($html, $path);


    // Keep the existing gummy guide canonical while linking to the product and wholesale pages.
    if ($path === '/guides' && !str_contains($html, 'href="/products/strawberry-protein-fiber-gummies"')) {
        $links = '<p class="velq-guide-product-links">Learn about <a href="/products/strawberry-protein-fiber-gummies">Velq strawberry protein + fiber gummies</a>, or <a href="/wholesale/">request wholesale information for your gym, studio or shop</a>.</p>';
        if (str_contains($html, '</aside>')) {
            $html = preg_replace('~</aside>~i', $links . '</aside>', $html, 1) ?? $html;
        }
        return $html;
    }
    if ($path === '/') {
        $html = str_replace('Strawberry Protein + Fiber &amp; Energy Gummies', 'Strawberry Protein Gummies with Fiber &amp; Caffeine', $html);
        // Avoid promising shipping for a product not yet available for ordering.
        $html = str_replace('FREE SHIPPING ON ORDERS OVER $50', 'VELQ GUMMIES COMING SOON', $html);
        $html = str_replace('aria-label="Free shipping on orders over $50"', 'aria-label="Velq gummies coming soon"', $html);
        $html = velq_growth_responsive_home_media($html);
        if (!str_contains($html, 'rel="preconnect" href="https://cdn.shopify.com"')) {
            $html = preg_replace('~</head>~i', '<link rel="preconnect" href="https://cdn.shopify.com" crossorigin></head>', $html, 1) ?? $html;
        }
        return velq_growth_snippet(
            $html,
            'Protein Gummies with Fiber & Caffeine | Velq',
            'Meet Velq strawberry protein gummies with prebiotic fiber, caffeine and L-theanine. Explore the formula and join the free prelaunch waitlist.'
        );
    }

    if ($path === '/products/strawberry-protein-fiber-gummies') {
        return velq_growth_snippet(
            $html,
            'Protein Gummies with Fiber & Caffeine (Prelaunch) | Velq',
            'Explore Velq strawberry protein gummies with prebiotic fiber, caffeine and L-theanine. See the 10-gummy packet format and join the free launch waitlist.'
        );
    }

    if ($path === '/compare') {
        // Normalize the current ten-gummy format only where the legacy
        // comparison hub describes Velq; competitor labels are unaffected.
        $html = str_replace(
            ['Velq’s planned six-gummy packet', "Velq's planned six-gummy packet"],
            ['Velq’s planned 10-gummy packet', "Velq's planned 10-gummy packet"],
            $html
        );
        $html = str_replace(
            'across Cutfruit, PROTEDY, Kuma, OAKA and Velq',
            'across Cutfruit, Kuma, OAKA and prelaunch Velq',
            $html
        );
        return preg_replace_callback(
            '~(<h2>Meet strawberry protein \+ fiber gummies\.</h2>\s*<p>.*?</p>)~s',
            static fn(array $match): string => $match[1]
                . '<p><a href="/products/strawberry-protein-fiber-gummies">See Velq strawberry gummy product details</a></p>',
            $html,
            1
        ) ?? $html;
    }
    if ($path === '/blog/protein-and-fiber-gummies-buying-guide') {
        // The newer October 20 label review could not reverify PROTEDY; do not present outdated figures as current.
        $html = str_replace(
            'while PROTEDY lists 8 g protein and 4 g fiber across eight gummies',
            'while Kuma’s published Berry Fusion label lists 20 g protein and 3.5 g dietary fiber across ten gummies',
            $html
        );
        $html = str_replace("Velq's prelaunch target is 20 g protein plus 10 g prebiotic fiber in six gummies", "Velq's prelaunch target is 20 g protein plus 10 g prebiotic fiber in 10 gummies", $html);
        $html = str_replace(
            'Grab six strawberry gummy bears and enjoy a little more from your day.',
            'Open your 10-gummy packet and enjoy a little more from your day.',
            $html
        );
        $html = str_replace('Compare Cutfruit, PROTEDY, Kuma and Velq', 'Compare Cutfruit, Kuma, OAKA and prelaunch Velq', $html);
        $html = str_replace('Updated October 14, 2026', 'Updated October 26, 2026', $html);
        $html = str_replace('Get early access to Velq ↗', 'Get the Velq launch details ↗', $html);
        return velq_growth_snippet(
            $html,
            'Protein & Fiber Gummies: 2026 Buying Guide | Velq',
            'How to compare protein and fiber gummies by complete serving, protein source, sugar, caffeine and cost. See the checklist and Velq’s free launch waitlist.'
        );
    }
    if ($path === '/blog/best-fiber-gummies-2026') {
        // Add buyer criteria to the actual packed Journal route, not just its
        // legacy standalone HTML copy. Keep the original dated comparison data.
        if (!str_contains($html, 'id="velq-fiber-criteria"')) {
            $criteria = <<<'HTML'
<section id="velq-fiber-criteria" class="velq-search-answer"><h2>How to choose fiber gummies for adults</h2><p>Compare the named fiber ingredient, grams per complete serving, ingredient list, current price and directions. Check total sugar and added sugar separately. If you also want protein, compare both nutrients and look for other ingredients, including caffeine. Different fiber sources are not interchangeable.</p><p>See our <a href="/blog/fiber-gummies-vs-psyllium-husk">comparison of gummies and psyllium</a> and <a href="/blog/protein-gummies-with-fiber-comparison">protein and fiber gummy label comparison</a>.</p></section>
HTML;
            $html = preg_replace_callback('~</h1\s*>~i', static fn(array $m): string => $m[0] . $criteria, $html, 1) ?? $html;
        }
        // The published Journal uses a compressed PHP content bundle. Normalize
        // Velq's packet size in that rendered version, not competitor servings.
        $html = str_replace('20 g protein / 6-gummy packet', '20 g protein / 10-gummy packet', $html);
        $html = str_replace('It also describes 6 gummies per packet', 'It also describes 10 gummies per packet', $html);
        $html = preg_replace_callback(
            '~<tr\\b[^>]*>\\s*<td\\b[^>]*>\\s*Velq \\(prelaunch\\)\\s*</td>[\\s\\S]*?</tr>~i',
            static fn(array $m): string => str_replace('6 per packet', '10 per packet', $m[0]),
            $html,
            1
        ) ?? $html;
    }

    return velq_growth_ctr_pages($html, $path);
}


/**
 * Answer-first buying information for the four existing consumer pages.
 * Unlike FAQ rich-result markup, these are visible answers with clear source/
 * commercial disclosures. Don't alter the signup form or make clinical claims.
 */
function velq_growth_consumer_page(string $html, string $path): string
{
    $pages = [
        '/blog/protein-gummies-for-adults' => [
            'title' => 'High-Protein Gummies for Adults: What to Compare | Velq',
            'description' => 'How to compare protein gummies for adults by protein per full serving, source, sugar, caffeine and cost. Learn about Velq’s prelaunch protein + fiber gummies.',
            'question' => 'Are protein gummies a good source of protein?',
            'answer' => 'Start with protein grams and protein source per labeled serving. Then compare calories, fiber, sugar, allergens and added caffeine. Divide the pack price by the number of servings to compare costs. If you want a caffeine-free snack, check the ingredient list and the label for added caffeine.',
            'detail' => 'Velq’s development concept contains 10 strawberry gummies per packet with a proposed 20 g protein and 10 g prebiotic fiber. It also includes caffeine. The final product label and availability are not confirmed.',
            'related' => [
                ['/blog/protein-gummies-with-fiber-comparison', 'Compare protein gummies with fiber using manufacturer labels'],
                ['/blog/protein-and-fiber-gummies-buying-guide', 'Read the complete protein + fiber buying guide'],
                ['/blog/protein-gummies-vs-protein-bars', 'Compare gummies and bars by calories and cost'],
                ['/products/strawberry-protein-fiber-gummies#waitlist', 'Get launch updates for Velq strawberry gummies']
            ]
        ],
        '/blog/fiber-gummies-for-adults-guide' => [
            'title' => 'Prebiotic Fiber Gummies for Adults: Label Guide | Velq',
            'description' => 'What to look for in prebiotic fiber gummies: fiber types, full-serving grams, sugar, gradual intake and cost. Compare fiber gummy labels and Velq’s prelaunch format.',
            'question' => 'What should you look for in prebiotic fiber gummies?',
            'answer' => 'Check the named fiber ingredient, grams of dietary fiber per full serving, number of gummies, other ingredients and serving directions. Different fibers can behave differently, and “prebiotic” alone does not tell you the dose. Increase fiber gradually and follow product directions.',
            'detail' => 'Velq is developing a strawberry gummy packet with a proposed 10 g prebiotic fiber, 20 g protein and caffeine. It is not a caffeine-free fiber supplement, and its final label is not yet published.',
            'related' => [
                ['/blog/fiber-gummies-vs-psyllium-husk', 'Compare fiber gummies and psyllium'],
                ['/research/gummy-serving-study-2026', 'See the source-based fiber and protein gummy study'],
                ['/blog/protein-gummies-for-adults', 'Compare protein gummy serving sizes']
            ]
        ],
        '/blog/caffeine-gummies-vs-coffee-whats-the-difference' => [
            'title' => 'Caffeine Gummies vs Coffee: Dosage & Safety | Velq',
            'description' => 'Are caffeine gummies stronger than coffee? Compare caffeine milligrams per serving, timing, other ingredients and total daily caffeine before choosing a format.',
            'question' => 'Are caffeine gummies stronger than coffee?',
            'answer' => 'Not inherently. The relevant comparison is milligrams of caffeine in the complete gummy serving versus your actual coffee, which varies by size and preparation. Count caffeine from all sources and consider sleep, sensitivity, medications and age.',
            'detail' => 'Velq’s prelaunch gummy concept lists 80 mg caffeine plus 200 mg L-theanine per 10-gummy packet, alongside protein and fiber. No product-specific energy or focus outcome has been clinically established.',
            'related' => [
                ['/blog/caffeine-l-theanine-vs-caffeine', 'What research says about caffeine and L-theanine'],
                ['/blog/caffeine-gummies-vs-energy-drinks', 'Compare caffeine gummies and energy drinks'],
                ['/products/strawberry-protein-fiber-gummies', 'Review Velq’s prelaunch formula']
            ]
        ],
        '/blog/caffeine-l-theanine-vs-caffeine' => [
            'title' => 'Caffeine + L-Theanine vs Caffeine Alone: Evidence | Velq',
            'description' => 'Review the evidence for caffeine with L-theanine versus caffeine alone, limitations of attention studies, dose comparisons and caffeine safety considerations.',
            'question' => 'Does L-theanine make caffeine jitter-free?',
            'answer' => 'No benefit is guaranteed. Some small human trials found differences on specific attention tasks when caffeine and L-theanine were combined, but their results do not prove that any retail gummy prevents jitters or produces calm focus. Caffeine exposure and individual sensitivity still matter.',
            'detail' => 'Velq’s development formula includes 80 mg caffeine and 200 mg L-theanine per proposed 10-gummy packet. The published studies discussed below did not test Velq; its finished retail label remains pending.',
            'related' => [
                ['/blog/caffeine-gummies-vs-coffee-whats-the-difference', 'Compare caffeine gummies and coffee'],
                ['/blog/protein-gummies-for-adults', 'Understand protein gummy labels'],
                ['/products/strawberry-protein-fiber-gummies', 'Explore the prelaunch Velq product']
            ]
        ]
    ];
    if (!isset($pages[$path]) || str_contains($html, 'data-velq-consumer-summary')) return $html;
    $p = $pages[$path];
    $html = velq_growth_snippet($html, $p['title'], $p['description']);
    $section = '<section data-velq-consumer-summary class="velq-consumer-quick" aria-labelledby="velq-consumer-question">'
        . '<p class="velq-consumer-eyebrow">Quick answer · Buyer checklist</p>'
        . '<h2 id="velq-consumer-question">' . htmlspecialchars($p['question'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h2>'
        . '<p>' . htmlspecialchars($p['answer'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>'
        . '<p class="velq-consumer-disclosure">' . htmlspecialchars($p['detail'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' Figures are development-stage specifications, not a verified final retail label.</p>'
        . '<p class="velq-consumer-links"><strong>Compare and check:</strong> ';
    $items = [];
    foreach ($p['related'] as [$url, $label]) {
        $items[] = '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a>';
    }
    $section .= implode(' · ', $items) . '</p></section>';
    $updated = preg_replace_callback('~</h1\s*>~i', static fn(array $m): string => $m[0] . $section, $html, 1, $count);
    if (!is_string($updated) || $count !== 1) return $html;
    $html = $updated;
    if (!str_contains($html, '/assets/velq-consumer-search.css')) {
        $html = preg_replace('~</head>~i', '<link rel="stylesheet" href="/assets/velq-consumer-search.css"></head>', $html, 1) ?? $html;
    }
    return $html;
}

/** Apply metadata and related resources to the rendered comparison and research pages. */
function velq_growth_ctr_pages(string $html, string $path): string
{
    $pages = [
        '/blog/best-fiber-gummies-2026' => [
            'Best Fiber Gummies for Adults: Compare 5 Options (2026) | Velq',
            'Compare five fiber gummy options by fiber per serving, ingredients and cost. Read serving labels, compare sugar and see Velq\'s current product details.',
            'related-fiber-resources',
            '<section id="related-fiber-resources"><h2>More ways to compare fiber gummies</h2><p>Read the <a href="/blog/fiber-gummies-for-adults-guide">adult fiber gummy label guide</a> to understand fiber types and serving sizes, or see our <a href="/research/gummy-serving-study-2026">dated gummy label research</a> for the underlying serving-size methodology and downloadable data.</p></section>',
        ],
        '/blog/protein-gummies-with-fiber-comparison' => [
            'Protein Gummies With Fiber: Compare Protein, Fiber & Sugar | Velq',
            'Compare protein and fiber gummies by grams per serving, sugar, calories and serving size. See Cutfruit, Kuma and OAKA label details and a shopping checklist.',
            'related-buying-resources',
            '<section id="related-buying-resources"><h2>Compare gummies before you buy</h2><p>Start with the <a href="/blog/fiber-gummies-for-adults-guide">fiber gummies for adults label guide</a> if your main goal is fiber, or use the <a href="/tools/protein-fiber-calculator">protein and fiber intake calculator</a> to put serving amounts in the context of your daily intake. Neither tool replaces product directions or individual nutrition advice.</p></section>',
        ],
        '/research/gummy-serving-study-2026' => [
            'Protein & Fiber Gummies: 7-Product Label Study (2026) | Velq',
            'Compare seven protein and fiber gummy labels by serving size and nutrient amounts. Explore source labels, calculation methods and downloadable CSV data.',
            'related-label-resources',
            '<section class="research-section" id="related-label-resources"><h2>Apply the label data to your own routine</h2><p>Use the <a href="/tools/protein-fiber-calculator">daily protein and fiber intake calculator</a> for context, then read the <a href="/blog/fiber-gummies-for-adults-guide">guide to fiber gummies for adults</a> to understand what to check on a label. This descriptive label study does not establish clinical effectiveness.</p><p>See the <a href="/products/strawberry-protein-fiber-gummies">Velq strawberry gummy product page</a> for the planned formula and launch details.</p></section>',
        ],
    ];
    if (!isset($pages[$path])) return $html;

    [$title, $description, $id, $section] = $pages[$path];
    $html = velq_growth_snippet($html, $title, $description);
    if (str_contains($html, 'id="' . $id . '"')) return $html;

    return preg_replace_callback('~</main\s*>~i', static fn(array $match): string => $section . "\n" . $match[0], $html, 1) ?? $html;
}
