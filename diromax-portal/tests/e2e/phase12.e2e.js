// E2E: release 1.17.0 — the signature on the line where one signs with a
// pen. The manager chooses a PDF to sign: its pages show in the upload form,
// and the manager marks two signature lines, with the mouse and with the
// keyboard. The client signs, and the drawing stands on the first line of
// the signed copy. axe on the form with the preview, and the form on a phone.
// Since 1.22.1 also the dashboard card "מיילים שלא נשלחו": clear one case,
// then all, and the warning at the top of the screen goes away (spec 33).
// Runs after phase11.e2e.js, with the sessions phase3.e2e.js saved.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const zlib = require('zlib');
const S = process.argv[2];
const BASE = 'http://127.0.0.1:8088';
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const out = (n) => path.join(S, 'e2e', n);
const fixture = (n) => path.join(__dirname, '..', 'fixtures', n);
const results = [];
const check = (name, ok, detail = '') => { results.push({ name, ok, detail }); console.log((ok ? 'PASS ' : 'FAIL ') + name + (detail ? '  — ' + detail : '')); };
const K = 72 / 25.4;
const mailFiles = () => new Set(fs.readdirSync(path.join(S, 'mails')));
const mailsSince = (seen) => [...mailFiles()].filter(f => !seen.has(f)).sort().map(f => JSON.parse(fs.readFileSync(path.join(S, 'mails', f), 'utf8')));

// The drawn signatures on each page of the original, from the copy's page
// contents: "w 0 0 h x y" of each image placement, in points.
function drawings(bytes) {
  const pages = [];
  const text = bytes.toString('latin1');
  // Each stream by its /Length: compressed data may end in a byte that looks like the line end.
  const re = /\/Length (\d+)[^>]*>>\s*stream\r?\n/g;
  let m;
  while ((m = re.exec(text))) {
    const start = m.index + m[0].length;
    let content;
    try { content = zlib.inflateSync(bytes.subarray(start, start + Number(m[1]))).toString('latin1'); } catch (e) { continue; }
    if (!content.includes('/TPL')) continue;
    pages.push([...content.matchAll(/q ([0-9.]+) 0 0 ([0-9.]+) ([0-9.]+) ([0-9.]+) cm \/I[0-9]+ Do Q/g)].map(p => p.slice(1, 5).map(Number)));
  }
  return pages;
}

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
  await page.mouse.up();
}

const marks = (page) => page.inputValue('[data-dxa-marker-value]').then(v => (v ? JSON.parse(v) : []));

async function clickAt(page, fx, fy) {
  const canvas = page.locator('[data-dxa-marker-sheet] canvas');
  await canvas.scrollIntoViewIfNeeded();
  const box = await canvas.boundingBox();
  await canvas.click({ position: { x: box.width * fx, y: box.height * fy } });
}

async function choose(page, caseUrl, title) {
  await page.goto(caseUrl + '?tab=documents');
  if (!(await page.locator('#form-document').evaluate(e => e.open))) await page.click('#form-document summary');
  await page.selectOption('#dxa-document-kind', 'agreement');
  await page.fill('#dxa-document-title', title);
  await page.setInputFiles('#dxa-document-file', fixture('agreement.pdf'));
  await page.waitForSelector('[data-dxa-marker][data-dxa-marker-ready="2"]', { timeout: 20000 });
}

