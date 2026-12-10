"use client";

import type { Navigation, NavItem, Settings } from "@gigastack/api-client";
import { ArrowRight, ChevronRight, ChevronUp, X } from "lucide-react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { Dialog } from "radix-ui";
import { useEffect, useId, useRef, useState, type ReactNode } from "react";
import { Button, ICON_STROKE, iconSize } from "@/components/ui";
import { phoneHref, whatsappHref, type NavLink } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { MailIcon, MenuIcon, PhoneIcon, WhatsAppIcon } from "./icons";
import { ThemeSwitch } from "./theme-toggle";

/**
 * Reference .menu-toggle and .drawer (FR-W02) on Radix Dialog: focus moves to the close button, Tab stays
 * inside, Escape or the scrim closes it and focus returns to the menu button. Settings.header.mobileMenu
 * opens it as a side panel (the reference) or full screen, with or without the contacts at the bottom.
 */
type Props = {
  items: NavItem[];
  megaMenu: Navigation["megaMenu"];
  button: NavLink | null;
  mobileMenu: Settings["header"]["mobileMenu"];
  channels: Settings["contact"]["channels"];
  /** Settings.header.layout minimal opens the drawer at every width. */
  everyWidth: boolean;
  themeSwitch: boolean;
  logo: ReactNode;
  homeLabel: string;
  /** The header's icon-button look on the dark header. */
  triggerClassName?: string;
};

const LINK_FOCUS = "focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-sm";

const DRAWER_LINK = cn(
  "flex items-center justify-between min-h-(--size-touch) py-0 px-2 font-semibold text-text-primary",
  "border-0 border-b-(length:--border-width) border-solid border-border-subtle",
  "transition-[color,background-color] hover:text-primary aria-[current=page]:text-primary",
  LINK_FOCUS,
);

const SUB_LINK = cn(
  "min-h-(--size-touch) flex items-center text-(length:--font-size-small) font-medium text-text-secondary",
  "transition-[color,background-color] hover:text-primary aria-[current=page]:text-primary",
  LINK_FOCUS,
);

function SubMenu({ label, links, pathname, onNavigate }: {
  label: string;
  links: { label: string; href: string }[];
  pathname: string;
  onNavigate: () => void;
}) {
  // The reference opens with the services listed.
  const [open, setOpen] = useState(true);
  const id = useId();
  return (
    <>
      <button
        type="button"
        aria-expanded={open}
        aria-controls={id}
        onClick={() => setOpen(!open)}
        className={cn(DRAWER_LINK, "w-full bg-transparent cursor-pointer text-left font-body text-(length:--font-size-body) leading-body")}
      >
        {label}
        <ChevronUp
          className={cn(iconSize.md, "transition-transform motion-reduce:transition-none", !open && "rotate-180")}
          strokeWidth={ICON_STROKE}
          aria-hidden="true"
        />
      </button>
      <div
        id={id}
        hidden={!open}
        className="flex flex-col pt-0 pb-2 pl-4 pr-0 border-0 border-b-(length:--border-width) border-solid border-border-subtle [&[hidden]]:hidden"
      >
        {links.map((link) => (
          <Link
            key={link.href}
            href={link.href}
            onClick={onNavigate}
            aria-current={pathname === link.href ? "page" : undefined}
            className={SUB_LINK}
          >
            {link.label}
          </Link>
        ))}
      </div>
    </>
  );
}

