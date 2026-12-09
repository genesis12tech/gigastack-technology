import { ArrowRight } from "lucide-react";
import Link from "next/link";
import { Button, Container, ICON_STROKE, iconSize, Section } from "@/components/ui";
import { CONTACT_PATH, splitHighlight, type CtaBandCopy } from "@/lib/shell";
import { cn } from "@/lib/utils";

/**
 * Reference .cta-band, the "Before the footer" band (FR-W09), as the last section of a page's main.
 * Pages decide with ctaBand() in lib/shell (Settings.footer.cta, the page's showCtaBand, never Contact).
 */
export function CtaBand({ copy, id }: { copy: CtaBandCopy; id?: string }) {
  const [before, highlight, after] = splitHighlight(copy.heading, copy.highlight);
  return (
    <Section id={id}>
      <Container>
        <div
          className={cn(
            "relative overflow-hidden flex justify-between items-center gap-10 p-16 rounded-xl",
            "bg-surface-inverse text-text-inverse shadow-[inset_0_0_0_var(--border-width)_var(--color-band-edge)]",
            "before:content-[''] before:absolute before:inset-x-0 before:top-0 before:h-(--rule-height) before:bg-gradient-brand",
            "max-xl:p-10 max-xl:flex-col max-xl:items-start max-xl:gap-6",
            "max-md:py-8 max-md:px-6 max-md:gap-4 max-md:items-stretch",
          )}
        >
          <div className="flex flex-col gap-3">
            <h2 className="type-h2 text-text-inverse max-md:text-(length:--font-size-h3-mobile)">
              {before}
              {highlight && <span className="text-accent">{highlight}</span>}
              {after}
            </h2>
            {copy.text && <p className="text-text-inverse-muted max-md:text-(length:--font-size-small)">{copy.text}</p>}
          </div>
          <Button asChild className="max-md:w-full max-md:justify-center">
            <Link href={CONTACT_PATH}>
              {copy.buttonLabel}
              <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
            </Link>
          </Button>
        </div>
      </Container>
    </Section>
  );
}
