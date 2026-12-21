#!/usr/bin/env node
'use strict';
// Render the current packed pages through the production output filter.
// No HTTP requests, waitlist API calls, or GA4 events are generated.
const fs=require('node:fs');
const assert=require('node:assert/strict');
const {spawnSync}=require('node:child_process');
const php=fs.readFileSync('velq-site.php','utf8');
const match=php.match(/\$assets=json_decode\(base64_decode\('([A-Za-z0-9+/=]+)'\),true\)/);
assert(match,'Missing PHP asset map');
const assets=JSON.parse(Buffer.from(match[1],'base64').toString('utf8'));
function asset(path){
  assert(assets[path], 'Missing '+path);
  return Buffer.from(assets[path].data,'base64').toString('utf8');
}
function render(route,source){
  const program='$_SERVER["REQUEST_URI"]=$argv[1]; require "image-patch.php"; echo base64_decode($argv[2]);';
  const r=spawnSync('php',['-d','display_errors=1','-r',program,route,Buffer.from(source).toString('base64')],{
    encoding:'utf8',maxBuffer:16*1024*1024,timeout:15000
  });
  assert.equal(r.status,0,'PHP render failed for '+route+': '+(r.stderr||r.error?.message));
  assert(!r.stdout.includes('Fatal error'),'PHP fatal error at '+route);
  return r.stdout;
}
const home=render('/',asset('/index.html'));
assert(home.includes('<title>Protein Gummies with Fiber &amp; Caffeine | Velq</title>'), 'Current homepage title not rendered');
assert(home.includes('Meet Velq strawberry protein gummies with prebiotic fiber, caffeine and L-theanine.'), 'Current homepage search description missing');
assert.match(home, /<h1 id="hero-title"><span class="cover-standard-title">Strawberry Protein Gummies with Fiber &amp; Caffeine<\/span>/, 'Product-focused legacy fallback H1 missing');
assert(home.includes('href="/products/strawberry-protein-fiber-gummies"'), 'Homepage product detail path missing');
assert(!home.includes('id="velq-seo-related"'), 'Removed homepage related resources returned');
assert(!home.includes('/assets/velq-seo-related.css'), 'Unused homepage related-resources stylesheet returned');
assert(home.includes('rel="preconnect" href="https://cdn.shopify.com"'), 'Shopify image CDN preconnect missing');
const repeatHome=render('/',home);
assert.equal((repeatHome.match(/id="velq-seo-related"/g)||[]).length, 0, 'Repeated HTML processing restores removed homepage related links');

assert(!home.includes('data-gummy-buyer-paths="home"'), 'Retired homepage buyer promotion returned');
assert(home.includes('id="waitlist-form"'),'Home waitlist form removed');

const guides=render('/guides',asset('/guides/index.html'));
assert(guides.includes('Protein &amp; Prebiotic Fiber Gummy Guides | Velq'),'Guides title not refined');
assert(guides.includes('Start with the <a href="/blog/protein-and-fiber-gummies-buying-guide">protein and prebiotic fiber gummy buying checklist</a>'),'Guides contextual link missing');
assert(guides.includes('compare protein gummies with fiber by complete serving'),'Guides serving link missing');
const compare=render('/compare',asset('/compare/index.html'));
assert(compare.includes('Protein &amp; Fiber Gummies: Serving Comparisons | Velq'),'Compare title not refined');
assert(compare.includes('Learn how to choose protein and prebiotic fiber gummies'),'Compare contextual buyer link missing');
assert(compare.includes('Compare protein, fiber and caffeine on published serving labels'),'Compare serving comparison link missing');
assert(!compare.includes('Velq’s planned six-gummy packet'), 'Comparison hub has an obsolete Velq six-gummy serving');
assert(!compare.includes('across Cutfruit, PROTEDY, Kuma, OAKA and Velq'), 'Comparison hub still promotes unverified source in active label list');

