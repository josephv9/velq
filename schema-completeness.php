<?php
declare(strict_types=1);
// Enrich only actual public content; never infer original publication dates or ratings.
function velq_schema_completeness(string $html, string $requestPath): string {
    $path = rtrim(preg_replace('~/index\.html$~', '', parse_url($requestPath, PHP_URL_PATH) ?: '') ?? '', '/');
    if (!preg_match('~^/(?:blog|guides)/~', $path) || stripos($html, '</head>') === false || stripos($html, '</main>') === false) return $html;
    $url = 'https://velqnutrition.com' . $path;
    $author = ['@type'=>'Organization','name'=>'Velq Editorial','url'=>'https://velqnutrition.com/blog/editorial-policy'];
    $publisher = ['@type'=>'Organization','name'=>'Velq Nutrition LLC','url'=>'https://velqnutrition.com/','logo'=>['@type'=>'ImageObject','url'=>'https://velqnutrition.com/apple-touch-icon.png']];
    $clean = static fn(string $s): string => trim(html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    preg_match('~<h1\b[^>]*>(.*?)</h1>~is', $html, $heading);
    $title = $clean($heading[1] ?? '');
    if ($title === '') return $html;
    $collection = str_starts_with($path, '/blog/category/');
    $policy = $path === '/blog/editorial-policy';
    $dates = [];
    $seen = false;
    $html = preg_replace_callback('~(<script\b[^>]*type=["\x27]application/ld\+json["\x27][^>]*>)(.*?)(</script>)~is', static function(array $m) use ($author,$publisher,$url,$collection,$policy,&$dates,&$seen): string {
        $d=json_decode($m[2],true); if (!is_array($d)) return $m[0];
        $walk = static function(array $n) use (&$walk,$author,$publisher,$url,$collection,$policy,&$dates,&$seen): array {
            $types=(array)($n['@type']??[]);
            if (!$collection && !$policy && array_intersect($types,['Article','BlogPosting','NewsArticle'])) {
                $seen=true;
                $n['author']=$author; $n['publisher']=$publisher;
                $n['url']=$url; $n['@id']=$url.'#article';
                $n['mainEntityOfPage']=['@type'=>'WebPage','@id'=>$url];
                $n['inLanguage']='en-US';
                foreach (['datePublished','dateModified'] as $k) if (isset($n[$k]) && is_string($n[$k]) && preg_match('~^\d{4}-\d{2}-\d{2}~',$n[$k])) $dates[$k]=substr($n[$k],0,10);
            }
            foreach($n as $k=>$v) if(is_array($v)) $n[$k]=$walk($v);
            return $n;
        };
        $d=$walk($d);
        $json=json_encode($d,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP);
        return is_string($json)?$m[1].$json.$m[3]:$m[0];
    },$html)??$html;
    $extra=[];
    if ($collection) {
        preg_match('~<main\b[^>]*>(.*?)</main>~is',$html,$main);
        preg_match_all('~href=["\x27](/blog/[^"\x27?#]+)["\x27]~i',$main[1]??'', $links);
        $items=[]; foreach(array_unique($links[1]??[]) as $link) {
            if(str_starts_with($link,'/blog/category/') || $link==='/blog/editorial-policy') continue;
            $items[]=['@type'=>'ListItem','position'=>count($items)+1,'url'=>'https://velqnutrition.com'.rtrim($link,'/')];
        }
        if ($items && !preg_match('~"@type"\s*:\s*"ItemList"~',$html)) $extra[]=['@context'=>'https://schema.org','@type'=>'ItemList','@id'=>$url.'#article-list','name'=>$title.' articles','itemListElement'=>$items];
        if (!preg_match('~"@type"\s*:\s*"CollectionPage"~',$html)) $extra[]=['@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$url.'#collection','url'=>$url,'name'=>$title,'publisher'=>$publisher];
    }
    if ($seen) {
        $parts=[];
        foreach(['datePublished'=>'Published','dateModified'=>'Updated'] as $key=>$label) {
            if(!isset($dates[$key])) continue;
            $date=$dates[$key]; $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
            if(!$dt || $dt->format('Y-m-d')!==$date) continue;
            if(preg_match('~<time\b[^>]*datetime=["\x27]'.preg_quote($date,'~').'["\x27]~i',$html)) continue;
            $parts[]=$label.' <time datetime="'.$date.'">'.$dt->format('F j, Y').'</time>';
        }
        if($parts) $html=preg_replace_callback('~</h1>~i',static fn(array $m):string=>$m[0].'<p class="article-meta velq-schema-dates">'.implode(' · ',$parts).'</p>',$html,1)??$html;
    }
    foreach($extra as $node) {
        $json=json_encode($node,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP);
        if(is_string($json)) $html=str_replace('</head>','<script type="application/ld+json">'.$json.'</script></head>',$html);
    }
    return $html;
}
