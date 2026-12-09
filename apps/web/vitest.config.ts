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
  },
});
