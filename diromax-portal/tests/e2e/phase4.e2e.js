// E2E: release 1.8.0 — the photo journal (upload by stage, show/hide, the
// client's timeline, protected image URLs) and the conversation (the client
// writes in the portal, the manager answers from the case), with axe on
// every new screen. Since 1.21.0 the conversation is a live chat: emoji,
// sending without reloading, the chat button and its window, read marks,
// no email to someone with the chat open, and the plain forms without
// JavaScript. Runs after phase3.e2e.js, as the staff member and the
// client it saved (sign-ins are rate limited).
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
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
// When someone last had the chat open on screen, '' after they left it (helper from setup.sh).
const chatActive = (email) => execFileSync('php', [path.join(S, 'chat-active.php'), email]).toString().trim();
const mailsSince = (seen) => [...mailFiles()].filter(f => !seen.has(f)).sort().map(f => JSON.parse(fs.readFileSync(path.join(S, 'mails', f), 'utf8')));

async function axe(page, label) {
  // The theme scrolls smoothly: check the page once it stands still.
  await page.waitForFunction(() => new Promise(done => { const y = scrollY; setTimeout(() => done(scrollY === y), 150); }));
  await page.addScriptTag({ content: AXE });
  const r = await page.evaluate(async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] })).violations.map(v => ({ id: v.id, nodes: v.nodes.length, sample: v.nodes[0] && v.nodes[0].target.join(' '), why: v.nodes[0] && v.nodes[0].failureSummary, at: scrollY })));
  check('axe: ' + label, r.length === 0, r.length ? JSON.stringify(r) : '0 violations');
}

// Thumbnails really arrive (decrypted and served as images), not just their tags.
// Fetched directly: lazy ones below the fold are not loaded until scrolled to.
async function loaded(page, selector) {
  let ok = 0;
  for (const src of await page.$$eval(selector, (imgs) => imgs.map(i => i.currentSrc || i.src))) {
    const res = await page.request.get(src);
    ok += res.status() === 200 && res.headers()['content-type'] === 'image/jpeg' && (await res.body()).length > 500 ? 1 : 0;
  }
  return ok;
}

function photo(name, width, height, rgb) {
  const file = path.join(S, 'e2e', name);
  execFileSync('php', ['-r', '$i = imagecreatetruecolor((int) $argv[2], (int) $argv[3]); imagefill($i, 0, 0, imagecolorallocate($i, ...array_map("intval", explode(",", $argv[4])))); imagejpeg($i, $argv[1], 85);', file, String(width), String(height), rgb]);
  return file;
}

