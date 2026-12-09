<?php
declare(strict_types=1);

/** Approved lifestyle cover, applied only to the existing homepage. */
function velq_home_cover(string $html, string $path): string {
    // Remove duplicate white nutrition grid and serving-label caption below the marquee.
    if ($path === '/') {
        $html = preg_replace('~<div\\b[^>]*class="nutrition-strip"[^>]*>.*?</div>~s', '', $html, 1) ?? $html;
    }

    if ($path === '/') $html = velq_compact_product_section($html);
    // Remove only the homepage Journal preview; keep the Journal and articles available.
    if ($path === '/') {
        // Approved white pouch and packet with strawberries, homepage product card only.
        $html = preg_replace_callback(
            '~(<div class="product-visual[^"]*"[^>]*>.*?<img)\\b[^>]*>~s',
            static fn(array $m): string => $m[1].' src="https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-strawberry-splash-product-20261031.jpg?v=1793484541" alt="Velq white strawberry protein and fiber gummies pouch and single packet surrounded by floating strawberries and red gummies" width="1254" height="1254" loading="lazy" decoding="async">',
            $html, 1
        ) ?? $html;
        // Remove the three-step "Keep moving. Keep it simple." homepage section.
        $html = preg_replace('~<section\\b[^>]*class="ritual section"[^>]*>.*?</section>~s', '', $html, 1) ?? $html;
        $html = preg_replace('~<section\\b[^>]*aria-labelledby="journal-title"[^>]*>.*?</section>~s', '', $html, 1) ?? $html;
    }
    if (strpos($html, 'class="hero lifestyle-cover') !== false) return $html;
    if ($path !== '/' || strpos($html, 'aria-labelledby="hero-title"') === false) return $html;
    $html = preg_replace('~<header class="header">.*?</header>~s',
        '<header class="header"><button id="menu-toggle" class="icon-button menu-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-nav"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button><a href="/" class="wordmark" aria-label="Velq home"><img class="velq-rounded-logo" src="/assets/velq-rounded-wordmark-black.png?v=20261020" alt="Velq" width="1652" height="799"></a><a class="button nav-signup" href="#waitlist" data-waitlist-cta="header">Join waitlist</a></header>', $html, 1) ?? $html;
    $artwork = 'https://cdn.shopify.com/s/files/1/0723/8372/5647/files/d3ef23e7cd30_ea07ba46-057d-481d-9a2f-74c7697b3dd7_1.jpg?v=1796438425';
    // Use a sharpened, higher-pixel-count version of the same approved artwork on desktop only.
    $desktopArtwork = $artwork;
    $desktopMedia = '(min-width: 1024px) and (hover: hover) and (pointer: fine)';
    $hero = '<section id="home-cover" class="hero lifestyle-cover velq-approved-cover" aria-labelledby="hero-title">'
        . '<div class="cover-photo">'
        . '<div class="cover-shipping" role="note" aria-label="Velq strawberry gummies coming soon"><div class="cover-shipping-track" aria-hidden="true"><span>STRAWBERRY GUMMIES · GET LAUNCH UPDATES &nbsp; • &nbsp; STRAWBERRY GUMMIES · GET LAUNCH UPDATES &nbsp; • &nbsp; </span><span>STRAWBERRY GUMMIES · GET LAUNCH UPDATES &nbsp; • &nbsp; STRAWBERRY GUMMIES · GET LAUNCH UPDATES &nbsp; • &nbsp; </span></div></div>'
        . '<nav class="cover-navigation" aria-label="Main navigation">'
        . '<button class="cover-menu" id="menu-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-nav"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>'
        . '<a class="cover-home" href="/" aria-label="Velq home"><img class="velq-bag-logo" src="/assets/velq-bag-wordmark-20261031.svg" alt="Velq" width="455" height="230"></a>'
        . '<a class="cover-bag" href="#waitlist" data-waitlist-cta="header" aria-label="Get early access"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14l2 14H3L5 7Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/></svg></a>'
        . '</nav>'
        . '<div class="cover-image-window"><picture><source media="'.$desktopMedia.'" type="image/jpeg" srcset="'.$desktopArtwork.'"><img class="approved-cover-art" src="'.$artwork.'" width="1122" height="1402" alt="Woman in black sunglasses tasting a red strawberry gummy while holding a Velq protein, fiber and energy gummies 10-pack pouch on a city street" fetchpriority="high" decoding="async"></picture></div>'
        . '</div>'
        . '<div class="velq-benefit-marquee" role="region" aria-label="Formula preview: 20g Protein, 10g Fiber, 80mg Caffeine, 200mg L-Theanine, 0g Sugar." tabindex="0"><div class="velq-benefit-marquee-track" aria-hidden="true"><span>Formula preview • 20g Protein • 10g Fiber • 80mg Caffeine • 200mg L-Theanine • 0g Sugar &nbsp; • &nbsp; </span><span>Formula preview • 20g Protein • 10g Fiber • 80mg Caffeine • 200mg L-Theanine • 0g Sugar &nbsp; • &nbsp; </span></div><span class="cover-wide-strip" hidden aria-hidden="true">20g Protein &nbsp; • &nbsp; 10g Prebiotic Fiber &nbsp; • &nbsp; 80mg Caffeine &nbsp; • &nbsp; 200mg L-Theanine &nbsp; • &nbsp; 0g Sugar</span></div>'
        . '<div class="cover-conversion" id="waitlist">'
        . '<p class="cover-kicker">STRAWBERRY · COMING SOON</p>'
        . '<h1 id="hero-title"><span class="cover-standard-title">Strawberry Protein + Fiber &amp; Energy Gummies</span><span class="cover-wide-title" hidden>Strawberry Protein<br>Gummies</span></h1>'
        . '<p class="cover-tagline">More nutrition. Less hassle.</p><p class="cover-wide-specs" hidden>20g protein · 10g prebiotic fiber · 80mg caffeine per packet</p>'
        . '<p class="cover-benefit">Formula preview per packet: 20g protein + 10g prebiotic fiber + 80mg caffeine + 200mg L-theanine. Final label pending.</p>'
        . '<div class="cover-form-container"><!--VELQ_HERO_FORM--></div>'
        . '<p class="cover-no-payment">Free to join · No payment today · Unsubscribe anytime</p>'
        . '</div>'
        . '</section>';
    // Navigation is overlaid on the approved artwork instead of a white floating panel.
    $html = preg_replace('~<header class="header">.*?</header>~s', '', $html, 1) ?? $html;
    $html = preg_replace_callback('~<section class="hero"[^>]*>.*?</section>~s', static fn(array $match): string => $hero, $html, 1) ?? $html;
    $html = velq_single_product_layout($html);
    // Reuse the existing consent-aware waitlist form in the hero.
    // Move, rather than duplicate, the form to keep one ID and one backend journey.
    $heroForm = '';
    $html = preg_replace_callback(
        '~<form\b(?=[^>]*\bid="waitlist-form")[^>]*>.*?</form>~si',
        static function (array $m) use (&$heroForm): string { $heroForm = $m[0]; return ''; },
        $html,
        1
    ) ?? $html;
    if ($heroForm !== '') {
        $heroForm = str_replace('>GET LAUNCH UPDATES', '>GET EARLY ACCESS', $heroForm);
        // Keep the homepage cover concise; preserve explicit email consent and footer policy links.
        $heroForm = str_replace('<p class="signup-privacy" id="waitlist-expectations">Velq is in development. <a href="/privacy/">Privacy details</a></p>', '', $heroForm);
        $heroForm = str_replace(' aria-describedby="waitlist-expectations"', '', $heroForm);
        $html = preg_replace('~<section\b(?=[^>]*\bid="waitlist")[^>]*>.*?</section>~si', '', $html, 1) ?? $html;
        $html = str_replace('<!--VELQ_HERO_FORM-->', $heroForm, $html);
    } else {
        // Progressive fallback if the bundled form markup changes.
        $html = str_replace('class="cover-conversion" id="waitlist"', 'class="cover-conversion" id="hero-signup"', $html);
        $html = str_replace('<!--VELQ_HERO_FORM-->', '<a class="cover-fallback-cta" href="#waitlist">Get Early Access</a>', $html);
    }
    $html = str_replace('<body>', '<body class="velq-cover-home">', $html);
    $html = preg_replace('~<link\b[^>]*data-velq-responsive-preload[^>]*>~i', '', $html) ?? $html;
    $preload = '<link data-velq-responsive-preload rel="preload" as="image" href="'.$desktopArtwork.'" type="image/jpeg" media="'.$desktopMedia.'" fetchpriority="high">'
        . '<link data-velq-responsive-preload rel="preload" as="image" href="'.$artwork.'" media="not all and '.$desktopMedia.'" fetchpriority="high">';
    return str_replace('</head>', '<link rel="stylesheet" href="/assets/velq-home-cover.css?v=20261209-responsive-title">'.$preload.'<link rel="stylesheet" href="/assets/velq-cover-layout-20261123-clean.css?v=20261207-white-signup"><link rel="stylesheet" href="/assets/velq-wide-desktop-cover.css?v=20261209-aligned" media="(min-width: 1200px) and (hover: hover) and (pointer: fine)"></head>', $html);
}

