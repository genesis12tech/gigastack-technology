import spec from "@gigastack/contracts/openapi.json";
import { describe, expect, it } from "vitest";
import { ALL, tagsFor } from "./tags";

type Operation = { operationId: string; "x-cache-tags"?: string[] };

const operations = Object.values(spec.paths as Record<string, Record<string, Operation>>).flatMap((path) =>
  Object.values(path).filter((op): op is Operation => typeof op === "object" && "operationId" in op),
);
const cached = operations.filter((op) => op["x-cache-tags"]?.length);

describe("cache tags", () => {
  it("cover every read the contract caches, with the contract's tags", () => {
    expect(Object.keys(tagsFor).sort()).toEqual(cached.map((op) => op.operationId).sort());
    for (const op of cached) {
      const fn = tagsFor[op.operationId as keyof typeof tagsFor] as (p: string) => string[];
      // Fill each {param} with its own name, e.g. page:{key} -> page:key.
      const expected = op["x-cache-tags"]!.map((tag) => tag.replace(/\{(\w+)\}/g, "$1"));
      const param = /\{(\w+)\}/.exec(op["x-cache-tags"]!.join())?.[1] ?? "";
      expect(fn(param), op.operationId).toEqual([...expected, ALL]);
    }
  });

  it("tags every read with `all`, so the CMS can clear the whole cache with one tag", () => {
    expect(ALL).toBe("all");
  });
});
