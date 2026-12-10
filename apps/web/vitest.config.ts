import path from "node:path";
import { defineConfig } from "vitest/config";

export default defineConfig({
  resolve: {
    alias: {
      "@": import.meta.dirname,
      // The real package throws outside a React Server Components build.
      "server-only": path.join(import.meta.dirname, "test", "server-only.ts"),
    },
  },
  test: {
    environment: "node",
    // e2e/ is Playwright (pnpm test:e2e).
    exclude: ["node_modules/**", "e2e/**"],
  },
});
