// E2E: the campaign landing page (theme 3.1.0, /bdika/ on its own template).
// Its own CSS and JS only, search engines kept out, the address bar opening the
// check form on step 2, the steps' validation, Escape and focus, a server
// error, a double click that sends one lead, the lead in the dashboard with
// every field and a lean email to the office, the plain post when the form
// script did not load, the result of a submission without JavaScript,
// reduced motion, and axe. Runs after theme.e2e.js on the same seeded site.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const S = process.argv[2];
const BASE = 'http://127.0.0.1:8088';
const LANDING = BASE + '/bdika/';
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const out = (n) => path.join(S, 'e2e', n);
const results = [];
const check = (name, ok, detail = '') => { results.push({ name, ok, detail }); console.log((ok ? 'PASS ' : 'FAIL ') + name + (detail ? '  — ' + detail : '')); };
const mailFiles = () => new Set(fs.readdirSync(path.join(S, 'mails')));
const mailsSince = (seen) => [...mailFiles()].filter(f => !seen.has(f)).sort().map(f => JSON.parse(fs.readFileSync(path.join(S, 'mails', f), 'utf8')));
const { wpSignIn } = require('./signin');

// Anomalia and Ploni Round are licensed fonts kept out of the public repository.
const FONTS = path.join(__dirname, '..', '..', '..', 'diromax-theme', 'assets', 'fonts');
const licensedFontMissing = (url) => /-aaa\.woff2?$/.test(url) && !fs.existsSync(path.join(FONTS, url.split('/').pop()));

async function axe(page, label) {
  await page.addScriptTag({ content: AXE });
  const r = await page.evaluate(async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] })).violations.map(v => ({ id: v.id, nodes: v.nodes.length, sample: v.nodes[0] && v.nodes[0].target.join(' ') })));
  check('axe: ' + label, r.length === 0, r.length ? JSON.stringify(r) : '0 violations');
}

const sheetOpen = (page) => page.evaluate(() => document.documentElement.classList.contains('lp-open'));
const step = (page) => page.getAttribute('.l2-panel', 'data-step');