const buyer=render('/blog/protein-and-fiber-gummies-buying-guide',asset('/blog/protein-and-fiber-gummies-buying-guide/index.html'));
assert(buyer.includes('id="velq-seo-related"'), 'Buyer-guide related resources missing');
assert(buyer.includes('href="/research/gummy-serving-study-2026"'), 'Original research not linked from buyer guide');
assert(buyer.includes('/assets/velq-seo-related.css?v=20261111'), 'Buyer-guide responsive related-resources style missing');
assert(buyer.includes('How to compare protein and fiber gummies by complete serving, protein source, sugar, caffeine and cost.'),'Buyer-guide search snippet not current');
assert(!buyer.includes('while PROTEDY lists 8 g protein and 4 g fiber across eight gummies'), 'Unverified PROTEDY quantities returned');
assert(!buyer.includes('prebiotic fiber in six gummies'), 'Buyer guide still claims Velq six-gummy packet');
const labels=render('/blog/protein-gummies-with-fiber-comparison',fs.readFileSync('blog/protein-gummies-with-fiber-comparison/index.html','utf8'));
assert.match(labels, /(?:Review Cutfruit, Kuma and OAKA label details with source notes|See Cutfruit, Kuma and OAKA label details and a shopping checklist)\./,'Updated label-comparison snippet missing');
assert(labels.includes('Velq') && labels.includes('formula figures excluded from research calculations'), 'Velq formula must remain separate from research calculations');

// Fiber-vs-powder readers now have direct paths to distinct buying intents.
const fiberPowder = fs.readFileSync('blog/fiber-gummies-vs-fiber-powder/index.html','utf8');
assert(fiberPowder.includes('id="gummy-buyer-next"'),'Fiber-vs-powder buyer path missing');
for(const path of [
  '/blog/best-fiber-gummies-2026',
  '/blog/protein-gummies-with-fiber-comparison',
  '/blog/protein-and-fiber-gummies-buying-guide'
]){
  assert(fiberPowder.includes('href="'+path+'"'),'Missing high-intent gummy link '+path);
  assert.equal((fiberPowder.match(new RegExp('href="'+path+'"','g'))||[]).length,1,'Duplicate buyer link '+path);
}
assert(fiberPowder.includes('Velq is still in development; its formula is set, though the retail nutrition label has not been published.'),'Missing prelaunch disclosure on buyer path');

// Guard against stale Velq packet quantities in commercial buying tables.
const fiberShortlist = fs.readFileSync('blog/best-fiber-gummies-2026/index.html','utf8');
const velqFiberRow = fiberShortlist.match(/<tr>\s*<td>Velq \(stated formula\)<\/td>[\s\S]*?<\/tr>/i)?.[0] || '';
assert(velqFiberRow.includes('<td>10 per packet</td>'), 'Fiber shortlist must show 10 gummies per Velq packet');
assert(!velqFiberRow.includes('<td>6 per packet</td>'), 'Stale six-gummy Velq table row');
assert(fiberShortlist.includes('10-gummy packet'), 'Fiber shortlist must match the product packet format');

// Test packed Journal normalization: the legacy HTML bundle has a stale
// six-gummy Velq comparison row. Competitor counts must not change.
const outdatedTable = '<!doctype html><html><head><title>Fiber comparison</title></head><body><main><table>'
  + '<tr><td>Nature Made</td><td>6 g</td><td>3</td></tr>'
  + '<tr><td>Velq (prelaunch)</td><td>10 g proposed</td><td>6 per packet</td></tr>'
  + '</table></main></body></html>';
const correctedTable = render('/blog/best-fiber-gummies-2026', outdatedTable);
assert(correctedTable.includes('<td>Velq (stated formula)</td><td>10 g proposed</td><td>10 per packet</td>'),
       'Test packed Journal normalization: rendered Velq table retains old packet count');
assert(correctedTable.includes('<td>Nature Made</td><td>6 g</td><td>3</td>'),
       'Comparison must preserve competitor data');
assert.equal((correctedTable.match(/<td>10 per packet<\/td>/g)||[]).length,1,
             'Velq packet quantity should appear exactly once in this comparison');


const api='{"ok":true,"newLead":false}';
assert.equal(render('/api/waitlist',api),api,'Non-HTML API response must not change');
assert(home.includes('Packaging and nutrition shown are previews and may change.'), 'Current prelaunch disclosure removed');
console.log('PASS: live-target gummy SEO metadata, product journey, buyer links, and prelaunch disclosure; no stale promo, API untouched.');


