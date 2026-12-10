/**
 * The Content-Security-Policy (NFR-07; W5 decision 4), set per request by proxy.ts, which already holds
 * Settings. No nonces: a nonce would make every page dynamic and lose the prerendered pages. So inline
 * scripts are allowed (Next's flight data, next-themes, the announcement and custom-script installers),
 * and external code is limited to Turnstile, GA4/GTM, the Meta pixel and the hosts the custom
 * scripts in Settings.integrations.scripts load from.
 */
export type CspOptions = { dev: boolean; cmsOrigin: string | null; scriptOrigins: string[] };

const TURNSTILE = "https://challenges.cloudflare.com";
const GTM = "https://www.googletagmanager.com";
const FACEBOOK = "https://www.facebook.com";

export function contentSecurityPolicy({ dev, cmsOrigin, scriptOrigins }: CspOptions): string {
  const directives: [string, ...string[]][] = [
    ["default-src", "'self'"],
    ["script-src", "'self'", "'unsafe-inline'", ...(dev ? ["'unsafe-eval'"] : []), TURNSTILE, GTM, "https://connect.facebook.net", ...scriptOrigins],
    ["style-src", "'self'", "'unsafe-inline'"],
    ["img-src", "'self'", "data:", "blob:", "https://www.google-analytics.com", GTM, FACEBOOK, ...(cmsOrigin ? [cmsOrigin] : []), ...scriptOrigins],
    ["font-src", "'self'"],
    ["connect-src", "'self'", "https://*.google-analytics.com", "https://*.analytics.google.com", GTM, FACEBOOK, TURNSTILE, ...scriptOrigins],
    ["frame-src", TURNSTILE, GTM],
    ["frame-ancestors", "'none'"],
    ["base-uri", "'self'"],
    ["form-action", "'self'"],
    ["object-src", "'none'"],
  ];
  return directives.map((d) => d.join(" ")).join("; ");
}

const SCRIPT_SRC = /<script\b[^>]*?\bsrc\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+))/gi;
const SCRIPT_TEXT = /<script\b[^>]*>([\s\S]*?)<\/script\s*>/gi;
const HTTPS_HOST = /https:\/\/[a-z0-9.-]+(?::\d+)?/gi;

/**
 * The https origins a custom-scripts snippet loads from, once each: its <script src>, and the hosts its
 * inline code names (vendor loaders such as Hotjar or Clarity inject their script from code). These
 * hosts may serve scripts, take beacons and pixels (script-src, connect-src, img-src); the admin who
 * pasted the snippet already trusts them.
 */
export function scriptOrigins(html: string | null): string[] {
  if (!html) return [];
  const origins = new Set<string>();
  const add = (value: string) => {
    try {
      const url = new URL(value);
      if (url.protocol === "https:") origins.add(url.origin);
    } catch {
      // Relative or malformed: same origin, or nothing to allow.
    }
  };
  for (const m of html.matchAll(SCRIPT_SRC)) add(m[1] ?? m[2] ?? m[3] ?? "");
  for (const m of html.matchAll(SCRIPT_TEXT)) for (const host of (m[1] ?? "").match(HTTPS_HOST) ?? []) add(host);
  return [...origins];
}

/** The CMS's origin (CMS_API_URL), whose uploads the pages show. */
export function cmsOrigin(): string | null {
  try {
    return process.env.CMS_API_URL ? new URL(process.env.CMS_API_URL).origin : null;
  } catch {
    return null;
  }
}