(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const watch = (p) => {
    p.on('pageerror', e => errors.push(e.message));
    p.on('response', r => { if (r.status() >= 400 && r.request().resourceType() !== 'document' && !r.url().includes('/photo/')) errors.push(r.status() + ' ' + r.url()); });
  };
  const files = [photo('site-1.jpg', 1600, 1200, '190,110,40'), photo('site-2.jpg', 1200, 1600, '40,120,170'), photo('site-3.jpg', 800, 600, '120,120,120')];

  // ---------- Manager: add photos to the journal ----------
  const mctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'staff-state.json') });
  const page = await mctx.newPage();
  watch(page);
  const caseUrl = BASE + '/portal/manage/case/1/';
  await page.goto(caseUrl + '?tab=photos&add=1');
  check('the case has a photos tab, with the upload form open', (await page.locator('.dxa-tabs .nav-tab', { hasText: 'צילומים' }).count()) === 1 && await page.locator('#form-photos').evaluate(e => e.open));
  await axe(page, 'photos tab, empty');
  await page.setInputFiles('#dxa-photos-files', files);
  await page.selectOption('#dxa-photos-stage', '4');
  await page.fill('#dxa-photos-caption', 'קורות הגג');
  await page.click('#form-photos button[type=submit]');
  await page.waitForLoadState('load');
  check('three photos are added to stage 4', (await page.textContent('.notice-success')).includes('3 צילומים נוספו ליומן') && (await page.locator('.dxa-photo').count()) === 3 && (await page.textContent('.dxa-photos h3')).includes('04'));
  check('the thumbnails load, with their size set (no layout shift)', (await loaded(page, '.dxa-photo img')) === 3 && (await page.$$eval('.dxa-photo img', imgs => imgs.every(i => Number(i.getAttribute('width')) > 0 && Number(i.getAttribute('height')) > 0 && Number(i.getAttribute('width')) <= 640))));
  const hiddenThumb = await page.getAttribute('.dxa-photo:nth-child(3) img', 'src');
  const hiddenFull = await page.getAttribute('.dxa-photo:nth-child(3) a', 'href');
  await page.click('.dxa-photo:nth-child(3) button:has-text("להסתיר מהלקוח")');
  await page.waitForLoadState('load');
  check('one photo is kept internal', (await page.textContent('.notice-success')).includes('הוסתר') && (await page.locator('.dxa-photo.is-hidden').count()) === 1);
  await page.screenshot({ path: out('80-admin-photos.png'), fullPage: true });
  await axe(page, 'photos tab with the journal');

  // The client hears of the shown photos in the batched update (this
  // client chose the daily digest in phase2, so the preview shows it).
  await page.goto(caseUrl);
  const preview = await page.request.get(await page.getAttribute('a:has-text("תצוגה מקדימה של המייל")', 'href'));
  const previewHtml = await preview.text();
  check('the waiting update email tells the client of the two shown photos', preview.status() === 200 && previewHtml.includes('2 צילומים מהשטח') && previewHtml.includes('tab=photos') && previewHtml.includes('קורות הגג'));
  let before = mailFiles();

  // ---------- Client: the journal ----------
  const cctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'client-state.json') });
  const client = await cctx.newPage();
  watch(client);
  await client.goto(BASE + '/portal/');
  const portalCase = client.url().split('?')[0];
  await client.goto(portalCase + '?tab=photos');
  check('the client sees the two shown photos, by stage, with their caption', (await client.locator('.dxp-photo').count()) === 2 && (await client.textContent('.dxp-photos h3')).includes('04') && (await client.textContent('.dxp-photos')).includes('קורות הגג'));
  check('…and they load', (await loaded(client, '.dxp-photo img')) === 2);
  const full = await client.request.get(await client.getAttribute('.dxp-photo a', 'href'));
  check('the full photo opens as an image, never cached', full.status() === 200 && full.headers()['content-type'] === 'image/jpeg' && full.headers()['cache-control'].includes('no-store') && full.headers()['content-disposition'].startsWith('inline'));
  check('the internal photo is a 404 for the client (thumbnail and full)', (await client.request.get(hiddenThumb)).status() === 404 && (await client.request.get(hiddenFull)).status() === 404);
  const anon = await browser.newContext();
  const anonRes = await anon.request.get(await client.getAttribute('.dxp-photo img', 'src'), { maxRedirects: 0 });
  check('a signed-out visitor gets no photo', anonRes.status() !== 200, String(anonRes.status()));
  await anon.close();
  await client.screenshot({ path: out('81-portal-photos.png'), fullPage: true });
  await axe(client, 'portal photo journal');

  const phone = await browser.newContext({ ...devices['iPhone 13'], storageState: path.join(S, 'client-state.json') });
  const mp = await phone.newPage();
  await mp.goto(portalCase + '?tab=photos');
  check('the journal fits a phone screen', await mp.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
  await mp.screenshot({ path: out('82-portal-photos-phone.png'), fullPage: true });
  await phone.close();

  // ---------- 1.26.0: before and after on "our journey" (spec 37) ----------
  await page.goto(caseUrl + '?tab=photos&add=1');
  await page.setInputFiles('#dxa-photos-files', [photo('site-0.jpg', 1200, 900, '200,170,120')]);
  await page.selectOption('#dxa-photos-stage', '1');
  await page.fill('#dxa-photos-taken_on', '2026-07-15');
  await page.uncheck('#dxa-photos-notify');
  await page.click('#form-photos button[type=submit]');
  await page.waitForLoadState('load');
  check('an earlier photo is added to stage 1, with its date', (await page.textContent('.notice-success')).includes('הצילום נוסף ליומן'));
  await client.goto(portalCase + '?tab=story');
  check('our journey puts the first photo beside the latest, with the slider on', (await client.locator('[data-dxp-ba].is-on').count()) === 1 && (await client.textContent('.dxp-ba__side--before')).includes('15.07.2026') && (await loaded(client, '.dxp-ba img')) === 2);
  await client.focus('.dxp-ba__range');
  await client.keyboard.press('Home');
  check('…the slider moves with the keyboard and says how much of "before" shows', (await client.getAttribute('.dxp-ba__range', 'aria-valuetext')) === '0% מהתמונה של לפני' && (await client.$eval('[data-dxp-ba]', e => e.style.getPropertyValue('--dxp-ba'))) === '0%');
  check('…and the photos are counted', (await client.getAttribute('.dxp-count--photos [data-dxp-count]', 'data-dxp-count')) === '3');
  await client.keyboard.press('End');
  await client.screenshot({ path: out('83-portal-story.png'), fullPage: true });
  await axe(client, 'portal our journey with photos');

  // ---------- 1.21.0: the chat. The client writes, with an emoji, without reloading ----------
  await client.goto(portalCase + '?tab=messages');
  check('the messages tab is a live chat, with the reply the client sent by email (phase 3) on their side', (await client.locator('[data-dxc="page"].is-live').count()) === 1 && (await client.textContent('[data-dxc="page"] .dxc-msg.is-ours')).includes('מתי מגיע הקבלן?') && await client.isHidden('[data-dxc="page"] .dxc-empty'));
  await axe(client, 'portal chat');
  const ours = '[data-dxc="page"] .dxc-msg.is-ours';
  const oursBefore = await client.locator(ours).count();
  const text = 'שלום דניאל,\nמתי מתחילים בקומה העליונה?';
  await client.fill('#dxp-msg-body', text);
  await client.click('[data-dxc="page"] [data-dxc-emoji-toggle]');
  check('the emoji button opens the picker, with the keyboard inside it', await client.isVisible('[data-dxc="page"] [data-dxc-emoji]') && (await client.getAttribute('[data-dxc="page"] [data-dxc-emoji-toggle]', 'aria-expanded')) === 'true' && await client.evaluate(() => document.activeElement.hasAttribute('data-dxc-pick')));
  await axe(client, 'portal chat with the emoji picker open');
  const second = await client.locator('[data-dxc="page"] [data-dxc-pick]').nth(1).textContent();
  await client.keyboard.press('ArrowLeft'); // Right to left: the next one.
  await client.keyboard.press('Enter');
  await client.keyboard.press('Escape');
  check('the arrow keys move in the picker, Enter puts the emoji in, Escape goes back to the line', (await client.inputValue('#dxp-msg-body')) === text + second && !(await client.isVisible('[data-dxc="page"] [data-dxc-emoji]')) && (await client.evaluate(() => document.activeElement.id)) === 'dxp-msg-body');
  await client.evaluate(() => { window.dxStay = 1; });
  before = mailFiles();
  await client.keyboard.press('Enter');
  await client.waitForFunction(([sel, n]) => document.querySelectorAll(sel).length > n, [ours, oursBefore]);
  const toManager = mailsSince(before).find(m => m.to === 'daniel@example.org');
  check('Enter sends: the bubble shows on our side without reloading, and the line empties', (await client.evaluate(() => window.dxStay)) === 1 && (await client.locator(ours + ' .dxc-body').last().textContent()) === text + second && (await client.inputValue('#dxp-msg-body')) === '');
  check('the manager gets all of it, answering to the client', !!toManager && toManager.subject.includes('הודעה ממשפחת כהן') && toManager.message.includes('מתי מתחילים בקומה העליונה?') && toManager.headers.some(h => h.startsWith('Reply-To:') && h.includes('cohen@example.org')), toManager ? toManager.subject : 'no mail');
  check('sent, not yet read: one tick', (await client.locator(ours).last().locator('.dxc-tick:not(.is-read)').count()) === 1);

  // ---------- Manager: the dashboard, the chat button, the answer from its window ----------
  await page.goto(BASE + '/portal/manage/');
  check('the dashboard lists the conversation waiting for an answer', (await page.textContent('#dxa-dash-awaiting')).includes('הודעות שממתינות לתשובה') && (await page.textContent('.dxa-card:has(#dxa-dash-awaiting)')).includes('משפחת כהן'));
  await page.goto(caseUrl);
  check('every screen of the case has the chat button, counting one new message', (await page.textContent('.dxc-fab [data-dxc-unread-n]')).trim() === '1' && await page.isVisible('.dxc-fab [data-dxc-unread]') && (await page.textContent('.dxa-tabs .nav-tab:has-text("הודעות") .dxa-tabs__n')).includes('1'));
  await page.click('.dxc-fab');
  await page.waitForSelector('#dxc-drawer[open] .dxc-msg.is-theirs');
  check('the button opens the chat over the page: the message, the badge gone, the line ready', (await page.textContent('#dxc-drawer [data-dxc-list]')).includes('מתי מתחילים בקומה העליונה?') && await page.isHidden('.dxc-fab [data-dxc-unread]') && (await page.evaluate(() => document.activeElement.id)) === 'dxc-drawer-body', await page.evaluate(() => document.activeElement.id + ' ' + document.activeElement.tagName));
  await page.screenshot({ path: out('83-staff-chat-window.png') });
  await axe(page, 'staff chat window');
  await page.fill('#dxc-drawer-body', 'מתחילים ביום ראשון בבוקר. 👍');
  before = mailFiles();
  await page.click('#dxc-drawer .dxc-send');
  await page.waitForSelector('#dxc-drawer .dxc-msg.is-ours');
  check('the answer shows in the window at once', (await page.textContent('#dxc-drawer .dxc-msg.is-ours .dxc-body')).includes('מתחילים ביום ראשון בבוקר.'));

  // The client has the chat open: the answer arrives there, not by email, and their message shows read.
  await client.waitForSelector('[data-dxc="page"] .dxc-msg.is-theirs', { timeout: 20000 });
  await client.waitForFunction((sel) => { const all = document.querySelectorAll(sel + ' .dxc-tick'); return all.length && all[all.length - 1].classList.contains('is-read'); }, ours, { timeout: 20000 });
  check('the answer appears in the client\'s open chat by itself, marked as the project manager\'s', (await client.textContent('[data-dxc="page"] .dxc-msg.is-theirs')).includes('מתחילים ביום ראשון בבוקר.') && (await client.textContent('[data-dxc="page"] .dxc-msg.is-theirs .dxc-who')).includes('מנהל הפרויקט'));
  check('someone with the chat open is not emailed', !mailsSince(before).some(m => m.to === 'cohen@example.org'));
  await client.screenshot({ path: out('83-portal-messages.png'), fullPage: true });
  await axe(client, 'portal conversation');
  await page.keyboard.press('Escape');
  check('Escape closes the window', !(await page.evaluate(() => document.getElementById('dxc-drawer').open)));
  await page.goto(BASE + '/portal/manage/');
  check('once answered, it leaves the dashboard', (await page.locator('#dxa-dash-awaiting').count()) === 0);

  // The client leaves the chat: from that moment an answer is emailed, and the button counts it.
  check('while the chat is open, the client counts as in it', chatActive('cohen@example.org') !== '');
  await client.goto(portalCase);
  for (let i = 0; i < 50 && chatActive('cohen@example.org') !== ''; i++) await client.waitForTimeout(100);
  check('leaving the chat says so at once', chatActive('cohen@example.org') === '');
  await page.goto(caseUrl);
  await page.click('.dxc-fab');
  await page.waitForSelector('#dxc-drawer[open] .dxc-msg');
  await page.fill('#dxc-drawer-body', 'ואם יורד גשם, נעדכן.');
  before = mailFiles();
  await page.press('#dxc-drawer-body', 'Enter');
  await page.waitForSelector('#dxc-drawer .dxc-msg.is-ours >> text=ואם יורד גשם');
  const answer = mailsSince(before).find(m => m.to === 'cohen@example.org');
  check('out of the chat, the client gets the answer by email', !!answer && answer.subject.includes('תשובה ממנהל הפרויקט') && answer.message.includes('ואם יורד גשם, נעדכן.'), answer ? answer.subject : 'no mail');
  await page.goto(caseUrl);
  await client.reload();
  check('the client\'s chat button counts it', (await client.textContent('.dxc-fab [data-dxc-unread-n]')).trim() === '1' && (await client.textContent('.dxp-tabs a:has-text("הודעות")')).includes('1'));
  await client.click('.dxc-fab');
  await client.waitForSelector('#dxc-drawer[open] .dxc-msg >> text=ואם יורד גשם');
  await client.screenshot({ path: out('84-portal-chat-window.png') });
  await axe(client, 'portal chat window');
  await client.click('#dxc-drawer [data-dxc-close]');
  check('the close button closes it, and the count is gone', !(await client.evaluate(() => document.getElementById('dxc-drawer').open)) && await client.isHidden('.dxc-fab [data-dxc-unread]'));

  // Closed before the chat had loaded: it does not start asking, and the client does not count as in the chat.
  await client.reload();
  let release;
  const held = new Promise(done => { release = done; });
  const isChat = (url) => new URL(url).pathname.includes('/diromax-portal/v1/chat/') || new URL(url).search.includes('diromax-portal%2Fv1%2Fchat');
  await client.route(r => isChat(r.href), async route => { if (route.request().method() === 'GET') await held; await route.continue(); });
  await client.click('.dxc-fab');
  await client.keyboard.press('Escape');
  let asked = 0;
  client.on('request', r => { if (r.method() === 'GET' && isChat(r.url()) && r.url().includes('active=1')) asked++; });
  release();
  for (let i = 0; i < 50 && chatActive('cohen@example.org') !== ''; i++) await client.waitForTimeout(100);
  await client.waitForTimeout(5000);
  check('a window closed before it loaded does not keep asking, and the client is not counted in the chat', asked === 0 && chatActive('cohen@example.org') === '', 'asked ' + asked);
  await client.unroute(r => isChat(r.href));

  const handset = await browser.newContext({ ...devices['iPhone 13'], storageState: path.join(S, 'client-state.json') });
  const hp = await handset.newPage();
  watch(hp);
  await hp.goto(portalCase);
  await hp.tap('.dxc-fab');
  await hp.waitForSelector('#dxc-drawer[open] .dxc-msg');
  const box = await hp.locator('#dxc-drawer').boundingBox();
  check('on a phone the chat fills the screen', !!box && box.width >= 389 && box.height >= 600 && await hp.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), JSON.stringify(box));
  await hp.screenshot({ path: out('84-portal-chat-phone.png') });
  await handset.close();

  // ---------- 1.19.0: closing the conversation, from either side ----------
  await client.goto(portalCase + '?tab=messages');
  before = mailFiles();
  await client.click('.dxc-end button[type=submit]');
  await client.waitForLoadState('load');
  check('the client closes the conversation: it folds under "earlier conversations", and no one is emailed', (await client.textContent('.dxp-notice--ok')).includes('השיחה נסגרה') && (await client.locator('[data-dxc="page"] [data-dxc-list] > li').count()) === 0 && (await client.locator('.dxp-chat__past .dxc-thread--past').count()) === 1 && (await client.textContent('.dxp-chat__past > summary')).includes('שיחות קודמות (1)') && (await client.locator('[data-dxc="page"] .dxc-form').count()) === 1 && mailsSince(before).length === 0);
  await client.click('.dxp-chat__past > summary');
  await client.click('.dxp-chat__old > summary');
  check('the earlier conversation keeps its messages, and who closed it', (await client.textContent('.dxp-chat__old')).includes('מתחילים ביום ראשון בבוקר.') && (await client.textContent('.dxp-chat__closed-by')).includes('השיחה נסגרה על ידי'));
  await axe(client, 'portal conversation closed, earlier one open');

  await page.goto(caseUrl + '?tab=messages');
  check('the case shows no open conversation, and the tab counts none', (await page.textContent('[data-dxc="page"] .dxc-empty')).includes('אין שיחה פתוחה') && (await page.locator('.dxa-tabs .nav-tab:has-text("הודעות") .dxa-tabs__n').count()) === 0 && (await page.textContent('.dxa-chat-past > summary')).includes('(1)'));

  // The manager writes, and the client sends before their chat asked for news: both show, in order.
  await page.evaluate(async () => {
    const chat = document.querySelector('[data-dxc="page"]');
    await fetch(chat.dataset.dxcApi, { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': chat.dataset.dxcNonce, 'Content-Type': 'application/json' }, body: JSON.stringify({ body: 'הרצף מוזמן.' }) });
  });
  await client.fill('#dxp-msg-body', 'שאלה חדשה: מתי מגיע הרצף?');
  await client.click('[data-dxc="page"] .dxc-send');
  await client.waitForFunction(() => document.querySelectorAll('[data-dxc="page"] [data-dxc-list] .dxc-msg').length >= 2, null, { timeout: 20000 }).catch(() => {});
  const fresh = await client.locator('[data-dxc="page"] [data-dxc-list] .dxc-msg .dxc-body').allTextContents();
  check('a new message opens a new conversation; one from the other side just before it shows too, in order', fresh.length === 2 && fresh[0] === 'הרצף מוזמן.' && fresh[1] === 'שאלה חדשה: מתי מגיע הרצף?', JSON.stringify(fresh));
  await page.waitForSelector('[data-dxc="page"] .dxc-msg >> text=מתי מגיע הרצף', { timeout: 20000 });
  check('…and it appears in the manager\'s open chat by itself, with the button to close it, covering it', await page.isHidden('[data-dxc="page"] .dxc-empty') && await page.isVisible('[data-dxc="page"] .dxc-end button') && (await page.inputValue('[data-dxc="page"] .dxc-end [name=up_to]')) === (await page.getAttribute('[data-dxc="page"] .dxc-msg >> nth=-1', 'data-dxc-id')));

  before = mailFiles();
  await page.click('[data-dxc="page"] .dxc-end button[type=submit]');
  await page.waitForLoadState('load');
  check('the manager closes it too, emailing no one', (await page.textContent('.notice-success')).includes('השיחה נסגרה') && (await page.textContent('.dxa-chat-past > summary')).includes('(2)') && mailsSince(before).length === 0);
  await page.click('.dxa-chat-past > summary');
  await page.locator('.dxa-chat-old > summary').first().click();
  check('the newest closed conversation comes first, closed by the team', (await page.locator('.dxa-chat-closed-by').first().textContent()).includes('(צוות)') && (await page.locator('.dxa-chat-old').first().textContent()).includes('מתי מגיע הרצף'));
  // From the top: further down, the app's sticky bar covers part of the tabs, which axe counts as small targets.
  await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' }));
  await axe(page, 'case conversation with earlier ones');

  // Staff previewing the client's screen have the chat too, and write as staff (1.22.0).
  await page.goto(portalCase);
  check('staff previewing the portal have the chat button', await page.isVisible('.dxp-preview') && await page.isVisible('.dxc-fab'));
  await page.click('.dxp-pm [data-dxc-also]');
  // Both sides closed the conversation above, so the window opens empty, ready for a new one.
  await page.waitForFunction(() => document.getElementById('dxc-drawer').open && document.activeElement && document.activeElement.id === 'dxc-drawer-body');
  check('the manager card\'s button opens the chat with the clients, the line ready', (await page.textContent('#dxc-drawer-title')).includes('שיחה עם הלקוחות') && await page.isVisible('#dxc-drawer [data-dxc-empty]'));
  await axe(page, 'portal preview with the chat window');
  await page.fill('#dxc-drawer-body', 'עדכון מתצוגת הלקוח');
  await page.keyboard.press('Enter');
  await page.waitForSelector('#dxc-drawer .dxc-msg.is-ours >> text=עדכון מתצוגת הלקוח');
  await page.keyboard.press('Escape');
  await client.goto(portalCase + '?tab=messages');
  check('…the client gets it from the project manager\'s side', (await client.textContent('[data-dxc="page"] .dxc-msg:not(.is-ours) >> text=עדכון מתצוגת הלקוח')).length > 0);

  // Without JavaScript the button is a link to the chat, and the line is a plain form.
  const plain = await browser.newContext({ viewport: { width: 1366, height: 900 }, javaScriptEnabled: false, reducedMotion: 'reduce', storageState: path.join(S, 'client-state.json') });
  const np = await plain.newPage();
  await np.goto(portalCase);
  await np.click('.dxc-fab');
  await np.waitForLoadState('load');
  check('without JavaScript the chat button goes to the chat', np.url().includes('tab=messages'));
  await np.fill('#dxp-msg-body', 'גם בלי סקריפט 🙂');
  await np.click('[data-dxc="page"] .dxc-send');
  await np.waitForLoadState('load');
  check('…and the message is sent as a form', (await np.textContent('.dxp-notice--ok')).includes('ההודעה נשלחה') && (await np.textContent('[data-dxc="page"] [data-dxc-list]')).includes('גם בלי סקריפט 🙂'));
  await plain.close();
  await page.goto(BASE + '/portal/manage/');

  check('no script errors or failed assets', errors.length === 0, errors.join(' | '));
  fs.writeFileSync(out('phase4-results.json'), JSON.stringify(results, null, 2));
  await browser.close();
  process.exit(results.every(r => r.ok) ? 0 : 1);
})().catch(e => { console.error(e); process.exit(2); });
