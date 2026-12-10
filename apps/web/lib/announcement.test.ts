// @vitest-environment jsdom
import { beforeAll, beforeEach, describe, expect, it } from "vitest";
import {
  ANNOUNCEMENT_ID,
  ANNOUNCEMENT_STORAGE_KEY,
  announcementData,
  announcementInstaller,
  announcementKey,
  showAnnouncement,
  type Announcement,
} from "./announcement";

const DAY = 86_400_000;
// 9 Dec 2026, 12:00 in Kolkata.
const NOW = Date.parse("2026-12-09T06:30:00Z");

const announcement = (over: Partial<Announcement> = {}) =>
  ({ enabled: true, message: "News", href: "/news", startsOn: null, endsOn: null, dismissible: true, style: "gradient", ...over }) as Announcement;

/** The bar as AnnouncementBar renders it. */
function bar(a: Announcement = announcement()): HTMLElement {
  const el = document.createElement("div");
  el.id = ANNOUNCEMENT_ID;
  for (const [name, value] of Object.entries(announcementData(a, "Asia/Kolkata"))) el.setAttribute(name, value);
  el.innerHTML = `<p>${a.message}</p><button data-announcement-close><svg></svg></button>`;
  return el;
}

const show = (el: HTMLElement, now = NOW) => showAnnouncement(el, ANNOUNCEMENT_STORAGE_KEY, now);
const tick = () => new Promise((resolve) => setTimeout(resolve, 0));

describe("showAnnouncement", () => {
  beforeEach(() => localStorage.clear());

  it("shows inside its schedule, inclusive of both dates", () => {
    expect(show(bar(announcement({ startsOn: "2026-12-09", endsOn: "2026-12-09" })))).toBe(true);
    expect(show(bar())).toBe(true);
  });

  it("hides before Show from and after Hide after, by the site's date", () => {
    expect(show(bar(announcement({ startsOn: "2026-12-10" })))).toBe(false);
    expect(show(bar(announcement({ endsOn: "2026-12-08" })))).toBe(false);
    // 8 Dec 20:00 UTC is already 9 Dec in Kolkata.
    expect(show(bar(announcement({ startsOn: "2026-12-09" })), Date.parse("2026-12-08T20:00:00Z"))).toBe(true);
  });

  it("hides while this message is dismissed, and shows on unreadable storage", () => {
    const el = bar();
    localStorage.setItem(ANNOUNCEMENT_STORAGE_KEY, JSON.stringify({ key: el.dataset.key, until: NOW + DAY }));
    expect(show(el)).toBe(false);
    expect(show(el, NOW + 2 * DAY)).toBe(true);
    expect(show(bar(announcement({ message: "Other news" })))).toBe(true);
    localStorage.setItem(ANNOUNCEMENT_STORAGE_KEY, "{not json");
    expect(show(el)).toBe(true);
  });

  it("keys on the message and link", () => {
    expect(announcementKey(announcement())).not.toBe(announcementKey(announcement({ href: "/other" })));
  });
});

describe("installAnnouncement", () => {
  beforeAll(() => {
    // As the root layout does: once per document.
    new Function(announcementInstaller())();
    new Function(announcementInstaller())();
  });
  beforeEach(() => {
    localStorage.clear();
    document.body.innerHTML = "";
  });

  it("applies the schedule to a bar mounted after load (client navigation)", async () => {
    document.body.append(bar(announcement({ endsOn: "2000-01-01" })));
    await tick();
    expect(document.getElementById(ANNOUNCEMENT_ID)!.hidden).toBe(true);
  });

  it("closes the bar from its button, remembers it for 7 days, and keeps it hidden on the next page", async () => {
    document.body.append(bar());
    await tick();
    const el = document.getElementById(ANNOUNCEMENT_ID)!;
    expect(el.hidden).toBe(false);
    el.querySelector("svg")!.dispatchEvent(new MouseEvent("click", { bubbles: true }));
    expect(el.hidden).toBe(true);
    const saved = JSON.parse(localStorage.getItem(ANNOUNCEMENT_STORAGE_KEY)!) as { key: string; until: number };
    expect(saved.key).toBe(el.dataset.key);
    expect(saved.until - Date.now()).toBeGreaterThan(7 * DAY - 1000);

    // The next page's bar replaces this one.
    el.replaceWith(bar());
    await tick();
    expect(document.getElementById(ANNOUNCEMENT_ID)!.hidden).toBe(true);
  });

  it("closes only once per click, with one listener however often it is installed", async () => {
    document.body.append(bar());
    await tick();
    let writes = 0;
    const setItem = Storage.prototype.setItem;
    Storage.prototype.setItem = function (...args: [string, string]) {
      writes++;
      return setItem.apply(this, args);
    };
    try {
      document.querySelector<HTMLButtonElement>("[data-announcement-close]")!.click();
    } finally {
      Storage.prototype.setItem = setItem;
    }
    expect(writes).toBe(1);
  });

  it("puts nothing from Settings in the inline script", () => {
    expect(announcementInstaller()).not.toContain("News");
  });
});
