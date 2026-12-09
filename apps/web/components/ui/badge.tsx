import { cva, type VariantProps } from "class-variance-authority";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

/**
 * Reference .icon-badge: an icon on the primary-soft tile. sm is the 44px badge of the contact channels;
 * feature is .feature-icon, which the reference sets at 40px with no token.
 */
export const badgeVariants = cva(
  "flex items-center justify-center rounded-lg bg-primary-soft text-primary [&_svg]:size-(--icon-md) [&_svg]:flex-none",
  {
    variants: {
      size: {
        md: "size-(--size-icon-badge)",
        sm: "size-(--size-icon-badge-sm)",
        feature: "size-[40px]",
      },
    },
    defaultVariants: { size: "md" },
  },
);

export type BadgeProps = ComponentProps<"span"> & VariantProps<typeof badgeVariants>;

export function Badge({ className, size, ...props }: BadgeProps) {
  return <span className={cn(badgeVariants({ size }), className)} {...props} />;
}
