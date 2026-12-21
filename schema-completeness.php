<?php
declare(strict_types=1);
// Enrich only actual public content; never infer original publication dates or ratings.
function velq_schema_completeness(string $html, string $requestPath): string {
    $path = rtrim(preg_replace('~/index\.html$~', '', parse_url($requestPath, PHP_URL_PATH) ?: '') ?? '', '/');
    if (!preg_match('~^/(?:blog|guides|research)/~', $path) || stripos($html, '</head>') === false || stripos($html, '</main>') === false) return $html;
    $url = 'https://velqnutrition.com' . $path;
    $author = ['@type'=>'Organization','name'=>'Velq Editorial','url'=>'https://velqnutrition.com/blog/editorial-policy#velq-editorial-profile'];
    $publisher = ['@type'=>'Organization','name'=>'Velq Nutrition LLC','url'=>'https://velqnutrition.com/','logo'=>['@type'=>'ImageObject','url'=>'https://velqnutrition.com/apple-touch-icon.png','width'=>180,'height'=>180]];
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
    // Link the existing institutional byline; do not invent individual credentials.
    if (!str_contains($html, 'id="velq-author-profile"')) {
        $byline = '<p id="velq-author-profile" class="article-meta">Editorial information: <a href="/blog/editorial-policy#velq-editorial-profile">Velq Editorial — authorship, sourcing and review standards</a>.</p>';
        $html = preg_replace_callback('~</h1>~i', static fn(array $m): string => $m[0].$byline, $html, 1) ?? $html;
    }
    if ($policy && !str_contains($html, 'id="velq-editorial-profile"')) {
        $profile = '<section id="velq-editorial-profile"><h2>About Velq Editorial</h2><p>Velq Editorial is the institutional editorial byline of Velq Nutrition LLC. Our Journal publishes educational nutrition and label-reading content. We distinguish manufacturer statements, illustrative calculations and published research from independently verified findings. This byline does not imply a registered dietitian, physician or independent clinical reviewer authored the article. See the sourcing and correction standards on this page.</p><p>For editorial corrections, contact <a href="mailto:hello@velqnutrition.com">hello@velqnutrition.com</a>.</p></section>';
        $html = preg_replace_callback('~</main>~i', static fn(array $m): string => $profile.$m[0], $html, 1) ?? $html;
    }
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
    // Explicit procedural summaries are also rendered in the article for readers.
    $procedures = [
        '/blog/30-grams-fiber-high-protein-diet' => ['Plan fiber alongside protein foods', [
            ['Review your usual meals','Identify where dietary fiber is already present and where it is missing.'],
            ['Choose an appropriate target','Treat 30 grams as a planning example, not a universal prescription.'],
            ['Add fiber-containing foods','Pair familiar protein foods with oats, beans, fruit, vegetables or other tolerated fiber sources.'],
            ['Calculate actual portions','Use food labels or food composition data to estimate the fiber you actually eat.'],
            ['Adjust gradually','Increase intake gradually and pay attention to tolerance and appropriate fluid intake.']
        ]],
        '/blog/build-muscle-without-protein-shakes' => ['Plan a food-first muscle-building routine', [
            ['Plan the whole routine','Consider training, meals, adequate overall food and recovery together.'],
            ['Choose repeatable protein foods','Choose familiar protein-containing foods that fit your diet and storage needs.'],
            ['Set an appropriate protein goal','Use an appropriate individualized reference rather than assuming a shake is required.'],
            ['Track training and recovery','Keep training progress visible and adjust your routine when appropriate.'],
            ['Keep meals balanced','Include other nutrients and enough overall food rather than focusing on protein alone.']
        ]],
        '/blog/maintain-muscle-glp1-low-appetite' => ['Prepare for a GLP-1 nutrition and muscle-maintenance discussion', [
            ['Record appetite and strength changes','Bring notes about eating difficulties and changes in strength to your care team.'],
            ['Discuss protein needs','Ask your dietitian about an appropriate protein goal and portions you can manage.'],
            ['Discuss strength activity','Ask your care team about activity suitable for your condition and abilities.'],
            ['Plan for low-appetite days','Discuss tolerated food options and adequate nutrition with your clinician.'],
            ['Review the plan','Ask your prescriber or dietitian about symptoms, changes in function and follow-up.']
        ]]
    ];
    if (isset($procedures[$path]) && !str_contains($html,'id="velq-procedure"')) {
        [$name,$steps]=$procedures[$path];
        $esc=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $section='<section id="velq-procedure"><h2>'.$esc($name).'</h2><ol>';
        $structured=[];
        foreach($steps as $i=>[$stepName,$stepText]) {
            $id='velq-procedure-step-'.($i+1);
            $section.='<li id="'.$id.'"><strong>'.$esc($stepName).'</strong> '.$esc($stepText).'</li>';
            $structured[]=['@type'=>'HowToStep','position'=>$i+1,'name'=>$stepName,'text'=>$stepText,'url'=>$url.'#'.$id];
        }
        $section.='</ol><p>Educational information; not an individualized medical or nutrition prescription.</p></section>';
        $tag=stripos($html,'</article>')!==false?'</article>':'</main>';
        $html=preg_replace_callback('~'.preg_quote($tag,'~').'~i',static fn(array $m):string=>$section.$m[0],$html,1)??$html;
        // Medical discussion guidance is not a guaranteed muscle-maintenance procedure.
        if ($path !== '/blog/maintain-muscle-glp1-low-appetite') {
            $extra[]=['@context'=>'https://schema.org','@type'=>'HowTo','@id'=>$url.'#howto','name'=>$name,'step'=>$structured];
        } else {
            $extra[]=['@context'=>'https://schema.org','@type'=>'HowTo','@id'=>$url.'#discussion-howto','name'=>$name,'step'=>$structured];
        }
    }
    foreach($extra as $node) {
        $json=json_encode($node,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP);
        if(is_string($json)) $html=str_replace('</head>','<script type="application/ld+json">'.$json.'</script></head>',$html);
    }
    return $html;
}


