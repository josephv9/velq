<?php
declare(strict_types=1);
define('VELQ_WAITLIST_UNIT_TEST', true);
require __DIR__.'/../waitlist-v2-candidate.php';
function check(bool $ok,string $label): void { if(!$ok)throw new RuntimeException($label); echo "PASS: ".$label.PHP_EOL; }
function fake(array $responses): callable { return static function(string $key,string $path,?array $body=null) use (&$responses): array { if(!$responses)throw new RuntimeException('Unexpected provider call'); return array_shift($responses); }; }
function profile(string $consent,array $suppression=[],array $listSuppression=[],bool $eligible=true): array { return ['data'=>[['id'=>'test-profile','attributes'=>['subscriptions'=>['email'=>['marketing'=>['consent'=>$consent,'suppression'=>$suppression,'list_suppressions'=>$listSuppression,'can_receive_email_marketing'=>$eligible]]]]]]]; }
$email='qa@example.invalid';
$p=wl_payload($email)['data'];
check($p['relationships']['list']['data']['id']==='RYn82G','Explicit waitlist');
check($p['attributes']['historical_import']===false,'Fresh consent does not bypass opt-in');
check($p['attributes']['profiles']['data'][0]['attributes']['subscriptions']['email']['marketing']['consent']==='SUBSCRIBED','Explicit email consent');
check(wl_profile('mock',$email,fake([[200,['data'=>[]]]]))===[false,false,false],'New profile');
check(wl_profile('mock',$email,fake([[200,profile('UNSUBSCRIBED')]]))===[true,false,true],'Unsubscribe protection');
check(wl_profile('mock',$email,fake([[200,profile('SUBSCRIBED',[['reason'=>'SPAM_REPORT']])]]))===[true,false,true],'Spam suppression protection');
check(wl_profile('mock',$email,fake([[200,profile('SUBSCRIBED',[],[['list_id'=>'RYn82G']])]]))===[true,false,true],'List suppression protection');
check(wl_profile('mock',$email,fake([[200,profile('SUBSCRIBED',[],[],false)]]))===[true,false,true],'Ineligible profile protection');
check(wl_profile('mock',$email,fake([[200,profile('NEVER_SUBSCRIBED')]]))===[true,false,false],'Never subscribed is not confirmed');
check(wl_profile('mock',$email,fake([[200,profile('SUBSCRIBED')],[200,['data'=>[['id'=>'OTHER']], 'links'=>['next'=>null]]]]))===[true,false,false],'Wrong list is not confirmed');
check(wl_profile('mock',$email,fake([[200,profile('SUBSCRIBED')],[200,['data'=>[['id'=>'RYn82G']], 'links'=>['next'=>null]]]]))===[true,true,false],'Consent plus list membership confirmed');
$failed=false;try{wl_profile('mock',$email,fake([[429,[]]]));}catch(RuntimeException $e){$failed=true;}check($failed,'Lookup failure fails closed');

check(wl_is_new_receipt('v2_'.str_repeat('a',64)),'New receipt namespace');
check(!wl_is_new_receipt(str_repeat('a',64)),'Legacy opaque receipt remains legacy');
check(!wl_is_new_receipt('v2_invalid'),'Malformed new receipt rejected');

require __DIR__.'/../waitlist-router.php';
$legacyReceipt = str_repeat('a', 64);
$candidateReceipt = 'v2_'.str_repeat('b', 64);
check(!wl_route_to_candidate(false, null), 'Fresh signup uses legacy while disabled');
check(wl_route_to_candidate(true, null), 'Fresh signup uses candidate after cutover');
foreach ([false, true] as $active) {
    check(!wl_route_to_candidate($active, $legacyReceipt), 'Legacy receipt stays on legacy');
    check(wl_route_to_candidate($active, $candidateReceipt), 'Candidate receipt stays on candidate');
}
