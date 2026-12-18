<?php
declare(strict_types=1);

/** Final storefront presentation pass. Keep every commerce ID, price, event, and disclosure intact. */
function velq_visual_polish_20261217(string $html, string $name): string {
    if (!in_array($name, ['home.html', 'product.html'], true) || stripos($html, '</head>') === false) return $html;
    if (strpos($html, 'id="velq-visual-polish-20261217"') !== false) return $html;

    if ($name === 'home.html') {
        $trust = '<ul class="vq-sequence-trust" aria-label="Purchase benefits"><li>Secure checkout</li><li>Free shipping on eligible orders</li><li>Skip or cancel subscriptions anytime</li></ul>';
        $assurance = '<div class="vq-conversion-assurance"><p class="vq-conversion-batch">';
        if (substr_count($html, $trust) === 1 && substr_count($html, $assurance) === 1) {
            $html = str_replace($trust, '', $html);
            $html = str_replace($assurance, '<div class="vq-conversion-assurance"><ul class="vq-sequence-trust" aria-label="Purchase benefits"><li>Secure checkout</li><li>Free shipping on orders $49.99+</li></ul><p class="vq-conversion-batch">', $html);
        }
        $html = str_replace(
            '<p class="vq-conversion-tagline">Your protein, fiber and energy. All in one packet.</p>',
            '<p class="vq-conversion-tagline">All in one convenient gummy packet.</p>',
            $html
        );
    }
    // Reuse one hand-drawn strawberry for the newsletter and subscriptions.
    $html = str_replace(
        'src="/__velq_floating_strawberry_v4.webp" width="612" height="640"',
        'src="/assets/velq-newsletter-strawberry-20261217.webp" width="320" height="309"',
        $html
    );

    $css = <<<'CSS'
<style id="velq-visual-polish-20261217">
:root{--vq-action:#d6002a;--vq-action-hover:#b90024;--vq-option-radius:12px;--vq-action-radius:999px;--vq-selected:#fff6f7;--vq-line:#e3e3e3}

/* The same primary CTA, including the sticky button, cart and welcome modal. */
#products.vq-shop-top #velq-checkout :is(#vqs-add,#vqs-sticky-buy),
#velq-checkout #vq-add,
#velq-subscribe .vqsav-cta,
#velq-ready.vq-sequence-close .vq-sequence-cta,
#velq-ready .vq-ready-button,
.vq-ready .vq-ready-button,
a.button.velq-product-cta,body .header a.button.nav-signup,
#velq-newsletter #vq-team-signup button[type="submit"],
.vq-cart-drawer #vq-checkout-btn,
#vq-welcome-popup .vqw-cta{
  background:var(--vq-action)!important;color:#fff!important;border-color:var(--vq-action)!important;
  border-radius:var(--vq-action-radius)!important;box-shadow:none!important;transition:background-color .18s ease,border-color .18s ease!important;
}
#products.vq-shop-top #velq-checkout :is(#vqs-add,#vqs-sticky-buy):not(:disabled):hover,
#velq-checkout #vq-add:not(:disabled):hover,#velq-subscribe .vqsav-cta:hover,
#velq-ready.vq-sequence-close .vq-sequence-cta:hover,#velq-ready .vq-ready-button:hover,
.vq-ready .vq-ready-button:hover,a.button.velq-product-cta:hover,body .header a.button.nav-signup:hover,
#velq-newsletter #vq-team-signup button[type="submit"]:not(:disabled):hover,
.vq-cart-drawer #vq-checkout-btn:not(:disabled):hover,#vq-welcome-popup .vqw-cta:not(:disabled):hover{
  background:var(--vq-action-hover)!important;border-color:var(--vq-action-hover)!important;transform:none!important;
}
#products.vq-shop-top #velq-checkout :is(#vqs-add,#vqs-sticky-buy):focus-visible,
#velq-checkout #vq-add:focus-visible,.vq-cart-drawer #vq-checkout-btn:focus-visible,
#velq-subscribe .vqsav-cta:focus-visible{outline:3px solid #171717;outline-offset:3px}
#products.vq-shop-top #velq-checkout #vqs-add{min-height:54px;margin:0!important}
#products.vq-shop-top #velq-checkout #vqs-sticky-buy:not([hidden]){box-shadow:0 3px 12px #0002!important}

