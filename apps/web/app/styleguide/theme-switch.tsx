"use client";

import { useTheme } from "next-themes";
import { useSyncExternalStore } from "react";
import { Button } from "@/components/ui";

const noop = () => () => {};

/** Dev-only switch for /styleguide; the site's own toggle comes with the header (W2). */
export function ThemeSwitch() {
  const { theme, setTheme, forcedTheme } = useTheme();
  // The stored theme is only known in the browser; render unpressed on the server.
  const mounted = useSyncExternalStore(noop, () => true, () => false);
  const current = mounted ? (forcedTheme ?? theme) : undefined;

  return (
    <div className="flex flex-wrap items-center gap-2" role="group" aria-label="Theme">
      {(["light", "dark", "system"] as const).map((value) => (
        <Button
          key={value}
          size="sm"
          variant={current === value ? "primary" : "secondary"}
          aria-pressed={current === value}
          disabled={forcedTheme !== undefined}
          onClick={() => setTheme(value)}
        >
          {value === "system" ? "Device" : value === "light" ? "Light" : "Dark"}
        </Button>
      ))}
    </div>
  );
}
