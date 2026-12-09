import type { Settings } from "@gigastack/api-client";
import { ArrowUp } from "lucide-react";
import { ICON_STROKE } from "@/components/ui";
import { whatsappHref } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { WhatsAppIcon } from "./icons";

/**
 * Settings.components.floating (FR-W09): the WhatsApp button (bottom right, using the WhatsApp number in
 * Contact & social) and the back-to-top button on long pages. No website design: sized and coloured as
 * the CMS preview draws them (.pv-fab), with the theme's raised shadow.
 *
 * Back-to-top needs no script: it fades in over the last tenth of the first screen of scrolling (a
 * scroll-driven animation; browsers without one show it all the time), and #top scrolls to the top of
 * the document, smoothly unless reduced motion (base.css).
 */
const FAB = cn(
  "flex items-center justify-center size-(--size-fab) rounded-pill shadow-raised [&_svg]:size-(--icon-lg)",
  "focus-visible:outline-none focus-visible:shadow-focus",
);

export function FloatingButtons({ settings }: { settings: Settings }) {
  const { floating } = settings.components;
  const whatsapp = floating.whatsapp ? settings.contact.channels.whatsapp : null;
  if (!whatsapp && !floating.backToTop) return null;

  return (
    <div className="fixed right-5 bottom-4 z-55 flex gap-(--space-2-5)">
      {floating.backToTop && (
        <a
          href="#top"
          aria-label="Back to top"
          className={cn(
            FAB,
            "bg-surface-card text-text-primary border-(length:--border-width) border-solid border-border-subtle",
            "fab-reveal",
          )}
        >
          <ArrowUp strokeWidth={ICON_STROKE} aria-hidden="true" />
        </a>
      )}
      {whatsapp && (
        <a
          href={whatsappHref(whatsapp)}
          target="_blank"
          rel="noopener"
          aria-label="Chat on WhatsApp"
          className={cn(FAB, "bg-whatsapp text-text-on-whatsapp")}
        >
          <WhatsAppIcon />
        </a>
      )}
    </div>
  );
}
