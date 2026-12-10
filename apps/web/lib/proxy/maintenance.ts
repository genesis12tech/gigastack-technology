/**
 * The maintenance response (FR-W10): app/maintenance's page, with status 503.
 *
 * A rewrite cannot carry the status: `next start` serves the prerendered page with its cached 200 (W2
 * review, checked against a production build). So the proxy produces the response itself, as the proxy
 * docs allow: it fetches its own /maintenance over loopback once (marked with a per-process token, so
 * that request is let through to the page) and keeps the HTML under the Settings tags, like the rest of
 * the proxy's CMS state. If that fetch fails, a plain page with the configured message is served instead.
 */
import { randomUUID } from "node:crypto";
import { NextResponse, type NextRequest } from "next/server";
import { tagsFor } from "@/lib/api/tags";
import { remember } from "./tag-cache";

export const MAINTENANCE_PATH = "/maintenance";
export const INTERNAL_HEADER = "x-gigastack-technology-maintenance";

const TOKEN = Symbol.for("gigastack-technology.maintenance-token");

/** A secret for this server process: only the proxy's own fetch carries it. */
export function internalToken(): string {
  const g = globalThis as unknown as Record<symbol, string | undefined>;
  return (g[TOKEN] ??= randomUUID());
}

/** Whether this is the proxy's own fetch of the maintenance page. */
export function isInternal(request: NextRequest): boolean {
  return request.headers.get(INTERNAL_HEADER) === internalToken();
}

/** This server, over loopback: the standalone server's PORT, else the port the request came in on. */
export function internalOrigin(request: NextRequest): string {
  const port = process.env.PORT || request.nextUrl.port || "3000";
  return `http://127.0.0.1:${port}`;
}

const HEADERS = {
  "Content-Type": "text/html; charset=utf-8",
  "Cache-Control": "no-store",
  "Retry-After": "3600",
} as const;

function escape(text: string): string {
  return text.replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c]!);
}

/** Used only when the page itself cannot be fetched. */
export function fallbackPage(message: string | null): string {
  return [
    '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">',
    '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">',
    "<title>We’ll be right back</title></head>",
    '<body><main id="main"><h1>We’ll be right back</h1>',
    message ? `<p>${escape(message)}</p>` : "",
    "</main></body></html>",
  ].join("");
}

export async function maintenanceResponse(request: NextRequest, message: string | null): Promise<NextResponse> {
  const html = await remember(
    "maintenance:html",
    tagsFor.getSettings(),
    async () => {
      const res = await fetch(`${internalOrigin(request)}${MAINTENANCE_PATH}`, {
        headers: { [INTERNAL_HEADER]: internalToken() },
        cache: "no-store",
        signal: AbortSignal.timeout(10_000),
      });
      if (!res.ok) throw new Error(`GET ${MAINTENANCE_PATH} answered ${res.status}`);
      return res.text();
    },
    fallbackPage(message),
  );
  return new NextResponse(html, { status: 503, headers: HEADERS });
}
