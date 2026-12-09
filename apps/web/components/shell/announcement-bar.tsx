import type { Settings } from "@gigastack/api-client";
import { X } from "lucide-react";
import Link from "next/link";
import { ICON_STROKE, iconSize } from "@/components/ui";
import { ANNOUNCEMENT_ID, announcementScript } from "@/lib/announcement";
import { cn } from "@/lib/utils";

/**
 * Settings.header.announcement above the header (FR-W09). No website design: it follows the CMS preview
 * (.pv-ann): a 40px centred bar of small semibold text, its link underlined, a close button on the right.
 * Gradient runs accent → primary → secondary, as the preview draws it.
 */
const STYLE: Record<Settings["header"]["announcement"]["style"], string> = {
  gradient: "bg-[linear-gradient(90deg,var(--color-accent),var(--color-primary),var(--color-secondary))] text-text-inverse",
  brand: "bg-primary text-text-on-primary",
  dark: "bg-surface-inverse text-text-inverse",
};

export function AnnouncementBar({ settings }: { settings: Settings }) {
  const a = settings.header.announcement;
  if (!a.enabled || !a.message) return null;

  return (
    <>
      <div
        id={ANNOUNCEMENT_ID}
        role="region"
        aria-label="Announcement"
        // The inline script below may set hidden before hydration.
        suppressHydrationWarning
        className={cn(
          "relative flex items-center justify-center gap-3 min-h-(--control-height-sm) py-2 px-10 text-center",
          "text-(length:--font-size-small) font-semibold [&[hidden]]:hidden",
          STYLE[a.style],
        )}
      >
        {a.href ? (
          <Link
            href={a.href}
            className="text-inherit underline underline-offset-2 focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-sm"
          >
            {a.message}
          </Link>
        ) : (
          <p>{a.message}</p>
        )}
        {a.dismissible && (
          // Wired by the inline script: hides the bar, remembered for 7 days. The 40px target keeps the
          // icon where .pv-ann .pv-x puts it, 24px from the edge.
          <button
            type="button"
            data-announcement-close
            aria-label="Close announcement"
            className={cn(
              "absolute right-1 top-1/2 -translate-y-1/2 flex items-center justify-center p-0",
              "size-(--control-height-sm) max-md:size-(--size-touch)",
              "bg-transparent border-0 text-inherit opacity-80 cursor-pointer hover:opacity-100",
              "focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-sm focus-visible:opacity-100",
            )}
          >
            <X className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
          </button>
        )}
      </div>
      <script dangerouslySetInnerHTML={{ __html: announcementScript(a, settings.region.timeZone) }} />
    </>
  );
}
