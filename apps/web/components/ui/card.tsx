import { cva, type VariantProps } from "class-variance-authority";
import { Slot } from "radix-ui";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

/**
 * Reference .card, .card-pad, .card.is-hover and .lift (hover: raised shadow, primary border, 2px rise;
 * no rise under reduced motion).
 */
export const cardVariants = cva(
  [
    "bg-surface-card border-(length:--border-width) border-solid border-border-subtle rounded-lg shadow-card",
    "transition-[color,background-color,border-color,box-shadow]",
  ],
  {
    variants: {
      pad: { true: "p-8 max-md:p-5", false: "" },
      lift: {
        true: [
          "transition-[border-color,box-shadow,transform]",
          "hover:border-primary-border hover:shadow-raised hover:[transform:translateY(-2px)]",
          "motion-reduce:transition-none motion-reduce:hover:transform-none",
        ],
        false: "",
      },
      state: { hover: "shadow-raised border-primary-border" },
    },
    defaultVariants: { pad: false, lift: false },
  },
);

export type CardProps = ComponentProps<"div"> &
  VariantProps<typeof cardVariants> & {
    /** Render the child (article, link) with the card styles. */
    asChild?: boolean;
  };

export function Card({ className, pad, lift, state, asChild = false, ...props }: CardProps) {
  const Component = asChild ? Slot.Root : "div";
  return <Component className={cn(cardVariants({ pad, lift, state }), className)} {...props} />;
}
