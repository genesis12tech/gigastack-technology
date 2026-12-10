/**
 * Security headers on every path (NFR-07), set in next.config.ts. HSTS only in production
 * (SITE_ENV=production): it would pin http-only hosts (localhost, staging) to https.
 */
export type Header = { key: string; value: string };

export function securityHeaders(production: boolean): Header[] {
  return [
    ...(production ? [{ key: "Strict-Transport-Security", value: "max-age=63072000; includeSubDomains" }] : []),
    { key: "X-Content-Type-Options", value: "nosniff" },
    { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
    { key: "X-Frame-Options", value: "DENY" },
    { key: "Permissions-Policy", value: "camera=(), microphone=(), geolocation=(), interest-cohort=()" },
  ];
}