/* One clear decision at a time: product information, packs, plan, and checkout. */
#products.vq-shop-top #velq-checkout .vq-conversion-tagline{margin:7px 0 12px!important;color:#555;font-weight:500}
#products.vq-shop-top #velq-checkout .vqs-description{margin:0 0 9px!important}
#products.vq-shop-top #velq-checkout .vqs-quick-benefits{gap:5px!important;margin:0 0 11px!important}
#products.vq-shop-top #velq-checkout .vqs-quick-benefits li{padding-left:15px!important}
#products.vq-shop-top #velq-checkout .vqs-quick-benefits li::before{content:""!important;width:6px!important;height:6px!important;top:.55em!important;left:1px!important;background:var(--vq-action)!important;border-radius:50%!important}
#products.vq-shop-top #velq-checkout .vqs-ingredient-link{margin:0 0 17px!important}
#products.vq-shop-top #velq-checkout .vqs-bundle-heading{margin:0 0 9px!important}
#products.vq-shop-top #velq-checkout .vqs-options{gap:8px!important}
#products.vq-shop-top #velq-checkout .vqs-option{min-height:95px!important;padding:11px 3px 23px!important;gap:5px!important;border-radius:var(--vq-option-radius)!important;border:1.5px solid var(--vq-line)!important;background:#fff!important;box-shadow:none!important;justify-content:center!important}
#products.vq-shop-top #velq-checkout .vqs-option[aria-pressed=true]{border-color:var(--vq-action)!important;background:var(--vq-selected)!important;box-shadow:inset 0 0 0 .5px var(--vq-action)!important}
#products.vq-shop-top #velq-checkout .vqs-option .vqs-value{color:var(--vq-action)!important;bottom:5px}
#products.vq-shop-top #velq-checkout .vqs-purchase{margin:17px 0 10px!important;gap:8px!important}
#products.vq-shop-top #velq-checkout .vqs-purchase legend{margin:0 0 9px!important}
#products.vq-shop-top #velq-checkout :is(.vqs-plan-panel,.vqs-choice-once){border:1.5px solid var(--vq-line)!important;border-radius:var(--vq-option-radius)!important;box-shadow:none!important;background:#fff!important}
#products.vq-shop-top #velq-checkout :is(.vqs-plan-panel,.vqs-choice-once):has(input:checked){border-color:var(--vq-action)!important;background:var(--vq-selected)!important;box-shadow:inset 0 0 0 .5px var(--vq-action)!important}
#products.vq-shop-top #velq-checkout .vqs-choice-sub,#products.vq-shop-top #velq-checkout .vqs-choice-sub:has(input:checked){background:transparent!important}
#products.vq-shop-top #velq-checkout .vqs-choice input{accent-color:var(--vq-action)!important}
#products.vq-shop-top #velq-checkout #vqs-frequency-wrap{border-color:#eadbdf!important;padding:9px 12px!important}
#products.vq-shop-top #velq-checkout #vqs-frequency{border-radius:8px!important}
#products.vq-shop-top #velq-checkout .vqs-saving-summary{margin:11px 0 12px!important;gap:3px}
#products.vq-shop-top #velq-checkout .vq-conversion-assurance{margin:11px 0 0!important;gap:8px!important}
#products.vq-shop-top #velq-checkout .vq-conversion-assurance .vq-sequence-trust{justify-content:center;gap:4px 16px;margin:0!important;font-size:12px}
#products.vq-shop-top #velq-checkout .vq-conversion-assurance .vq-conversion-batch{margin:0;padding:9px 0 0;background:transparent;border:0;border-top:1px solid #ededed;border-radius:0;text-align:center;color:#555}
#products.vq-shop-top #velq-checkout .vq-conversion-assurance .vq-conversion-batch strong{font-size:12px}

/* Match the dedicated product page's decision cards and main CTA. */
#velq-checkout :is(.vq-person,.vq-plan){border-radius:var(--vq-option-radius)!important;box-shadow:none!important}
#velq-checkout :is(.vq-person,.vq-plan)[aria-pressed="true"]{border-color:var(--vq-action)!important;background:var(--vq-selected)!important;box-shadow:inset 0 0 0 1px var(--vq-action)!important}
#velq-checkout #vq-frequency{border-radius:8px!important}

