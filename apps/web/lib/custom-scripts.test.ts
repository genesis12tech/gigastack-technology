// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import { CONSENT_EVENT } from "./consent";
import { scriptsInstaller } from "./custom-scripts";

// Custom head and body scripts from Settings.integrations.scripts (W5 decision 3): unmarked scripts load
// on every page; a <script data-consent="analytics|marketing"> waits until that category is granted.
// jsdom does not run inserted scripts, so these tests check what is inserted, and when; the e2e prod
// suite checks that they run in a browser.

const GATE = { consentGate: true, noticeEnabled: true };
const run = (src: string | null) => {
  expect(src).not.toBeNull();
  new Function(src!)();
};
const ids = (place: "head" | "body" = "head") => [...document[place].querySelectorAll("script[data-id]")].map((s) => s.getAttribute("data-id"));
const consent = (analytics: 0 | 1, marketing: 0 | 1) => {
  document.cookie = `gs_consent=${encodeURIComponent(`analytics:${analytics}|marketing:${marketing}`)}; path=/`;
};
const choose = () => document.dispatchEvent(new CustomEvent(CONSENT_EVENT));

beforeEach(() => {
  document.head.innerHTML = "";
  document.body.innerHTML = "";
  document.cookie = "gs_consent=; max-age=0; path=/";
});
afterEach(() => {
  document.cookie = "gs_consent=; max-age=0; path=/";
});

describe("scriptsInstaller", () => {
  it("is null when there is nothing to install", () => {
    expect(scriptsInstaller(null, "head", GATE)).toBeNull();
    expect(scriptsInstaller("  ", "body", GATE)).toBeNull();
  });

  it("inserts unmarked scripts at once, in the right place", () => {
    run(scriptsInstaller('<script data-id="a">1</script><meta name="x" content="y">', "head", GATE));
    expect(ids()).toEqual(["a"]);
    expect(document.head.querySelector('meta[name="x"]')).not.toBeNull();
    run(scriptsInstaller('<script data-id="b">1</script>', "body", GATE));
    expect(ids("body")).toEqual(["b"]);
  });

  it("holds an analytics script until analytics is granted, then inserts it once", () => {
    run(scriptsInstaller('<script data-id="ga" data-consent="analytics">1</script>', "head", GATE));
    expect(ids()).toEqual([]);
    consent(0, 1);
    choose();
    expect(ids()).toEqual([]);
    consent(1, 0);
    choose();
    choose();
    expect(ids()).toEqual(["ga"]);
  });

  it("keeps held scripts in their written order", () => {
    run(scriptsInstaller('<script data-id="first" data-consent="analytics">1</script><script data-id="second" data-consent="analytics">2</script>', "head", GATE));
    consent(1, 0);
    choose();
    expect(ids()).toEqual(["first", "second"]);
  });

  it("inserts a marked script at once when the visitor already granted it", () => {
    consent(1, 1);
    run(scriptsInstaller('<script data-id="px" data-consent="marketing">1</script>', "body", GATE));
    expect(ids("body")).toEqual(["px"]);
  });

  it("treats an unknown category as marketing", () => {
    run(scriptsInstaller('<script data-id="u" data-consent="stats">1</script>', "head", GATE));
    consent(1, 0);
    choose();
    expect(ids()).toEqual([]);
    consent(1, 1);
    choose();
    expect(ids()).toEqual(["u"]);
  });

  it("does not hold anything when the consent gate is off, or the cookie notice is", () => {
    run(scriptsInstaller('<script data-id="g1" data-consent="analytics">1</script>', "head", { consentGate: false, noticeEnabled: true }));
    run(scriptsInstaller('<script data-id="g2" data-consent="marketing">1</script>', "head", { consentGate: true, noticeEnabled: false }));
    expect(ids()).toEqual(["g1", "g2"]);
  });

  it("does not break the page on unbalanced or hostile HTML", () => {
    expect(() => run(scriptsInstaller("<script>", "head", GATE))).not.toThrow();
    expect(() => run(scriptsInstaller('</script><script data-id="x">1', "body", GATE))).not.toThrow();
  });

  it("embeds the HTML so it cannot close the installer's own script", () => {
    const src = scriptsInstaller('<script data-id="a">1</script>', "head", GATE)!;
    expect(src).not.toContain("</script");
    expect(src).not.toContain("<!--");
  });
});
