// Navigation (GET /navigation) from the shared header, mega menu and footer of reference/website.
// Every page carries the same chrome; the 404 page is used as the source.
import { loadPage, txt } from './dom.ts';

export type NavLink = { label: string; href: string };
export type NavItem = { label: string; href: string; display: 'link' | 'mega'; newTab: boolean; children: NavLink[] };
export type Navigation = {
  header: { items: NavItem[] };
  megaMenu: {
    pillars: { label: string; tagline: string; href: string; children: NavLink[] }[];
    note: string;
    allServices: NavLink;
  };
  footer: { columns: { heading: string; links: NavLink[] }[] };
  legal: NavLink[];
};

const SOURCE = 'gigastack-technology-404.html';
const PREFIX = 'gigastack-technology-';
const SERVICE = `${PREFIX}service-`;

let pillarOf: Map<string, string> | null = null;
let pillars: Set<string> | null = null;

/** Sub-service slug -> pillar slug, read from the mega menu. */
function servicesTree() {
  if (!pillarOf || !pillars) {
    pillarOf = new Map();
    pillars = new Set();
    const doc = loadPage(SOURCE);
    for (const col of doc.querySelectorAll('.site-header .mega-col')) {
      const pillar = slug(col.querySelector('a.mega-title')!.getAttribute('href')!, SERVICE);
      pillars.add(pillar);
      for (const a of col.querySelectorAll('.mega-list a')) pillarOf.set(slug(a.getAttribute('href')!, SERVICE), pillar);
    }
  }
  return { pillarOf, pillars };
}

function slug(file: string, prefix: string): string {
  if (!file.startsWith(prefix) || !file.endsWith('.html')) throw new Error(`Not a ${prefix}*.html file: ${file}`);
  return file.slice(prefix.length, -'.html'.length);
}

const FIXED: Record<string, string> = {
  home: '/',
  'thank-you': '/contact/thank-you',
  '404': '/404',
};

/** Website route for a reference/website file name (or a same-site href to one). */
export function routeFor(file: string): string {
  const name = slug(file.split('#')[0], PREFIX);
  if (FIXED[name]) return FIXED[name];
  if (name.startsWith('service-')) {
    const s = name.slice('service-'.length);
    const { pillarOf, pillars } = servicesTree();
    if (pillars.has(s)) return `/services/${s}`;
    const p = pillarOf.get(s);
    if (!p) throw new Error(`Service page not in the mega menu: ${file}`);
    return `/services/${p}/${s}`;
  }
  if (name.startsWith('case-study-')) return `/case-studies/${name.slice('case-study-'.length)}`;
  if (name.startsWith('insight-')) return `/insights/${name.slice('insight-'.length)}`;
  return `/${name}`;
}

/** Same-site hrefs become routes; mailto:, tel: and absolute URLs are kept. */
export function hrefFor(href: string): string {
  return href.startsWith(PREFIX) ? routeFor(href) : href;
}

const link = (a: Element): NavLink => ({ label: txt(a), href: hrefFor(a.getAttribute('href')!) });

export function extractNavigation(): Navigation {
  const doc = loadPage(SOURCE);
  const nav = doc.querySelector('.site-header nav.nav')!;

  const items: NavItem[] = [];
  for (const el of nav.children) {
    if (el.matches('.nav-item.has-menu')) {
      const a = el.querySelector(':scope > a')!;
      items.push({ ...link(a), display: 'mega', newTab: false, children: [] });
    } else if (el.matches('a')) {
      items.push({ ...link(el), display: 'link', newTab: el.getAttribute('target') === '_blank', children: [] });
    }
  }

  const mega = nav.querySelector('.mega')!;
  const pillarList = [...mega.querySelectorAll('.mega-col')].map((col) => {
    const title = col.querySelector('a.mega-title')!;
    return {
      label: txt(title.querySelector('strong')),
      tagline: txt(title.querySelector('.mega-desc')),
      href: hrefFor(title.getAttribute('href')!),
      children: [...col.querySelectorAll('.mega-list a')].map(link),
    };
  });

  const footer = doc.querySelector('footer.site-footer')!;
  const columns = [...footer.querySelectorAll('.footer-grid > div')]
    .filter((d) => d.querySelector('h4') && [...d.querySelectorAll('a')].every((a) => a.getAttribute('href')!.startsWith(PREFIX)))
    .map((d) => ({ heading: txt(d.querySelector('h4')), links: [...d.querySelectorAll('a')].map(link) }));

  return {
    header: { items },
    megaMenu: {
      pillars: pillarList,
      note: txt(mega.querySelector('.mega-foot-text')),
      allServices: link(mega.querySelector('.mega-foot-actions a.link')!),
    },
    footer: { columns },
    legal: [...footer.querySelectorAll('.footer-base a')].map(link),
  };
}

/** Navigation has no page of its own; the 404 page's h1 lives in the settings fixture. */
export function fixtureFor(_file: string): string | null {
  return null;
}
