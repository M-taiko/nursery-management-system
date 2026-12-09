/* ============================================================================
   Zad UI Pattern - reference renderer  (OPTIONAL helper)
   Builds the navigation markup from a plain JSON model. This is the single
   source of truth for the nav markup: plain-HTML / server-rendered apps can use
   it as-is; component frameworks port the exact same structure (see shell.md).

   Model:
   {
     quick: { label: 'Quick access', items: [{ label, icon, href }] },
     roots: [{ label: 'Home', icon: 'pi-home', href: '/', active: false }],
     modules: [{
       label: 'Accounting', icon: 'pi-book', open: true,
       loose: [{ label: 'Dashboard', icon: 'pi-chart-pie', href: '/accounting', active: true }],
       sections: [{ label: 'Transactions', open: true, count: 4, items: [{ label, icon, href, fav }] }]
     }]
   }
   ============================================================================ */
(function (global) {
  'use strict';

  function h(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    return e;
  }
  function icon(name, cls) { var i = h('i', 'pi pi-' + String(name).replace(/^pi-/, '') + (cls ? ' ' + cls : '')); i.setAttribute('aria-hidden', 'true'); return i; }

  function row(item) {
    var row = h('div', 'z-nav-row' + (item.active ? ' is-active' : ''));
    var a = h('a', 'z-nav-link');
    a.href = item.href || '#';
    if (item.active) a.setAttribute('aria-current', 'page');
    a.appendChild(icon(item.icon || 'pi-bookmark', 'z-nav-icon'));
    a.appendChild(h('span', 'z-nav-label', item.label));
    row.appendChild(a);
    if (item.fav != null || item.fav !== false) {
      var star = h('button', 'z-nav-star' + (item.fav ? ' is-on' : ' is-quiet'));
      star.type = 'button';
      star.setAttribute('aria-label', 'Favourite ' + item.label);
      star.setAttribute('aria-pressed', String(!!item.fav));
      star.appendChild(icon(item.fav ? 'pi-star-fill' : 'pi-star'));
      row.appendChild(star);
    }
    return row;
  }
  function list(items) {
    var l = h('div', 'z-nav-list');
    (items || []).forEach(function (it) {
      if (it.items) { // one nested level
        l.appendChild(row(it));
        var wrap = h('div', 'z-nav-indent');
        var sub = list(it.items);
        wrap.appendChild(sub);
        l.appendChild(wrap);
      } else l.appendChild(row(it));
    });
    return l;
  }
  /* forceOpen: the rail flyout has no room for a second click — every section shows its pages at once. */
  function section(sec, after, forceOpen) {
    var open = !!sec.open || !!forceOpen;
    var s = h('div', 'z-nav-section' + (after ? ' z-nav-section--after-section' : ''));
    var btn = h('button', 'z-nav-heading-toggle');
    btn.type = 'button';
    btn.setAttribute('aria-expanded', String(open));
    btn.appendChild(h('span', 'z-nav-heading-text', sec.label));
    if (sec.count != null) btn.appendChild(h('span', 'z-nav-count', String(sec.count)));
    btn.appendChild(icon('pi-angle-down', 'z-nav-chevron'));
    var box = h('div', 'z-nav-collapsible' + (open ? ' is-open' : ''));
    var inner = h('div', 'z-nav-collapsible-inner');
    inner.appendChild(list(sec.items));
    box.appendChild(inner);
    s.appendChild(btn); s.appendChild(box);
    return s;
  }
  /* A section holding one plain page needs no panel: the page stands on its own. */
  function solePage(items) {
    return items && items.length === 1 && !items[0].items ? items[0] : null;
  }
  function modulePages(mod) {
    var flat = (mod.loose || []).slice();
    var sections = [];
    (mod.sections || []).forEach(function (sec) {
      var only = solePage(sec.items);
      if (only) flat.push(only); else sections.push(sec);
    });
    return { flat: flat, sections: sections, only: flat.length === 1 && sections.length === 0 ? flat[0] : null };
  }
  /* A module holding one page altogether is a plain link, like a root. */
  function moduleLink(mod, page) {
    var a = h('a', 'z-nav-module-link' + (page.active ? ' is-active' : ''));
    a.href = page.href || '#';
    if (page.active) a.setAttribute('aria-current', 'page');
    a.appendChild(icon(mod.icon || 'pi-folder', 'z-nav-icon'));
    a.appendChild(h('span', 'z-nav-label', mod.label));
    return a;
  }
  function modulePanel(mod) {
    var pages = modulePages(mod);
    if (pages.only) return moduleLink(mod, pages.only);
    var m = h('div', 'z-nav-module' + (mod.open ? ' is-open' : ''));
    var head = h('button', 'z-nav-header');
    head.type = 'button';
    head.setAttribute('aria-expanded', String(!!mod.open));
    var title = h('span', 'z-nav-module-title' + (mod.active ? ' is-active' : ''));
    title.appendChild(icon(mod.icon || 'pi-folder', 'z-nav-icon'));
    title.appendChild(h('span', 'z-nav-label', mod.label));
    head.appendChild(title);
    head.appendChild(icon('pi-angle-down'));
    var body = h('div', 'z-nav-header-body');
    var box = h('div', 'z-nav-collapsible' + (mod.open ? ' is-open' : ''));
    var inner = h('div', 'z-nav-collapsible-inner');
    if (pages.flat.length) {
      var loose = h('div', 'z-nav-section z-nav-section--loose');
      loose.appendChild(list(pages.flat));
      inner.appendChild(loose);
    }
    pages.sections.forEach(function (sec, i) { inner.appendChild(section(sec, i > 0 || pages.flat.length > 0)); });
    box.appendChild(inner);
    body.appendChild(box);
    m.appendChild(head); m.appendChild(body);
    return m;
  }

  /* Sections-only panel, used by the rail flyout (no module row above it). */
  function flyoutPanel(mod) {
    var p = h('div', 'z-nav-panel');
    var loose = mod.loose || [];
    if (loose.length) {
      var l = h('div', 'z-nav-section z-nav-section--loose');
      l.appendChild(list(loose));
      p.appendChild(l);
    }
    (mod.sections || []).forEach(function (sec, i) { p.appendChild(section(sec, i > 0 || loose.length > 0, true)); });
    return p;
  }

  function vertical(model, extraClass) {
    var v = h('div', 'z-nav-menu z-nav-vertical' + (extraClass ? ' ' + extraClass : ''));
    var nav = h('nav');
    nav.setAttribute('aria-label', 'Main');
    var roots = h('div', 'z-nav-root-links');
    (model.roots || []).forEach(function (r) {
      var a = h('a', 'z-nav-root-link' + (r.active ? ' is-active' : ''));
      a.href = r.href || '#';
      if (r.active) a.setAttribute('aria-current', 'page');
      a.appendChild(icon(r.icon || 'pi-home', 'z-nav-icon'));
      a.appendChild(h('span', 'z-nav-label', r.label));
      roots.appendChild(a);
    });
    if (model.quick) {
      var q = model.quick;
      var head = h('button', 'z-nav-quick-header');
      head.type = 'button';
      head.setAttribute('aria-expanded', String(!!q.open));
      head.appendChild(icon(q.icon || 'pi-star-fill', 'z-nav-icon'));
      head.appendChild(h('span', 'z-nav-label', q.label));
      if (q.items && q.items.length) head.appendChild(h('span', 'z-nav-count', String(q.items.length)));
      head.appendChild(icon('pi-angle-down', 'z-nav-chevron'));
      roots.appendChild(head);
      var box = h('div', 'z-nav-collapsible' + (q.open ? ' is-open' : ''));
      var inner = h('div', 'z-nav-collapsible-inner');
      var ql = h('div', 'z-nav-quick-list');
      ql.appendChild(list(q.items || []));
      inner.appendChild(ql); box.appendChild(inner);
      roots.appendChild(box);
    }
    nav.appendChild(roots);
    var mods = h('div', 'z-nav-accordion');
    (model.modules || []).forEach(function (mod) { mods.appendChild(modulePanel(mod)); });
    nav.appendChild(mods);
    v.appendChild(nav);
    return v;
  }

  function rail(model) {
    var r = h('div', 'z-nav-rail');
    var scroll = h('div', 'z-nav-scroll');
    var listEl = h('div', 'z-nav-rail-list');
    var panels = h('div');
    var all = (model.modules || []).slice();
    (model.roots || []).forEach(function (rt) { if (rt.icon) listEl.appendChild(railItem({ label: rt.label, icon: rt.icon, href: rt.href || '#', selected: rt.active, noPanel: true })); });
    all.forEach(function (mod, i) {
      var id = 'z-fly-' + i;
      mod.sections = mod.sections || [];
      var only = modulePages(mod).only;
      /* One page: the rail item is a plain anchor to it, with no flyout behind it. */
      if (only) { listEl.appendChild(railItem({ label: mod.label, icon: mod.icon, href: only.href || '#', selected: only.active, noPanel: true })); return; }
      var item = railItem({ label: mod.label, icon: mod.icon, selected: mod.active, panel: id, cols: mod.cols });
      item.setAttribute('aria-haspopup', 'true');
      listEl.appendChild(item);
      var src = flyoutPanel(mod);
      src.id = id; src.setAttribute('hidden', '');
      panels.appendChild(src);
    });
    scroll.appendChild(listEl);
    r.appendChild(scroll); r.appendChild(panels);
    return r;
  }
  function railItem(mod) {
    /* A root link (no flyout) is a real anchor so it navigates; modules are buttons that open their flyout. */
    var b = h(mod.href ? 'a' : 'button', 'z-nav-rail-item' + (mod.selected ? ' is-selected' : ''));
    if (mod.href) b.href = mod.href; else b.type = 'button';
    if (mod.panel) b.setAttribute('data-zad-flyout', mod.panel);
    if (mod.cols) b.setAttribute('data-zad-cols', String(mod.cols));
    b.setAttribute('aria-expanded', 'false');
    b.appendChild(icon(mod.icon || 'pi-folder', 'z-nav-rail-icon'));
    b.appendChild(h('span', 'z-nav-rail-label', mod.label));
    return b;
  }

  function render(root, model) {
    ['z-nav-static', 'z-nav-drawer-body', 'z-nav-sheet-body'].forEach(function (slot) {
      var host = root.querySelector('[data-zad-nav-slot="' + slot + '"]');
      if (!host) return;
      while (host.firstChild) host.removeChild(host.firstChild);
      host.appendChild(vertical(model));
    });
    var railHost = root.querySelector('[data-zad-nav-slot="rail"]');
    if (railHost) { while (railHost.firstChild) railHost.removeChild(railHost.firstChild); railHost.appendChild(rail(model)); }
  }

  global.ZadRender = { nav: render };
})(typeof window !== 'undefined' ? window : this);
