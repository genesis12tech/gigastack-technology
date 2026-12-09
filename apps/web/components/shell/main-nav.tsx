"use client";

import type { Navigation, NavItem, Settings } from "@gigastack/api-client";
import { ChevronDown } from "lucide-react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { NavigationMenu } from "radix-ui";
import { useState, type CSSProperties, type ReactNode } from "react";
import { Badge, Button, ICON_STROKE, iconSize } from "@/components/ui";
import { pillarIcon, type NavLink } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { PILLAR_ICON_COMPONENTS } from "./icons";

/**
 * Reference .nav with the Services mega menu (FR-W02), on Radix NavigationMenu: hover or click opens it,
 * ArrowDown moves into it, Escape closes it and returns focus to the trigger, Tab past the end closes it.
 *
 * The panels stay mounted (forceMount) so the 27 sub-service links are in the server HTML, as in the
 * reference, and so the reference's opacity/visibility transitions run both ways. Closed panels are
 * visibility:hidden, out of the tab order and the accessibility tree.
 */
type Props = {
  items: NavItem[];
  megaMenu: Navigation["megaMenu"];
  button: NavLink | null;
  layout: Settings["header"]["layout"];
};

const ITEM_LINK = [
  "inline-flex items-center gap-1 text-header-text transition-colors hover:text-header-active",
  "aria-[current=page]:text-header-active",
].join(" ");

/** The open item's gradient rule along the header's bottom edge (.nav-item > a::after). */
const TRIGGER = [
  ITEM_LINK,
  "relative p-0 border-0 bg-transparent cursor-pointer",
  "font-body font-medium text-(length:--font-size-small) leading-body",
  "after:content-[''] after:absolute after:inset-x-0 after:bottom-[calc((var(--header-height)_-_100%)_/_-2)]",
  "after:h-(--rule-height) after:rounded-t-(--rule-height) after:bg-gradient-brand",
  "after:scale-x-0 after:transition-transform data-[state=open]:after:scale-x-100",
  "[&>svg]:transition-transform data-[state=open]:[&>svg]:rotate-180",
  "motion-reduce:after:transition-none motion-reduce:[&>svg]:transition-none",
  "focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-sm",
].join(" ");

/** .mega and .nav-item.is-open .mega: fades and drops 6px into place. */
const PANEL = [
  "absolute inset-x-0 top-full z-25 bg-surface-card text-text-primary shadow-raised",
  "border-0 border-y-(length:--border-width) border-solid border-border-subtle",
  "transition-[opacity,translate,visibility] duration-fast",
  "data-[state=closed]:opacity-0 data-[state=closed]:invisible data-[state=closed]:-translate-y-(--offset-reveal)",
  "data-[state=closed]:[transition:opacity_var(--duration-fast),translate_var(--duration-fast),visibility_0s_linear_var(--duration-fast)]",
  "motion-reduce:transition-none",
].join(" ");

function External({ item, className, children }: { item: Pick<NavItem, "href" | "newTab">; className?: string; children: ReactNode }) {
  const pathname = usePathname();
  return (
    <NavigationMenu.Link asChild>
      <Link
        href={item.href}
        className={className}
        aria-current={pathname === item.href ? "page" : undefined}
        {...(item.newTab ? { target: "_blank", rel: "noopener noreferrer" } : {})}
      >
        {children}
      </Link>
    </NavigationMenu.Link>
  );
}

function MegaPanel({ megaMenu, button }: Pick<Props, "megaMenu" | "button">) {
  return (
    <div className="site-container pt-8 pb-6">
      <div
        className="grid gap-0 grid-cols-[repeat(var(--mega-cols),minmax(0,1fr))]"
        style={{ "--mega-cols": megaMenu.pillars.length } as CSSProperties}
      >
        {megaMenu.pillars.map((pillar) => {
          const iconKey = pillarIcon(pillar.href);
          const PillarIcon = iconKey ? PILLAR_ICON_COMPONENTS[iconKey] : null;
          return (
            <div
              key={pillar.href}
              className={cn(
                "flex flex-col gap-4 px-5 min-w-0 max-3xl:px-4 first:pl-0 last:pr-0",
                "border-0 border-dashed border-border-subtle not-first:border-l-(length:--border-width)",
              )}
            >
              <External
                item={{ href: pillar.href, newTab: false }}
                className={cn(
                  "group flex items-start gap-3 p-2 -m-2 rounded-md text-text-primary transition-colors",
                  "hover:bg-primary-subtle focus-visible:outline-none focus-visible:shadow-focus",
                )}
              >
                {PillarIcon && (
                  <Badge size="sm" className="flex-none rounded-md max-3xl:hidden">
                    <PillarIcon />
                  </Badge>
                )}
                <span>
                  <strong
                    className={cn(
                      "block font-display text-(length:--font-size-h4) font-semibold leading-[1.25]",
                      "transition-colors group-hover:text-primary max-3xl:wrap-anywhere",
                    )}
                  >
                    {pillar.label}
                  </strong>
                  <span className="block mt-(--space-0-5) text-(length:--font-size-caption) leading-body font-regular text-text-secondary">
                    {pillar.tagline}
                  </span>
                </span>
              </External>
              <ul className="list-none m-0 p-0 pl-[calc(var(--size-icon-badge-sm)_+_var(--space-3))] max-3xl:pl-4 flex flex-col gap-(--space-0-5)">
                {pillar.children.map((child) => (
                  <li key={child.href} className="flex">
                    <External
                      item={{ href: child.href, newTab: false }}
                      className={cn(
                        "relative flex items-center gap-3 py-2 pr-3 pl-4 -ml-4 rounded-sm",
                        "text-(length:--font-size-small) font-medium text-text-secondary",
                        "transition-[color,background-color] hover:text-primary hover:bg-primary-subtle",
                        "focus-visible:outline-none focus-visible:shadow-focus focus-visible:text-primary",
                        "before:content-[''] before:absolute before:left-(--space-1) before:top-1/2 before:size-(--size-bullet) before:-mt-[calc(var(--size-bullet)_/_2)]",
                        "before:rounded-pill before:bg-primary before:opacity-55 before:transition-[opacity,transform]",
                        "hover:before:opacity-100 hover:before:scale-120",
                      )}
                    >
                      {child.label}
                    </External>
                  </li>
                ))}
              </ul>
            </div>
          );
        })}
      </div>
      <div className="flex items-center justify-between gap-6 mt-8 pt-5 border-0 border-t-(length:--border-width) border-solid border-border-subtle">
        <span className="text-(length:--font-size-small) text-text-secondary">{megaMenu.note}</span>
        <span className="flex items-center gap-6">
          <External
            item={{ href: megaMenu.allServices.href, newTab: false }}
            className={cn(
              "inline-flex items-center gap-1 text-(length:--font-size-small) font-semibold text-primary",
              "hover:underline focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-sm",
            )}
          >
            {megaMenu.allServices.label}
          </External>
          {button && (
            <NavigationMenu.Link asChild>
              <Button asChild size="sm">
                <Link href={button.href}>{button.label}</Link>
              </Button>
            </NavigationMenu.Link>
          )}
        </span>
      </div>
    </div>
  );
}

