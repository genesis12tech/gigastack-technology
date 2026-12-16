/*
| Site Settings (FR-C15, FR-C16): the reference screen's script (reference/cms/gigastack-technology-site-settings.html)
| as an Alpine component. The draft lives here while you type, so the preview, the contrast table and the field
| checks update without a request; Livewire is called only to save, reset, discard and (later) publish.
*/
import { contrastRows, mix } from '../theme.ts';
import { DEVICE_WIDTHS, buttonDemo, mediaUrl, colour, cssProblem, esc, footerBg, hex6, icon, okHex, override, preview, urlOk, type Draft } from './preview.ts';
import { builders, redirectProblem } from './builders.ts';
export { redirectErrors, redirectProblem } from './builders.ts';

export { urlOk };

type Palette = { id: string; name: string; note: string; c: Record<string, string> };
type Owns = Record<string, { keys: string[]; files: string[] }>;
type Problem = { tab: string; key?: string; menu?: string; msg: string };
type DialogOptions = { title: string; text: string; ok: string; danger?: boolean; alert?: boolean; focus?: string };
type HistoryVersion = { id: string; n: number; who: string; when: string; what: string; live: boolean };
type History = { versions: HistoryVersion[]; activity: { t: string; w: string }[] };

export type SiteSettingsConfig = {
  form: Draft;
  live: Draft;
  /** The stored draft, when it differs from the live settings. */
  saved: Draft | null;
  savedAt: string;
  revision: number;
  nextVersion: number;
  history: History;
  published: { version: number; when: string; who: string };
  builtInPalettes: Palette[];
  owns: Owns;
  names: Record<string, string>;
  icons: Record<string, string>;
  logo: string;
  hero: string;
  me: string;
  website: string;
};

const COLOURS = ['primary', 'secondary', 'accent', 'page', 'surface', 'text', 'muted'];
const TAB_KEY = 'gigastack-technology-ss-tab';
const PREVIEW_KEY = 'gigastack-technology-ss-pv';
/** The import file limit (ImportSettings::MAX_BYTES). */
const IMPORT_LIMIT = 1024 * 1024;

/** Upload tile id => draft.files key, and each slot's size limit in MB (as SettingsUploadSlot). */
const UPKEY: Record<string, string> = { 'up-logo': 'logo', 'up-logo-alt': 'logoAlt', 'up-logo-foot': 'logoFoot', 'up-fav': 'fav', 'up-touch': 'touch', 'up-hero': 'hero', 'up-og': 'og', 'up-video': 'videoFile' };
const UPLIMIT: Record<string, number> = { logo: 2, logoAlt: 2, logoFoot: 2, fav: 2, touch: 2, hero: 5, og: 5, videoFile: 8 };

