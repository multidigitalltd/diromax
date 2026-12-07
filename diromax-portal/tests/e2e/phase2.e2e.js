// E2E: phase 2 — dashboard, decisions, reminders, email modes, CSV, agreement confirmation, password sign-in.
// Runs after client.e2e.js and manager.e2e.js on the same seeded site.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const S = process.argv[2];
const BASE = 'http://127.0.0.1:8088';
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const out = (n) => path.join(S, 'e2e', n);
const results = [];
const check = (name, ok, detail = '') => { results.push({ name, ok, detail }); console.log((ok ? 'PASS ' : 'FAIL ') + name + (detail ? '  — ' + detail : '')); };
// Mail files are named by the second; several in one second do not sort in order, so compare sets.
const mailFiles = () => new Set(fs.readdirSync(path.join(S, 'mails')));
const mailsSince = (seen) => [...mailFiles()].filter(f => !seen.has(f)).sort().map(f => JSON.parse(fs.readFileSync(path.join(S, 'mails', f), 'utf8')));
const { wpSignIn, codeFor } = require('./signin');
const PASSWORD = 'גג חדש בקריית אונו 2026';

async function axe(page, label, scope) {
  await page.addScriptTag({ content: AXE });
  const r = await page.evaluate(async (sel) => (await axe.run(sel ? document.querySelector(sel) || document : document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] })).violations.map(v => ({ id: v.id, nodes: v.nodes.length, sample: v.nodes[0] && v.nodes[0].target.join(' ') })), scope || null);
  check('axe: ' + label, r.length === 0, r.length ? JSON.stringify(r) : '0 violations');
}

