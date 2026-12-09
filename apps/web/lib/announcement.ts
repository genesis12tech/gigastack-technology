/**
 * Announcement bar schedule and dismissal (FR-W09). The CMS schedules the bar by date ("Show from",
 * "Hide after", both optional) in the site's time zone, and a visitor's dismissal is "remembered for
 * 7 days". Both are decided in the browser, so a cached page never shows a bar past its date.
 *
 * No client component (the shell keeps "use client" to the components apps/web/CLAUDE.md lists): the
 * bar carries its schedule in data attributes, and installAnnouncement, inlined once per document by the
 * root layout, applies it to every bar that mounts (first paint and client navigations alike, through a
 * MutationObserver that runs before the browser paints) and handles the close button by delegation.
 * Both functions run stringified, so they must not use anything outside their own bodies.
 */
import type { Settings } from "@gigastack/api-client";

export type Announcement = Settings["header"]["announcement"];

export const ANNOUNCEMENT_ID = "announcement";
export const ANNOUNCEMENT_STORAGE_KEY = "gigastack-technology-announcement";
export const DISMISS_DAYS = 7;

/** Identifies the bar's content, so a dismissal stops applying when the message or link changes. */
export function announcementKey(a: Pick<Announcement, "message" | "href">): string {
  let hash = 0;
  for (const ch of `${a.message}\u0000${a.href ?? ""}`) hash = (hash * 31 + ch.codePointAt(0)!) | 0;
  return (hash >>> 0).toString(36);
}

/** The bar's data attributes: what showAnnouncement reads. */
export function announcementData(a: Announcement, timeZone: string): Record<string, string> {
  return {
    "data-key": announcementKey(a),
    "data-starts-on": a.startsOn ?? "",
    "data-ends-on": a.endsOn ?? "",
    "data-time-zone": timeZone,
  };
}

/** Whether the bar shows now: inside its schedule (inclusive, by the site's date) and not dismissed. */
export function showAnnouncement(el: HTMLElement, storageKey: string, now: number): boolean {
  const { key, startsOn, endsOn, timeZone } = el.dataset;
  try {
    const today = new Intl.DateTimeFormat("en-CA", { timeZone, year: "numeric", month: "2-digit", day: "2-digit" }).format(now);
    if ((startsOn && today < startsOn) || (endsOn && today > endsOn)) return false;
    const saved = JSON.parse(localStorage.getItem(storageKey) || "null") as { key?: string; until?: number } | null;
    if (saved && saved.key === key && typeof saved.until === "number" && saved.until > now) return false;
  } catch {
    // Storage blocked or unreadable, or a bad time zone: show the bar.
  }
  return true;
}

/** Installs once per document: applies show to each bar as it mounts, and wires the close buttons. */
export function installAnnouncement(
  show: (el: HTMLElement, storageKey: string, now: number) => boolean,
  id: string,
  storageKey: string,
  dismissDays: number,
): void {
  const flag = Symbol.for("gigastack-technology.announcement");
  const w = window as unknown as Record<symbol, boolean | undefined>;
  if (w[flag]) return;
  w[flag] = true;

  let current: HTMLElement | null = null;
  const apply = () => {
    const el = document.getElementById(id);
    if (!el || el === current) return;
    current = el;
    el.hidden = !show(el, storageKey, Date.now());
  };
  new MutationObserver(apply).observe(document.documentElement, { childList: true, subtree: true });
  apply();

  document.addEventListener("click", (event) => {
    const target = event.target as Element | null;
    const el = target?.closest?.("[data-announcement-close]")?.closest<HTMLElement>(`#${id}`);
    if (!el) return;
    try {
      localStorage.setItem(storageKey, JSON.stringify({ key: el.dataset.key, until: Date.now() + dismissDays * 86_400_000 }));
    } catch {
      // Storage blocked: the bar hides for this page view only.
    }
    el.hidden = true;
  });
}

/** The root layout's inline script. */
export function announcementInstaller(): string {
  const args = [ANNOUNCEMENT_ID, ANNOUNCEMENT_STORAGE_KEY, DISMISS_DAYS].map((v) => JSON.stringify(v)).join(",");
  return `(${installAnnouncement.toString()})(${showAnnouncement.toString()},${args});`;
}
