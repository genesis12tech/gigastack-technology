import { createClient, createConfig, type Client } from "./generated/client/index.ts";
import * as generatedSdk from "./generated/sdk.gen.ts";

export type Sdk = typeof generatedSdk;

export interface ApiClient {
  /** The hey-api client-next instance owned by this API client. */
  client: Client;
  /** The generated SDK functions, already bound to `client`. */
  sdk: Sdk;
}

/**
 * Builds an isolated API client for the CMS: no module-level state, so two clients never share
 * headers, token or base URL. Generated SDK functions default to a shared module-level client,
 * so every function is wrapped to inject this client instead.
 */
export function createApiClient(baseUrl: string, token: string): ApiClient {
  const client = createClient(
    createConfig({
      baseUrl: baseUrl.replace(/\/+$/, ""),
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json, application/problem+json",
      },
    }),
  );

  const bound: Record<string, unknown> = {};
  for (const [name, fn] of Object.entries(generatedSdk)) {
    if (typeof fn !== "function") continue;
    bound[name] = (options?: object) => (fn as (o: object) => unknown)({ ...options, client });
  }

  return { client, sdk: bound as Sdk };
}
