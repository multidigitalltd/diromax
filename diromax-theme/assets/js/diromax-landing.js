/*!
 * Diromax (דירומקס) — campaign landing page behaviour. Approved design: "Diromax Landing v2". No dependencies.
 * Self-contained: load it INSTEAD of the site's diromax.js on the landing page, not together with it.
 *
 * What lives here (everything else is pure CSS in diromax-landing.css):
 *   1. Motion     – reveal on entering the viewport (.rv → .rv-on), scroll-driven variables on .sc
 *                   (--p, --q, --c), page progress (--dx-page) and the pointer glow on .card (--mx, --my).
 *   2. Cursor     – the custom mouse cursor (.cur). Mouse devices only.
 *   3. Compare    – the draggable "sold without checking / checked before selling" drawing (.cmp).
 *   4. Check form – the sheet that opens over the page (class lp-open on <html>) with the three-step form:
 *                   steps, validation, the address bar that feeds it, closing, and the "sent" state.
 *
 * The page works without this file: with no JS (or with prefers-reduced-motion) nothing is hidden and the
 * page is simply static. Every animation is gated behind the class "dx-motion" on <html>, which this script
 * adds only when motion is allowed.
 *
 * Ported 1:1 from the design's logic. Keep the numbers (thresholds, spans, delays) as they are.
 */
