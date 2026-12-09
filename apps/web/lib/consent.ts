/**
 * Cookie consent (FR-W08, NFR-08). The visitor's choice is stored in the gs_consent cookie for 180 days
 * (docs/prd.md, W2). Essential cookies need no consent; analytics and marketing tags load only once
 * their category is granted, unless Settings.integrations.analytics.consentGate is off.
 */
import type { Settings } from "@gigastack/api-client";

export const CONSENT_COOKIE = "gs_consent";
export const CONSENT_MAX_AGE = 180 * 24 * 60 * 60;
/** The reference's consent event, fired on document when the visitor chooses. */
export const CONSENT_EVENT = "gigastack-technology:consent";
/** Fired on document to show the notice again (footer "Cookie settings"). */
export const CONSENT_REOPEN_EVENT = "gigastack-technology:consent-reopen";

export type Consent = { analytics: boolean; marketing: boolean };
export type ConsentCategories = Settings["cookies"]["categories"];
export type Analytics = Settings["integrations"]["analytics"];

/** Accept grants every category the site offers; Reject grants none. */
export function decide(choice: "accepted" | "rejected", categories: ConsentCategories): Consent {
  const accepted = choice === "accepted";
  return { analytics: accepted && categories.analytics, marketing: accepted && categories.marketing };
}

/** Cookie value, e.g. analytics:1|marketing:0. */
export function serializeConsent(consent: Consent): string {
  return `analytics:${consent.analytics ? 1 : 0}|marketing:${consent.marketing ? 1 : 0}`;
}

const VALUE = /^analytics:([01])\|marketing:([01])$/;

/** null when the cookie is missing or not one this site wrote: the notice shows again. */
export function parseConsent(value: string | undefined | null): Consent | null {
  const match = value ? VALUE.exec(value) : null;
  return match ? { analytics: match[1] === "1", marketing: match[2] === "1" } : null;
}

/** Reads gs_consent from a document.cookie string. */
export function readConsent(cookieHeader: string): Consent | null {
  for (const part of cookieHeader.split(";")) {
    const [name, ...rest] = part.trim().split("=");
    if (name === CONSENT_COOKIE) return parseConsent(decodeURIComponent(rest.join("=")));
  }
  return null;
}

/** The Set-Cookie / document.cookie string for a choice. */
export function consentCookie(consent: Consent, secure: boolean): string {
  return [
    `${CONSENT_COOKIE}=${serializeConsent(consent)}`,
    `Max-Age=${CONSENT_MAX_AGE}`,
    "Path=/",
    "SameSite=Lax",
    ...(secure ? ["Secure"] : []),
  ].join("; ");
}

export type Tags = { ga4: string | null; gtm: string | null; metaPixel: string | null };

/**
 * Which tags may load. GA4 and GTM count as analytics, the Meta pixel as marketing. With the consent
 * gate on (the default) nothing loads before the visitor grants the category.
 *
 * The gate needs the cookie notice: with Settings.cookies.enabled off no visitor could ever grant
 * consent, so the gate counts as off and the configured tags load (decided in W2 review).
 */
export function allowedTags(analytics: Analytics, consent: Consent | null, noticeEnabled: boolean): Tags {
  const gate = analytics.consentGate && noticeEnabled;
  const analyticsOk = !gate || consent?.analytics === true;
  const marketingOk = !gate || consent?.marketing === true;
  return {
    ga4: analyticsOk ? analytics.ga4 : null,
    gtm: analyticsOk ? analytics.gtm : null,
    metaPixel: marketingOk ? analytics.metaPixel : null,
  };
}
