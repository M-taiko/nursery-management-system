/* ============================================================================
   Zad UI Pattern - shell behaviour + dependency-free charts  (FROZEN)
   Vanilla, framework-neutral. Mount once on the `.zad` root:
       ZadUI.mount(document.querySelector('.zad'))
   Everything is event delegation on the root, so it survives any framework's
   re-render. Chart helpers live on window.ZadCharts (SVG, no library needed).
   ============================================================================ */
(function (global) {
  'use strict';
  var reduceMotion = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- number formatting (Zad compact numbers) ---------- */
  function trim(x) { return String(parseFloat(x.toFixed(1))); }
  function compact(n) {
    var a = Math.abs(n), s = n < 0 ? '-' : '';
    if (a >= 1e9) return s + trim(a / 1e9) + 'B';
    if (a >= 1e6) return s + trim(a / 1e6) + 'M';
    if (a >= 1e3) return s + trim(a / 1e3) + 'K';
    return s + (a % 1 ? String(parseFloat(a.toFixed(2))) : String(a));
  }
  function money(n, cur) {
    return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + (cur ? ' ' + cur : '');
  }

  /* ---------- SVG helpers ---------- */
  var NS = 'http://www.w3.org/2000/svg';
  function svg(tag, attrs, parent) {
    var el = document.createElementNS(NS, tag);
    for (var k in attrs) el.setAttribute(k, attrs[k]);
    if (parent) parent.appendChild(el);
    return el;
  }
  function el(tag, cls, text, parent) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    if (parent) parent.appendChild(e);
    return e;
  }
  var uid = 0;
  function css(name, fallback) {
    var v = getComputedStyle(document.querySelector('.zad') || document.documentElement).getPropertyValue(name).trim();
    return v || fallback;
  }

  var Charts = {
    compact: compact,

    /* KPI sparkline. viewBox 0 0 100 32, stroke 2, gradient .35 -> 0, 9px dot with card ring. */
    spark: function (host, values, color) {
      host.innerHTML = '';
      var w = 100, h = 32, lo = Math.min.apply(null, values), hi = Math.max.apply(null, values), span = (hi - lo) || 1;
      var top = 9, bottom = h - 2.5;   /* dot sits at the top of the band, the line rests on the card's bottom edge */
      var pts = values.map(function (v, i) { return [i * w / (values.length - 1), bottom - (v - lo) / span * (bottom - top)]; });
      var root = svg('svg', { viewBox: '0 0 100 32', preserveAspectRatio: 'none', 'aria-hidden': 'true' }, host);
      var id = 'z-spark-' + (++uid);
      var defs = svg('defs', {}, root);
      var g = svg('linearGradient', { id: id, x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
      svg('stop', { offset: '0%', 'stop-color': color, 'stop-opacity': .35 }, g);
      svg('stop', { offset: '100%', 'stop-color': color, 'stop-opacity': 0 }, g);
      var d = pts.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(2) + ' ' + p[1].toFixed(2); }).join(' ');
      svg('path', { d: d + ' L100 ' + bottom + ' L0 ' + bottom + ' Z', fill: 'url(#' + id + ')', class: 'z-area-in' }, root);
      var line = svg('path', { d: d, fill: 'none', stroke: color, 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', class: 'z-draw' }, root);
      var len = line.getTotalLength ? line.getTotalLength() : 200;
      line.style.setProperty('--len', Math.ceil(len));
      var last = pts[pts.length - 1];
      var dotWrap = svg('g', { class: 'z-spark-dot' }, root);
      svg('circle', { cx: last[0], cy: last[1], r: 4, fill: color, stroke: 'var(--z-card)', 'stroke-width': 2 }, dotWrap);
      host._zadDot = dotWrap.firstChild;
      return root;
    },

    /* Doughnut. cutout 74%, spacing 3, hover offset 8. items: [{label,value,color}] */
    donut: function (host, items, opts) {
      opts = opts || {};
      host.innerHTML = '';
      var size = 208, c = size / 2, R = c - 8, r = R * .74;
      var total = items.reduce(function (s, i) { return s + i.value; }, 0) || 1;
      var root = svg('svg', { viewBox: '0 0 ' + size + ' ' + size, role: 'img' }, host);
      var gap = 3 * Math.PI / 180, a = -Math.PI / 2;
      var segs = [];
      items.forEach(function (it) {
        var sweep = it.value / total * Math.PI * 2 - gap, a0 = a, a1 = a + sweep; a += sweep + gap;
        var large = sweep > Math.PI ? 1 : 0;
        function p(rad, ang) { return (c + rad * Math.cos(ang)).toFixed(2) + ' ' + (c + rad * Math.sin(ang)).toFixed(2); }
        var d = 'M' + p(R, a0) + ' A' + R + ' ' + R + ' 0 ' + large + ' 1 ' + p(R, a1) + ' L' + p(r, a1) + ' A' + r + ' ' + r + ' 0 ' + large + ' 0 ' + p(r, a0) + ' Z';
        var path = svg('path', { d: d, fill: it.color, class: 'z-bar-in', tabindex: '0', role: 'button' }, root);
        path.style.transformOrigin = c + 'px ' + c + 'px';
        var mid = (a0 + a1) / 2;
        path.addEventListener('mouseenter', function () { path.style.transform = 'translate(' + (8 * Math.cos(mid)).toFixed(2) + 'px,' + (8 * Math.sin(mid)).toFixed(2) + 'px)'; });
        path.addEventListener('mouseleave', function () { path.style.transform = ''; });
        segs.push(path);
      });
      if (opts.center) {
        var box = el('div', 'z-donut-center', null, host);
        box.style.position = 'absolute';
        el('b', null, opts.center.value, box);
        el('span', null, opts.center.label, box);
      }
      return root;
    },

    /* Multi-line chart with gradient fills. series: [{label,color,values,dashed?,fill}] */
    lines: function (host, series, labels, opts) {
      opts = opts || {};
      host.innerHTML = '';
      var W = 800, H = opts.height || 320, pad = { t: 16, r: 16, b: 28, l: 44 };
      var n = series[0].values.length;
      var max = 0;
      series.forEach(function (s) { s.values.forEach(function (v) { if (v > max) max = v; }); });
      max = max || 1; max = Math.ceil(max / 4) * 4;
      var X = function (i) { return pad.l + i * (W - pad.l - pad.r) / (n - 1); };
      var Y = function (v) { return pad.t + (H - pad.t - pad.b) * (1 - v / max); };
      var root = svg('svg', { viewBox: '0 0 ' + W + ' ' + H, class: 'z-svg-chart', role: 'img', preserveAspectRatio: 'none' }, host);
      root.style.height = '100%';
      /* quiet scales: muted ticks 11px, dashed grid, no border */
      for (var t = 0; t <= 4; t++) {
        var y = Y(max * t / 4);
        svg('line', { x1: pad.l, x2: W - pad.r, y1: y, y2: y, stroke: 'var(--z-chart-muted)', 'stroke-opacity': .16, 'stroke-dasharray': '4 4' }, root);
        svg('text', { x: pad.l - 8, y: y + 4, 'text-anchor': 'end', class: 'z-tick' }, root).textContent = compact(max * t / 4);
      }
      labels.forEach(function (lab, i) {
        if (n > 12 && i % 2) return;
        svg('text', { x: X(i), y: H - 8, 'text-anchor': 'middle', class: 'z-tick' }, root).textContent = lab;
      });
      series.forEach(function (s) {
        var id = 'z-line-' + (++uid);
        var defs = svg('defs', {}, root);
        var g = svg('linearGradient', { id: id, x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
        svg('stop', { offset: '0%', 'stop-color': s.color, 'stop-opacity': s.fill }, g);
        svg('stop', { offset: '100%', 'stop-color': s.color, 'stop-opacity': 0 }, g);
        var d = s.values.map(function (v, i) { return (i ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y(v).toFixed(1); }).join(' ');
        if (s.fill) svg('path', { d: d + ' L' + X(n - 1) + ' ' + Y(0) + ' L' + X(0) + ' ' + Y(0) + ' Z', fill: 'url(#' + id + ')', class: s.fill > .3 ? 'z-area-in' : 'z-area-out' }, root);
        var attrs = { d: d, fill: 'none', stroke: s.color, 'stroke-width': s.width || 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', class: 'z-draw' };
        if (s.dashed) attrs['stroke-dasharray'] = '6 5';
        var line = svg('path', attrs, root);
        line.style.setProperty('--len', line.getTotalLength ? Math.ceil(line.getTotalLength()) : 2000);
      });
      return root;
    },

    /* Bars. data: {labels, values, previous?, color, previousColor?}; radius 6, max thickness 22. */
    bars: function (host, data, opts) {
      opts = opts || {};
      host.innerHTML = '';
      var W = 800, H = opts.height || 256, pad = { t: 16, r: 16, b: 28, l: 44 };
      var n = data.values.length, max = 0;
      data.values.concat(data.previous || []).forEach(function (v) { if (v > max) max = v; });
      max = Math.ceil((max || 1) / 4) * 4;
      var root = svg('svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img', preserveAspectRatio: 'none' }, host);
      root.style.height = '100%';
      for (var t = 0; t <= 4; t++) {
        var y = pad.t + (H - pad.t - pad.b) * (1 - t / 4);
        svg('line', { x1: pad.l, x2: W - pad.r, y1: y, y2: y, stroke: 'var(--z-chart-muted)', 'stroke-opacity': .16, 'stroke-dasharray': '4 4' }, root);
        svg('text', { x: pad.l - 8, y: y + 4, 'text-anchor': 'end', class: 'z-tick' }, root).textContent = compact(max * t / 4);
      }
      var slot = (W - pad.l - pad.r) / n, bw = Math.min(22 * 800 / (host.clientWidth || 800), slot * .8), groupW = data.previous ? bw * 2 * .9 : bw;
      data.values.forEach(function (v, i) {
        var x0 = pad.l + i * slot + (slot - groupW) / 2, last = i === n - 1, y = pad.t + (H - pad.t - pad.b) * (1 - v / max), hh = pad.t + (H - pad.t - pad.b) - y;
        if (data.previous) {
          var py = pad.t + (H - pad.t - pad.b) * (1 - data.previous[i] / max);
          svg('rect', { x: x0, y: py, width: bw, height: pad.t + (H - pad.t - pad.b) - py, rx: 6, fill: 'var(--z-chart-muted)', 'fill-opacity': .28, class: 'z-bar-in' }, root).style.setProperty('--i', i);
          x0 += bw * .8;
        }
        var r = svg('rect', { x: x0, y: y, width: bw, height: hh, rx: Math.min(6, bw / 2), fill: data.color || 'var(--z-chart-positive)', 'fill-opacity': last ? 1 : (opts.fade === false ? 1 : 1 - (n - 1 - i) * .45 / Math.max(1, n - 1)), class: 'z-bar-in' }, root);
        r.style.setProperty('--i', i);
        var lab = svg('text', { x: pad.l + i * slot + slot / 2, y: H - 8, 'text-anchor': 'middle', class: 'z-tick' }, root);
        lab.textContent = data.labels[i];
      });
      return root;
    }
  };

  /* ========================================================================
     SHELL BEHAVIOUR
     ======================================================================== */
  function mount(root) {
    if (!root || root._zadMounted) return;
    root._zadMounted = true;
    var doc = document;

    function q(sel, ctx) { return (ctx || root).querySelector(sel); }
    function qa(sel, ctx) { return Array.prototype.slice.call((ctx || root).querySelectorAll(sel)); }
    function on(target, type, fn, opts) { if (target) target.addEventListener(type, fn, opts); }

    /* ---- theme (dark / light) ---- */
    var themeKey = 'zad-theme';
    function setTheme(dark, persist) {
      root.classList.toggle('zad-dark', dark);
      qa('[data-zad-theme-icon]').forEach(function (i) { i.className = 'pi ' + (dark ? 'pi-sun' : 'pi-moon'); });
      qa('[data-zad-toggle="theme"]').forEach(function (b) { b.setAttribute('aria-pressed', String(dark)); });
      try { if (persist !== false) localStorage.setItem(themeKey, dark ? 'dark' : 'light'); } catch (e) {}
      root.dispatchEvent(new CustomEvent('zad:theme', { bubbles: true, detail: { dark: dark } }));
    }
    var stored = null;
    try { stored = localStorage.getItem(themeKey); } catch (e) {}
    if (stored === 'dark' && !root.classList.contains('zad-dark')) setTheme(true, false);
    if (root.classList.contains('zad-dark')) setTheme(true, false); else if (stored !== 'dark') setTheme(false, false);

    /* ---- nav mode: full | slim | slim-plus | overlay ---- */
    var MODES = ['static', 'slim', 'slim-plus', 'overlay'];
    function mode() { var m = root.getAttribute('data-zad-nav'); return MODES.indexOf(m) > -1 ? m : 'static'; }
    function setMode(m, persist) {
      if (m === 'static') root.removeAttribute('data-zad-nav'); else root.setAttribute('data-zad-nav', m);
      qa('.z-logo').forEach(function (l) { l.classList.toggle('z-logo--compact', m === 'slim' || m === 'slim-plus'); });
      var collapsed = m === 'overlay';
      qa('.z-dock-arrow').forEach(function (a) { a.classList.toggle('is-flipped', collapsed); a.setAttribute('aria-pressed', String(collapsed)); });
      qa('.z-dock-option').forEach(function (o) { o.classList.toggle('is-current', (o.getAttribute('data-zad-mode') || 'static') === m); });
      qa('.z-dock-thumb').forEach(function (t) { if (t.getAttribute('data-zad-mode') !== m) t.setAttribute('data-zad-mode', m); });
      if (collapsed) closeSheet(); else closeDrawer();
      hideFlyout(true);
      try { if (persist !== false) localStorage.setItem('zad-nav', m); } catch (e) {}
      root.dispatchEvent(new CustomEvent('zad:navmode', { bubbles: true, detail: { mode: m } }));
    }
    var navStored = null;
    try { navStored = localStorage.getItem('zad-nav'); } catch (e) {}
    try { if (navStored && MODES.indexOf(navStored) > -1 && navStored !== mode()) setMode(navStored, false); else setMode(mode(), false); } catch (e) { setMode('static', false); }

    function dockToggle() {
      var m = mode();
      if (m === 'overlay') { var back = 'static'; try { back = localStorage.getItem('zad-nav-docked') || 'static'; } catch (e) {} if (MODES.indexOf(back) < 0 || back === 'overlay') back = 'static'; setMode(back); }
      else { try { localStorage.setItem('zad-nav-docked', m); } catch (e) {} setMode('overlay'); }
    }

    /* ---- nav theme (primary coloured sidebar) ---- */
    function setNavTheme(primary) {
      root.classList.toggle('zad-nav-primary', primary);
      qa('.z-dock-swatch').forEach(function (s) { s.setAttribute('data-zad-theme', primary ? 'primaryColor' : 'neutral'); s.setAttribute('aria-pressed', String(primary)); });
      try { localStorage.setItem('zad-nav-theme', primary ? 'primaryColor' : 'neutral'); } catch (e) {}
    }
    try { if (localStorage.getItem('zad-nav-theme') === 'neutral') setNavTheme(false); } catch (e) {}

    /* ---- accordion (sections + modules) ---- */
    function setOpen(box, open) {
      box.classList.toggle('is-open', open);
      qa('[aria-expanded]').forEach(function (t) { if (t.nextElementSibling === box) t.setAttribute('aria-expanded', String(open)); });
    }
    function closeNode(node) {
      var box = q('.z-nav-collapsible.is-open', node);
      if (box) setOpen(box, false);
      node.classList.remove('is-open');
    }
    /* Accordion: opening a module or a section closes its open siblings. */
    function keepSolo(node) {
      Array.prototype.forEach.call(node.parentNode.children, function (s) {
        if (s !== node && (s.classList.contains('z-nav-module') || s.classList.contains('z-nav-section'))) closeNode(s);
      });
    }
    function toggleNear(btn) {
      var box = btn.nextElementSibling && btn.nextElementSibling.classList.contains('z-nav-collapsible')
        ? btn.nextElementSibling : (btn.parentNode.nextElementSibling && btn.parentNode.nextElementSibling.classList.contains('z-nav-collapsible') ? btn.parentNode.nextElementSibling : null);
      if (box) { var open = !box.classList.contains('is-open'); setOpen(box, open); if (open) keepSolo(box.parentNode); return true; }
      var mod = btn.closest('.z-nav-module');
      if (mod && btn.closest('.z-nav-header')) { mod.classList.toggle('is-open'); btn.setAttribute('aria-expanded', String(mod.classList.contains('is-open'))); if (mod.classList.contains('is-open')) keepSolo(mod); return true; }
      return false;
    }

    /* ---- active item ---- */
    function activate(link) {
      qa('.z-nav-row.is-active', root).forEach(function (r) { r.classList.remove('is-active'); });
      qa('.z-nav-root-link.is-active, .z-nav-module-link.is-active, .z-nav-module-title.is-active', root).forEach(function (r) { r.classList.remove('is-active'); r.removeAttribute('aria-current'); });
      var row = link.closest('.z-nav-row');
      if (row) row.classList.add('is-active');
      link.classList.add('is-active'); link.setAttribute('aria-current', 'page');
      var mod = link.closest('.z-nav-module');
      if (!mod) return;
      if (!mod.classList.contains('is-open')) { mod.classList.add('is-open'); var h = q('.z-nav-header', mod); if (h) h.setAttribute('aria-expanded', 'true'); }
      keepSolo(mod);
      var sec = link.closest('.z-nav-section');
      if (sec) { var box = q('.z-nav-collapsible', sec); if (box) setOpen(box, true); keepSolo(sec); }
    }

    /* ---- mobile sheet + overlay drawer ---- */
    function closeSheet() { root.removeAttribute('data-zad-sheet'); var s = q('.z-nav-sheet'); if (s) s.classList.remove('is-open'); }
    function openSheet() { root.setAttribute('data-zad-sheet', 'open'); var s = q('.z-nav-sheet'); if (s) s.classList.add('is-open'); }
    function closeDrawer() { root.removeAttribute('data-zad-drawer'); var d = q('.z-nav-drawer'); if (d) d.classList.remove('is-open'); qa('.z-nav-rail-item.is-open', root).forEach(function (i) { i.classList.remove('is-open'); i.setAttribute('aria-expanded', 'false'); }); }
    function openDrawer(item) {
      root.setAttribute('data-zad-drawer', 'open'); var d = q('.z-nav-drawer'); if (d) d.classList.add('is-open');
      qa('.z-nav-rail-item.is-open', root).forEach(function (i) { i.classList.remove('is-open'); });
      if (item) { item.classList.add('is-open'); item.setAttribute('aria-expanded', 'true'); }
    }

    /* ---- popovers ---- */
    function closePopovers(except) {
      qa('.z-popover.is-open', root).forEach(function (p) { if (p !== except) p.classList.remove('is-open'); });
      qa('[data-zad-popover][aria-expanded="true"]', root).forEach(function (b) {
        var t = document.getElementById(b.getAttribute('data-zad-popover'));
        if (t !== except) b.setAttribute('aria-expanded', 'false');
      });
    }
    function togglePopover(btn) {
      var target = document.getElementById(btn.getAttribute('data-zad-popover'));
      if (!target) return;
      var open = !target.classList.contains('is-open');
      closePopovers(open ? target : null);
      target.classList.toggle('is-open', open);
      btn.setAttribute('aria-expanded', String(open));
      if (open && !target.classList.contains('z-popover--bar')) {
        target.style.position = 'fixed'; target.style.margin = '0'; target.style.top = '0px';
        var r = btn.getBoundingClientRect(), w = target.offsetWidth, h = target.offsetHeight;
        var top = r.bottom + h + 8 > innerHeight ? r.top - h - 8 : r.bottom + 8;
        target.style.top = Math.max(4, top) + 'px';
        /* Physical left, right-aligned under the trigger. The old RTL branch
           wrote the trigger's left edge into inset-inline-start, which maps
           to the right offset in RTL — mirroring the popover to the opposite
           side of the screen. clientWidth so the scrollbar doesn't shift it. */
        var vw = document.documentElement.clientWidth;
        target.style.insetInlineStart = '';
        target.style.left = Math.max(4, Math.min(r.right - w, vw - w - 4)) + 'px';
      }
      if (open) { var f = q('input, button, [tabindex]', target); if (f && btn.getAttribute('data-zad-autofocus') !== 'false') setTimeout(function () { f.focus(); }, 30); }
    }

    /* ---- tooltip ---- */
    var tip = null;
    function showTip(target) {
      if (!tip) tip = el('div', 'z-tooltip', null, root);
      tip.textContent = target.getAttribute('data-zad-tooltip');
      tip.classList.add('is-open'); tip.classList.remove('is-below');
      var r = target.getBoundingClientRect(), tw = tip.offsetWidth, th = tip.offsetHeight;
      var top = r.top - th - 8;
      if (top < 4) { top = r.bottom + 8; tip.classList.add('is-below'); }
      tip.style.left = Math.max(4, r.left + r.width / 2 - tw / 2) + 'px';
      tip.style.top = top + 'px';
    }
    function hideTip() { if (tip) tip.classList.remove('is-open'); }

    /* ---- breadcrumb "stuck" state ---- */
    var ws = q('.z-workspace'), crumbs = q('.z-crumbs');
    function syncStuck() {
      if (!ws || !crumbs) return;
      var w = ws.getBoundingClientRect(), c = crumbs.getBoundingClientRect();
      crumbs.classList.toggle('is-stuck', ws.scrollTop > 4 && c.top <= w.top + 1);
    }
    on(ws, 'scroll', syncStuck, { passive: true });

    /* ---- rail flyout: hover intent (open 120ms, close grace 250ms) ---- */
    var flyout = q('.z-nav-flyout'), flyTimer = null, closeTimer = null, flyItem = null, pointer = { x: -1, y: -1 };
    function placeFlyout(item) {
      if (!flyout) return;
      var src = document.getElementById(item.getAttribute('data-zad-flyout') || '');
      var panel = q('.z-nav-panel', flyout);
      flyout.style.setProperty('--z-nav-columns', item.getAttribute('data-zad-cols') || '1');
      /* Copy, never move: the panel is shared by every module, and a module whose
         pages were moved out of it opens empty the next time. */
      if (src && panel) { while (panel.firstChild) panel.removeChild(panel.firstChild); Array.prototype.forEach.call(src.childNodes, function (n) { panel.appendChild(n.cloneNode(true)); }); }
      var head = q('.z-nav-flyout-header', flyout);
      if (head) { var ic = q('.pi', head), lb = q('span', head); if (ic && q('.z-nav-rail-icon', item)) ic.className = q('.z-nav-rail-icon', item).className; if (lb) lb.textContent = (q('.z-nav-rail-label', item) || item).textContent.trim(); }
      flyout.classList.add('is-open');
      flyout.style.top = '0px';
      var r = item.getBoundingClientRect(), fr = flyout.getBoundingClientRect();
      var barH = parseFloat(getComputedStyle(root).getPropertyValue('--z-topbar-h')) || 80;
      var top = Math.max(barH, Math.min(r.top - 8, innerHeight - fr.height - 8));
      flyout.style.top = top + 'px';
      /* Physical left: the flyout sits beside the rail on the content side
         (right of it in LTR, left of it in RTL) and stays on screen. The old
         insetInlineStart write used r.right for both directions, which in RTL
         pushed the flyout past the right edge of the window. */
      var fw = flyout.getBoundingClientRect().width, vw = document.documentElement.clientWidth;
      var beside = root.getAttribute('dir') === 'rtl' ? r.left - fw - 8 : r.right + 8;
      flyout.style.insetInlineStart = '';
      flyout.style.left = Math.max(4, Math.min(beside, vw - fw - 4)) + 'px';
      flyout.style.setProperty('--z-arrow-top', Math.round(r.top + r.height / 2 - top) + 'px');
      flyItem = item;
      qa('.z-nav-rail-item.is-open', root).forEach(function (i) { if (i !== item) i.classList.remove('is-open'); });
      item.classList.add('is-open'); item.setAttribute('aria-expanded', 'true');
    }
    function hideFlyout(force) {
      if (!flyout) return;
      /* The grace timer may fire while the pointer has already reached the
         flyout (the 8px gap raises mouseover on the page behind it): keep it
         open as long as the pointer is over the flyout or the open rail item. */
      if (!force && flyout.classList.contains('is-open')) {
        var under = document.elementFromPoint(pointer.x, pointer.y);
        if (under && (under.closest('.z-nav-flyout') || (flyItem && under.closest('.z-nav-rail-item') === flyItem))) return;
      }
      flyout.classList.remove('is-open');
      if (flyItem) { flyItem.classList.remove('is-open'); flyItem.setAttribute('aria-expanded', 'false'); flyItem = null; }
    }
    function flyoutActive() { return mode() === 'slim' || mode() === 'slim-plus'; }
    on(root, 'mousemove', function (e) { pointer.x = e.clientX; pointer.y = e.clientY; }, { passive: true });
    on(root, 'mouseover', function (e) {
      var item = e.target.closest('.z-nav-rail-item[data-zad-flyout]');
      if (!item || !flyoutActive()) {
        if (e.target.closest('.z-nav-flyout')) clearTimeout(closeTimer);
        else if (flyout && flyout.classList.contains('is-open')) { clearTimeout(flyTimer); clearTimeout(closeTimer); closeTimer = setTimeout(hideFlyout, 250); }
        return;
      }
      clearTimeout(closeTimer); clearTimeout(flyTimer);
      if (item === flyItem) return;
      flyTimer = setTimeout(function () { placeFlyout(item); }, 120);
    });

    /* ---- overlay edge strip: resting on it opens the drawer (hover intent,
       like the rail flyout). The strip is styled but was never wired. ---- */
    var edgeOpen = null, edgeClose = null;
    on(root, 'mouseover', function (e) {
      if (mode() !== 'overlay') { clearTimeout(edgeOpen); clearTimeout(edgeClose); return; }
      clearTimeout(edgeClose);
      if (e.target.closest('.z-nav-edge')) {
        clearTimeout(edgeOpen);
        edgeOpen = setTimeout(function () { openDrawer(null); }, 150);
        return;
      }
      if (!e.target.closest('.z-nav-drawer')) {
        clearTimeout(edgeOpen);
        edgeClose = setTimeout(closeDrawer, 400);
      }
    });

    /* ---- delegated events ---- */
    on(root, 'click', function (e) {
      var t;
      if ((t = e.target.closest('.z-nav-heading-toggle'))) { e.preventDefault(); toggleNear(t); return; }
      if ((t = e.target.closest('.z-nav-module > .z-nav-header'))) { if (!e.target.closest('a')) { e.preventDefault(); toggleNear(t); } return; }
      if ((t = e.target.closest('.z-nav-star'))) { e.preventDefault(); e.stopPropagation(); t.classList.toggle('is-on'); t.setAttribute('aria-pressed', String(t.classList.contains('is-on'))); return; }
      /* Rail items: a module (has a flyout panel) opens its panel; a root link is a plain anchor and must navigate. */
      if ((t = e.target.closest('.z-nav-rail-item[data-zad-flyout]')) && flyoutActive()) { e.preventDefault(); placeFlyout(t); return; }
      if ((t = e.target.closest('.z-nav-rail-item'))) { if (mode() === 'overlay' && t.hasAttribute('data-zad-flyout')) { e.preventDefault(); openDrawer(t); } qa('.z-nav-rail-item.is-selected', root).forEach(function (i) { i.classList.remove('is-selected'); }); t.classList.add('is-selected'); return; }
      if ((t = e.target.closest('.z-nav-link, .z-nav-root-link, .z-nav-module-link'))) {
        if ((t.getAttribute('href') || '#') === '#') e.preventDefault();
        activate(t); closeSheet(); closeDrawer(); closePopovers();
        root.dispatchEvent(new CustomEvent('zad:navigate', { bubbles: true, detail: { href: t.getAttribute('href'), label: (q('.z-nav-label', t) || t).textContent.trim() } }));
        return;
      }
      if ((t = e.target.closest('.z-menu-button'))) { e.preventDefault(); root.hasAttribute('data-zad-sheet') ? closeSheet() : openSheet(); return; }
      if ((t = e.target.closest('.z-sheet-mask'))) { closeSheet(); return; }
      if ((t = e.target.closest('[data-zad-sheet-close]'))) { closeSheet(); return; }
      if ((t = e.target.closest('.z-overlay-mask'))) { closeDrawer(); return; }
      if ((t = e.target.closest('[data-zad-drawer-close]'))) { closeDrawer(); return; }
      /* Dock arrow: docked <-> overlay. The docked mode is remembered. */
      if ((t = e.target.closest('.z-dock-arrow, [data-zad-dock-toggle]'))) { e.preventDefault(); dockToggle(); return; }
      if ((t = e.target.closest('[data-zad-nav-cycle]'))) { e.preventDefault(); var i = MODES.indexOf(mode()); setMode(MODES[(i + 1) % MODES.length]); return; }
      if ((t = e.target.closest('.z-dock-option'))) { e.preventDefault(); setMode(t.getAttribute('data-zad-mode') || 'full'); closePopovers(); return; }
      if ((t = e.target.closest('.z-dock-swatch'))) { e.preventDefault(); setNavTheme(!root.classList.contains('zad-nav-primary')); return; }
      if ((t = e.target.closest('[data-zad-toggle="theme"]'))) { e.preventDefault(); setTheme(!root.classList.contains('zad-dark')); return; }
      if ((t = e.target.closest('[data-zad-toggle="fullscreen"]'))) { e.preventDefault(); document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen && document.documentElement.requestFullscreen(); return; }
      if ((t = e.target.closest('[data-zad-popover]'))) { e.preventDefault(); e.stopPropagation(); togglePopover(t); return; }
      if ((t = e.target.closest('[data-zad-popover-close]'))) { e.preventDefault(); closePopovers(); return; }
      if ((t = e.target.closest('[data-zad-tab-close]'))) { e.preventDefault(); var li = t.closest('li'); if (li) li.parentNode.removeChild(li); return; }
      if ((t = e.target.closest('.z-search'))) { e.preventDefault(); var sb = q('[data-zad-popover="search"]'); if (sb) togglePopover(sb); else if (t.tagName !== 'INPUT') { var inp = q('input', t); if (inp) inp.focus(); } return; }
      if ((t = e.target.closest('[data-zad-tab]'))) { e.preventDefault(); qa('.z-tab', root).forEach(function (x) { x.classList.remove('is-active'); x.removeAttribute('aria-selected'); }); t.classList.add('is-active'); t.setAttribute('aria-selected', 'true');
        qa('.z-panel', root).forEach(function (p) { p.hidden = p.id !== t.getAttribute('data-zad-tab'); }); return; }
      if ((t = e.target.closest('[data-zad-seg]'))) { var grp = t.closest('.z-seg'); qa('.z-seg-item', grp).forEach(function (x) { x.classList.remove('is-checked'); x.setAttribute('aria-pressed', 'false'); }); t.classList.add('is-checked'); t.setAttribute('aria-pressed', 'true');
        grp.dispatchEvent(new CustomEvent('zad:segment', { bubbles: true, detail: { value: t.getAttribute('data-zad-seg') } })); return; }
      if (!e.target.closest('.z-popover')) closePopovers();
    });

    on(root, 'keydown', function (e) {
      if (e.key === 'Escape') { closePopovers(); closeSheet(); closeDrawer(); hideTip(); }
    });
    on(document, 'click', function (e) { if (!root.contains(e.target)) { closePopovers(); hideTip(); } });
    on(root, 'mouseover', function (e) { var t = e.target.closest('[data-zad-tooltip]'); if (t) showTip(t); });
    on(root, 'mouseout', function (e) { if (e.target.closest('[data-zad-tooltip]')) hideTip(); });
    on(root, 'focusin', function (e) { var t = e.target.closest('[data-zad-tooltip]'); if (t) showTip(t); });
    on(root, 'focusout', hideTip);

    on(document, 'keydown', function (e) {
      var typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement && document.activeElement.tagName) || (document.activeElement && document.activeElement.isContentEditable);
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); var sb = q('[data-zad-popover="search"]'); if (sb) { togglePopover(sb); var i = q('input', document.getElementById('search')); if (i) i.focus(); } else { var s = q('.z-search input') || q('.z-search'); if (s) s.focus(); } }
      else if (e.key === '/' && !typing) { var s2 = q('.z-search input') || q('.z-search'); if (s2) { e.preventDefault(); s2.focus(); } }
    });

    on(window, 'resize', closeSheet);

    /* ---- count-up ---- */
    function countUp(node) {
      var target = parseFloat(node.getAttribute('data-zad-count')), cur = node.getAttribute('data-zad-currency'), fmt = node.getAttribute('data-zad-format') || 'compact';
      var render = function (v) { node.textContent = fmt === 'money' ? money(v, cur) : fmt === 'int' ? Math.round(v).toLocaleString('en-US') : compact(v); };
      if (reduceMotion || !('animate' in node)) { render(target); return; }
      node.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 400, fill: 'both' });
      var t0 = performance.now(), dur = 900;
      (function step(t) { var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3); render(target * e); if (p < 1) requestAnimationFrame(step); })(t0);
    }
    qa('[data-zad-count]').forEach(countUp);

    /* ---- auto-render charts declared in markup ----
       <div class="z-kpi-spark" data-zad-spark="1,2,3" data-zad-color="#00d492"></div>
       <div data-zad-donut='[{"label":"A","value":5,"color":"#00a6f4"}]' data-zad-center="7.3K" data-zad-center-label="Total"></div>
       <div class="z-chart" data-zad-lines='<series json>' data-zad-labels='["Jan",…]' data-zad-height="320"></div>
       <div class="z-chart" data-zad-bars='<data json>'></div> */
    qa('[data-zad-spark]').forEach(function (h) { Charts.spark(h, h.getAttribute('data-zad-spark').split(',').map(Number), h.getAttribute('data-zad-color') || css('--z-primary', '#0ea5e9')); });
    qa('[data-zad-donut]').forEach(function (h) { Charts.donut(h, JSON.parse(h.getAttribute('data-zad-donut')), { center: { value: h.getAttribute('data-zad-center'), label: h.getAttribute('data-zad-center-label') } }); });
    qa('[data-zad-lines]').forEach(function (h) { Charts.lines(h, JSON.parse(h.getAttribute('data-zad-lines')), JSON.parse(h.getAttribute('data-zad-labels') || '[]'), { height: +h.getAttribute('data-zad-height') || 320 }); });
    qa('[data-zad-bars]').forEach(function (h) { Charts.bars(h, JSON.parse(h.getAttribute('data-zad-bars')), { height: +h.getAttribute('data-zad-height') || 256 }); });

    /* ---- public API ---- */
    root.ZadUI = {
      setTheme: setTheme, setMode: setMode, setNavTheme: setNavTheme,
      activate: activate, closePopovers: closePopovers,
      popover: function (id, open) { var p = document.getElementById(id), b = q('[data-zad-popover="' + id + '"]'); if (p) { closePopovers(open ? p : null); p.classList.toggle('is-open', open !== false); if (b) b.setAttribute('aria-expanded', String(open !== false)); } },
      toast: function (msg, opts) {
        opts = opts || {};
        var host = q('.z-toasts') || el('div', 'z-toasts', null, root);
        var t = el('div', 'z-toast z-toast-' + (opts.severity || 'info'));
        el('i', 'pi ' + ({ info: 'pi-info-circle', success: 'pi-check-circle', warn: 'pi-exclamation-triangle', danger: 'pi-times-circle' }[opts.severity || 'info'] || 'pi-info-circle'), null, t);
        var body = el('div', 'z-toast-body', null, t); if (opts.summary) el('b', null, opts.summary, body); el('span', null, msg, body);
        var x = el('button', 'z-toast-close pi pi-times', null, t); x.type = 'button'; x.setAttribute('aria-label', 'Dismiss');
        on(x, 'click', function () { t.remove(); });
        host.appendChild(t);
        setTimeout(function () { t.remove(); }, opts.life || 4000);
      },
      charts: Charts
    };
    syncStuck();
    return root.ZadUI;
  }

  global.ZadCharts = Charts;
  global.ZadUI = { mount: mount, compact: compact, money: money, version: '1.0.0' };
  if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { mount(document.querySelector('.zad')); });
    else mount(document.querySelector('.zad'));
  }
})(typeof window !== 'undefined' ? window : this);
