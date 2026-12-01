<?php
declare(strict_types=1);
// Candidate endpoint. Not routed by production; enable only after migration and staging verification.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
function wl_reply(int $http, string $status, array $extra=[]): never {
    http_response_code($http);
    echo json_encode(['ok'=>$http<400,'status'=>$status]+$extra, JSON_THROW_ON_ERROR);
    exit;
}
function wl_api(string $key,string $path,?array $body=null): array {
    $ch=curl_init('https://a.klaviyo.com/api/'.$path);
    $opts=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>5,
        CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>[
        'Authorization: Klaviyo-API-Key '.$key,'revision: 2026-10-15','Accept: application/vnd.api+json','Content-Type: application/vnd.api+json']];
    if($body!==null){$opts[CURLOPT_POST]=true;$opts[CURLOPT_POSTFIELDS]=json_encode($body,JSON_THROW_ON_ERROR);}
    curl_setopt_array($ch,$opts); $raw=curl_exec($ch); $http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    return [$http,is_string($raw)?json_decode($raw,true):null];
}
function wl_profile(string $key,string $email, ?callable $api = null): array {
    $api ??= 'wl_api';
    [$http,$body]=$api($key,'profiles?'.http_build_query(['filter'=>'equals(email,'.json_encode($email,JSON_THROW_ON_ERROR).')','additional-fields[profile]'=>'subscriptions'],'','&',PHP_QUERY_RFC3986));
    if($http!==200 || !is_array($body['data']??null) || count($body['data'])>1)throw new RuntimeException('lookup');
    if(!$body['data'])return [false,false,false];
    $p=$body['data'][0];$m=$p['attributes']['subscriptions']['email']['marketing']??null;
    if(!is_array($m)||!isset($m['consent'],$m['suppression'],$m['list_suppressions'])||!is_array($m['suppression'])||!is_array($m['list_suppressions']))throw new RuntimeException('unknown consent');
    $blocked=$m['consent']==='UNSUBSCRIBED'||!empty($m['suppression'])||!empty($m['list_suppressions'])||($m['consent']==='SUBSCRIBED'&&($m['can_receive_email_marketing']??false)!==true);
    if($blocked)return [true,false,true];
    if($m['consent']!=='SUBSCRIBED'){
        if($m['consent']!=='NEVER_SUBSCRIBED')throw new RuntimeException('unknown consent');
        return [true,false,false];
    }
    $id=rawurlencode((string)$p['id']);$path='profiles/'.$id.'/lists';
    // Never treat incomplete pagination as absence.
    for($i=0;$i<20;$i++){
        [$http,$lists]=$api($key,$path);
        if($http!==200||!is_array($lists['data']??null))throw new RuntimeException('lists');
        foreach($lists['data'] as $list)if(($list['id']??'')==='RYn82G')return [true,true,false];
        $next=$lists['links']['next']??null;if(!$next)return [true,false,false];
        if(!is_string($next)||!str_starts_with($next,'https://a.klaviyo.com/api/'))throw new RuntimeException('pagination');
        $path=substr($next,strlen('https://a.klaviyo.com/api/'));
    }
    throw new RuntimeException('pagination limit');
}
function wl_is_new_receipt(string $receipt): bool { return preg_match('/^v2_[a-f0-9]{64}$/D',$receipt)===1; }
function wl_payload(string $email): array {
    return ['data'=>['type'=>'profile-subscription-bulk-create-job','attributes'=>['profiles'=>['data'=>[
        ['type'=>'profile','attributes'=>['email'=>$email,'subscriptions'=>['email'=>['marketing'=>['consent'=>'SUBSCRIBED']]]]]
    ]],'historical_import'=>false],'relationships'=>['list'=>['data'=>['type'=>'list','id'=>'RYn82G']]]]];
}
if(defined('VELQ_WAITLIST_UNIT_TEST'))return;
if (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) !== '/api/waitlist') wl_reply(404, 'error');
// Only legacy receipt checks (never fresh email submissions) are forwarded after cutover.
// The public route is not switched until staging verification.

