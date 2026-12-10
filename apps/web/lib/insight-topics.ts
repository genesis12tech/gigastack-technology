import "server-only";
import spec from "@gigastack/contracts/openapi.json";
import type { TopicLabels } from "./insight-filter";

/**
 * InsightTopic labels as the contract gives them (`x-enum-labels`): the topic chips and the article
 * eyebrow. Read on the server from the bundled spec, like the enquiry form's labels.
 */
const topic = (spec as unknown as {
  components: { schemas: { InsightTopic: { enum: string[]; "x-enum-labels": Record<string, string> } } };
}).components.schemas.InsightTopic;

export const TOPIC_LABELS = Object.fromEntries(
  topic.enum.map((value) => [value, topic["x-enum-labels"][value] ?? value]),
) as TopicLabels;
