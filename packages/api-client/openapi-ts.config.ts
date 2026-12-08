import { defineConfig } from "@hey-api/openapi-ts";

// Input is the bundled spec from @gigastack/contracts (its build runs first, see turbo.json).
// Phase F1 adds createApiClient(baseUrl, token) on top of this output.
export default defineConfig({
  input: "../contracts/dist/openapi.yaml",
  output: "src/generated",
  plugins: ["@hey-api/client-next", "@hey-api/typescript", "@hey-api/sdk", "zod"],
});