export function MobileMenu(props: Props) {
  const { items, megaMenu, button, mobileMenu, channels, everyWidth, themeSwitch, logo, homeLabel } = props;
  const pathname = usePathname();
  // The page the drawer was opened on: navigating (back/forward too) closes it.
  const [openOn, setOpenOn] = useState<string | null>(null);
  const open = openOn === pathname;
  const setOpen = (next: boolean) => setOpenOn(next ? pathname : null);
  const closeRef = useRef<HTMLButtonElement>(null);
  const close = () => setOpen(false);

  // Close when the window grows past the drawer breakpoint, as the reference does.
  useEffect(() => {
    if (everyWidth) return;
    const mq = window.matchMedia("(min-width:1100px)");
    const onChange = (e: MediaQueryListEvent) => e.matches && setOpenOn(null);
    mq.addEventListener("change", onChange);
    return () => mq.removeEventListener("change", onChange);
  }, [everyWidth]);

  const full = mobileMenu.opensAs === "full";
  const contacts = mobileMenu.showContacts
    ? [
        channels.email && { href: `mailto:${channels.email}`, label: channels.email, Icon: MailIcon, external: false },
        channels.phone && { href: phoneHref(channels.phone), label: channels.phone, Icon: PhoneIcon, external: false },
        channels.whatsapp && { href: whatsappHref(channels.whatsapp), label: "WhatsApp us", Icon: WhatsAppIcon, external: true },
      ].filter((c) => !!c)
    : [];

  return (
    <Dialog.Root open={open} onOpenChange={setOpen}>
      <Dialog.Trigger asChild>
        <Button variant="icon" aria-label="Open menu" className={cn(everyWidth ? "inline-flex" : "hidden max-xl:inline-flex", props.triggerClassName)}>
          <MenuIcon className={iconSize.md} />
        </Button>
      </Dialog.Trigger>
      <Dialog.Portal>
        <Dialog.Overlay
          className={cn(
            "fixed inset-0 z-65 bg-scrim",
            "data-[state=open]:animate-fade-in data-[state=closed]:animate-fade-out motion-reduce:animate-none",
          )}
        />
        <Dialog.Content
          aria-label="Menu"
          aria-describedby={undefined}
          onOpenAutoFocus={(event) => {
            event.preventDefault();
            closeRef.current?.focus();
          }}
          className={cn(
            "fixed top-0 right-0 bottom-0 z-70 overflow-y-auto flex flex-col gap-5 pt-3 px-4 pb-6",
            "bg-surface-card text-text-primary shadow-frame",
            full ? "w-full" : "w-(--width-drawer) max-w-[calc(100%_-_var(--space-12))]",
            "data-[state=open]:animate-drawer-in data-[state=closed]:animate-drawer-out motion-reduce:animate-none",
          )}
        >
          <Dialog.Title className="sr-only">Menu</Dialog.Title>
          <div className="flex justify-between items-center">
            <Link href="/" aria-label={homeLabel} onClick={close} className={cn("inline-flex", LINK_FOCUS)}>
              {logo}
            </Link>
            <Dialog.Close asChild>
              <Button ref={closeRef} variant="icon" aria-label="Close menu">
                <X className={iconSize.md} strokeWidth={ICON_STROKE} aria-hidden="true" />
              </Button>
            </Dialog.Close>
          </div>
          <nav aria-label="Mobile" className="flex flex-col">
            {items.map((item) => {
              if (item.display === "mega") {
                return (
                  <SubMenu
                    key={item.href}
                    label={item.label}
                    links={[megaMenu.allServices, ...megaMenu.pillars.map(({ label, href }) => ({ label, href }))]}
                    pathname={pathname}
                    onNavigate={close}
                  />
                );
              }
              if (item.children.length > 0) {
                return (
                  <SubMenu
                    key={item.href}
                    label={item.label}
                    links={[{ label: item.label, href: item.href }, ...item.children]}
                    pathname={pathname}
                    onNavigate={close}
                  />
                );
              }
              return (
                <Link
                  key={item.href}
                  href={item.href}
                  onClick={close}
                  aria-current={pathname === item.href ? "page" : undefined}
                  className={DRAWER_LINK}
                  {...(item.newTab ? { target: "_blank", rel: "noopener noreferrer" } : {})}
                >
                  {item.label}
                  <ChevronRight className={iconSize.md} strokeWidth={ICON_STROKE} aria-hidden="true" />
                </Link>
              );
            })}
          </nav>
          {themeSwitch && <ThemeSwitch />}
          {button && (
            <Button asChild block>
              <Link href={button.href} onClick={close}>
                {button.label}
                <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
              </Link>
            </Button>
          )}
          {contacts.length > 0 && (
            <div className="flex flex-col mt-auto">
              {contacts.map(({ href, label, Icon, external }) => (
                <a
                  key={href}
                  href={href}
                  className={cn(
                    "flex gap-3 items-center min-h-(--size-touch) text-(length:--font-size-small) text-text-primary",
                    "transition-[color,background-color]",
                    LINK_FOCUS,
                  )}
                  {...(external ? { target: "_blank", rel: "noopener" } : {})}
                >
                  <Icon className={cn(iconSize.md, "text-primary")} />
                  {label}
                </a>
              ))}
            </div>
          )}
        </Dialog.Content>
      </Dialog.Portal>
    </Dialog.Root>
  );
}
