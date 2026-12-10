import { readFileSync } from "node:fs";
import path from "node:path";

/**
 * The /styleguide specimens built from reference/website itself: the reference pages' own <style>
 * blocks, fonts and theme script, and their markup and classes. styleguide.spec.ts screenshots this
 * as the baseline that /styleguide must match.
 */

const referenceDir = path.join(import.meta.dirname, "..", "..", "..", "..", "reference", "website");

/** Pages whose stylesheets together hold every specimen's rules. */
const PAGES = [
  "case-studies", "case-study-accounting-firm", "insights", "services", "contact", "service-brand-identity",
];

function pageHead(name: string): { css: string; scripts: string[]; links: string[] } {
  const html = readFileSync(path.join(referenceDir, `gigastack-technology-${name}.html`), "utf8");
  const head = html.slice(0, html.indexOf("</head>"));
  return {
    css: [...head.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map((m) => m[1]).join("\n"),
    scripts: [...head.matchAll(/<script>[\s\S]*?<\/script>/g)].map((m) => m[0]),
    links: [...head.matchAll(/<link[^>]*>/g)].map((m) => m[0]),
  };
}

/** Top-level rules and at-rule blocks of a stylesheet (the reference CSS has no comments or strings with braces). */
function topLevelRules(css: string): string[] {
  const rules: string[] = [];
  let depth = 0;
  let start = 0;
  for (let i = 0; i < css.length; i++) {
    if (css[i] === "{") depth++;
    else if (css[i] === "}" && --depth === 0) {
      rules.push(css.slice(start, i + 1).trim());
      start = i + 1;
    }
  }
  return rules;
}

/**
 * The pages' stylesheets joined, each rule kept at its first appearance. Every page repeats the shared
 * rules, so a plain join would let a later page's .tag override an earlier page's .tag-sample; keeping
 * the first copy preserves each page's own order (.tag before .tag-sample, .icon-badge before .feature-icon).
 */
function mergedCss(sheets: string[]): string {
  const seen = new Set<string>();
  return sheets
    .flatMap(topLevelRules)
    .filter((rule) => !seen.has(rule) && seen.add(rule))
    .join("\n");
}

const svg = (cls: string, body: string) =>
  `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${body}</svg>`;

const ICON = {
  x: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
  arrowRight: '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
  circleX: '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
  circleAlert: '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
  chevronRight: '<path d="m9 18 6-6-6-6"/>',
  chevronDown: '<path d="m6 9 6 6 6-6"/>',
  network: '<rect x="16" y="16" width="6" height="6" rx="1"/><rect x="2" y="16" width="6" height="6" rx="1"/><rect x="9" y="2" width="6" height="6" rx="1"/><path d="M5 16v-3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3"/><path d="M12 12V8"/>',
  wifiOff: '<path d="M12 20h.01"/><path d="M8.5 16.429a5 5 0 0 1 7 0"/><path d="M5 12.859a10 10 0 0 1 5.17-2.69"/><path d="M19 12.859a10 10 0 0 0-2.007-1.523"/><path d="M2 8.82a15 15 0 0 1 4.177-2.643"/><path d="M22 8.82a15 15 0 0 0-11.288-3.764"/><path d="m2 2 20 20"/>',
};

/** Layout around the specimens (rows and the card grid), written as /styleguide's utilities. */
const LAYOUT = `<style>
.sg-row{display:flex;flex-wrap:wrap;align-items:center;gap:var(--space-4)}
.sg-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:var(--space-5)}
.sg-switch{display:flex;flex-wrap:wrap;align-items:center;gap:var(--space-2)}
@media (max-width:767.98px){.sg-grid{grid-template-columns:minmax(0,1fr)}}
</style>`;

const specimen = (id: string, title: string, body: string) =>
  `<section class="section" aria-labelledby="${id}"><div class="container"><div class="stack"><h2 class="h2" id="${id}">${title}</h2>${body}</div></div></section>`;

const field = (o: {
  id: string; label: string; required?: boolean; full?: boolean; box: string; control: string;
  error?: string; hint?: string; icon?: boolean;
}) => {
  const marker = o.required
    ? ' <span class="req" aria-hidden="true">*</span>'
    : ' <span class="optional">(optional)</span>';
  const fieldIc = o.icon === false ? "" : `<span class="field-ic" aria-hidden="true">${svg("icon", ICON.circleAlert)}</span>`;
  return (
    `<div class="field${o.full ? " field-full" : ""}"><label class="label" for="${o.id}">${o.label}${marker}</label>` +
    `<div class="${o.box}">${o.control}${fieldIc}</div>` +
    `<span class="error-text" id="${o.id}-err"${o.error ? "" : " hidden"}>${svg("icon-sm", ICON.circleAlert)}<span>${o.error ?? ""}</span></span>` +
    (o.hint ? `<span class="hint" id="${o.id}-hint">${o.hint}</span>` : "") +
    "</div>"
  );
};

const card = (cls: string, badge: string, title: string, text: string) =>
  `<div class="${cls}"><div class="stack">${badge}<h3 class="h4">${title}</h3><p class="muted">${text}</p></div></div>`;

const BODY = `
<header class="container" style="padding-top:var(--space-4);padding-bottom:var(--space-4)"><div class="sg-switch" role="group" aria-label="Theme"></div></header>
<main id="main">
<section class="section" aria-labelledby="sg-title"><div class="container"><div class="stack"><span class="eyebrow">Styleguide</span><h1 class="h1" id="sg-title">Components</h1><p class="lead">Every component in components/ui, in the active theme.</p></div></div></section>
${specimen("sg-buttons", "Buttons", `
<div class="sg-row"><button class="btn btn-primary" type="button">Primary</button><button class="btn btn-primary is-hover" type="button">Hover</button><button class="btn btn-primary is-pressed" type="button">Pressed</button><button class="btn btn-primary is-focus" type="button">Focus</button><button class="btn btn-primary is-disabled" type="button" disabled>Disabled</button></div>
<div class="sg-row"><button class="btn btn-secondary" type="button">Secondary</button><button class="btn btn-secondary is-hover" type="button">Hover</button><button class="btn btn-secondary is-pressed" type="button">Pressed</button><button class="btn btn-secondary is-focus" type="button">Focus</button><button class="btn btn-secondary is-disabled" type="button" disabled>Disabled</button></div>
<div class="sg-row"><button class="btn btn-primary btn-sm" type="button">Small</button><button class="btn btn-secondary btn-sm" type="button">Small</button><button class="btn btn-icon" type="button" aria-label="Close">${svg("icon", ICON.x)}</button><button class="btn btn-icon is-hover" type="button" aria-label="Close">${svg("icon", ICON.x)}</button><button class="btn btn-primary" type="button">Send enquiry ${svg("icon-sm", ICON.arrowRight)}</button></div>`)}
${specimen("sg-tags", "Tags and chips", `
<div class="sg-row"><span class="tag">Grow</span><span class="tag tag-sample">Sample case study</span><span class="tag tag-offer">Most popular</span></div>
<div class="chips"><span class="chip">${svg("icon-sm", ICON.circleX)}Service pages written in jargon</span><a class="chip is-selected" href="#" aria-current="true">All</a><a class="chip" href="#">Web Design ${svg("icon-sm", ICON.arrowRight)}</a></div>`)}
${specimen("sg-cards", "Cards and badges", `
<div class="sg-grid">${card("card card-pad", `<span class="icon-badge">${svg("icon", ICON.network)}</span>`, "Card", "Padded card with an icon badge.")}${card("card card-pad is-hover", `<span class="icon-badge feature-icon">${svg("icon", ICON.network)}</span>`, "Hover", "Raised shadow and primary border.")}${card("card card-pad lift", `<span class="icon-badge" style="width:var(--size-icon-badge-sm);height:var(--size-icon-badge-sm)">${svg("icon", ICON.network)}</span>`, "Lift", "Rises 2px on hover.")}</div>
<div class="stats"><div><div class="stat-num">2.1×</div><div class="stat-label">enquiries per month, first quarter after launch</div></div><div><div class="stat-num">1.4 s</div><div class="stat-label">mobile load time, down from 5.8 s</div></div></div>
<nav class="breadcrumb" aria-label="Breadcrumb"><a href="#">Home</a>${svg("icon-sm", ICON.chevronRight)}<a href="#">Services</a>${svg("icon-sm", ICON.chevronRight)}<a href="#">Web Development</a>${svg("icon-sm", ICON.chevronRight)}<span aria-current="page">CMS</span></nav>`)}
${specimen("sg-alerts", "Alerts", `
<div class="alert alert-error" role="alert">${svg("icon", ICON.circleAlert)}<div class="alert-body"><strong>Your enquiry could not be saved. Please try again.</strong><span>Your details are still here.</span></div></div>
<div class="alert alert-info" role="status">${svg("icon", ICON.wifiOff)}<div class="alert-body"><strong>We could not confirm the submission. Check your connection.</strong><span>If you try again, we won’t create a duplicate.</span></div></div>`)}
${specimen("sg-form", "Form fields", `<div class="form-grid">
${field({ id: "sg-name", label: "Full name", required: true, box: "input", control: '<input id="sg-name" type="text" autocomplete="off">' })}
${field({ id: "sg-email", label: "Email address", required: true, box: "input is-focus", control: '<input id="sg-email" type="email" value="hello@example.com">' })}
${field({ id: "sg-phone", label: "Phone", box: "input is-error", control: '<input id="sg-phone" type="tel" value="12345" aria-invalid="true">', error: "Enter a 10-digit phone number" })}
${field({ id: "sg-company", label: "Company", box: "input is-readonly", control: '<input id="sg-company" type="text" value="Gigastack" readonly>' })}
${field({ id: "sg-city", label: "City", box: "input is-disabled", control: '<input id="sg-city" type="text" value="Pune" disabled>' })}
${field({ id: "sg-budget", label: "Budget", box: "input select", icon: false, hint: "A rough range helps us suggest the right scope.", control: `<select id="sg-budget"><option value="" disabled selected>Choose a range</option><option value="small">Under ₹1 lakh</option></select>${svg("icon", ICON.chevronDown)}` })}
${field({ id: "sg-service", label: "Service interest", required: true, full: true, box: "input select", icon: false, control: `<select id="sg-service" required><option value="" disabled selected>Choose a service</option><option value="web-design">Web Design</option></select>${svg("icon", ICON.chevronDown)}` })}
${field({ id: "sg-message", label: "Project message", required: true, full: true, box: "input textarea", hint: "Two or three sentences is plenty.", control: '<textarea id="sg-message" rows="5" placeholder="What do you want to build or improve?" required></textarea>' })}
</div>`)}
</main>`;

/** The complete reference styleguide document. */
export function referenceStyleguide(): string {
  const heads = PAGES.map(pageHead);
  const links = heads[0]!.links.join("");
  const themeScript = heads[0]!.scripts.find((s) => s.includes("data-theme")) ?? "";
  const styles = `<style>${mergedCss(heads.map((h) => h.css))}</style>`;
  return `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">${links}${themeScript}${styles}${LAYOUT}</head><body>${BODY}</body></html>`;
}
