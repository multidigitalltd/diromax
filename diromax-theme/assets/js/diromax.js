/*!
 * Diromax (דירומקס) — site behaviour. Approved design: "Diromax v4". No dependencies.
 *
 * What lives here (everything else is pure CSS in diromax.css):
 *   1. Motion     – reveal on entering the viewport (.rv → .rv-on), scroll-driven variables on .sc
 *                   (--p, --q, --c), page progress (--dx-page) and the pointer glow on .card (--mx, --my).
 *   2. Cursor     – the custom mouse cursor (.cur). Mouse devices only.
 *   3. Compare    – the draggable "alone / with Diromax" drawing (.cmp).
 *   4. Menu       – the full-screen mobile menu (class dx-menu on <html>).
 *   5. Forms      – swaps a sent form for its "thank you" panel (stand-in submit handler for action="#").
 *
 * The page works without this file: with no JS (or with prefers-reduced-motion) nothing is hidden
 * and the page is simply static. Every animation is gated behind the class "dx-motion" on <html>,
 * which this script adds only when motion is allowed.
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
        el.classList.toggle('cur-oo', !!(t && t.closest('.btn-o, .wa, .dock-wa, .ct-wa')));                     // ink ring on orange / green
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
      box.style.setProperty('--s', v.toFixed(3));           // 0 = "alone" fully shown, 1 = "with Diromax" fully shown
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

  /* ------------------------------------------------------------------ 4. Mobile menu */
  function menuSet(open) {
    var on = open == null ? !root.classList.contains('dx-menu') : !!open;
    root.classList.toggle('dx-menu', on);
    var b = document.querySelector('.mb');
    if (b) {
      b.setAttribute('aria-expanded', on ? 'true' : 'false');
      b.setAttribute('aria-label', on ? 'סגירת התפריט' : 'תפריט');
    }
  }
  function menuStart() {
    var b = document.querySelector('.mb');
    if (b) b.addEventListener('click', function () { menuSet(); });
    window.addEventListener('keydown', function (e) { if (e.key === 'Escape') menuSet(false); });
    // any link inside the menu closes it (matters for same-page anchors and for back/forward cache)
    var nav = document.getElementById('dx-mnav');
    if (nav) nav.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('a')) menuSet(false); });
    window.addEventListener('pageshow', function () { menuSet(false); });
  }

  /* ------------------------------------------------------------------ 5. Forms */
  // On submit the form is replaced by its "thank you" panel ([data-dx-success], its sibling).
  // formDone(form) does the swap. The submit handler below is the design's stand-in and runs ONLY for
  // forms whose action is "#" (the reference pages). On the real site the form has a real action, this
  // handler stays out of the way, and the site's own code calls window.Diromax.formDone(form) after a
  // successful submission (see docs/WORDPRESS.md §7).
  function formDone(f) {
    var done = f && f.parentElement ? f.parentElement.querySelector('[data-dx-success]') : null;
    if (!done) return false;
    f.hidden = true;
    done.hidden = false;
    return true;
  }
  function formsStart() {
    document.addEventListener('submit', function (e) {
      var f = e.target && e.target.closest ? e.target.closest('form[data-dx-form]') : null;
      if (!f || f.getAttribute('action') !== '#') return;
      e.preventDefault();
      formDone(f);
    });
  }

  function start() {
    motionStart();
    cursorStart();
    compareStart();
    menuStart();
    formsStart();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();

  // Public hooks: scan() registers .rv elements added after load; menu(open) opens/closes the mobile menu;
  // formDone(form) swaps a form for its "thank you" panel.
  window.Diromax = { scan: motionScan, menu: menuSet, formDone: formDone };
})();
