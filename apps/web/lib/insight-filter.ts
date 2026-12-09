import type { InsightTopic } from "@gigastack/api-client";

/**
 * The insights topic filter (FR-W05), held in ?topic= as the reference script holds it. Client-safe:
 * the chips run in the browser. The topic labels come from the contract (lib/insight-topics.ts, on the
 * server) and are handed in.
 */
export type TopicChoice = InsightTopic | "all";
export type TopicLabels = Record<InsightTopic, string>;

/** Template chrome from the reference script (contract-gaps section 6). */
export const INSIGHT_FILTER_COPY = {
  allTopics: "all topics",
  none: "No articles on this topic yet.",
  showAll: "Show all insights",
} as const;

/** The topic named in ?topic=, or all when it is missing, unknown or has no published article. */
export function topicFromParam(param: string | null, topics: readonly InsightTopic[]): TopicChoice {
  return param && (topics as readonly string[]).includes(param) ? (param as InsightTopic) : "all";
}

/** The live status line: "3 articles in all topics", "1 article in Marketing". */
export function filterStatus(count: number, choice: TopicChoice, labels: TopicLabels): string {
  const label = choice === "all" ? INSIGHT_FILTER_COPY.allTopics : labels[choice];
  return `${count} article${count === 1 ? "" : "s"} in ${label}`;
}
