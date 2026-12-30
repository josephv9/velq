<?php
declare(strict_types=1);
require_once __DIR__ . '/current-storefront-extension.php';

// Serve only the approved launch files from private hosting storage.
// Keep these routes in the repository so routine contact/legal page changes cannot revert the launch.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pages = [
    '/' => 'home.html',
    '/products/strawberry-protein-fiber-gummies' => 'product.html',
    '/shipping' => 'shipping.html',
    '/refund' => 'refund.html',
    '/terms' => 'terms.html',
];
$images = [
    '/__velq_gallery_hero_20261216.webp',
    '/__velq_gallery_bag_20261216.webp',
    '/__velq_goals_recovery_v1.webp',
    '/__velq_goals_social_v1.webp',
    '/__velq_goals_energy_v1.webp',
    '/__velq_floating_strawberry_v4.webp',
];
$normalized = preg_replace('~/index\.html$~', '', $path) ?? $path;
$normalized = rtrim($normalized, '/') ?: '/';
$isImage = in_array($path, $images, true);
$name = $isImage ? ltrim($path, '/') : ($pages[$normalized] ?? '');

// The legacy global auto-prepend output filter must never rewrite the approved storefront or image bytes.
while (ob_get_level() > 0 && @ob_end_clean()) {}
header('X-Content-Type-Options: nosniff');
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
if ($name === '') {
    http_response_code(404);
    exit;
}
$release = dirname(__DIR__) . '/private/launch-release-20261216';
$file = $release . '/' . $name;
// Preserve the legacy photo routes for other pages and bookmarks while using
// fresh URLs for the current product gallery to avoid stale browser caches.
$galleryHero = '/assets/velq-gallery-hero-20261229-6684f507.webp';
$galleryBag = '/assets/velq-gallery-bag-20261229-279e6100.webp';
$galleryPouch = '/assets/velq-gallery-pouch-20261229-395acf8a.webp';
$galleryReplacements = [
    '/__velq_gallery_hero_20261216.webp' => $galleryHero,
    '/__velq_gallery_bag_20261216.webp' => $galleryBag,
    'https://cdn.shopify.com/s/files/1/0723/8372/5647/files/IMG_5278.png?v=1797288249&amp;width=160' => $galleryPouch,
    'https://cdn.shopify.com/s/files/1/0723/8372/5647/files/IMG_5278.png?v=1797288249&width=160' => $galleryPouch,
    'https://cdn.shopify.com/s/files/1/0723/8372/5647/files/IMG_5278.png?v=1797288249' => $galleryPouch,
];
if ($isImage && isset($galleryReplacements[$path])) {
    $replacement = __DIR__ . $galleryReplacements[$path];
    if (is_file($replacement) && is_readable($replacement)) $file = $replacement;
}
if (!is_file($file) || !is_readable($file)) {
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'This page is temporarily unavailable.';
    exit;
}
header('Content-Type: ' . ($isImage ? 'image/webp' : 'text/html; charset=utf-8'));
header('Cache-Control: ' . ($isImage ? 'public, max-age=86400' : 'no-cache, must-revalidate'));
if ($method === 'GET') {
    // Add first-party storefront enhancements to the approved page HTML.
    if (!$isImage && in_array($name, ['home.html', 'product.html'], true)) {
        $html = file_get_contents($file);
        if (is_string($html)) {
            $welcomeAvailable = is_file(__DIR__ . '/assets/velq-welcome10-white-v2.js')
                && is_file(__DIR__ . '/assets/velq-welcome10-white-v2.css');
            $styles = '';
            if ($welcomeAvailable) {
                $styles .= '<link rel="stylesheet" href="/assets/velq-welcome10-white-v2.css?v=20261217-teaser">';
            }
            if (is_file(__DIR__ . '/assets/velq-gallery-fullsize-20261217.css')) {
                $styles .= '<link rel="stylesheet" href="/assets/velq-gallery-fullsize-20261217.css?v=2">';
            }
            $headEnd = strripos($html, '</head>');
            if ($headEnd !== false && $styles !== '') {
                $html = substr_replace($html, $styles, $headEnd, 0);
            }
            $bodyEnd = strripos($html, '</body>');
            if ($bodyEnd !== false && $welcomeAvailable) {
                $html = substr_replace($html, '<script src="/assets/velq-welcome10-white-v2.js?v=20261217-brand-logo" defer></script>', $bodyEnd, 0);
                // Both approved product pages use this exact cart handoff. Preserve their
                // existing cart state, validation, analytics and redirect; only add the offer.
                $html = str_replace(
                    "headers:{'Content-Type':'application/json'},body:JSON.stringify(items)",
                    "headers:window.VelqWelcomeOffer ? window.VelqWelcomeOffer.checkoutHeaders(items) : {'Content-Type':'application/json'},body:JSON.stringify(items)",
                    $html
                );
                $html = str_replace(
                    "if(response.ok&&data.url){msg.textContent='Opening Shopify checkout…';",
                    "if(response.ok&&data.url){if(data.welcomeStatus==='unavailable'&&!window.confirm('We could not attach VELQ10 automatically. Continue to checkout and enter the code there?')){msg.textContent='Your welcome code is saved. Please try again.';return}msg.textContent='Opening Shopify checkout…';",
                    $html
                );
            }
            require_once __DIR__ . '/velq-conversion-20261217.php';
            $html = velq_conversion_20261217($html, $name);
            require_once __DIR__ . '/velq-home-sequence-20261217.php';
            $html = velq_home_sequence_20261217($html, $name);
            require_once __DIR__ . '/velq-visual-polish-20261217.php';
            $html = velq_visual_polish_20261217($html, $name);

            // Explicit, optional cart upgrade: replace only a compatible 1- or 2-bag selection.
            // Preserve the approved checkout handoff and the authoritative storefront prices.
            $upgradeJs = <<<'VELQ_UPGRADE_JS'
(function(items,isHome,price,redraw){
  // Only offer an explicit switch from eligible one-time selections.
  if(!items.length||!Number.isFinite(price)||price<=0)return;
  if(!items.every(function(x){
    var n=isHome?Number(x.n):Number(x.packets)/10;
    return x.plan==='once'&&(isHome||x.adults===1)&&[1,2].includes(n)&&Number.isInteger(x.qty)&&x.qty>0&&Number.isFinite(x.price)&&x.price>0;
  }))return;
  var bags=items.reduce(function(sum,x){return sum+(isHome?Number(x.n):Number(x.packets)/10)*x.qty;},0);
  if(bags!==1&&bags!==2)return;
  var currentCents=items.reduce(function(sum,x){return sum+Math.round(x.price*100)*x.qty;},0);
  var offerCents=Math.round(price*100),difference=offerCents-currentCents;
  var current=currentCents/100,freq=30;
  var block=document.createElement('section');block.className='vq-cart-best-value';block.setAttribute('aria-label','Upgrade to 3 bags and subscribe');
  var title=document.createElement('strong');title.textContent='Upgrade to 3 Bags & Subscribe';
  var comparison=document.createElement('div');comparison.className='vq-cart-best-value-compare';
  function addRow(label,amount,isOffer){
    var row=document.createElement('div');row.className=isOffer?'vq-cart-best-value-row is-offer':'vq-cart-best-value-row';
    var name=document.createElement('span');name.textContent=label;
    var value=document.createElement('b');value.textContent=money(amount);
    row.append(name,value);comparison.append(row);
  }
  addRow(bags+' '+(bags===1?'bag':'bags')+' · One-time ('+(bags*10)+' packets)',current,false);
  addRow('3 bags · Subscription (30 packets)',price,true);
  var saving=document.createElement('p');saving.className='vq-cart-best-value-saving';
  var more=bags===1?'Get 3× the product':'Get 50% more product';
  saving.textContent=more+(difference>0?' for '+money(difference/100)+' more':difference<0?' and pay '+money(-difference/100)+' less':' for the same price')+'.';
  var desc=document.createElement('p');desc.textContent=money(price/30)+' per packet · Free shipping on eligible orders.';
  var label=document.createElement('label');label.textContent='Deliver every ';
  var select=document.createElement('select');select.setAttribute('aria-label','Subscription delivery frequency');
  [30,60,90].forEach(function(days){var option=document.createElement('option');option.value=String(days);option.textContent=days+' days';select.append(option);});
  select.value=String(freq);select.addEventListener('change',function(){freq=Number(select.value);refresh();});label.append(select);
  var terms=document.createElement('p');terms.className='vq-cart-best-value-terms';
  var button=document.createElement('button');button.type='button';button.className='vq-cart-best-value-btn';
  function refresh(){terms.textContent=money(price)+' due today, then '+money(price)+' every '+freq+' days until canceled. Replaces your current selection. Skip or cancel anytime.';button.textContent='Upgrade to 3 Bags & Subscribe — '+money(price);}
  refresh();
  button.addEventListener('click',function(){
    if(![30,60,90].includes(freq))return;
    var next=isHome?{n:3,qty:1,plan:'sub',freq:freq,price:price}:{people:3,adults:1,packets:30,qty:1,plan:'sub',freq:freq,price:price};
    items.splice(0,items.length,next);redraw();
    var status=document.getElementById('vq-shop-status');if(status)status.textContent='Your bag has been updated to the 3-bag subscription.';
  });
  block.append(title,comparison,saving,desc,label,terms,button);list.append(block);
})
VELQ_UPGRADE_JS;
            $upgradeMarker = $name === 'home.html'
                ? "el('vq-cart-total').textContent=money(state.cart.reduce"
                : "byId('vq-cart-total').textContent=money(total())";
            $upgradeArguments = $name === 'home.html'
                ? '(state.cart,true,p.sub[2],drawCart);'
                : "(state.bag,false,prices[3].sub,drawBag);";
            if (substr_count($html, $upgradeMarker) === 1) {
                $html = str_replace($upgradeMarker, $upgradeJs . $upgradeArguments . $upgradeMarker, $html);
                $upgradeStyle = <<<'VELQ_UPGRADE_CSS'
<style id="velq-cart-best-value-style">#vq-cart-drawer .vq-cart-best-value{margin:14px 0 4px;padding:15px;border:1px solid #ead4d7;background:#fff5f5;border-radius:12px;color:#151515;display:grid;gap:9px}#vq-cart-drawer .vq-cart-best-value strong{font-size:16px;font-weight:750}#vq-cart-drawer .vq-cart-best-value p{margin:0;font-size:13px;line-height:1.45}#vq-cart-drawer .vq-cart-best-value-compare{display:grid;gap:5px;padding:9px 0;border-top:1px solid #ead4d7;border-bottom:1px solid #ead4d7}#vq-cart-drawer .vq-cart-best-value-row{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:8px;font-size:13px;line-height:1.3}#vq-cart-drawer .vq-cart-best-value-row b{white-space:nowrap;font-variant-numeric:tabular-nums}#vq-cart-drawer .vq-cart-best-value-row.is-offer{color:#275a38;font-weight:700}#vq-cart-drawer .vq-cart-best-value-saving{color:#275a38;font-weight:700}#vq-cart-drawer .vq-cart-best-value .vq-cart-best-value-terms{font-size:12px;color:#555}#vq-cart-drawer .vq-cart-best-value label{font-size:13px;display:flex;align-items:center;gap:8px}#vq-cart-drawer .vq-cart-best-value select{flex:1;padding:8px;border:1px solid #bdbdbd;border-radius:6px;background:#fff;color:#111}#vq-cart-drawer .vq-cart-best-value button.vq-cart-best-value-btn{border:0;border-radius:8px;padding:13px 10px;color:#fff;background:#181818;font-size:14px;font-weight:700;text-decoration:none;min-height:44px;width:100%;cursor:pointer}#vq-cart-drawer .vq-cart-best-value button:focus-visible{outline:2px solid #a11c30;outline-offset:3px}</style>
VELQ_UPGRADE_CSS;
                $headEnd = strripos($html, '</head>');
                if ($headEnd !== false) $html = substr_replace($html, $upgradeStyle, $headEnd, 0);
            } else {
                error_log('Velq cart upgrade: approved cart signature changed in ' . $name);
            }
            // Conversion improvements: use existing price variables and cart subtotal,
            // never change prices, selling plans, discounts, or the checkout payload.
            $home = $name === 'home.html';
            $ctaFrom = $home
                ? "el('vqs-add-label').textContent=isSub?'Subscribe & save':'Add to bag';"
                : "byId('vq-add-label').textContent=state.plan==='sub'?'Subscribe & save':'Add to bag';";
            $ctaTo = $home
                ? "el('vqs-add-label').textContent=isSub&&once>sub?'Subscribe & save '+Math.round((1-sub/once)*100)+'%':(isSub?'Subscribe & save':'Add to bag');"
                : "byId('vq-add-label').textContent=state.plan==='sub'&&bundlePrice(c,'once')>bundlePrice(c,'sub')?'Subscribe & save '+Math.round((1-bundlePrice(c,'sub')/bundlePrice(c,'once'))*100)+'%':(state.plan==='sub'?'Subscribe & save':'Add to bag');";
            if (substr_count($html, $ctaFrom) === 1) {
                $html = str_replace($ctaFrom, $ctaTo, $html);
                if ($home) {
                    $stickyFrom = "el('vqs-sticky-label').textContent=isSub?'Subscribe & save':'Add to bag';";
                    if (substr_count($html, $stickyFrom) === 1) {
                        $html = str_replace($stickyFrom, "el('vqs-sticky-label').textContent=el('vqs-add-label').textContent;", $html);
                    }
                }
            } else {
                error_log('Velq CRO: purchase label marker changed in ' . $name);
            }

            // A compact, accessible shipping progress indicator. Calculate in cents
            // to avoid a false shortfall at exactly $49.99.
            $shippingJs = <<<'VELQ_SHIPPING_JS'
(function(list,subtotal){
  var threshold=4999,cents=Math.max(0,Math.round(subtotal*100));
  if(!list||!Number.isFinite(cents))return;
  var block=document.getElementById('vq-cart-shipping');
  if(!block){
    block=document.createElement('section');block.id='vq-cart-shipping';block.className='vq-cart-shipping';
    block.setAttribute('aria-label','Free shipping progress');
    var text=document.createElement('div');text.className='vq-cart-shipping-message';text.setAttribute('aria-live','polite');
    var bar=document.createElement('progress');bar.max=threshold;bar.setAttribute('aria-label','Progress toward free shipping');
    var note=document.createElement('small');note.textContent='Eligible orders only. Final shipping is confirmed at checkout.';
    block.append(text,bar,note);list.parentNode.insertBefore(block,list);
  }
  block.hidden=cents===0;
  var reached=cents>=threshold,remaining=Math.max(0,threshold-cents);
  block.classList.toggle('is-complete',reached);
  var message=reached?'Free shipping threshold reached':'Add '+money(remaining/100)+' more for free shipping';
  var text=block.querySelector('.vq-cart-shipping-message');
  if(text.textContent!==message)text.textContent=message;
  block.querySelector('progress').value=Math.min(cents,threshold);
})
VELQ_SHIPPING_JS;
            $shippingArguments = $home
                ? '(list,state.cart.reduce((s,x)=>s+x.price*x.qty,0));'
                : '(list,total());';
            if (substr_count($html, $upgradeMarker) === 1) {
                $html = str_replace($upgradeMarker, $shippingJs . $shippingArguments . $upgradeMarker, $html);
            } else {
                error_log('Velq CRO: cart subtotal marker changed in ' . $name);
            }

            // Thumbnail images use Shopify CDN's small rendition; selected images
            // still use the original full-resolution URL for both gallery and zoom.
            $galleryFrom = 'main.src=im.src;main.alt=t.getAttribute(\'aria-label\');zoom.src=im.src;';
            $galleryTo = 'var full=im.src;try{var u=new URL(full);if(u.hostname===\'cdn.shopify.com\'){u.searchParams.delete(\'width\');full=u.href}}catch(e){}main.src=full;main.alt=t.getAttribute(\'aria-label\');zoom.src=full;';
            if (substr_count($html, $galleryFrom) === 1) {
                $html = str_replace($galleryFrom, $galleryTo, $html);
                $thumbFiles = [
                    'C5AC28F5-9935-4F1F-A88D-E50484BA4EB9.png?v=1797288256',
                    'D14C1D06-BDFF-46E1-BEED-14B6431C8F4D.png?v=1797288255',
                    'IMG_5278.png?v=1797288249',
                    'IMG_5284.jpg?v=1797288274',
                    '7ED9B204-3C0E-4221-97AF-6F605B202BA7.png?v=1797288251',
                ];
                foreach ($thumbFiles as $thumb) {
                    $url = 'https://cdn.shopify.com/s/files/1/0723/8372/5647/files/' . $thumb;
                    foreach (['"', '\\"'] as $quote) {
                        $from = 'src=' . $quote . $url . $quote . ' width=' . $quote . '130' . $quote;
                        $to = 'src=' . $quote . $url . '&amp;width=160' . $quote . ' width=' . $quote . '130' . $quote;
                        $html = str_replace($from, $to, $html);
                    }
                }
                $html = str_replace(
                    "image.src='https://cdn.shopify.com/s/files/1/0723/8372/5647/files/19CDE9A4-0BBF-4881-ABCA-2231EEFF5BB6.png?v=1797288248';",
                    "image.src='https://cdn.shopify.com/s/files/1/0723/8372/5647/files/19CDE9A4-0BBF-4881-ABCA-2231EEFF5BB6.png?v=1797288248&width=160';",
                    $html
                );
            } else {
                error_log('Velq CRO: gallery signature changed in ' . $name);
            }

            // Make benefits tangible without adding another section or changing the SEO H1.
            if ($home) {
                $html = preg_replace('~(<h2\b[^>]*\bid="vqg-title"[^>]*>).*?(</h2>)~is', '$1Made for busy days.$2', $html, 1) ?? $html;
            } else {
                $html = str_replace(
                    ['READY TO MAKE <span>VELQ YOUR ROUTINE?</span>', 'All the good stuff, without the complicated routine. Just grab your strawberry gummies and go.'],
                    ['More nutrition. <span>Less hassle.</span>', 'Protein, fiber and caffeine in a portable strawberry gummy packet. No mixing or shaker.'],
                    $html
                );
            }

            $croStyle = <<<'VELQ_CRO_CSS'
<style id="velq-cro-20261221">
#vq-cart-drawer .vq-cart-shipping{display:grid;gap:6px;flex:none;margin:0;padding:14px 20px;background:#fafafa;border-bottom:1px solid #e9e9e9;color:#242424;text-align:left}
#vq-cart-drawer .vq-cart-shipping[hidden]{display:none!important}
#vq-cart-drawer .vq-cart-shipping-message{font-size:13px;line-height:1.35;font-weight:700}
#vq-cart-drawer .vq-cart-shipping small{font-size:11px;line-height:1.35;color:#666}
#vq-cart-drawer .vq-cart-shipping progress{width:100%;height:6px;border:0;border-radius:20px;overflow:hidden;background:#e8e8e8;appearance:none;-webkit-appearance:none;accent-color:#b71c36}
#vq-cart-drawer .vq-cart-shipping progress::-webkit-progress-bar{background:#e8e8e8;border-radius:20px}
#vq-cart-drawer .vq-cart-shipping progress::-webkit-progress-value{background:#b71c36;border-radius:20px}
#vq-cart-drawer .vq-cart-shipping progress::-moz-progress-bar{background:#b71c36;border-radius:20px}
#vq-cart-drawer .vq-cart-shipping.is-complete progress::-webkit-progress-value{background:#346b47}
#vq-cart-drawer .vq-cart-shipping.is-complete progress::-moz-progress-bar{background:#346b47}
#vq-cart-drawer .vq-cart-shipping.is-complete .vq-cart-shipping-message{color:#275a38}
#velq-checkout #vqs-add-label,#velq-checkout #vq-add-label{white-space:normal}
@media(max-width:380px){#velq-checkout #vqs-add,#velq-checkout #vq-add{font-size:14px!important}#vqs-sticky-label{font-size:12px!important}}
</style>
VELQ_CRO_CSS;
            $headEnd = strripos($html, '</head>');
            if ($headEnd !== false) $html = substr_replace($html, $croStyle, $headEnd, 0);

            echo strtr(velq_launch_navigation(velq_launch_gallery_preload($html, $name)), $galleryReplacements);
        } else {
            readfile($file);
        }
    } elseif (!$isImage) {
        $html = file_get_contents($file);
        if (is_string($html)) echo velq_launch_navigation($html);
        else readfile($file);
    } else {
        readfile($file);
    }
}