/* A shared illustration vocabulary; just one subtle moving accent. */
#velq-subscribe{background:#faf9f8!important}
#velq-subscribe .vqsav-benefits li{border:1px solid #e8e5e3!important;border-radius:16px!important;box-shadow:none!important}
#velq-subscribe .vqsav-icon{background:#fff3f5!important;color:var(--vq-action)!important}
#velq-subscribe .vqsav-berry{width:clamp(78px,10vw,130px)!important;aspect-ratio:320/309;animation:none!important;transform:rotate(var(--berry-angle))}
#velq-subscribe .vqsav-berry-top{left:10px!important;top:10px!important;--berry-lift:4px;animation:vqsav-berry-float 7s ease-in-out infinite!important}
#velq-subscribe .vqsav-berry-bottom{right:10px!important;bottom:10px!important;--berry-lift:0px}
#velq-ready.vq-sequence-close .vq-ready-card-media img,#velq-newsletter .vqtf-newsletter-doodles img{animation:none!important;transform:none!important}
@media(max-width:760px){
  #products.vq-shop-top #velq-checkout .vqs-option{min-height:95px!important;padding-inline:3px!important}
  #products.vq-shop-top #velq-checkout .vq-conversion-assurance .vq-sequence-trust{font-size:11px;gap:4px 10px}
  #velq-subscribe .vqsav-berry{width:62px!important}
  #velq-subscribe .vqsav-berry-top{left:4px!important;top:5px!important}
  #velq-subscribe .vqsav-berry-bottom{right:4px!important;bottom:5px!important}
}
@media(prefers-reduced-motion:reduce){#velq-subscribe .vqsav-berry-top{animation:none!important}}
</style>
CSS;
    $html = substr_replace($html, $css, (int) strripos($html, '</head>'), 0);
    return velq_offer_clarity_20261218($html, $name);
}


