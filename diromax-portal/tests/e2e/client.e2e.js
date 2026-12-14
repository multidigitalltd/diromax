// E2E: the client's journey — sign in by link, read the case, download, and the negative paths.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
// Work dir with mails/ and e2e/ (screenshots); created by setup.sh.
const S = process.argv[2];
const BASE = 'http://127.0.0.1:8088';
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const out = (n) => path.join(S, 'e2e', n);
const results = [];
const check = (name, ok, detail = '') => { results.push({ name, ok, detail }); console.log((ok ? 'PASS ' : 'FAIL ') + name + (detail ? '  — ' + detail : '')); };

async function axe(page, label) {
  await page.addScriptTag({ content: AXE });
  const r = await page.evaluate(async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] })).violations.map(v => ({ id: v.id, impact: v.impact, nodes: v.nodes.length, sample: v.nodes[0] && v.nodes[0].target.join(' ') })));
  check('axe: ' + label, r.length === 0, r.length ? JSON.stringify(r) : '0 violations');
}

function latestMail() {
  const files = fs.readdirSync(path.join(S, 'mails')).sort();
  return JSON.parse(fs.readFileSync(path.join(S, 'mails', files[files.length - 1]), 'utf8'));
}

// The theme's first-visit privacy notice is tested in theme.e2e.js; here it is acknowledged once per browser.
async function dismissPrivacy(page) {
  const ok = page.locator('[data-dx-privacy-ok]');
  if (await ok.isVisible().catch(() => false)) {
    await ok.click();
  }
}