(function () {
  'use strict';
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  var root = document.documentElement;

  /* ------------------------------------------------------------------ 1. Motion */
  var motion = null;

  function motionFrame() {
    if (!motion) return;
    var vh = window.innerHeight || 1;
    var room = root.scrollHeight - vh;
    var scrollable = room > 60;
    var y = window.scrollY || root.scrollTop || 0;
    root.style.setProperty('--dx-page', scrollable ? Math.min(1, Math.max(0, y / room)).toFixed(4) : '0');
    document.querySelectorAll('.sc').forEach(function (el) {
      var p = 1, q = 0.5, c = 1;
      if (scrollable) {
        var r = el.getBoundingClientRect();
        var span = el.classList.contains('sc-end') ? Math.min(vh * 0.65, r.height * 0.8) : vh * 0.65;
        p = Math.min(1, Math.max(0, (vh - r.top) / Math.max(1, span)));          // 0→1 while the element enters
        q = Math.min(1, Math.max(0, (vh - r.top) / (vh + r.height)));            // 0→1 across its whole pass
        c = Math.min(1, Math.max(0, (vh * 0.6 - r.top) / Math.max(1, r.height))); // 0→1 while it is read through
      }
      el.style.setProperty('--p', p.toFixed(3));
      el.style.setProperty('--q', q.toFixed(3));
      el.style.setProperty('--c', c.toFixed(3));
    });
    // at the very end of the page (or on a page too short to scroll) reveal whatever is left
    if (!scrollable || y + vh >= root.scrollHeight - 8) {
      document.querySelectorAll('.rv:not(.rv-on)').forEach(function (el) { el.classList.add('rv-seen', 'rv-on'); });
    }
  }

  function motionScan() {
    if (!motion || !motion.io) return;
    document.querySelectorAll('.rv:not(.rv-seen)').forEach(function (el) {
      el.classList.add('rv-seen');
      motion.io.observe(el);
    });
    motion.tick();
  }

  function motionStop() {
    var m = motion;
    root.classList.remove('dx-motion');
    if (!m) return;
    if (m.tick) {
      window.removeEventListener('scroll', m.tick);
      window.removeEventListener('resize', m.tick);
      window.removeEventListener('load', m.tick);
    }
    if (m.pointer) document.removeEventListener('pointermove', m.pointer);
    if (m.raf) window.cancelAnimationFrame(m.raf);
    if (m.guard) window.clearTimeout(m.guard);
    if (m.io) m.io.disconnect();
    motion = null;
  }

  function motionStart() {
    if (motion) return;
    try {
      var mq = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
      if ((mq && mq.matches) || !('IntersectionObserver' in window)) return;
      var m = { raf: 0, io: null, tick: null, pointer: null, guard: 0 };
      motion = m;
      m.io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (!en.isIntersecting) return;
          en.target.classList.add('rv-on');
          m.io.unobserve(en.target);
        });
      }, { rootMargin: '0px 0px -6% 0px', threshold: 0 });
      m.tick = function () {
        if (m.raf) return;
        m.raf = window.requestAnimationFrame(function () { m.raf = 0; motionFrame(); });
      };
      m.pointer = function (e) {
        var t = e.target && e.target.closest ? e.target.closest('.card') : null;
        if (!t) return;
        var r = t.getBoundingClientRect();
        t.style.setProperty('--mx', Math.round(e.clientX - r.left) + 'px');
        t.style.setProperty('--my', Math.round(e.clientY - r.top) + 'px');
      };
      window.addEventListener('scroll', m.tick, { passive: true });
      window.addEventListener('resize', m.tick);
      window.addEventListener('load', m.tick);
      document.addEventListener('pointermove', m.pointer, { passive: true });
      root.classList.add('dx-motion');
      motionScan();
      // safety net: if nothing was revealed after a few seconds, switch motion off so everything shows
      m.guard = window.setTimeout(function () {
        if (!document.querySelector('.rv-on')) motionStop();
      }, 2500);
    } catch (err) {
      motionStop();
    }
  }

  /* ------------------------------------------------------------------ 2. Cursor */
  function cursorStart() {
    try {
      if (!window.matchMedia || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
      var el = document.querySelector('.cur');
      if (!el) return;
      window.addEventListener('pointermove', function (e) {
        if (e.pointerType && e.pointerType !== 'mouse') return;
        root.classList.add('dx-cur');                       // the native cursor is hidden only after the first mouse move
        el.style.setProperty('--x', e.clientX + 'px');
        el.style.setProperty('--y', e.clientY + 'px');
        var t = e.target && e.target.closest ? e.target : null;
        var field = t ? t.closest('input, textarea, select') : null;
        el.classList.toggle('cur-off', !!field);                                                              // form fields keep the native cursor
        el.classList.toggle('cur-hot', !!(t && !field && t.closest('a, button, summary, label, .card')));       // ring instead of cross
        el.classList.toggle('cur-dk', !!(t && t.closest('.dk, .hero-frame, .band, .pshot, .shot')));            // white on dark surfaces
        el.classList.toggle('cur-oo', !!(t && t.closest('.btn-o, .wa, .dock-wa, .ct-wa, .l2-worth')));          // ink ring on orange / green
      }, { passive: true });
      window.addEventListener('pointerdown', function () { el.classList.add('cur-down'); }, { passive: true });
      window.addEventListener('pointerup', function () { el.classList.remove('cur-down'); }, { passive: true });
      root.addEventListener('pointerleave', function () { root.classList.remove('dx-cur'); });
    } catch (err) {
      root.classList.remove('dx-cur');
    }
  }

  /* ------------------------------------------------------------------ 3. Compare slider */
  function compareStart() {
    var active = null;
    function set(vis, s) {
      var box = vis.closest('.cmp');
      if (!box) return;
      var v = Math.min(1, Math.max(0, s));
      box.style.setProperty('--s', v.toFixed(3));           // 0 = "sold without checking" fully shown, 1 = "checked first" fully shown
      var h = vis.querySelector('.cmp-h');
      if (h) h.setAttribute('aria-valuenow', String(Math.round(v * 100)));
    }
    function at(vis, x) {
      var r = vis.getBoundingClientRect();
      set(vis, (r.right - x) / Math.max(1, r.width));       // RTL: measured from the right edge
    }
    window.addEventListener('pointerdown', function (e) {
      var vis = e.target && e.target.closest ? e.target.closest('.cmp-vis') : null;
      if (!vis) return;
      active = vis;
      at(vis, e.clientX);
    });
    window.addEventListener('pointermove', function (e) { if (active) at(active, e.clientX); }, { passive: true });
    window.addEventListener('pointerup', function () { active = null; });
    window.addEventListener('pointercancel', function () { active = null; });
    window.addEventListener('keydown', function (e) {
      var h = e.target && e.target.closest ? e.target.closest('.cmp-h') : null;
      if (!h || (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight')) return;
      var vis = h.closest('.cmp-vis');
      var box = vis ? vis.closest('.cmp') : null;
      if (!box) return;
      var cur = parseFloat(getComputedStyle(box).getPropertyValue('--s')) || 0.5;
      set(vis, cur + (e.key === 'ArrowLeft' ? 0.08 : -0.08));
      e.preventDefault();
    });
  }

  /* ------------------------------------------------------------------ 4. The check form (sheet + three steps)
     State lives in the markup, the CSS shows by it:
       <html class="lp-open">             the sheet is open
       .l2-panel[data-step="1|2|3"]       current step (side drawing + captions)
       .lp-form[data-step="1|2|3"]        current step (which fieldset and which buttons show)
       .l2-panel[data-done]               sent: the form is replaced by the "thank you" panel
     Markup hooks: [data-lp-open] opens, [data-lp-close] closes, [data-lp-next] / [data-lp-back] move a step,
     form[data-lp-start] is the short address bar (hero and closing section), form[data-lp-form] is the form itself. */
  function lpPanel() { return document.querySelector('.l2-panel'); }
  function lpForm() { return document.querySelector('.lp-form'); }
  function lpCur() { var f = lpForm(); return f ? (parseInt(f.getAttribute('data-step'), 10) || 1) : 1; }
  function lpValidIn(box) {
    if (!box) return true;
    var els = box.querySelectorAll('input, select, textarea');
    for (var i = 0; i < els.length; i++) {
      if (!els[i].checkValidity()) { els[i].reportValidity(); return false; }   // the browser's own message, on the first bad field
    }
    return true;
  }
  function lpValid(n) { var f = lpForm(); return lpValidIn(f ? f.querySelector('.fs[data-s="' + n + '"]') : null); }
  function lpFocus() {
    var f = lpForm();
    var fs = f ? f.querySelector('.fs[data-s="' + lpCur() + '"]') : null;
    var first = fs ? fs.querySelector('input:not([type=radio]):not([type=checkbox]), select, textarea') : null;
    if (first) { try { first.focus({ preventScroll: true }); } catch (e) {} }
  }
  function lpStep(n) {
    var f = lpForm(), p = lpPanel();
    if (!f || !p) return;
    f.setAttribute('data-step', String(n));
    p.setAttribute('data-step', String(n));
    var main = p.querySelector('.l2-main');
    if (main) main.scrollTop = 0;
    lpFocus();
  }
  function lpNext() { var n = lpCur(); if (n < 3 && lpValid(n)) lpStep(n + 1); }
  function lpBack() { var n = lpCur(); if (n > 1) lpStep(n - 1); }
  function lpDone() { var p = lpPanel(); if (p) p.setAttribute('data-done', '1'); }
  function lpOpen() {
    root.classList.add('lp-open');
    window.setTimeout(lpFocus, 80);
  }
  function lpClose() { root.classList.remove('lp-open'); }
  // The address bar (hero and closing section): the address moves into the form, which opens already on step 2.
  function lpStartFrom(bar) {
    var f = lpForm();
    if (!bar || !f || !lpValidIn(bar)) return;
    ['city', 'street'].forEach(function (name) {
      var from = bar.querySelector('input[name="' + name + '"]');
      var to = f.querySelector('input[name="' + name + '"]');
      if (from && to) to.value = from.value;
    });
    var p = lpPanel();
    if (p && !p.hasAttribute('data-done') && lpCur() < 2) lpStep(2);
    lpOpen();
  }
  // Sending. Enter inside steps 1–2 moves on instead of sending. On step 3, once the fields are valid:
  //   • window.DiromaxLanding.send is a function  → it gets the form and must return a Promise; when it resolves the
  //     "thank you" panel is shown, when it rejects the form stays as it is (the site's code shows the error);
  //   • otherwise, action="#" (the reference page)  → the design's stand-in: nothing is sent, the "thank you" panel shows;
  //   • otherwise                                   → the browser submits the form normally.
  var sending = false;
  function lpSubmit(e, f) {
    if (lpCur() < 3) { e.preventDefault(); lpNext(); return; }
    if (!lpValid(3)) { e.preventDefault(); return; }
    var api = window.DiromaxLanding;
    if (api && typeof api.send === 'function') {
      e.preventDefault();
      if (sending) return;
      sending = true;
      f.setAttribute('aria-busy', 'true');
      Promise.resolve().then(function () { return api.send(f); }).then(function () {
        sending = false; f.removeAttribute('aria-busy'); lpDone();
      }, function () {
        sending = false; f.removeAttribute('aria-busy');
      });
      return;
    }
    if (f.getAttribute('action') === '#') { e.preventDefault(); lpDone(); }
  }
  function lpStart() {
    document.addEventListener('click', function (e) {
      var t = e.target && e.target.closest ? e.target : null;
      if (!t) return;
      if (t.closest('[data-lp-open]')) lpOpen();
      else if (t.closest('[data-lp-close]')) lpClose();
      else if (t.closest('[data-lp-next]')) lpNext();
      else if (t.closest('[data-lp-back]')) lpBack();
    });
    document.addEventListener('submit', function (e) {
      var t = e.target && e.target.closest ? e.target : null;
      if (!t) return;
      var bar = t.closest('form[data-lp-start]');
      if (bar) { e.preventDefault(); lpStartFrom(bar); return; }
      var f = t.closest('form[data-lp-form]');
      if (f) lpSubmit(e, f);
    });
    window.addEventListener('keydown', function (e) { if (e.key === 'Escape') lpClose(); });
  }

  function start() {
    motionStart();
    cursorStart();
    compareStart();
    lpStart();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();

  // Public hooks. scan() registers .rv elements added after load. open()/close() the sheet, step(n) jumps to a step,
  // done() shows the "thank you" panel. Set DiromaxLanding.send = function (form) { return fetch(...) } to send the
  // lead yourself (see docs/FORM.md); anything already set on window.DiromaxLanding before this file runs is kept.
  var api = window.DiromaxLanding || {};
  api.scan = motionScan; api.open = lpOpen; api.close = lpClose; api.step = lpStep; api.done = lpDone;
  window.DiromaxLanding = api;
})();
