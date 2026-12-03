// Accessibility check of every student and admin page (WCAG 2.2 AA basics), against a local dev site.
// Usage: start the site (tools/dev.sh), then
//   SAVION_BASE=http://127.0.0.1:8080 SAVION_ADMIN_PASSWORD=<your local password> node tools/a11y-check.js
// Needs Playwright with Chromium (present in cloud sessions). Edit the page lists below to match your local data.
// Checks: alt text, names for links/buttons, labels for fields, 24px targets, one h1 and no skipped heading
// levels, main landmark, lang/dir, no tilt with reduced motion, no sideways scroll at 200% text, and a visible
// focus ring on everything Tab reaches (on the element or a box around it).
const { chromium } = require('playwright');
const B = process.env.SAVION_BASE || 'http://127.0.0.1:8080';
const PASSWORD = process.env.SAVION_ADMIN_PASSWORD || '';
const student = ['/', '/topic/1', '/topic/3', '/grade/2', '/search?q=%D7%AA%D7%90', '/summary/5', '/nope'];
const admin = ['/admin', '/admin/structure', '/admin/bin', '/admin/topic', '/admin/deck', '/admin/game', '/admin/link', '/admin/summary', '/admin/guide', '/admin/password', '/admin/backup', '/admin/check'];

function audit() {
  const out = [];
  const visible = (el) => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none'; };
  const name = (el) => (el.getAttribute('aria-label') || (el.getAttribute('aria-labelledby') && document.getElementById(el.getAttribute('aria-labelledby'))?.textContent) || el.textContent || el.getAttribute('title') || el.querySelector('img')?.alt || '').trim();
  document.querySelectorAll('img').forEach((i) => { if (!i.hasAttribute('alt')) out.push('img without alt: ' + i.src.slice(-40)); });
  document.querySelectorAll('a[href], button').forEach((el) => { if (visible(el) && !name(el)) out.push('unnamed ' + el.tagName + ' ' + el.outerHTML.slice(0, 80)); });
  document.querySelectorAll('input, select, textarea').forEach((el) => {
    if (el.type === 'hidden' || el.closest('[hidden]')) return;
    const labelled = el.labels?.length || el.getAttribute('aria-label') || el.getAttribute('aria-labelledby');
    if (!labelled) out.push('unlabelled ' + el.tagName + ' ' + (el.name || el.id));
  });
  // Target size (WCAG 2.5.8 AA: 24x24, inline links in text are exempt)
  document.querySelectorAll('a[href], button, input:not([type=hidden]), select, summary, label:has(input[type=radio])').forEach((el) => {
    if (!visible(el)) return;
    const inText = el.tagName === 'A' && el.closest('p, li, .crumbs, small') && !el.classList.contains('btn') && !el.closest('.jump, .modules, .resources, .item-list, .quick, .admin-nav, .topics, .tiles');
    if (inText) return;
    if (el.type === 'radio' || el.classList.contains('file-input') || el.classList.contains('default-submit')) return;
    const r = el.getBoundingClientRect();
    if (r.width < 24 || r.height < 24) out.push(`small target ${Math.round(r.width)}x${Math.round(r.height)}: ${el.tagName} ${(name(el) || el.className).slice(0, 40)}`);
  });
  // Headings: one h1, no skipped levels
  const hs = [...document.querySelectorAll('h1,h2,h3,h4')].filter(visible).map((h) => +h.tagName[1]);
  if (hs.filter((l) => l === 1).length !== 1) out.push('h1 count ' + hs.filter((l) => l === 1).length);
  hs.forEach((l, i) => { if (i && l > hs[i - 1] + 1) out.push(`heading jumps h${hs[i - 1]} -> h${l}`); });
  if (!document.querySelector('main')) out.push('no main landmark');
  if (document.documentElement.lang !== 'he' || document.documentElement.dir !== 'rtl') out.push('lang/dir');
  return out;
}

(async () => {
  const browser = await chromium.launch();
  const report = {};
  for (const [w, tag] of [[1280, 'desktop'], [390, 'phone']]) {
    const ctx = await browser.newContext({ viewport: { width: w, height: 900 }, reducedMotion: 'reduce' });
    const p = await ctx.newPage();
    const run = async (path) => {
      await p.goto(B + path, { waitUntil: 'networkidle' });
      const issues = await p.evaluate(audit);
      // Reduced motion: nothing tilted
      const tilted = await p.evaluate(() => [...document.querySelectorAll('.sticker, .photo, .mark, .tape-label, .stamp, .brand img')].filter((e) => { const t = getComputedStyle(e).transform; return t && t !== 'none' && !/^matrix\(1, 0, 0, 1,/.test(t); }).length);
      if (tilted) issues.push(`reduced motion: ${tilted} elements still rotated`);
      // 200% text: no horizontal scroll
      await p.evaluate(() => { document.documentElement.style.fontSize = '200%'; });
      if (await p.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1)) issues.push('horizontal scroll at 200% text');
      await p.evaluate(() => { document.documentElement.style.fontSize = ''; });
      // Keyboard: tab through, every focused element shows an outline
      await p.evaluate(() => document.activeElement?.blur());
      const noRing = new Set();
      for (let i = 0; i < 40; i++) {
        await p.keyboard.press('Tab');
        if (await p.evaluate(() => document.activeElement && document.activeElement.tagName === 'IFRAME')) { await p.waitForTimeout(150); }
        const f = await p.evaluate(() => { const e = document.activeElement; if (!e || e === document.body) return null; const s = getComputedStyle(e); const ring = s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) >= 2; let up = e.parentElement, box = false; for (let i = 0; up && i < 3; i++, up = up.parentElement) { const u = getComputedStyle(up); if (u.outlineStyle !== 'none' && parseFloat(u.outlineWidth) >= 2) { box = true; break; } } const sib = box || (e.nextElementSibling && getComputedStyle(e.nextElementSibling).outlineStyle !== 'none'); return ring || sib ? 'ok' : (e.tagName + ' ' + (e.textContent || e.name || '').trim().slice(0, 30)); });
        if (f === null) break;
        if (f !== 'ok') noRing.add(f);
      }
      noRing.forEach((n) => issues.push('focus without visible ring: ' + n));
      if (issues.length) report[`${tag} ${path}`] = [...new Set(issues)];
    };
    for (const path of student) await run(path);
    await p.goto(B + '/admin/login'); if (!PASSWORD) { console.log('SAVION_ADMIN_PASSWORD not set: admin pages skipped'); continue; }
    await p.fill('input[name=password]', PASSWORD); await p.click('button[type=submit]');
    for (const path of admin) await run(path);
  }
  console.log(Object.keys(report).length ? JSON.stringify(report, null, 1) : 'no issues');
  await browser.close();
})();
