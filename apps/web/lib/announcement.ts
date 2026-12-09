/**
 * Announcement bar schedule and dismissal (FR-W09). The CMS schedules the bar by date ("Show from",
 * "Hide after", both optional) in the site's time zone, and a visitor's dismissal is "remembered for
 * 7 days". Both are decided in the browser before first paint, by applyAnnouncement inlined after the
 * bar, so a cached page never shows a bar past its date and a dismissed bar never flashes.
 */
import type { Settings } from "@gigastack/api-client";

export type Announcement = Settings["header"]["announcement"];

export const ANNOUNCEMENT_ID = "announcement";
export const ANNOUNCEMENT_STORAGE_KEY = "gigastack-technology-announcement";

/** Identifies the bar's content, so a dismissal stops applying when the message or link changes. */
export function announcementKey(a: Pick<Announcement, "message" | "href">): string {
  let hash = 0;
  for (const ch of `${a.message}\u0000${a.href ?? ""}`) hash = (hash * 31 + ch.codePointAt(0)!) | 0;
  return (hash >>> 0).toString(36);
}

/**
 * Hides the bar outside its schedule or while dismissed, and wires its close button (no client
 * component: the shell keeps "use client" to the components apps/web/CLAUDE.md lists). Runs as an
 * inline script, stringified, so it must not use anything outside its own body.
 */
export function applyAnnouncement(
  id: string,
  key: string,
  startsOn: string | null,
  endsOn: string | null,
  timeZone: string,
  storageKey: string,
  now: number = Date.now(),
): void {
  const el = document.getElementById(id);
  if (!el) return;
  let show = true;
  try {
    const today = new Intl.DateTimeFormat("en-CA", { timeZone, year: "numeric", month: "2-digit", day: "2-digit" }).format(now);
    if ((startsOn && today < startsOn) || (endsOn && today > endsOn)) show = false;
    const saved = JSON.parse(localStorage.getItem(storageKey) || "null") as { key?: string; until?: number } | null;
    if (saved && saved.key === key && typeof saved.until === "number" && saved.until > now) show = false;
  } catch {
    // Storage blocked or unreadable: show the bar.
  }
  el.hidden = !show;
  const close = el.querySelector("[data-announcement-close]");
  if (close) {
    close.addEventListener("click", () => {
      try {
        localStorage.setItem(storageKey, JSON.stringify({ key, until: Date.now() + 7 * 24 * 60 * 60 * 1000 }));
      } catch {
        // Storage blocked: the bar hides for this page view only.
      }
      el.hidden = true;
    });
  }
}

/** The inline script for one bar. */
export function announcementScript(a: Announcement, timeZone: string): string {
  const args = [ANNOUNCEMENT_ID, announcementKey(a), a.startsOn, a.endsOn, timeZone, ANNOUNCEMENT_STORAGE_KEY]
    .map((v) => JSON.stringify(v).replaceAll("<", "\\u003c"))
    .join(",");
  return `(${applyAnnouncement.toString()})(${args});`;
}
