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
  if(!items.length||!Number.isFinite(price)||price<=0)return;
  var first=items[0], plan=first.plan, firstFreq=Number(first.freq);
  if(!['once','sub'].includes(plan)||!items.every(function(x){return x.plan===plan&&(plan!=='sub'||Number(x.freq)===firstFreq)&&(isHome||x.adults===1)&&Number.isInteger(x.qty)&&x.qty>0}))return;
  var bags=items.reduce(function(sum,x){return sum+(isHome?Number(x.n):Number(x.packets)/10)*x.qty;},0);
  if(bags!==1&&bags!==2)return;
  var freq=[30,60,90].includes(firstFreq)?firstFreq:30;
  var block=document.createElement('section');block.className='vq-cart-best-value';block.setAttribute('aria-label','Best-value subscription offer');
  var title=document.createElement('strong');title.textContent='Get more for your money';
  var desc=document.createElement('p');desc.textContent='3 bags · 30 packets · '+money(price/30)+' per packet. Our lowest price per packet.';
  var terms=document.createElement('p');terms.className='vq-cart-best-value-terms';
  var button=document.createElement('button');button.type='button';button.className='vq-cart-best-value-btn';
  function refresh(){terms.textContent=money(price)+' due today, then '+money(price)+' every '+freq+' days until canceled. Replaces your current bag selection.';button.textContent=plan==='sub'?'Upgrade to 3 bags — '+money(price):'Switch to 3-bag subscription — '+money(price);}
  block.append(title,desc);
  if(plan==='once'){
    var label=document.createElement('label');label.textContent='Deliver every ';
    var select=document.createElement('select');select.setAttribute('aria-label','Subscription delivery frequency');
    [30,60,90].forEach(function(days){var option=document.createElement('option');option.value=String(days);option.textContent=days+' days';select.append(option);});
    select.value=String(freq);select.addEventListener('change',function(){freq=Number(select.value);refresh();});label.append(select);block.append(label);
  }
  refresh();button.addEventListener('click',function(){
    var next=isHome?{n:3,qty:1,plan:'sub',freq:freq,price:price}:{people:3,adults:1,packets:30,qty:1,plan:'sub',freq:freq,price:price};
    items.splice(0,items.length,next);redraw(); 
    var status=document.getElementById('vq-shop-status');if(status)status.textContent='Your bag has been updated to the 3-bag subscription.';
  });
  block.append(terms,button);list.append(block);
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
<style id="velq-cart-best-value-style">#vq-cart-drawer .vq-cart-best-value{margin:14px 0 4px;padding:15px;border:1px solid #ead4d7;background:#fff5f5;border-radius:12px;color:#151515;display:grid;gap:9px}#vq-cart-drawer .vq-cart-best-value strong{font-size:16px;font-weight:750}#vq-cart-drawer .vq-cart-best-value p{margin:0;font-size:13px;line-height:1.45}#vq-cart-drawer .vq-cart-best-value .vq-cart-best-value-terms{font-size:12px;color:#555}#vq-cart-drawer .vq-cart-best-value label{font-size:13px;display:flex;align-items:center;gap:8px}#vq-cart-drawer .vq-cart-best-value select{flex:1;padding:8px;border:1px solid #bdbdbd;border-radius:6px;background:#fff;color:#111}#vq-cart-drawer .vq-cart-best-value button.vq-cart-best-value-btn{border:0;border-radius:8px;padding:13px 10px;color:#fff;background:#181818;font-size:14px;font-weight:700;text-decoration:none;min-height:44px;width:100%;cursor:pointer}#vq-cart-drawer .vq-cart-best-value button:focus-visible{outline:2px solid #a11c30;outline-offset:3px}</style>
VELQ_UPGRADE_CSS;
                $headEnd = strripos($html, '</head>');
                if ($headEnd !== false) $html = substr_replace($html, $upgradeStyle, $headEnd, 0);
            } else {
                error_log('Velq cart upgrade: approved cart signature changed in ' . $name);
            }
            echo velq_launch_navigation(velq_launch_gallery_preload($html, $name));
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
