import assert from "node:assert/strict";
import { readdirSync, readFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { describe, it } from "node:test";
import { fileURLToPath } from "node:url";

import { createApiClient } from "./client.ts";
import * as zod from "./generated/zod.gen.ts";

const fixtures = join(dirname(fileURLToPath(import.meta.url)), "../../contracts/fixtures");

function readFixture(op: string, file: string): unknown {
  return JSON.parse(readFileSync(join(fixtures, op, file), "utf8"));
}

interface Seen {
  url: string;
  headers: Headers;
}

// The client-next runtime calls fetch(url, init) with init.headers as a Headers instance.
function okFetch(seen: Seen[]): typeof fetch {
  return async (input, init) => {
    seen.push({ url: String(input), headers: new Headers(init?.headers) });
    return new Response(JSON.stringify(readFixture("getSettings", "default.json")), {
      status: 200,
      headers: { "content-type": "application/json" },
    });
  };
}

describe("createApiClient", () => {
  it("requests baseUrl without a double slash and sends auth and accept headers", async () => {
    const seen: Seen[] = [];
    const { client, sdk } = createApiClient("http://x/api/v1/", "t");
    client.setConfig({ fetch: okFetch(seen) });

    const result = await sdk.getSettings();

    assert.equal(seen.length, 1);
    const [req] = seen;
    assert.ok(req);
    assert.equal(req.url, "http://x/api/v1/settings");
    assert.equal(req.headers.get("authorization"), "Bearer t");
    assert.equal(req.headers.get("accept"), "application/json, application/problem+json");
    assert.equal(client.getConfig().baseUrl, "http://x/api/v1");
    assert.ok(result.data);
  });

  it("does not leak headers or tokens between clients", async () => {
    const seenA: Seen[] = [];
    const seenB: Seen[] = [];
    const a = createApiClient("http://a/api/v1", "token-a");
    const b = createApiClient("http://b/api/v1", "token-b");
    a.client.setConfig({ fetch: okFetch(seenA) });
    b.client.setConfig({ fetch: okFetch(seenB) });

    await a.sdk.getSettings();
    await b.sdk.getSettings();
    await a.sdk.getSettings();

    assert.deepEqual(
      seenA.map((r) => [r.url, r.headers.get("authorization")]),
      [
        ["http://a/api/v1/settings", "Bearer token-a"],
        ["http://a/api/v1/settings", "Bearer token-a"],
      ],
    );
    assert.deepEqual(
      seenB.map((r) => [r.url, r.headers.get("authorization")]),
      [["http://b/api/v1/settings", "Bearer token-b"]],
    );
  });
});

describe("generated zod schemas parse fixtures", () => {
  const jsonFiles = (op: string) => readdirSync(join(fixtures, op)).filter((f) => f.endsWith(".json") && f !== "404.json");

  for (const file of jsonFiles("getService")) {
    it(`getService/${file}`, () => {
      zod.zGetServiceResponse.parse(readFixture("getService", file));
    });
  }
  for (const file of jsonFiles("getSubService")) {
    it(`getSubService/${file}`, () => {
      zod.zGetSubServiceResponse.parse(readFixture("getSubService", file));
    });
  }
  it("getSettings/default.json", () => {
    zod.zGetSettingsResponse.parse(readFixture("getSettings", "default.json"));
  });
  it("getNavigation/default.json", () => {
    zod.zGetNavigationResponse.parse(readFixture("getNavigation", "default.json"));
  });
  it("getPage/home.json", () => {
    zod.zGetPageResponse.parse(readFixture("getPage", "home.json"));
  });
});
