"use client";

import type { Navigation, NavItem, Settings } from "@gigastack/api-client";
import dynamic from "next/dynamic";
import { usePathname } from "next/navigation";
import { useEffect, useId, useRef, useState, type ReactNode } from "react";
import { Button, iconSize } from "@/components/ui";
import type { NavLink } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { MenuIcon } from "./icons";

/**
 * Reference .menu-toggle and .drawer (FR-W02). The drawer (components/shell/mobile-drawer.tsx, Radix
 * Dialog) loads when the visitor reaches for the button, so it stays off every first load (NFR-01); the
 * button carries the attributes Radix's Dialog.Trigger gave it. Settings.header.mobileMenu opens it as a
 * side panel (the reference) or full screen, with or without the contacts at the bottom.
 */
export type MobileMenuProps = {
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

const loadDrawer = () => import("./mobile-drawer");
const MobileDrawer = dynamic(() => loadDrawer().then((m) => m.MobileDrawer), { ssr: false });

export function MobileMenu(props: MobileMenuProps) {
  const { everyWidth } = props;
  const pathname = usePathname();
  // The page the drawer was opened on: navigating (back/forward too) closes it.
  const [openOn, setOpenOn] = useState<string | null>(null);
  const open = openOn === pathname;
  const setOpen = (next: boolean) => setOpenOn(next ? pathname : null);
  // The drawer mounts on the first open and stays mounted, so it can animate closed.
  const [mounted, setMounted] = useState(false);
  const triggerRef = useRef<HTMLButtonElement>(null);
  const id = useId();

  // Close when the window grows past the drawer breakpoint, as the reference does.
  useEffect(() => {
    if (everyWidth) return;
    const mq = window.matchMedia("(min-width:1100px)");
    const onChange = (e: MediaQueryListEvent) => e.matches && setOpenOn(null);
    mq.addEventListener("change", onChange);
    return () => mq.removeEventListener("change", onChange);
  }, [everyWidth]);

  return (
    <>
      <Button
        ref={triggerRef}
        type="button"
        variant="icon"
        aria-label="Open menu"
        aria-haspopup="dialog"
        aria-expanded={open}
        aria-controls={id}
        data-state={open ? "open" : "closed"}
        onPointerEnter={() => void loadDrawer()}
        onFocus={() => void loadDrawer()}
        onClick={() => {
          setMounted(true);
          setOpen(!open);
        }}
        className={cn(everyWidth ? "inline-flex" : "hidden max-xl:inline-flex", props.triggerClassName)}
      >
        <MenuIcon className={iconSize.md} />
      </Button>
      {mounted && (
        <MobileDrawer {...props} id={id} open={open} onOpenChange={setOpen} pathname={pathname} triggerRef={triggerRef} />
      )}
    </>
  );
}