function localDate(offsetDays) {
  const d = new Date(Date.now() + offsetDays * 86400000);
  return d.toISOString().slice(0, 10);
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
  const errors = [];
  const watch = (p) => {
    p.on('pageerror', e => errors.push(e.message));
    p.on('response', r => { if (r.status() >= 400 && r.request().resourceType() !== 'document') errors.push(r.status() + ' ' + r.url()); });
  };

  // ---------- Project manager ----------
  const admin = await (await browser.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  watch(admin);
  await wpSignIn(admin, S, BASE, { user: 'daniel', pass: 'Manager-Dev-Pass-2026!', email: 'daniel@example.org' });
  await admin.waitForLoadState('networkidle');

  await admin.goto(BASE + '/wp-admin/admin.php?page=dx-dashboard');
  check('dashboard is the menu landing page, greeting by the hour', /^(בוקר טוב|צהריים טובים|ערב טוב|לילה טוב), /.test((await admin.textContent('h1')).trim()) && (await admin.textContent('.dxa-eyebrow')).includes('לוח בקרה') && (await admin.getAttribute('#toplevel_page_dx-dashboard > a', 'href')).includes('page=dx-dashboard'));
  check('dashboard says it is scoped to the manager', (await admin.textContent('.dxa-dash')).includes('התיקים הפעילים שלך'));
  await axe(admin, 'dashboard', '.dxa');

  await admin.goto(BASE + '/wp-admin/admin.php?page=dx-cases');
  const caseId = new URL(await admin.getAttribute('a.row-title', 'href'), BASE).searchParams.get('case');
  const tab = (t) => BASE + `/wp-admin/admin.php?page=dx-cases&case=${caseId}&tab=${t}`;

  // A request due in three days → upcoming card and a manual reminder.
  await admin.goto(tab('finance'));
  await admin.click('#form-entry > summary');
  await admin.check('#dxa-entry-type-request');
  await admin.fill('#dxa-entry-description', 'מקדמה לקבלן הגג');
  await admin.fill('#dxa-entry-amount', '15000');
  await admin.fill('#dxa-entry-due_date', localDate(3));
  await admin.selectOption('#dxa-entry-pay_to', 'diromax');
  await admin.click('#form-entry button[type=submit]');
  await admin.waitForLoadState('networkidle');
  check('request saved', (await admin.textContent('.notice-success')).includes('התנועה נשמרה'));

  // Send what is already waiting (the new request, earlier changes) so the reminder goes out on its own.
  // Otherwise the background batch races the reminder, and an immediate reminder carries whatever is pending.
  await admin.goto(tab('overview'));
  if (await admin.locator('.dxa-pending button.button-primary').count()) {
    await admin.click('.dxa-pending button.button-primary');
    await admin.waitForLoadState('networkidle');
  }
  await admin.goto(tab('finance'));

  let before = mailFiles();
  const row = admin.locator('li.dxa-due__item', { hasText: 'מקדמה לקבלן הגג' });
  await row.locator('button:has-text("תזכורת")').click();
  await admin.waitForLoadState('networkidle');
  const reminder = mailsSince(before);
  check('manual reminder sent to every client who gets email', (await admin.textContent('.notice-success')).includes('התזכורת נשלחה') && reminder.length >= 1 && reminder.every(m => m.subject.includes('תזכורת: דרישת תשלום של 15,000 ₪')), reminder.map(m => m.to + ': ' + m.subject).join(' | '));
  check('reminder button gone for the rest of the day; count shown', (await row.locator('button:has-text("תזכורת")').count()) === 0 && (await row.textContent()).includes('תזכורות: 1'));

  // Staff CSV includes the hidden entry.
  const staffCsv = await admin.request.get(await admin.getAttribute('a:has-text("ייצוא CSV")', 'href'));
  const staffText = (await staffCsv.body()).toString('utf8');
  check('staff CSV: text/csv attachment with BOM, includes hidden entries', staffCsv.status() === 200 && /text\/csv/.test(staffCsv.headers()['content-type']) && /attachment/.test(staffCsv.headers()['content-disposition']) && staffText.charCodeAt(0) === 0xFEFF && staffText.includes('פריט פנימי מוסתר'));

  // A decision for the client, with an email.
  await admin.goto(tab('decisions'));
  await axe(admin, 'decisions tab (empty)', '.dxa');
  await admin.fill('#dxa-decision-title', 'אישור הצעת המחיר של הקבלן');
  await admin.fill('#dxa-decision-body', 'שלד ובנייה של יחידת הגג לפי התוכנית המאושרת, כולל איטום.');
  await admin.fill('#dxa-decision-amount', '84,000');
  before = mailFiles();
  await admin.click('#form-decision button[type=submit]');
  await admin.waitForLoadState('networkidle');
  const asked = mailsSince(before);
  check('decision sent and emailed to the clients', (await admin.textContent('.notice-success')).includes('הבקשה נשלחה') && asked.some(m => m.to === 'cohen@example.org' && m.subject.includes('מבקשים את אישורך')), asked.map(m => m.to).join(','));
  await admin.screenshot({ path: out('30-admin-decisions.png'), fullPage: true });

  // Email mode for the partner added by manager.e2e.js.
  await admin.goto(tab('members'));
  const modeSelect = admin.locator('tr', { hasText: 'moshe@example.org' }).locator('select[name=mode]');
  await modeSelect.selectOption('daily');
  await admin.locator('tr', { hasText: 'moshe@example.org' }).locator('button:has-text("שמירה")').click();
  await admin.waitForLoadState('networkidle');
  check('member switched to the daily digest', (await admin.textContent('.notice-success')).includes('העדפת המיילים נשמרה') && (await admin.locator('tr', { hasText: 'moshe@example.org' }).locator('select[name=mode]').inputValue()) === 'daily');

  await admin.goto(BASE + '/wp-admin/admin.php?page=dx-dashboard');
  const dash = await admin.textContent('.dxa-dash');
  check('dashboard lists the upcoming request and the pending decision', dash.includes('מקדמה לקבלן הגג') && dash.includes('אישור הצעת המחיר של הקבלן'));
  await admin.screenshot({ path: out('31-admin-dashboard.png'), fullPage: true });

  // ---------- Client ----------
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
  const page = await ctx.newPage();
  watch(page);
  await page.goto(BASE + '/portal/login/');
  await dismissPrivacy(page);
  before = mailFiles();
  await page.fill('#dxp-email', 'cohen@example.org');
  await page.click('form:has(#dxp-email) button[type=submit]');
  await page.waitForTimeout(300);
  const linkMail = mailsSince(before).find(m => m.to === 'cohen@example.org');
  await page.goto(linkMail.message.match(/href="([^"]*\/portal\/login\/\?t=[^"]+)"/)[1].replace(/&#038;/g, '&'));
  await page.click('button:has-text("כניסה")');
  await page.waitForLoadState('networkidle');
  const caseUrl = page.url().split('?')[0];

  check('"waiting for you" banner lists the decision and the agreement to sign', (await page.textContent('.dxp-todo')).includes('החלטה אחת שמחכה לאישורך') && (await page.textContent('.dxp-todo')).includes('לחתימה:'));
  await page.screenshot({ path: out('32-portal-todo.png') });

  await page.goto(caseUrl + '?tab=decisions');
  await axe(page, 'portal decisions tab');
  await page.click('button[value=approve]');
  await page.waitForLoadState('networkidle');
  check('approve without the confirmation box → explained, nothing saved', (await page.textContent('.dxp-notice--error')).includes('צריך לסמן') && await page.isVisible('button[value=approve]'));
  check('approving shows the signature pad (drawing needs the script)', await page.isVisible('.dxp-dec__form canvas'));
  before = mailFiles();
  await page.check('input[name=confirm]');
  await page.fill('textarea[name=note]', 'מאשרים, תודה');
  await page.locator('.dxp-dec__form canvas').scrollIntoViewIfNeeded();
  // The theme scrolls smoothly: wait until the page stands still before aiming.
  await page.waitForFunction(() => new Promise(done => { const y = scrollY; setTimeout(() => done(scrollY === y), 150); }));
  const pad = await page.locator('.dxp-dec__form canvas').boundingBox();
  await page.mouse.move(pad.x + 20, pad.y + 40);
  await page.mouse.down();
  await page.mouse.move(pad.x + 120, pad.y + 70, { steps: 8 });
  await page.mouse.move(pad.x + 220, pad.y + 25, { steps: 8 });
  await page.mouse.up();
  check('the drawing becomes a PNG in the form', (await page.inputValue('.dxp-dec__form input[name=sign_image]')).startsWith('data:image/png;base64,'));
  await page.click('button[value=approve]');
  await page.waitForLoadState('networkidle');
  const toManager = mailsSince(before);
  check('approval recorded, form gone, manager emailed', (await page.textContent('.dxp-notice--ok')).includes('האישור נרשם') && !(await page.isVisible('button[value=approve]')) && toManager.some(m => m.to === 'daniel@example.org' && m.subject.includes('הלקוח אישר')));
  await page.screenshot({ path: out('33-portal-decision-answered.png'), fullPage: true });

  await page.goto(caseUrl + '?tab=documents');
  await axe(page, 'portal documents with the agreement to sign');
  await page.click('.dxp-agr .dxp-sign > summary');
  // A drawing is required (1.17.1): no "cannot draw" box, and a form without a drawing is refused.
  check('no "cannot draw" option; the way for someone who cannot draw is to contact the office', (await page.locator('input[name=no_draw]').count()) === 0 && (await page.textContent('.dxp-agr .dxp-pad__help')).includes('פנו למנהל הפרויקט'));
  await page.check('.dxp-agr input[name=confirm]');
  await page.click('.dxp-agr .dxp-sign__form button[type=submit]');
  await page.waitForLoadState('networkidle');
  check('signing without a drawing is refused, and the notice says a drawing is needed', (await page.textContent('.dxp-notice')).includes('וציור חתימה בתוך המסגרת') && !(await page.textContent('.dxp-agr')).includes('חתמת על המסמך'));
  if (!(await page.locator('.dxp-agr .dxp-sign').evaluate(e => e.open))) await page.click('.dxp-agr .dxp-sign > summary');
  const agrPad = page.locator('.dxp-agr canvas');
  await agrPad.scrollIntoViewIfNeeded();
  const agrBox = await agrPad.boundingBox();
  await page.mouse.move(agrBox.x + 30, agrBox.y + 50);
  await page.mouse.down();
  await page.mouse.move(agrBox.x + 140, agrBox.y + 30, { steps: 8 });
  await page.mouse.move(agrBox.x + 240, agrBox.y + 80, { steps: 8 });
  await page.mouse.up();
  if (!(await page.isChecked('.dxp-agr input[name=confirm]'))) await page.check('.dxp-agr input[name=confirm]');
  await page.click('.dxp-agr .dxp-sign__form button[type=submit]');
  await page.waitForLoadState('networkidle');
  check('agreement signed with a drawing, no longer waiting', (await page.textContent('.dxp-notice--ok')).includes('החתימה נשמרה') && (await page.textContent('.dxp-agr')).includes('חתמת על המסמך') && !((await page.$('.dxp-todo')) && (await page.textContent('.dxp-todo')).includes('לחתימה:')));
  await axe(page, 'portal documents after signing');

  await page.goto(caseUrl);
  const clientCsv = await page.request.get(await page.getAttribute('a:has-text("הורדה ל-Excel")', 'href'));
  const clientText = (await clientCsv.body()).toString('utf8');
  check('client CSV: visible entries only, no staff columns', clientCsv.status() === 200 && clientText.includes('מדידה ומפת מצב') && !clientText.includes('פריט פנימי') && !clientText.includes('הערה פנימית'));
  const forged = await page.request.get(caseUrl + '?export=csv&_dxn=forged');
  check('CSV with a forged nonce is not served', !/text\/csv/.test(forged.headers()['content-type'] || ''));

  await page.click('.dxp-account a:has-text("החשבון שלי")');
  await page.waitForLoadState('networkidle');
  check('account page opens from the header', page.url().endsWith('/portal/account/'));
  await axe(page, 'account page');
  await page.check('input[name^="mode"][value=daily]');
  await page.click('form:has(input[name^="mode"]) button[type=submit]');
  await page.waitForLoadState('networkidle');
  check('client switched own email mode', (await page.textContent('.dxp-notice--ok')).includes('נשמרו') && await page.isChecked('input[name^="mode"][value=daily]'));

  await page.fill('#dxp-password', 'קצר');
  await page.fill('#dxp-password2', 'קצר');
  await page.evaluate(() => document.querySelectorAll('#dxp-password, #dxp-password2').forEach(i => i.removeAttribute('minlength')));
  await page.click('form:has(#dxp-password) button[type=submit]');
  await page.waitForLoadState('networkidle');
  check('short password refused on the server too', (await page.textContent('.dxp-notice--error')).includes('15 תווים'));
  before = mailFiles();
  await page.fill('#dxp-password', PASSWORD);
  await page.click('[data-dxp-reveal="dxp-password"]');
  check('"show password" reveals the field and says so', (await page.getAttribute('#dxp-password', 'type')) === 'text' && (await page.getAttribute('[data-dxp-reveal="dxp-password"]', 'aria-pressed')) === 'true');
  await page.fill('#dxp-password2', PASSWORD);
  await page.click('form:has(#dxp-password) button[type=submit]');
  await page.waitForLoadState('networkidle');
  check('password set after a fresh link sign-in, security email sent', (await page.textContent('.dxp-notice--ok')).includes('הסיסמה נשמרה') && mailsSince(before).some(m => m.subject.includes('הסיסמה לאזור האישי עודכנה')));
  await page.screenshot({ path: out('34-portal-account.png'), fullPage: true });

  await page.click('.dxp-account button');
  await page.waitForLoadState('networkidle');
  await page.click('.dxp-alt summary');
  await axe(page, 'login with the password form open');
  await page.fill('#dxp-pw-email', 'cohen@example.org');
  await page.fill('#dxp-pw', 'סיסמה לא נכונה בכלל');
  await page.click('.dxp-alt button[type=submit]');
  await page.waitForLoadState('networkidle');
  check('wrong password → one generic message', (await page.textContent('.dxp-alert')).includes('כתובת המייל או הסיסמה לא נכונות'));
  await page.fill('#dxp-pw', PASSWORD);
  const seenBeforeCode = mailFiles();
  await page.click('.dxp-alt button[type=submit]');
  await page.waitForLoadState('networkidle');
  const portalCode = await codeFor(S, seenBeforeCode, 'cohen@example.org');
  check('right password → the email code step, with the address mostly hidden', (await page.locator('#dxp-code').count()) === 1 && (await page.textContent('.dxp-lead')).includes('co•••@example.org') && page.url().includes('/portal/login/'), page.url());
  await axe(page, 'portal code step');
  await page.fill('#dxp-code', portalCode === '000000' ? '111111' : '000000');
  await page.click('form:has(#dxp-code) button[type=submit]');
  await page.waitForLoadState('networkidle');
  check('a wrong code is refused, the step stays', (await page.textContent('.dxp-alert')).includes('הקוד לא נכון') && (await page.getAttribute('#dxp-code', 'aria-invalid')) === 'true');
  await page.fill('#dxp-code', portalCode);
  await page.click('form:has(#dxp-code) button[type=submit]');
  await page.waitForLoadState('networkidle');
  check('right code → signed in to the case', /\/portal\/case\/[a-f0-9]{24}\//.test(page.url()), page.url());

  const staff = await (await browser.newContext()).newPage();
  await staff.goto(BASE + '/portal/login/');
  await dismissPrivacy(staff);
  await staff.click('.dxp-alt summary');
  await staff.fill('#dxp-pw-email', 'daniel@example.org');
  await staff.fill('#dxp-pw', 'Manager-Dev-Pass-2026!');
  await staff.click('.dxp-alt button[type=submit]');
  await staff.waitForLoadState('networkidle');
  check('staff cannot use the portal password form', (await staff.textContent('main')).includes('כתובת המייל או הסיסמה לא נכונות'));
  // 1.18.0: the page shows where staff sign in, and a staff member who asks for a link is emailed the way there.
  const staffHref = await staff.getAttribute('.dxp-staff a', 'href');
  check('the client sign-in shows the staff sign-in', /wp-login\.php\?redirect_to=.*portal%2Fmanage/.test(staffHref || ''), staffHref);
  const beforeStaff = mailFiles();
  await staff.fill('#dxp-email', 'daniel@example.org');
  await staff.click('form:has(#dxp-email) button[type=submit]');
  await staff.waitForLoadState('networkidle');
  const sentText = (await staff.textContent('main')).replace(/\s+/g, ' ');
  await staff.waitForTimeout(300);
  const pointer = mailsSince(beforeStaff).filter(m => m.to === 'daniel@example.org');
  check('a staff member asking for a link sees the usual answer, and is emailed the staff sign-in, not a link', sentText.includes('בדקו את תיבת הדואר') && pointer.length === 1 && pointer[0].subject.includes('כניסת צוות') && /wp-login\.php\?redirect_to=/.test(pointer[0].message.replace(/&#038;/g, '&')) && !/[?&]t=[A-Za-z0-9_-]{43}/.test(pointer[0].message.replace(/&#038;/g, '&')), JSON.stringify(pointer.map(m => m.subject)) + ' ' + sentText.slice(0, 120));
  await staff.goto(staffHref);
  check('the staff sign-in is the WordPress sign-in, back to the management app', staff.url().includes('/wp-login.php') && (await staff.locator('#user_login').count()) === 1, staff.url());

  const m = await browser.newContext({ ...require('playwright').devices['iPhone 13'] });
  await m.addCookies(await ctx.cookies());
  const mp = await m.newPage();
  for (const [label, url] of [['decisions', caseUrl + '?tab=decisions'], ['account', BASE + '/portal/account/']]) {
    await mp.goto(url);
    check('no horizontal scroll on iPhone 13: ' + label, await mp.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
  }
  await mp.screenshot({ path: out('35-portal-account-mobile.png'), fullPage: true });
  await m.close();

  // The dashboard: no sample case to create (removed in 1.14.2), the totals and the activity feed.
  await admin.goto(BASE + '/wp-admin/admin.php?page=dx-dashboard');
  check('the dashboard offers no sample case', (await admin.locator('input[value="dx_portal_demo_case"]').count()) === 0 && !(await admin.textContent('#wpbody')).includes('תיק לדוגמה'));
  const noDemo = await admin.request.post(BASE + '/wp-admin/admin-post.php', { form: { action: 'dx_portal_demo_case' } });
  check('the sample case action is gone', noDemo.status() === 400, String(noDemo.status()));
  check('dashboard: totals band and the active case listed', (await admin.locator('.dxa-kpis li').count()) === 6 && (await admin.textContent('.dxa-dash')).includes('רח׳ הזית 14'));
  check('dashboard: recent activity across the manager\'s cases', (await admin.locator('.dxa-feed li').count()) > 0);
  await axe(admin, 'dashboard with totals and activity', '.dxa');
  await admin.screenshot({ path: out('36-admin-dashboard-upgraded.png'), fullPage: true });
  await admin.goto(tab('overview'));
  await axe(admin, 'case header, stages and tabs', '.dxa');

  check('no script errors or failed assets', errors.length === 0, errors.join(' | '));
  fs.writeFileSync(out('phase2-results.json'), JSON.stringify(results, null, 2));
  await browser.close();
  process.exit(results.every(r => r.ok) ? 0 : 1);
})().catch(e => { console.error(e); process.exit(2); });
