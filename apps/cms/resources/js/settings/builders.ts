/*
| Site Settings › the menu, footer column and homepage section builders (FR-C15): the reference's renderMenu(), mi(),
| renderCols(), renderSections() and renderRedirects() with their click, input, change and drag handlers
| (reference/cms/gigastack-technology-site-settings.html). They draw with innerHTML, as the reference does, and edit
| the Alpine draft in place. Each builder remembers the draft it last drew, so typing in it only updates the row,
| while undo, reset and discard (which replace the draft) redraw it. The server holds the same limits on save.
*/
import { esc, icon, urlOk, type Draft } from './preview.ts';

export const MENU_ITEMS = 7;
export const MENU_LINKS = 12;
export const FOOTER_COLUMNS = 4;
export const FOOTER_LINKS = 8;
const BG: [string, string][] = [['default', 'Default'], ['sunken', 'Grey'], ['brand', 'Brand wash'], ['dark', 'Dark']];

type Found = { list: Draft[]; i: number; item: Draft; top: boolean; parent?: Draft };

const $ = (id: string) => document.getElementById(id);
const uid = () => 'n' + Math.random().toString(36).slice(2, 9);
const clone = <T>(o: T): T => JSON.parse(JSON.stringify(o)) as T;

export function builders(icons: Record<string, string>) {
  const ic = (name: string, cls?: string) => icon(icons, name, cls);

  return {
    openMenuId: null as string | null,
    dragId: null as string | null,
    drawn: { menu: '', cols: '', sections: '', redirects: '' },

    /** Redraws each builder whose part of the draft changed since it was drawn. */
    renderBuilders(this: Draft) {
      if (this.menuKey() !== this.drawn.menu) {
        this.renderMenu();
      }
      if (JSON.stringify(this.form.footer.cols) !== this.drawn.cols) {
        this.renderCols();
      }
      if (JSON.stringify(this.form.home.sections) !== this.drawn.sections) {
        this.renderSections();
      }
      if (JSON.stringify(this.form.seo.redirects) !== this.drawn.redirects) {
        this.renderRedirects();
      }
    },
    /** What renderMenu() draws from: the menu and which item is open. */
    menuKey(this: Draft): string {
      return JSON.stringify(this.form.menu) + '|' + this.openMenuId;
    },

    /* ---------- main menu ---------- */
    renderMenu(this: Draft) {
      const box = $('menu-builder');
      if (!box) {
        return;
      }
      const menu = this.form.menu as Draft[];
      box.innerHTML = menu.map((m, i) => this.menuItemHtml(m, i, menu.length, null)).join('') || '<p class="hint">No menu items. The header will show only the logo and button.</p>';
      ($('menu-add') as HTMLButtonElement).disabled = menu.length >= MENU_ITEMS;
      this.drawn.menu = this.menuKey();
    },
    menuItemHtml(this: Draft, m: Draft, i: number, n: number, parent: Draft | null): string {
      const top = !parent, open = this.openMenuId === m.id, kids: Draft[] = top && m.children ? m.children : [];
      const badge = top && kids.length ? '<span class="mi-badge">' + (m.display === 'mega' ? 'Mega menu' : 'Dropdown') + ' · ' + kids.length + '</span>' : '';
      const bad = !String(m.label).trim() || !urlOk(m.url);
      let h = '<div class="mi' + (m.visible ? '' : ' is-hidden-item') + '" data-mid="' + esc(m.id) + '" data-parent="' + esc(parent ? parent.id : '') + '">'
        + '<div class="mi-row"><span class="mi-grip" title="Drag to reorder">' + ic('grip-vertical') + '</span>'
        + '<div class="mi-main"><span class="mi-title">' + (esc(m.label) || '<em>Untitled</em>') + (bad ? ' <span class="tag" style="background:var(--color-error-tint);color:var(--color-error-text)">Fix</span>' : '') + '</span><span class="mi-url">' + esc(m.url) + (m.newTab ? ' · new tab' : '') + (m.visible ? '' : ' · hidden') + '</span></div>' + badge
        + '<button type="button" class="ib" data-act="up" aria-label="Move ' + esc(m.label) + ' up"' + (i === 0 ? ' disabled' : '') + '>' + ic('arrow-up') + '</button>'
        + '<button type="button" class="ib" data-act="down" aria-label="Move ' + esc(m.label) + ' down"' + (i === n - 1 ? ' disabled' : '') + '>' + ic('arrow-down') + '</button>'
        + '<button type="button" class="ib" data-act="vis" aria-pressed="' + (!m.visible) + '" aria-label="' + (m.visible ? 'Hide ' : 'Show ') + esc(m.label) + '" title="' + (m.visible ? 'Visible — click to hide' : 'Hidden — click to show') + '">' + (m.visible ? ic('eye') : ic('eye-off')) + '</button>'
        + '<button type="button" class="ib" data-act="edit" aria-expanded="' + open + '" aria-label="Edit ' + esc(m.label) + '">' + ic('pencil') + '</button>'
        + '<button type="button" class="ib is-danger" data-act="del" aria-label="Delete ' + esc(m.label) + '">' + ic('trash-2') + '</button></div>';
      if (open) {
        h += '<div class="mi-edit"><div class="form-grid">'
          + '<div class="field"><label class="label" for="mk-l-' + esc(m.id) + '">Label <span class="req" aria-hidden="true">*</span></label><label class="input' + (!String(m.label).trim() ? ' is-error' : '') + '"><input id="mk-l-' + esc(m.id) + '" data-mk="label" value="' + esc(m.label) + '" maxlength="30"></label></div>'
          + '<div class="field"><label class="label" for="mk-u-' + esc(m.id) + '">Link <span class="req" aria-hidden="true">*</span></label><label class="input' + (!urlOk(m.url) ? ' is-error' : '') + '"><input id="mk-u-' + esc(m.id) + '" data-mk="url" value="' + esc(m.url) + '" placeholder="/page or https://…"></label><span class="error-text"' + (urlOk(m.url) ? ' hidden' : '') + '>Start with / for a page on this site, or https:// for another site.</span></div>';
        if (top) {
          h += '<div class="field"><label class="label" for="mk-d-' + esc(m.id) + '">Sub-items show as</label><label class="input select"><select id="mk-d-' + esc(m.id) + '" data-mk="display"><option value="link"' + (m.display === 'link' ? ' selected' : '') + '>Dropdown list</option><option value="mega"' + (m.display === 'mega' ? ' selected' : '') + '>Mega menu (columns)</option></select>' + ic('chevron-down', 'icon') + '</label></div>'
            + (m.display === 'mega' ? '<div class="field"><label class="label" for="mk-c-' + esc(m.id) + '">Columns</label><label class="input select"><select id="mk-c-' + esc(m.id) + '" data-mk="cols">' + ['2', '3', '4'].map(c => '<option' + (m.cols === c ? ' selected' : '') + '>' + c + '</option>').join('') + '</select>' + ic('chevron-down', 'icon') + '</label></div>' : '');
        }
        if (!top && parent && parent.display === 'mega') {
          h += '<div class="field field-full"><label class="label" for="mk-s-' + esc(m.id) + '">Short description <span class="optional">(mega menu)</span></label><label class="input"><input id="mk-s-' + esc(m.id) + '" data-mk="desc" value="' + esc(m.desc) + '" maxlength="60"></label></div>';
        }
        h += '</div><label class="check"><input type="checkbox" data-mk="newTab"' + (m.newTab ? ' checked' : '') + '><span>Open in a new tab</span></label>'
          + (top ? '<button type="button" class="add-sub" data-act="addsub"' + (kids.length >= MENU_LINKS ? ' disabled' : '') + '>' + ic('plus') + ' Add sub-item</button>' : '') + '</div>';
      }
      if (kids.length) {
        h += '<div class="mi-children">' + kids.map((c, j) => this.menuItemHtml(c, j, kids.length, m)).join('') + '</div>';
      }
      return h + '</div>';
    },
    findItem(this: Draft, id: string): Found | null {
      const menu = this.form.menu as Draft[];
      for (let i = 0; i < menu.length; i++) {
        const m = menu[i];
        if (m.id === id) {
          return { list: menu, i, item: m, top: true };
        }
        for (let j = 0; j < m.children.length; j++) {
          if (m.children[j].id === id) {
            return { list: m.children, i: j, item: m.children[j], top: false, parent: m };
          }
        }
      }
      return null;
    },
    focusMenu(id: string, sel: string) {
      const el = document.querySelector<HTMLElement>('.mi[data-mid="' + id + '"] ' + sel);
      el?.focus();
      return el;
    },
    menuClick(this: Draft, e: Event) {
      const b = (e.target as HTMLElement).closest<HTMLButtonElement>('[data-act]');
      if (!b) {
        return;
      }
      const id = (b.closest('.mi') as HTMLElement).dataset.mid as string, f = this.findItem(id);
      if (!f) {
        return;
      }
      const a = b.dataset.act;
      if (a === 'up' || a === 'down') {
        const j = f.i + (a === 'up' ? -1 : 1);
        if (j < 0 || j >= f.list.length) {
          return;
        }
        f.list.splice(j, 0, f.list.splice(f.i, 1)[0]);
        this.renderMenu();
        const nb = document.querySelector<HTMLButtonElement>('.mi[data-mid="' + id + '"] [data-act="' + a + '"]');
        (nb && !nb.disabled ? nb : document.querySelector<HTMLElement>('.mi[data-mid="' + id + '"] [data-act="edit"]'))?.focus();
        return;
      }
      if (a === 'vis') {
        f.item.visible = !f.item.visible;
        this.renderMenu();
        this.focusMenu(id, '[data-act="vis"]');
        return;
      }
      if (a === 'edit') {
        this.openMenuId = this.openMenuId === id ? null : id;
        this.pvOpen = f.top && f.item.children.length && this.openMenuId ? id : (f.parent && this.openMenuId ? f.parent.id : null);
        this.renderMenu();
        this.schedulePreview();
        const inp = $('mk-l-' + id);
        if (inp) {
          inp.focus();
        } else {
          this.focusMenu(id, '[data-act="edit"]');
        }
        return;
      }
      if (a === 'del') {
        const snap = clone(this.form.menu), label = f.item.label;
        f.list.splice(f.i, 1);
        if (this.openMenuId === id) {
          this.openMenuId = null;
        }
        this.renderMenu();
        this.toast('“' + label + '” removed from the menu.', () => { this.form.menu = snap; });
        return;
      }
      if (a === 'addsub') {
        if (f.item.children.length >= MENU_LINKS) {
          return;
        }
        const n = { id: uid(), label: 'New link', url: '/', visible: true, newTab: false, desc: '', links: [] };
        f.item.children.push(n);
        this.openMenuId = n.id;
        this.pvOpen = f.item.id;
        this.renderMenu();
        const x = $('mk-l-' + n.id) as HTMLInputElement;
        x.focus();
        x.select();
      }
    },
    menuInput(this: Draft, e: Event) {
      const el = e.target as HTMLInputElement;
      if (!el.dataset.mk || el.type === 'checkbox' || el.tagName === 'SELECT') {
        return;
      }
      const id = (el.closest('.mi') as HTMLElement).dataset.mid as string, f = this.findItem(id);
      if (!f) {
        return;
      }
      f.item[el.dataset.mk] = el.value;
      const row = document.querySelector('.mi[data-mid="' + id + '"] > .mi-row') as HTMLElement;
      (row.querySelector('.mi-title') as HTMLElement).textContent = f.item.label || 'Untitled';
      (row.querySelector('.mi-url') as HTMLElement).textContent = f.item.url;
      if (el.dataset.mk === 'url') {
        const ok = urlOk(el.value);
        (el.closest('.input') as HTMLElement).classList.toggle('is-error', !ok);
        ((el.closest('.field') as HTMLElement).querySelector('.error-text') as HTMLElement).hidden = ok;
      }
      if (el.dataset.mk === 'label') {
        (el.closest('.input') as HTMLElement).classList.toggle('is-error', !el.value.trim());
      }
      this.drawn.menu = this.menuKey();
    },
    menuChange(this: Draft, e: Event) {
      const el = e.target as HTMLInputElement;
      if (!el.dataset.mk) {
        return;
      }
      const id = (el.closest('.mi') as HTMLElement).dataset.mid as string, f = this.findItem(id);
      if (!f) {
        return;
      }
      if (el.type === 'checkbox') {
        f.item.newTab = el.checked;
        this.drawn.menu = this.menuKey();
        return;
      }
      if (el.tagName === 'SELECT') {
        f.item[el.dataset.mk] = el.value;
        if (el.dataset.mk === 'display') {
          this.pvOpen = id;
        }
        this.renderMenu();
        $(el.id)?.focus();
      }
    },
    addMenuItem(this: Draft) {
      if (this.form.menu.length >= MENU_ITEMS) {
        return;
      }
      const n = { id: uid(), label: 'New item', url: '/', visible: true, newTab: false, display: 'link', cols: '3', children: [] };
      this.form.menu.push(n);
      this.openMenuId = n.id;
      this.renderMenu();
      const x = $('mk-l-' + n.id) as HTMLInputElement;
      x.focus();
      x.select();
    },
    /* drag and drop (same level only) */
    menuGrip(e: Event) {
      const g = (e.target as HTMLElement).closest('.mi-grip');
      if (g) {
        (g.closest('.mi') as HTMLElement).draggable = true;
      }
    },
    menuDragStart(this: Draft, e: DragEvent) {
      const it = (e.target as HTMLElement).closest<HTMLElement>('.mi');
      if (!it || !it.draggable) {
        return;
      }
      this.dragId = it.dataset.mid as string;
      it.classList.add('is-dragging');
      if (e.dataTransfer) {
        e.dataTransfer.effectAllowed = 'move';
        try {
          e.dataTransfer.setData('text/plain', this.dragId);
        } catch {
          /* some browsers refuse data on dragstart */
        }
      }
      e.stopPropagation();
    },
    menuDragOver(this: Draft, e: DragEvent) {
      if (!this.dragId) {
        return;
      }
      let it = (e.target as HTMLElement).closest<HTMLElement>('.mi');
      const src = this.findItem(this.dragId);
      if (!it || !src) {
        return;
      }
      let tgt = this.findItem(it.dataset.mid as string);
      while (tgt && tgt.list !== src.list) {
        it = it?.parentElement ? it.parentElement.closest<HTMLElement>('.mi') : null;
        tgt = it ? this.findItem(it.dataset.mid as string) : null;
      }
      if (!it || !tgt || tgt.item.id === this.dragId) {
        return;
      }
      e.preventDefault();
      document.querySelectorAll('.drop-before,.drop-after').forEach(x => x.classList.remove('drop-before', 'drop-after'));
      const r = (it.querySelector('.mi-row') as HTMLElement).getBoundingClientRect();
      it.classList.add(e.clientY < r.top + r.height / 2 ? 'drop-before' : 'drop-after');
    },
    menuDrop(this: Draft, e: DragEvent) {
      const it = document.querySelector<HTMLElement>('.drop-before,.drop-after');
      if (!this.dragId || !it) {
        return;
      }
      e.preventDefault();
      const src = this.findItem(this.dragId), tgt = this.findItem(it.dataset.mid as string), after = it.classList.contains('drop-after');
      if (!src || !tgt) {
        return;
      }
      const item = src.list.splice(src.i, 1)[0];
      const ti = src.list.indexOf(tgt.item);
      src.list.splice(ti + (after ? 1 : 0), 0, item);
      this.dragId = null;
      this.renderMenu();
      this.toast('Menu order updated.');
    },
    menuDragEnd(this: Draft) {
      this.dragId = null;
      document.querySelectorAll<HTMLElement>('.mi').forEach(x => {
        x.draggable = false;
        x.classList.remove('is-dragging', 'drop-before', 'drop-after');
      });
    },

    /* ---------- footer link columns ---------- */
    renderCols(this: Draft) {
      const box = $('cols-builder');
      if (!box) {
        return;
      }
      const cols = this.form.footer.cols as Draft[], n = cols.length;
      box.innerHTML = cols.map((c, i) => '<div class="col-card" data-col="' + i + '"><div class="col-head"><label class="input"><input data-ck="heading" value="' + esc(c.heading) + '" aria-label="Column ' + (i + 1) + ' heading" placeholder="Column heading" maxlength="24"></label>'
        + '<button type="button" class="ib" data-cact="left" aria-label="Move column earlier"' + (i === 0 ? ' disabled' : '') + '>' + ic('arrow-up') + '</button><button type="button" class="ib" data-cact="right" aria-label="Move column later"' + (i === n - 1 ? ' disabled' : '') + '>' + ic('arrow-down') + '</button><button type="button" class="ib is-danger" data-cact="del" aria-label="Delete column ' + esc(c.heading) + '">' + ic('trash-2') + '</button></div>'
        + (c.links as Draft[]).map((l, j) => '<div class="link-row" data-link="' + j + '"><label class="input"><input data-lk="label" value="' + esc(l.label) + '" aria-label="Link text" placeholder="Link text"></label><label class="input' + (!urlOk(l.url) ? ' is-error' : '') + '"><input data-lk="url" value="' + esc(l.url) + '" aria-label="Link address" placeholder="/page"></label><button type="button" class="ib is-danger" data-cact="dellink" aria-label="Remove ' + esc(l.label) + '">' + ic('x') + '</button></div>').join('')
        + '<button type="button" class="add-sub" data-cact="addlink"' + (c.links.length >= FOOTER_LINKS ? ' disabled' : '') + '>' + ic('plus') + ' Add link</button></div>').join('');
      ($('col-add') as HTMLButtonElement).disabled = n >= FOOTER_COLUMNS;
      this.drawn.cols = JSON.stringify(cols);
    },
    colsInput(this: Draft, e: Event) {
      const el = e.target as HTMLInputElement, card = el.closest<HTMLElement>('[data-col]');
      if (!card) {
        return;
      }
      const c = this.form.footer.cols[+(card.dataset.col as string)];
      if (el.dataset.ck) {
        c.heading = el.value;
      }
      if (el.dataset.lk) {
        c.links[+((el.closest('[data-link]') as HTMLElement).dataset.link as string)][el.dataset.lk] = el.value;
        if (el.dataset.lk === 'url') {
          (el.closest('.input') as HTMLElement).classList.toggle('is-error', !urlOk(el.value));
        }
      }
      this.drawn.cols = JSON.stringify(this.form.footer.cols);
    },
    colsClick(this: Draft, e: Event) {
      const b = (e.target as HTMLElement).closest<HTMLElement>('[data-cact]');
      if (!b) {
        return;
      }
      const ci = +((b.closest('[data-col]') as HTMLElement).dataset.col as string), cols = this.form.footer.cols as Draft[], a = b.dataset.cact, snap = clone(cols);
      if (a === 'left' || a === 'right') {
        const j = ci + (a === 'left' ? -1 : 1);
        cols.splice(j, 0, cols.splice(ci, 1)[0]);
      }
      if (a === 'del') {
        const h = cols[ci].heading;
        cols.splice(ci, 1);
        this.renderCols();
        this.toast('Column “' + h + '” removed.', () => { this.form.footer.cols = snap; });
        return;
      }
      if (a === 'addlink') {
        if (cols[ci].links.length >= FOOTER_LINKS) {
          return;
        }
        cols[ci].links.push({ label: '', url: '/' });
        this.renderCols();
        const r = document.querySelectorAll<HTMLElement>('[data-col="' + ci + '"] [data-lk="label"]');
        r[r.length - 1].focus();
        return;
      }
      if (a === 'dellink') {
        cols[ci].links.splice(+((b.closest('[data-link]') as HTMLElement).dataset.link as string), 1);
      }
      this.renderCols();
    },
    addFooterColumn(this: Draft) {
      if (this.form.footer.cols.length >= FOOTER_COLUMNS) {
        return;
      }
      this.form.footer.cols.push({ id: uid(), heading: '', links: [{ label: '', url: '/' }] });
      this.renderCols();
      const h = document.querySelectorAll<HTMLElement>('#cols-builder [data-ck]');
      h[h.length - 1].focus();
    },

    /* ---------- homepage sections ---------- */
    renderSections(this: Draft) {
      const box = $('sections-list');
      if (!box) {
        return;
      }
      const s = this.form.home.sections as Draft[], n = s.length;
      box.innerHTML = s.map((x, i) => '<div class="sec-row' + (x.visible ? '' : ' is-off') + '" data-si="' + i + '">'
        + '<button type="button" class="switch' + (x.visible ? ' is-on' : '') + '" role="switch" aria-checked="' + x.visible + '" data-sact="vis" aria-label="Show ' + esc(x.label) + '"></button>'
        + '<div class="mi-main"><span class="mi-title">' + esc(x.label) + '</span><span class="mi-url">' + (x.visible ? 'Shown' : 'Hidden') + '</span></div>'
        + '<label class="input select"><select data-sact="bg" aria-label="' + esc(x.label) + ' background">' + BG.map(b => '<option value="' + b[0] + '"' + (x.bg === b[0] ? ' selected' : '') + '>' + b[1] + '</option>').join('') + '</select>' + ic('chevron-down', 'icon') + '</label>'
        + '<button type="button" class="ib" data-sact="up" aria-label="Move ' + esc(x.label) + ' up"' + (i === 0 ? ' disabled' : '') + '>' + ic('arrow-up') + '</button><button type="button" class="ib" data-sact="down" aria-label="Move ' + esc(x.label) + ' down"' + (i === n - 1 ? ' disabled' : '') + '>' + ic('arrow-down') + '</button></div>').join('');
      this.drawn.sections = JSON.stringify(s);
    },
    sectionsClick(this: Draft, e: Event) {
      const b = (e.target as HTMLElement).closest<HTMLElement>('[data-sact]');
      if (!b || b.tagName === 'SELECT') {
        return;
      }
      let i = +((b.closest('[data-si]') as HTMLElement).dataset.si as string);
      const s = this.form.home.sections as Draft[], a = b.dataset.sact;
      if (a === 'vis') {
        s[i].visible = !s[i].visible;
      }
      if (a === 'up' || a === 'down') {
        const j = i + (a === 'up' ? -1 : 1);
        s.splice(j, 0, s.splice(i, 1)[0]);
        i = j;
      }
      this.renderSections();
      const nb = document.querySelector<HTMLButtonElement>('[data-si="' + i + '"] [data-sact="' + a + '"]');
      (nb && !nb.disabled ? nb : document.querySelector<HTMLElement>('[data-si="' + i + '"] [data-sact="vis"]'))?.focus();
    },
    sectionsChange(this: Draft, e: Event) {
      const el = e.target as HTMLSelectElement;
      if (el.dataset.sact !== 'bg') {
        return;
      }
      this.form.home.sections[+((el.closest('[data-si]') as HTMLElement).dataset.si as string)].bg = el.value;
      this.drawn.sections = JSON.stringify(this.form.home.sections);
    },
    /* ---------- SEO redirects ---------- */
    renderRedirects(this: Draft) {
      const tb = $('redirects')?.querySelector('tbody');
      if (!tb) {
        return;
      }
      const d = this.form, r = d.seo.redirects as Draft[];
      tb.innerHTML = r.length ? r.map((x, i) => {
        const e = redirectErrors(d, x, i);
        return '<tr data-ri="' + i + '"><td><label class="input mono' + (e.from ? ' is-error' : '') + '"><input data-rk="from" value="' + esc(x.from) + '" aria-label="Old address" placeholder="/old-page" title="' + esc(e.from || '') + '"></label></td><td><label class="input mono' + (e.to ? ' is-error' : '') + '"><input data-rk="to" value="' + esc(x.to) + '" aria-label="New address" placeholder="/new-page" title="' + esc(e.to || '') + '"></label></td>'
          + '<td><label class="input select"><select data-rk="type" aria-label="Redirect type"><option value="301"' + (x.type === '301' ? ' selected' : '') + '>301 · moved</option><option value="302"' + (x.type === '302' ? ' selected' : '') + '>302 · temporary</option></select>' + ic('chevron-down', 'icon') + '</label></td><td><button type="button" class="ib is-danger" data-ract="del" aria-label="Remove redirect from ' + esc(x.from) + '">' + ic('x') + '</button></td></tr>';
      }).join('') : '<tr><td colspan="4" class="hint">No redirects.</td></tr>';
      this.drawn.redirects = JSON.stringify(r);
    },
    redirInput(this: Draft, e: Event) {
      const el = e.target as HTMLInputElement, k = el.dataset.rk;
      if (!k || k === 'type') {
        return;
      }
      const i = +((el.closest('[data-ri]') as HTMLElement).dataset.ri as string), r = this.form.seo.redirects as Draft[];
      r[i][k] = el.value;
      // A row's checks depend on the rows above it, so each row's marks are brought up to date.
      document.querySelectorAll<HTMLElement>('#redirects [data-ri]').forEach(row => {
        const j = +(row.dataset.ri as string), er = redirectErrors(this.form, r[j], j) as Record<string, string | undefined>;
        row.querySelectorAll<HTMLInputElement>('input[data-rk]').forEach(inp => {
          const m = er[inp.dataset.rk as string] || '';
          (inp.closest('.input') as HTMLElement).classList.toggle('is-error', !!m);
          inp.title = m;
        });
      });
      this.drawn.redirects = JSON.stringify(r);
    },
    redirChange(this: Draft, e: Event) {
      const el = e.target as HTMLSelectElement;
      if (el.dataset.rk !== 'type') {
        return;
      }
      this.form.seo.redirects[+((el.closest('[data-ri]') as HTMLElement).dataset.ri as string)].type = el.value;
      this.drawn.redirects = JSON.stringify(this.form.seo.redirects);
    },
    redirClick(this: Draft, e: Event) {
      const b = (e.target as HTMLElement).closest<HTMLElement>('[data-ract]');
      if (!b) {
        return;
      }
      this.form.seo.redirects.splice(+((b.closest('[data-ri]') as HTMLElement).dataset.ri as string), 1);
      this.renderRedirects();
      document.getElementById('redir-add')?.focus();
    },
    addRedirect(this: Draft) {
      this.form.seo.redirects.push({ from: '', to: '', type: '301' });
      this.renderRedirects();
      const x = document.querySelectorAll<HTMLInputElement>('#redirects [data-rk="from"]');
      x[x.length - 1]?.focus();
    },
  };
}

/** The reference's redirErr(): a row's checks. A repeated old address is marked on the later row. */
export function redirectErrors(d: Draft, x: Draft, i: number): { from?: string; to?: string } {
  const e: { from?: string; to?: string } = {};
  if (!/^\/[^\s]*$/.test(x.from)) {
    e.from = 'Start the old address with /';
  } else if (d.seo.redirects.some((y: Draft, j: number) => j < i && y.from === x.from)) {
    e.from = 'This address already has a redirect';
  }
  if (!urlOk(x.to) || x.to === '#') {
    e.to = 'Start with / or https://';
  } else if (x.to === x.from) {
    e.to = 'Can’t redirect a page to itself';
  }
  return e;
}

export function redirectProblem(d: Draft, x: Draft, i: number): string {
  const e = redirectErrors(d, x, i);
  return e.from || e.to || '';
}
