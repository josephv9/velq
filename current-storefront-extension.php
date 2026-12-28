<?php
declare(strict_types=1);

/** Align legacy editorial navigation and copy with the active storefront.
 * No changes to checkout, API responses, forms, analytics or research results.
 */
function velq_current_storefront_html(string $html, string $requestPath): string
{
    if (stripos($html, '<html') === false) return $html;
    $path = rtrim(preg_replace('~/index\.html$~', '', $requestPath) ?? $requestPath, '/');
    if (!preg_match('~^/(?:blog(?:/|$)|blogs(?:/|$)|guides(?:/|$)|compare$|research(?:/|$)|tools(?:/|$)|media$)~', $path)) return $html;
    $html = preg_replace_callback(
        '~<a\\b[^>]*>.*?</a>~is',
        static function (array $match): string {
            $tag = $match[0];
            if (!preg_match('~\\bhref=["\\x27](?:https://(?:www\\.)?velqnutrition\\.com)?(?:/products/strawberry-protein-fiber-gummies/?)?/?#(?:waitlist|products)["\\x27]~i', $tag, $href)) return $tag;
            $target = stripos($href[0], '#waitlist') !== false ? '/#velq-checkout' : '/products/strawberry-protein-fiber-gummies';
            $tag = preg_replace('~\\bhref=["\\x27][^"\\x27]*["\\x27]~i', 'href="' . $target . '"', $tag, 1) ?? $tag;
            $tag = preg_replace('~\\sdata-waitlist-cta=(?:"[^"]*"|\\x27[^\\x27]*\\x27)~i', '', $tag) ?? $tag;
            return preg_replace_callback('~>([^<>]*)</a>$~i', static function (array $text): string {
                if (!preg_match('~waitlist|early access|launch updates|notify me~i', $text[1])) return $text[0];
                return '>Shop Velq' . (strpos($text[1], '↗') !== false ? ' ↗' : (strpos($text[1], '→') !== false ? ' →' : '')) . '</a>';
            }, $tag) ?? $tag;
        }, $html
    ) ?? $html;
    // December 28: correct explicitly stale ordering language on distinct buyer routes.
    // Do not replace historical competitor availability or insert unverified Velq nutrition values.
    $dec28Routes = [
        '/compare', '/blog/protein-gummies-for-adults', '/blog/protein-gummies-vs-protein-bars',
        '/blog/caffeine-l-theanine-vs-caffeine', '/blog/protein-and-fiber-gummies-buying-guide'
    ];
    if (in_array($path, $dec28Routes, true)) {
        $html = strtr($html, [
            'GET ON THE LIST. Be first to know when Velq launches.' => 'EXPLORE VELQ. See current product and ordering details.',
            'VELQ · COMING SOON' => 'VELQ · PRODUCT DETAILS',
            'Curious about a portable protein + fiber format? Velq’s strawberry gummies are in development. Join for launch news and your first chance to shop.' => 'Curious about a portable protein and fiber format? See Velq’s current product and ordering information.',
            'Curious about a portable protein + fiber format? Velq&rsquo;s strawberry gummies are in development. Join for launch news and your first chance to shop.' => 'Curious about a portable protein and fiber format? See Velq’s current product and ordering information.',
            'The final product label and availability are not confirmed.' => 'Refer to the finished package label for serving and ingredient information, and check current order and dispatch information on the storefront.',
            'Velq is in development; its proposed 20 g protein and zero-sugar packet are targets, not a finished label or a product currently on sale.' => 'Velq publishes its own product information separately. Refer to the finished label and current storefront for order and dispatch details.',
            'Velq is prelaunch. Its planned 20g protein per packet is a provisional formula figure, not a verified final label; no purchase is available yet.' => 'Refer to Velq’s finished package for nutrition and serving information. The storefront displays current order and dispatch details.',
            'Velq\'s final retail price and label have not been published; it is prelaunch.' => 'See Velq’s storefront for current pricing and order details; consult the finished package label before use.',
            'See Velq’s prelaunch gummy packet' => 'See Velq’s product and ordering details',
            'Velq publishes these guides and is developing its own gummy product.' => 'Velq publishes these guides and has a commercial interest in its own gummy product.',
            'Velq’s development concept contains 10 strawberry gummies per packet with a proposed 20 g protein and 10 g prebiotic fiber. It also includes caffeine.' => 'Velq publishes a strawberry gummy formula that includes protein, fiber, caffeine and L-theanine.',
            'Velq is developing strawberry protein + prebiotic fiber gummies in individual packets.' => 'Velq describes strawberry protein and fiber gummies in individual packets on its product page.',
            'The commercial formula is still in development.' => 'Refer to the finished package for the complete formula and serving directions.',
            'Velq\'s developing strawberry gummies are advertised as combining protein, prebiotic fiber, caffeine and L-theanine.' => 'Velq’s product page describes a combination of protein, fiber, caffeine and L-theanine.',
        ]);
        // Distinct decision support; reuse existing routes rather than making competing pages.
        $sections = [
            '/blog/protein-gummies-for-adults' => '<section class="growth-related" id="velq-dec28-protein-source"><h2>Compare protein sources, not just the headline grams</h2><p>Manufacturer pages checked December 28, 2026 illustrate why the named ingredient matters. <a href="https://powerfitfoods.com/products/protein-gummies">PowerFit</a> lists collagen and gelatin in a full 20 g protein serving, while <a href="https://bouncenutrition.com/products/protein-bites-20g-140-calories-v2">Bounce Protein Bites V2</a> lists rice protein and 20 g per bag. These are manufacturer descriptions, not independently tested or nutritionally interchangeable products. Check the exact flavor and version: a brand may sell more than one formula.</p><p>Compare full labeled servings with the <a href="/tools/serving-comparison-calculator">serving calculator</a>. For Velq’s own formula, label and current ordering information, see <a href="/products/strawberry-protein-fiber-gummies">product details</a>.</p></section>',
            '/blog/caffeine-l-theanine-vs-caffeine' => '<section class="growth-related" id="velq-dec28-dose-disclosure"><h2>Per piece or per serving: how to compare a gummy label</h2><p>On December 28, 2026, <a href="https://entertheworkflow.com/formula">Workflow</a> stated 20 mg caffeine and 40 mg L-theanine per gummy; <a href="https://properwild.com/blogs/blog/best-l-theanine-gummies-for-energy-and-focus">Proper Wild</a> stated 100 mg caffeine and 120 mg L-theanine per four-gummy serving. These manufacturer statements illustrate different disclosure units, not equivalent effects or a recommendation to take multiple servings. A blend total is not the individual amount of every ingredient.</p><p>Read the actual package directions and count caffeine from other sources; see the <a href="https://www.fda.gov/consumers/consumer-updates/spilling-beans-how-much-caffeine-too-much">FDA caffeine overview</a>. If you are comparing additional protein and fiber ingredients, start with the <a href="/blog/category/functional-gummies">functional gummy guide</a>.</p></section>',
            '/compare' => '<section class="growth-related" id="velq-dec28-choice-map"><h2>Choose a comparison based on what you need</h2><p>If you are replacing a bar or shake, start with <a href="/blog/protein-gummies-vs-protein-bars">protein gummies versus bars</a>. If your priority is dietary fiber, use the <a href="/blog/best-fiber-gummies-2026">fiber gummy buying guide</a>. If you also want caffeine, compare disclosed amounts and warnings in the <a href="/blog/caffeine-l-theanine-vs-caffeine">caffeine and L-theanine guide</a>. For any format, verify the complete serving and actual price before deciding. See <a href="/products/strawberry-protein-fiber-gummies">Velq product and ordering information</a>; an order option does not establish inventory on hand.</p></section>',
        ];
        if (isset($sections[$path]) && stripos($html, '</main>') !== false) {
            $section = $sections[$path];
            preg_match('~id="([^"]+)"~', $section, $sectionId);
            if (!str_contains($html, 'id="' . $sectionId[1] . '"')) {
                $html = preg_replace_callback('~</main>~i', static fn(array $m): string => $section . $m[0], $html, 1) ?? $html;
            }
        }
    }

    $html = strtr($html, [
        'Velq gummies are prelaunch; retail labeling, pricing and availability are not yet published.' => 'Explore Velq’s current product details and checkout for pricing and availability.',
        ' — this is not a preorder.' => '',
        'Velq is still in development. Join the waitlist for the final label, availability and launch news. No payment today.' => 'Explore Velq’s current strawberry gummies, pricing and order information. Refer to the finished package for the final label.',
        'Be first to know when Velq’s strawberry protein and fiber gummies launch. Join the email list for launch updates.' => 'Explore Velq’s strawberry protein, fiber and energy gummies. View current packs and purchase options.',
        'Interested in Velq’s upcoming strawberry gummies?' => 'Interested in Velq’s strawberry gummies?',
        'We\'re developing strawberry protein-and-fiber gummies with caffeine and L-theanine. Get launch updates on the Velq early-access list.' => 'Velq strawberry protein-and-fiber gummies combine caffeine and L-theanine. See current product details and purchase options.',
        'We’re developing strawberry protein and prebiotic fiber gummies with caffeine and L-theanine for adults. Explore the current development formula and sign up for launch updates.' => 'Velq strawberry protein and prebiotic fiber gummies contain caffeine and L-theanine for adults. Explore current product details and purchase options.',
        'Prelaunch concept. Final nutrition label, ingredients and availability are pending. No payment today.' => 'Check the finished package for the complete nutrition label, ingredients and serving information. See the storefront for availability.',
        'Velq is prelaunch. The website’s waitlist is free to join. The final retail label, retail price and ordering availability are not yet published.' => 'Velq’s storefront is open for orders. See the product page for current pricing and ordering information; refer to the finished package for the complete retail label.',
        'VELQ IS IN DEVELOPMENT · LAUNCH UPDATES ON THE WAITLIST' => 'VELQ · PRODUCT AND MEDIA RESOURCES',
        'Velq is developing strawberry protein + fiber gummies. Its formula is set, but its retail nutrition label, price and availability are not yet published, so Velq is excluded from this dataset. Join the free launch list for the final product details.' => 'Velq strawberry protein + fiber gummies are excluded from this dataset because the study uses published manufacturer retail labels. See the current product page for pricing and order information.',
        'Velq is developing strawberry protein + fiber gummies. Its formula figures are provisional targets, and its retail nutrition label, price and availability are not yet published, so Velq is excluded from this dataset. Join the free launch list for the final product details.' => 'Velq is excluded from this dataset because its formula figures are not independently verified retail-label values. View the current product page for pricing and order information.',
        'Velq is developing strawberry protein + fiber gummies. Join the launch list for final product details, then evaluate the finished label. Joining is free; this is not a preorder.' => 'Explore Velq strawberry protein + fiber gummies and current purchase options. Evaluate the finished package label before use.',
        'Pricing and ordering are not yet available.' => 'See the storefront for current pricing and order information.',
        'pricing and ordering are not yet available.' => 'see the storefront for current pricing and order information.',
        'Velq is not yet available to buy.' => 'See the Velq storefront for current ordering information.',
        'Velq is prelaunch and cannot win a buy-now category.' => 'Velq is excluded from rankings based on independently verified retail labels.',
        'Velq is prelaunch. Its planned 20g protein per packet is a provisional formula figure, not a verified final label; no purchase is available yet.' => 'Velq lists 20g protein per packet on its current product page; refer to the finished package for the verified final label and see the storefront for purchase options.',
        'Velq is prelaunch; final nutrition label and directions are pending.' => 'Refer to the finished Velq package for the final nutrition label and directions.',
        'The product is prelaunch, its final label is pending, and we have not independently tested its performance against other products.' => 'Refer to the finished label; we have not independently tested its performance against other products.',
        'It is prelaunch, and the formula is not a final label or independently verified result.' => 'The stated formula is not an independently verified final retail label.',
        'Velq is prelaunch; check the retail label' => 'Check the finished retail label',
        'Waitlist only; targets excluded from research calculations' => 'See storefront for ordering; formula figures excluded from research calculations',
        'Planned individual packet; prelaunch' => 'Individual 10-gummy packet',
        'VELQ · PRELAUNCH' => 'VELQ · PRODUCT DETAILS',
        'VELQ EARLY ACCESS' => 'SHOP VELQ',
        'Velq\'s prelaunch format' => 'Velq’s packet format',
        'Velq’s prelaunch formula' => 'Velq’s published formula',
        'Velq\'s prelaunch formula' => 'Velq\'s published formula',
        'Velq’s prelaunch target' => 'Velq’s stated formula',
        'Velq\'s prelaunch target' => 'Velq\'s stated formula',
        'Velq prelaunch target' => 'Velq stated formula',
        'prelaunch targets, not final retail-label facts; the finished label may change before orders open.' => 'stated formula figures, not verified retail-label facts; check the finished package label.',
        'current formula targets and prelaunch status' => 'current formula and ordering information',
        'Explore Velq strawberry protein gummies (prelaunch)' => 'Explore Velq strawberry protein gummies',
        'Velq’s prelaunch gummy concept' => 'Velq’s published gummy formula',
        'Velq’s stated prelaunch formula' => 'Velq’s stated formula',
        'Velq\'s own prelaunch formula targets' => 'Velq\'s own stated formula figures',
        'Velq’s prelaunch figures' => 'Velq’s stated formula figures',
        'Velq prelaunch concept' => 'Velq stated formula',
        'prelaunch Velq' => 'Velq’s stated formula',
        'Velq appears as a disclosed prelaunch concept, not a buy-now winner.' => 'Velq’s stated formula is separate from independently verified manufacturer-label comparisons.',
        'Velq is a prelaunch combination to watch.' => 'Velq combines protein, fiber, caffeine and L-theanine.',
        'prelaunch option to watch' => 'combined formula',
        'Velq’s upcoming strawberry gummies' => 'Velq’s strawberry gummies',
        'Get Velq launch updates and early access.' => 'Explore Velq’s strawberry gummies.',
        'Get Velq launch updates and early access' => 'Shop Velq',
        'Get Velq launch updates' => 'Shop Velq',
        'Get free launch updates' => 'Shop Velq',
        'GET VELQ LAUNCH UPDATES' => 'SHOP VELQ',
        'GET LAUNCH UPDATES' => 'SHOP VELQ',
        'JOIN EARLY ACCESS to Velq' => 'SHOP VELQ',
        'JOIN EARLY ACCESS and early access' => 'SHOP VELQ',
        'Meet Velq and JOIN EARLY ACCESS' => 'Shop Velq',
        'Get early access to Velq' => 'Shop Velq',
        'Meet Velq & JOIN EARLY ACCESS' => 'Shop Velq',
        'SEE VELQ &amp; GET EARLY ACCESS' => 'SHOP VELQ',
        'EXPLORE VELQ EARLY ACCESS' => 'SHOP VELQ',
        'JOIN THE WAITLIST' => 'SHOP VELQ',
        'JOIN EARLY ACCESS' => 'SHOP VELQ',
        'GET EARLY ACCESS' => 'SHOP VELQ',
        'Get Early Access' => 'Shop Velq',
        'Get early access' => 'Shop Velq',
        'Notify Me at Launch' => 'Shop Velq',
        'EARLY ACCESS' => 'SHOP VELQ',
        'Early access' => 'Shop Velq',
        'Velq waitlist' => 'Velq storefront',
        'join the Velq launch waitlist' => 'shop Velq',
        'Launch updates' => 'Shop Velq',
        'Velq\'s prelaunch preview' => 'Velq\'s current formula preview',
        'best upcoming all-in-one gummy to watch (prelaunch)' => 'combined protein and fiber gummy formula',
        'Velq is labeled as prelaunch and cannot win a buy-now category.' => 'Velq is presented separately from the retailer-label picks because its final retail label is not verified in this analysis.',
        'clearly separated prelaunch concept' => 'clearly separated formula preview',
        'Velq\'s prelaunch concept' => 'Velq\'s formula',
        'Velq\'s current prelaunch product information' => 'Velq\'s current product information',
        'Velq is prelaunch; availability differs across brands.' => 'Check current availability across brands; see the Velq storefront for current ordering.',
        'Velq (prelaunch)' => 'Velq (stated formula)',
        'Prelaunch; 0 g total sugar, 80 mg caffeine and 200 mg L-theanine are also targets' => 'Stated formula also lists 0 g total sugar, 80 mg caffeine and 200 mg L-theanine',
        'To follow the brand\'s development and get notified about a final label,' => 'For current product and ordering information,',
        'join the Velq launch list' => 'visit the Velq storefront',
        'Velq\'s current prelaunch concept is a box of 10 individual packets' => 'Velq’s current product is a bag of 10 individual packets',
        'The final label and sale price are not confirmed yet.' => 'Check the finished label and current storefront price.',
        'join its waitlist for product and launch updates.' => 'view the current storefront for product details and purchase options.',
        'Velq is developing a strawberry packet with additional functional ingredients. Retail labeling, availability and pricing are still to be announced. You can see the current concept and get notified when launch information is ready. The waitlist is free and does not reserve or charge for a product.' => 'Velq offers a strawberry packet with additional functional ingredients. See the current storefront for price and availability, and refer to the finished package for complete labeling.',
        'Join Velq\'s early-access list here' => 'Shop Velq',
        'Velq is prelaunch and is not a psyllium product' => 'Velq is not a psyllium product',
        'stated prelaunch formula' => 'stated formula',
        'brand-reported prelaunch targets' => 'brand-reported formula figures',
        'current prelaunch details; final nutrition facts, ingredient sources, allergens, serving directions and availability will be confirmed before ordering opens.' => 'current product details, ingredients, allergens, and purchase options. Refer to the finished package for the complete label.',
        'Join the <a href="/#velq-checkout">Velq launch list</a> to receive the finished-product details when they are ready. The signup is free and is not a preorder.' => 'Visit the <a href="/#velq-checkout">Velq storefront</a> for current purchase options.',
        'Retail checkout versus prelaunch email signup' => 'Retail checkout and published-label comparison',
        'No. Velq is developing its strawberry gummy formula, and the final label, availability and retail pricing remain subject to confirmation. You can join its free launch waitlist.' => 'The Velq storefront accepts online orders. Check current price and fulfillment information at checkout; refer to the finished package for the complete label.',
        'our own prelaunch positioning' => 'our own published product information',
        'strawberry protein gummy concept</a> is in development; its proposed formula is not a published retail label.' => 'strawberry protein gummies</a> list a formula that is separate from this published-label dataset.',
        'Velq is prelaunch and its formula is set, but it has no published retail nutrition label.' => 'Velq\'s stated formula is separate from the published retail labels used for this study.',
        'Velq is prelaunch.' => 'See current Velq purchase options on the storefront.',
        'JOIN THE LAUNCH LIST' => 'SHOP VELQ',
        'launch waitlist' => 'storefront',
        'Meet Velq &amp; SHOP VELQ' => 'Shop Velq',
        'SHOP VELQ for Velq strawberry gummies' => 'Shop Velq strawberry gummies',
        'SHOP VELQ to Velq' => 'SHOP VELQ',
        'Meet Velq and SHOP VELQ' => 'Shop Velq',
        'Get Velq SHOP VELQ' => 'Shop Velq',
        'Velq is developing strawberry gummies that its prelaunch website describes as offering' => 'Velq’s current storefront lists',
        'Velq is developing a strawberry gummy packet with a proposed' => 'Velq lists a strawberry gummy packet with',
        'Velq is developing a competing gummy product.' => 'Velq sells a competing gummy product through its storefront.',
        'Velq is developing a gummy product.' => 'Velq offers a gummy product through its storefront.',
        'Velq is developing a strawberry packet' => 'Velq offers a strawberry packet',
        'no purchase is available yet' => 'see the storefront for purchase options',
        'Velq\'s current prelaunch description advertises' => 'Velq\'s current product page lists',
        'Explore the Velq prelaunch formula' => 'Explore the Velq product details',
        'A prelaunch specification is not a verified retail label.' => 'A stated formula is not a verified retail label.',
        'Velq\'s final retail price and label have not been published; it is prelaunch.' => 'Check Velq\'s current storefront price and the finished package label.',
        'Velq’s honest prelaunch status' => 'Velq’s published formula and label status',
        'The product is prelaunch; the research compares current manufacturer labels, not Velq laboratory results.' => 'The research compares manufacturer labels, not Velq laboratory results.',
        'The product is prelaunch; check the retail label' => 'Check the finished retail label',
        'Velq is included in this 2026 shortlist as an upcoming format rather than a currently available, independently assessed winner.' => 'Velq is included separately in this 2026 shortlist as a different formula, not an independently assessed winner.',
        'Its current prelaunch website describes' => 'Its current product page describes',
        'a zero-sugar concept' => 'zero sugar',
        'Future protein + fiber packet' => 'Protein + fiber packet',
        'Proposed 20 g protein / 10 g prebiotic fiber' => 'Stated 20 g protein / 10 g prebiotic fiber',
        'Prelaunch; includes caffeine' => 'Stated formula; includes caffeine',
        'Velq is developing a competing gummy product, and the stated prelaunch nutrient targets are not yet a verified final label.' => 'Velq offers a competing gummy product, and its stated nutrient amounts are not independently verified final-label values.',
        'Velq’s prelaunch status' => 'Velq’s published formula and label status',
        'Velq\'s prelaunch status' => 'Velq\'s published formula and label status',
    ]);

    // Catch-up editorial release: retire misleading development/launch wording
    // on the seven updated public content routes only. Preserve dated evidence,
    // independent verification limits, and actual ordering/label warnings.
    $catchupRoutes = [
        '/blog/protein-gummies-with-fiber-comparison', '/blog/best-fiber-gummies-2026',
        '/blog/category/functional-gummies', '/blog/high-protein-high-fiber-snacks-no-refrigeration',
        '/blog/caffeine-gummies-vs-energy-drinks', '/blog/fiber-gummies-vs-psyllium-husk',
        '/tools/protein-fiber-calculator'
    ];
    if (in_array($path, $catchupRoutes, true)) {
        $html = strtr($html, [
            'GET ON THE LIST. Be first to know when Velq launches.' => 'EXPLORE VELQ. Strawberry protein and fiber gummies.',
            'Strawberry protein + fiber gummies are coming soon.' => 'Explore strawberry protein and fiber gummies.',
            'Curious about a portable protein + fiber format? Velq’s strawberry gummies are in development. Join for launch news and your first chance to shop.' => 'Curious about a portable protein and fiber format? Explore Velq’s strawberry gummies, ingredient information and current purchase options.',
            'Curious about a portable protein + fiber format? Velq&rsquo;s strawberry gummies are in development. Join for launch news and your first chance to shop.' => 'Curious about a portable protein and fiber format? Explore Velq’s strawberry gummies, ingredient information and current purchase options.',
            'Velq is in development and not yet available to order.' => 'See Velq’s current product and ordering details.',
            'Velq publishes this comparison and sells a forthcoming gummy product mentioned below.' => 'Velq publishes this comparison and has a commercial interest in its own gummy product mentioned below.',
            'It is not an independent review site; we have not purchased or laboratory-tested these products, and Velq is not available for sale yet.' => 'It is not an independent review site; we have not purchased or laboratory-tested these products. Check current ordering information on the Velq storefront.',
            'There is no final price or independent performance evidence, and it is not currently buyable.' => 'This analysis has no independent performance evidence. Refer to the storefront for current pricing and order information.',
            'Velq is being developed as a different kind of protein-and-fiber combination.' => 'Velq describes a different protein-and-fiber combination on its current product page.',
            'Velq\'s strawberry gummies are in development.' => 'See Velq’s current strawberry gummy product details.',
            'Velq’s strawberry gummies are in development.' => 'See Velq’s current strawberry gummy product details.',
            'Velq\'s site does not yet establish a finished retail price, confirmed product availability, independent laboratory results, or a meaningful base of verified customer reviews.' => 'This analysis does not establish independent laboratory results or a meaningful base of verified customer reviews. Check the current storefront price and order information.',
            'adults who want updates about a future protein-and-fiber gummy with additional caffeine and L-theanine.' => 'adults comparing a protein-and-fiber gummy with additional caffeine and L-theanine.',
            'It is not a buy-now recommendation; verify final ingredients, amounts, caffeine guidance, and pricing before purchasing.' => 'This is not an independently tested recommendation; verify ingredients, amounts, caffeine guidance and current pricing before purchasing.',
            'Meet Velq &amp; SHOP VELQ' => 'Shop Velq',
            'Meet Velq & SHOP VELQ' => 'Shop Velq',
            'Velq uses a proposed formula' => 'Velq publishes a stated formula',
        ]);
        if ($path === '/tools/protein-fiber-calculator') {
            $html = preg_replace('~(>\\s*)COMING SOON(\\s*<)~i', '$1PRODUCT DETAILS$2', $html) ?? $html;
        }
    }

    $html = str_replace(
        ['https://velqnutrition.com/assets/velq-strawberry-pouches-20261103.webp', '/assets/velq-strawberry-pouches-20261103.webp'],
        'https://velqnutrition.com/__velq_gallery_hero_20261216.webp',
        $html
    );
    return $html;
}

