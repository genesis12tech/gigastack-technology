"use client";

import { ArrowRight, ChevronRight, ChevronUp, X } from "lucide-react";
import Link from "next/link";
import { Dialog } from "radix-ui";
import { useId, useRef, useState, type RefObject } from "react";
import { Button, ICON_STROKE, iconSize } from "@/components/ui";
import { phoneHref, whatsappHref } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { MailIcon, PhoneIcon, WhatsAppIcon } from "./icons";
import type { MobileMenuProps } from "./mobile-menu";
import { ThemeSwitch } from "./theme-toggle";

/**
 * The drawer of MobileMenu (reference .drawer, FR-W02), loaded on first use so Radix Dialog stays off
 * the first load (NFR-01). Focus moves to the close button, Tab stays inside, Escape or the scrim closes it.
 */
type Props = MobileMenuProps & {
  id: string;
  open: boolean;
  onOpenChange: (open: boolean) => void;
  pathname: string;
  triggerRef: RefObject<HTMLButtonElement | null>;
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

export function MobileDrawer(props: Props) {
  const { items, megaMenu, button, mobileMenu, channels, themeSwitch, logo, homeLabel, id, open, onOpenChange, pathname, triggerRef } = props;
  const closeRef = useRef<HTMLButtonElement>(null);
  const close = () => onOpenChange(false);

  const full = mobileMenu.opensAs === "full";
  const contacts = mobileMenu.showContacts
    ? [
        channels.email && { href: `mailto:${channels.email}`, label: channels.email, Icon: MailIcon, external: false },
        channels.phone && { href: phoneHref(channels.phone), label: channels.phone, Icon: PhoneIcon, external: false },
        channels.whatsapp && { href: whatsappHref(channels.whatsapp), label: "WhatsApp us", Icon: WhatsAppIcon, external: true },
      ].filter((c) => !!c)
    : [];

  return (
    <Dialog.Root open={open} onOpenChange={onOpenChange}>
      <Dialog.Portal>
        <Dialog.Overlay
          className={cn(
            "fixed inset-0 z-65 bg-scrim",
            "data-[state=open]:animate-fade-in data-[state=closed]:animate-fade-out motion-reduce:animate-none",
          )}
        />
        <Dialog.Content
          id={id}
          aria-label="Menu"
          aria-describedby={undefined}
          onOpenAutoFocus={(event) => {
            event.preventDefault();
            closeRef.current?.focus();
          }}
          // The trigger lives in MobileMenu, outside this Dialog: focus goes back to it on close.
          onCloseAutoFocus={(event) => {
            event.preventDefault();
            triggerRef.current?.focus();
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
