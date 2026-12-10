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

/** The CMS API client with the enquiries token (ability enquiries:create), for POST /enquiries only. */
export function cmsEnquiryClient(): ApiClient {
  const url = process.env.CMS_API_URL;
  const token = process.env.CMS_API_ENQUIRY_TOKEN;
  if (!url || !token) throw new Error("CMS_API_URL and CMS_API_ENQUIRY_TOKEN must be set");
  return createApiClient(url, token);
}

/**
 * Against the Prism mock (CMS_API_MOCK=1), a read of a path with parameters names its fixture: Prism
 * does not route on path parameters and would answer every slug with the first fixture. The key is the
 * last path parameter; an unknown key gets a 404, like the CMS (docs/api-change-process.md, "Using the
 * mock"). Against the CMS this adds nothing.
 */
export function mockExample(key: string): { headers?: Record<string, string> } {
  return process.env.CMS_API_MOCK === "1" ? { headers: { Prefer: `example=${key}` } } : {};
}