/** A "link" item with children: a dropdown list (no website design; follows the mega menu's look). */
function DropdownPanel({ item }: { item: NavItem }) {
  return (
    <ul className="list-none m-0 p-2 flex flex-col gap-(--space-0-5) min-w-[calc(var(--width-drawer)_*_0.75)]">
      {item.children.map((child) => (
        <li key={child.href} className="flex">
          <External
            item={{ href: child.href, newTab: item.newTab }}
            className={cn(
              "flex flex-1 items-center py-2 px-3 rounded-sm text-(length:--font-size-small) font-medium text-text-secondary",
              "transition-[color,background-color] hover:text-primary hover:bg-primary-subtle",
              "focus-visible:outline-none focus-visible:shadow-focus focus-visible:text-primary",
            )}
          >
            {child.label}
          </External>
        </li>
      ))}
    </ul>
  );
}

export function MainNav({ items, megaMenu, button, layout }: Props) {
  const pathname = usePathname();
  // The open item and the page it was opened on: navigating (back/forward too) closes the menu.
  const [open, setOpen] = useState({ value: "", pathname });
  const value = open.pathname === pathname ? open.value : "";
  const setValue = (next: string) => setOpen({ value: next, pathname });

  return (
    <>
      <NavigationMenu.Root
        value={value}
        onValueChange={setValue}
        delayDuration={0}
        aria-label="Main"
        className={cn(
          // Radix wraps the list in a position:relative div; the panels belong to the header instead.
          "flex-1 [&>div]:static! max-xl:hidden",
          layout === "center" && "flex justify-center",
          layout === "minimal" && "hidden",
        )}
      >
        <NavigationMenu.List className="flex gap-8 m-0 p-0 list-none font-medium text-(length:--font-size-small)">
          {items.map((item) => {
            const hasPanel = item.display === "mega" || item.children.length > 0;
            if (!hasPanel) {
              return (
                <NavigationMenu.Item key={item.href} className="flex items-center">
                  <External item={item} className={ITEM_LINK}>{item.label}</External>
                </NavigationMenu.Item>
              );
            }
            const mega = item.display === "mega";
            return (
              <NavigationMenu.Item key={item.href} value={item.href} className={cn("flex items-center", !mega && "relative")}>
                <NavigationMenu.Trigger className={TRIGGER}>
                  {item.label}
                  <ChevronDown className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
                </NavigationMenu.Trigger>
                <NavigationMenu.Content
                  forceMount
                  role="region"
                  aria-label={item.label}
                  className={cn(
                    PANEL,
                    !mega && "inset-x-auto left-0 top-[calc(100%_+_(var(--header-height)_-_100%)_/_2)] rounded-b-lg border-x-(length:--border-width)",
                  )}
                >
                  {mega ? <MegaPanel megaMenu={megaMenu} button={button} /> : <DropdownPanel item={item} />}
                </NavigationMenu.Content>
              </NavigationMenu.Item>
            );
          })}
        </NavigationMenu.List>
      </NavigationMenu.Root>
      {/* .mega-scrim: dims the page under the open menu; clicking it closes the menu. */}
      <div
        aria-hidden="true"
        data-state={value ? "open" : "closed"}
        onClick={() => setValue("")}
        className={cn(
          "fixed inset-0 top-(--header-height) z-15 bg-scrim max-xl:hidden",
          "transition-[opacity,visibility] duration-fast motion-reduce:transition-none",
          "data-[state=closed]:opacity-0 data-[state=closed]:invisible",
          "data-[state=closed]:[transition:opacity_var(--duration-fast),visibility_0s_linear_var(--duration-fast)]",
        )}
      />
    </>
  );
}
