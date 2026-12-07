// Public entry point. Types come from src/generated/schema.d.ts, which
// `pnpm api-client:gen` writes from packages/contracts/openapi/openapi.yaml.
import type { components, paths } from "./generated/schema";

export type { components, paths };
export type Schemas = components["schemas"];

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    public readonly body: unknown,
  ) {
    super(`API request failed with status ${status}`);
  }
}

/**
 * Minimal typed GET helper. apps/web passes its own base URL
 * (Laravel at /api/v1, or the Prism mock on :4010).
 */
export async function apiGet<P extends keyof paths>(
  baseUrl: string,
  path: P,
  init?: RequestInit,
): Promise<
  paths[P] extends { get: { responses: { 200: { content: { "application/json": infer T } } } } } ? T : never
> {
  const response = await fetch(`${baseUrl.replace(/\/$/, "")}${String(path)}`, {
    ...init,
    method: "GET",
    headers: { Accept: "application/json", ...init?.headers },
  });

  if (!response.ok) {
    throw new ApiError(response.status, await response.json().catch(() => null));
  }

  return response.json();
}
