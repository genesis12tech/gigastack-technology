import { cva, type VariantProps } from "class-variance-authority";
import { CircleAlert, WifiOff, type LucideIcon } from "lucide-react";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";
import { ICON_STROKE, iconSize } from "./icon";

/** Reference .alert, .alert-error, .alert-info and .alert-body. */
export const alertVariants = cva(
  [
    "flex gap-3 p-4 rounded-md border-(length:--border-width) border-solid text-(length:--font-size-small)",
    "[&[hidden]]:hidden",
  ],
  {
    variants: {
      variant: {
        error: "bg-error-tint border-error-border text-error-text",
        info: "bg-info-tint border-info-border text-info-text",
      },
    },
    defaultVariants: { variant: "error" },
  },
);

/** The reference's icons: an alert circle for errors, wifi-off for its one info alert (connection lost). */
const ICONS: Record<NonNullable<VariantProps<typeof alertVariants>["variant"]>, LucideIcon> = {
  error: CircleAlert,
  info: WifiOff,
};

export type AlertProps = ComponentProps<"div"> &
  VariantProps<typeof alertVariants> & {
    icon?: LucideIcon;
  };

/** Errors are announced as alerts and info as status, as the reference form does. */
export function Alert({ className, variant, icon, role, children, ...props }: AlertProps) {
  const kind = variant ?? "error";
  const Icon = icon ?? ICONS[kind];
  return (
    <div className={cn(alertVariants({ variant: kind }), className)} role={role ?? (kind === "error" ? "alert" : "status")} {...props}>
      <Icon className={iconSize.md} strokeWidth={ICON_STROKE} />
      <div className="flex flex-col gap-1">{children}</div>
    </div>
  );
}
