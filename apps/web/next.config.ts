import path from "node:path";
import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Hostinger runs the prebuilt standalone server (PRD: Deployment).
  output: "standalone",
  cacheComponents: true,
  partialPrefetching: true,
  // Trace workspace packages (packages/*) from the monorepo root.
  outputFileTracingRoot: path.join(import.meta.dirname, "../.."),
  transpilePackages: ["@gigastack/api-client"],
};

export default nextConfig;
