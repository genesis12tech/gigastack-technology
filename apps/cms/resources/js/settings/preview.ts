/*
| Site Settings live preview (FR-C15): the reference's vars(), renderPreview() and renderBtnDemo(), ported from
| reference/cms/gigastack-technology-site-settings.html. Pure functions of the draft: the Alpine component
| writes what they return into the preview frame, so typing never waits on the server.
*/
import { mix, onColour } from '../theme.ts';

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export type Draft = Record<string, any>;

export type PreviewContext = {
  /** The published settings: an invalid colour in the draft falls back to the live one. */
  live: Draft;
  dark: boolean;
  dev: 'desktop' | 'tablet' | 'mobile';
  /** The menu item whose dropdown is open (desktop only). */
  open: string | null;
  sheet: boolean;
  /** The reference's DATA.logo and DATA.hero: shown while the draft has no image of its own. */
  logo: string;
  hero: string;
  icons: Record<string, string>;
  year: number;
  /** The website's address: payload media are website paths (/images/…) until the media library stores them. */
  website: string;
};

export const DEVICE_WIDTHS = { desktop: 1280, tablet: 768, mobile: 390 } as const;

export function esc(s: unknown): string {
  return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c] as string);
}

export function okHex(v: unknown): boolean {
  return /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(String(v ?? '').trim());
}

export function hex6(v: unknown): string {
  let s = String(v).trim();
  if (s.length === 4) {
    s = '#' + s[1] + s[1] + s[2] + s[2] + s[3] + s[3];
  }
  return s.toUpperCase();
}

function rgba(h: string, a: number): string {
  const x = hex6(h);
  return 'rgba(' + parseInt(x.slice(1, 3), 16) + ',' + parseInt(x.slice(3, 5), 16) + ',' + parseInt(x.slice(5, 7), 16) + ',' + a + ')';
}

export function icon(icons: Record<string, string>, name: string, cls = 'icon-sm'): string {
  const p = icons[name];
  return p ? '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="' + cls + '">' + p + '</svg>' : '';
}

/** C(k): the draft's colour, or the live one while the draft's is half-typed. */
export function colour(draft: Draft, live: Draft, k: string): string {
  const v = draft.theme[k];
  return okHex(v) ? hex6(v) : hex6(live.theme[k]);
}

/** OVC(k): an Advanced › Component override, or '' when unset or invalid. */
export function override(draft: Draft, k: string): string {
  const v = draft.adv[k];
  return okHex(v) ? hex6(v) : '';
}

export function footerBg(draft: Draft, live: Draft): string {
  return override(draft, 'oFooter') || ({ dark: '#141421', light: mix(colour(draft, live, 'page'), '#000000', 0.03), brand: colour(draft, live, 'primary') } as Record<string, string>)[draft.footer.bg];
}

/** The reference's adv.css rule: the custom CSS only reaches the preview once it is clean. */
export function cssProblem(v: string): string {
  if (!v.trim()) {
    return '';
  }
  if (/<\/?[a-z]/i.test(v)) {
    return 'Remove HTML tags — only CSS is allowed here';
  }
  const o = (v.match(/\{/g) || []).length;
  const c = (v.match(/\}/g) || []).length;
  return o !== c ? 'Check your braces: ' + o + ' “{” and ' + c + ' “}”' : '';
}

