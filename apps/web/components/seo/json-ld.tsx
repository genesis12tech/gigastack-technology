import type { Thing, WithContext } from "schema-dts";

/**
 * One JSON-LD block. `<` is written as \u003c, so no content (a title, an FAQ answer) can close the
 * script or open a comment.
 */
export function JsonLd({ data }: { data: WithContext<Thing> | null }) {
  if (!data) return null;
  return <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(data).replace(/</g, "\\u003c") }} />;
}
