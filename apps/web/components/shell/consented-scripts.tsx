"use client";

import type { Settings } from "@gigastack/api-client";
import { GoogleAnalytics, GoogleTagManager } from "@next/third-parties/google";
import Script from "next/script";
import { useEffect, useRef, useState } from "react";
import { allowedTags, CONSENT_EVENT, readConsent, type Consent } from "@/lib/consent";

/**
 * GA4, GTM and the Meta pixel from Settings.integrations.analytics, loaded only once the visitor grants
 * their category (FR-W08, NFR-08). A tag cannot be unloaded, so withdrawing consent reloads the page.
 */
export function ConsentedScripts({ analytics }: { analytics: Settings["integrations"]["analytics"] }) {
  const [consent, setConsent] = useState<Consent | null>(null);
  const current = useRef<Consent | null>(null);

  useEffect(() => {
    current.current = readConsent(document.cookie);
    setConsent(current.current);
    const onChoice = (event: Event) => {
      const next = (event as CustomEvent<Consent>).detail;
      const previous = current.current;
      if (previous && ((previous.analytics && !next.analytics) || (previous.marketing && !next.marketing))) {
        location.reload();
        return;
      }
      current.current = next;
      setConsent(next);
    };
    document.addEventListener(CONSENT_EVENT, onChoice);
    return () => document.removeEventListener(CONSENT_EVENT, onChoice);
  }, []);

  const tags = allowedTags(analytics, consent);
  return (
    <>
      {tags.ga4 && <GoogleAnalytics gaId={tags.ga4} />}
      {tags.gtm && <GoogleTagManager gtmId={tags.gtm} />}
      {tags.metaPixel && (
        <Script id="meta-pixel" strategy="afterInteractive">
          {`!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',${JSON.stringify(tags.metaPixel)});fbq('track','PageView');`}
        </Script>
      )}
    </>
  );
}