export function vars(draft: Draft, live: Draft, dark: boolean): Record<string, string> {
  const C = (k: string) => colour(draft, live, k);
  const b = draft.brand;
  let p = C('primary'), pg = C('page'), sf = C('surface'), tx = C('text'), mu = C('muted');
  const ac = C('accent'), se = C('secondary');
  if (dark) {
    p = mix(p, '#FFFFFF', 0.4);
    pg = '#0F0F1A';
    sf = '#1A1A2B';
    tx = '#ECEDF3';
    mu = '#A3A6B5';
  }
  const on = onColour(p);
  const border = dark ? '#2C2C40' : mix(sf, tx, 0.13);
  const R = ({ sharp: 4, soft: 10, round: 18 } as Record<string, number>)[b.radius];
  const base = +b.base || 16, sc = +b.scale || 1.25;
  const sh = ({ none: 'none', subtle: '0 1px 2px rgba(20,20,33,.06),0 6px 18px rgba(20,20,33,.06)', raised: '0 2px 4px rgba(20,20,33,.08),0 18px 40px rgba(20,20,33,.14)' } as Record<string, string>)[b.shadow];
  const dens = ({ compact: 0.8, comfortable: 1, spacious: 1.2 } as Record<string, number>)[b.density];
  const space = ({ s: 64, m: 96, l: 128 } as Record<string, number>)[draft.home.space] * dens;
  const fb = dark && draft.footer.bg !== 'brand' ? '#0A0A12' : footerBg(draft, live);
  const comp = draft.comp;

  return {
    '--pv-primary': p, '--pv-primary-hover': mix(p, '#000000', 0.12), '--pv-primary-active': mix(p, '#000000', 0.24),
    '--pv-primary-soft': dark ? mix(p, sf, 0.82) : mix(p, '#FFFFFF', 0.88), '--pv-primary-border': mix(p, sf, 0.55), '--pv-primary-dark': mix(C('primary'), '#FFFFFF', 0.4),
    '--pv-ring': rgba(p, 0.3), '--pv-on-primary': on, '--pv-accent': ac,
    '--pv-accent-soft': dark ? mix(ac, sf, 0.8) : mix(ac, '#FFFFFF', 0.9), '--pv-accent-text': dark ? mix(ac, '#FFFFFF', 0.35) : mix(ac, '#000000', 0.3),
    '--pv-gradient': 'linear-gradient(90deg,' + ac + ',' + mix(ac, C('primary'), 0.5) + ',' + C('primary') + ',' + mix(C('primary'), se, 0.5) + ',' + se + ')',
    '--pv-gradient-text': 'linear-gradient(90deg,' + ac + ',' + p + ')',
    '--pv-wash': dark ? 'linear-gradient(135deg,#17142A,#0F1A24)' : 'linear-gradient(135deg,' + mix(C('primary'), '#FFFFFF', 0.96) + ',' + mix(se, '#FFFFFF', 0.93) + ')',
    '--pv-page': pg, '--pv-surface': sf, '--pv-sunken': dark ? '#141424' : mix(pg, '#000000', 0.025), '--pv-text': tx, '--pv-muted': mu, '--pv-border': border,
    '--pv-card-border': (!dark && override(draft, 'oCard')) || border,
    '--pv-header': (!dark && override(draft, 'oHeader')) || sf, '--pv-link': (!dark && override(draft, 'oLink')) || p, '--pv-success': '#1F9D55',
    '--pv-footer': fb, '--pv-footer-text': onColour(fb), '--pv-footer-line': onColour(fb) === '#FFFFFF' ? 'rgba(255,255,255,.16)' : 'rgba(20,20,33,.14)',
    '--pv-radius': R + 'px', '--pv-btn-radius': comp.btnRadius === 'pill' ? '999px' : R + 'px', '--pv-shadow': dark && sh !== 'none' ? '0 1px 2px rgba(0,0,0,.4)' : sh,
    '--pv-head-font': "'" + b.headFont + "',Arial,sans-serif", '--pv-body-font': "'" + b.bodyFont + "',Arial,sans-serif", '--pv-head-weight': String(b.headWeight),
    '--pv-h1': b.h1d + 'px', '--pv-h1-t': b.h1t + 'px', '--pv-h1-m': b.h1m + 'px', '--pv-body': b.bodyd + 'px', '--pv-body-t': b.bodyt + 'px', '--pv-body-m': b.bodym + 'px',
    '--pv-h2': Math.round(base * Math.pow(sc, 4)) + 'px', '--pv-h3': Math.round(base * Math.pow(sc, 2)) + 'px', '--pv-space': Math.round(space) + 'px',
    '--pv-header-h': draft.header.height + 'px', '--pv-container': draft.home.container + 'px', '--pv-btn-h': (comp.btnSize === 'large' ? 56 : 48) + 'px',
    '--pv-input-bg': comp.inputStyle === 'filled' ? (dark ? '#141424' : mix(pg, '#000000', 0.04)) : sf,
    '--pv-input-border': comp.inputStyle === 'filled' ? 'transparent' : (dark ? '#3A3A52' : mix(sf, tx, 0.3)),
    '--pv-ann-bg': ({ gradient: 'linear-gradient(90deg,' + ac + ',' + C('primary') + ',' + se + ')', brand: C('primary'), dark: '#141421' } as Record<string, string>)[draft.header.announceStyle],
    '--pv-mega-cols': '3', '--pv-foot-cols': '3', '--pv-container-pad': '40',
  };
}

