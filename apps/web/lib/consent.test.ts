import { describe, expect, it } from "vitest";
import {
  allowedTags,
  type Analytics,
  CONSENT_MAX_AGE,
  consentCookie,
  decide,
  parseConsent,
  readConsent,
  serializeConsent,
} from "./consent";

const ANALYTICS: Analytics = { ga4: "G-TEST", gtm: "GTM-TEST", metaPixel: "123", consentGate: true } as Analytics;

describe("consent", () => {
  it("Accept grants only the categories the site offers; Reject grants none", () => {
    expect(decide("accepted", { essential: true, analytics: true, marketing: false })).toEqual({ analytics: true, marketing: false });
    expect(decide("accepted", { essential: true, analytics: true, marketing: true })).toEqual({ analytics: true, marketing: true });
    expect(decide("rejected", { essential: true, analytics: true, marketing: true })).toEqual({ analytics: false, marketing: false });
  });

  it("round-trips the cookie value and rejects anything else", () => {
    const value = serializeConsent({ analytics: true, marketing: false });
    expect(value).toBe("analytics:1|marketing:0");
    expect(parseConsent(value)).toEqual({ analytics: true, marketing: false });
    for (const bad of [undefined, null, "", "yes", "analytics:2|marketing:0", "analytics:1"]) expect(parseConsent(bad)).toBeNull();
  });

  it("reads gs_consent from document.cookie", () => {
    expect(readConsent("a=1; gs_consent=analytics%3A0%7Cmarketing%3A1; b=2")).toEqual({ analytics: false, marketing: true });
    expect(readConsent("a=1")).toBeNull();
  });

  it("stores the choice for 180 days, site-wide, Lax, Secure on https", () => {
    const cookie = consentCookie({ analytics: true, marketing: true }, true);
    expect(CONSENT_MAX_AGE).toBe(180 * 86400);
    expect(cookie).toBe(`gs_consent=analytics:1|marketing:1; Max-Age=${180 * 86400}; Path=/; SameSite=Lax; Secure`);
    expect(consentCookie({ analytics: false, marketing: false }, false)).not.toContain("Secure");
  });

  it("loads no tag before consent and only the granted category's tags after (NFR-08)", () => {
    expect(allowedTags(ANALYTICS, null, true)).toEqual({ ga4: null, gtm: null, metaPixel: null });
    expect(allowedTags(ANALYTICS, { analytics: true, marketing: false }, true)).toEqual({ ga4: "G-TEST", gtm: "GTM-TEST", metaPixel: null });
    expect(allowedTags(ANALYTICS, { analytics: false, marketing: true }, true)).toEqual({ ga4: null, gtm: null, metaPixel: "123" });
  });

  it("loads every configured tag when the consent gate is off", () => {
    expect(allowedTags({ ...ANALYTICS, consentGate: false, gtm: null }, null, true)).toEqual({ ga4: "G-TEST", gtm: null, metaPixel: "123" });
  });

  it("treats the gate as off when the cookie notice is turned off: no one could grant consent", () => {
    expect(allowedTags(ANALYTICS, null, false)).toEqual({ ga4: "G-TEST", gtm: "GTM-TEST", metaPixel: "123" });
  });
});
