// E2E: release 1.16.0 — the signature in the PDF. The manager uploads an
// agreement PDF and chooses where the signature goes; a PDF saved compressed
// (as Word does) is kept with a warning and the way to fix it. The client
// signs in the portal with a drawing; a signed copy appears for both: the
// original pages with the signature stamped, and a confirmation page.
// axe on the upload form and the signed state. Runs after phase10.e2e.js,
// with the sessions phase3.e2e.js saved.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const S = process.argv[2];
const BASE = 'http://127.0.0.1:8088';
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const out = (n) => path.join(S, 'e2e', n);
const fixture = (n) => path.join(__dirname, '..', 'fixtures', n);
const results = [];
const check = (name, ok, detail = '') => { results.push({ name, ok, detail }); console.log((ok ? 'PASS ' : 'FAIL ') + name + (detail ? '  — ' + detail : '')); };
// Pages of a PDF: page objects, not the page tree.
const pageCount = (bytes) => (bytes.toString('latin1').match(/\/Type\s*\/Page(?![s\w])/g) || []).length;

async function axe(page, label) {
  await page.evaluate(() => window.scrollTo(0, 0));
  await page.addScriptTag({ content: AXE });
  const r = await page.evaluate(async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] })).violations.map(v => ({ id: v.id, nodes: v.nodes.length, sample: v.nodes[0] && v.nodes[0].target.join(' ') })));
  check('axe: ' + label, r.length === 0, r.length ? JSON.stringify(r) : '0 violations');
}

async function draw(page, canvas) {
  await page.locator(canvas).scrollIntoViewIfNeeded();
  const box = await page.locator(canvas).boundingBox();
  await page.mouse.move(box.x + 30, box.y + 60);
  await page.mouse.down();
  await page.mouse.move(box.x + 120, box.y + 25, { steps: 10 });
  await page.mouse.move(box.x + 200, box.y + 90, { steps: 10 });
  await page.mouse.move(box.x + 290, box.y + 40, { steps: 10 });
  await page.mouse.up();
}

async function upload(page, caseUrl, title, file, spot, pageNo) {
  await page.goto(caseUrl + '?tab=documents');
  if (!(await page.locator('#form-document').evaluate(e => e.open))) await page.click('#form-document summary');
  await page.selectOption('#dxa-document-kind', 'agreement');
  await page.fill('#dxa-document-title', title);
  await page.setInputFiles('#dxa-document-file', file);
  await page.selectOption('#dxa-document-sign_spot', spot);
  await page.fill('#dxa-document-sign_page', pageNo);
  await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('#form-document [type=submit]')]);
}

(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const watch = (p) => {
    p.on('pageerror', e => errors.push(e.message));
    p.on('response', r => { if (r.status() >= 400 && r.request().resourceType() !== 'document') errors.push(r.status() + ' ' + r.url()); });
  };

  // ---------- Manager: the agreement, and where the signature goes ----------
  const mctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'staff-state.json') });
  const page = await mctx.newPage();
  watch(page);
  const caseUrl = BASE + '/portal/manage/case/1/';
  await page.goto(caseUrl + '?tab=documents');
  if (!(await page.locator('#form-document').evaluate(e => e.open))) await page.click('#form-document summary');
  check('the upload form asks where the signature goes: a place (default bottom left) and a page', (await page.inputValue('#dxa-document-sign_spot')) === 'bottom-left' && (await page.locator('#dxa-document-sign_page').getAttribute('placeholder')) === 'אחרון' && (await page.textContent('.dxa-stamp legend')).includes('איפה החתימה תופיע'));
  await axe(page, 'documents tab with the signature place');

  await upload(page, caseUrl, 'הסכם ליווי לחתימה', fixture('agreement-compressed.pdf'), 'bottom-left', '');
  check('a compressed PDF (as Word saves) is kept, with a warning and the way to fix it', (await page.locator('.notice-warning').count()) === 1 && (await page.textContent('.notice-warning')).includes('PDF/A'));

  await upload(page, caseUrl, 'הסכם ליווי לחתימה', fixture('agreement.pdf'), 'top-center', '9');
  check('a page past the end is refused on its field', (await page.getAttribute('#dxa-document-sign_page', 'aria-invalid')) === 'true' && (await page.textContent('#dxa-document-sign_page-error')).includes('פחות עמודים'));

  await upload(page, caseUrl, 'הסכם ליווי לחתימה', fixture('agreement.pdf'), 'bottom-left', '');
  check('the agreement is uploaded, and says where the signature will go', (await page.textContent('.notice-success')).includes('המסמך הועלה') && (await page.textContent('#wpbody, main')).includes('החתימה תוטמע בקובץ: למטה משמאל, בעמוד האחרון'));
  const row = page.locator('tr', { has: page.locator('a', { hasText: 'הסכם ליווי לחתימה' }) }).filter({ hasText: 'החתימה תוטמע' });
  const id = new URL(await row.locator('a', { hasText: 'הסכם ליווי לחתימה' }).first().getAttribute('href'), BASE).searchParams.get('document_id');
  check('the new agreement has an id', /^\d+$/.test(id || ''), String(id));

  // ---------- Client: signs with a drawing ----------
  const cctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'client-state.json') });
  const client = await cctx.newPage();
  watch(client);
  await client.goto(BASE + '/portal/');
  const portalCase = client.url().split('?')[0];
  await client.goto(portalCase + '?tab=documents');
  await client.click('#sign-' + id + ' summary');
  await client.fill('#dxp-sign-' + id + '-name', 'משפחת כהן');
  await draw(client, '#sign-' + id + ' canvas');
  await client.check('#dxp-sign-ok-' + id);
  await Promise.all([client.waitForNavigation({ waitUntil: 'load' }), client.click('#sign-' + id + ' [type=submit]')]);
  const copyLink = client.locator('.dxp-signed-copy a').first();
  check('after signing, the client can download the signed copy', (await copyLink.count()) === 1 && (await copyLink.textContent()).includes('המסמך החתום'));
  await axe(client, 'portal documents with a signed copy');

  const res = await client.request.get(await copyLink.getAttribute('href'));
  const bytes = await res.body();
  fs.writeFileSync(out('signed-copy.pdf'), bytes);
  check('the signed copy is a PDF: the two pages and a confirmation page', res.status() === 200 && /pdf/.test(res.headers()['content-type'] || '') && bytes.slice(0, 5).toString() === '%PDF-' && pageCount(bytes) === 3, res.status() + ' ' + (res.headers()['content-type'] || '') + ' pages=' + pageCount(bytes));

  // ---------- Manager: sees the copy next to the agreement ----------
  await page.goto(caseUrl + '?tab=documents');
  const copy = page.locator('a.dxa-signed-copy');
  check('the manager sees "signed by" and the signed copy', (await copy.count()) >= 1 && (await page.textContent('#wpbody, main')).includes('נחתם על ידי משפחת כהן'));
  const staff = await page.request.get(await copy.first().getAttribute('href'));
  check('the manager downloads the same signed copy', staff.status() === 200 && (await staff.body()).length === bytes.length);
  check('the copy is not listed as a document of its own', (await page.locator('tr', { hasText: 'הסכם ליווי לחתימה (חתום)' }).count()) === 0);

  check('no script errors or failed assets', errors.length === 0, errors.join(' | '));
  fs.writeFileSync(out('phase11-results.json'), JSON.stringify(results, null, 2));
  await browser.close();
  process.exit(results.every(r => r.ok) ? 0 : 1);
})().catch(e => { console.error(e); process.exit(2); });
