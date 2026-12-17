<?php
declare(strict_types=1);

/** Homepage-only purchase clarity and page sequence, applied after the base conversion enhancements. */
function velq_home_sequence_20261217(string $html, string $name): string {
    if ($name !== 'home.html') return $html;
    if (strpos($html, 'id="velq-how-it-works"') !== false) return $html;

    $trustOriginal = '<ul aria-label="Purchase benefits"><li>Secure Shopify checkout</li><li>Free shipping on eligible orders</li><li>Skip or cancel subscriptions anytime</li></ul>';
    $trust = '<ul class="vq-sequence-trust" aria-label="Purchase benefits"><li>Secure checkout</li><li>Free shipping on eligible orders</li><li>Skip or cancel subscriptions anytime</li></ul>';
    $packAnchor = '<div class="vqs-bundle-heading"><span>Choose your pack</span></div>';
    $goalsAnchor = '<section id="velq-goals" aria-labelledby="vqg-title">';
    $comparisonAnchor = '<section id="velq-comparison" aria-labelledby="vqcmp-title">';
    $oldFinal = '~<section id="velq-ready" class="vq-ready" aria-labelledby="vq-ready-heading">.*?</section>~s';
    $endMain = '</main>';

    // Fail closed to the existing rendered home if the private release changes.
    foreach ([$trustOriginal, $packAnchor, $goalsAnchor, $comparisonAnchor, $endMain] as $anchor) {
        if (substr_count($html, $anchor) !== 1) {
            error_log('Velq home sequence: source anchor changed; preserving existing page.');
            return $html;
        }
    }
    if (preg_match_all($oldFinal, $html) !== 1 || strripos($html, '</head>') === false) return $html;

    $steps = <<<'HTML'
<section id="velq-how-it-works" class="vq-sequence-section" aria-labelledby="vq-sequence-steps-title">
  <div class="vq-sequence-inner">
    <h2 id="vq-sequence-steps-title">Your routine, simplified.</h2>
    <ol class="vq-sequence-steps">
      <li><svg class="vq-sequence-step-icon" data-step-icon="cart" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><path d="M2.5 3.5h3l2.4 10.2h10.9l2.2-7H6.2M8 13.7l-1 3h12"/><circle cx="9" cy="20" r="1.35"/><circle cx="18" cy="20" r="1.35"/></svg><div><h3>Choose your pack</h3><p>10, 20 or 30 packets.</p></div></li>
      <li><svg class="vq-sequence-step-icon" data-step-icon="delivery" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><path d="M3 5.5h11v11H9M3 16.5h2M14 9h4.5l3 4v3.5H20M14 16.5h2"/><circle cx="7" cy="17.5" r="2"/><circle cx="18" cy="17.5" r="2"/><path d="M2 9h5M1.5 12h5"/></svg><div><h3>Delivered to you</h3><p>Straight to your door.</p></div></li>
      <li><svg class="vq-sequence-step-icon" data-step-icon="smile" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="9.5"/><path d="M8.5 9.2h.01M15.5 9.2h.01M8.1 13.1q3.9 5 7.8 0"/></svg><div><h3>Grab &amp; go</h3><p>No mixing. No shaker.</p></div></li>
    </ol>
  </div>
</section>
HTML;

    $included = <<<'HTML'
<section id="velq-whats-included" class="vq-sequence-section" aria-labelledby="vq-sequence-included-title">
  <div class="vq-sequence-inner">
    <h2 id="vq-sequence-included-title">What's included</h2>
    <div class="vq-sequence-included">
      <figure>
        <img src="/__velq_gallery_bag_20261216.webp" width="1254" height="1254" loading="lazy" decoding="async" alt="Velq strawberry gummies 10-pack bag">
        <figcaption><h3>1 bag</h3><p>10 individually wrapped packets</p></figcaption>
      </figure>
      <figure>
        <img src="https://cdn.shopify.com/s/files/1/0723/8372/5647/files/IMG_5278.png?v=1797288249" width="1254" height="1254" loading="lazy" decoding="async" alt="Individual Velq strawberry gummy packet">
        <figcaption><h3>1 packet</h3><p>10 strawberry gummies</p></figcaption>
      </figure>
      <div class="vq-sequence-nutrition">
        <h3>In every packet</h3>
        <dl><div><dt>Protein</dt><dd>20g</dd></div><div><dt>Prebiotic fiber</dt><dd>10g</dd></div><div><dt>Caffeine</dt><dd>80mg</dd></div><div><dt>L-theanine</dt><dd>200mg</dd></div><div><dt>Sugar</dt><dd>0g</dd></div></dl>
        <p>Current formula; refer to the finished label. Contains milk.</p>
      </div>
    </div>
  </div>
</section>
HTML;

    $final = <<<'HTML'
<section id="velq-ready" class="vq-sequence-section vq-sequence-close" aria-labelledby="vq-ready-heading">
  <div class="vq-sequence-inner">
    <h2 id="vq-ready-heading">More nutrition. Less hassle.</h2>
    <p>Protein, fiber and energy in one convenient gummy packet.</p>
    <a href="#velq-checkout" class="vq-sequence-cta">Shop Velq <span aria-hidden="true">→</span></a>
    <ul class="vq-sequence-trust" aria-label="Purchase benefits"><li>Secure checkout</li><li>Free shipping on eligible orders</li><li>Skip or cancel subscriptions anytime</li></ul>
  </div>
</section>
HTML;

    $html = str_replace($trustOriginal, '', $html);
    $html = str_replace($packAnchor, $trust . $packAnchor, $html);
    $html = str_replace($goalsAnchor, $steps . $goalsAnchor, $html);
    // Keep the comparison table directly after the benefits; the contents section is intentionally omitted.
    $html = preg_replace($oldFinal, '', $html, 1);
    $html = str_replace($endMain, $final . $endMain, $html);

    $css = <<<'CSS'
<style id="velq-home-sequence-20261217">
#velq-checkout .vq-sequence-trust,.vq-sequence-close .vq-sequence-trust{display:flex;flex-wrap:wrap;align-items:center;list-style:none;margin:8px 0 10px;padding:0;gap:5px 12px;color:#343434;font-size:11.5px;line-height:1.35}
#velq-checkout .vq-sequence-trust li,.vq-sequence-close .vq-sequence-trust li{display:flex;align-items:baseline;gap:4px;margin:0;padding:0}
#velq-checkout .vq-sequence-trust li:before,.vq-sequence-close .vq-sequence-trust li:before{content:'✓';color:#42623e;font-weight:700}
#products.vq-shop-top #velq-checkout .vq-conversion-assurance{gap:0;margin-top:9px}
#products.vq-shop-top #velq-checkout .vqs-ingredient-link{margin-bottom:2px}
#products.vq-shop-top #velq-checkout .vqs-description{margin-bottom:6px}
#products.vq-shop-top #velq-checkout .vqs-quick-benefits{margin-bottom:5px}
#products.vq-shop-top #velq-checkout .vqs-bundle-heading{margin-top:8px}
.vq-sequence-section{box-sizing:border-box;width:100%;max-width:none;background:#fff;color:#171717;margin:0;padding:clamp(28px,4.5vw,58px) clamp(16px,4vw,44px);border:0}
.vq-sequence-inner{width:100%;max-width:1160px;margin:0 auto}
.vq-sequence-section h2{font:700 clamp(26px,3.5vw,42px)/1.12 inherit; font-family:inherit;font-size:clamp(26px,3.5vw,42px);font-weight:750;line-height:1.12;letter-spacing:-.04em;text-align:center;margin:0 0 24px;color:#171717}
.vq-sequence-section h3{font-family:inherit;font-size:clamp(15px,1.7vw,20px);font-weight:700;line-height:1.25;margin:0 0 5px;letter-spacing:-.025em;color:#171717}
.vq-sequence-section p{color:#555;font-size:clamp(12px,1.3vw,15px);line-height:1.45;margin:0}
#velq-how-it-works{background:#f8f7f6;border-top:1px solid #eee;border-bottom:1px solid #eee}
.vq-sequence-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));list-style:none;padding:0;margin:0;gap:clamp(12px,3vw,34px)}
.vq-sequence-steps li{display:flex;flex-direction:column;min-width:0;align-items:center;justify-content:flex-start;gap:11px;margin:0;padding:4px 0;text-align:center}
.vq-sequence-step-icon{display:block;flex:none;width:36px;height:36px;color:#171717}
.vq-sequence-included{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) minmax(0,1fr);align-items:stretch;gap:clamp(10px,2vw,24px)}
.vq-sequence-included figure{display:flex;flex-direction:column;min-width:0;overflow:hidden;margin:0;border:1px solid #e7e5e3;border-radius:12px;background:#fff}
.vq-sequence-included figure img{display:block;width:100%;height:auto;aspect-ratio:1;object-fit:cover;background:#f8f7f6}
.vq-sequence-included figcaption{padding:14px;text-align:center}
.vq-sequence-nutrition{display:flex;flex-direction:column;justify-content:center;min-width:0;border:1px solid #e7e5e3;border-radius:12px;background:#f8f7f6;padding:clamp(16px,2.5vw,30px)}
.vq-sequence-nutrition h3{font-size:clamp(19px,2vw,25px);margin-bottom:13px}
.vq-sequence-nutrition dl{margin:0 0 12px;padding:0}
.vq-sequence-nutrition dl div{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 0;border-bottom:1px solid #e3dfdc}
.vq-sequence-nutrition dt{font-weight:500;font-size:14px;line-height:1.3}
.vq-sequence-nutrition dd{font-weight:750;font-size:20px;line-height:1.2;margin:0;white-space:nowrap}
.vq-sequence-nutrition p{font-size:11px}
#velq-ready.vq-sequence-close{background:#f7f6f4;text-align:center;padding:clamp(34px,5vw,72px) 16px;border-top:1px solid #ebe8e6}
#velq-ready.vq-sequence-close h2{font-size:clamp(28px,3.5vw,44px)!important;line-height:1.12!important;text-align:center!important;letter-spacing:-.04em!important;max-width:none!important;margin:0 0 10px!important}
@media(min-width:761px){
  #products.vq-shop-top #velq-checkout .vqs-option{min-height:100px!important;padding:9px 8px 21px!important;gap:4px!important}
  #products.vq-shop-top #velq-checkout .vqs-purchase{margin-top:9px!important;margin-bottom:6px!important}
  #products.vq-shop-top #velq-checkout .vqs-choice{padding-top:8px!important;padding-bottom:8px!important}
  #products.vq-shop-top #velq-checkout #vqs-frequency-wrap{padding-top:7px!important;padding-bottom:7px!important}
  #products.vq-shop-top #velq-checkout .vqs-saving-summary{margin-top:8px!important;margin-bottom:8px!important}
}
.vq-sequence-close p{margin-bottom:20px;font-size:15px}
.vq-sequence-close .vq-sequence-cta{display:inline-flex;justify-content:center;align-items:center;gap:12px;min-height:48px;width:min(350px,100%);padding:13px 20px;background:#171717;color:white;border-radius:28px;font-size:16px;font-weight:700;text-decoration:none}
.vq-sequence-close .vq-sequence-cta:hover{background:#333}
.vq-sequence-close .vq-sequence-cta:focus-visible{outline:3px solid #a71834;outline-offset:3px}
.vq-sequence-close .vq-sequence-trust{justify-content:center;margin:14px auto 0}
@media(max-width:760px){
  .vq-sequence-steps{gap:10px}
  .vq-sequence-steps li{flex-direction:column;align-items:center;justify-content:flex-start;text-align:center;gap:8px;padding:0}
  .vq-sequence-step-icon{width:32px;height:32px}
  .vq-sequence-steps h3{font-size:14px}
  .vq-sequence-steps p{font-size:12px}
  .vq-sequence-included{grid-template-columns:repeat(2,minmax(0,1fr))}
  .vq-sequence-nutrition{grid-column:1/-1}
  .vq-sequence-included figcaption{padding:10px 6px}
  .vq-sequence-included figcaption p{font-size:12px}
  .vq-sequence-nutrition dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 16px}
  .vq-sequence-nutrition dl div{padding:7px 0}
  .vq-sequence-nutrition dd{font-size:18px}
  #velq-checkout .vq-sequence-trust{font-size:11px;gap:4px 9px}
}
</style>
CSS;
    return substr_replace($html, $css, (int) strripos($html, '</head>'), 0);
}
