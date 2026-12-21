#!/usr/bin/env node
'use strict';
// Inspect the packed legacy fallback homepage and verify the older
// responsive WebP variants remain valid files for pages still referencing them.
// No live requests, customer signups or analytics events.
const fs = require('node:fs');
const assert = require('node:assert/strict');
const {spawnSync} = require('node:child_process');

const assets = [
  'velq-strawberry-gummies-hero-20261015-v3',
  'velq-gummies-packshot-20261015-v2'
];
for (const name of assets) {
  for (const width of [480,800,1200]) {
    const filename = 'assets/' + name + '-' + width + '.webp';
    assert(fs.existsSync(filename), 'Missing existing WebP asset: ' + filename);
    const bytes = fs.readFileSync(filename).subarray(0,12);
    assert.equal(bytes.toString('ascii',0,4), 'RIFF', 'Invalid RIFF: ' + filename);
    assert.equal(bytes.toString('ascii',8,12), 'WEBP', 'Invalid WebP: ' + filename);
  }
}
function php(program) {
  const r = spawnSync('php', ['-d', 'display_errors=1','-r',program],{
    encoding:'utf8',timeout:20000,maxBuffer:16*1024*1024
  });
  assert.equal(r.status,0,r.stderr || r.error?.message || 'PHP response failed');
  return r.stdout;
}
const home = php('$_SERVER["REQUEST_URI"]="/";$_SERVER["HTTP_HOST"]="velqnutrition.com";$_SERVER["REQUEST_METHOD"]="GET"; require "image-patch.php"; require "velq-site.php";');
const current='https://cdn.shopify.com/s/files/1/0723/8372/5647/files/d3ef23e7cd30_ea07ba46-057d-481d-9a2f-74c7697b3dd7_1.jpg?v=1796438425';
const hero=(home.match(/<img\b[^>]*class="approved-cover-art"[^>]*>/i)||[])[0];
assert(hero && hero.includes('src="'+current+'"'),'Current approved homepage lifestyle hero not rendered');
assert(hero.includes('fetchpriority="high"'),'Approved hero lost its high load priority');
const desktop=current;
const desktopBytes = fs.readFileSync('assets/velq-sunset-ride-desktop-20261201.webp').subarray(0,12);
assert.equal(desktopBytes.toString('ascii',0,4), 'RIFF', 'Invalid desktop hero RIFF');
assert.equal(desktopBytes.toString('ascii',8,12), 'WEBP', 'Invalid desktop hero WebP');
const desktopMedia='(min-width: 1024px) and (hover: hover) and (pointer: fine)';
const picture=(home.match(/<picture\b[^>]*>(?:(?!<\/picture>)[\s\S])*<img\b[^>]*class="approved-cover-art"[^>]*>(?:(?!<\/picture>)[\s\S])*<\/picture>/i)||[])[0];
assert(picture && picture.includes('srcset="'+desktop+'"') && picture.includes('media="'+desktopMedia+'"') && picture.includes('type="image/jpeg"'),'Desktop image source missing or incorrectly scoped');
const preloads=(home.match(/<link\b[^>]*data-velq-responsive-preload[^>]*>/gi)||[]);
assert.equal(preloads.length,2,'Two mutually exclusive hero preloads are required');
const desktopPreload=preloads.find(tag=>tag.includes('href="'+desktop+'"') && tag.includes('media="'+desktopMedia+'"'));
const mobilePreload=preloads.find(tag=>tag.includes('href="'+current+'"') && tag.includes('media="not all and '+desktopMedia+'"'));
assert(desktopPreload && desktopPreload.includes('media="'+desktopMedia+'"') && desktopPreload.includes('type="image/jpeg"') && desktopPreload.includes('fetchpriority="high"'),'Desktop preload must match the desktop source');
assert(mobilePreload && mobilePreload.includes('media="not all and '+desktopMedia+'"') && mobilePreload.includes('fetchpriority="high"'),'Original image preload must be exclusive to non-desktop devices');
assert(home.includes('id="waitlist-form"'),'Current homepage waitlist form missing');
const unrelatedInput=Buffer.from('<html><head></head><body><img src="/assets/unrelated.png" width="20" height="20"></body></html>').toString('base64');
const unrelated=php('$_SERVER["REQUEST_URI"]="/compare";require "image-patch.php";echo base64_decode("'+unrelatedInput+'");');
assert(unrelated.includes('src="/assets/unrelated.png"'),'Unrelated assets should not be rewritten');
assert(!unrelated.includes('data-velq-responsive-preload'),'No homepage preload on unrelated pages');
console.log('PASS: six valid responsive WebPs retained; legacy fallback hero, matching preload, priority and waitlist; unrelated images unchanged.');

const auditInput=Buffer.from('<html><head><title>Fixture</title></head><body><main><a href="https://www.myplate.gov/web/web/eat-healthy/protein-foods">MyPlate</a><a href="/guides/">Guides</a></main></body></html>').toString('base64');
const growth=(path)=>php('require "seo-growth-extension.php";echo velq_growth_response(base64_decode("'+auditInput+'"),'+JSON.stringify(path)+');');
const audited=growth('/guides/protein-and-fiber-snacks-for-work');
assert(audited.includes('previous-dietary-guidelines/2020'),'Historical nutrition source missing');
assert(audited.includes('current-dietary-guidelines'),'Current federal nutrition guidance missing');
assert(!audited.includes('www.myplate.gov/web/web/'),'Retired malformed source remains');
assert(growth('/terms/').includes('href="/guides"'),'Canonical guide destination missing');
assert(growth('/unrelated').includes('www.myplate.gov/web/web/'),'Unrelated source should not be rewritten');
console.log('PASS: scoped nutrition reference and internal canonical link regression tests.');