/** Keep the new storefront's existing content and checkout intact, adding a
 * direct wholesale entry point. */
function velq_launch_navigation(string $html): string
{
    if (strpos($html, 'href="/wholesale/"') !== false) return $html;
    $html = preg_replace('~(<a\\b[^>]*href="/contact/"[^>]*>\\s*Contact(?: us)?\\s*</a>)~i', '$1<a href="/wholesale/">Wholesale</a>', $html) ?? $html;
    return $html;
}

/** Align the launch homepage's preload with its actual LCP gallery image. The
 * private launch snapshot retains the old packed cover's preload tags. Do not
 * touch unrelated image/style/font preloads, body content, or checkout scripts. */
function velq_launch_gallery_preload(string $html, string $name): string
{
    if ($name !== 'home.html' || !preg_match('~<img\b[^>]*\bsrc="/__velq_gallery_hero_20261216\.webp"[^>]*\bfetchpriority="high"[^>]*>~i', $html)) return $html;
    $headEnd = stripos($html, '</head>');
    if ($headEnd === false) return $html;
    $head = substr($html, 0, $headEnd);
    $head = preg_replace('~<link\b(?=[^>]*\bdata-velq-responsive-preload\b)[^>]*>~i', '', $head) ?? $head;
    $head = preg_replace('~<link\b(?=[^>]*\bdata-velq-launch-gallery-preload\b)[^>]*>~i', '', $head) ?? $head;
    return $head . '<link data-velq-launch-gallery-preload rel="preload" as="image" href="/__velq_gallery_hero_20261216.webp" type="image/webp" fetchpriority="high">' . substr($html, $headEnd);
}