/** Offer clarity only: preserve price tables, cart, checkout, analytics, and policies. */
function velq_offer_clarity_20261218(string $html, string $name): string {
    if (!in_array($name, ['home.html', 'product.html'], true) || strpos($html, 'id="velq-offer-clarity-20261218"') !== false) return $html;
    $home = $name === 'home.html';
    $changes = [];
    $initial = ['$3.00', '$2.00', '$1.67'];
    $totals = ['$29.99', '$39.99', '$49.99'];
    for ($n = 1; $n <= 3; $n++) {
        $unit = $initial[$n-1];
        $total = $totals[$n-1];
        if ($home) {
            $changes['<strong data-unit="'.$n.'">'.$total.'</strong><small>total</small>'] =
                '<strong data-unit="'.$n.'">'.$total.'</strong><small class="vq-offer-unit" data-vq-offer-unit="'.$n.'">'.$unit.' / packet</small>';
            $changes['<small>'.($n*10).' servings</small>'] = '<small>'.($n*10).' packets</small>';
        } else {
            $changes['<small id="vq-pack-price-'.$n.'">'.$total.'</small>'] =
                '<small id="vq-pack-price-'.$n.'">'.$total.'</small><small class="vq-offer-unit" data-vq-offer-unit="'.$n.'">'.$unit.' / packet</small>';
        }
    }
    if ($home) {
        $changes += [
            '<p class="vq-conversion-tagline">All in one convenient gummy packet.</p>' => '<p class="vq-conversion-tagline">More nutrition. Less hassle. No mixing or shaker.</p>',
            '<li>Free shipping on orders $49.99+</li></ul><p class="vq-conversion-batch">' => '<li id="vq-offer-shipping">Free shipping on this pack</li><li><a href="/shipping/#refunds">30-day unopened returns</a></li></ul><p class="vq-conversion-batch">',
            <<<'JS'
root.querySelector('[data-unit="'+n+'"]').textContent=money(price);
JS
            => <<<'JS'
root.querySelector('[data-unit="'+n+'"]').textContent=money(price);root.querySelector('[data-vq-offer-unit="'+n+'"]').textContent=money(price/(n*10))+' / packet';
JS
            ,
            'el(\'vqs-add-price\').textContent=money(price);' => 'el(\'vqs-add-price\').textContent=money(price);el(\'vq-offer-shipping\').textContent=price>=49.99?\'Free shipping on this pack\':\'Free shipping on orders $49.99+\';el(\'vqs-frequency\').value=String(state.freq);',
            'draw();drawCart()})();' => 'draw();drawCart();window.addEventListener(\'pageshow\',()=>{draw();drawCart()})})();',
            'Meet your new daily fuel — save up to 38% with subscription.' => 'Save up to 38% with subscription.',
        ];
    } else {
        $changes += [
            '<p class="vq-intro">Choose a pack and save up to 38% when you subscribe.</p>' => '<p class="vq-intro">Choose your pack. Save up to 38% with flexible refills.</p>',
            '<li>Free shipping on eligible orders</li><li>Skip or cancel subscriptions anytime</li>' => '<li id="vq-offer-shipping">Free shipping on this order</li><li><a href="/shipping/#refunds">30-day unopened returns</a></li>',
            <<<'JS'
[1,2,3].forEach(function(n){byId('vq-pack-price-'+n).textContent=money(bundlePrice(prices[n],state.plan));});
JS
            => <<<'JS'
[1,2,3].forEach(function(n){var pack=bundlePrice(prices[n],state.plan);byId('vq-pack-price-'+n).textContent=money(pack);root.querySelector('[data-vq-offer-unit="'+n+'"]').textContent=money(pack/(prices[n].packets*state.adults))+' / packet';});
JS
            ,
            'byId(\'vq-add-price\').textContent=money(bundlePrice(c,state.plan)*state.qty);' => 'byId(\'vq-add-price\').textContent=money(bundlePrice(c,state.plan)*state.qty);byId(\'vq-offer-shipping\').textContent=bundlePrice(c,state.plan)*state.qty>=49.99?\'Free shipping on this order\':\'Free shipping on orders $49.99+\';byId(\'vq-frequency\').value=String(state.freq);',
            'draw();drawBag();'."\n".'})();</script>' => 'draw();drawBag();window.addEventListener(\'pageshow\',function(){draw();drawBag();});'."\n".'})();</script>',
        ];
    }
    $changes['<span>Estimated dispatch January 11–17, 2027. Payment due at checkout.</span>'] =
        '<span>Estimated dispatch January 11–17, 2027. Payment due at checkout. Cancel before dispatch for a full refund.</span>';
    $changes['<p>Get a lower price compared with a one-time purchase of the same pack.</p>'] =
        '<p>From $1.67 per packet on the 30-packet subscription.</p>';
    // Exact, unique anchors ensure a future layout/commerce change cannot be partly patched.
    foreach ($changes as $from => $to) {
        if (substr_count($html, $from) !== 1) {
            error_log('Velq offer clarity: anchor changed in '.$name.' near '.substr($from, 0, 90));
            return $html;
        }
    }
    $head = strripos($html, '</head>');
    if ($head === false) return $html;
    $html = strtr($html, $changes);
    $css = <<<'CSS'
<style id="velq-offer-clarity-20261218">
#products.vq-shop-top #velq-checkout .vqs-price .vq-offer-unit{font:600 11px/1.25 Arial,sans-serif!important;color:#555!important;white-space:nowrap}
#products.vq-shop-top #velq-checkout .vqs-option{min-height:98px!important}
#velq-checkout .vq-person .vq-offer-unit{font:600 11px/1.25 Arial,sans-serif!important;color:#555!important;white-space:nowrap;margin-top:3px}
#velq-checkout .vq-conversion-assurance a{color:inherit;text-decoration:underline;text-underline-offset:2px}
#velq-checkout .vq-conversion-assurance a:hover{color:var(--vq-action,#d6002a)}
#products.vq-shop-top #velq-checkout .vq-conversion-assurance .vq-sequence-trust{gap:5px 12px;justify-content:center}
@media(max-width:380px){
  #products.vq-shop-top #velq-checkout .vqs-price .vq-offer-unit,#velq-checkout .vq-person .vq-offer-unit{font-size:10px!important}
}
</style>
CSS;
    return substr_replace($html, $css, (int)strripos($html, '</head>'), 0);
}
