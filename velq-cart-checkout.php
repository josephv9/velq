<?php
declare(strict_types=1);

// Same-origin storefront cart handoff. Shopify remains authoritative for all prices,
// inventory, eligibility, recurring plans, and final checkout totals.
while (ob_get_level() > 0) { if (!@ob_end_clean()) break; }
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function vq_reply(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function vq_shopify(string $query, array $variables): array {
    $ch = curl_init('https://qusbk4-9s.myshopify.com/api/2026-07/graphql.json');
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    $buyerIp = $_SERVER['REMOTE_ADDR'] ?? '';
    if (filter_var($buyerIp, FILTER_VALIDATE_IP)) $headers[] = 'Shopify-Storefront-Buyer-IP: ' . $buyerIp;
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode(['query'=>$query,'variables'=>$variables], JSON_THROW_ON_ERROR),
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if (!is_string($body) || $status < 200 || $status >= 300) throw new RuntimeException('Shopify unavailable');
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    if (!empty($data['errors']) || !isset($data['data'])) throw new RuntimeException('Shopify error');
    return $data['data'];
}
function vq_lines_match(array $cart, array $expected): bool {
    $lines = $cart['lines']['nodes'] ?? [];
    if (count($lines) !== count($expected)) return false;
    foreach ($lines as $line) {
        $key = ($line['merchandise']['id'] ?? '') . '|' . ($line['sellingPlanAllocation']['sellingPlan']['id'] ?? '');
        if (!isset($expected[$key]) || $expected[$key]['quantity'] !== ($line['quantity'] ?? null)) return false;
    }
    return true;
}
function vq_valid_checkout($url): bool {
    if (!is_string($url)) return false;
    $parts = parse_url($url);
    return is_array($parts) && ($parts['scheme'] ?? '') === 'https'
        && in_array($parts['host'] ?? '', ['shop.velqnutrition.com','qusbk4-9s.myshopify.com','shopify.com'], true)
        && !isset($parts['user']) && !isset($parts['pass']);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    vq_reply(['message'=>'Invalid checkout request.'], 405);
}
if (!in_array($_SERVER['HTTP_ORIGIN'] ?? '', ['https://velqnutrition.com','https://www.velqnutrition.com'], true)
    || strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
    vq_reply(['message'=>'Invalid checkout request.'], 403);
}
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 32768) vq_reply(['message'=>'Check your bag quantity.'], 413);
$raw = file_get_contents('php://input', false, null, 0, 32769);
$items = is_string($raw) && strlen($raw) <= 32768 ? json_decode($raw, true) : null;
if (!is_array($items) || !array_is_list($items) || !$items || count($items) > 50) vq_reply(['message'=>'Check your bag quantity.'], 400);

