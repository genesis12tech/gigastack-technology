import { cva, type VariantProps } from "class-variance-authority";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

/** Reference .tag, .tag-sample, .tag-offer. */
export const tagVariants = cva(
  "inline-flex items-center h-(--height-tag) px-3 rounded-pill whitespace-nowrap text-(length:--font-size-caption) font-semibold",
  {
    variants: {
      variant: {
        default: "bg-surface-sunken text-text-secondary",
        sample: "bg-warning-tint text-warning-text border-(length:--border-width) border-solid border-warning-border",
        offer: "bg-primary-soft text-primary-hover",
      },
    },
    defaultVariants: { variant: "default" },
  },
);

export type TagProps = ComponentProps<"span"> & VariantProps<typeof tagVariants>;

export function Tag({ className, variant, ...props }: TagProps) {
  return <span className={cn(tagVariants({ variant }), className)} {...props} />;
}