const demandRoutes = {
  '/blog/protein-gummies-vs-protein-bars':'Protein gummies vs. protein bars for energy and pre-workout nutrition',
  '/blog/fiber-gummies-vs-psyllium-husk':'Psyllium gummies: are they the same as psyllium husk powder?',
  '/blog/caffeine-l-theanine-vs-caffeine':'L-theanine vs. caffeine: are they the same ingredient?',
  '/blog/how-much-fiber-do-you-need-every-day':'How many grams of fiber do adults need daily?',
  '/blog/high-protein-high-fiber-snacks-no-refrigeration':'What protein and fiber snacks can I carry without refrigeration?'
};
for(const [route, heading] of Object.entries(demandRoutes)){
  const result=spawnSync('php',['-d','display_errors=1','-r',
    '$_SERVER["REQUEST_URI"]=$argv[1]; $_SERVER["REQUEST_METHOD"]="GET"; $_SERVER["HTTP_HOST"]="velqnutrition.com"; require "image-patch.php"; require "nutrition-content.php";',route],
    {encoding:'utf8',maxBuffer:16*1024*1024,timeout:15000});
  assert.equal(result.status,0,result.stderr||route);
  assert(!/Fatal error|Parse error/.test(result.stdout+result.stderr),route+' PHP error');
  assert(result.stdout.includes(heading),route+' missing query-specific answer');
  const expectedAnswer = route.endsWith("high-protein-high-fiber-snacks-no-refrigeration") ? /id="velq-portable-snacks"/g : /id="velq-ranking-answer"/g;
  assert.equal((result.stdout.match(expectedAnswer)||[]).length,1,route+' missing or duplicate answer');
  assert.equal((result.stdout.match(/<h1\b/gi)||[]).length,1,route+' expected exactly one H1');
  assert(result.stdout.includes('https://velqnutrition.com'+route),route+' canonical missing');
}
assert(fiberPowder.includes('Metamucil fiber gummies vs. powder: check the exact fiber source'));
assert(!home.includes('id="velq-ranking-answer"'),'Article-specific section leaked onto homepage');
console.log('PASS: five routed article improvements, static fiber comparison, unique answers, and homepage isolation.');


