import { mkdirSync, mkdtempSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import path from "node:path";
import { NextRequest } from "next/server";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type * as previewModule from "./preview";
import { tagsFor } from "@/lib/api/tags";
import { INTERNAL_HEADER, internalToken } from "./maintenance";
import { isPreview, resetPreviewModeId } from "./preview";
import { matchRedirect, normalizePath } from "./redirects";
import { forgetTags, remember, RETRY_MS, TTL_MS } from "./tag-cache";

type PreviewModule = typeof previewModule;

const state = vi.hoisted(() => ({
  maintenance: { enabled: false, message: null as string | null },
  redirects: [] as { from: string; to: string; type: 301 | 302 }[],
  scriptOrigins: [] as string[],
}));
const preview = vi.hoisted(() => ({ id: null as string | null }));
vi.mock("./state", () => ({ proxyState: async () => state }));
// The proxy's view of the build's preview id; the manifest reader itself is tested through importActual.
vi.mock("./preview", async (original) => ({ ...(await original<PreviewModule>()), previewModeId: () => preview.id }));

describe("redirects", () => {
  const rules = [
    { from: "/our-services", to: "/services", type: 301 as const },
    { from: "/Blog/", to: "/insights?from=blog", type: 302 as const },
    { from: "/loop", to: "/loop/", type: 301 as const },
  ];

  it("normalizes trailing slashes and case", () => {
    expect(normalizePath("/Blog/")).toBe("/blog");
    expect(normalizePath("/")).toBe("/");
  });

  it("matches, keeps the visitor's query unless the target has one, and ignores self-redirects", () => {
    expect(matchRedirect(rules, "/our-services/", "?ref=nav")).toEqual({ to: "/services?ref=nav", status: 301 });
    expect(matchRedirect(rules, "/blog", "?x=1")).toEqual({ to: "/insights?from=blog", status: 302 });
    expect(matchRedirect(rules, "/loop", "")).toBeNull();
    expect(matchRedirect(rules, "/services", "")).toBeNull();
  });

  it("puts the visitor's query before the target's #fragment", () => {
    const anchored = [{ from: "/old", to: "/services#seo", type: 301 as const }];
    expect(matchRedirect(anchored, "/old", "?utm_source=x")).toEqual({ to: "/services?utm_source=x#seo", status: 301 });
    expect(matchRedirect(anchored, "/old", "")).toEqual({ to: "/services#seo", status: 301 });
    const both = [{ from: "/old", to: "/services?tab=1#seo", type: 301 as const }];
    expect(matchRedirect(both, "/old", "?utm_source=x")).toEqual({ to: "/services?tab=1#seo", status: 301 });
  });
});

describe("tag cache", () => {
  beforeEach(() => forgetTags(["t"]));
  afterEach(() => vi.useRealTimers());

  it("loads once and keeps the value until a tag is forgotten", async () => {
    const load = vi.fn(async () => 1);
    expect(await remember("k", ["t"], load, 0)).toBe(1);
    expect(await remember("k", ["t"], load, 0)).toBe(1);
    expect(load).toHaveBeenCalledTimes(1);
    forgetTags(["other"]);
    await remember("k", ["t"], load, 0);
    expect(load).toHaveBeenCalledTimes(1);
    forgetTags(["t"]);
    await remember("k", ["t"], load, 0);
    expect(load).toHaveBeenCalledTimes(2);
  });

  it("serves the fallback after a failure and retries after RETRY_MS", async () => {
    vi.useFakeTimers();
    vi.spyOn(console, "error").mockImplementation(() => {});
    const load = vi.fn(async () => {
      throw new Error("down");
    });
    expect(await remember("k", ["t"], load, "fallback")).toBe("fallback");
    expect(await remember("k", ["t"], load, "fallback")).toBe("fallback");
    expect(load).toHaveBeenCalledTimes(1);
    vi.advanceTimersByTime(RETRY_MS + 1);
    await remember("k", ["t"], load, "fallback");
    expect(load).toHaveBeenCalledTimes(2);
  });

  it("expires after TTL_MS even if no one forgets its tags", async () => {
    vi.useFakeTimers();
    const load = vi.fn(async () => 1);
    await remember("k", ["t"], load, 0);
    vi.advanceTimersByTime(TTL_MS - 1);
    await remember("k", ["t"], load, 0);
    expect(load).toHaveBeenCalledTimes(1);
    vi.advanceTimersByTime(2);
    await remember("k", ["t"], load, 0);
    expect(load).toHaveBeenCalledTimes(2);
  });

  it("keeps serving the last good value while the API is down", async () => {
    vi.useFakeTimers();
    vi.spyOn(console, "error").mockImplementation(() => {});
    await remember("k", ["t"], async () => "good", "fallback");
    vi.advanceTimersByTime(TTL_MS + 1);
    expect(await remember("k", ["t"], async () => Promise.reject(new Error("down")), "fallback")).toBe("good");
  });

  it("shares one load between concurrent misses", async () => {
    let release!: (v: number) => void;
    const load = vi.fn(() => new Promise<number>((r) => (release = r)));
    const all = Promise.all([remember("k", ["t"], load, 0), remember("k", ["t"], load, 0), remember("k", ["t"], load, 0)]);
    await vi.waitFor(() => expect(load).toHaveBeenCalled());
    release(7);
    expect(await all).toEqual([7, 7, 7]);
    expect(load).toHaveBeenCalledTimes(1);
  });

  it("does not store a load that was running when its tag was forgotten", async () => {
    let release!: (v: string) => void;
    const stale = remember("k", ["t"], () => new Promise<string>((r) => (release = r)), "fallback");
    forgetTags(["t"]); // the CMS changed while the old read was in flight
    const fresh = remember("k", ["t"], async () => "new", "fallback");
    await vi.waitFor(() => expect(release).toBeTypeOf("function"));
    release("old");
    expect(await stale).toBe("old");
    expect(await fresh).toBe("new");
    expect(await remember("k", ["t"], async () => "unused", "fallback")).toBe("new");
  });
});

describe("preview bypass", () => {
  afterEach(() => resetPreviewModeId());

  it("reads the build's preview mode id from the prerender manifest", async () => {
    const { previewModeId: real } = await vi.importActual<PreviewModule>("./preview");
    const dir = mkdtempSync(path.join(tmpdir(), "gs-preview-"));
    expect(real(dir)).toBeNull();
    resetPreviewModeId();
    mkdirSync(path.join(dir, ".next"));
    writeFileSync(path.join(dir, ".next", "prerender-manifest.json"), JSON.stringify({ preview: { previewModeId: "abc123" } }));
    expect(real(dir)).toBe("abc123");
  });

  it("accepts only the exact id", () => {
    expect(isPreview("abc123", "abc123")).toBe(true);
    expect(isPreview("abc124", "abc123")).toBe(false);
    expect(isPreview("abc", "abc123")).toBe(false);
    expect(isPreview(undefined, "abc123")).toBe(false);
    expect(isPreview("abc123", null)).toBe(false);
  });
});

describe("proxy", () => {
  const PAGE = "<!DOCTYPE html><html><body><h1>We’ll be right back</h1></body></html>";
  const request = (url: string, headers?: Record<string, string>) => new NextRequest(`http://localhost:3000${url}`, { headers });
  const fetchPage = vi.fn<(url: string | URL | Request, init?: RequestInit) => Promise<Response>>(async () => new Response(PAGE, { status: 200 }));

  beforeEach(() => {
    state.maintenance = { enabled: false, message: "Back soon." };
    state.redirects = [{ from: "/our-services", to: "/services", type: 301 }];
    preview.id = "build-id";
    forgetTags(tagsFor.getSettings());
    fetchPage.mockClear();
    vi.stubGlobal("fetch", fetchPage);
  });
  afterEach(() => vi.unstubAllGlobals());

  it("answers every page with the maintenance page, 503, while maintenance is on", async () => {
    const { proxy } = await import("@/proxy");
    state.maintenance.enabled = true;
    for (const url of ["/our-services", "/", "/maintenance"]) {
      const res = await proxy(request(url));
      expect(res.status).toBe(503);
      expect(res.headers.get("cache-control")).toBe("no-store");
      expect(res.headers.get("retry-after")).toBe("3600");
      expect(res.headers.get("content-type")).toBe("text/html; charset=utf-8");
      expect(await res.text()).toBe(PAGE);
    }
    // Fetched once over loopback, with this process's token, then kept.
    expect(fetchPage).toHaveBeenCalledTimes(1);
    const [url, init] = fetchPage.mock.calls[0]!;
    expect(String(url)).toBe("http://127.0.0.1:3000/maintenance");
    expect(new Headers(init?.headers).get(INTERNAL_HEADER)).toBe(internalToken());
  });

  it("lets its own fetch of /maintenance through, but not a guessed token", async () => {
    const { proxy } = await import("@/proxy");
    state.maintenance.enabled = true;
    expect((await proxy(request("/maintenance", { [INTERNAL_HEADER]: internalToken() }))).headers.get("x-middleware-next")).toBe("1");
    expect((await proxy(request("/maintenance", { [INTERNAL_HEADER]: "guess" }))).status).toBe(503);
  });

  it("serves a plain page with the message when the maintenance page cannot be fetched", async () => {
    const { proxy } = await import("@/proxy");
    vi.spyOn(console, "error").mockImplementation(() => {});
    fetchPage.mockRejectedValueOnce(new Error("refused"));
    state.maintenance = { enabled: true, message: "Back <soon>." };
    const res = await proxy(request("/"));
    expect(res.status).toBe(503);
    expect(await res.text()).toContain("<p>Back &lt;soon&gt;.</p>");
  });

  it("lets a CMS preview through maintenance, but not a forged cookie", async () => {
    const { proxy } = await import("@/proxy");
    state.maintenance.enabled = true;
    expect((await proxy(request("/", { cookie: "__prerender_bypass=build-id" }))).status).toBe(200);
    expect((await proxy(request("/", { cookie: "__prerender_bypass=guess" }))).status).toBe(503);
    preview.id = null; // next dev: no bypass
    expect((await proxy(request("/", { cookie: "__prerender_bypass=build-id" }))).status).toBe(503);
  });

  it("sends the CSP, with the custom scripts' hosts, on every answer: maintenance, redirect, rewrite and page", async () => {
    const { proxy } = await import("@/proxy");
    state.scriptOrigins = ["https://cdn.example"];
    const csp = (res: Response) => res.headers.get("content-security-policy") ?? "";
    expect(csp(await proxy(request("/about")))).toMatch(/script-src [^;]*https:\/\/cdn\.example/);
    expect(csp(await proxy(request("/our-services")))).toContain("default-src 'self'");
    expect(csp(await proxy(request("/maintenance")))).toContain("default-src 'self'");
    state.maintenance.enabled = true;
    expect(csp(await proxy(request("/")))).toContain("frame-ancestors 'none'");
  });

  it("redirects, and answers 404 for /maintenance while maintenance is off", async () => {
    const { proxy } = await import("@/proxy");
    const res = await proxy(request("/our-services?ref=nav"));
    expect(res.status).toBe(301);
    expect(res.headers.get("location")).toBe("http://localhost:3000/services?ref=nav");
    expect((await proxy(request("/maintenance"))).headers.get("x-middleware-rewrite")).toBe("http://localhost:3000/_gigastack-technology/not-a-page");
    expect((await proxy(request("/about"))).headers.get("x-middleware-next")).toBe("1");
    expect(fetchPage).not.toHaveBeenCalled();
  });
});
