// E2E: release 1.28.0 — "what progressed this week" (spec 39). Staff open
// the preview of the weekly email from the case overview: it has the week's
// card and one photo from the site, which loads; it fits a 320px phone with
// and without its <style> block. The client finds the weekly email on the
// account page, turns it off, and back on. axe on the preview and the account
// page.
// Runs after phase13.e2e.js, with the sessions phase3.e2e.js saved; the
// earlier journeys published updates and photos this week.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const S = process.argv[2];
const BASE = 'http://127.0.0.1:8088';
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const out = (n) => path.join(S, 'e2e', n);
const results = [];
const check = (name, ok, detail = '') => { results.push({ name, ok, detail }); console.log((ok ? 'PASS ' : 'FAIL ') + name + (detail ? '  — ' + detail : '')); };

async function axe(page, label) {
  await page.evaluate(() => window.scrollTo(0, 0));
  await page.addScriptTag({ content: AXE });
  const r = await page.evaluate(async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] })).violations.map(v => ({ id: v.id, nodes: v.nodes.length, sample: v.nodes[0] && v.nodes[0].target.join(' ') })));
  check('axe: ' + label, r.length === 0, r.length ? JSON.stringify(r) : '0 violations');
}

(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const watch = (p) => {
    p.on('pageerror', e => errors.push(e.message));
    p.on('response', r => { if (r.status() >= 400 && r.request().resourceType() !== 'document') errors.push(r.status() + ' ' + r.url()); });
  };

  // ---------- Staff: the preview of the weekly email ----------
  const mctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'staff-state.json') });
  const page = await mctx.newPage();
  watch(page);
  await page.goto(BASE + '/portal/manage/case/1/');
  const link = page.locator('a', { hasText: 'תצוגה מקדימה של המייל השבועי' });
  check('the case overview offers the preview of the weekly email', (await link.count()) === 1 && (await page.textContent('.dxa-weekly')).includes('בכל יום שישי'));

  await page.goto(await link.getAttribute('href'));
  const html = await page.content();
  const loaded = await page.evaluate(() => [...document.images].filter(i => /thumb/.test(i.src)).map(i => ({ ok: i.complete && i.naturalWidth > 0, width: i.getAttribute('width'), alt: i.alt })));
  check('the preview is the weekly email: the week in the case and the stage', html.includes('מה התקדם השבוע') && html.includes('השבוע בתיק') && html.includes('עדכוני התקדמות') && html.includes('שלב'), (await page.title()));
  check('one photo from the site, loaded, no wider than the card, with its text', loaded.length === 1 && loaded[0].ok && Number(loaded[0].width) <= 532 && html.includes('צילום השבוע'), JSON.stringify(loaded));
  check('the photo comes with a link to the photo journal', html.includes('לכל הצילומים באזור האישי'));
  await axe(page, 'weekly email preview');
  await page.screenshot({ path: out('140-weekly-email.png'), fullPage: true });

  // The email on a 320px phone, as sent and without its <style> block.
  const phone = await browser.newContext({ viewport: { width: 320, height: 700 }, storageState: path.join(S, 'staff-state.json') });
  const small = await phone.newPage();
  const wide = [];
  for (const [mode, body] of [['as sent', html], ['without <style>', html.replace(/<style[\s\S]*?<\/style>/g, '')]]) {
    await small.setContent(body.replace('<head>', '<head><base href="' + BASE + '/">'), { waitUntil: 'load' });
    const width = await small.evaluate(() => document.documentElement.scrollWidth);
    if (width > 320) wide.push(mode + ' ' + width + 'px');
  }
  check('the weekly email fits a 320px phone, with or without its <style> block', wide.length === 0, wide.join(' | '));
  // The picture of the phone view comes from the preview itself, signed in, so the photo loads.
  await small.goto(page.url());
  const phonePhoto = await small.evaluate(() => [...document.images].filter(i => /thumb/.test(i.src)).map(i => i.complete && i.naturalWidth > 0 && i.getBoundingClientRect().width <= 320));
  check('on the phone the photo loads and fits the screen', phonePhoto.length === 1 && phonePhoto[0], JSON.stringify(phonePhoto));
  await small.screenshot({ path: out('141-weekly-email-phone.png'), fullPage: true });
  await phone.close();

  // ---------- Client: keep it or stop it ----------
  const cctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'client-state.json') });
  const client = await cctx.newPage();
  watch(client);
  const save = async (on) => {
    await client.locator('#dxp-weekly').setChecked(on);
    await Promise.all([client.waitForURL(/done=saved/), client.click('form:has(#dxp-weekly) button[type="submit"]')]);
  };
  await client.goto(BASE + '/portal/account/');
  const label = await client.textContent('label[for="dxp-weekly"]').catch(() => '');
  check('the account page offers the weekly email, on by default, with its hint', label.includes('מה התקדם השבוע') && await client.isChecked('#dxp-weekly') && (await client.getAttribute('#dxp-weekly', 'aria-describedby')) === 'dxp-weekly-hint', label);
  await axe(client, 'account page with the weekly email');
  await client.locator('.dxp-box', { has: client.locator('#dxp-weekly') }).screenshot({ path: out('142-account-weekly.png') });

  await save(false);
  check('turned off, it stays off', (await client.textContent('.dxp-notice')).length > 0 && !(await client.isChecked('#dxp-weekly')));
  await save(true);
  check('and back on', await client.isChecked('#dxp-weekly'));

  // The email modes keep working next to it.
  const mode = client.locator('input[type="radio"][name^="mode"]:checked').first();
  check('the email mode of the case is still chosen', (await mode.count()) === 1);

  check('no script errors or failed assets', errors.length === 0, errors.join(' | '));
  fs.writeFileSync(out('phase14-results.json'), JSON.stringify(results, null, 2));
  await browser.close();
  process.exit(results.every(r => r.ok) ? 0 : 1);
})().catch(e => { console.error(e); process.exit(2); });
