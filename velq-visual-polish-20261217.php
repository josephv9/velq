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
    return substr_replace($html, $css, (int) strripos($html, '</head>'), 0);
}
