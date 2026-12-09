"use client";

import { useTheme } from "next-themes";
import { useSyncExternalStore } from "react";
import { Button, iconSize } from "@/components/ui";
import { cn } from "@/lib/utils";
import { MoonIcon, SunIcon } from "./icons";

/**
 * Reference .theme-toggle (FR-W03), shown only when Settings.brand.darkMode is "toggle". The icon follows
 * data-theme through CSS, so it is right before hydration; the pressed state and label follow once mounted.
 */
const noop = () => () => {};

function useDark() {
  const { resolvedTheme, setTheme } = useTheme();
  const mounted = useSyncExternalStore(noop, () => true, () => false);
  const dark = mounted && resolvedTheme === "dark";
  return { dark, toggle: () => setTheme(dark ? "light" : "dark") };
}

/** The moon in light mode, the sun in dark mode, as the reference's [data-theme] rules do. */
function Icons() {
  return (
    <>
      <MoonIcon className={cn(iconSize.md, "in-data-[theme=dark]:hidden")} />
      <SunIcon className={cn(iconSize.md, "hidden in-data-[theme=dark]:block")} />
    </>
  );
}

/** The header's icon button (hidden below 1100px, where the drawer has the switch). */
export function ThemeToggle({ className }: { className?: string }) {
  const { dark, toggle } = useDark();
  return (
    <Button
      variant="icon"
      aria-pressed={dark}
      aria-label={dark ? "Switch to light mode" : "Switch to dark mode"}
      onClick={toggle}
      className={className}
    >
      <Icons />
    </Button>
  );
}

/** The drawer's "Dark mode" switch (.drawer-theme). */
export function ThemeSwitch() {
  const { dark, toggle } = useDark();
  return (
    <button
      type="button"
      role="switch"
      aria-checked={dark}
      onClick={toggle}
      className={cn(
        "flex items-center justify-between w-full min-h-(--size-touch) py-0 px-2 cursor-pointer text-left",
        "bg-transparent border-0 border-b-(length:--border-width) border-solid border-border-subtle",
        "font-body text-(length:--font-size-body) leading-body font-semibold text-text-primary",
        "focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-md",
      )}
    >
      <span className="flex gap-3 items-center [&_svg]:text-primary">
        <Icons />
        Dark mode
      </span>
      <span
        aria-hidden="true"
        className={cn(
          "relative inline-block flex-none w-[calc(var(--size-checkbox)*2)] h-(--size-checkbox) rounded-pill bg-border-strong",
          "after:content-[''] after:absolute after:top-[calc(var(--space-1)/2)] after:left-[calc(var(--space-1)/2)]",
          "after:size-[calc(var(--size-checkbox)_-_var(--space-1))] after:rounded-pill after:bg-surface-card after:shadow-card",
          "in-data-[theme=dark]:bg-primary in-data-[theme=dark]:after:left-[calc(var(--size-checkbox)_+_var(--space-1)/2)]",
        )}
      />
    </button>
  );
}
