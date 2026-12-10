import type { ContentBlock } from "@gigastack/api-client";
import { Quote } from "lucide-react";
import { ICON_STROKE, iconSize, Stat } from "@/components/ui";
import { cn } from "@/lib/utils";
import { CmsImage } from "@/components/sections/primitives";
import type { TocItem } from "@/components/sections/page-toc";

/**
 * FR-W06: one renderer for the ContentBlock[] body of insights and case studies, as the reference
 * article body (article.prose) draws it. The reference has no body image or stat block: an image is the
 * case-study gallery figure, a stat the reference .stat figure.
 */

/** The id of the n-th level-2 heading (from 1); the "On this page" list links to it. */
export function headingId(index: number): string {
  return `art-${index}`;
}

/** The "On this page" entries: the body's level-2 headings, in order. */
export function tocFromBlocks(blocks: ContentBlock[]): TocItem[] {
  return blocks
    .filter((b) => b.type === "heading" && b.level === 2)
    .map((b, i) => ({ id: headingId(i + 1), label: (b as { text: string }).text }));
}

/** Reference .prose h2 (h3 size, display font, space above, clears the sticky header). */
const H2 = cn(
  "font-display font-bold text-(length:--font-size-h3) leading-(--line-height-h3) mt-6",
  "max-md:text-(length:--font-size-h3-mobile)",
  "scroll-mt-[calc(var(--header-height)_+_var(--space-6))] focus:outline-none",
);

/** Reference .pull-quote: tinted panel with the brand rule on top. */
const QUOTE = cn(
  "relative overflow-hidden flex flex-col gap-3 my-4 mx-0 p-8 rounded-lg bg-primary-subtle",
  "font-display font-semibold text-(length:--font-size-h4) leading-(--line-height-h4)",
  "before:content-[''] before:absolute before:inset-x-0 before:top-0 before:h-(--rule-height) before:bg-gradient-brand",
  "max-md:p-5 max-md:text-(length:--font-size-h4-mobile)",
);

function Block({ block, h2Index }: { block: ContentBlock; h2Index: number }) {
  switch (block.type) {
    case "heading":
      return block.level === 2 ? (
        <h2 id={headingId(h2Index)} tabIndex={-1} className={H2}>
          {block.text}
        </h2>
      ) : (
        <h3 className="type-h4 mt-4">{block.text}</h3>
      );
    case "paragraph":
      return <p>{block.text}</p>;
    case "quote":
      return (
        <blockquote className={QUOTE}>
          <Quote className={cn(iconSize.lg, "text-accent")} strokeWidth={ICON_STROKE} aria-hidden="true" />
          <span>{block.text}</span>
          {block.attribution && (
            <cite className="not-italic font-body font-medium text-(length:--font-size-small) text-text-secondary">
              {block.attribution}
            </cite>
          )}
        </blockquote>
      );
    case "image":
      return (
        <figure className="flex flex-col gap-2 m-0">
          <CmsImage media={block.media} sizes="(max-width: 899.98px) 100vw, 720px" />
          {block.caption && (
            <figcaption className="text-(length:--font-size-small) text-text-secondary">{block.caption}</figcaption>
          )}
        </figure>
      );
    case "stat":
      return <Stat value={block.value} label={block.label} />;
    default: {
      const unknown: never = block;
      return unknown;
    }
  }
}

/** The body blocks in order; renders nothing when there are none (case studies today). */
export function BlockRenderer({ blocks, className }: { blocks: ContentBlock[]; className?: string }) {
  if (!blocks.length) return null;
  let h2 = 0;
  return (
    <article
      className={cn(
        "flex flex-col gap-5 text-body-lg leading-(--line-height-body) max-md:text-(length:--font-size-body)",
        className,
      )}
    >
      {blocks.map((block, i) => (
        <Block key={i} block={block} h2Index={block.type === "heading" && block.level === 2 ? ++h2 : 0} />
      ))}
    </article>
  );
}
