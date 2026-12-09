/**
 * Pure helpers for the site shell (FR-W02, FR-W08, FR-W09): header, footer, drawer, announcement bar.
 * Everything the shell shows comes from GET /settings and GET /navigation.
 */
import type { Navigation, Settings } from "@gigastack/api-client";

export type NavLink = { label: string; href: string };
export type Pillar = Navigation["megaMenu"]["pillars"][number];

/** "+91 98300 00000" → "tel:+919830000000". */
export function phoneHref(phone: string): string {
  return `tel:${phone.replace(/[^\d+]/g, "")}`;
}

/** "+91 98300 00000" → "https://wa.me/919830000000" (wa.me takes digits only). */
export function whatsappHref(phone: string): string {
  return `https://wa.me/${phone.replace(/\D/g, "")}`;
}

/** Splits text around its highlight, for the accent span: ["Innovate. Create. ", "Elevate.", ""]. */
export function splitHighlight(text: string, highlight: string | null | undefined): [string, string, string] {
  const at = highlight ? text.lastIndexOf(highlight) : -1;
  if (!highlight || at < 0) return [text, "", ""];
  return [text.slice(0, at), highlight, text.slice(at + highlight.length)];
}

/** The year in the site's time zone, so the copyright turns over at local midnight. */
export function siteYear(timeZone: string, now: Date = new Date()): number {
  return Number(new Intl.DateTimeFormat("en-GB", { timeZone, year: "numeric" }).format(now));
}

/** Settings.footer.copyright with {year} filled in. */
export function copyright(template: string, year: number): string {
  return template.replaceAll("{year}", String(year));
}

/** The legal pages each Settings.footer.legalLinks switch controls, by path. */
const LEGAL_SWITCH: Record<string, keyof Settings["footer"]["legalLinks"]> = {
  "/privacy-policy": "privacy",
  "/terms": "terms",
  "/cookie-policy": "cookies",
};

/**
 * Navigation.legal lists only Published legal pages; the footer switches hide any of them.
 * A legal page the switches do not know about shows.
 */
export function legalLinks(legal: readonly NavLink[], switches: Settings["footer"]["legalLinks"]): NavLink[] {
  return legal.filter((link) => {
    const key = LEGAL_SWITCH[link.href];
    return key === undefined || switches[key];
  });
}

/** Whether href is the current page or (for sections) an ancestor of it. */
export function isCurrent(pathname: string, href: string): boolean {
  if (href === "/") return pathname === "/";
  return pathname === href || pathname.startsWith(`${href}/`);
}

/** The pillar icons the reference mega menu shows; Navigation carries no icon (see W2 gap list). */
export const PILLAR_ICONS = {
  "web-design": "pencil-ruler",
  "web-development": "code-xml",
  "digital-marketing": "chart-line",
  branding: "pen-tool",
  "mobile-app-development": "smartphone",
} as const;

export type PillarIcon = (typeof PILLAR_ICONS)[keyof typeof PILLAR_ICONS];

export function pillarIcon(href: string): PillarIcon | null {
  const slug = href.split("/").filter(Boolean).pop() ?? "";
  return (PILLAR_ICONS as Record<string, PillarIcon>)[slug] ?? null;
}

export type CtaBandCopy = { heading: string; highlight: string | null; text: string | null; buttonLabel: string };

/** The page the band's button leads to, and the one page that never shows the band. */
export const CONTACT_PATH = "/contact";

/**
 * The "Before the footer" band (Settings.footer.cta): it shows when Settings enables it and the page's
 * showCtaBand is on, never on Contact; a page's own ctaBand replaces the copy (blank fields, null or
 * empty, keep the Settings copy).
 */
export function ctaBand(
  cta: Settings["footer"]["cta"],
  page: { path: string; showCtaBand?: boolean; ctaBand?: { heading: string; highlight: string | null; text: string | null; buttonLabel: string | null } | null },
): CtaBandCopy | null {
  if (!cta.enabled || page.showCtaBand === false || page.path === CONTACT_PATH) return null;
  const own = page.ctaBand;
  // A blank heading keeps the Settings heading and its highlight together: the highlight is part of it.
  const ownHeading = filled(own?.heading);
  return {
    heading: ownHeading ?? cta.heading,
    highlight: ownHeading ? filled(own?.highlight) : cta.highlight,
    text: filled(own?.text) ?? cta.text,
    buttonLabel: filled(own?.buttonLabel) ?? cta.buttonLabel,
  };
}

/** null for a missing, empty or whitespace-only field. */
function filled(value: string | null | undefined): string | null {
  return value?.trim() ? value : null;
}

/** Settings.header.button, or null when it is hidden (a null label hides it; it needs a link to show). */
export function headerButton(button: Settings["header"]["button"]): NavLink | null {
  return button.label && button.href ? { label: button.label, href: button.href } : null;
}
