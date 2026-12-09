import type { ComponentProps, ReactNode } from "react";
import { cn } from "@/lib/utils";

/** Reference .stats: the row of figures above a top rule. */
export function Stats({ className, ...props }: ComponentProps<"div">) {
  return (
    <div
      className={cn(
        "flex flex-wrap gap-10 py-5 border-t-(length:--border-width) border-solid border-border-subtle max-md:gap-6",
        className,
      )}
      {...props}
    />
  );
}

/** Reference .stat-num and .stat-label. */
export function Stat({ value, label, className }: { value: ReactNode; label: ReactNode; className?: string }) {
  return (
    <div className={className}>
      <div className="font-display font-bold text-(length:--font-size-stat) leading-tight text-primary max-md:text-(length:--font-size-h3-mobile)">
        {value}
      </div>
      <div className="text-(length:--font-size-small) text-text-secondary max-w-(--width-stat-label)">{label}</div>
    </div>
  );
}
