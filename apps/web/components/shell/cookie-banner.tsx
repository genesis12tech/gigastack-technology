"use client";

import type { Settings } from "@gigastack/api-client";
import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import { Button } from "@/components/ui";
import {
  CONSENT_EVENT, CONSENT_REOPEN_EVENT, consentCookie, decide, readConsent, type Consent,
} from "@/lib/consent";
import { cn } from "@/lib/utils";

/**
 * Reference .cookie-notice (FR-W08): shown until the visitor chooses, and again from the footer's
 * "Cookie settings". Accept grants the categories Settings.cookies offers, Reject only the essential
 * ones; the choice goes to the gs_consent cookie and to ConsentedScripts through CONSENT_EVENT.
 *
 * style "bar" is the reference notice. "box" has no website design: it is the same notice at the CMS
 * preview's 360px width, its buttons sharing the row.
 */
type Props = {
  text: string;
  style: Settings["cookies"]["style"];
  categories: Settings["cookies"]["categories"];
  privacyHref: string | null;
};

export function CookieBanner({ text, style, categories, privacyHref }: Props) {
  const [open, setOpen] = useState(false);
  const acceptRef = useRef<HTMLButtonElement>(null);
  const focusOnOpen = useRef(false);

  useEffect(() => {
    // As the reference: shown when there is no choice yet, or with ?cookies=show / #cookies=show.
    const ask = /[?&#]cookies=show/.test(location.search + "#" + location.hash.slice(1));
    // eslint-disable-next-line react-hooks/set-state-in-effect -- the cookie is only readable after hydration.
    if (ask || readConsent(document.cookie) === null) setOpen(true);
    const reopen = () => {
      focusOnOpen.current = true;
      setOpen(true);
    };
    document.addEventListener(CONSENT_REOPEN_EVENT, reopen);
    return () => document.removeEventListener(CONSENT_REOPEN_EVENT, reopen);
  }, []);

  useEffect(() => {
    if (open && focusOnOpen.current) {
      focusOnOpen.current = false;
      acceptRef.current?.focus();
    }
  }, [open]);

  function choose(choice: "accepted" | "rejected") {
    const consent: Consent = decide(choice, categories);
    document.cookie = consentCookie(consent, location.protocol === "https:");
    setOpen(false);
    document.dispatchEvent(new CustomEvent(CONSENT_EVENT, { detail: consent }));
  }

  if (!open) return null;

  return (
    <div
      id="cookie-notice"
      role="region"
      aria-label="Cookie notice"
      className={cn(
        "fixed z-60 left-6 bottom-6 p-6 flex flex-col gap-4 rounded-lg shadow-raised",
        "bg-surface-card border-(length:--border-width) border-solid border-border-subtle text-(length:--font-size-small)",
        style === "box" ? "max-w-(--width-toast)" : "max-w-(--width-cookie)",
        "max-md:left-(--gutter-mobile) max-md:right-(--gutter-mobile) max-md:bottom-(--gutter-mobile) max-md:max-w-none max-md:p-5",
      )}
    >
      <p>
        {text}
        {privacyHref && (
          <>
            {" "}
            <Link href={privacyHref} className="text-primary font-semibold">Privacy Policy</Link>
          </>
        )}
      </p>
      <div className="flex gap-3 justify-end">
        <Button variant="secondary" onClick={() => choose("rejected")} className={cn("max-md:flex-1", style === "box" && "flex-1")}>
          Reject
        </Button>
        <Button ref={acceptRef} onClick={() => choose("accepted")} className={cn("max-md:flex-1", style === "box" && "flex-1")}>
          Accept
        </Button>
      </div>
    </div>
  );
}

/** The footer's "Cookie settings" (.cookie-reopen). */
export function CookieReopen({ className }: { className?: string }) {
  return (
    <button
      type="button"
      onClick={() => document.dispatchEvent(new Event(CONSENT_REOPEN_EVENT))}
      className={cn("bg-transparent border-0 p-0 [font:inherit] text-inherit cursor-pointer", className)}
    >
      Cookie settings
    </button>
  );
}
