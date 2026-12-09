import { describe, expect, it } from "vitest";
import { contentSecurityPolicy, scriptOrigins, securityHeaders } from "./index";

// NFR-07: CSP, HSTS, X-Content-Type-Options and Referrer-Policy (W5 decision 4).

describe("securityHeaders", () => {
  it("sends HSTS in production only", () => {
    expect(securityHeaders(true)).toEqual([
      { key: "Strict-Transport-Security", value: "max-age=63072000; includeSubDomains" },
      { key: "X-Content-Type-Options", value: "nosniff" },
      { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
      { key: "X-Frame-Options", value: "DENY" },
      { key: "Permissions-Policy", value: "camera=(), microphone=(), geolocation=(), interest-cohort=()" },
    ]);
    expect(securityHeaders(false).map((h) => h.key)).not.toContain("Strict-Transport-Security");
    expect(securityHeaders(false)).toHaveLength(4);
  });
});

describe("contentSecurityPolicy", () => {
  const directives = (csp: string) => new Map(csp.split("; ").map((d) => [d.split(" ")[0]!, d.split(" ").slice(1)]));

  it("allows the site, Turnstile, GA4/GTM, the Meta pixel, the CMS's images and the custom scripts' hosts", () => {
    const csp = directives(contentSecurityPolicy({ dev: false, cmsOrigin: "https://cms.gigastacktechnology.in", scriptOrigins: ["https://cdn.example"] }));
    expect(csp.get("default-src")).toEqual(["'self'"]);
    expect(csp.get("script-src")).toEqual([
      "'self'", "'unsafe-inline'", "https://challenges.cloudflare.com", "https://www.googletagmanager.com", "https://connect.facebook.net", "https://cdn.example",
    ]);
    expect(csp.get("style-src")).toEqual(["'self'", "'unsafe-inline'"]);
    expect(csp.get("img-src")).toEqual([
      "'self'", "data:", "blob:", "https://www.google-analytics.com", "https://www.googletagmanager.com", "https://www.facebook.com", "https://cms.gigastacktechnology.in",
    ]);
    expect(csp.get("font-src")).toEqual(["'self'"]);
    expect(csp.get("connect-src")).toEqual([
      "'self'", "https://*.google-analytics.com", "https://*.analytics.google.com", "https://www.googletagmanager.com", "https://www.facebook.com",
      "https://challenges.cloudflare.com", "https://cdn.example",
    ]);
    expect(csp.get("frame-src")).toEqual(["https://challenges.cloudflare.com", "https://www.googletagmanager.com"]);
    expect(csp.get("frame-ancestors")).toEqual(["'none'"]);
    expect(csp.get("base-uri")).toEqual(["'self'"]);
    expect(csp.get("form-action")).toEqual(["'self'"]);
    expect(csp.get("object-src")).toEqual(["'none'"]);
    expect(csp.get("script-src")).not.toContain("'unsafe-eval'");
  });

  it("adds 'unsafe-eval' in development only, and no CMS origin when there is none", () => {
    const csp = directives(contentSecurityPolicy({ dev: true, cmsOrigin: null, scriptOrigins: [] }));
    expect(csp.get("script-src")).toContain("'unsafe-eval'");
    expect(csp.get("img-src")).not.toContain("null");
  });
});

describe("scriptOrigins", () => {
  it("lists the https origins of the custom scripts' src, once each", () => {
    expect(
      scriptOrigins(
        '<script src="https://a.example/x.js"></script><script src="http://b.example/y.js"></script><script src="/z.js"></script>' +
          "<script async src='https://a.example/other.js'></script><SCRIPT SRC=https://c.example/c.js></SCRIPT>",
      ),
    ).toEqual(["https://a.example", "https://c.example"]);
    expect(scriptOrigins(null)).toEqual([]);
    expect(scriptOrigins("<p>no scripts</p>")).toEqual([]);
  });
});
