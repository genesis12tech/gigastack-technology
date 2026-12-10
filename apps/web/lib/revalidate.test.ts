import ok200 from "@gigastack/contracts/fixtures-website/revalidateTags/200.json";
import problem400 from "@gigastack/contracts/fixtures-website/revalidateTags/400.json";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

// POST /api/revalidate (FR-W13, FR-A05; contract: packages/contracts/openapi/website.yaml).

const { revalidateTag } = vi.hoisted(() => ({ revalidateTag: vi.fn() }));
vi.mock("next/cache", () => ({ revalidateTag }));
const { forgetTags } = vi.hoisted(() => ({ forgetTags: vi.fn() }));
vi.mock("@/lib/proxy/tag-cache", () => ({ forgetTags }));

const { checkSecret, parseTags } = await import("./revalidate");
const { POST } = await import("@/app/api/revalidate/route");

const SECRET = "s3cret-value";
const post = (body: unknown, secret: string | null = SECRET) =>
  POST(
    new Request("http://localhost/api/revalidate", {
      method: "POST",
      headers: { "content-type": "application/json", ...(secret === null ? {} : { "x-revalidate-secret": secret }) },
      body: typeof body === "string" ? body : JSON.stringify(body),
    }),
  );

const keys = (o: object) => Object.keys(o).sort();

beforeEach(() => {
  vi.stubEnv("REVALIDATE_SECRET", SECRET);
  revalidateTag.mockClear();
  forgetTags.mockClear();
});
afterEach(() => vi.unstubAllEnvs());

describe("checkSecret", () => {
  it("matches only the configured, non-empty secret", () => {
    expect(checkSecret(SECRET, SECRET)).toBe(true);
    expect(checkSecret("s3cret-valuE", SECRET)).toBe(false);
    expect(checkSecret("short", SECRET)).toBe(false);
    expect(checkSecret(null, SECRET)).toBe(false);
    expect(checkSecret("", "")).toBe(false);
    expect(checkSecret("", undefined)).toBe(false);
  });
});

describe("parseTags", () => {
  it("accepts 1–100 known tags and drops duplicates", () => {
    expect(parseTags({ tags: ["page:home", "settings", "page:home"] })).toEqual({ ok: true, tags: ["page:home", "settings"] });
  });

  it.each([
    ["no body", null],
    ["no tags", {}],
    ["tags not a list", { tags: "all" }],
    ["an empty list", { tags: [] }],
    ["101 tags", { tags: Array.from({ length: 101 }, (_, i) => `page:p${i}`) }],
    ["a path in a tag", { tags: ["page:../x"] }],
    ["an unknown tag", { tags: ["everything"] }],
    ["a non-string", { tags: [42] }],
    ["an extra field", { tags: ["all"], force: true }],
  ])("refuses %s", (_name, body) => {
    expect(parseTags(body).ok).toBe(false);
  });
});

describe("POST /api/revalidate", () => {
  it.each([
    ["a wrong secret", "wrong"],
    ["no secret header", null],
  ])("is 401 problem+json for %s and revalidates nothing", async (_name, secret) => {
    const res = await post({ tags: ["all"] }, secret);
    expect(res.status).toBe(401);
    expect(res.headers.get("content-type")).toBe("application/problem+json");
    expect(revalidateTag).not.toHaveBeenCalled();
    expect(forgetTags).not.toHaveBeenCalled();
  });

  it("is 401 when REVALIDATE_SECRET is unset, even for an empty header", async () => {
    vi.stubEnv("REVALIDATE_SECRET", "");
    const res = await post({ tags: ["all"] }, "");
    expect(res.status).toBe(401);
    expect(revalidateTag).not.toHaveBeenCalled();
  });

  it.each([
    ["invalid JSON", "{nope"],
    ["{}", {}],
    ["empty tags", { tags: [] }],
    ["101 tags", { tags: Array.from({ length: 101 }, () => "all") }],
    ["a path in a tag", { tags: ["page:../x"] }],
  ])("is 400 problem+json for %s and revalidates nothing", async (_name, body) => {
    const res = await post(body);
    expect(res.status).toBe(400);
    expect(res.headers.get("content-type")).toBe("application/problem+json");
    expect(keys(await res.json())).toEqual(keys(problem400));
    expect(revalidateTag).not.toHaveBeenCalled();
    expect(forgetTags).not.toHaveBeenCalled();
  });

  it("revalidates each tag at once and clears the proxy's cache for them", async () => {
    const res = await post({ tags: ["page:home", "settings", "settings"] });
    expect(res.status).toBe(200);
    const body = await res.json();
    expect(keys(body)).toEqual(keys(ok200));
    expect(body.revalidated).toEqual(["page:home", "settings"]);
    expect(Number.isNaN(Date.parse(body.now))).toBe(false);
    expect(revalidateTag.mock.calls).toEqual([
      ["page:home", { expire: 0 }],
      ["settings", { expire: 0 }],
    ]);
    expect(forgetTags).toHaveBeenCalledWith(["page:home", "settings"]);
  });

  it("revalidates `all` alone, since every read carries it", async () => {
    const res = await post({ tags: ["page:home", "all"] });
    expect((await res.json()).revalidated).toEqual(["all"]);
    expect(revalidateTag.mock.calls).toEqual([["all", { expire: 0 }]]);
    expect(forgetTags).toHaveBeenCalledWith(["all"]);
  });
});