// Test the actual routed Journal, snack guides and standalone HTML, not synthetic content.
const editorialSource=fs.readFileSync('editorial-content-extension.php','utf8');
const editorialRoutes=[...editorialSource.matchAll(/^\s*'(\/(?:blog|guides)\/[^']+)' => \[/gm)].map(m=>m[1]);
assert.equal(editorialRoutes.length,29,'Expected all bundled editorial routes');
const standaloneEditorial=[
 '/blog/fiber-gummies-vs-fiber-powder',
 '/guides/why-does-clear-protein-foam',
 '/guides/can-you-mix-protein-and-electrolytes'
];
const standaloneHubs=[
 '/blog/category/healthy-candy','/blog/category/pre-workout',
 '/blog/category/functional-gummies','/blog/category/weight-management'
];
function editorialRender(route){
 if([...standaloneEditorial,...standaloneHubs].includes(route)){
   return fs.readFileSync(route.slice(1)+'/index.html','utf8');
 }
 const research=['/blog/protein-gummies-with-fiber-comparison','/tools/serving-comparison-calculator','/tools/nutrition-label-value-calculator'];
 const handler=research.includes(route)?'research-content.php':route.startsWith('/blog/')?'nutrition-content.php':'velq-site.php';
 const result=spawnSync('php',['-d','display_errors=1','-r',
   '$_SERVER["REQUEST_URI"]=$argv[1]; $_SERVER["REQUEST_METHOD"]="GET"; $_SERVER["HTTP_HOST"]="velqnutrition.com"; require "image-patch.php"; require $argv[2];',route,handler],
   {encoding:'utf8',maxBuffer:16*1024*1024,timeout:15000});
 assert.equal(result.status,0,route+' PHP render failed: '+(result.stderr||''));
 assert(!/Fatal error|Parse error/.test(result.stdout+result.stderr),route+' PHP error');
 return result.stdout;
}
const editorialTargets=new Set();
for(const route of [...editorialRoutes,...standaloneEditorial]){
 const html=editorialRender(route);
 assert.equal((html.match(/<h1\b/gi)||[]).length,1,route+' should preserve its original primary heading');
 assert.equal((html.match(/id="velq-editorial-refresh"/g)||[]).length,1,route+' expected exactly one contextual section');
 const section=html.match(/<section id="velq-editorial-refresh"[\s\S]*?<\/section>/i)?.[0];
 assert(section,route+' contextual section missing');
 const links=[...section.matchAll(/href="(\/[^"]+)"/g)].map(m=>m[1]);
 assert.equal(new Set(links).size,2,route+' must have two distinct contextual links');
 assert(!links.includes(route),route+' contains a self-link');
 for(const target of links)editorialTargets.add(target);
 if(!standaloneEditorial.includes(route)){
   const again=render(route,html);
   assert.equal((again.match(/id="velq-editorial-refresh"/g)||[]).length,1,route+' repeated filter duplicated section');
 }
}
for(const target of editorialTargets){
 const html=editorialRender(target);
 assert(/<html\b/i.test(html)&&/<h1\b/i.test(html),target+' contextual destination did not render an HTML page');
}
assert(!home.includes('id="velq-editorial-refresh"'),'Editorial sections leaked onto homepage');
assert.equal(render('/api/waitlist',api),api,'Editorial pass changed waitlist response');
const snackGuide=editorialRender('/guides/protein-and-fiber-snacks');
assert(snackGuide.includes('High-Protein, High-Fiber Snacks: Ideas for Work and Travel | Velq'),'Missing differentiated snack guide title');
console.log('PASS: 32 existing editorial URLs, 64 contextual links, destination rendering, heading preservation, idempotence and waitlist isolation.');


// New articles must have unique canonical URLs, references, and discoverable inbound links.
const newJournalRoutes=['/blog/sugar-free-gummies-vs-no-added-sugar','/blog/high-protein-snacks-to-buy'];
const staticSitemap=fs.readFileSync('sitemap.xml','utf8');
const generatedSitemap=render('/sitemap.xml',staticSitemap);
const journalIndex=editorialRender('/blog/category/protein');
const candyHub=fs.readFileSync('blog/category/healthy-candy/index.html','utf8');
for (const route of newJournalRoutes) {
 const html=fs.readFileSync(route.slice(1)+'/index.html','utf8');
 assert.equal((html.match(/<h1\b/gi)||[]).length,1,route+' unique H1');
 assert(html.includes('rel="canonical" href="https://velqnutrition.com'+route+'"'),route+' canonical');
 assert(html.includes('https://www.fda.gov/food/nutrition-facts-label/'),route+' FDA reference missing');
 assert(html.includes('Refer to the finished label; we have not independently tested its performance against other products.'),route+' label and independent-testing disclosure');
 assert(html.includes('href="/products/strawberry-protein-fiber-gummies"'),route+' current product path missing');
 for (const xml of [staticSitemap,generatedSitemap]) assert.equal(xml.split('<loc>https://velqnutrition.com'+route+'</loc>').length-1,1,route+' exactly one sitemap entry');
}
assert(candyHub.includes('href="'+newJournalRoutes[0]+'"'),'Candy hub link missing');
assert(journalIndex.includes('href="'+newJournalRoutes[1]+'"'),'Protein hub link missing');
const generatedFromLegacy=render('/sitemap.xml',staticSitemap.replace(/<url><loc>https:\/\/velqnutrition\.com\/blog\/(?:sugar-free-gummies-vs-no-added-sugar|high-protein-snacks-to-buy)<\/loc><\/url>/g,''));
for(const route of newJournalRoutes) assert(generatedFromLegacy.includes('<loc>https://velqnutrition.com'+route+'</loc>'),route+' generated sitemap entry missing');
assert.equal(render('/api/waitlist',api),api,'New articles changed waitlist response');
console.log('PASS: new article metadata, citations, sitemap inclusion, inbound links and waitlist isolation.');