// Same price and selling-plan mapping as the verified Velq storefront.
$offers = [
    ['67611666907215',3499,2999,'7767720015','7767752783','7767785551'],
    ['68736667713615',5999,3999,'7767818319','7767851087','7767883855'],
    ['68736669286479',7999,4999,'7767621711','7767654479','7767687247'],
];
$expected = [];
$total = 0;
$hasOneTime = false;
foreach ($items as $item) {
    if (!is_array($item)) vq_reply(['message'=>'Check your bag and delivery options.'], 400);
    $n = $item['n'] ?? null; $qty = $item['qty'] ?? null; $plan = $item['plan'] ?? null; $freq = $item['freq'] ?? null;
    if (!in_array($n, [1,2,3], true) || !is_int($qty) || $qty < 1 || $qty > 100
        || !in_array($plan, ['sub','once'], true) || !in_array($freq,[30,60,90],true))
        vq_reply(['message'=>'Check your bag and delivery options.'], 400);
    $offer = $offers[$n-1];
    $product = 'gid://shopify/ProductVariant/' . $offer[0];
    $selling = $plan === 'sub' ? 'gid://shopify/SellingPlan/' . $offer[2+intdiv($freq,30)] : null;
    $key = $product . '|' . ($selling ?? '');
    $quantity = $qty + ($expected[$key]['quantity'] ?? 0);
    if ($quantity > 100) vq_reply(['message'=>'Check your bag quantity.'],400);
    $total += $qty * $offer[$plan === 'sub' ? 2 : 1];
    $hasOneTime = $hasOneTime || $plan === 'once';
    $expected[$key] = ['merchandiseId'=>$product,'sellingPlanId'=>$selling,'quantity'=>$quantity,
        'attributes'=>[['key'=>'Order type','value'=>'Founding batch pre-order'],['key'=>'Estimated dispatch','value'=>'January 11–17, 2027']]];
}
$useWelcome = $hasOneTime && ($_SERVER['HTTP_X_VELQ_WELCOME_CODE'] ?? '') === 'VELQ10';
try {
    $result = vq_shopify('mutation VelqCart($lines:[CartLineInput!]!){cartCreate(input:{lines:$lines}){userErrors{message code} cart{id checkoutUrl cost{subtotalAmount{amount currencyCode}} lines(first:50){nodes{quantity merchandise{... on ProductVariant{id}} sellingPlanAllocation{sellingPlan{id}}}}}}}', ['lines'=>array_values($expected)])['cartCreate'] ?? null;
    $cart = $result['cart'] ?? null;
    if (!is_array($cart) || !empty($result['userErrors'])) vq_reply(['message'=>'This selection is currently unavailable or sold out. No order was placed.'],422);
    $subtotal = $cart['cost']['subtotalAmount'] ?? [];
    if (!vq_lines_match($cart,$expected) || ($subtotal['currencyCode'] ?? '') !== 'USD'
        || !is_numeric($subtotal['amount'] ?? null) || (int)round((float)$subtotal['amount']*100) !== $total)
        vq_reply(['message'=>'Shopify returned a different price, quantity or plan. Checkout stopped.'],409);
    $url = $cart['checkoutUrl'] ?? null;
    if (!vq_valid_checkout($url)) vq_reply(['message'=>'Unexpected checkout destination.'],502);
    if ($useWelcome) {
        // Apply only the verified welcome code to the already price-checked cart.
        // A new-customer segment may not be resolvable until the buyer supplies email.
        try { $updated = vq_shopify('mutation VelqWelcomeDiscount($cartId:ID!,$codes:[String!]!){cartDiscountCodesUpdate(cartId:$cartId,discountCodes:$codes){userErrors{message code} cart{checkoutUrl discountCodes{code applicable} lines(first:50){nodes{quantity merchandise{... on ProductVariant{id}} sellingPlanAllocation{sellingPlan{id}}}}}}}', ['cartId'=>$cart['id'],'codes'=>['VELQ10']])['cartDiscountCodesUpdate'] ?? null; }
        catch (Throwable $e) { vq_reply(['url'=>$url,'welcomeStatus'=>'unavailable']); }
        $discountCart = $updated['cart'] ?? null;
        if (!is_array($discountCart) || !empty($updated['userErrors']) || !vq_lines_match($discountCart,$expected)
            || !vq_valid_checkout($discountCart['checkoutUrl'] ?? null))
            vq_reply(['url'=>$url,'welcomeStatus'=>'unavailable']);
        $code = null;
        foreach ($discountCart['discountCodes'] ?? [] as $entry) {
            if (strcasecmp($entry['code'] ?? '', 'VELQ10') === 0) { $code = $entry; break; }
        }
        if ($code === null) vq_reply(['url'=>$url,'welcomeStatus'=>'unavailable']);
        vq_reply(['url'=>$discountCart['checkoutUrl'],'welcomeStatus'=>!empty($code['applicable'])?'applied':'pending_eligibility']);
    }
    vq_reply(['url'=>$url]);
} catch (Throwable $e) {
    vq_reply(['message'=>'Unable to reach Shopify checkout. Try again later.'],502);
}