/** Brand attribution in visible content, without rewriting informational search intent. */
function velq_brand_editorial_response(string $html, string $requestPath): string {
    $path = rtrim(preg_replace('~/index\.html$~', '', parse_url($requestPath, PHP_URL_PATH) ?: '') ?? '', '/');
    if (!preg_match('~^/(?:blog|guides|research|tools)(?:/|$)|^/compare$~', $path)
        || stripos($html, '</main>') === false || stripos($html, '</head>') === false
        ) return $html;
    $hub = in_array($path, ['/blog','/guides','/research'], true) || str_starts_with($path, '/blog/category/');
    {
        $html = preg_replace_callback('~(<h1\b[^>]*>)(.*?)(</h1>)~is', static function(array $m): string {
            return preg_match('~\bVelq\b~i', strip_tags($m[2])) ? $m[0] : $m[1].$m[2].' <span class="velq-heading-brand">| Velq</span>'.$m[3];
        }, $html, 1) ?? $html;
    }
    if (str_contains($html, 'id="velq-brand-context"')) return $html;
    if ($path === '/blog/editorial-policy') {
        $heading = 'Velq Editorial standards';
        $body = 'Learn how Velq Nutrition LLC prepares educational content, distinguishes evidence from product claims, and handles corrections.';
    } elseif ($hub) {
        $heading = 'Explore the Velq Journal and nutrition resources';
        $body = 'Velq publishes practical guides to help readers compare nutrition labels, understand ingredients and evaluate snack formats. Browse the <a href="/blog">Velq Journal</a> and <a href="/guides">nutrition guides</a>.';
    } elseif (str_starts_with($path, '/tools/') || $path === '/compare') {
        $heading = 'How to use Velq comparison resources';
        $body = 'Velq provides educational comparison tools to help readers evaluate the actual serving and documented label values. These tools do not establish product superiority or provide individualized medical advice.';
    } elseif (str_contains($path, 'glp1') || str_contains($path, 'glp-1')) {
        $heading = 'About this Velq nutrition resource';
        $body = 'Velq Editorial publishes general nutrition education, not personalized medical advice. These resources do not establish the suitability of any Velq product during GLP-1 treatment. Discuss your needs with your care team.';
    } else {
        $heading = 'About this Velq nutrition guide';
        $body = 'Velq Editorial publishes educational resources on nutrition, ingredients and label comparisons. Read the <a href="/blog/editorial-policy">Velq editorial standards</a> for our approach to sourcing and corrections.';
    }
    // One meaningful section per page, with visible brand attribution and no keyword quotas.
    $section = '<section class="growth-related" id="velq-brand-context"><h2>'.$heading.'</h2><p>'.$body.'</p></section>';
    return preg_replace_callback('~</main>~i', static fn(array $m): string => $section.$m[0], $html, 1) ?? $html;
}
