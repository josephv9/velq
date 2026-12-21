#!/usr/bin/env node
'use strict';
// Render the actual editorial route handlers. No live traffic, checkout,
// customer data, external requests, or signup submissions.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const {spawnSync} = require('node:child_process');
const origin = 'https://velqnutrition.com';
const routes = [
  ['/blog/protein-gummies-with-fiber-comparison','research-content.php','id="combined-format-comparison"'],
  ['/blog/best-fiber-gummies-2026','nutrition-content.php','id="velq-fiber-criteria"'],
  ['/blog/category/functional-gummies','static','id="protein-fiber-energy-combinations"'],
  ['/blog/high-protein-high-fiber-snacks-no-refrigeration','nutrition-content.php','data-velq-query-answer="portable-combination"'],
  ['/blog/caffeine-gummies-vs-energy-drinks','nutrition-content.php','data-velq-query-answer="energy-value"'],
  ['/blog/fiber-gummies-vs-psyllium-husk','nutrition-content.php','hypothetical $15 package with 30 servings'],
  ['/tools/protein-fiber-calculator','velq-site.php','See Velq product details, ingredients and current purchase options']
];
function render(route, entry) {
  const code = '$_SERVER["REQUEST_URI"]=$argv[1]; $_SERVER["REQUEST_METHOD"]="GET"; $_SERVER["HTTP_HOST"]="velqnutrition.com"; $_SERVER["QUERY_STRING"]=""; require "image-patch.php"; if($argv[2]==="static"){readfile(ltrim($argv[1],"/")."/index.html");}else{require $argv[2];}';
  const result=spawnSync('php',['-d','display_errors=1','-r',code,route,entry],{encoding:'utf8',maxBuffer:16*1024*1024,timeout:30000});
  assert.equal(result.status,0,route+' PHP failed: '+(result.stderr||result.error?.message));
  assert(!/Fatal error|Parse error|Warning:|Uncaught (?:Error|Exception)/.test(result.stdout+result.stderr),route+' PHP diagnostic');
  return result.stdout;
}
function attr(tag,key){return tag.match(new RegExp('\\b'+key+'\\s*=\\s*["\\x27]([^"\\x27]*)["\\x27]','i'))?.[1];}
for (const [route,entry,marker] of routes) {
  const html=render(route,entry);
  assert(/<html\b/i.test(html),route+' did not render HTML');
  assert.equal((html.match(/<h1\b/gi)||[]).length,1,route+' needs exactly one H1');
  assert.equal(html.split(marker).length-1,1,route+' answer missing or duplicated: '+marker);
  const canonicals=(html.match(/<link\b[^>]*>/gi)||[]).filter(tag=>attr(tag,'rel')==='canonical');
  assert.equal(canonicals.length,1,route+' needs one canonical');
  assert.equal(attr(canonicals[0],'href'),origin+route,route+' canonical mismatch');
  const title=html.match(/<title\b[^>]*>(.*?)<\/title>/is)?.[1];
  assert(title&&title.trim().length>10,route+' title missing');
  const metas=(html.match(/<meta\b[^>]*>/gi)||[]);
  const description=metas.find(tag=>attr(tag,'name')==='description');
  assert(description&&attr(description,'content')?.length>30,route+' description missing');
  for(const tag of metas.filter(tag=>/^(robots|googlebot|bingbot)$/i.test(attr(tag,'name')||''))) {
    assert(!/\bnoindex\b/i.test(attr(tag,'content')||''),route+' unexpectedly noindexed');
  }
  assert(/href=["'](?:\/products\/strawberry-protein-fiber-gummies|\/#velq-checkout)["']/i.test(html),route+' missing current product path');
  assert(!html.includes('Strawberry protein + fiber gummies are coming soon.'),route+' stale announcement');
  assert(!html.includes('Velq is not available for sale yet.'),route+' stale availability');
  for(const schema of html.matchAll(/<script\b[^>]*type=["']application\/ld\+json["'][^>]*>([\s\S]*?)<\/script>/gi)) JSON.parse(schema[1]);
  console.log('PASS',route,title.replace(/&amp;/g,'&'));
}
const sitemap=render('/sitemap.xml','nutrition-content.php');
const xml = spawnSync('python3',['-c','import sys,xml.etree.ElementTree as E,json; r=E.fromstring(sys.stdin.read()); n={"s":"http://www.sitemaps.org/schemas/sitemap/0.9"}; print(json.dumps([(x.findtext("s:loc",namespaces=n),x.findtext("s:lastmod",namespaces=n)) for x in r.findall("s:url",n)]))'],{input:sitemap,encoding:'utf8',timeout:15000});
assert.equal(xml.status,0,xml.stderr);
const entries=JSON.parse(xml.stdout);
assert.equal(new Set(entries.map(x=>x[0])).size,entries.length,'Duplicate sitemap URL');
for(const [route] of routes){
  const entry=entries.find(x=>x[0]===origin+route);
  assert(entry,route+' missing from sitemap');
  assert.equal(entry[1],'2026-12-21',route+' release date incorrect');
}
console.log('PASS seven edited sitemap dates and unique canonical URLs');
const fixture='{"ok":true,"newLead":false}';
const result=spawnSync('php',['-r','$_SERVER["REQUEST_URI"]="/api/waitlist"; require "image-patch.php"; echo $argv[1];',fixture],{encoding:'utf8',timeout:10000});
assert.equal(result.status,0,result.stderr);
assert.equal(result.stdout,fixture,'Non-HTML API response changed');
console.log('PASS non-HTML API response untouched');
