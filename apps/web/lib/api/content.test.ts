import settings from "@gigastack/contracts/fixtures/getSettings/default.json";
import legal from "@gigastack/contracts/fixtures/getLegalPage/privacy-policy.json";
import { beforeEach, describe, expect, it, vi } from "vitest";

const cacheLife = vi.fn();
const cacheTag = vi.fn();
vi.mock("next/cache", () => ({ cacheLife, cacheTag }));
// Outside draft mode every getter serves the published, cached read (lib/api/preview.ts).
vi.mock("next/headers", () => ({ draftMode: async () => ({ isEnabled: false }), cookies: async () => { throw new Error("cookies() outside draft mode"); } }));

const sdk = { getSettings: vi.fn(), getLegalPage: vi.fn(), getSubService: vi.fn() };
vi.mock("./client", () => ({ cmsReadClient: () => ({ sdk }), mockExample: () => ({}) }));

const api = await import("./index");

const ok = (data: unknown) => ({ data, error: undefined, response: { status: 200 } });
const status = (code: number) => ({ data: undefined, error: { status: code }, response: { status: code } });

describe("lib/api reads", () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it("caches settings under its tag and `all`, without a time limit, and parses with the contract", async () => {
    sdk.getSettings.mockResolvedValue(ok(settings));
    expect(await api.getSettings()).toEqual(settings);
    expect(cacheTag).toHaveBeenCalledWith("settings", "all");
    expect(cacheLife).toHaveBeenCalledWith("max");
  });

  it("tags a slug read with its slug and passes the path parameters", async () => {
    sdk.getLegalPage.mockResolvedValue(ok(legal));
    await api.getLegalPage("privacy-policy");
    expect(sdk.getLegalPage).toHaveBeenCalledWith({ path: { slug: "privacy-policy" } });
    expect(cacheTag).toHaveBeenCalledWith("legal:privacy-policy", "all");
  });

  it("tags a sub-service by its slug and passes pillar and slug", async () => {
    sdk.getSubService.mockResolvedValue(status(404));
    await api.getSubService("web-design", "landing-page-design");
    expect(sdk.getSubService).toHaveBeenCalledWith({ path: { pillar: "web-design", slug: "landing-page-design" } });
    expect(cacheTag).toHaveBeenCalledWith("sub-service:landing-page-design", "all");
  });

  it("returns null for a 404 (draft or unknown) so the page can call notFound()", async () => {
    sdk.getLegalPage.mockResolvedValue(status(404));
    expect(await api.getLegalPage("terms")).toBeNull();
  });

  it("throws on other API errors and on payloads that break the contract, so nothing wrong is cached", async () => {
    sdk.getLegalPage.mockResolvedValue(status(500));
    await expect(api.getLegalPage("terms")).rejects.toThrow(/GET legal\/terms failed: 500/);
    sdk.getSettings.mockResolvedValue(ok({ brand: {} }));
    await expect(api.getSettings()).rejects.toThrow();
  });

  it("treats a 404 on a singleton read as an error, not as missing content", async () => {
    sdk.getSettings.mockResolvedValue(status(404));
    await expect(api.getSettings()).rejects.toThrow(/404/);
  });
});
