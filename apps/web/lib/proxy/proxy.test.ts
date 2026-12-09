import { mkdirSync, mkdtempSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import path from "node:path";
import { NextRequest } from "next/server";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type * as previewModule from "./preview";
import { isPreview, resetPreviewModeId } from "./preview";
import { matchRedirect, normalizePath } from "./redirects";
import { forgetTags, remember, RETRY_MS } from "./tag-cache";

type PreviewModule = typeof previewModule;

const state = vi.hoisted(() => ({ maintenance: false, redirects: [] as { from: string; to: string; type: 301 | 302 }[] }));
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
  const request = (url: string, cookie?: string) =>
    new NextRequest(`http://localhost:3000${url}`, cookie ? { headers: { cookie } } : undefined);

  beforeEach(() => {
    state.maintenance = false;
    state.redirects = [{ from: "/our-services", to: "/services", type: 301 }];
    preview.id = "build-id";
  });

  it("answers every page with the 503 maintenance page while maintenance is on", async () => {
    const { proxy } = await import("@/proxy");
    state.maintenance = true;
    const res = await proxy(request("/our-services"));
    expect(res.status).toBe(503);
    expect(res.headers.get("x-middleware-rewrite")).toBe("http://localhost:3000/maintenance");
    expect(res.headers.get("cache-control")).toBe("no-store");
    expect(res.headers.get("retry-after")).toBe("3600");
  });

  it("lets a CMS preview through maintenance, but not a forged cookie", async () => {
    const { proxy } = await import("@/proxy");
    state.maintenance = true;
    expect((await proxy(request("/", "__prerender_bypass=build-id"))).status).toBe(200);
    expect((await proxy(request("/", "__prerender_bypass=guess"))).status).toBe(503);
    preview.id = null; // next dev: no bypass
    expect((await proxy(request("/", "__prerender_bypass=build-id"))).status).toBe(503);
  });

  it("redirects, and hides /maintenance while maintenance is off", async () => {
    const { proxy } = await import("@/proxy");
    const res = await proxy(request("/our-services?ref=nav"));
    expect(res.status).toBe(301);
    expect(res.headers.get("location")).toBe("http://localhost:3000/services?ref=nav");
    expect((await proxy(request("/maintenance"))).headers.get("x-middleware-rewrite")).toBe("http://localhost:3000/_not-found");
    expect((await proxy(request("/about"))).headers.get("x-middleware-next")).toBe("1");
  });
});
