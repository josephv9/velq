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

/* Tiny, accessible, static announcement decorations. Keep the offer and click target unchanged. */
#vq-offer-banner{flex-direction:row;gap:clamp(6px,2vw,12px)}
#vq-offer-banner::before,#vq-offer-banner::after{content:"";display:block;width:clamp(14px,4.3vw,18px);height:clamp(14px,4.3vw,18px);flex:none;background-repeat:no-repeat;background-position:center;background-size:contain;pointer-events:none}
#vq-offer-banner::before{background-image:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22white%22%20stroke-width%3D%221.65%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%3Cpath%20d%3D%22M6%208c-2.8%201.4-2.9%205-.3%208.5%202%202.7%204.4%205.1%206.3%205.1s4.5-2.8%206.5-5.7c2.3-3.4%201.8-6.5-.6-7.8%22%2F%3E%3Cpath%20d%3D%22M12%209C9%206%207.5%208%205%206c2.5-.1%204.5-1.7%205-3%20.1%202.4%201%203.5%202%204.3.9-2%202.7-3.1%205.1-3.2-.9%201.6-1.2%202.5-1.3%203.5%201.2-1%202.4-1.2%203.6-1.1-2.5%202.1-4.1%202.4-7.4%202.5Z%22%2F%3E%3Cpath%20d%3D%22m8.5%2012%20.25%201.1m6.1-1.6-.3%201.1m-2.3%202.1-.15%201.2%22%2F%3E%3C%2Fsvg%3E");transform:rotate(-12deg)}
#vq-offer-banner::after{background-image:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22white%22%20stroke-width%3D%221.65%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%3Cpath%20d%3D%22M12%202.8c.8%205.3%202.8%207.6%208.8%209.2-5.5%201.1-7.9%203.5-8.8%209.2C10.9%2015.8%208.8%2013.5%203.2%2012%208.9%2010.9%2011%208.4%2012%202.8Z%22%2F%3E%3C%2Fsvg%3E");transform:rotate(9deg)}
@media(max-width:340px){#vq-offer-banner{gap:5px;padding-inline:8px}}

/* Carry the same strawberry and sparkle illustrations into the welcome offer. */
#vq-welcome-popup #vqw-title{display:flex;align-items:center;justify-content:center;gap:clamp(7px,2vw,11px);white-space:nowrap}
#vq-welcome-popup #vqw-title::before,#vq-welcome-popup #vqw-title::after{content:"";display:block;width:clamp(18px,6vw,28px);height:clamp(18px,6vw,28px);flex:none;background-repeat:no-repeat;background-position:center;background-size:contain;pointer-events:none}
#vq-welcome-popup #vqw-title::before{background-image:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22%23E4002B%22%20stroke-width%3D%221.65%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%3Cpath%20d%3D%22M6%208c-2.8%201.4-2.9%205-.3%208.5%202%202.7%204.4%205.1%206.3%205.1s4.5-2.8%206.5-5.7c2.3-3.4%201.8-6.5-.6-7.8%22%2F%3E%3Cpath%20d%3D%22M12%209C9%206%207.5%208%205%206c2.5-.1%204.5-1.7%205-3%20.1%202.4%201%203.5%202%204.3.9-2%202.7-3.1%205.1-3.2-.9%201.6-1.2%202.5-1.3%203.5%201.2-1%202.4-1.2%203.6-1.1-2.5%202.1-4.1%202.4-7.4%202.5Z%22%2F%3E%3Cpath%20d%3D%22m8.5%2012%20.25%201.1m6.1-1.6-.3%201.1m-2.3%202.1-.15%201.2%22%2F%3E%3C%2Fsvg%3E");transform:rotate(-13deg)}
#vq-welcome-popup #vqw-title::after{background-image:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22%23E4002B%22%20stroke-width%3D%221.65%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%3Cpath%20d%3D%22M12%202.8c.8%205.3%202.8%207.6%208.8%209.2-5.5%201.1-7.9%203.5-8.8%209.2C10.9%2015.8%208.8%2013.5%203.2%2012%208.9%2010.9%2011%208.4%2012%202.8Z%22%2F%3E%3C%2Fsvg%3E");transform:rotate(10deg)}
@media(max-width:319px){#vq-welcome-popup #vqw-title{font-size:clamp(34px,13vw,42px);gap:5px}#vq-welcome-popup #vqw-title::before,#vq-welcome-popup #vqw-title::after{width:16px;height:16px}}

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
    $html = velq_offer_clarity_20261218($html, $name);
    return velq_cro_layout_20261218($html, $name);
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


/** Conversion layout: less pre-purchase copy, real urgency immediately after the CTA. */
function velq_cro_layout_20261218(string $html, string $name): string {
    if (!in_array($name, ['home.html','product.html'], true) || strpos($html,'id="velq-cro-layout-20261218"') !== false) return $html;
    $home = $name === 'home.html';
    $original = $html;
    $batch = '<p class="vq-conversion-batch"><strong>Limited first production batch</strong><span>Estimated dispatch January 11–17, 2027. Payment due at checkout. Cancel before dispatch for a full refund.</span></p>';
    $newBatch = '<p class="vq-conversion-batch"><strong><span class="vq-cro-dot" aria-hidden="true"></span>Limited first production batch</strong><span>Estimated dispatch January 11–17, 2027. Payment due at checkout. Cancel before dispatch for a full refund.</span></p>';
    if (substr_count($html,$batch)!==1) return $original;
    if ($home) {
        $trust = '<ul class="vq-sequence-trust" aria-label="Purchase benefits"><li>Secure checkout</li><li id="vq-offer-shipping">Free shipping on this pack</li><li><a href="/shipping/#refunds">30-day unopened returns</a></li></ul>';
        $tagline = '<p class="vq-conversion-tagline">More nutrition. Less hassle. No mixing or shaker.</p>';
        $from = '<div class="vq-conversion-assurance">'.$trust.$batch.'</div>';
        if (substr_count($html,$from)!==1 || substr_count($html,$tagline)!==1) return $original;
        $html = str_replace([$from,$tagline],['<div class="vq-conversion-assurance">'.$newBatch.$trust.'</div>',''],$html);
    } else {
        // Keep the approved purchase form and all of its IDs; relocate it into the
        // original hero's copy column instead of a second, repeated product section.
        $pattern = '~(<div class="velq-product-copy">\s*<p class="velq-product-eyebrow">STRAWBERRY · FOUNDING BATCH</p>\s*<h1 id="product-title">.*?</h1>)(.*?)\s*</div>\s*</section>\s*(<section id="velq-checkout" aria-labelledby="vq-checkout-heading">.*?</section>)(?=<dialog id="velq-ingredient-dialog")~s';
        if (preg_match_all($pattern,$html,$m)!==1) return $original;
        $oldCopy = $m[2][0];
        if (strpos($oldCopy,'class="velq-product-disclosure"')===false || strpos($oldCopy,'class="velq-product-cta')===false) return $original;
        $form = $m[3][0];
        $oldHeading = '<h2 id="vq-checkout-heading">Velq Strawberry Gummies</h2>';
        $oldIntro = '<p class="vq-intro">Choose your pack. Save up to 38% with flexible refills.</p>';
        $facts = '<div class="vq-facts"><span>20g protein</span><span>10g prebiotic fiber</span><span>80mg caffeine</span><span>200mg L-theanine</span></div>';
        $billing = '<p class="vq-subsmall">For subscriptions, your first payment is due at checkout and recurring billing follows the selected interval.</p>';
        foreach ([$oldHeading,$oldIntro,$facts,$billing,$batch] as $anchor) {
            if (substr_count($form,$anchor)!==1) return $original;
        }
        $newFacts = '<p class="vq-cro-flavor">Strawberry · Zero sugar</p><ul class="vq-cro-facts"><li><strong>20g</strong> whey protein</li><li><strong>10g</strong> prebiotic fiber</li><li><strong>80mg</strong> caffeine + <strong>200mg</strong> L-theanine</li></ul><p class="vq-cro-disclosure">Formula preview per 10-gummy packet. Refer to the finished label for nutrition and serving directions.</p>';
        $form = str_replace(
            [$oldHeading,$oldIntro,$facts,$billing,$batch,'aria-labelledby="vq-checkout-heading"','<div class="vq-bottom">'],
            ['','',$newFacts,'',$newBatch,'aria-labelledby="product-title"','<p class="vq-subsmall" id="vq-cro-billing">For subscriptions, your first payment is due at checkout and recurring billing follows the selected interval.</p><div class="vq-bottom">'],
            $form
        );
        // Preserve an explicit description for the quantity selector and the original
        // price logic; the purchase button remains a full-width action.
        $form = str_replace('<div class="vq-qty">','<div class="vq-qty" role="group" aria-label="Order quantity">',$form);
        $copyHead = str_replace('<p class="velq-product-eyebrow">STRAWBERRY · FOUNDING BATCH</p>','',$m[1][0]);
        $copyHead = str_replace('Velq Strawberry Protein + Fiber<br><em>Gummies.</em>','Protein, Fiber &amp; Energy Gummies',$copyHead);
        // The existing detailed product-evidence section keeps the full verification
        // qualifications and the site retains its ingredient dialog and wholesale page.
        $html = str_replace($m[0][0],$copyHead.$form.'</div></section>',$html);
        $draw = "byId('vq-frequency-wrap').hidden=state.plan!=='sub';";
        if (substr_count($html,$draw)!==1) return $original;
        $html = str_replace($draw,$draw."byId('vq-cro-billing').hidden=state.plan!=='sub';",$html);
    }
    $css = <<<'CSS'
<style id="velq-cro-layout-20261218">
#velq-checkout .vq-conversion-assurance .vq-conversion-batch,
#products.vq-shop-top #velq-checkout .vq-conversion-assurance .vq-conversion-batch{display:grid;gap:3px;background:#f7f7f5!important;border:1px solid #e9e9e6!important;border-radius:8px!important;padding:10px 12px!important;text-align:center;margin:0!important;line-height:1.4}
#velq-checkout .vq-conversion-batch strong{display:flex;align-items:center;justify-content:center;gap:7px;color:#222!important;font-weight:700}
#velq-checkout .vq-cro-dot{width:7px;height:7px;border-radius:50%;background:#d6002a;display:inline-block;flex:none}
#velq-checkout .vq-conversion-assurance ul{justify-content:center;gap:5px 12px;margin-top:0!important}
.velq-product-detail .velq-product-hero .velq-product-copy #product-title{font:800 clamp(28px,3.4vw,46px)/1.04 Arial,sans-serif!important;letter-spacing:-.038em!important;margin:0 0 10px!important;color:#111}
.velq-product-detail .velq-product-hero .velq-product-copy #velq-checkout{width:100%!important;margin:0!important;max-width:none!important;isolation:isolate}
.velq-product-detail .velq-product-hero .velq-product-copy #velq-checkout .vq-frame{padding:0!important;border:0!important;border-radius:0!important;box-shadow:none!important;background:transparent!important}
#velq-checkout .vq-cro-flavor{font:700 15px/1.35 Arial,sans-serif;color:#333;margin:0 0 9px}
#velq-checkout .vq-cro-facts{display:grid;gap:5px;list-style:none;margin:0 0 10px;padding:0;font:400 14px/1.35 Arial,sans-serif;color:#222}
#velq-checkout .vq-cro-facts li{display:flex;align-items:baseline;flex-wrap:wrap;gap:4px}
#velq-checkout .vq-cro-facts li:before{content:'';display:inline-block;width:6px;height:6px;align-self:center;border-radius:50%;background:#d6002a;margin-right:3px}
#velq-checkout .vq-cro-disclosure{font:400 11px/1.35 Arial,sans-serif;color:#555;margin:0 0 7px}
.velq-product-detail .velq-product-hero #velq-checkout .vq-title{margin:15px 0 8px!important}
.velq-product-detail .velq-product-hero #velq-checkout .vq-person{padding:24px 3px 10px!important;min-width:0!important}
.velq-product-detail .velq-product-hero #velq-checkout .vq-person b{font-size:22px!important;line-height:1.1}
.velq-product-detail .velq-product-hero #velq-checkout .vq-person i{top:5px!important;font-size:8px!important;padding:3px 5px!important}
.velq-product-detail .velq-product-hero #velq-checkout .vq-person small{font-size:14px!important;line-height:1.2}
.velq-product-detail .velq-product-hero #velq-checkout .vq-person .vq-offer-unit{font-size:10.5px!important;line-height:1.2}
.velq-product-detail .velq-product-hero #velq-checkout .vq-note{margin:6px 0 10px;font-size:11px}
.velq-product-detail .velq-product-hero #velq-checkout .vq-plans{gap:8px}
.velq-product-detail .velq-product-hero #velq-checkout .vq-plan .vq-plan-body{padding:10px!important;gap:8px!important}
.velq-product-detail .velq-product-hero #velq-checkout .vq-plan-detail strong{font-size:15px!important}
.velq-product-detail .velq-product-hero #velq-checkout .vq-plan-price b{font-size:21px!important}
.velq-product-detail .velq-product-hero #velq-checkout .vq-frequency{margin:10px 0 0!important}
.velq-product-detail .velq-product-hero #velq-checkout #vq-cro-billing{margin:8px 0 0!important;text-align:left;font-size:11px;line-height:1.35}
#velq-checkout #vq-cro-billing[hidden]{display:none!important}
.velq-product-detail .velq-product-hero #velq-checkout .vq-bottom{display:grid;grid-template-columns:1fr;gap:8px;margin:10px 0 0}
.velq-product-detail .velq-product-hero #velq-checkout .vq-qty{width:110px;min-height:34px;justify-self:start}
.velq-product-detail .velq-product-hero #velq-checkout #vq-add{width:100%;min-height:52px;font-size:15px}
@media(max-width:380px){.velq-product-detail .velq-product-hero #velq-checkout .vq-person .vq-offer-unit{font-size:10px!important}.velq-product-detail .velq-product-hero #velq-checkout .vq-plan-detail strong{font-size:14px!important}}
</style>
CSS;
    if (stripos($html,'</head>')===false) return $original;
    return substr_replace($html,$css,(int)strripos($html,'</head>'),0);
}
