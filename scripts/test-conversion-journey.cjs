#!/usr/bin/env node
'use strict';
// Test the local rendered site only. All vendor requests and signup submissions are mocked.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require(process.env.CODEX_PRIMARY_RUNTIME_NODE_MODULES ? process.env.CODEX_PRIMARY_RUNTIME_NODE_MODULES + '/playwright' : 'playwright');
const base = process.env.VELQ_QA_BASE || 'http://127.0.0.1:8766';
assert(/^http:\/\/127\.0\.0\.1:\d+$/.test(base), 'Only a local test server is permitted');
const output = process.env.VELQ_QA_OUTPUT || '/tmp/velq-conversion-qa';
fs.mkdirSync(output, { recursive: true });
(async () => {
  const browser = await chromium.launch({ headless: true, ...(process.env.VELQ_CHROMIUM_PATH ? { executablePath: process.env.VELQ_CHROMIUM_PATH } : {}), args: ['--no-sandbox', '--disable-dev-shm-usage'] });
  const results = [];
  try {
    for (const width of [390, 1440]) {
      const context = await browser.newContext({ viewport: { width, height: width < 600 ? 844 : 1000 }, reducedMotion: 'reduce' });
      const errors = []; let signupPosts = 0;
      await context.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.origin !== base) return route.fulfill({ status: 200, contentType: 'text/javascript', body: '' });
        if (url.pathname === '/api/waitlist') {
          signupPosts++;
          return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ ok: true, status: 'confirmed', newLead: true, eventId: 'local-journey-' + width }) });
        }
        return route.continue();
      });
      const page = await context.newPage();
      page.on('pageerror', error => errors.push(error.message));
      let response = await page.goto(base + '/products/strawberry-protein-fiber-gummies', { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200);
      assert.equal(await page.locator('h1').count(), 1);
      assert.equal(await page.locator('#waitlist-form').count(), 1);
      const scriptNames = await page.locator('script[src]').evaluateAll(nodes => nodes.map(n => new URL(n.src).pathname));
      for (const path of ['/analytics.js', '/velq-analytics.js', '/velq-waitlist.js', '/app.js', '/velq-lead-capture.js']) assert.equal(scriptNames.filter(x => x === path).length, 1, path + ' loaded twice');
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1), false, 'Product page overflows at ' + width);
      assert.equal(await page.evaluate(() => Array.from(window.dataLayer || []).filter(x => x[0] === 'event' && x[1] === 'product_detail_view').length), 1);
      assert.equal(signupPosts, 0, 'Viewing a product must not subscribe');
      await page.screenshot({ path: output + '/product-' + width + '.png', fullPage: true });
      const schema = await page.locator('script[type="application/ld+json"]').allTextContents();
      schema.forEach(json => JSON.parse(json));
      assert(!schema.join('').includes('"offers"'), 'Prelaunch details must not invent a purchasable offer');
      response = await page.goto(base + '/blog/protein-and-fiber-gummies-buying-guide', { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200);
      assert.equal(await page.locator('#waitlist-form').count(), 0, 'Article expectation changed');
      // The live checkout target is private to the launch release. Verify the
      // actual article link and its navigation; the local server renders the
      // packed fallback, while a separate live probe verifies the checkout anchor.
      const shop = page.locator('a[href="/#velq-checkout"]').first();
      assert(await shop.count(), 'Article purchase CTA missing');
      await Promise.all([page.waitForURL(base + '/#velq-checkout'), shop.click()]);
      assert.equal(signupPosts, 0, 'Purchase CTA must not silently subscribe');
      assert.equal(await page.locator('#velq-early-access [role="dialog"]').isVisible(), false, 'Retired lead dialog opened on purchase CTA');
      assert.equal(errors.length, 0, 'Page errors: ' + errors.join('; '));
      results.push({ width, scriptsLoadedOnce: true, mockedSignups: signupPosts, articlePurchaseNavigation: true, productView: true, pageErrors: errors });
      await context.close();
    }
    console.log(JSON.stringify({ status: 'PASS', results, screenshots: output, liveSignups: 0, externalAnalyticsRequests: 0 }, null, 2));
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
