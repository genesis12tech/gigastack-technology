import { cva, type VariantProps } from "class-variance-authority";
import Link from "next/link";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

/** Reference .chips: the wrapping row. */
export function Chips({ className, ...props }: ComponentProps<"div">) {
  return <div className={cn("flex flex-wrap gap-2", className)} {...props} />;
}

/**
 * Reference .chip and .chip.is-selected; a chip with href is a link and gets the .chips .chip:hover and
 * :focus-visible looks. Icons inside are .icon-sm in the secondary text colour.
 */
export const chipVariants = cva(
  [
    "inline-flex items-center gap-2 min-h-(--height-chip) py-1 px-3 rounded-pill whitespace-nowrap",
    "border-(length:--border-width) border-solid border-border-subtle bg-surface-card",
    "text-(length:--font-size-small) font-medium text-text-primary",
    "[&_svg]:size-(--icon-sm) [&_svg]:flex-none [&_svg]:text-text-secondary",
    "max-md:min-h-(--size-touch) max-md:whitespace-normal",
  ],
  {
    variants: {
      selected: {
        true: "bg-primary-soft border-primary-border text-primary-hover font-semibold",
        false: "",
      },
      interactive: {
        true: [
          "transition-[background-color,border-color,color]",
          "hover:border-primary-border hover:text-primary focus-visible:outline-none focus-visible:shadow-focus",
        ],
        false: "",
      },
    },
    defaultVariants: { selected: false, interactive: false },
  },
);

type ChipOwnProps = Omit<VariantProps<typeof chipVariants>, "interactive">;

export type ChipProps =
  | (ChipOwnProps & ComponentProps<"span"> & { href?: undefined })
  | (ChipOwnProps & ComponentProps<typeof Link>);

export function Chip({ className, selected, ...props }: ChipProps) {
  if (props.href !== undefined) {
    const linkProps = props as ComponentProps<typeof Link>;
    return <Link className={cn(chipVariants({ selected, interactive: true }), className)} {...linkProps} />;
  }
  const spanProps = props as ComponentProps<"span">;
  return <span className={cn(chipVariants({ selected }), className)} {...spanProps} />;
}
