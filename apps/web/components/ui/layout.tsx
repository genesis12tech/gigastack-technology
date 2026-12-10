import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

/** Reference .container: 1200 content width plus gutters (site-container in app/styles/theme.css). */
export function Container({ className, ...props }: ComponentProps<"div">) {
  return <div className={cn("site-container", className)} {...props} />;
}

/** Reference .section: 48px block padding, 32px on phones. Label it with aria-labelledby. */
export function Section({ className, ...props }: ComponentProps<"section">) {
  return <section className={cn("py-12 max-md:py-8", className)} {...props} />;
}

/** Reference .eyebrow. */
export function Eyebrow({ className, ...props }: ComponentProps<"span">) {
  return (
    <span
      className={cn(
        "text-(length:--font-size-caption) font-semibold tracking-eyebrow uppercase text-primary-hover",
        className,
      )}
      {...props}
    />
  );
}