(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const watch = (p) => {
    p.on('pageerror', e => errors.push(e.message));
    p.on('response', r => { if (r.status() >= 400 && r.request().resourceType() !== 'document') errors.push(r.status() + ' ' + r.url()); });
  };
  const caseUrl = BASE + '/portal/manage/case/1/';

  // ---------- Manager: marks the lines on the pages ----------
  const mctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'staff-state.json') });
  const page = await mctx.newPage();
  watch(page);
  const scripts = [];
  page.on('request', r => { if (/pdfjs/.test(r.url())) scripts.push(r.url()); });

  await page.goto(caseUrl + '?tab=documents');
  check('pdf.js is not loaded until a PDF is chosen, and the preview is hidden', scripts.length === 0 && (await page.locator('[data-dxa-marker]').isHidden()));

  await choose(page, caseUrl, 'הסכם לחתימה על הקו');
  check('choosing the PDF shows its last page first, from the shipped pdf.js', (await page.textContent('[data-dxa-marker-page]')).trim() === 'עמוד 2 מתוך 2' && scripts.some(u => u.includes('/assets/pdfjs/pdf.min.js')) && scripts.some(u => u.includes('pdf.worker.min.js')), scripts.join(' '));
  const ink = () => page.locator('[data-dxa-marker-sheet] canvas').evaluate(c => { const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data; let n = 0; for (let i = 0; i < d.length; i += 4) if (d[i] < 128) n++; return n; });
  const painted = await ink();
  check('the page is drawn', painted > 50, 'dark pixels: ' + painted);

  // Pages asked for in a quick row: only the last one may paint, under its label.
  await page.click('[data-dxa-marker-prev]');
  await page.waitForSelector('[data-dxa-marker][data-dxa-marker-ready="1"]');
  const first = await ink();
  await page.evaluate(() => { const q = (s) => document.querySelector(s); q('[data-dxa-marker-next]').click(); q('[data-dxa-marker-prev]').click(); q('[data-dxa-marker-next]').click(); });
  await page.waitForSelector('[data-dxa-marker][data-dxa-marker-ready="2"]');
  await page.waitForTimeout(300);
  check('after quick page changes the canvas shows the page its label names', (await page.textContent('[data-dxa-marker-page]')).trim() === 'עמוד 2 מתוך 2' && (await ink()) === painted && first !== painted, 'page 1: ' + first + ', page 2: ' + painted);

  await clickAt(page, 0.7, 0.85);
  let m = await marks(page);
  check('a click on the line marks it: line 1, on page 2, where clicked', m.length === 1 && m[0].page === 2 && Math.abs(m[0].x - 0.7) < 0.01 && Math.abs(m[0].y - 0.85) < 0.01, JSON.stringify(m));
  check('the place list says "on the lines I marked", and the fixed page field hides', (await page.inputValue('#dxa-document-sign_spot')) === 'marks' && (await page.locator('[data-dxa-marker-fixed]').isHidden()) && (await page.textContent('[data-dxa-marker-list]')).includes('לחותם 1: עמוד 2'));
  check('the new mark has the focus, with its name for a screen reader', await page.evaluate(() => document.activeElement.classList.contains('dxa-mark') && document.activeElement.getAttribute('aria-label').includes('שורת חתימה 1')));
  await page.keyboard.press('ArrowUp');
  await page.keyboard.press('ArrowUp');
  m = await marks(page);
  check('arrows move the mark', Math.abs(m[0].y - 0.84) < 0.011 && m[0].y < 0.85, JSON.stringify(m));

  await page.click('[data-dxa-marker-prev]');
  await page.waitForSelector('[data-dxa-marker][data-dxa-marker-ready="1"]');
  await page.click('[data-dxa-marker-add]');
  m = await marks(page);
  check('"add a line" marks the middle of the page shown, for the keyboard', m.length === 2 && m[1].page === 1 && m[1].x === 0.5 && m[1].y === 0.5 && (await page.locator('.dxa-mark').count()) === 1, JSON.stringify(m));
  await page.keyboard.press('Delete');
  check('Delete removes it', (await marks(page)).length === 1 && (await page.textContent('[data-dxa-marker-status]')).includes('הוסרה'));
  await clickAt(page, 0.3, 0.4);
  m = await marks(page);
  check('the second line, for the second signer', m.length === 2 && m[1].page === 1 && Math.abs(m[1].x - 0.3) < 0.01, JSON.stringify(m));
  await page.screenshot({ path: out('phase12-marker.png'), fullPage: false });
  await axe(page, 'upload form with the page preview and two marks');

  const before = mailFiles();
  await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('#form-document [type=submit]')]);
  const asked = mailsSince(before).find(m => m.to === 'cohen@example.org' && m.subject.includes('מסמך ממתין לחתימתך: הסכם לחתימה על הקו'));
  check('the client is emailed at once, with a link to sign (1.17.1)', !!asked && /[?&](amp;|#038;)?sign=\d+"/.test(asked.message), JSON.stringify(mailsSince(before).map(m => [m.to, m.subject])));
  check('the agreement is uploaded, and says the signatures go on the 2 lines', (await page.textContent('.notice-success')).includes('המסמך הועלה') && (await page.textContent('#wpbody, main')).includes('על 2 הקווים שסומנו'));
  const row = page.locator('tr', { has: page.locator('a', { hasText: 'הסכם לחתימה על הקו' }) }).filter({ hasText: 'הקווים שסומנו' });
  const id = new URL(await row.locator('a', { hasText: 'הסכם לחתימה על הקו' }).first().getAttribute('href'), BASE).searchParams.get('document_id');

  // ---------- Client: signs; the drawing stands on line 1 ----------
  const cctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'client-state.json') });
  const client = await cctx.newPage();
  watch(client);
  const signLink = (asked ? (asked.message.match(/href="([^"]*sign=\d+)"/) || [])[1] || '' : '').replace(/&amp;/g, '&').replace(/&#038;/g, '&');

  // Signed out: the link goes through the sign-in, and still opens the form (Portal\ReturnTo).
  const away = await browser.newContext({ viewport: { width: 1366, height: 900 } });
  const guest = await away.newPage();
  watch(guest);
  await guest.goto(signLink || BASE + '/portal/');
  const atLogin = guest.url().includes('/portal/login/');
  // Signed in with a link from the email (a password would count against its sign-in limit).
  const seenLogin = mailFiles();
  await guest.fill('#dxp-email', 'cohen@example.org');
  await guest.click('button[type=submit]');
  await guest.waitForTimeout(300);
  const loginMail = mailsSince(seenLogin).find(m => m.to === 'cohen@example.org' && /\/portal\/login\/\?t=/.test(m.message));
  await guest.goto(loginMail ? loginMail.message.match(/href="([^"]*\/portal\/login\/\?t=[^"]+)"/)[1].replace(/&#038;/g, '&') : BASE + '/portal/login/');
  await Promise.all([guest.waitForNavigation({ waitUntil: 'load' }), guest.click('button:has-text("כניסה")')]);
  check('signed out, the link goes through the sign-in and then opens the form to sign', atLogin && guest.url().includes('sign=' + id) && (await guest.locator('#sign-' + id).evaluate(e => e.open)), guest.url());
  await away.close();

  await client.goto(signLink || BASE + '/portal/');
  const opened = await client.evaluate((sid) => { const d = document.getElementById(sid); return { found: !!d, open: !!(d && d.open), focus: !!d && document.activeElement === d.querySelector('summary'), active: document.activeElement.tagName + '.' + document.activeElement.className }; }, 'sign-' + id);
  check('the email\'s link opens the form to sign this agreement, with the keyboard on it', signLink.endsWith('?tab=documents&sign=' + id) && opened.open && opened.focus, signLink + ' ' + JSON.stringify(opened));
  if (!(await client.locator('#sign-' + id).evaluate(e => e.open))) await client.click('#sign-' + id + ' summary');
  await client.fill('#dxp-sign-' + id + '-name', 'משפחת כהן');
  await draw(client, '#sign-' + id + ' canvas');
  await client.check('#dxp-sign-ok-' + id);
  await Promise.all([client.waitForNavigation({ waitUntil: 'load' }), client.click('#sign-' + id + ' [type=submit]')]);
  // The latest agreement is the one on the agreement card.
  const href = await client.locator('.dxp-agr .dxp-signed-copy a').getAttribute('href');
  const res = await client.request.get(href);
  const bytes = await res.body();
  fs.writeFileSync(out('signed-on-line.pdf'), bytes);
  const placed = drawings(bytes);
  // Line 1: x 0.7 of 210 mm, centred, 50 mm wide; the drawing ends on the line.
  const line = m[0].y * 297;
  const want = [50 * K, (50 / 3) * K, (0.7 * 210 - 25) * K, (297 - line) * K];
  const got = placed[1] && placed[1][0];
  check('the drawing stands on line 1 (page 2) and nothing on page 1, as the second line waits for a second signer', res.status() === 200 && placed.length === 2 && placed[0].length === 0 && placed[1].length === 1 && got.every((v, i) => Math.abs(v - want[i]) < 1), JSON.stringify(placed) + ' want ' + JSON.stringify(want.map(v => +v.toFixed(2))));

  // ---------- The form on a phone ----------
  const phone = await browser.newContext({ ...require('playwright').devices['iPhone 13'], storageState: path.join(S, 'staff-state.json') });
  const small = await phone.newPage();
  watch(small);
  await choose(small, caseUrl, 'בדיקה בטלפון');
  const fit = await small.evaluate(() => ({ page: document.documentElement.scrollWidth <= window.innerWidth, sheet: document.querySelector('[data-dxa-marker-sheet]').getBoundingClientRect().right <= window.innerWidth + 1 }));
  await clickAt(small, 0.5, 0.9);
  check('on a phone the page fits the screen and a tap marks a line', fit.page && fit.sheet && (await marks(small)).length === 1, JSON.stringify(fit));

  // The documents tab once signed: the certificate and the signed copy links.
  await page.goto(caseUrl + '?tab=documents');
  await axe(page, 'documents tab with signed documents and their copies');

  // ---------- 1.22.1: clearing the "not sent" warning ----------
  const failMail = () => execFileSync('php', [path.join(S, 'fail-mail.php'), 'daniel@example.org']).toString().trim().split(',');
  const failedRows = () => page.locator('.dxa-card:has(#dxa-dash-failed) .dxa-failed li').count();
  const warning = () => page.locator('.notice-warning', { hasText: 'לא נשלח' }).count();
  const [firstCase, secondCase] = failMail();
  await page.goto(BASE + '/portal/manage/');
  check('two cases with failed updates are on the dashboard, with the warning on top', (await failedRows()) === 2 && (await warning()) === 1 && (await page.locator('button', { hasText: 'ניקוי הכל' }).count()) === 1, firstCase + ',' + secondCase);
  await axe(page, 'dashboard with the "not sent" card');
  await page.locator(`.dxa-failed form:has(input[name="case_id"][value="${firstCase}"]) button`).click();
  await page.waitForLoadState('domcontentloaded');
  check('"ניקוי" takes one case off the card and stays on the dashboard', (await page.textContent('.notice-success')).includes('נוקתה') && (await failedRows()) === 1 && (await page.locator(`.dxa-failed input[name="case_id"][value="${firstCase}"]`).count()) === 0 && (await page.locator('button', { hasText: 'ניקוי הכל' }).count()) === 0);
  failMail();
  await page.goto(BASE + '/portal/manage/');
  page.once('dialog', d => d.accept());
  await page.locator('button', { hasText: 'ניקוי הכל' }).click();
  await page.waitForLoadState('domcontentloaded');
  check('"ניקוי הכל" clears every case: the card and the warning go away', (await page.textContent('.notice-success')).includes('נוקו') && (await page.locator('#dxa-dash-failed').count()) === 0 && (await warning()) === 0);

  check('no script errors or failed assets', errors.length === 0, errors.join(' | '));
  fs.writeFileSync(out('phase12-results.json'), JSON.stringify(results, null, 2));
  await browser.close();
  process.exit(results.every(r => r.ok) ? 0 : 1);
})().catch(e => { console.error(e); process.exit(2); });
