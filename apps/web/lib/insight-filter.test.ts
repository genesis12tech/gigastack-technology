import { describe, expect, it } from "vitest";
import { filterStatus, topicFromParam } from "./insight-filter";
import { TOPIC_LABELS } from "./insight-topics";

// FR-W05: the insights topic filter held in ?topic=, as the reference script reads and announces it.

const topics = ["web-design", "development", "marketing"] as const;

describe("topicFromParam", () => {
  it("takes a known topic", () => {
    expect(topicFromParam("marketing", [...topics])).toBe("marketing");
  });

  it("falls back to all with no topic", () => {
    expect(topicFromParam(null, [...topics])).toBe("all");
    expect(topicFromParam("", [...topics])).toBe("all");
  });

  it("falls back to all for an unknown topic", () => {
    expect(topicFromParam("nope", [...topics])).toBe("all");
    expect(topicFromParam("<script>", [...topics])).toBe("all");
  });

  it("falls back to all for a topic with no published articles", () => {
    expect(topicFromParam("development", ["web-design"])).toBe("all");
  });
});

describe("filterStatus", () => {
  it("counts articles in a topic by its contract label", () => {
    expect(filterStatus(1, "marketing", TOPIC_LABELS)).toBe("1 article in Marketing");
    expect(filterStatus(2, "web-design", TOPIC_LABELS)).toBe("2 articles in Web design");
  });

  it("counts every article as all topics", () => {
    expect(filterStatus(3, "all", TOPIC_LABELS)).toBe("3 articles in all topics");
    expect(filterStatus(0, "all", TOPIC_LABELS)).toBe("0 articles in all topics");
  });
});

describe("TOPIC_LABELS", () => {
  it("are the contract's InsightTopic x-enum-labels", () => {
    expect(TOPIC_LABELS).toEqual({ "web-design": "Web design", development: "Development", marketing: "Marketing" });
  });
});
