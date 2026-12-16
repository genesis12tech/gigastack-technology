import formFixes from "@gigastack/contracts/fixtures/getInsight/enquiry-form-fixes.json";
import about from "@gigastack/contracts/fixtures/getPage/about.json";
import legal from "@gigastack/contracts/fixtures/getLegalPage/terms.json";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

// Draft mode for the CMS Preview button (FR-W13, W5 decision 8; contract: website.yaml enableDraft).

const jar = new Map<string, string>();
const draft = { isEnabled: false, enable: vi.fn(() => { draft.isEnabled = true; }), disable: vi.fn(() => { draft.isEnabled = false; }) };
const cookieStore = {
  get: vi.fn((name: string) => (jar.has(name) ? { name, value: jar.get(name)! } : undefined)),
  // The third argument is the cookie options the route passes; the test reads them from mock.calls.
  set: vi.fn((...[name, value]: [name: string, value: string, options?: { maxAge?: number }]) => void jar.set(name, value)),
  delete: vi.fn((name: string) => void jar.delete(name)),
};
vi.mock("next/headers", () => ({ draftMode: async () => draft, cookies: async () => cookieStore }));
vi.mock("next/cache", () => ({ cacheLife: vi.fn(), cacheTag: vi.fn() }));

const sdk = { getPreview: vi.fn(), getInsight: vi.fn() };
vi.mock("./client", () => ({ cmsReadClient: () => ({ sdk }), mockExample: () => ({}) }));

const { draftFor, fetchPreview, PREVIEW_ITEM_COOKIE } = await import("./preview");
const api = await import("./index");
const draftRoute = await import("@/app/api/draft/route");
const disableRoute = await import("@/app/api/draft/disable/route");

const ID = "01J9ZQ3X8K4M2N5P7R9T1V3W5Y";
const ok = (data: unknown) => ({ data, error: undefined, response: { status: 200 } });
const status = (code: number) => ({ data: undefined, error: { status: code }, response: { status: code } });
const future = () => Math.floor(Date.now() / 1000) + 600;
const draftInsight = { ...formFixes, title: "DRAFT title" };
const cookieFor = (key: string, type = "insight") => JSON.stringify({ type, key, id: ID, expires: future(), signature: "sig" });

const open = (query: Record<string, string | number>) =>
  draftRoute.GET(new Request(`http://localhost/api/draft?${new URLSearchParams(query as Record<string, string>)}`) as never);

beforeEach(() => {
  vi.clearAllMocks();
  jar.clear();
  draft.isEnabled = false;
});
afterEach(() => vi.unstubAllEnvs());

describe("fetchPreview", () => {
  it("asks the CMS with the signed values, uncached, and returns the item's key, path and draft", async () => {
    sdk.getPreview.mockResolvedValue(ok(draftInsight));
    const expires = future();
    expect(await fetchPreview("insight", ID, expires, "sig")).toEqual({ key: "enquiry-form-fixes", path: formFixes.href, data: draftInsight });
    expect(sdk.getPreview).toHaveBeenCalledWith(
      expect.objectContaining({ path: { type: "insight", id: ID }, query: { expires, signature: "sig" }, cache: "no-store" }),
    );
  });

  it("knows where pages and legal pages live", async () => {
    sdk.getPreview.mockResolvedValue(ok(about));
    expect(await fetchPreview("page", ID, future(), "sig")).toMatchObject({ key: "about", path: "/about" });
    sdk.getPreview.mockResolvedValue(ok(legal));
    expect(await fetchPreview("legal", ID, future(), "sig")).toMatchObject({ key: "terms", path: "/terms" });
  });

  it("is null when the CMS refuses the link or the draft does not match the type", async () => {
    sdk.getPreview.mockResolvedValue(status(403));
    expect(await fetchPreview("insight", ID, future(), "bad")).toBeNull();
    sdk.getPreview.mockResolvedValue(ok(about));
    expect(await fetchPreview("insight", ID, future(), "sig")).toBeNull();
  });
});

describe("draftFor", () => {
  it("is null without draft mode and does not read cookies", async () => {
    jar.set(PREVIEW_ITEM_COOKIE, cookieFor("enquiry-form-fixes"));
    expect(await draftFor("insight", "enquiry-form-fixes")).toBeNull();
    expect(cookieStore.get).not.toHaveBeenCalled();
    expect(sdk.getPreview).not.toHaveBeenCalled();
  });

  it("returns the draft for the previewed item only", async () => {
    draft.isEnabled = true;
    jar.set(PREVIEW_ITEM_COOKIE, cookieFor("enquiry-form-fixes"));
    sdk.getPreview.mockResolvedValue(ok(draftInsight));
    expect(await draftFor("insight", "enquiry-form-fixes")).toEqual(draftInsight);
    expect(await draftFor("insight", "mobile-performance")).toBeNull();
    expect(await draftFor("case-study", "enquiry-form-fixes")).toBeNull();
  });

  it("is null once the link has expired or the cookie is not ours", async () => {
    draft.isEnabled = true;
    jar.set(PREVIEW_ITEM_COOKIE, cookieFor("enquiry-form-fixes"));
    sdk.getPreview.mockResolvedValue(status(403));
    expect(await draftFor("insight", "enquiry-form-fixes")).toBeNull();
    jar.set(PREVIEW_ITEM_COOKIE, "{not json");
    expect(await draftFor("insight", "enquiry-form-fixes")).toBeNull();
    jar.set(PREVIEW_ITEM_COOKIE, JSON.stringify({ type: "insight", key: "enquiry-form-fixes" }));
    expect(await draftFor("insight", "enquiry-form-fixes")).toBeNull();
  });
});