export function styleText(v: Record<string, string>): string {
  return Object.keys(v).map(k => k + ':' + v[k]).join(';');
}

function btnCls(draft: Draft, kind: string): string {
  return 'pv-btn pv-btn-' + (kind === 'primary' ? (draft.comp.btnStyle === 'gradient' ? 'gradient' : 'solid') : kind);
}

/** renderBtnDemo(): the Buttons, forms & components tab's sample. */
export function buttonDemo(draft: Draft, live: Draft, icons: Record<string, string>): { className: string; style: string; html: string } {
  const c = draft.comp;
  const b = (k: string) => btnCls(draft, k);
  return {
    className: 'btn-demo pv h-' + c.btnHover + (c.labelPos === 'floating' ? ' pv-float' : ''),
    style: styleText(vars(draft, live, false)) + ';container-type:normal;box-shadow:none;width:100%',
    html: '<div style="display:flex;flex-wrap:wrap;gap:12px;width:100%"><a class="' + b('primary') + '">Primary</a><a class="pv-btn pv-btn-ghost">Secondary</a><a class="pv-btn pv-btn-outline">Outline</a><a class="' + b('primary') + ' is-focus">Focused</a><a class="' + b('primary') + ' is-disabled" aria-disabled="true">Disabled</a></div>'
      + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;width:100%;margin-top:8px"><label class="pv-field"><span>Full name</span><span class="pv-input is-focus">Alex Morgan</span></label><label class="pv-field"><span>Email address</span><span class="pv-input is-err">&nbsp;</span><span class="pv-err">' + esc(c.required) + '</span></label></div>'
      + '<div class="pv-ok" style="margin:4px 0 0;max-width:none;width:100%">' + icon(icons, 'circle-check') + '<span>' + esc(c.success) + '</span></div><div class="pv-ok" style="margin:0;max-width:none;width:100%;background:#FDECEC;color:#9B1C22;border-color:#F3C1C4">' + icon(icons, 'circle-alert') + '<span>' + esc(c.error) + '</span></div>',
  };
}

/** MediaUrl::to(): a website path loads from the website. */
export function mediaUrl(url: string, website: string): string {
  return url.startsWith('/') && !url.startsWith('//') ? website.replace(/\/+$/, '') + url : url;
}

function srcOf(file: unknown, fallback: string, website: string): string {
  const url = file && typeof file === 'object' ? (file as { url?: string }).url : null;
  return url ? mediaUrl(url, website) : fallback;
}