/** Single-product layout. Image slots accept ordinary img elements when supplied. */
function velq_single_product_layout(string $html): string {
    if (strpos($html, 'id="why-velq"') !== false) return $html;
    $waitlist = '';
    $html = preg_replace_callback('~<section class="waitlist-section[^>]*>.*?</section>~s', static function(array $m) use (&$waitlist): string { $waitlist=$m[0]; return ''; }, $html, 1) ?? $html;
    $html = str_replace('<h2 id="products-title">One pack.<br><em>Built for your day.</em></h2>', '<h2 id="products-title">Meet your <strong>daily upgrade.</strong></h2>', $html);
    $html = str_replace('<h2 id="waitlist-title">Get the<br><em>launch email.</em></h2>', '<h2 id="waitlist-title">Join the <strong>Velq Club.</strong></h2>', $html);
    $waitlist = str_replace('<h2 id="waitlist-title">Get the<br><em>launch email.</em></h2>', '<h2 id="waitlist-title">Join the <strong>Velq Club.</strong></h2>', $waitlist);
    $why = <<<'HTML'
<section class="cadence-section" id="why-velq" aria-labelledby="why-title">
  <h2 id="why-title">Why <strong>Velq?</strong></h2>
  <div class="benefit-track" tabindex="0" aria-label="Velq formula highlights, swipe to explore">
    <article class="benefit-card benefit-uniform-card"><div class="benefit-uniform-copy"><h3>No mixing. No shaker.</h3><p>Protein, prebiotic fiber, caffeine and L-theanine in one packet.</p></div><div class="benefit-uniform-photo"><img class="benefit-gym-photo" src="https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-why-everyday-gym-wide-20261119.jpg?v=1795130463" alt="Velq strawberry protein, fiber and energy gummies 10-pack pouch on a gym bench with a weightlifter and dumbbells" width="1536" height="1024" loading="lazy" decoding="async"></div></article>
    <article class="benefit-card benefit-uniform-card"><div class="benefit-uniform-copy"><h3>Know what’s inside.</h3><p>Formula preview per packet: 20g protein, 10g prebiotic fiber, 80mg caffeine and 200mg L-theanine.</p></div><div class="benefit-uniform-photo"><svg viewBox="58 486 1154 656" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Red strawberry gummy bears"><image href="/assets/velq-why-essentials-20261020-1200.webp" width="1270" height="1239" preserveAspectRatio="none"/></svg></div></article>
    <article class="benefit-card benefit-uniform-card"><div class="benefit-uniform-copy"><h3>Made to move with you.</h3><p>Your gym bag. Your desk. Wherever your day takes you.</p></div><div class="benefit-uniform-photo"><img src="https://cdn.shopify.com/s/files/1/0723/8372/5647/files/velq-why-ready-blue-car-packet-20261119.jpg?v=1795128335" alt="Woman holding a Velq strawberry gummies packet while leaning out of a blue car" width="1536" height="1024" loading="lazy" decoding="async"></div></article>
  </div>
  
</section>
<section class="velq-image-carousel cadence-section" id="ingredients" aria-label="Discover Velq gummies">
<div class="velq-image-track" tabindex="0" role="region" aria-label="Swipe or use arrow keys to explore three Velq images">
<figure class="velq-image-slide" id="velq-discover-1" aria-label="1 of 3"><img src="/assets/velq-discover-nutrition-20261031-800.webp" srcset="/assets/velq-discover-nutrition-20261031-480.webp 480w, /assets/velq-discover-nutrition-20261031-800.webp 800w" sizes="(max-width: 620px) 88vw, 420px" width="706" height="1536" alt="More in every bite. Per packet: 20g protein, 10g prebiotic fiber, 80mg caffeine and 200mg L-theanine." loading="lazy" decoding="async"></figure>
<figure class="velq-image-slide" id="velq-discover-2" aria-label="2 of 3"><img src="/assets/velq-discover-flavor-20261031-800.webp" srcset="/assets/velq-discover-flavor-20261031-480.webp 480w, /assets/velq-discover-flavor-20261031-800.webp 800w" sizes="(max-width: 620px) 88vw, 420px" width="706" height="1536" alt="Zero sugar. Big strawberry flavor. Formula preview: 0g sugar per packet. Final label pending." loading="lazy" decoding="async"></figure>
<figure class="velq-image-slide" id="velq-discover-3" aria-label="3 of 3"><img src="/assets/velq-discover-routine-20261031-800.webp" srcset="/assets/velq-discover-routine-20261031-480.webp 480w, /assets/velq-discover-routine-20261031-800.webp 800w" sizes="(max-width: 620px) 88vw, 420px" width="706" height="1536" alt="Your day. Take Velq with you. Portable packets for your gym bag, workday and on the go." loading="lazy" decoding="async"></figure>
</div><nav class="velq-carousel-nav" aria-label="Choose a Velq slide"><a href="#velq-discover-1" aria-label="Slide 1: Nutrition">1</a><a href="#velq-discover-2" aria-label="Slide 2: Strawberry flavor">2</a><a href="#velq-discover-3" aria-label="Slide 3: Everyday convenience">3</a><span>Swipe to explore →</span></nav></section>
HTML;
    $html = preg_replace('~<section class="ingredient-section".*?</section>~s', $why, $html, 1) ?? $html;
    $html = preg_replace('~<section class="closing">.*?</section>~s', '', $html, 1) ?? $html;
    $footer = $waitlist . <<<'HTML'
<footer class="velq-club-footer velq-black-footer" data-footer-version="black-20261031">
<section class="black-footer-signup"><h2>BE FIRST TO KNOW</h2>
<form id="velq-footer-email-form"><label for="velq-footer-email" class="footer-visually-hidden">Email address</label><div class="black-footer-field"><input id="velq-footer-email" type="email" autocomplete="email" placeholder="EMAIL ADDRESS" required><button type="submit" aria-label="Continue to early access signup">→</button></div></form>
<p>Get launch details, product news and restock updates by email.</p></section>
<div class="black-footer-columns"><nav aria-label="Information"><h3>INFO</h3><a href="/about" aria-label="About Velq — our story">ABOUT VELQ</a><a href="/wholesale/">WHOLESALE</a><a href="/contact/">CONTACT</a><a href="mailto:hello@velqnutrition.com">hello@velqnutrition.com</a><a href="tel:+17473242077">+1 747-324-2077</a><a href="/blog">OUR JOURNAL</a><a href="#faq">FAQ</a></nav><nav aria-label="Shop"><h3>SHOP</h3><a href="#products">SHOP ALL</a><a href="#waitlist" data-waitlist-cta="footer">GET EARLY ACCESS</a></nav></div>
<section class="black-footer-social"><h3>SOCIAL</h3><div><a href="https://www.instagram.com/eatvelq?cplk=dTRtb2luY2tuMDkz&amp;utm_source=qr" aria-label="Velq on Instagram"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".7"/></svg></a><a href="https://www.tiktok.com/@velqnutrition" aria-label="Velq on TikTok"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3v12a4 4 0 1 1-4-4M14 3c0 4 3 6 6 6"/></svg></a></div></section>
<nav class="black-footer-policies" aria-label="Policies"><a href="/privacy/">PRIVACY POLICY</a><a href="/terms/">TERMS OF SERVICE</a><a href="/shipping/">SHIPPING POLICY</a><a href="/shipping/#refunds">REFUND POLICY</a></nav>
<a class="club-wordmark" href="/" aria-label="Velq home"><img class="velq-bag-logo" src="/assets/velq-bag-wordmark-20261031.svg" alt="Velq" width="455" height="230"></a>
<div class="black-footer-copyright">© 2026 Velq Nutrition LLC · Business mailing address: 10847 Moorpark, North Hollywood, CA 91602, United States</div></footer><a class="back-top" href="/" aria-label="Back to top">↑</a>
HTML;

    $html = preg_replace_callback('~<footer>.*?</footer>~s', static fn(array $m): string => $footer, $html, 1) ?? $html;
    // Remove the homepage founder panel and navigation to the removed section.
    $html = preg_replace('~<section\\b[^>]*\\bid="story"[^>]*>.*?</section>~s', '', $html, 1) ?? $html;
    $html = preg_replace('~<a\\b[^>]*href="#story"[^>]*>.*?</a>~s', '', $html) ?? $html;
    // Remove the homepage guide-promotion section requested by the owner.
    $html = preg_replace('~<section\b[^>]*aria-labelledby="compare-heading"[^>]*>.*?</section>~s', '', $html, 1) ?? $html;
    $html = preg_replace('~<nav\b[^>]*aria-label="Product buying guides"[^>]*>.*?</nav>~s', '', $html, 1) ?? $html;
    return $html;
}

/** Approved compact product section; nutrition remains in the strip above. */
function velq_compact_product_section(string $html): string {
    $section = <<<'HTML'
<section class="products section velq-compact-product" id="products" aria-labelledby="products-title">
  <h2 id="products-title">Four essentials.<br>One simple routine.</h2>
  <a class="velq-compact-image" href="/products/strawberry-protein-fiber-gummies" data-product-detail-cta="product-image" aria-label="View Velq strawberry gummy details"><img src="/assets/velq-strawberry-product-white-20261204.jpg" alt="Velq strawberry protein, fiber and energy gummies 10-pack pouch, single packet and red gummy bears on a white background" width="1254" height="1254" loading="lazy" decoding="async"></a>
  <p class="velq-compact-flavor">Strawberry · 0g sugar (preview)</p>
  <p class="velq-compact-size">10 individually wrapped packets per box</p>
  <a class="velq-compact-cta" href="#waitlist" data-waitlist-cta="home" data-interest="strawberry">GET EARLY ACCESS</a>
</section>

HTML;
    return preg_replace('~<section\b[^>]*\bid="products"[^>]*>.*?</section>~s', $section, $html, 1) ?? $html;
}

