/**
 * The Content-Security-Policy (NFR-07; W5 decision 4), set per request by proxy.ts, which already holds
 * Settings. No nonces: a nonce would make every page dynamic and lose the prerendered pages. So inline
 * scripts are allowed (Next's flight data, next-themes, the announcement and custom-script installers),
 * and external code is limited to Turnstile, GA4/GTM, the Meta pixel and the hosts of the custom
 * scripts in Settings.integrations.scripts.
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
    ["img-src", "'self'", "data:", "blob:", "https://www.google-analytics.com", GTM, FACEBOOK, ...(cmsOrigin ? [cmsOrigin] : [])],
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

/** The https origins of the <script src> in a custom-scripts snippet, once each. */
export function scriptOrigins(html: string | null): string[] {
  if (!html) return [];
  const origins = new Set<string>();
  for (const m of html.matchAll(SCRIPT_SRC)) {
    const src = m[1] ?? m[2] ?? m[3] ?? "";
    try {
      const url = new URL(src);
      if (url.protocol === "https:") origins.add(url.origin);
    } catch {
      // Relative or malformed: same origin, or nothing to allow.
    }
  }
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
