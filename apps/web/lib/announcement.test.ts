// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import { ANNOUNCEMENT_STORAGE_KEY, announcementKey, announcementScript, applyAnnouncement, type Announcement } from "./announcement";

const KEY = "k1";
const DAY = 24 * 60 * 60 * 1000;
// 9 Dec 2026, 12:00 in Kolkata.
const NOW = Date.parse("2026-12-09T06:30:00Z");

function bar(): HTMLElement {
  document.body.innerHTML = `<div id="announcement"><p>News</p><button data-announcement-close>Close</button></div>`;
  return document.getElementById("announcement")!;
}

const apply = (startsOn: string | null, endsOn: string | null, now = NOW) =>
  applyAnnouncement("announcement", KEY, startsOn, endsOn, "Asia/Kolkata", ANNOUNCEMENT_STORAGE_KEY, now);

describe("announcement bar", () => {
  beforeEach(() => localStorage.clear());
  afterEach(() => (document.body.innerHTML = ""));

  it("shows inside its schedule, inclusive of both dates", () => {
    const el = bar();
    apply("2026-12-09", "2026-12-09");
    expect(el.hidden).toBe(false);
    apply(null, null);
    expect(el.hidden).toBe(false);
  });

  it("hides before Show from and after Hide after, by the site's date", () => {
    const el = bar();
    apply("2026-12-10", null);
    expect(el.hidden).toBe(true);
    apply(null, "2026-12-08");
    expect(el.hidden).toBe(true);
    // 8 Dec 20:00 UTC is already 9 Dec in Kolkata.
    apply("2026-12-09", null, Date.parse("2026-12-08T20:00:00Z"));
    expect(el.hidden).toBe(false);
  });

  it("remembers a dismissal for 7 days, for this message only", () => {
    const el = bar();
    apply(null, null);
    el.querySelector<HTMLButtonElement>("[data-announcement-close]")!.click();
    expect(el.hidden).toBe(true);
    const saved = JSON.parse(localStorage.getItem(ANNOUNCEMENT_STORAGE_KEY)!) as { key: string; until: number };
    expect(saved.key).toBe(KEY);
    expect(saved.until - Date.now()).toBeGreaterThan(7 * DAY - 1000);

    const again = bar();
    apply(null, null, Date.now());
    expect(again.hidden).toBe(true);
    apply(null, null, Date.now() + 7 * DAY + 1000);
    expect(again.hidden).toBe(false);
    applyAnnouncement("announcement", "other", null, null, "Asia/Kolkata", ANNOUNCEMENT_STORAGE_KEY, Date.now());
    expect(again.hidden).toBe(false);
  });

  it("shows the bar when stored data is unreadable", () => {
    localStorage.setItem(ANNOUNCEMENT_STORAGE_KEY, "{not json");
    const el = bar();
    apply(null, null);
    expect(el.hidden).toBe(false);
  });

  it("keys on the message and link, and escapes the inline script", () => {
    const a = { message: "New </script><b>", href: "/x", startsOn: null, endsOn: null } as unknown as Announcement;
    expect(announcementKey(a)).not.toBe(announcementKey({ ...a, href: "/y" }));
    const script = announcementScript(a, "Asia/Kolkata");
    expect(script).not.toContain("</script");
    const el = bar();
    el.hidden = true;
    new Function(script)();
    expect(el.hidden).toBe(false);
  });
});
