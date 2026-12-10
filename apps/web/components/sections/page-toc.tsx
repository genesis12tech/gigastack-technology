"use client";

import { ChevronRight } from "lucide-react";
import { Accordion } from "radix-ui";
import { useEffect, useState } from "react";
import { Card, Eyebrow, ICON_STROKE, iconSize } from "@/components/ui";
import { cn } from "@/lib/utils";
import { FAQ_ITEM, FAQ_QUESTION } from "./faq";

/**
 * The "On this page" list of the legal pages and the article layout (approved as a client component in
 * W3): reference .toc beside the text from 900px, with the section in view highlighted as you scroll,
 * and .legal-toc-m above the text on smaller screens, which closes when a link is chosen.
 * The "On this page" label is template chrome (contract-gaps T8).
 */
export type TocItem = { id: string; label: string };

const LABEL = "On this page";

/** The reference spy: the last heading above the header + 120px, or the last one at the end of the page. */
function current(ids: string[]): number {
  const header = document.querySelector("header")?.getBoundingClientRect().height ?? 0;
  const line = header + 120;
  const heads = ids.map((id) => document.getElementById(id));
  let index = 0;
  heads.forEach((h, i) => {
    if (h && h.getBoundingClientRect().top <= line) index = i;
  });
  const last = heads.at(-1);
  const atEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
  if (atEnd && last && last.getBoundingClientRect().top < window.innerHeight) index = heads.length - 1;
  return index;
}

/** Moves focus to the section a link leads to, as the reference does, without scrolling twice. */
function focusSection(id: string) {
  const section = document.getElementById(id);
  if (!section) return;
  section.setAttribute("tabindex", "-1");
  section.focus({ preventScroll: true });
}

export function PageToc({ items, className }: { items: TocItem[]; className?: string }) {
  const [active, setActive] = useState(0);

  useEffect(() => {
    const ids = items.map((item) => item.id);
    let frame = 0;
    const spy = () => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => setActive(current(ids)));
    };
    spy();
    window.addEventListener("scroll", spy, { passive: true });
    return () => {
      cancelAnimationFrame(frame);
      window.removeEventListener("scroll", spy);
    };
  }, [items]);

  return (
    <Card asChild>
      <nav
        aria-label={LABEL}
        className={cn(
          "sticky top-[calc(var(--header-height)_+_var(--space-6))] flex flex-col gap-1 p-5 max-lg:hidden",
          className,
        )}
      >
        <Eyebrow className="px-3 pb-2">{LABEL}</Eyebrow>
        {items.map((item, i) => (
          <a
            key={item.id}
            href={`#${item.id}`}
            aria-current={i === active ? "true" : undefined}
            onClick={() => {
              setTimeout(() => setActive(i), 0);
              focusSection(item.id);
            }}
            className={cn(
              "block py-2 px-3 rounded-md text-(length:--font-size-small) text-text-secondary",
              "transition-[background-color,color] hover:bg-primary-subtle hover:text-primary",
              "focus-visible:outline-none focus-visible:shadow-focus",
              "aria-[current=true]:bg-primary-soft aria-[current=true]:text-primary-hover aria-[current=true]:font-semibold",
            )}
          >
            {item.label}
          </a>
        ))}
      </nav>
    </Card>
  );
}

/** Below 900px: the list in a closed disclosure above the text; choosing a link closes it. */
export function PageTocMobile({ items, className }: { items: TocItem[]; className?: string }) {
  const [open, setOpen] = useState<string[]>([]);
  return (
    <Accordion.Root
      type="multiple"
      value={open}
      onValueChange={setOpen}
      className={cn(
        "hidden max-lg:block mb-4 border-0 border-t-(length:--border-width) border-solid border-border-subtle",
        className,
      )}
    >
      <Accordion.Item value="toc" className={FAQ_ITEM}>
        <Accordion.Header asChild>
          <h2 className="m-0 [font:inherit]">
            <Accordion.Trigger className={FAQ_QUESTION}>
              {LABEL}
              <ChevronRight className={iconSize.md} strokeWidth={ICON_STROKE} aria-hidden="true" />
            </Accordion.Trigger>
          </h2>
        </Accordion.Header>
        <Accordion.Content forceMount className="mt-3 text-text-secondary text-(length:--font-size-small) data-[state=closed]:hidden">
          <ol className="list-none m-0 p-0 pb-2 flex flex-col">
            {items.map((item) => (
              <li key={item.id}>
                <a
                  href={`#${item.id}`}
                  onClick={() => {
                    setOpen([]);
                    focusSection(item.id);
                  }}
                  className={cn(
                    "flex items-center min-h-(--size-touch) text-text-secondary text-(length:--font-size-small) font-medium",
                    "hover:text-primary focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-sm",
                  )}
                >
                  {item.label}
                </a>
              </li>
            ))}
          </ol>
        </Accordion.Content>
      </Accordion.Item>
    </Accordion.Root>
  );
}
