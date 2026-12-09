// E2E: the theme (3.0.0, the "Diromax v4" design) — the designed pages, the
// header menu, the forms with and without errors, the footer's legal line and
// credit, the first-visit privacy notice, the accessibility toolbar, the
// "תוכן האתר" content editor, a lead with its campaign, and the leads CRM.
// Runs after the other journeys on the same seeded site.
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
const { wpSignIn } = require('./signin');

// Anomalia and Ploni Round are licensed fonts kept out of the public repository
// (assets/fonts/.gitignore); without them a checkout asks for the files and gets 404.
const FONTS = path.join(__dirname, '..', '..', '..', 'diromax-theme', 'assets', 'fonts');
const licensedFontMissing = (url) => /-aaa\.woff2?$/.test(url) && !fs.existsSync(path.join(FONTS, url.split('/').pop()));

async function axe(page, label) {
  await page.addScriptTag({ content: AXE });
  const r = await page.evaluate(async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] })).violations.map(v => ({ id: v.id, nodes: v.nodes.length, sample: v.nodes[0] && v.nodes[0].target.join(' ') })));
  check('axe: ' + label, r.length === 0, r.length ? JSON.stringify(r) : '0 violations');
}

(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const watch = (p) => {
    p.on('pageerror', e => errors.push(e.message));
    // 422 is the form's own answer to a field it refuses (the bad phone below), not a failure.
    p.on('response', r => { if (r.status() >= 400 && r.request().resourceType() !== 'document' && !licensedFontMissing(r.url()) && !(r.status() === 422 && r.url().endsWith('/admin-ajax.php'))) errors.push(r.status() + ' ' + r.url()); });
  };
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
  const page = await ctx.newPage();
  watch(page);

  // ---------- Home page: header, footer and privacy notice ----------
  await page.goto(BASE + '/?utm_source=google&utm_medium=cpc&utm_campaign=roof');
  const nav = page.locator('header nav.dx-nav');
  const navText = (await nav.textContent()).replace(/\s+/g, ' ').trim();
  check('header menu: the designed links, articles once a post exists, and the portal link', ['השבחת נכסים', 'תיווך', 'שאלות ותשובות', 'מאמרים', 'צור קשר', 'אזור אישי'].every(t => navText.includes(t)), navText);
  check('header menu: the home link is current', (await nav.locator('a[aria-current="page"]').textContent()).includes('השבחת נכסים'));
  check('skip link to the main content', (await page.getAttribute('a.dx-skip', 'href')) === '#dx-main' && (await page.locator('main#dx-main').count()) === 1);

  const credit = page.locator('a.dx-legal__credit');
  check('footer credit links to m-d.co.il in a new tab, with noopener', (await credit.getAttribute('href')) === 'https://m-d.co.il' && (await credit.getAttribute('target')) === '_blank' && (await credit.getAttribute('rel')) === 'noopener');
  const legal = await page.textContent('.dx-legal__links');
  check('footer links the privacy policy, terms and accessibility statement', legal.includes('מדיניות פרטיות') && legal.includes('תנאי שימוש') && legal.includes('הצהרת נגישות'), legal.replace(/\s+/g, ' ').trim());

  // Theme 2.2.4: the business description Google reads leaves out "תיווך".
  const org = (await page.$$eval('script[type="application/ld+json"]', (scripts) => scripts.map(s => JSON.parse(s.textContent)))).flatMap(d => d['@graph'] || [d]).find(n => n['@type'] === 'RealEstateAgent');
  check('the business description for search engines leaves out "תיווך"', !!org && org.description === 'יזמות וניהול השבחת נכסים.', org ? org.description : 'no RealEstateAgent');

  // Theme 3.0.1 (regression, LCP): the hero picture is never hidden behind the script's fade-in; it only rises into place.
  const hero = await page.$eval('.hero-frame', (el) => ({ motion: document.documentElement.classList.contains('dx-motion'), opacity: getComputedStyle(el).opacity, animation: getComputedStyle(el).animationName }));
  check('the hero picture shows at once, without a fade', hero.motion && hero.opacity === '1' && hero.animation === 'dx-lift', JSON.stringify(hero));

  check('the home page has the designed sections and no before/after section (off in the design)', (await page.locator('main > section').count()) === 12 && (await page.locator('main .pshot').count()) === 0 && !(await page.textContent('main')).includes('לפני ואחרי.'), String(await page.locator('main > section').count()));

  const notice = page.locator('.dx-privacy');
  await notice.waitFor({ state: 'visible' });
  check('privacy notice shows on the first visit, as a non-modal dialog', (await notice.getAttribute('role')) === 'dialog' && (await notice.getAttribute('aria-modal')) === 'false');
  check('privacy notice does not take focus on page load', await page.evaluate(() => !document.activeElement.closest('.dx-privacy')));
  check('privacy notice links the full policy', (await notice.locator('a').count()) === 1);
  await page.screenshot({ path: out('40-theme-privacy-notice.png') });
  await axe(page, 'front page with the privacy notice');

  await notice.locator('[data-dx-privacy-ok]').focus();
  await page.keyboard.press('Enter');
  check('the button closes it, from the keyboard', await notice.isHidden());
  await page.reload();
  await page.waitForTimeout(300);
  check('not shown again after the choice', await notice.isHidden());

  const settings = page.locator('[data-dx-privacy-open]');
  check('"privacy settings" button in the footer', await settings.isVisible());
  await settings.focus();
  await page.keyboard.press('Enter');
  check('it reopens the notice with focus inside', (await notice.isVisible()) && await page.evaluate(() => !!document.activeElement.closest('.dx-privacy')));
  await page.keyboard.press('Escape');
  check('Escape closes it and focus returns to the button', (await notice.isHidden()) && await page.evaluate(() => document.activeElement.hasAttribute('data-dx-privacy-open')));

  // ---------- A lead with its campaign ----------
  const form = page.locator('#dx-form-lead');
  check('the form carries the campaign from the landing URL', (await form.locator('[data-dx-utm]').inputValue()) === 'google / cpc / roof');
  let before = mailFiles();
  await form.locator('input[name=name]').fill('יעל לוי');
  await form.locator('input[name=phone]').fill('052-7654321');
  await form.locator('input[name=address]').fill('רח׳ הגפן 3, רחובות');
  await form.locator('select[name=property_type]').selectOption('דירת גג / גג צמוד');
  await form.locator('button[type=submit]').click();
  const sent = page.locator('#dx-sent-lead');
  await sent.waitFor({ state: 'visible', timeout: 10000 }).catch(() => {});
  await page.waitForTimeout(500);
  check('the form gives way to its thank-you panel, with focus on its heading', (await sent.isVisible()) && (await form.isHidden()) && await page.evaluate(() => !!document.activeElement.closest('#dx-sent-lead')));
  const leadMail = mailsSince(before)[0];
  check('lead accepted, office emailed without the details', !!leadMail && leadMail.message.includes('052-7654321') && leadMail.message.includes('post.php?post='), leadMail ? leadMail.subject : 'no mail');

  // ---------- The other designed pages ----------
  for (const [url, label, h1] of [['/tivuch/', 'broker page', 'מתווך שיודע'], ['/faq/', 'questions page', ''], ['/contact/', 'contact page', ''], ['/articles/', 'articles page', 'איך חושבים על נכס']]) {
    await page.goto(BASE + url);
    const heading = (await page.textContent('main h1')).replace(/\s+/g, ' ').trim();
    check(label + ': one h1' + (h1 ? ' with the design\'s words' : ''), (await page.locator('main h1').count()) === 1 && heading.includes(h1), heading);
    check(label + ': its menu link is current', (await page.locator('header nav.dx-nav a[aria-current="page"]').count()) === 1);
    await axe(page, label);
  }

  // The contact form: a bad phone keeps the form with an announced error; then it sends.
  await page.goto(BASE + '/contact/');
  const contact = page.locator('#dx-form-contact');
  await contact.locator('input[name=name]').fill('עמית ברק');
  await contact.locator('input[name=phone]').fill('123');
  await contact.locator('button[type=submit]').click();
  const err = contact.locator('[data-dx-form-error]');
  await err.waitFor({ state: 'visible', timeout: 10000 }).catch(() => {});
  check('contact form: a bad phone shows an error with role="alert" and keeps the form', (await err.isVisible()) && (await err.getAttribute('role')) === 'alert' && (await contact.isVisible()), await err.textContent());
  before = mailFiles();
  await contact.locator('input[name=phone]').fill('050-2223333');
  await contact.locator('select[name=topic]').selectOption('מכירת נכס');
  await contact.locator('textarea[name=message]').fill('דירה בקומה שנייה');
  await contact.locator('button[type=submit]').click();
  await page.locator('#dx-sent-contact').waitFor({ state: 'visible', timeout: 10000 }).catch(() => {});
  await page.waitForTimeout(500);
  const contactMail = mailsSince(before)[0];
  check('contact form: sent, thank-you panel shown, office emailed', (await page.locator('#dx-sent-contact').isVisible()) && !!contactMail && contactMail.message.includes('050-2223333'), contactMail ? contactMail.subject : 'no mail');

  // Without JavaScript the same form posts and comes back to its panel.
  const plain = await (await browser.newContext({ javaScriptEnabled: false })).newPage();
  await plain.goto(BASE + '/contact/');
  await plain.fill('#dx-form-contact input[name=name]', 'בלי סקריפט');
  await plain.fill('#dx-form-contact input[name=phone]', '054-4445555');
  await Promise.all([plain.waitForURL(u => String(u).includes('dx_lead='), { waitUntil: 'domcontentloaded' }), plain.click('#dx-form-contact button[type=submit]')]);
  check('contact form without JavaScript: back on the page, thank-you panel shown', plain.url().includes('dx_lead=sent') && plain.url().endsWith('#dx-sent-contact') && await plain.locator('#dx-sent-contact').isVisible(), plain.url());
  await plain.context().close();

  // ---------- The phone menu ----------
  const phone = await (await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true })).newPage();
  watch(phone);
  await phone.goto(BASE + '/');
  const toggle = phone.locator('header button.mb');
  await toggle.click();
  await phone.waitForTimeout(400);
  check('phone menu opens, focus moves into it and the page behind is inert', (await toggle.getAttribute('aria-expanded')) === 'true' && await phone.evaluate(() => !!document.activeElement.closest('#dx-mnav') && document.querySelector('main').inert));
  await phone.screenshot({ path: out('42-theme-phone-menu.png') });
  await phone.keyboard.press('Escape');
  await phone.waitForTimeout(400);
  check('Escape closes it and focus returns to the menu button', (await toggle.getAttribute('aria-expanded')) === 'false' && await phone.evaluate(() => document.activeElement.classList.contains('mb') && !document.querySelector('main').inert));
  await phone.context().close();

  // Regression: a menu left open when the window grows past the phone layout
  // (a tablet turned sideways) kept the page inert behind a hidden menu.
  const tablet = await (await browser.newContext({ viewport: { width: 820, height: 1180 } })).newPage();
  watch(tablet);
  await tablet.goto(BASE + '/');
  await tablet.locator('header button.mb').click();
  await tablet.waitForTimeout(400);
  const openInert = await tablet.evaluate(() => document.querySelector('main').inert);
  await tablet.setViewportSize({ width: 1180, height: 820 });
  await tablet.waitForTimeout(400);
  check('the menu closes when the window grows past the phone layout, and the page is usable again', openInert && await tablet.evaluate(() => !document.documentElement.classList.contains('dx-menu') && !document.querySelector('main').inert && !document.querySelector('footer.foot').inert));
  await tablet.context().close();

  // ---------- Accessibility toolbar (standard 8.9.2-3) ----------
  // Regression (PR review): theme 3.0.0 had dropped it.
  const tb = await (await browser.newContext({ viewport: { width: 1366, height: 900 } })).newPage();
  watch(tb);
  await tb.goto(BASE + '/');
  const launch = tb.locator('[data-dx-a11y-launch]');
  await launch.waitFor({ state: 'visible' });
  await launch.click();
  const panel = tb.locator('#dx-a11y-panel');
  check('toolbar: the launcher opens a dialog with focus inside', (await panel.isVisible()) && (await launch.getAttribute('aria-expanded')) === 'true' && await tb.evaluate(() => !!document.activeElement.closest('#dx-a11y-panel')));
  for (let i = 0; i < 20; i++) await tb.keyboard.press('Tab');
  check('toolbar: Tab stays inside the dialog', await tb.evaluate(() => !!document.activeElement.closest('#dx-a11y-panel')));
  await axe(tb, 'front page with the accessibility toolbar open');
  await tb.locator('[data-dx-a11y-toggle="contrast"]').click();
  await tb.locator('[data-dx-a11y-toggle="nomotion"]').click();
  await tb.locator('[data-dx-a11y-step="1"]').click();
  await tb.locator('[data-dx-a11y-step="1"]').click();
  check('toolbar: choices apply to the page and show as pressed', await tb.evaluate(() => document.documentElement.classList.contains('dx-a11y-contrast') && document.documentElement.classList.contains('dx-a11y-nomotion') && document.documentElement.style.getPropertyValue('--dx-a11y-scale') === '1.2') && (await tb.locator('[data-dx-a11y-toggle="contrast"]').getAttribute('aria-pressed')) === 'true' && (await tb.locator('[data-dx-a11y-value]').textContent()) === '120%');
  await tb.screenshot({ path: out('43-theme-a11y-toolbar.png') });
  await tb.keyboard.press('Escape');
  check('toolbar: Escape closes it and focus returns to the launcher', (await panel.isHidden()) && await tb.evaluate(() => document.activeElement.hasAttribute('data-dx-a11y-launch')));
  await tb.goto(BASE + '/faq/');
  check('toolbar: the choices are remembered on the next page', await tb.evaluate(() => document.documentElement.classList.contains('dx-a11y-contrast') && document.documentElement.style.getPropertyValue('--dx-a11y-scale') === '1.2'));
  check('toolbar: with animations stopped every block is visible', await tb.evaluate(() => [...document.querySelectorAll('.rv')].every(e => getComputedStyle(e).opacity === '1')));
  check('toolbar: larger text does not push the page sideways', await tb.evaluate(() => [...document.querySelectorAll('main *, footer *')].filter(e => !e.closest('svg')).every(e => { const r = e.getBoundingClientRect(); return !r.width || (r.left >= -1 && r.right <= innerWidth + 1); })));
  await launch.click();
  await tb.locator('[data-dx-a11y-reset]').click();
  check('toolbar: reset clears everything', await tb.evaluate(() => !/dx-a11y-/.test(document.documentElement.className) && !document.documentElement.style.getPropertyValue('--dx-a11y-scale')));
  await tb.context().close();

  const tbPhone = await (await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true })).newPage();
  watch(tbPhone);
  await tbPhone.goto(BASE + '/');
  await tbPhone.locator('.dx-privacy').waitFor({ state: 'visible' });
  const boxes = await tbPhone.evaluate(() => ['[data-dx-a11y-launch]', '.dx-privacy', '.dock'].map(sel => document.querySelector(sel).getBoundingClientRect().toJSON()));
  const apart = (a, b) => a.right <= b.left || b.right <= a.left || a.bottom <= b.top || b.bottom <= a.top;
  check('toolbar on a phone: the launcher overlaps neither the privacy notice nor the bottom bar', apart(boxes[0], boxes[1]) && apart(boxes[0], boxes[2]), JSON.stringify(boxes.map(b => [Math.round(b.left), Math.round(b.top), Math.round(b.right), Math.round(b.bottom)])));
  await tbPhone.context().close();

  // ---------- Leads CRM in the admin ----------
  const admin = await (await browser.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  watch(admin);
  await wpSignIn(admin, S, BASE, { user: 'daniel', pass: 'Manager-Dev-Pass-2026!', email: 'daniel@example.org' });
  await admin.waitForLoadState('networkidle');

  // Signed in, a form is still accepted (regression, 3.1.1: it said "the form expired"). The hidden bot field is filled, so the server checks the nonce and stores nothing.
  await admin.goto(BASE + '/contact/');
  await admin.click('[data-dx-privacy-ok]').catch(() => {});
  const signedContact = admin.locator('#dx-form-contact');
  await signedContact.locator('input[name=name]').fill('מחובר ללוח הניהול');
  await signedContact.locator('input[name=phone]').fill('050-1111111');
  await signedContact.locator('input[name=dx_hp]').evaluate(el => { el.value = 'x'; });
  const [signedSent] = await Promise.all([admin.waitForResponse(r => r.request().method() === 'POST' && r.url().endsWith('/admin-ajax.php')), signedContact.locator('button[type=submit]').click()]);
  await admin.locator('#dx-sent-contact').waitFor({ state: 'visible', timeout: 10000 }).catch(() => {});
  check('signed in to the dashboard, the contact form is still accepted', signedSent.status() === 200 && await admin.locator('#dx-sent-contact').isVisible(), signedSent.status() + ' ' + (await signedSent.text()).slice(0, 120));

  await admin.goto(BASE + '/wp-admin/edit.php?post_type=dx_lead');
  const row = admin.locator('tr', { hasText: 'יעל לוי' });
  check('the project manager sees the lead, status "new", with "open case"', (await row.count()) === 1 && (await row.textContent()).includes('חדש') && (await row.locator('a:has-text("פתיחת תיק")').count()) === 1);
  await axe(admin, 'leads list');

  const exportHref = await admin.getAttribute('a:has-text("ייצוא ל-CSV")', 'href');
  const csv = await admin.request.get(exportHref);
  const csvText = (await csv.body()).toString('utf8');
  check('lead export: CSV with BOM, includes the lead and its campaign', csv.status() === 200 && /text\/csv/.test(csv.headers()['content-type']) && csvText.charCodeAt(0) === 0xFEFF && csvText.includes('יעל לוי') && csvText.includes('google / cpc / roof'));

  await admin.goto(BASE + '/wp-admin/' + (await row.locator('a.row-title').getAttribute('href')).split('/wp-admin/')[1]);
  check('the lead shows its campaign and the consent record', (await admin.textContent('#dx-lead-crm')).includes('google / cpc / roof') && (await admin.textContent('#dx-lead-crm')).includes('הודעת הפרטיות הוצגה'));
  await admin.selectOption('#dx-lead-status', 'progress');
  await admin.fill('#dx-lead-notes', 'חזרנו אליה, נקבעה פגישה');
  await admin.click('#publish');
  await admin.waitForLoadState('networkidle');
  check('status and notes saved', (await admin.inputValue('#dx-lead-status')) === 'progress' && (await admin.inputValue('#dx-lead-notes')) === 'חזרנו אליה, נקבעה פגישה');
  await admin.screenshot({ path: out('41-theme-lead.png'), fullPage: true });

  await admin.goto(BASE + '/wp-admin/edit.php?post_type=dx_lead&page=dx-lead-audit');
  const audit = await admin.textContent('.wrap');
  check('audit log has the view, the export, the status and the notes', ['צפייה', 'ייצוא', 'שינוי סטטוס', 'עדכון הערות'].every(a => audit.includes(a)));

  const forged = await admin.request.get(BASE + '/wp-admin/admin-post.php?action=dx_leads_export&_wpnonce=forged');
  check('export with a forged nonce is refused', !/text\/csv/.test(forged.headers()['content-type'] || ''));

  // ---------- Site content editor, "תוכן האתר" (standard 15.1) ----------
  const noEditor = await admin.goto(BASE + '/wp-admin/admin.php?page=dx-content');
  check('content editor: a project manager cannot open it', noEditor.status() === 403 || (await admin.locator('input[name="action"][value="dx_save_content"]').count()) === 0, String(noEditor.status()));

  const editor = await (await browser.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  watch(editor);
  await wpSignIn(editor, S, BASE, { user: 'dxadmin', pass: 'Admin-Dev-Pass-2026!', email: 'admin@example.org', redirect: BASE + '/wp-admin/admin.php?page=dx-content' });
  await editor.waitForLoadState('networkidle');
  check('content editor: a tab per page, the design text as each value', (await editor.locator('.dx-content .nav-tab').count()) === 6 && (await editor.inputValue('#dx-home-hero_1')) === 'לנכס שלך יש זכויות');
  await axe(editor, 'content editor');

  await editor.fill('#dx-home-hero_1', 'לנכס שלך יש עוד קומה');
  const types = (await editor.inputValue('#dx-home-form_types')).replace('אחר', 'מבנה תעשייה');
  await editor.fill('#dx-home-form_types', types);
  await editor.click('.dx-content-submit #submit');
  await editor.waitForLoadState('networkidle');
  check('content editor: saved, with the design text shown under the changed field', (await editor.textContent('.notice-success')).includes('התוכן נשמר') && (await editor.textContent('#dx-home-hero_1 ~ .dx-content-was')).includes('לנכס שלך יש זכויות'));
  check('content editor: the change log names who changed which text', (await editor.textContent('.dx-content-log tbody tr:first-child')).includes('כותרת ראשית, שורה 1'));

  const site = await (await browser.newContext({ viewport: { width: 1366, height: 900 } })).newPage();
  watch(site);
  await site.goto(BASE + '/');
  const options = await site.$$eval('select[name="property_type"] option', (o) => o.map((x) => x.textContent));
  check('the site shows the edited heading and property types', (await site.textContent('h1')).includes('לנכס שלך יש עוד קומה') && options.includes('מבנה תעשייה') && !options.includes('אחר'), options.join(', '));

  await editor.goto(BASE + '/wp-admin/admin.php?page=dx-content&tab=faq');
  const faqRows = await editor.locator('#dx-faq-items tbody tr').count();
  await editor.click('button[data-dx-add="items"]');
  const added = editor.locator('#dx-faq-items tbody tr').last().locator('textarea');
  await added.nth(0).fill('אפשר להשביח נכס מושכר?');
  await added.nth(1).fill('כן. מתאמים את העבודות עם השוכרים מראש.');
  await editor.locator('#dx-faq-items tbody tr').first().locator('.dx-rep__del').click();
  await editor.click('.dx-content-submit #submit');
  await editor.waitForLoadState('networkidle');
  await site.goto(BASE + '/faq/');
  const questions = await site.$$eval('details.qa summary', (s) => s.map((x) => x.textContent.replace('+', '').trim()));
  const faqLd = (await site.$$eval('script[type="application/ld+json"]', (s) => s.map((x) => JSON.parse(x.textContent)))).flatMap((d) => d['@graph'] || [d]).find((n) => n['@type'] === 'FAQPage');
  check('FAQ rows: added and removed in the editor, on the page and in its structured data', questions.length === faqRows && questions[questions.length - 1] === 'אפשר להשביח נכס מושכר?' && !questions.includes('מה זו בעצם השבחת נכס?') && !!faqLd && faqLd.mainEntity.length === faqRows, questions.length + '/' + faqRows);

  for (const tab of ['home', 'faq']) {
    await editor.goto(BASE + '/wp-admin/admin.php?page=dx-content&tab=' + tab);
    editor.once('dialog', (d) => d.accept());
    await editor.click('button[name="dx_reset"]');
    await editor.waitForLoadState('networkidle');
  }
  await site.goto(BASE + '/');
  check('reset: the design texts are back', (await site.textContent('h1')).includes('לנכס שלך יש זכויות') && (await site.$$eval('select[name="property_type"] option', (o) => o.map((x) => x.textContent))).includes('אחר'));
  await site.context().close();
  await editor.context().close();

  check('no script errors or failed assets', errors.length === 0, errors.join(' | '));
  fs.writeFileSync(out('theme-results.json'), JSON.stringify(results, null, 2));
  await browser.close();
  process.exit(results.every(r => r.ok) ? 0 : 1);
})().catch(e => { console.error(e); process.exit(2); });
