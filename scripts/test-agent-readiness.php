<?php
declare(strict_types=1);
require_once __DIR__ . '/../agent-readiness.php';
function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
foreach (['text/markdown', 'TEXT/MARKDOWN; charset=utf-8', 'text/markdown;q=0.9,text/html;q=0.5', 'text/html;q=0.5,text/markdown;q=0.5'] as $value) {
    check(velq_agent_prefers_markdown($value), 'Markdown not selected: '.$value);
}
foreach (['', '*/*', 'text/*', 'text/markdown;q=0', 'text/html,text/markdown;q=0.5', '*/*;q=1,text/markdown;q=0.5', 'text/markdown;q=invalid', 'application/json'] as $value) {
    check(!velq_agent_prefers_markdown($value), 'HTML should remain: '.$value);
}
$data = ['@context'=>'https://schema.org','@graph'=>[
    ['@type'=>'Organization','@id'=>'https://velqnutrition.com/#organization','name'=>'Velq'],
    ['@type'=>'Organization','@id'=>'https://example.com/#organization','name'=>'Other'],
    ['@type'=>'WebPage','publisher'=>['@id'=>'https://velqnutrition.com/#organization']]
]];
$sample = '<html><head><script type="application/ld+json">'.json_encode($data).'</script></head><body><footer><div class="black-footer-copyright">Velq</div></footer></body></html>';
$out = velq_agent_home_response($sample, '/');
preg_match('~<script[^>]*>(.*?)</script>~s', $out, $m);
$result = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
check($result['@graph'][0]['email'] === 'hello@velqnutrition.com', 'Missing public email');
check(count($result['@graph'][0]['sameAs']) === 2, 'Missing verified profiles');
check($result['@graph'][1] === $data['@graph'][1], 'Unrelated organization changed');
check($result['@graph'][2] === $data['@graph'][2], 'Reference changed');
check($result['@graph'][0]['telephone'] === '+1 747-324-2077', 'Wrong public telephone');
check(!isset($result['@graph'][0]['address']), 'Street address must not be published');
check(str_contains(file_get_contents(dirname(__DIR__).'/contact/index.html'), 'tel:+17473242077'), 'Missing contact telephone');
check(str_contains($out, 'final retail pricing has not been announced'), 'Missing pricing status');
check(velq_agent_home_response($out, '/') === $out, 'Not idempotent');
check(velq_agent_home_response($sample, '/blog') === $sample, 'Unrelated page changed');
check(velq_agent_home_response('{"ok":true}', '/api/waitlist') === '{"ok":true}', 'API changed');
$base = dirname(__DIR__);
check(str_contains(file_get_contents($base.'/robots.txt'), 'Content-Signal: search=yes, ai-input=yes, ai-train=no'), 'Missing signals');
check(str_contains(file_get_contents($base.'/llms.txt'), 'https://velqnutrition.com/ai/home.md'), 'Missing resource');
$agentHome = file_get_contents($base.'/ai/home.md');
check(str_contains($agentHome, 'Refer to the finished package label for full nutrition facts'), 'Missing finished-label disclaimer');
check(str_contains($agentHome, 'No medical or performance outcome is established by these figures.'), 'Missing performance limitation');
check(str_contains($agentHome, 'https://velqnutrition.com/#velq-checkout'), 'Missing current storefront information');
check(str_contains(file_get_contents($base.'/home-cover.php'), 'mailto:hello@velqnutrition.com'), 'Missing footer contact');
echo "PASS: agent content negotiation, canonical entity facts, prelaunch price status, resources, isolation and idempotence.\n";