const RULES: Record<string, (v: string, d: Draft) => string> = {
  'home.video': v => v && !/^https:\/\/\S+\.mp4([?#]\S*)?$/i.test(v) ? 'Paste an https link to an .mp4 file.' : '',
  'contact.email': v => v && !/^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(v) ? 'Use a valid email, e.g. hello@company.com' : '',
  'contact.phone': v => v && !/^\+?[0-9 ()-]{7,20}$/.test(v) ? 'Use digits, spaces and an optional + only' : '',
  'contact.whatsapp': v => v && !/^\+[0-9 ]{7,20}$/.test(v) ? 'Start with + and the country code, e.g. +91 98300 00000' : '',
  'contact.map': v => v && !/^https:\/\//.test(v) ? 'Use a full link starting with https://' : '',
  'integr.ga': v => v && !/^G-[A-Z0-9]{6,12}$/.test(v) ? 'A GA4 ID looks like G-7QX2LM4K9P' : '',
  'integr.gtm': v => v && !/^GTM-[A-Z0-9]{5,9}$/.test(v) ? 'A container ID looks like GTM-K8X4P2Q' : '',
  'integr.pixel': v => v && !/^\d{15,16}$/.test(v) ? 'A Meta Pixel ID is 15 or 16 digits' : '',
  'header.ctaLink': (v, d) => d.header.ctaLabel && !urlOk(v) ? 'Start with / or https://' : '',
  'header.announceLink': v => v && !urlOk(v) ? 'Start with / or https://' : '',
  'header.announceEnd': (v, d) => v && d.header.announceStart && v < d.header.announceStart ? 'Must be after the start date' : '',
  'seo.pattern': v => v.indexOf('{page}') < 0 ? 'Include {page} so every page gets its own title' : '',
  'footer.copyright': v => !v.trim() ? 'Add a copyright line' : '',
  'adv.css': v => cssProblem(v),
  'integr.head': v => v && /<script[^>]*src=["']http:/i.test(v) ? 'Scripts must load over https://' : '',
  'brand.bodym': v => +v < 15 ? 'Mobile body text must be at least 15 px' : '',
};
const SOCIAL: Record<string, string> = { 'contact.linkedin': 'linkedin.com', 'contact.instagram': 'instagram.com', 'contact.facebook': 'facebook.com', 'contact.x': 'x.com', 'contact.youtube': 'youtube.com' };
const NUM: Record<string, [number, number]> = { 'brand.h1d': [24, 96], 'brand.h1t': [20, 80], 'brand.h1m': [20, 64], 'brand.bodyd': [14, 22], 'brand.bodyt': [14, 22], 'brand.bodym': [14, 20] };

function clone<T>(o: T): T {
  return JSON.parse(JSON.stringify(o)) as T;
}

export function get(o: Draft, p: string): unknown {
  return p.split('.').reduce<unknown>((a, k) => (a == null ? a : (a as Draft)[k]), o);
}

function setp(o: Draft, p: string, v: unknown): void {
  const ks = p.split('.');
  const last = ks.pop() as string;
  (ks.reduce<Draft>((a, k) => a[k], o))[last] = v;
}

function store(k: string, v?: string): string | null {
  try {
    if (v === undefined) {
      return localStorage.getItem(k);
    }
    localStorage.setItem(k, v);
  } catch {
    // Private browsing: the choice lasts for this visit.
  }
  return null;
}

function nowTime(): string {
  const x = new Date();
  return String(x.getHours()).padStart(2, '0') + ':' + String(x.getMinutes()).padStart(2, '0');
}

export function siteSettings(cfg: SiteSettingsConfig) {
  return {
    ...builders(cfg.icons),
    form: clone(cfg.form) as Draft,
    live: cfg.live,
    saved: cfg.saved as Draft | null,
    savedAt: cfg.savedAt,
    revision: cfg.revision,
    nextVersion: cfg.nextVersion,
    history: cfg.history as History,
    published: cfg.published,
    tab: 'theme',
    touched: {} as Record<string, boolean>,
    showAll: false,
    errors: {} as Record<string, string>,
    problems: [] as Problem[],
    warnings: [] as string[],
    errorsShown: false,
    busy: false,
    previewing: store(PREVIEW_KEY) !== '0',
    dev: 'desktop' as keyof typeof DEVICE_WIDTHS,
    pvMode: 'light' as 'light' | 'dark',
    pvOpen: null as string | null,
    sheet: false,
    scale: 1,
    toastText: '',
    toastShown: false,
    undoFn: null as null | (() => void),
    toastTimer: 0,
    dialog: { open: false, title: '', text: '', ok: '', danger: false, alert: false } as DialogOptions & { open: boolean },
    dialogCb: null as null | (() => void),
    dialogOpener: null as HTMLElement | null,
    raf: 0,

    init(this: Draft) {
      const hash = (location.hash || '').slice(1);
      const first = hash && cfg.owns[hash] !== undefined ? hash : store(TAB_KEY);
      this.tab = first && (cfg.owns[first] !== undefined || first === 'history') ? first : 'theme';
      this.$watch('form', () => this.refresh());
      loadFont(this.form.brand.headFont);
      loadFont(this.form.brand.bodyFont);
      this.$watch('form.brand.headFont', (f: string) => loadFont(f));
      this.$watch('form.brand.bodyFont', (f: string) => loadFont(f));
      window.addEventListener('hashchange', () => {
        const k = (location.hash || '').slice(1);
        if (k && k !== this.tab && (cfg.owns[k] !== undefined || k === 'history')) {
          this.go(k);
        }
      });
      window.addEventListener('beforeunload', (e: BeforeUnloadEvent) => {
        if (this.dirty() && !this.isSaved()) {
          e.preventDefault();
          e.returnValue = '';
        }
      });
      this.$root.addEventListener('focusout', (e: FocusEvent) => this.touch(e.target as HTMLElement));
      this.$root.addEventListener('click', (e: Event) => this.uploadClick(e));
      this.$root.addEventListener('change', (e: Event) => this.uploadChange(e));
      this.$nextTick(() => {
        this.markNav();
        this.refresh();
        const stage = this.$refs.stage as HTMLElement | undefined;
        if (stage && window.ResizeObserver) {
          const ro = new ResizeObserver(() => this.fit());
          ro.observe(stage);
          ro.observe(this.$refs.pv as HTMLElement);
        }
      });
    },

    /* ---------- binding helpers used by the tab partials ---------- */
    get(this: Draft, k: string): unknown {
      return get(this.form, k);
    },
    toggle(this: Draft, k: string) {
      const on = !get(this.form, k);
      if (k === 'seo.index' && !on) {
        this.confirm({ title: 'Hide the whole site from search engines?', text: '<p>Google and Bing will drop every page over the next few days. Enquiries from search will stop.</p><p>Only do this for a site that isn’t ready to be found.</p>', ok: 'Hide from search engines', danger: true }, () => setp(this.form, k, false));
        return;
      }
      if (k === 'status.maint' && on) {
        this.confirm({ title: 'Turn on maintenance mode?', text: '<p>When you publish, visitors see only the maintenance message. Signed-in CMS users still see the full site.</p>', ok: 'Turn on', danger: true }, () => setp(this.form, k, true));
        return;
      }
      setp(this.form, k, on);
    },
    /** data-show: "key", "key=value", alternatives joined by |. */
    shows(this: Draft, cond: string): boolean {
      return cond.split('|').some(c => {
        const p = c.split('=');
        const v = get(this.form, p[0]);
        return p.length > 1 ? String(v) === p[1] : !!v;
      });
    },
    fieldError(this: Draft, k: string): string {
      return this.errors[k] || '';
    },
    pickerValue(this: Draft, k: string): string {
      const v = get(this.form, k);
      return okHex(v) ? hex6(v).toLowerCase() : '#000000';
    },
    setColour(this: Draft, k: string, v: string) {
      setp(this.form, k, v.toUpperCase());
      this.colourChanged(k);
    },
    hexTyped(this: Draft, k: string, e: Event) {
      let v = (e.target as HTMLInputElement).value.trim();
      if (v && v[0] !== '#') {
        v = '#' + v;
      }
      setp(this.form, k, v.toUpperCase());
      this.colourChanged(k);
    },
    colourChanged(this: Draft, k: string) {
      if (/^theme\.(primary|secondary|accent|page|surface|text|muted)$/.test(k)) {
        this.form.theme.palette = 'custom';
      }
    },
    /** An upload tile's image. */
    fileUrl(this: Draft, k: string): string {
      const f = get(this.form, 'files.' + k) as { url?: string } | null;
      return f?.url ? mediaUrl(f.url, cfg.website) : '';
    },
    /** The uploaded hero video's file name. */
    videoName(this: Draft): string {
      const f = this.form.files.videoFile as { url?: string } | null;
      return f?.url ? decodeURIComponent(f.url.split('/').pop() || '') : '';
    },
    /* The reference's upload tiles: Upload opens the file picker, Remove clears the draft's file (with Undo). */
    uploadClick(this: Draft, e: Event) {
      const t = e.target as HTMLElement;
      const up = t.closest<HTMLElement>('[data-up]');
      if (up) {
        this.$root.querySelector<HTMLInputElement>('[data-up-file="' + up.dataset.up + '"]')?.click();
        return;
      }
      const rm = t.closest<HTMLElement>('[data-up-remove]');
      if (!rm) {
        return;
      }
      const key = UPKEY[rm.dataset.upRemove as string], files = this.form.files, prev = clone(files[key]), prevIco = clone(files.ico);
      files[key] = null;
      if (key === 'fav') {
        files.ico = null;
      }
      this.toast(key === 'videoFile' ? 'Video removed from the draft.' : 'Image removed from the draft.', () => {
        this.form.files[key] = prev;
        if (key === 'fav') {
          this.form.files.ico = prevIco;
        }
      });
    },
    /* A picked file: the reference's size check here, then Livewire uploads it and the server checks the rest. */
    async uploadChange(this: Draft, e: Event) {
      const inp = e.target as HTMLInputElement;
      if (!inp.dataset || !inp.dataset.upFile) {
        return;
      }
      const id = inp.dataset.upFile, f = inp.files && inp.files[0], key = UPKEY[id];
      inp.value = '';
      if (!f || !key) {
        return;
      }
      const err = document.getElementById(id + '-err') as HTMLElement, tile = document.getElementById(id);
      const fail = (m: string) => {
        err.textContent = m;
        err.hidden = false;
        tile?.classList.add('is-error');
      };
      err.hidden = true;
      tile?.classList.remove('is-error');
      const max = UPLIMIT[key];
      if (f.size > max * 1024 * 1024) {
        fail('That file is ' + (f.size / 1048576).toFixed(1) + ' MB. The limit here is ' + max + ' MB.');
        return;
      }
      this.busy = true;
      try {
        await new Promise((done, failed) => this.$wire.upload('uploads.' + key, f, done, failed));
        const r = await this.$wire.storeUpload(key, this.revision);
        if (r.history) {
          this.history = r.history;
        }
        if (!r.ok) {
          fail(r.message);
          return;
        }
        this.revision = r.revision;
        const base = clone(this.saved ?? this.live);
        base.files = clone(r.files);
        this.saved = base;
        this.savedAt = nowTime();
        this.form.files[key] = clone(r.files[key]);
        if (key === 'fav') {
          this.form.files.ico = r.files.ico;
        }
        this.toast(r.message);
      } catch {
        fail(key === 'videoFile' ? 'MP4, muted, under 8 MB and 20 seconds.' : 'That file couldn’t be read as an image.');
      } finally {
        this.busy = false;
      }
    },
    swatch(this: Draft, k: string): string {
      const v = get(this.form, k);
      return okHex(v) ? String(v) : 'repeating-linear-gradient(45deg,#ddd 0 4px,#fff 4px 8px)';
    },
    touch(this: Draft, el: HTMLElement) {
      const k = el.dataset?.key;
      if (!k) {
        return;
      }
      this.touched[k] = true;
      const input = el as HTMLInputElement;
      if (/^integr\.(gsc|bing)$/.test(k) && /<meta/i.test(input.value)) {
        const m = input.value.match(/content=["']([^"']+)["']/i);
        if (m) {
          setp(this.form, k, m[1]);
          this.toast('We took the code out of the meta tag for you.');
        }
      }
      this.validate();
    },

    /* ---------- tabs ---------- */
    go(this: Draft, k: string, noFocus = false) {
      this.tab = k;
      store(TAB_KEY, k);
      if (location.hash !== '#' + k) {
        history.replaceState(null, '', '#' + k);
      }
      this.markNav();
      window.scrollTo(0, 0);
      this.pvOpen = null;
      this.sheet = false;
      this.$nextTick(() => {
        if (!noFocus) {
          document.getElementById('sec-' + k + '-h')?.focus({ preventScroll: true });
        }
        this.renderPreview();
        this.scrollPreview(k);
      });
    },
    markNav(this: Draft) {
      document.querySelectorAll<HTMLElement>('.side-subitem').forEach(b => {
        const k = (b.getAttribute('href') || '').split('#')[1];
        if (!k) {
          return;
        }
        const on = k === this.tab;
        b.classList.toggle('is-active', on);
        b.classList.toggle('is-changed', this.changedTabs(this.live).includes(k));
        b.classList.toggle('has-error', this.showAll && this.problems.some((p: Problem) => p.tab === k));
        if (on) {
          b.setAttribute('aria-current', 'page');
        } else {
          b.removeAttribute('aria-current');
        }
      });
    },
    scrollPreview(this: Draft, k: string) {
      const st = this.$refs.stage as HTMLElement | undefined;
      if (!st) {
        return;
      }
      const sel = ({ footer: '.pv-foot', contact: '.pv-foot', home: '.pv-hero', comp: '.pv-hero' } as Record<string, string>)[k];
      let t = 0;
      if (sel) {
        const el = (this.$refs.pv as HTMLElement).querySelector<HTMLElement>(sel);
        if (el) {
          t = el.offsetTop * (this.scale || 1) - (k === 'footer' || k === 'contact' ? 40 : 0);
        }
      }
      st.scrollTo({ top: t, behavior: 'smooth' });
    },

    /* ---------- dirty state ---------- */
    slice(this: Draft, s: Draft, tab: string): string {
      const own = cfg.owns[tab];
      const o: Draft = { v: {}, f: {} };
      own.keys.forEach(k => { o.v[k] = s[k]; });
      own.files.forEach(k => { o.f[k] = s.files?.[k] ?? null; });
      return JSON.stringify(o);
    },
    changedTabs(this: Draft, ref: Draft): string[] {
      return Object.keys(cfg.owns).filter(t => this.slice(this.form, t) !== this.slice(ref, t));
    },
    dirty(this: Draft): boolean {
      return this.changedTabs(this.live).length > 0;
    },
    isSaved(this: Draft): boolean {
      return !!this.saved && JSON.stringify(this.saved) === JSON.stringify(this.form);
    },
    statusText(this: Draft): string {
      const n = this.changedTabs(this.live).length;
      return n ? 'Draft · ' + n + ' section' + (n > 1 ? 's' : '') + ' changed' : 'Live · v' + this.published.version;
    },
    saveText(this: Draft): string {
      if (!this.dirty()) {
        return 'Published ' + this.published.when + ' by ' + this.published.who;
      }
      return this.isSaved() ? 'Draft saved ' + this.savedAt : 'Unsaved changes';
    },

    /* ---------- checks (the reference's validate()) ---------- */
    contrast(this: Draft) {
      const C = (k: string) => colour(this.form, this.live, k);
      const input = Object.fromEntries(COLOURS.map(k => [k, C(k)])) as Record<'primary' | 'accent' | 'secondary' | 'page' | 'surface' | 'text' | 'muted', string>;
      return contrastRows(input, {
        oHeader: override(this.form, 'oHeader') || null,
        oFooter: override(this.form, 'oFooter') || null,
        oLink: override(this.form, 'oLink') || null,
        footerBg: this.form.footer.bg,
        announce: !!this.form.header.announce,
        announceStyle: this.form.header.announceStyle,
      });
    },
    validate(this: Draft) {
      const errs: Problem[] = [];
      const warn: string[] = [];
      const fieldErrors: Record<string, string> = {};
      const d = this.form;
      this.$root.querySelectorAll('.set-section [data-key]').forEach((el: HTMLInputElement) => {
        if (el.type === 'radio' || el.type === 'checkbox' || el.type === 'color' || el.classList.contains('switch')) {
          return;
        }
        const sh = el.closest<HTMLElement>('[data-show]');
        if (sh && !this.shows(sh.dataset.show as string)) {
          return;
        }
        const k = el.dataset.key as string;
        const raw = get(d, k);
        const v = String(raw == null ? '' : raw);
        let m = '';
        if (el.hasAttribute('data-req') && !v.trim()) {
          m = labelOf(el) + ' is required';
        } else if (el.hasAttribute('data-hex') && !okHex(v)) {
          m = 'Use a hex colour like #9601EF';
        } else if (el.dataset.limit && v.length > +el.dataset.limit) {
          m = 'Keep it to ' + el.dataset.limit + ' characters (' + v.length + ' now)';
        } else if (RULES[k]) {
          m = RULES[k](v, d);
        } else if (SOCIAL[k] && v && (!/^https:\/\//.test(v) || v.indexOf(SOCIAL[k]) < 0)) {
          m = 'This doesn’t look like a ' + labelOf(el) + ' address — use the full https:// link';
        } else if (NUM[k] && (isNaN(+v) || +v < NUM[k][0] || +v > NUM[k][1])) {
          m = 'Use ' + NUM[k][0] + '–' + NUM[k][1] + ' px';
        }
        const show = !!m && (this.showAll || this.touched[k] || !/is required/.test(m));
        el.closest('.input')?.classList.toggle('is-error', show);
        if (show) {
          fieldErrors[k] = m;
        }
        if (m) {
          errs.push({ tab: tabOf(el), key: k, msg: m });
        }
      });
      d.menu.forEach((m: Draft) => {
        [m].concat(m.children).forEach((x: Draft) => {
          if (!String(x.label).trim()) {
            errs.push({ tab: 'header', menu: x.id, msg: 'A menu item has no label' });
          } else if (!urlOk(x.url)) {
            errs.push({ tab: 'header', menu: x.id, msg: '“' + x.label + '” needs a link starting with / or https://' });
          }
        });
      });
      if (d.menu.filter((m: Draft) => m.visible).length === 0) {
        warn.push('The main menu has no visible items.');
      }
      d.footer.cols.forEach((c: Draft, i: number) => {
        if (d.footer.layout === 'columns' && !String(c.heading).trim()) {
          errs.push({ tab: 'footer', msg: 'Footer column ' + (i + 1) + ' needs a heading' });
        }
        c.links.forEach((l: Draft) => {
          if (!String(l.label).trim() || !urlOk(l.url)) {
            errs.push({ tab: 'footer', msg: 'Footer link “' + (l.label || 'untitled') + '” needs text and a link starting with /' });
          }
        });
      });
      d.seo.redirects.forEach((x: Draft, i: number) => {
        const e = redirectProblem(d, x, i);
        if (e) {
          errs.push({ tab: 'seo', msg: 'Redirect ' + (i + 1) + ': ' + e });
        }
      });
      this.contrast().forEach((r: { ok: boolean; label: string; ratio: number; min: number }) => {
        if (!r.ok) {
          errs.push({ tab: r.label.indexOf('Footer') === 0 && override(d, 'oFooter') ? 'adv' : 'theme', msg: r.label + ' fails contrast (' + r.ratio.toFixed(1) + ' : 1, needs ' + r.min + ')' });
        }
      });
      if (!d.files.logo) {
        errs.push({ tab: 'brand', msg: 'Upload a main logo' });
      }
      if (d.integr.ga && d.integr.gtm) {
        warn.push('Both Google Analytics and Tag Manager are set — visits may be counted twice.');
      }
      if (!d.seo.index) {
        warn.push('The whole site will be hidden from search engines.');
      }
      if (d.status.maint) {
        warn.push('Maintenance mode is on — visitors will see only the maintenance message.');
      }
      if (d.footer.newsletter) {
        warn.push('The newsletter sign-up has no email provider connected yet.');
      }
      if (d.status.cookie && !d.integr.consentGate && (d.integr.ga || d.integr.gtm || d.integr.pixel)) {
        warn.push('Analytics will load before visitors give cookie consent.');
      }
      this.errors = fieldErrors;
      this.problems = errs;
      this.warnings = warn;
      return { errs, warn };
    },
    errorsTitle(this: Draft): string {
      return this.problems.length === 1 ? 'Fix 1 problem before publishing.' : 'Fix ' + this.problems.length + ' problems before publishing.';
    },
    tabName(k: string): string {
      return cfg.names[k] || k;
    },
    goToProblem(this: Draft, p: Problem) {
      this.go(p.tab, true);
      setTimeout(() => {
        if (p.menu) {
          this.openMenuId = p.menu;
          this.renderMenu();
        }
        const el = p.key ? this.$root.querySelector<HTMLElement>('.set-section [data-key="' + p.key + '"]:not([type=color])') : (p.menu ? document.getElementById('mk-l-' + p.menu) : null);
        if (el) {
          el.scrollIntoView({ block: 'center' });
          el.focus();
        }
      }, 30);
    },

    /* ---------- the parts the reference draws with innerHTML ---------- */
    refresh(this: Draft) {
      this.$nextTick(() => {
        this.validate();
        this.markNav();
        const root = this.$root as HTMLElement;
        root.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>('[data-limit]').forEach(el => {
          const c = el.id ? document.getElementById(el.id + '-count') : null;
          if (!c) {
            return;
          }
          const n = String(el.value || '').length, l = +(el.dataset.limit as string);
          c.textContent = n + ' / ' + l;
          c.classList.toggle('is-error', n > l);
        });
        const set = (id: string, text: string) => {
          const el = document.getElementById(id);
          if (el) {
            el.textContent = text;
          }
        };
        const d = this.form;
        set('copy-preview', String(d.footer.copyright).replace(/\{year\}/g, String(new Date().getFullYear())));
        set('pattern-preview', String(d.seo.pattern).replace(/\{page\}/g, 'About Us'));
        set('se-prev-t', d.seo.title || 'Title');
        set('se-prev-d', d.seo.desc || 'Description');
        set('hm-ov-v', d.home.overlay + '%');
        const noindex = document.getElementById('noindex-alert');
        if (noindex) {
          noindex.hidden = !!d.seo.index;
        }
        const ts = document.getElementById('type-sample');
        if (ts) {
          (ts.querySelector('.ts-h') as HTMLElement).style.cssText = "font-family:'" + d.brand.headFont + "',Arial,sans-serif;font-weight:" + d.brand.headWeight;
          (ts.querySelector('.ts-b') as HTMLElement).style.fontFamily = "'" + d.brand.bodyFont + "',Arial,sans-serif";
        }
        this.renderPalettes();
        this.renderContrast();
        this.renderDerived();
        this.renderBuilders();
        const demo = document.getElementById('btn-demo');
        if (demo) {
          const b = buttonDemo(d, this.live, cfg.icons);
          demo.className = b.className;
          demo.style.cssText = b.style;
          demo.innerHTML = b.html;
        }
        this.schedulePreview();
      });
    },
    palettes(this: Draft): Palette[] {
      return cfg.builtInPalettes.concat(this.form.palettes || []);
    },
    renderPalettes(this: Draft) {
      const box = document.getElementById('palettes');
      if (!box) {
        return;
      }
      const cur = this.form.theme.palette;
      const sw = (c: (k: string) => string) => '<span class="pal-sw">' + ['primary', 'accent', 'secondary', 'text', 'page'].map(k => '<i style="background:' + esc(c(k)) + '"></i>').join('') + '</span>';
      box.innerHTML = this.palettes().map((p: Palette) => '<button type="button" class="pal" role="radio" aria-checked="' + (cur === p.id) + '" data-pal="' + esc(p.id) + '">' + sw(k => p.c[k]) + '<strong>' + esc(p.name) + '</strong><small>' + esc(p.note) + '</small></button>').join('')
        + (cur === 'custom' ? '<div class="pal" aria-checked="true" role="radio" style="cursor:default">' + sw(k => colour(this.form, this.live, k)) + '<strong>Custom colours</strong><small>Not saved as a palette</small></div>' : '');
    },
    pickPalette(this: Draft, e: Event) {
      const b = (e.target as HTMLElement).closest<HTMLElement>('[data-pal]');
      if (!b) {
        return;
      }
      const p = this.palettes().find((x: Palette) => x.id === b.dataset.pal) as Palette;
      const prev = clone(this.form.theme);
      Object.keys(p.c).forEach(k => { this.form.theme[k] = p.c[k]; });
      this.form.theme.palette = p.id;
      this.toast('Palette “' + p.name + '” applied to the draft.', () => { this.form.theme = prev; });
      this.$nextTick(() => document.querySelector<HTMLElement>('[data-pal="' + p.id + '"]')?.focus());
    },
    savePalette(this: Draft) {
      const n = this.palettes().length + 1;
      this.confirm({ title: 'Save these colours as a palette', text: '<div class="field"><label class="label" for="pal-name">Palette name</label><label class="input"><input id="pal-name" maxlength="28" value="Palette ' + n + '"></label></div>', ok: 'Save palette', focus: 'pal-name' }, () => {
        const name = ((document.getElementById('pal-name') as HTMLInputElement).value || '').trim() || 'Palette ' + n;
        const id = 'x' + Math.random().toString(36).slice(2, 8);
        const c: Record<string, string> = {};
        COLOURS.forEach(k => { c[k] = colour(this.form, this.live, k); });
        const x = new Date();
        const today = x.getDate() + ' ' + ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][x.getMonth()] + ' ' + x.getFullYear();
        this.form.palettes = (this.form.palettes || []).concat([{ id, name, note: 'Saved by ' + cfg.me + ' · ' + today, c }]);
        this.form.theme.palette = id;
        this.toast('Palette “' + name + '” saved. Everyone with access can use it.');
      });
    },
    renderContrast(this: Draft) {
      const body = document.querySelector('#contrast tbody');
      if (!body) {
        return;
      }
      body.innerHTML = this.contrast().map((r: { label: string; note: string | null; fg: string; bg: string; ratio: number; ok: boolean; min: number }) => '<tr><td>' + esc(r.label) + (r.note ? '<br><span class="hint">' + esc(r.note) + '</span>' : '') + '</td><td><span class="sample" data-sample="Aa" aria-hidden="true" style="color:' + r.fg + ';background:' + r.bg + '"></span></td><td class="ratio">' + r.ratio.toFixed(1) + ' : 1</td><td><span class="' + (r.ok ? 'pass' : 'fail') + '">' + (r.ok ? icon(cfg.icons, 'check') + (r.min === 3 ? ' AA large' : ' AA') : icon(cfg.icons, 'x') + ' Fails') + '</span></td></tr>').join('');
    },
    renderDerived(this: Draft) {
      const box = document.getElementById('derived');
      if (!box) {
        return;
      }
      const p = colour(this.form, this.live, 'primary');
      const x = hex6(p);
      const ring = 'rgba(' + parseInt(x.slice(1, 3), 16) + ',' + parseInt(x.slice(3, 5), 16) + ',' + parseInt(x.slice(5, 7), 16) + ',0.35)';
      const items: Array<[string, string]> = [['Hover', mix(p, '#000000', 0.12)], ['Pressed', mix(p, '#000000', 0.24)], ['Soft', mix(p, '#FFFFFF', 0.88)], ['Focus ring', ring], ['Disabled', mix(p, '#FFFFFF', 0.55)], ['Dark mode', mix(p, '#FFFFFF', 0.4)]];
      box.innerHTML = items.map(i => '<span class="dv"><i style="background:' + i[1] + '"></i><b>' + i[0] + '</b>' + (i[1][0] === '#' ? i[1] : '35% Primary') + '</span>').join('');
    },

    /* ---------- preview ---------- */
    schedulePreview(this: Draft) {
      cancelAnimationFrame(this.raf);
      this.raf = requestAnimationFrame(() => this.renderPreview());
    },
    renderPreview(this: Draft) {
      const pv = this.$refs.pv as HTMLElement | undefined;
      if (!pv || (!this.previewing && pv.innerHTML)) {
        return;
      }
      if (this.form.theme.dark === 'light' && this.pvMode === 'dark') {
        this.pvMode = 'light';
      }
      const out = preview(this.form, { live: this.live, dark: this.pvMode === 'dark', dev: this.dev, open: this.pvOpen, sheet: this.sheet, logo: cfg.logo, hero: cfg.hero, icons: cfg.icons, year: new Date().getFullYear(), website: cfg.website });
      pv.style.cssText = out.style;
      pv.className = out.className;
      pv.innerHTML = out.html;
      const dd = pv.querySelector<HTMLElement>('.pv-dd');
      const a = this.pvOpen ? pv.querySelector<HTMLElement>('[data-pvm="' + this.pvOpen + '"]') : null;
      if (dd && a) {
        dd.style.left = (a.offsetLeft - 8) + 'px';
      }
      this.fit();
    },
    fit(this: Draft) {
      const st = this.$refs.stage as HTMLElement, sz = this.$refs.sizer as HTMLElement, vp = this.$refs.viewport as HTMLElement, pv = this.$refs.pv as HTMLElement;
      if (!st || !st.clientWidth) {
        return;
      }
      const w = DEVICE_WIDTHS[this.dev as keyof typeof DEVICE_WIDTHS];
      const avail = st.clientWidth - (this.dev === 'desktop' ? 0 : 32);
      this.scale = Math.min(1, avail / w);
      vp.style.width = w + 'px';
      vp.style.transform = 'scale(' + this.scale + ')';
      sz.style.width = Math.floor(w * this.scale) + 'px';
      sz.style.height = Math.ceil(pv.offsetHeight * this.scale) + 'px';
      st.classList.toggle('is-small', this.dev !== 'desktop');
      const size = document.getElementById('pv-size');
      if (size) {
        size.textContent = w + ' px · shown at ' + Math.round(this.scale * 100) + '%';
      }
    },
    setDevice(this: Draft, d: keyof typeof DEVICE_WIDTHS) {
      this.dev = d;
      this.sheet = false;
      this.renderPreview();
      (this.$refs.stage as HTMLElement).scrollTop = 0;
    },
    setMode(this: Draft, m: 'light' | 'dark') {
      this.pvMode = m;
      this.renderPreview();
    },
    previewClick(this: Draft, e: Event) {
      e.preventDefault();
      const t = e.target as HTMLElement;
      const m = t.closest<HTMLElement>('[data-pvm]');
      if (m) {
        this.pvOpen = this.pvOpen === m.dataset.pvm ? null : m.dataset.pvm;
        this.renderPreview();
        return;
      }
      if (t.closest('[data-pvsheet]')) {
        this.sheet = !this.sheet;
        (this.$refs.pv as HTMLElement).classList.toggle('show-sheet', this.sheet);
        if (this.sheet) {
          (this.$refs.stage as HTMLElement).scrollTop = 0;
        }
      }
    },
    togglePreview(this: Draft) {
      this.previewing = !this.previewing;
      store(PREVIEW_KEY, this.previewing ? '1' : '0');
      if (this.previewing) {
        this.$nextTick(() => this.schedulePreview());
      }
    },

    /* ---------- dialog and toast ---------- */
    confirm(this: Draft, o: DialogOptions, cb: (() => void) | null) {
      this.dialogCb = cb;
      this.dialogOpener = document.activeElement as HTMLElement;
      this.dialog = { open: true, danger: false, alert: false, ...o };
      this.$nextTick(() => {
        const ok = this.$refs.dlgOk as HTMLElement, cancel = this.$refs.dlgCancel as HTMLElement;
        (o.focus ? document.getElementById(o.focus) : o.alert ? ok : cancel)?.focus();
      });
    },
    closeDialog(this: Draft, run: boolean) {
      const cb = this.dialogCb;
      this.dialogCb = null;
      this.dialog.open = false;
      if (run && cb) {
        cb();
      }
      if (this.dialogOpener?.isConnected) {
        this.dialogOpener.focus();
      }
    },
    toast(this: Draft, msg: string, undo?: () => void) {
      this.toastText = msg;
      this.undoFn = undo || null;
      this.toastShown = true;
      clearTimeout(this.toastTimer);
      this.toastTimer = window.setTimeout(() => {
        this.toastShown = false;
        this.undoFn = null;
      }, undo ? 7000 : 4500);
    },
    undo(this: Draft) {
      if (this.undoFn) {
        const f = this.undoFn;
        this.undoFn = null;
        f();
        this.toast('Undone.');
      }
    },

    /* ---------- actions ---------- */
    async save(this: Draft) {
      this.busy = true;
      try {
        const r = await this.$wire.save(clone(this.form), this.revision);
        if (r.history) {
          this.history = r.history;
        }
        if (!r.ok) {
          this.toast(r.message);
          return;
        }
        this.revision = r.revision;
        this.saved = clone(this.form);
        this.savedAt = nowTime();
        this.markNav();
        this.toast('Draft saved. Only CMS users can see it in the preview.');
      } finally {
        this.busy = false;
      }
    },
    async reset(this: Draft, tab: string) {
      const prev = clone(this.form);
      const r = await this.$wire.resetTab(tab);
      if (r.history) {
        this.history = r.history;
      }
      if (!r.ok) {
        this.toast(r.message);
        return;
      }
      this.revision = r.revision;
      const own = cfg.owns[tab];
      const base = clone(this.saved ?? this.live);
      own.keys.forEach(k => { this.form[k] = clone(r.defaults.values[k]); base[k] = clone(r.defaults.values[k]); });
      own.files.forEach(k => { this.form.files[k] = clone(r.defaults.files[k] ?? null); base.files[k] = clone(r.defaults.files[k] ?? null); });
      this.saved = base;
      this.savedAt = nowTime();
      this.openMenuId = null;
      this.pvOpen = null;
      this.toast(cfg.names[tab] + ' reset to the defaults in the draft.', () => { this.form = prev; });
    },
    /** The reference's Publish: check everything, confirm, then save and publish on the server. */
    publish(this: Draft) {
      this.showAll = true;
      const v = this.validate();
      this.markNav();
      if (v.errs.length) {
        this.showProblems();
        return;
      }
      this.errorsShown = false;
      const ch = this.changedTabs(this.live);
      const n = this.nextVersion;
      this.confirm({
        title: 'Publish site settings?',
        text: '<p>These changes go live on every page within a minute. The website cache is cleared automatically.</p><p><strong>Changed:</strong> ' + ch.map((g: string) => esc(cfg.names[g])).join(', ') + '</p>' + (v.warn.length ? '<div class="alert alert-warning"><div class="alert-body"><strong>Please check</strong><ul>' + v.warn.map((w: string) => '<li>' + esc(w) + '</li>').join('') + '</ul></div></div>' : ''),
        ok: 'Publish v' + n,
      }, async () => {
        this.busy = true;
        try {
          const r = await this.$wire.publish(clone(this.form), this.revision);
          if (r.history) {
            this.history = r.history;
          }
          if (!r.ok) {
            if (r.revision !== undefined) {
              this.revision = r.revision;
              this.saved = clone(this.form);
              this.savedAt = nowTime();
            }
            if (r.problems) {
              this.problems = r.problems.map((p: { tab: string; field: string | null; message: string }) => ({
                tab: p.tab,
                key: p.field && !p.field.startsWith('menu.') ? p.field : undefined,
                menu: p.field && p.field.startsWith('menu.') ? p.field.slice(5) : undefined,
                msg: p.message,
              }));
              this.showProblems();
            } else {
              this.toast(r.message);
            }
            return;
          }
          this.live = clone(this.form);
          this.saved = null;
          this.revision = r.revision;
          this.published = { version: r.version, when: r.when, who: r.who };
          this.nextVersion = r.version + 1;
          this.showAll = false;
          this.touched = {};
          this.markNav();
          this.toast('Published v' + r.version + '. The website updates within a minute.');
        } finally {
          this.busy = false;
        }
      });
    },
    showProblems(this: Draft) {
      this.errorsShown = true;
      this.$nextTick(() => {
        document.getElementById('errors')?.focus();
        window.scrollTo(0, 0);
      });
    },
    async clearCache(this: Draft, b: HTMLButtonElement) {
      const label = b.lastChild as Text;
      b.disabled = true;
      label.textContent = ' Clearing…';
      try {
        const r = await this.$wire.clearCache();
        if (r.history) {
          this.history = r.history;
        }
        this.toast(r.message);
      } finally {
        b.disabled = false;
        label.textContent = ' Clear cache now';
      }
    },
    /* ---------- History & backups ---------- */
    restore(this: Draft, v: HistoryVersion) {
      this.confirm({ title: 'Restore v' + v.n + ' into the draft?', text: '<p>The draft will match v' + v.n + ' (' + esc(v.when) + '). Nothing changes on the website until you publish.</p>', ok: 'Restore into draft' }, async () => {
        const prev = clone(this.form);
        const r = await this.$wire.restore(v.id);
        if (r.history) {
          this.history = r.history;
        }
        this.takeDraft(r.form, r.revision);
        this.toast(r.message, () => { this.form = prev; });
      });
    },
    async exportSettings(this: Draft) {
      const r = await this.$wire.export(clone(this.form));
      if (r.history) {
        this.history = r.history;
      }
      if (!r.ok) {
        this.toast(r.message);
        return;
      }
      const blob = new Blob([JSON.stringify(r.document, null, 2)], { type: 'application/json' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = r.name;
      document.body.appendChild(a);
      try {
        a.click();
      } catch {
        // Some embedded browsers refuse downloads; the toast still says what was made.
      }
      a.remove();
      setTimeout(() => URL.revokeObjectURL(a.href), 2000);
      this.toast('Downloaded ' + r.name + '.');
    },
    importSettings(this: Draft, input: HTMLInputElement) {
      const f = input.files?.[0];
      input.value = '';
      if (!f) {
        return;
      }
      const refuse = (why: string[]) => this.confirm({ title: 'This file can’t be imported', text: '<ul>' + why.map(w => '<li>' + esc(w) + '</li>').join('') + '</ul><p>Nothing was changed.</p>', ok: 'OK', alert: true }, null);
      if (f.size > IMPORT_LIMIT) {
        refuse(['This file is over 1 MB. Settings files are much smaller — check you picked the right one.']);
        return;
      }
      const rd = new FileReader();
      rd.onload = async () => {
        const r = await this.$wire.import(String(rd.result), f.name);
        if (r.history) {
          this.history = r.history;
        }
        if (!r.ok) {
          refuse(r.errors);
          return;
        }
        const prev = clone(this.form);
        this.takeDraft(r.form, r.revision);
        const ch = this.changedTabs(prev);
        this.toast('Imported ' + f.name + ': ' + ch.length + ' section(s) changed in the draft.', () => { this.form = prev; });
      };
      rd.readAsText(f);
    },
    /** The stored draft, as restore and import left it, into the page. */
    takeDraft(this: Draft, form: Draft, revision: number) {
      this.form = clone(form);
      this.saved = clone(form);
      this.savedAt = nowTime();
      this.revision = revision;
      this.openMenuId = null;
      this.pvOpen = null;
    },
    discard(this: Draft) {
      this.confirm({ title: 'Discard the draft?', text: '<p>All unpublished changes in ' + this.changedTabs(this.live).length + ' section(s) will be lost. The live site isn’t affected.</p>', ok: 'Discard changes', danger: true }, async () => {
        const prev = clone(this.form);
        const r = await this.$wire.discard(this.revision);
        if (r.history) {
          this.history = r.history;
        }
        if (!r.ok) {
          this.toast(r.message);
          return;
        }
        this.revision = r.revision;
        this.form = clone(this.live);
        this.saved = null;
        this.openMenuId = null;
        this.pvOpen = null;
        this.toast('Draft discarded.', () => { this.form = prev; });
      });
    },
  };
}

/** loadFont(): the chosen Google font, so the type sample and the preview show it. */
const loaded: Record<string, boolean> = { Sora: true, Manrope: true };
function loadFont(f: string): void {
  if (!f || loaded[f]) {
    return;
  }
  loaded[f] = true;
  const l = document.createElement('link');
  l.rel = 'stylesheet';
  l.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(f).replace(/%20/g, '+') + ':wght@400;600;700;800&display=swap';
  document.head.appendChild(l);
}

function labelOf(el: HTMLElement): string {
  const aria = el.getAttribute('aria-label');
  if (aria) {
    return aria.replace(/ picker$/, '');
  }
  const l = el.closest('.field')?.querySelector('.label');
  return l ? (l.textContent || '').replace(/\*|\(optional.*\)/g, '').trim() : (el.dataset.key as string);
}

function tabOf(el: HTMLElement): string {
  return el.closest<HTMLElement>('[data-sec]')?.dataset.sec || 'theme';
}

export { footerBg };
