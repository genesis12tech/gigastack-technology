import { ChevronRight } from "lucide-react";
import Link from "next/link";
import { Fragment } from "react";
import { cn } from "@/lib/utils";
import { ICON_STROKE, iconSize } from "./icon";

export type Crumb = { label: string; href?: string };

/** Reference .breadcrumb: links, chevrons and the current page last (aria-current). */
export function Breadcrumbs({ items, className }: { items: Crumb[]; className?: string }) {
  return (
    <nav
      className={cn("flex flex-wrap items-center gap-1 text-(length:--font-size-small) text-text-secondary", className)}
      aria-label="Breadcrumb"
    >
      {items.map((item, i) => {
        const last = i === items.length - 1;
        return (
          <Fragment key={`${i}-${item.label}`}>
            {last || !item.href ? (
              <span aria-current={last ? "page" : undefined}>{item.label}</span>
            ) : (
              <Link
                className={cn(
                  "text-primary font-medium transition-[color,background-color,border-color,box-shadow]",
                  "hover:text-primary-hover hover:underline hover:underline-offset-[3px]",
                )}
                href={item.href}
              >
                {item.label}
              </Link>
            )}
            {!last && <ChevronRight className={iconSize.sm} strokeWidth={ICON_STROKE} />}
          </Fragment>
        );
      })}
    </nav>
  );
}
