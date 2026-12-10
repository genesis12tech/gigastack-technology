import { ChevronRight } from "lucide-react";
import { Accordion } from "radix-ui";
import type { ReactNode } from "react";
import { ICON_STROKE, iconSize } from "@/components/ui";
import { cn } from "@/lib/utils";

export type FaqEntry = { id: string; question: ReactNode; answer: ReactNode };

/** Reference .faq-q: the question row; primary and the chevron turned while open. */
export const FAQ_QUESTION = cn(
  "flex w-full items-center justify-between gap-3 p-0 m-0 border-0 bg-transparent rounded-sm",
  // Longhands, not [font:inherit]: arbitrary properties come after utilities and the shorthand reset the weight.
  "[font-family:inherit] [font-size:inherit] [line-height:inherit] font-semibold text-left text-text-primary cursor-pointer",
  "transition-[color,background-color,border-color,box-shadow] hover:text-primary data-[state=open]:text-primary",
  "focus-visible:outline-none focus-visible:shadow-focus",
  "[&>svg]:flex-none [&>svg]:transition-transform data-[state=open]:[&>svg]:rotate-90",
  "motion-reduce:[&>svg]:transition-none",
);

/** Reference .faq / .faq-item: rows between rules. */
export const FAQ_ITEM = "border-0 border-b-(length:--border-width) border-solid border-border-subtle py-4";

/**
 * Reference .faq (FR-W: FAQ with Radix Accordion): each question opens and closes on its own, the first
 * starts open. Answers stay in the HTML while closed (display none: Radix forceMount does not set hidden),
 * as in the reference.
 */
export function Faq({
  items,
  heading: Heading = "h3",
  className,
}: {
  items: FaqEntry[];
  heading?: "h2" | "h3" | "h4";
  className?: string;
}) {
  return (
    <Accordion.Root
      type="multiple"
      defaultValue={items.slice(0, 1).map((item) => item.id)}
      className={cn("border-0 border-t-(length:--border-width) border-solid border-border-subtle", className)}
    >
      {items.map((item) => (
        <Accordion.Item key={item.id} value={item.id} className={FAQ_ITEM}>
          <Accordion.Header asChild>
            <Heading className="m-0 [font:inherit]">
              <Accordion.Trigger className={FAQ_QUESTION}>
                {item.question}
                <ChevronRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
              </Accordion.Trigger>
            </Heading>
          </Accordion.Header>
          <Accordion.Content forceMount asChild>
            <p className="mt-3 text-text-secondary text-(length:--font-size-small) data-[state=closed]:hidden">{item.answer}</p>
          </Accordion.Content>
        </Accordion.Item>
      ))}
    </Accordion.Root>
  );
}
