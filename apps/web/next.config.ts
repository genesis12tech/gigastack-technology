import path from "node:path";
import type { NextConfig } from "next";
import { securityHeaders } from "./lib/security/headers";

const nextConfig: NextConfig = {
  // Hostinger runs the prebuilt standalone server (PRD: Deployment).
  output: "standalone",
  cacheComponents: true,
  partialPrefetching: true,
  // Trace workspace packages (packages/*) from the monorepo root.
  outputFileTracingRoot: path.join(import.meta.dirname, "../.."),
  transpilePackages: ["@gigastack/api-client"],
  // The Open Graph cards read their fonts from disk (app/og, W5).
  outputFileTracingIncludes: { "/og/[template]/[[...key]]": ["./assets/og/**"] },
  // NFR-07 on every path, assets and /api included; the CSP is set per request in proxy.ts.
  async headers() {
    return [{ source: "/:path*", headers: securityHeaders(process.env.SITE_ENV === "production") }];
  },
};

export default nextConfig;