(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
  const page = await ctx.newPage();
  const consoleErrors = [];
  page.on('console', m => { if (m.type() === 'error' && !/status of 404/.test(m.text())) consoleErrors.push(m.text()); });
  page.on('response', r => { if (r.status() >= 400 && r.request().resourceType() !== 'document') consoleErrors.push(r.status() + ' ' + r.url()); });
  page.on('pageerror', e => consoleErrors.push(e.message));

  // 1. Not signed in → login page, with private headers.
  let resp = await page.goto(BASE + '/portal/');
  check('portal redirects anonymous visitors to login', page.url().startsWith(BASE + '/portal/login/'));
  const h = resp.headers();
  check('login page: no-store + noindex + nosniff + frame', /no-store/.test(h['cache-control'] || '') && /noindex/.test(h['x-robots-tag'] || '') && h['x-content-type-options'] === 'nosniff' && /SAMEORIGIN/.test(h['x-frame-options'] || ''), JSON.stringify({ cc: h['cache-control'], robots: h['x-robots-tag'], ref: h['referrer-policy'] }));
  await dismissPrivacy(page);
  await page.screenshot({ path: out('01-login.png') });
  await axe(page, 'login form');

  // 2. Unknown address → same answer as a known one.
  await page.fill('#dxp-email', 'stranger@example.org');
  await page.click('button[type=submit]');
  const unknownText = await page.textContent('main');
  const mailsBefore = fs.readdirSync(path.join(S, 'mails')).length;
  await page.goto(BASE + '/portal/login/');
  await page.fill('#dxp-email', 'cohen@example.org');
  await page.click('button[type=submit]');
  const knownText = await page.textContent('main');
  check('same response for known and unknown addresses', unknownText.replace(/\s+/g, ' ') === knownText.replace(/\s+/g, ' '));
  await page.screenshot({ path: out('02-link-sent.png') });

  // 3. Link from the email → confirm page → signed in.
  await page.waitForTimeout(300);
  check('exactly one email was sent (to the known address)', fs.readdirSync(path.join(S, 'mails')).length === mailsBefore + 1);
  const mail = latestMail();
  check('login email goes to the client', mail.to === 'cohen@example.org', mail.subject);
  const link = (mail.message.match(/href="([^"]*\/portal\/login\/\?t=[^"]+)"/) || [])[1].replace(/&#038;/g, '&');
  await page.goto(link);
  check('link opens a confirmation page (prefetch-safe)', (await page.textContent('h1')).includes('כניסה לאזור האישי') && await page.isVisible('button:has-text("כניסה")'));
  await axe(page, 'link confirmation');
  await page.click('button:has-text("כניסה")');
  await page.waitForLoadState('networkidle');
  check('single case → lands straight on the case', /\/portal\/case\/[a-f0-9]{24}\//.test(page.url()), page.url());
  const caseUrl = page.url().split('?')[0];
  // "Our journey" (spec 37): the stage the seed finished today is celebrated, once.
  const cheerText = await page.textContent('.dxp-cheer');
  check('a stage just done is celebrated: the card, its floor lit in the building, a thank-you button', cheerText.includes('04') && cheerText.includes('הושלם!') && (await page.locator('.dxp-stage--cheer').count()) === 1 && cheerText.includes(await page.textContent('.dxp-stage--cheer .dxp-stage__t')) && await page.isVisible('[data-dxp-cheer-close]'));
  await axe(page, 'case — the celebration');
  await page.click('[data-dxp-cheer-close]');
  check('…"thank you" puts it away and moves on to the sections', await page.isHidden('.dxp-cheer') && (await page.evaluate(() => document.activeElement.id)) === 'dxp-tabs');

  // 4. Link cannot be reused.
  const ctx2 = await browser.newContext();
  const p2 = await ctx2.newPage();
  await p2.goto(link);
  check('used link is refused', (await p2.textContent('main')).includes('פג תוקף או שכבר נעשה בו שימוש'));
  await ctx2.close();

  // 5. The case page.
  resp = await page.goto(caseUrl);
  const ch = resp.headers();
  check('case page is private, no-store', /private/.test(ch['cache-control']) && /no-store/.test(ch['cache-control']));
  const body = await page.textContent('main');
  check('case shows the spec numbers', ['480,000 ₪', '78,800 ₪', '45,000 ₪', '9,700 ₪', '24,000 ₪', '40,000 ₪'].every(v => body.includes(v)));
  check('the celebration shows once', (await page.locator('.dxp-cheer').count()) === 0 && (await page.locator('.dxp-stage--cheer').count()) === 0);
  check('hidden entry and internal note are absent', !body.includes('פריט פנימי') && !body.includes('סעיף 6'));
  check('stage 05 is current', await page.getAttribute('.dxp-stage--active', 'aria-current') === 'step' && (await page.textContent('.dxp-stage--active')).includes('05'));
  check('the overview: the payment that waits, the money in one card, the stages as a line', (await page.textContent('.dxp-todo')).includes('דרישת תשלום') && (await page.textContent('.dxp-sum')).includes('עלות עד היום') && (await page.textContent('.dxp-sum')).includes('תקציב מאושר') && (await page.locator('.dxp-kpi').count()) === 0 && (await page.locator('.dxp-stage--done .dxp-stage__n').first().textContent()).includes('✓'));
  await page.click('.dxp-pm [data-dxc-also]');
  await page.waitForSelector('#dxc-drawer[open]');
  check('the chat button on the manager\'s card opens the chat window', (await page.textContent('#dxc-drawer-title')).includes('שיחה עם') && (await page.getAttribute('.dxp-pm [data-dxc-also]', 'role')) === 'button');
  await page.keyboard.press('Escape');
  check('…and closing it brings the focus back to that button', !(await page.evaluate(() => document.getElementById('dxc-drawer').open)) && (await page.evaluate(() => document.activeElement.hasAttribute('data-dxc-also'))));
  check('no horizontal scroll at 1366', await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
  await page.screenshot({ path: out('03-case-finance.png'), fullPage: true });
  await axe(page, 'case — finance');

  // The notes at the bottom of the case page (spec 36).
  const firstNote = await page.textContent('.dxp-memo.is-on');
  check('the notes: the buttons come with the script, one note shows', !(await page.$eval('.dxp-notes__nav', e => e.hidden)) && (await page.$$eval('.dxp-memo', ns => ns.filter(n => getComputedStyle(n).visibility === 'visible').length)) === 1);
  await page.click('[data-dxp-notes-play]');
  check('…a button stops them turning', (await page.getAttribute('[data-dxp-notes-play]', 'aria-label')) === 'הפעלת החלפת הפתקים' && (await page.getAttribute('.dxp-notes__stack', 'aria-live')) === 'polite');
  await page.click('[data-dxp-notes-next]');
  check('…and "next" puts the next note on top', (await page.textContent('.dxp-memo.is-on')) !== firstNote && ((await page.getAttribute('.dxp-memo.is-on', 'aria-label')) || '').startsWith('2 מתוך'));
  check('…with no counter beside the buttons and no small title over the vision', (await page.locator('.dxp-notes__at').count()) === 0 && !(await page.textContent('.dxp-spirit')).includes('החזון שלנו'));
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.reload();
  check('…with less motion asked for, they do not turn on their own', (await page.getAttribute('[data-dxp-notes-play]', 'aria-label')) === 'הפעלת החלפת הפתקים');
  await page.emulateMedia({ reducedMotion: 'no-preference' });

  // 6. Next payments, then payments made (1.20.0).
  const dueText = await page.textContent('.dxp-due');
  const paidText = await page.textContent('.dxp-paid');
  check('next payments: the open request and the commitment', dueText.includes('מקדמה לשלב הביצוע') && dueText.includes('הסכם קבלן ראשי, מקדמה') && !paidText.includes('מקדמה לשלב הביצוע') && !paidText.includes('הסכם קבלן ראשי'));
  check('payments made: the client\'s payment, marked as money in', (await page.locator('.dxp-paid__item--in').count()) === 1 && (await page.textContent('.dxp-paid__item--in')).includes('60,000'));
  check('the budget by section is folded', (await page.locator('details.dxp-fold').evaluate(e => !e.open)));

  // 7. Other tabs.
  await page.goto(caseUrl + '?tab=documents');
  await page.screenshot({ path: out('04-case-documents.png'), fullPage: true });
  await axe(page, 'case — documents');
  const docHref = await page.getAttribute('.dxp-agr a.dxp-btn', 'href');
  const dl = await page.request.get(docHref);
  const dh = dl.headers();
  const pdf = (await dl.body()).toString('latin1');
  check('agreement downloads decrypted, as attachment', dl.status() === 200 && pdf.startsWith('%PDF') && /attachment/.test(dh['content-disposition']) && dh['x-content-type-options'] === 'nosniff', dh['content-disposition']);
  await page.goto(caseUrl + '?tab=updates');
  await page.screenshot({ path: out('05-case-updates.png'), fullPage: true });
  await axe(page, 'case — updates');
  await page.goto(caseUrl + '?tab=story');
  const story = await page.textContent('.dxp-story');
  check('our journey: what we did together, and the moments from the start to today', (await page.textContent('.dxp-count--days')).includes('ימים יחד') && (await page.getAttribute('.dxp-count--stages [data-dxp-count]', 'data-dxp-count')) === '4' && story.includes('יצאנו לדרך') && story.includes('הושלם: ') && (await page.locator('.dxp-moment--now').count()) === 1);
  check('…no before and after without photos from two days', (await page.locator('[data-dxp-ba]').count()) === 0);
  check('no horizontal scroll on our journey', await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
  await page.waitForFunction(() => [...document.querySelectorAll('[data-dxp-count]')].every(e => e.textContent.replace(/\D/g, '') === e.getAttribute('data-dxp-count')));
  await page.screenshot({ path: out('05b-case-story.png'), fullPage: true });
  await axe(page, 'case — our journey');

  // 8. Negative paths.
  resp = await page.goto(BASE + '/portal/case/' + 'a'.repeat(24) + '/');
  check('unknown case → 404', resp.status() === 404);
  resp = await page.goto(BASE + '/portal/doc/' + 'b'.repeat(24) + '/');
  check('unknown document → 404', resp.status() === 404);
  await page.goto(BASE + '/wp-admin/');
  check('client is sent from wp-admin back to the portal', page.url().startsWith(BASE + '/portal/'), page.url());
  check('no admin bar for clients', !(await page.$('#wpadminbar')));
  const privateDir = await page.request.get(BASE + '/wp-content/uploads/dx-private/');
  check('no public listing of the private store', privateDir.status() !== 200 || !(await privateDir.text()).includes('.bin'));

  // 9. Mobile.
  const m = await browser.newContext({ ...require('playwright').devices['iPhone 13'] });
  await m.addCookies(await ctx.cookies());
  const mp = await m.newPage();
  await mp.goto(caseUrl);
  check('no horizontal scroll on iPhone 13', await mp.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
  await mp.screenshot({ path: out('06-case-mobile.png'), fullPage: true });
  await m.close();

  // 10. Sign out.
  await page.goto(caseUrl);
  await page.click('.dxp-account button');
  await page.waitForLoadState('networkidle');
  check('sign out returns to login with a message', page.url().includes('/portal/login/') && (await page.textContent('main')).includes('יצאת'));

  check('no browser console errors', consoleErrors.length === 0, consoleErrors.join(' | '));
  fs.writeFileSync(out('client-results.json'), JSON.stringify(results, null, 2));
  await browser.close();
  process.exit(results.every(r => r.ok) ? 0 : 1);
})().catch(e => { console.error(e); process.exit(2); });
