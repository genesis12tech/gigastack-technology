import "server-only";
import { createApiClient, type ApiClient } from "@gigastack/api-client";

/**
 * The CMS API client with the read token (NFR-06: tokens stay on the server).
 * Until the FR-A endpoints are live, CMS_API_URL points to the Prism mock (pnpm contracts:mock).
 */
export function cmsReadClient(): ApiClient {
  const url = process.env.CMS_API_URL;
  const token = process.env.CMS_API_READ_TOKEN;
  if (!url || !token) throw new Error("CMS_API_URL and CMS_API_READ_TOKEN must be set");
  return createApiClient(url, token);
}
