<?php
declare(strict_types=1);

/** Scoped, reversible improvements for the two approved storefront pages. */
function velq_conversion_20261217(string $html, string $name): string {
    $home = [
        'MEET YOUR NEW DAILY FUEL — 38% OFF' => 'SAVE UP TO 38% WITH SUBSCRIPTION',
        '<h1 id="vq-shop-title">Protein, Fiber &amp; Energy Gummies</h1>' => '<h1 id="vq-shop-title">Protein, Fiber &amp; Energy Gummies</h1><p class="vq-conversion-tagline">Your protein, fiber and energy. All in one packet.</p>',
        '<strong data-unit="1">$3.00</strong><small>per serving</small>' => '<strong data-unit="1">$29.99</strong><small>total</small>',
        '<strong data-unit="2">$2.00</strong><small>per serving</small>' => '<strong data-unit="2">$39.99</strong><small>total</small>',
        '<strong data-unit="3">$1.67</strong><small>per serving</small>' => '<strong data-unit="3">$49.99</strong><small>total</small>',
        'money(price/(n*10))' => 'money(price)',
        'Subscribe &amp; pre-order' => 'Subscribe &amp; save',
        'Subscribe & pre-order' => 'Subscribe & save',
        '\'Pre-order now\'' => '\'Add to bag\'',
        '<p class="vqs-post-buy-note">10 gummies per packet · Shipping &amp; taxes at checkout</p>' => '<div class="vq-conversion-assurance"><p class="vq-conversion-batch"><strong>Limited first production batch</strong><span>Estimated dispatch January 11–17, 2027. Payment due at checkout.</span></p><ul aria-label="Purchase benefits"><li>Secure Shopify checkout</li><li>Free shipping on eligible orders</li><li>Skip or cancel subscriptions anytime</li></ul></div>',
        '<div class="vqs-bundle-heading"><span>Pick your pack</span></div>' => '<div class="vqs-bundle-heading"><span>Choose your pack</span></div>',
    ];
    $product = [
        'PRE-ORDER VELQ' => 'SHOP VELQ',
        'VIEW PRE-ORDER OPTIONS' => 'CHOOSE YOUR PACK',
        '<p class="velq-product-intro">Your day is busy enough. Your nutrition routine doesn’t have to be complicated. Velq strawberry protein gummies are designed for adults with protein, prebiotic fiber, caffeine and L-theanine in one portable packet. No mixing. No shaker.</p>' => '<p class="velq-product-intro"><strong>Your protein, fiber and energy. All in one packet.</strong> Strawberry gummies designed for adults. No mixing. No shaker.</p>',
        'STRAWBERRY · ZERO SUGAR · FOUNDING BATCH PRE-ORDER' => 'STRAWBERRY · ZERO SUGAR',
        'Subscribe & save up to 38%, or purchase once. Pick your perfect packet count.' => 'Choose a pack and save up to 38% when you subscribe.',
        '<div class="vq-adults-head"><strong>How Many Adults?</strong><span class="vq-adults-offer">Buy 2 · Save $5</span></div>' => '',
        '<div class="vq-adults" role="group" aria-label="How many adults">
    <button class="vq-adult" type="button" data-vq-adults="1" aria-pressed="true">1</button>
    <button class="vq-adult" type="button" data-vq-adults="2" aria-pressed="false">2</button>
  </div>' => '',
        '<p class="vq-adults-note" id="vq-adults-note" aria-live="polite">One pack of your selected size.</p>' => '',
        ' byId(\'vq-adults-note\').textContent=state.adults===2?\'2 packs of your selected size · $5 off the combined order.\':\'One pack of your selected size.\';
' => '',
        '30 packets per delivery · $1.67 per packet on subscription.' => '30 packets per delivery · $1.67 per packet.',
        'byId(\'vq-people-note\').textContent=(c.packets*state.adults)+\' packets per delivery\'+(state.adults===2?\' (2 packs)\':\'\')+\' · \'+money(bundlePrice(c,\'sub\')/(c.packets*state.adults))+\' per packet on subscription.\';' => 'byId(\'vq-people-note\').textContent=c.packets+\' packets \'+(state.plan===\'sub\'?\'per delivery\':\'total\')+\' · \'+money(bundlePrice(c,state.plan)/c.packets)+\' per packet.\';',
        '<div class="vq-title">Autoship &amp; Save</div>' => '<div class="vq-title">Purchase options</div>',
        '<div class="vq-plan-head">MOST POPULAR · SUBSCRIBE &amp; SAVE</div>' => '',
        '<div class="vq-plan-head">ONE-TIME PURCHASE</div>' => '',
        '<em>Flexible delivery schedule</em>' => '',
        '<em id="vq-sub-perks">Free shipping on 30-pack subscriptions · Cancel or skip anytime</em>' => '<em id="vq-sub-perks">Skip or cancel anytime</em>',
        'byId(\'vq-sub-perks\').textContent=c.packets===30?\'Free shipping on 30-pack subscriptions · Cancel or skip anytime\':\'Shipping calculated at checkout · Cancel or skip anytime\';' => 'byId(\'vq-sub-perks\').textContent=\'Skip or cancel anytime\';',
        'Pre-order now · <span id="vq-add-price">' => '<span id="vq-add-label">Subscribe &amp; save</span> · <span id="vq-add-price">',
        'byId(\'vq-add-price\').textContent=money(bundlePrice(c,state.plan)*state.qty);' => 'byId(\'vq-add-label\').textContent=state.plan===\'sub\'?\'Subscribe & save\':\'Add to bag\';byId(\'vq-add-price\').textContent=money(bundlePrice(c,state.plan)*state.qty);',
        '<p class="vq-disclaimer">Estimated dispatch is January 11–17, 2027. Shipping and taxes are shown at checkout.</p>' => '<div class="vq-conversion-assurance"><p class="vq-conversion-batch"><strong>Limited first production batch</strong><span>Estimated dispatch January 11–17, 2027. Payment due at checkout.</span></p><ul aria-label="Purchase benefits"><li>Secure Shopify checkout</li><li>Free shipping on eligible orders</li><li>Skip or cancel subscriptions anytime</li></ul></div>',
    ];
    $shared = [
        'Pre-order: estimated dispatch January 11–17, 2027' => 'First batch: estimated dispatch January 11–17, 2027',
        'Review your pre-order and shipping estimate before continuing.' => 'Review your order and shipping estimate before continuing.',
    ];
    if (!in_array($name, ['home.html', 'product.html'], true)) return $html;
    $changes = ($name === 'home.html' ? $home : $product) + $shared;
    // Never partially transform a changed source file.
    foreach ($changes as $from => $to) {
        if (strpos($html, $from) === false) {
            error_log('Velq conversion enhancement: source changed in ' . $name . ' near ' . substr($from, 0, 100));
            return $html;
        }
    }
    $head = strripos($html, '</head>');
    if ($head === false) return $html;
    $html = strtr($html, $changes);
    $style = <<<'CSS'
<style id="velq-conversion-20261217">
#velq-checkout .vq-conversion-tagline{font-size:clamp(14px,1.6vw,17px);line-height:1.4;margin:6px 0 10px;font-weight:600;color:#383838}
#velq-checkout .vq-conversion-assurance{margin:12px 0 0;display:grid;gap:10px;font-size:12px;line-height:1.45;text-align:left;color:#333}
#velq-checkout .vq-conversion-batch{background:#f7f7f5;border:1px solid #e1e1dd;border-radius:8px;margin:0;padding:10px 12px;font-size:12px;display:grid;gap:2px}
#velq-checkout .vq-conversion-batch strong{font-size:13px;color:#222}
#velq-checkout .vq-conversion-assurance ul{display:flex;flex-wrap:wrap;gap:5px 14px;list-style:none;padding:0;margin:0;justify-content:flex-start}
#velq-checkout .vq-conversion-assurance li{display:flex;align-items:baseline;gap:5px;margin:0;font-size:12px}
#velq-checkout .vq-conversion-assurance li:before{content:'✓';color:#41603b;font-weight:700}
#velq-checkout .vqs-savings,#velq-checkout .vqs-quantity-note{display:none!important}
#velq-checkout .vqs-option{grid-template-columns:minmax(0,1fr) auto}
#velq-checkout .vqs-price{justify-self:end}
#velq-checkout .vq-plan .vq-plan-body{padding-top:12px}
#velq-checkout .vq-subsmall{margin:10px 0 0}
</style>
CSS;
    return substr_replace($html, $style, (int)strripos($html, '</head>'), 0);
}
