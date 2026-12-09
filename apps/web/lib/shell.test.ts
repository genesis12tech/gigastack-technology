import type { Settings } from "@gigastack/api-client";
import { describe, expect, it } from "vitest";
import {
  copyright,
  ctaBand,
  headerButton,
  isCurrent,
  legalLinks,
  phoneHref,
  pillarIcon,
  siteYear,
  splitHighlight,
  whatsappHref,
} from "./shell";

const CTA: Settings["footer"]["cta"] = {
  enabled: true,
  heading: "Have a project in mind? Let’s talk.",
  highlight: "Let’s talk.",
  text: "Tell us what you need.",
  buttonLabel: "Start a project",
} as Settings["footer"]["cta"];

describe("shell helpers", () => {
  it("builds tel: and wa.me links from a formatted number", () => {
    expect(phoneHref("+91 98300 00000")).toBe("tel:+919830000000");
    expect(whatsappHref("+91 98300-00000")).toBe("https://wa.me/919830000000");
  });

  it("splits text around its last highlight", () => {
    expect(splitHighlight("Innovate. Create. Elevate.", "Elevate.")).toEqual(["Innovate. Create. ", "Elevate.", ""]);
    expect(splitHighlight("No match here", "Elevate")).toEqual(["No match here", "", ""]);
    expect(splitHighlight("Plain", null)).toEqual(["Plain", "", ""]);
  });

  it("fills {year} with the year in the site's time zone", () => {
    // 31 Dec 2026 20:00 UTC is already 1 Jan 2027 in Kolkata.
    const now = new Date("2026-12-31T20:00:00Z");
    expect(siteYear("Asia/Kolkata", now)).toBe(2027);
    expect(siteYear("UTC", now)).toBe(2026);
    expect(copyright("© {year} Gigastack Technology Pvt Ltd. {year}", 2027)).toBe("© 2027 Gigastack Technology Pvt Ltd. 2027");
  });

  it("hides legal links the footer switches turn off, and keeps unknown ones", () => {
    const legal = [
      { label: "Privacy Policy", href: "/privacy-policy" },
      { label: "Terms", href: "/terms" },
      { label: "Cookie Policy", href: "/cookie-policy" },
      { label: "Refunds", href: "/refunds" },
    ];
    expect(legalLinks(legal, { privacy: true, terms: false, cookies: false }).map((l) => l.href)).toEqual(["/privacy-policy", "/refunds"]);
  });

  it("marks the current page and its section", () => {
    expect(isCurrent("/", "/")).toBe(true);
    expect(isCurrent("/services", "/")).toBe(false);
    expect(isCurrent("/services/web-design", "/services")).toBe(true);
    expect(isCurrent("/servicesx", "/services")).toBe(false);
  });

  it("maps pillar slugs to the reference icons", () => {
    expect(pillarIcon("/services/web-design")).toBe("pencil-ruler");
    expect(pillarIcon("/services/mobile-app-development/")).toBe("smartphone");
    expect(pillarIcon("/services/unknown")).toBeNull();
  });

  describe("CTA band", () => {
    it("shows the Settings copy by default, never on /contact, and not when off", () => {
      expect(ctaBand(CTA, { path: "/" })).toEqual({ heading: CTA.heading, highlight: CTA.highlight, text: CTA.text, buttonLabel: CTA.buttonLabel });
      expect(ctaBand(CTA, { path: "/contact" })).toBeNull();
      expect(ctaBand({ ...CTA, enabled: false }, { path: "/" })).toBeNull();
      expect(ctaBand(CTA, { path: "/about", showCtaBand: false })).toBeNull();
    });

    it("takes a page's own copy, with blank fields falling back to Settings", () => {
      const own = { heading: "Need an app?", highlight: null, text: null, buttonLabel: null };
      expect(ctaBand(CTA, { path: "/services", ctaBand: own })).toEqual({
        heading: "Need an app?",
        highlight: null,
        text: CTA.text,
        buttonLabel: CTA.buttonLabel,
      });
    });

    it("treats empty and whitespace-only fields as blank", () => {
      const own = { heading: " ", highlight: "ignored", text: "", buttonLabel: "" };
      expect(ctaBand(CTA, { path: "/services", ctaBand: own })).toEqual({
        heading: CTA.heading,
        highlight: CTA.highlight,
        text: CTA.text,
        buttonLabel: CTA.buttonLabel,
      });
      expect(ctaBand(CTA, { path: "/services", ctaBand: { heading: "Ship it.", highlight: "", text: "Go", buttonLabel: "Call us" } }))
        .toEqual({ heading: "Ship it.", highlight: null, text: "Go", buttonLabel: "Call us" });
    });
  });

  it("shows the header button only with a label and a link", () => {
    expect(headerButton({ label: "Get a quote", href: "/contact" } as Settings["header"]["button"])).toEqual({ label: "Get a quote", href: "/contact" });
    expect(headerButton({ label: null, href: "/contact" } as unknown as Settings["header"]["button"])).toBeNull();
    expect(headerButton({ label: "Get a quote", href: null } as unknown as Settings["header"]["button"])).toBeNull();
  });
});