describe("lib/api getters in draft mode", () => {
  it("serve the draft of the previewed item and the published content of everything else", async () => {
    draft.isEnabled = true;
    jar.set(PREVIEW_ITEM_COOKIE, cookieFor("enquiry-form-fixes"));
    sdk.getPreview.mockResolvedValue(ok(draftInsight));
    sdk.getInsight.mockResolvedValue(ok(formFixes));
    expect((await api.getInsight("enquiry-form-fixes"))?.title).toBe("DRAFT title");
    expect((await api.getInsight("mobile-performance"))?.title).toBe(formFixes.title);
  });
});

describe("GET /api/draft", () => {
  it("is 400 problem+json without every parameter", async () => {
    const res = await open({ type: "insight", id: ID, expires: future() });
    expect(res.status).toBe(400);
    expect(res.headers.get("content-type")).toBe("application/problem+json");
    expect(sdk.getPreview).not.toHaveBeenCalled();
  });

  it("is 400 for an unknown type or a malformed id", async () => {
    expect((await open({ type: "settings", id: ID, expires: future(), signature: "s" })).status).toBe(400);
    expect((await open({ type: "insight", id: "nope", expires: future(), signature: "s" })).status).toBe(400);
  });

  it("accepts a lower-case CMS id and passes it on unchanged, since the signature fits that exact id", async () => {
    const lower = ID.toLowerCase();
    sdk.getPreview.mockResolvedValue(ok(draftInsight));
    const expires = future();
    const res = await open({ type: "insight", id: lower, expires, signature: "sig" });
    expect(res.status).toBe(307);
    expect(sdk.getPreview).toHaveBeenCalledWith(expect.objectContaining({ path: { type: "insight", id: lower } }));
    expect(JSON.parse(jar.get(PREVIEW_ITEM_COOKIE)!)).toMatchObject({ id: lower });
  });

  it("is 400 for an id with a letter outside the ULID alphabet or the wrong length", async () => {
    expect((await open({ type: "insight", id: ID.slice(0, 25) + "U", expires: future(), signature: "s" })).status).toBe(400);
    expect((await open({ type: "insight", id: ID.toLowerCase() + "a", expires: future(), signature: "s" })).status).toBe(400);
  });

  it("is 401 when the CMS refuses the signature, and sets no cookie", async () => {
    sdk.getPreview.mockResolvedValue(status(403));
    const res = await open({ type: "insight", id: ID, expires: future(), signature: "bad" });
    expect(res.status).toBe(401);
    expect(draft.enable).not.toHaveBeenCalled();
    expect(jar.has(PREVIEW_ITEM_COOKIE)).toBe(false);
  });

  it("turns draft mode on, remembers the item and redirects to its page", async () => {
    sdk.getPreview.mockResolvedValue(ok(draftInsight));
    const expires = future();
    const res = await open({ type: "insight", id: ID, expires, signature: "sig" });
    expect(res.status).toBe(307);
    expect(res.headers.get("location")).toBe(formFixes.href);
    expect(draft.enable).toHaveBeenCalled();
    expect(JSON.parse(jar.get(PREVIEW_ITEM_COOKIE)!)).toEqual({ type: "insight", key: "enquiry-form-fixes", id: ID, expires, signature: "sig" });
    const options = cookieStore.set.mock.calls[0]![2]!;
    expect(options).toMatchObject({ httpOnly: true, sameSite: "lax", path: "/" });
    expect(options.maxAge).toBeGreaterThan(590);
    expect(options.maxAge).toBeLessThanOrEqual(600);
  });
});

describe("GET /api/draft/disable", () => {
  it("leaves draft mode, forgets the item and goes home", async () => {
    jar.set(PREVIEW_ITEM_COOKIE, cookieFor("enquiry-form-fixes"));
    const res = await disableRoute.GET();
    expect(res.status).toBe(307);
    expect(res.headers.get("location")).toBe("/");
    expect(draft.disable).toHaveBeenCalled();
    expect(jar.has(PREVIEW_ITEM_COOKIE)).toBe(false);
  });
});
