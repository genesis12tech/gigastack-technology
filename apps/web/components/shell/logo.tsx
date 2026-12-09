import type { Settings } from "@gigastack/api-client";
import Image from "next/image";
import { cn } from "@/lib/utils";

type Media = NonNullable<Settings["brand"]["logos"]["main"]>;

/**
 * Reference .logo: the lockup at --logo-lockup-height (24px on phones), width from its aspect ratio.
 * `compact` is the drawer's and the mobile footer's 32px.
 */
export function Logo({ logo, size = "header", preload = false }: { logo: Media; size?: "header" | "compact" | "footer"; preload?: boolean }) {
  return (
    <Image
      src={logo.url}
      width={logo.width}
      height={logo.height}
      alt={logo.alt}
      preload={preload}
      unoptimized
      className={cn(
        "block w-auto",
        size === "header" && "h-(--logo-lockup-height) max-md:h-(--logo-lockup-height-mobile)",
        size === "compact" && "h-(--logo-lockup-height-compact)",
        size === "footer" && "h-(--logo-lockup-height) max-md:h-(--logo-lockup-height-compact)",
      )}
    />
  );
}
