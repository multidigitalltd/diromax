// E2E: release 1.31.0 — a case's own stages (spec 42). Staff open "עריכת
// השלבים" in the case details: they rename a stage, add one at the end and
// move it up; a name that is already taken is refused on its field. The
// client sees the new names in the building and in "מה קורה בכל שלב?".
// Then everything goes back as it was, so the later journeys see the office
// stages. axe on the details tab and on the client's case; 320px phone.
// Runs after phase14.e2e.js, with the sessions phase3.e2e.js saved.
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

const NEW = 'גמר ומסירה (בדיקה)';
const RENAMED = 'תכנון והיתרים (בדיקה)';

(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const watch = (p) => {
    p.on('pageerror', e => errors.push(e.message));
    p.on('response', r => { if (r.status() >= 400 && r.request().resourceType() !== 'document') errors.push(r.status() + ' ' + r.url()); });
  };

  // ---------- Staff: the stage form ----------
  const mctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'staff-state.json') });
  const page = await mctx.newPage();
  watch(page);
  const details = BASE + '/portal/manage/case/1/?tab=details';
  await page.goto(details);

  const form = page.locator('#form-stages');
  const rows = () => form.locator('tbody:not(.dxa-budget__new) tr');
  const names = async () => form.locator('tbody:not(.dxa-budget__new) th input').evaluateAll(els => els.map(e => e.value));
  const save = async (button) => {
    await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), button ? button.click() : form.locator('button[type="submit"]').first().click()]);
  };

  check('the details tab has the stage form', (await form.count()) === 1 && (await page.textContent('#dxa-stage-edit')).includes('עריכת השלבים'));
  const before = await names();
  check('a case starts with the seven office stages', before.length === 7, before.join(' | '));
  const unlabeled = await form.locator('input[type="text"]').evaluateAll(els => els.filter(e => !document.querySelector('label[for="' + e.id + '"]')).map(e => e.name));
  check('every field of the form has a label', unlabeled.length === 0, unlabeled.join(', '));
  await axe(page, 'case details with the stage form');

  // Rename the second stage and add one at the end, in one save.
  await form.locator('input[name="stages[2][name]"]').fill(RENAMED);
  await form.locator('input[name="stages[add][name]"]').fill(NEW);
  await form.locator('input[name="stages[add][about]"]').fill('ניקיון, תיקונים ומסירת מפתח.');
  await save();
  const saved = await names();
  check('saved, back at the form with a notice', page.url().includes('#form-stages') && (await page.textContent('.notice-success')).includes('השלבים נשמרו'), page.url());
  check('the stage is renamed and the new one is last', saved.length === 8 && saved[1] === RENAMED && saved[7] === NEW, saved.join(' | '));

  // Move the new stage up: one click, and it is seventh.
  await save(form.locator('button[name="move"]', { hasText: 'להקדים: ' + NEW }));
  const moved = await names();
  check('a stage moves up with its arrow', moved[6] === NEW && moved[7] === before[6], moved.join(' | '));
  check('the arrows are named for a screen reader', (await form.locator('button[name="move"] .screen-reader-text').first().textContent()).trim().length > 4);
  await page.locator('#dxa-stage-edit').screenshot({ path: out('150-stage-form-title.png') }).catch(() => {});
  await form.screenshot({ path: out('151-stage-form.png') });

  // A name that is taken is refused on its field, and nothing changes.
  await form.locator('input[name="stages[3][name]"]').fill(RENAMED);
  await save();
  const field = form.locator('input[name="stages[3][name]"]');
  check('a name that is taken is refused on its field', (await field.getAttribute('aria-invalid')) === 'true' && (await page.textContent('#' + (await field.getAttribute('aria-describedby')))).includes('כבר יש בתיק שלב בשם הזה'));
  await axe(page, 'stage form with an error');

  // The new stage in progress, from the stage statuses above the form: the
  // board gives it a column of its own, after the office stages.
  await page.goto(details);
  const newId = ((await form.locator('input[value="' + NEW + '"]').getAttribute('name')) || '').replace(/\D+/g, '');
  await page.click('label[for="dxa-stage-' + newId + '-active"]');
  await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('#form-details [type="submit"]')]);
  check('the new stage can be set in progress like any other', (await page.textContent('.notice-success')).includes('פרטי התיק נשמרו') && await page.isChecked('#dxa-stage-' + newId + '-active'), 'id ' + newId);
  await page.goto(BASE + '/portal/manage/board/');
  const columns = (await page.locator('.dxa-board__h .dxa-board__t').allTextContents()).map(c => c.trim());
  check('the stage board has a column for the case\'s own stage, after the office stages', columns.findIndex(c => c.includes(NEW)) >= 7, columns.join(' | '));

  // ---------- Client: the case shows its own stages ----------
  const cctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, storageState: path.join(S, 'client-state.json') });
  const client = await cctx.newPage();
  watch(client);
  await client.goto(BASE + '/portal/');
  const body = await client.textContent('body');
  check('the client sees the renamed stage and the new one', body.includes(RENAMED) && body.includes(NEW));
  check('the building has a floor for each stage', (await client.locator('.dxp-stages .dxp-stage').count()) === 8, String(await client.locator('.dxp-stages .dxp-stage').count()));
  await axe(client, 'client case with eight stages');
  await client.screenshot({ path: out('152-client-own-stages.png'), fullPage: false });

  // ---------- A phone ----------
  const phone = await browser.newContext({ viewport: { width: 320, height: 700 }, storageState: path.join(S, 'staff-state.json') });
  const small = await phone.newPage();
  await small.goto(details);
  const width = await small.evaluate(() => document.documentElement.scrollWidth);
  check('the details tab with the stage form fits a 320px phone', width <= 320, width + 'px');
  await small.locator('#form-stages').screenshot({ path: out('153-stage-form-phone.png') });
  await phone.close();

  // ---------- Back as it was ----------
  await page.goto(details);
  await form.locator('input[name="stages[2][name]"]').fill(before[1]);
  const added = await form.locator('tbody:not(.dxa-budget__new) tr', { has: page.locator('input[value="' + NEW + '"]') }).locator('input[type="checkbox"]');
  await added.check();
  await save();
  const after = await names();
  check('renamed back and the added stage taken out: the seven office stages again', JSON.stringify(after) === JSON.stringify(before), after.join(' | '));
  check('the rows match the names', (await rows().count()) === 7);

  check('no script errors or failed assets', errors.length === 0, errors.join(' | '));
  fs.writeFileSync(out('phase15-results.json'), JSON.stringify(results, null, 2));
  await browser.close();
  process.exit(results.every(r => r.ok) ? 0 : 1);
})().catch(e => { console.error(e); process.exit(2); });