/** renderPreview(): the website's homepage as the draft would show it. */
export function preview(draft: Draft, ctx: PreviewContext): { className: string; style: string; html: string } {
  const I = (n: string) => icon(ctx.icons, n);
  const v = vars(draft, ctx.live, ctx.dark);
  const h = draft.header, f = draft.footer, c = draft.contact, hm = draft.home;
  const logo = srcOf(draft.files.logo, ctx.logo, ctx.website);
  const btn = (k: string) => btnCls(draft, k);
  const className = 'pv h-' + draft.comp.btnHover + (draft.status.underline ? ' pv-underline' : '') + (ctx.sheet ? ' show-sheet' : '') + (draft.comp.labelPos === 'floating' ? ' pv-float' : '');
  const style = styleText(v);
  let x = '';

  if (draft.adv.css && !cssProblem(draft.adv.css)) {
    x += '<style>@scope (#pv){' + String(draft.adv.css).replace(/<\/style/gi, '') + '}</style>';
  }
  if (draft.status.maint) {
    x += '<div class="pv-maint"><img src="' + esc(logo) + '" alt=""><h1 class="pv-h2">We’ll be right back</h1><p>' + esc(draft.status.maintMsg) + '</p>' + (draft.status.maintUntil ? '<p><strong>Expected back: ' + esc(draft.status.maintUntil) + '</strong></p>' : '') + '<span class="pv-tag">Maintenance mode — what visitors will see</span></div>';
    return { className, style, html: x };
  }

  const showAnn = h.announce && String(h.announceText).trim();
  if (showAnn) {
    x += '<div class="pv-ann"><span>' + esc(h.announceText) + '</span>' + (h.announceLink ? '<a href="#">Find out more</a>' : '') + (h.announceDismiss ? '<span class="pv-x">' + I('x') + '</span>' : '') + '</div>';
  }
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  const vis: any[] = draft.menu.filter((m: Draft) => m.visible);
  const open = ctx.dev !== 'desktop' ? null : vis.filter(m => m.id === ctx.open && m.children.some((k: Draft) => k.visible))[0];
  const navH = vis.map(m => {
    const k = m.children.filter((q: Draft) => q.visible);
    return '<a href="#" data-pvm="' + esc(m.id) + '"' + (open === m ? ' class="is-current"' : '') + '>' + esc(m.label) + (k.length ? I('chevron-down') : '') + '</a>';
  }).join('');
  let mega = '';
  if (open) {
    const kids = open.children.filter((q: Draft) => q.visible);
    mega = open.display === 'mega'
      ? '<div class="pv-mega"><div class="pv-wrap"><div class="pv-mega-grid" style="--pv-mega-cols:' + esc(open.cols ?? 3) + '">' + kids.map((k: Draft) => '<a href="#"><b>' + esc(k.label) + '</b>' + (k.desc ? '<span>' + esc(k.desc) + '</span>' : '') + '</a>').join('') + '</div></div></div>'
      : '<div class="pv-dd" style="left:var(--pv-dd-left,40%)">' + kids.map((k: Draft) => '<a href="#">' + esc(k.label) + '</a>').join('') + '</div>';
  }
  x += '<header class="pv-head l-' + esc(h.layout) + (open ? (open.display === 'mega' ? ' show-mega' : ' show-dd') : '') + (h.transparent ? ' is-transparent' : '') + '"><div class="pv-wrap pv-head-in"><img class="pv-logo" src="' + esc(logo) + '" alt="' + esc(draft.brand.name) + '"><nav class="pv-nav">' + navH + '</nav>'
    + (String(h.ctaLabel).trim() ? '<span class="pv-cta-wrap"><a class="pv-btn ' + (h.ctaStyle === 'outline' ? 'pv-btn-outline' : h.ctaStyle === 'gradient' ? 'pv-btn-gradient' : 'pv-btn-solid') + '" href="#">' + esc(h.ctaLabel) + '</a></span>' : '')
    + '<span class="pv-menu-btn" data-pvsheet>' + I('menu') + '</span>' + (draft.theme.dark === 'toggle' ? '<span class="pv-menu-btn" style="display:flex;margin-left:0">' + (ctx.dark ? I('sun') : I('moon')) + '</span>' : '') + '</div>' + mega + '</header>';

  const media = '<div class="pv-hero-media"><img src="' + esc(srcOf(draft.files.hero, ctx.hero, ctx.website)) + '" alt=""><span class="pv-ov" style="opacity:' + (+hm.overlay / 100) + '"></span>' + (hm.heroBg === 'video' ? '<span class="pv-play">' + I('play') + ' Video · plays muted</span>' : '') + '</div>';
  x += '<section class="pv-hero bg-' + esc(hm.heroBg) + '"' + (h.transparent ? ' style="padding-top:calc(72px + var(--pv-header-h))"' : '') + '><div class="pv-wrap pv-hero-grid"><div class="pv-hero-copy"><div class="pv-rule"></div><div class="pv-eyebrow">Web design · Development · Digital marketing</div><h1 class="pv-h1">Turning ideas into <span class="pv-grad">digital impact.</span></h1><p class="pv-lead">We design, build and grow websites that explain what you do, prove you can deliver and turn the right visitors into enquiries.</p>'
    + '<div class="pv-actions"><a class="' + btn('primary') + '" href="#">Discuss a Project</a><a class="pv-btn pv-btn-ghost" href="#">See how we work</a></div><div class="pv-ticks"><span>' + I('circle-check') + 'One team from strategy to launch</span><span>' + I('circle-check') + 'Clear scope before we start</span></div></div>' + media + '</div></section>';

  const SV: Array<[string, string, string]> = [
    ['pencil-ruler', 'Web Design', 'Websites people understand in seconds — clear structure, credible proof and one obvious next step.'],
    ['code-xml', 'Web Development', 'Fast, secure Next.js and Laravel builds your team can run, update and own after handover.'],
    ['chart-line', 'Digital Marketing', 'Search, content and paid campaigns measured against qualified enquiries, not vanity clicks.'],
  ];
  hm.sections.forEach((s: Draft) => {
    if (!s.visible) {
      return;
    }
    const bg = ' bg-' + esc(s.bg);
    if (s.key === 'services') {
      x += '<section class="pv-sec' + bg + '"><div class="pv-wrap"><div class="pv-sec-h"><div class="pv-eyebrow" style="margin:0">What we do</div><h2 class="pv-h2">Three services, one accountable partner</h2></div><div class="pv-cards">' + SV.map(q => '<div class="pv-card"><span class="pv-badge">' + I(q[0]) + '</span><h3>' + q[1] + '</h3><p>' + q[2] + '</p><a class="pv-more" href="#">Explore service →</a></div>').join('') + '</div></div></section>';
    }
    if (s.key === 'why') {
      x += '<section class="pv-sec' + bg + '"><div class="pv-wrap"><div class="pv-sec-h"><div class="pv-eyebrow" style="margin:0">Why Gigastack</div><h2 class="pv-h2">Built for results, not just a better-looking website</h2></div><div class="pv-cards pv-cards-4">' + ['Clarity first', 'One accountable team', 'Fixed scope, no surprises', 'Yours to own'].map(q => '<div class="pv-card"><h3>' + q + '</h3></div>').join('') + '</div></div></section>';
    }
    if (s.key === 'process') {
      x += '<section class="pv-sec' + bg + '"><div class="pv-wrap"><div class="pv-sec-h"><h2 class="pv-h2">How we work</h2><p class="pv-sec-lead pv-prose">Six clear steps, with a <a href="#">fixed scope</a> agreed before any work starts.</p></div><div class="pv-steps">' + ['Discover', 'Plan', 'Design', 'Build', 'Launch', 'Grow'].map((q, i) => '<div class="pv-step"><b>' + (i + 1) + '</b><span>' + q + '</span></div>').join('') + '</div></div></section>';
    }
    if (s.key === 'work') {
      x += '<section class="pv-sec' + bg + '"><div class="pv-wrap"><div class="pv-sec-h"><h2 class="pv-h2">Proof, not promises</h2></div><div class="pv-work"><div class="pv-work-img"></div><div><span class="pv-tag">Sample case study</span><h3 class="pv-h2" style="font-size:var(--pv-h3);margin-top:12px">A clearer website for a 40-person accounting firm</h3><div class="pv-stats"><div><b>2.1×</b><span>enquiries per month</span></div><div><b>1.4 s</b><span>mobile load time</span></div></div></div></div></div></section>';
    }
    if (s.key === 'insights') {
      x += '<section class="pv-sec' + bg + '"><div class="pv-wrap"><div class="pv-sec-h"><h2 class="pv-h2">Latest insights</h2></div><div class="pv-cards">' + ['Why your enquiry form loses leads', 'What a fast website really means', 'Service pages that answer real questions'].map(q => '<div class="pv-card"><span class="pv-tag">Insight</span><h3>' + q + '</h3><a class="pv-more" href="#">Read article →</a></div>').join('') + '</div></div></section>';
    }
  });
  if (f.ctaBand) {
    x += '<section class="pv-sec bg-brand pv-band"><div class="pv-wrap"><h2 class="pv-h2">' + esc(f.ctaHeading) + '</h2><p class="pv-sec-lead">Tell us what you want to build or improve. We reply by email with next steps.</p><a class="' + btn('primary') + '" href="#">' + esc(f.ctaButton) + '</a></div></section>';
  }

  const tag = esc(draft.brand.tagline).replace(/(\S+)\s*$/, '<em>$1</em>');
  const footLogo = srcOf(draft.files.logoFoot, '', ctx.website) || srcOf(draft.files.logoAlt, '', ctx.website);
  const chip = footLogo
    ? '<img src="' + esc(footLogo) + '" alt="" style="height:36px;align-self:flex-start">'
    : (onColour(v['--pv-footer']) === '#FFFFFF' ? '<span class="pv-lchip"><img src="' + esc(logo) + '" alt=""></span>' : '<img src="' + esc(logo) + '" alt="" style="height:36px;align-self:flex-start">');
  let cols = f.cols.map((col: Draft) => '<div class="pv-fcol"><b>' + esc(col.heading) + '</b>' + col.links.map((l: Draft) => '<a href="#">' + esc(l.label) + '</a>').join('') + '</div>').join('');
  const nCols = f.cols.length + (f.contactCol ? 1 : 0) + (f.newsletter ? 1 : 0);
  const contactLines = (c.email ? '<span class="pv-ci">' + I('mail') + esc(c.email) + '</span>' : '') + (c.phone ? '<span class="pv-ci">' + I('phone') + esc(c.phone) + '</span>' : '') + (c.whatsapp ? '<span class="pv-ci">' + I('message-circle') + 'WhatsApp us</span>' : '');
  if (f.contactCol) {
    cols += '<div class="pv-fcol"><b>Talk to us</b>' + contactLines + '</div>';
  }
  if (f.newsletter) {
    cols += '<div class="pv-fcol pv-news"><b>Newsletter</b><span>' + esc(f.newsHeading) + '</span><span class="pv-input">Email address</span><a class="' + btn('primary') + '" style="height:42px">Subscribe</a></div>';
  }
  const legal = (f.privacy ? '<a href="#">Privacy Policy</a>' : '') + (f.terms ? '<a href="#">Terms &amp; Conditions</a>' : '') + (f.backTop ? '<a href="#">Back to top ↑</a>' : '');
  const simple = f.cols.reduce((a: Draft[], col: Draft) => a.concat(col.links), []).slice(0, 6).map((l: Draft) => '<a href="#">' + esc(l.label) + '</a>').join('');
  const socials = ([['linkedin', 'linkedin'], ['instagram', 'instagram'], ['facebook', 'facebook'], ['x', 'twitter'], ['youtube', 'youtube']] as const)
    .filter(q => c[q[0]]).map(q => '<span>' + I(q[1]) + '</span>').join('');
  x += '<footer class="pv-foot' + (f.layout === 'simple' ? ' is-simple' : '') + '" style="--pv-foot-cols:' + Math.max(1, nCols) + '"><div class="pv-wrap"><div class="pv-foot-grid"><div class="pv-fbrand">' + chip + '<span class="pv-tagline">' + tag + '</span><p>' + esc(f.desc) + '</p>' + (f.social ? '<div class="pv-social">' + socials + '</div>' : '') + '</div><nav class="pv-simple-links">' + simple + '</nav>' + cols + '</div><div class="pv-base"><span>' + esc(String(f.copyright).replace(/\{year\}/g, String(ctx.year))) + '</span><nav>' + legal + '</nav></div></div></footer>';

  const fabs = (draft.comp.whatsapp && c.whatsapp ? '<span class="pv-fab wa">' + I('message-circle') + '</span>' : '') + (draft.comp.backTop ? '<span class="pv-fab top">' + I('arrow-up') + '</span>' : '');
  if (draft.status.cookie) {
    x += '<div class="pv-cookie' + (draft.status.cookieStyle === 'box' ? ' is-box' : '') + '"><span>' + esc(draft.status.cookieMsg) + '</span><div><a class="pv-btn pv-btn-solid" style="background:#fff;color:#141421">Accept all</a><a class="pv-btn pv-btn-outline" style="color:#fff;border-color:rgba(255,255,255,.5)">Essential only</a></div></div>';
  }
  if (fabs) {
    x += '<div class="pv-float-btns">' + fabs + '</div>';
  }
  if (String(h.ctaLabel).trim()) {
    x += '<div class="pv-mob-cta"><a class="' + btn('primary') + '">' + esc(h.ctaLabel) + '</a></div>';
  }
  x += '<div class="pv-sheet' + (h.mobile === 'full' ? ' is-full' : '') + '"><div class="pv-sheet-in"><div class="pv-sheet-top"><img src="' + esc(logo) + '" alt=""><span data-pvsheet>' + I('x') + '</span></div>'
    + vis.map(m => '<a href="#">' + esc(m.label) + '</a>' + m.children.filter((k: Draft) => k.visible).map((k: Draft) => '<a class="pv-sub" href="#">' + esc(k.label) + '</a>').join('')).join('')
    + (String(h.ctaLabel).trim() ? '<a class="' + btn('primary') + '">' + esc(h.ctaLabel) + '</a>' : '') + (h.mobileContact ? contactLines : '') + '</div></div>';

  return { className, style, html: x };
}

/** The reference's urlOk(): a page on this site, an anchor, https, mail or phone. */
export function urlOk(u: unknown): boolean {
  return /^(\/|#|https:\/\/|mailto:|tel:)/.test(String(u ?? '').trim());
}
