import { defineConfig } from "@hey-api/openapi-ts";

// Input is the bundled spec from @gigastack/contracts (its build runs first, see turbo.json).
// createApiClient(baseUrl, token) in src/client.ts builds on this output.
export default defineConfig({
  input: "../contracts/dist/openapi.json",
  output: {
    path: "src/generated",
    // Explicit .ts extensions so Node can run the generated code natively (node --test).
    module: { extension: ".ts" },
  },
  plugins: ["@hey-api/client-next", "@hey-api/typescript", "@hey-api/sdk", "zod"],
});
