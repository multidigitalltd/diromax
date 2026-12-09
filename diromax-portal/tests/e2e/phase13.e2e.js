// E2E: release 1.27.0 — the property's value (spec 38). Staff record
// estimates in the manager app: the first is the starting point, a wrong
// amount comes back with its error, one is kept internal, one is changed and
// the internal one deleted. The client sees the value now, the rise and the
// chart, which climbs to the right; a point's tooltip opens from the
// keyboard; the numbers are in a table too; the waiting update email has the
// card. axe on the tab and on the client's page, and the card on a phone.
// Runs after phase12.e2e.js, with the sessions phase3.e2e.js saved.
const { chromium, devices } = require('playwright');
const fs = require('fs');
const path = require('path');
const S = process.argv[2];
const BASE = 'http://127.0.0.1:8088';
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const out = (n) => path.join(S, 'e2e', n);
const results = [];
const check = (name, ok, detail = '') => { results.push({ name, ok, detail }); console.log((ok ? 'PASS ' : 'FAIL ') + name + (detail ? '  — ' + detail : '')); };
// Days back from today, as the date field takes them; a few days of margin keep clear of time zones.
const day = (back) => new Date(Date.now() - back * 864e5).toISOString().slice(0, 10);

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
  const caseUrl = BASE + '/portal/manage/case/1/';

  // ---------- Staff: the estimates ----------
  const mctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'staff-state.json') });
  const page = await mctx.newPage();
  watch(page);
  const notice = () => page.textContent('.notice-success').catch(() => '');
  const rows = () => page.locator('.dxa-values tbody tr');
  const add = async (date, amount, source, opts = {}) => {
    if (!(await page.locator('#form-value').evaluate(e => e.open))) await page.click('#form-value summary');
    await page.fill('#dxa-value-valued_on', date);
    await page.fill('#dxa-value-amount', amount);
    await page.fill('#dxa-value-source', source);
    await page.fill('#dxa-value-note', opts.note || '');
    await page.locator('#form-value input[name="visible"]').setChecked(!opts.hidden);
    await page.locator('#form-value input[name="notify"]').setChecked(!!opts.notify);
    await page.click('#form-value button[type="submit"]');
    await page.waitForLoadState('domcontentloaded');
  };

  await page.goto(caseUrl + '?tab=value');
  check('the value tab is in the bar and starts empty, with the form open', (await page.locator('a[href*="tab=value"]').count()) > 0 && (await page.textContent('.dxa-main, body')).includes('עדיין אין הערכות שווי') && await page.locator('#form-value').evaluate(e => e.open));
  await axe(page, 'value tab, empty');

  await add(day(160), '2,450,000', 'שמאי מקרקעין', { note: 'המצב לפני העבודה' });
  check('the first estimate is saved', (await notice()).includes('ההערכה נשמרה') && (await rows().count()) === 1);

  await add(day(60), '12abc', 'הערכת שוק');
  const amountError = await page.textContent('#dxa-value-amount-error').catch(() => '');
  check('a wrong amount comes back with its error, the form open and what was typed kept', amountError.includes('מספר חיובי') && (await page.getAttribute('#dxa-value-amount', 'aria-invalid')) === 'true' && (await page.inputValue('#dxa-value-amount')) === '12abc' && (await page.inputValue('#dxa-value-source')) === 'הערכת שוק' && await page.locator('#form-value').evaluate(e => e.open), amountError);
  await page.fill('#dxa-value-amount', '2,620,000');
  await page.click('#form-value button[type="submit"]');
  await page.waitForLoadState('domcontentloaded');
  check('corrected, it is saved', (await notice()).includes('ההערכה נשמרה') && (await rows().count()) === 2);

  await add(day(30), '2,700,000', 'בדיקה פנימית', { hidden: true });
  await add(day(3), '3,180,000', 'שמאי מקרקעין', { notify: true });
  check('asked to, the client will hear of it by email', (await notice()).includes('יקבל עליה עדכון במייל'));
  const growth = (await page.textContent('.dxa-value-growth')).replace(/\s+/g, ' ').trim();
  check('four estimates, newest first, the internal one marked, and the rise', (await rows().count()) === 4 && (await rows().first().textContent()).includes('3,180,000') && (await page.locator('.dxa-values tbody tr', { hasText: 'בדיקה פנימית' }).textContent()).includes('פנימי') && growth === 'מ-2,450,000 ₪ ל-3,180,000 ₪ (+30%)', growth);
  await axe(page, 'value tab with estimates');
  await page.screenshot({ path: out('130-manage-value.png'), fullPage: true });

  const second = page.locator('.dxa-values tbody tr', { hasText: '2,620,000' });
  await second.locator('details > summary').click();
  await second.locator('input[name="amount"]').fill('2,640,000');
  await second.locator('form.dxa-entry button[type="submit"]').click();
  await page.waitForLoadState('domcontentloaded');
  check('an estimate is changed in place', (await notice()).includes('ההערכה עודכנה') && (await page.locator('.dxa-values tbody tr', { hasText: '2,640,000' }).count()) === 1);

  const internal = page.locator('.dxa-values tbody tr', { hasText: 'בדיקה פנימית' });
  await internal.locator('details > summary').click();
  page.once('dialog', d => d.accept());
  await internal.locator('button', { hasText: 'מחיקה' }).click();
  await page.waitForLoadState('domcontentloaded');
  check('the internal one is deleted, after a confirmation', (await notice()).includes('ההערכה נמחקה') && (await rows().count()) === 3);

  await page.goto(caseUrl);
  const preview = await page.request.get(await page.getAttribute('a:has-text("תצוגה מקדימה של המייל")', 'href'));
  const previewHtml = await preview.text();
  check('the waiting update email has the value card, with the rise', preview.status() === 200 && previewHtml.includes('הערכת שווי חדשה לנכס') && previewHtml.includes('3,180,000') && previewHtml.includes('עלייה מאז ההערכה הראשונה') && !previewHtml.includes('2,700,000'));

  // ---------- Client: the value on the overview ----------
  const cctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'client-state.json'), reducedMotion: 'reduce' });
  const client = await cctx.newPage();
  watch(client);
  await client.goto(BASE + '/portal/');
  const portalCase = client.url().split('?')[0];
  const up = (await client.textContent('.dxp-value__up').catch(() => '')).replace(/\s+/g, ' ');
  check('the client sees the value today and how much it rose', (await client.textContent('.dxp-value__v')).trim() === '3,180,000 ₪' && up.includes('730,000 ₪') && up.includes('30%'), up);
  const points = client.locator('.dxp-vchart__pt');
  const first = await points.first().boundingBox();
  const last = await points.last().boundingBox();
  check('three points, none internal, and the line climbs to the right', (await points.count()) === 3 && first.x < last.x && last.y < first.y && !(await client.content()).includes('2,700,000'), JSON.stringify({ first, last }));

  await points.first().focus();
  await client.keyboard.press('Tab');
  await client.keyboard.press('Tab');
  const focused = await client.evaluate(() => ({ last: document.activeElement.classList.contains('dxp-vchart__pt--last'), label: document.activeElement.getAttribute('aria-label'), tip: getComputedStyle(document.activeElement.querySelector('.dxp-vchart__tip')).opacity }));
  check('the keyboard reaches each point; its name and tooltip say the value and the date', focused.last && focused.label.includes('3,180,000 ₪') && focused.label.includes('שמאי מקרקעין') && focused.tip === '1', JSON.stringify(focused));
  await client.locator('.dxp-value').screenshot({ path: out('131-client-value.png') });

  await client.click('.dxp-value__all > summary');
  const table = client.locator('.dxp-value__table tbody tr');
  check('"כל ההערכות" lists them in a table, newest first', (await table.count()) === 3 && (await table.first().textContent()).includes('3,180,000') && (await table.last().textContent()).includes('המצב לפני העבודה'));
  await axe(client, 'client overview with the value card and the table open');

  // ---------- On a phone ----------
  const phone = await browser.newContext({ ...devices['iPhone 13'], storageState: path.join(S, 'client-state.json'), reducedMotion: 'reduce' });
  const small = await phone.newPage();
  watch(small);
  await small.goto(portalCase);
  const fit = await small.evaluate(() => {
    const card = document.querySelector('.dxp-value__card').getBoundingClientRect();
    const labels = [...document.querySelectorAll('.dxp-vchart__grid i, .dxp-vchart__end, .dxp-vchart__x span')].map(e => e.getBoundingClientRect());
    return { page: document.documentElement.scrollWidth <= window.innerWidth, inside: labels.every(r => r.left >= card.left - 1 && r.right <= card.right + 1), labels: labels.length };
  });
  check('on a phone the card fits, with every label inside it', fit.page && fit.inside && fit.labels > 4, JSON.stringify(fit));
  await small.locator('.dxp-value').screenshot({ path: out('132-phone-value.png') });

  check('no script errors or failed assets', errors.length === 0, errors.join(' | '));
  fs.writeFileSync(out('phase13-results.json'), JSON.stringify(results, null, 2));
  await browser.close();
  process.exit(results.every(r => r.ok) ? 0 : 1);
})().catch(e => { console.error(e); process.exit(2); });