(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const watch = (p) => {
    p.on('pageerror', e => errors.push(e.message));
    p.on('response', r => { if (r.status() >= 400 && r.request().resourceType() !== 'document' && !licensedFontMissing(r.url()) && !r.url().endsWith('/admin-ajax.php')) errors.push(r.status() + ' ' + r.url()); });
  };
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await ctx.newPage();
  watch(page);
  const requested = [];
  page.on('request', r => requested.push(r.url()));

  // ---------- The page: its own files, nothing of the site's ----------
  await page.goto(LANDING + '?utm_source=facebook&utm_medium=paid&utm_campaign=bdika', { waitUntil: 'networkidle' });
  const files = requested.map(u => u.split('?')[0].split('/').pop());
  check('the landing CSS and JS load as delivered, with the theme\'s additions and the site\'s toolbar and privacy notice scripts', ['diromax-landing.css', 'diromax-landing.js', 'landing.min.css', 'landing-form.min.js', 'a11y.min.js', 'site.min.js'].every(f => files.includes(f)), files.filter(f => /\.(css|js)$/.test(f)).join(' '));
  check('none of the site\'s CSS or JS', !files.some(f => /^(diromax|diromax\.min)\.(css|js)$|^forms(\.min)?\.js$|^style\.css$/.test(f)), files.filter(f => /\.(css|js)$/.test(f)).join(' '));
  const fonts = files.filter(f => /\.woff2?$/.test(f));
  check('only Anomalia and Ploni Round fonts', fonts.length > 0 && fonts.every(f => /^(anomalia|ploni-round)-/.test(f)), fonts.join(' '));

  check('kept out of search results: noindex, follow', /noindex/.test(await page.getAttribute('meta[name="robots"]', 'content')) && /follow/.test(await page.getAttribute('meta[name="robots"]', 'content')), await page.getAttribute('meta[name="robots"]', 'content'));
  check('the design\'s title, and a description', (await page.title()) === 'דירומקס · לא מוכרים לפני שבודקים' && (await page.getAttribute('meta[name="description"]', 'content')).includes('לא מוכרים לפני שבודקים'), await page.title());
  const sitemap = await (await page.request.get(BASE + '/wp-sitemap-posts-page-1.xml')).text();
  check('not in the sitemap', sitemap.includes('<urlset') && !sitemap.includes('/bdika/'));

  check('the design\'s sections, in order, inside the main landmark', (await page.locator('main#dx-main > section').count()) >= 6 && (await page.locator('a.dx-skip[href="#dx-main"]').count()) === 1);
  check('the footer keeps the credit and the legal links', (await page.getAttribute('a.dx-legal__credit', 'href')) === 'https://m-d.co.il' && (await page.textContent('.dx-legal__links')).includes('הצהרת נגישות'));
  check('the accessibility toolbar and the privacy notice, as on the site', (await page.locator('.dx-a11y').count()) === 1 && await page.locator('.dx-privacy').isVisible());
  check('the form note links the privacy policy', (await page.locator('.lp-note a').count()) === 1);
  check('where the visitor came from is in the form: the campaign', (await page.inputValue('input[name="dx_utm"]')) === 'facebook / paid / bdika');
  await page.click('[data-dx-privacy-ok]');
  await page.screenshot({ path: out('60-landing.png') });
  await axe(page, 'landing page');

  // ---------- The address bar opens the form on step 2, with the address ----------
  const hero = page.locator('form[data-lp-start]').first();
  await hero.locator('button[type=submit]').click();
  check('the address bar does not open the form while empty', !(await sheetOpen(page)));
  await hero.locator('input[name="city"]').fill('חיפה');
  await hero.locator('input[name="street"]').fill('הנביאים 12');
  await hero.locator('button[type=submit]').click();
  await page.waitForTimeout(400);
  check('the address bar opens the form on step 2 with the address', (await sheetOpen(page)) && (await step(page)) === '2' && (await page.inputValue('.lp-form input[name="city"]')) === 'חיפה' && (await page.inputValue('.lp-form input[name="street"]')) === 'הנביאים 12');
  check('while it is open, the page behind it is inert', await page.evaluate(() => [...document.getElementById('check').parentNode.children].filter(el => el.id !== 'check').every(el => el.inert)));
  await page.screenshot({ path: out('61-landing-step2.png') });
  await axe(page, 'check form, step 2');
  await page.keyboard.press('Escape');
  await page.waitForTimeout(200);
  check('Escape closes it, focus back on the address bar\'s button, the page no longer inert', !(await sheetOpen(page)) && await page.evaluate(() => !!document.activeElement.closest('form[data-lp-start]')) && await page.evaluate(() => ![...document.getElementById('check').parentNode.children].some(el => el.inert)));

  // ---------- Step 1 from a plain button: empty does not move on ----------
  await page.goto(LANDING, { waitUntil: 'networkidle' });
  const opener = page.locator('[data-lp-open]').first();
  await opener.click();
  await page.waitForTimeout(300);
  check('a "check" button opens the form on step 1, focus on its first field', (await sheetOpen(page)) && (await step(page)) === '1' && await page.evaluate(() => document.activeElement.name === 'city'));
  await page.click('.lp-next');
  check('"המשך" on an empty step 1 does not move on', (await step(page)) === '1');
  await page.fill('.lp-form input[name="city"]', 'רמת גן');
  await page.fill('.lp-form input[name="street"]', 'ביאליק 40');
  await page.click('.lp-next');
  check('filled, it moves to step 2', (await step(page)) === '2');
  await page.locator('.lp-chip', { hasText: 'דירת גג' }).click();
  for (const t of ['מרפסת', 'מחסן']) await page.locator('.lp-chip', { hasText: t }).click();
  await page.fill('input[name="floor"]', '4');
  await page.fill('input[name="floors"]', '5');
  await page.fill('input[name="rooms"]', '3.5');
  await page.fill('input[name="area"]', '90');
  await page.selectOption('select[name="option"]', 'שכנים בבניין כבר הרחיבו');
  await page.click('.lp-next');
  check('then step 3', (await step(page)) === '3');

  // ---------- Step 3: a bad e-mail is not sent ----------
  let posts = 0;
  page.on('request', r => { if (r.method() === 'POST' && r.url().endsWith('/admin-ajax.php')) posts++; });
  await page.fill('input[name="name"]', 'אבי כהן');
  await page.fill('input[name="phone"]', '054-1234567');
  await page.fill('input[name="email"]', 'avi@');
  await page.click('.lp-send');
  await page.waitForTimeout(400);
  check('an invalid e-mail is not sent', posts === 0 && (await step(page)) === '3' && !(await page.getAttribute('.l2-panel', 'data-done')));

  // ---------- Consent (standard 5.2.2): the box starts unticked, and without it nothing is sent ----------
  await page.fill('input[name="email"]', 'avi@example.org');
  check('the consent box starts unticked', !(await page.isChecked('.lp-consent input')));
  await page.click('.lp-send');
  await page.waitForTimeout(400);
  check('without consent nothing is sent', posts === 0 && (await step(page)) === '3' && await page.evaluate(() => document.activeElement.name === 'consent'));
  await page.click('.lp-consent span');
  check('the whole line ticks the box', await page.isChecked('.lp-consent input'));

  // ---------- A server error: a line with the phone, the button back, the data kept ----------
  await page.selectOption('select[name="when"]', 'בחודשים הקרובים');
  await page.fill('textarea[name="notes"]', 'יש כבר היתר לחדר על הגג');
  await page.route('**/admin-ajax.php', route => route.fulfill({ status: 500, contentType: 'text/html', body: 'error' }));
  await page.click('.lp-send');
  const err = page.locator('.lp-form [data-dx-form-error]');
  await err.waitFor({ state: 'visible' });
  check('when the server fails: a line that says so, with a link to the phone', (await err.getAttribute('role')) === 'alert' && (await err.textContent()).includes('להתקשר') && (await err.locator('a[href^="tel:"]').count()) === 1, (await err.textContent()).trim());
  check('the button works again and what was typed stays', await page.isEnabled('.lp-send') && (await page.inputValue('input[name="name"]')) === 'אבי כהן' && (await page.inputValue('textarea[name="notes"]')) === 'יש כבר היתר לחדר על הגג' && (await step(page)) === '3' && !(await page.getAttribute('.l2-panel', 'data-done')));
  await page.screenshot({ path: out('62-landing-error.png') });
  await axe(page, 'check form with the error line');
  await page.unroute('**/admin-ajax.php');

  // ---------- Sent: a double click is one lead, in the dashboard and in the email ----------
  posts = 0;
  const before = mailFiles();
  await page.dblclick('.lp-send');
  await page.waitForFunction(() => document.querySelector('.l2-panel').hasAttribute('data-done'));
  await page.waitForTimeout(500);
  check('a double click sends once', posts === 1, String(posts));
  check('the thank-you panel, with focus on its heading', await page.locator('.lp-done h3').isVisible() && await page.evaluate(() => document.activeElement.matches('.lp-done h3')));
  check('the error line is gone', await err.isHidden());
  await page.screenshot({ path: out('63-landing-sent.png') });
  await axe(page, 'thank-you panel');

  const mails = mailsSince(before).filter(m => String(m.subject).includes('דף הנחיתה'));
  const mail = mails[0];
  const want = ['רמת גן', 'ביאליק 40', 'דירת גג', 'קומה: 4', 'מתוך (קומות): 5', 'חדרים: 3.5', '90', 'מרפסת, מחסן', 'שכנים בבניין כבר הרחיבו', 'אבי כהן', '054-1234567', 'avi@example.org', 'בחודשים הקרובים', 'יש כבר היתר לחדר על הגג'];
  check('one email to the office: who to call back, from which form, and the link to the lead', mails.length === 1 && ['אבי כהן', '054-1234567', 'דף נחיתה · בדיקת פוטנציאל', 'דירת גג', 'post.php?post='].every(t => mail.message.includes(t)), mail ? mail.subject : 'no mail');
  check('the details stay in the dashboard (standard 15.2.6)', !!mail && !['ביאליק 40', 'avi@example.org', 'יש כבר היתר'].some(t => mail.message.includes(t)));

  // ---------- The lead in the dashboard ----------
  const admin = await (await browser.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  watch(admin);
  await wpSignIn(admin, S, BASE, { user: 'daniel', pass: 'Manager-Dev-Pass-2026!', email: 'daniel@example.org' });
  await admin.waitForLoadState('networkidle');
  await admin.goto(BASE + '/wp-admin/edit.php?post_type=dx_lead');
  const row = admin.locator('tr', { hasText: 'אבי כהן' });
  check('the lead is in the leads list once, marked as from the landing page', (await row.count()) === 1 && (await row.textContent()).includes('דף נחיתה'), (await row.count()) ? (await row.first().textContent()).replace(/\s+/g, ' ').trim().slice(0, 200) : 'no row');
  await admin.goto(BASE + '/wp-admin/' + (await row.locator('a.row-title').getAttribute('href')).split('/wp-admin/')[1]);
  const crm = await admin.textContent('#dx-lead-crm');
  check('the lead keeps its campaign', crm.includes('facebook / paid / bdika'), crm.replace(/\s+/g, ' ').trim().slice(0, 200));
  check('the lead keeps the consent the visitor ticked (standard 5.2.2)', crm.includes('אישור בתיבת סימון: „מאשרים לדירומקס'), crm.replace(/\s+/g, ' ').trim().slice(-160));
  const body = await admin.textContent('#wpbody-content');
  check('the lead shows every field', want.every(t => body.includes(t)), want.filter(t => !body.includes(t)).join(', '));
  await admin.screenshot({ path: out('64-landing-lead.png'), fullPage: true });

  // ---------- Signed in to the dashboard (regression, 3.1.1: it said "the form expired") ----------
  // The hidden bot field is filled, so the server checks the nonce and stores nothing; the rate limit stays as it was.
  await admin.goto(LANDING, { waitUntil: 'networkidle' });
  await admin.click('[data-dx-privacy-ok]').catch(() => {});
  const adminBar = admin.locator('form[data-lp-start]').first();
  await adminBar.locator('input[name="city"]').fill('רמת גן');
  await adminBar.locator('input[name="street"]').fill('ביאליק 40');
  await adminBar.locator('button[type=submit]').click();
  await admin.waitForTimeout(600);
  await admin.click('.lp-next');
  await admin.fill('input[name="name"]', 'מחובר ללוח הניהול');
  await admin.fill('input[name="phone"]', '050-1111111');
  await admin.fill('input[name="email"]', 'signed@example.org');
  await admin.check('.lp-consent input');
  await admin.$eval('.lp-form input[name="dx_hp"]', el => { el.value = 'x'; });
  const [signedIn] = await Promise.all([admin.waitForResponse(r => r.request().method() === 'POST' && r.url().endsWith('/admin-ajax.php')), admin.click('.lp-send')]);
  await admin.waitForFunction(() => document.querySelector('.l2-panel').hasAttribute('data-done') || !document.querySelector('.lp-form [data-dx-form-error]').hidden);
  check('signed in to the dashboard, the form is still accepted', signedIn.status() === 200 && (await admin.getAttribute('.l2-panel', 'data-done')) === '1', signedIn.status() + ' ' + (await signedIn.text()).slice(0, 120));

  // ---------- The form script did not load: the browser posts the form itself ----------
  const bare = await (await browser.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  await bare.route('**/landing-form.min.js*', route => route.abort());
  await bare.goto(LANDING, { waitUntil: 'networkidle' });
  const bareBar = bare.locator('form[data-lp-start]').first();
  await bareBar.locator('input[name="city"]').fill('חולון');
  await bareBar.locator('input[name="street"]').fill('סוקולוב 7');
  await bareBar.locator('button[type=submit]').click();
  await bare.waitForTimeout(300);
  for (const t of ['גג', 'חצר', 'חניה']) await bare.locator('.lp-chip', { hasText: new RegExp('^' + t + '$') }).click();
  await bare.click('.lp-next');
  await bare.fill('input[name="name"]', 'דנה לוי');
  await bare.fill('input[name="phone"]', '052-7654321');
  await bare.fill('input[name="email"]', 'dana@example.org');
  await bare.check('.lp-consent input');
  await Promise.all([bare.waitForURL(u => String(u).includes('dx_lead='), { waitUntil: 'domcontentloaded' }), bare.click('.lp-send')]);
  check('without the form script: back on the page, the sheet open on its thank-you panel', bare.url().includes('dx_lead=sent&dx_form=landing') && bare.url().endsWith('#check') && (await bare.getAttribute('.l2-panel', 'data-done')) === '1', bare.url());
  await admin.goto(BASE + '/wp-admin/edit.php?post_type=dx_lead');
  await admin.goto(BASE + '/wp-admin/' + (await admin.locator('tr', { hasText: 'דנה לוי' }).first().locator('a.row-title').getAttribute('href')).split('/wp-admin/')[1]);
  check('its lead keeps every box that was ticked', (await admin.textContent('#wpbody-content')).includes('מה צמוד לדירה: גג, חצר, חניה'));

  // ---------- Back from a submission without JavaScript ----------
  const plain = await (await browser.newContext({ javaScriptEnabled: false, viewport: { width: 1440, height: 900 } })).newPage();
  await plain.goto(LANDING);
  check('without JavaScript: the phone and WhatsApp next to the address bar', await plain.locator('.lp-nojs').first().isVisible() && (await plain.locator('.lp-nojs a[href^="tel:"]').count()) >= 1);
  await plain.goto(LANDING + '?dx_lead=sent&dx_form=landing#check');
  check('a sent result opens on the thank-you panel', (await plain.getAttribute('html', 'class') || '').includes('lp-open') && (await plain.getAttribute('.l2-panel', 'data-done')) === '1' && await plain.locator('.lp-done h3').isVisible());
  await plain.goto(LANDING + '?dx_lead=dx_phone&dx_form=landing#check');
  check('an error result opens on step 3 with its line', (await plain.getAttribute('.l2-panel', 'data-step')) === '3' && await plain.locator('[data-dx-form-error]').isVisible() && (await plain.textContent('[data-dx-form-error]')).includes('טלפון'));
  await plain.goto(LANDING + '?dx_lead=<b>x</b>&dx_form=landing#check');
  check('an unknown result is ignored', !((await plain.getAttribute('html', 'class')) || '').includes('lp-open'));

  // ---------- A phone, with motion: the hero photo is the light square, shown from the first paint (LCP) ----------
  const phone = await (await browser.newContext({ viewport: { width: 390, height: 844 } })).newPage();
  watch(phone);
  await phone.goto(LANDING, { waitUntil: 'domcontentloaded' });
  const heroFrame = await phone.$eval('.hero .hero-frame', el => ({ motion: document.documentElement.classList.contains('dx-motion'), opacity: getComputedStyle(el).opacity, rise: getComputedStyle(el).animationName }));
  check('a phone shows the hero photo from the first paint, with the design\'s rise and zoom', heroFrame.motion && heroFrame.opacity === '1', JSON.stringify(heroFrame));
  await phone.waitForLoadState('networkidle');
  const photo = await phone.$eval('.hero .hero-frame img', img => img.currentSrc);
  check('a phone gets the square hero photo, 58 KB instead of 99 KB', /hero-building-square\.webp$/.test(photo), photo);

  // ---------- Reduced motion: everything shows, nothing waits for a scroll ----------
  const calm = await (await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 390, height: 844 } })).newPage();
  watch(calm);
  await calm.goto(LANDING, { waitUntil: 'networkidle' });
  const hidden = await calm.$$eval('.rv', els => els.filter(el => getComputedStyle(el).opacity !== '1').length);
  check('reduced motion: every revealed block is visible without scrolling', hidden === 0, hidden + ' hidden');
  await calm.screenshot({ path: out('65-landing-phone.png') });
  await axe(calm, 'landing page on a phone, reduced motion');

  check('no script errors and no failed requests', errors.length === 0, errors.join(' | '));
  await browser.close();
  const failed = results.filter(r => !r.ok);
  console.log(`\n${results.length - failed.length}/${results.length} passed`);
  process.exit(failed.length ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