if(($_SERVER['REQUEST_METHOD']??'')!=='POST')wl_reply(405,'error',['error'=>'Method not allowed.']);
if(!in_array($_SERVER['HTTP_ORIGIN']??'',['https://velqnutrition.com','https://www.velqnutrition.com'],true)
    || !in_array($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin',['same-origin','none'],true))wl_reply(403,'error',['error'=>'Please use the Velq website.']);
if(!preg_match('~^application/json(?:\s*;|$)~i',$_SERVER['CONTENT_TYPE']??''))wl_reply(415,'error');
$raw=file_get_contents('php://input',false,null,0,4097);
$b=is_string($raw)&&strlen($raw)<=4096?json_decode($raw,true):null;
if(!is_array($b))wl_reply(400,'error');
$storage='/home/u747823683/domains/velqnutrition.com/private'; // Expected path; verify before deployment.
$private=$storage.'/waitlist-config.php';
$c=is_file($private)&&!is_link($private)?require $private:[];
if(!is_array($c)||(($c['enabled']??false)!==true && !(isset($b['receipt']) && is_string($b['receipt']) && wl_is_new_receipt($b['receipt'])))||($c['migration_verified']??false)!==true||!extension_loaded('pdo_sqlite')||!function_exists('curl_init'))wl_reply(503,'unavailable');
$credentialFile=$storage.'/api-credentials.php';
if(!is_file($credentialFile)||is_link($credentialFile)||!is_readable($credentialFile)||(fileperms($credentialFile)&0777)!==0600||(fileperms($storage)&0777)!==0700)wl_reply(503,'unavailable');
$credentials=require $credentialFile;
$key=is_array($credentials)?($credentials['klaviyo_key']??''):'';$secret=$c['hash_secret']??'';$file=$storage.'/velq-waitlist-v2.sqlite';
if(!is_string($key)||$key===''||!is_string($secret)||strlen($secret)<32||!is_string($file)||$file==='')wl_reply(503,'unavailable');
$dir=realpath(dirname($file));$public=realpath($_SERVER['DOCUMENT_ROOT']??__DIR__);
if(!$dir||!$public||$dir===$public||str_starts_with($dir.'/',$public.'/')||!is_writable($dir)||is_link($file))wl_reply(503,'unavailable');
umask(0077);
try {
    $db=new PDO('sqlite:'.$file,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>3]);
    $db->exec('PRAGMA busy_timeout=3000');
    $db->exec("CREATE TABLE IF NOT EXISTS waitlist_v2 (email_hash TEXT PRIMARY KEY,email TEXT NOT NULL,receipt TEXT UNIQUE NOT NULL,state TEXT NOT NULL,created INTEGER NOT NULL,source TEXT NOT NULL,ip_hash TEXT NOT NULL,event_id TEXT NOT NULL,emitted INTEGER NOT NULL DEFAULT 0)");
    $db->exec('CREATE TABLE IF NOT EXISTS waitlist_rate (ip_hash TEXT NOT NULL,ts INTEGER NOT NULL)');
    $ip=hash_hmac('sha256',$_SERVER['REMOTE_ADDR']??'', $secret);
    $db->exec('BEGIN IMMEDIATE');
    $db->prepare('DELETE FROM waitlist_rate WHERE ts<?')->execute([time()-3600]);
    $s=$db->prepare('SELECT COUNT(*) FROM waitlist_rate WHERE ip_hash=?');$s->execute([$ip]);
    if((int)$s->fetchColumn()>=60){$db->exec('COMMIT');header('Retry-After: 3600');wl_reply(429,'error',['error'=>'Please try again later.']);}
    $db->prepare('INSERT INTO waitlist_rate VALUES (?,?)')->execute([$ip,time()]);
    $fresh=false;
    if(isset($b['receipt'])){
        if(!is_string($b['receipt'])||!wl_is_new_receipt($b['receipt'])){$db->exec('COMMIT');wl_reply(400,'error');}
        $q=$db->prepare('SELECT * FROM waitlist_v2 WHERE receipt=?');$q->execute([$b['receipt']]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row){$db->exec('COMMIT');wl_reply(404,'error',['error'=>'Request not found.']);}
    }else{
        if(!empty($b['company'])||($b['consent']??null)!==true||!is_string($b['email']??null)){$db->exec('COMMIT');wl_reply(400,'error',['error'=>'Please enter an email and provide consent.']);}
        $email=strtolower(trim($b['email']));
        if(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)){$db->exec('COMMIT');wl_reply(400,'error',['error'=>'Enter a valid email.']);}
        $hash=hash_hmac('sha256',$email,$secret);
        $q=$db->prepare('SELECT * FROM waitlist_v2 WHERE email_hash=?');$q->execute([$hash]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row){
            $row=['email_hash'=>$hash,'email'=>$email,'receipt'=>'v2_'.bin2hex(random_bytes(32)),'state'=>'checking','event_id'=>bin2hex(random_bytes(16))];
            $db->prepare('INSERT INTO waitlist_v2(email_hash,email,receipt,state,created,source,ip_hash,event_id) VALUES (?,?,?,?,?,?,?,?)')->execute([$hash,$email,$row['receipt'],'checking',time(),'website_explicit_consent',$ip,$row['event_id']]);
        }
    }
    $db->exec('COMMIT');
    $hash=$row['email_hash'];$receipt=$row['receipt'];
    $pending=static fn()=>wl_reply(202,'pending',['receipt'=>$receipt]);
    if($row['state']==='suppressed')wl_reply(409,'suppressed');
    try{[, $member,$blocked]=wl_profile($key,$row['email']);}catch(Throwable $e){$pending();}
    if($blocked){$db->prepare("UPDATE waitlist_v2 SET state='suppressed' WHERE email_hash=?")->execute([$hash]);wl_reply(409,'suppressed');}
    if($member){
        $db->exec('BEGIN IMMEDIATE');
        $q=$db->prepare('SELECT state,emitted FROM waitlist_v2 WHERE email_hash=?');$q->execute([$hash]);$latest=$q->fetch(PDO::FETCH_ASSOC);
        $state = $latest['state'];
        if ($state === 'dispatching') {
            $db->exec('COMMIT');
            $pending();
        }
        $new = $state === 'sent' || $state === 'confirmed_new';
        $db->prepare("UPDATE waitlist_v2 SET state=? WHERE email_hash=?")
            ->execute([$new ? 'confirmed_new' : 'confirmed', $hash]);
        $db->exec('COMMIT');

        // Keep conversion delivery retryable for the browser holding the receipt.
        // The client deduplicates the stable event ID within the same session.
        if ($state === 'sent' && !isset($b['receipt'])) {
            $pending();
        }
        $deliver = $new && isset($b['receipt']);
        wl_reply(200, 'confirmed', $deliver
            ? ['newLead' => true, 'eventId' => $row['event_id']]
            : ['newLead' => false]);
    }
    // Claim dispatch exactly once. Ambiguous provider outcomes remain pending for manual reconciliation.
    $q=$db->prepare("UPDATE waitlist_v2 SET state='dispatching' WHERE email_hash=? AND state='checking'");$q->execute([$hash]);
    if($q->rowCount()!==1)$pending();
    try{
        [$http]=wl_api($key,'profile-subscription-bulk-create-jobs',wl_payload($row['email']));
        if($http===202)$db->prepare("UPDATE waitlist_v2 SET state='sent' WHERE email_hash=? AND state='dispatching'")->execute([$hash]);
        elseif($http===429)$db->prepare("UPDATE waitlist_v2 SET state='checking' WHERE email_hash=? AND state='dispatching'")->execute([$hash]);
    }catch(Throwable $e){/* ambiguous; no blind retry */}
    $pending();
}catch(Throwable $e){wl_reply(503,'unavailable',['error'=>'We could not confirm your request. Please try again later.']);}
