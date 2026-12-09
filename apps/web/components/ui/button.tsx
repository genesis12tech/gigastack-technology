import { cva, type VariantProps } from "class-variance-authority";
import { Slot } from "radix-ui";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

/**
 * Reference .btn, .btn-primary, .btn-secondary, .btn-icon, .btn-sm, .btn-block.
 * `state` renders the reference's .is-hover/.is-pressed/.is-focus/.is-disabled looks, for the styleguide.
 * Below 768px .btn-sm and .btn-icon keep a 44px touch target (::after), as in the reference.
 */
export const buttonVariants = cva(
  [
    "inline-flex items-center justify-center gap-2 h-(--control-height) py-0 px-6 rounded-md whitespace-nowrap cursor-pointer",
    "font-body font-semibold text-(length:--font-size-body) leading-tight",
    "border-(length:--border-width-control) border-solid border-transparent",
    "transition-[color,background-color,border-color,box-shadow]",
    "focus-visible:outline-none focus-visible:shadow-focus",
    "disabled:opacity-(--opacity-disabled) disabled:cursor-not-allowed",
    "aria-disabled:opacity-(--opacity-disabled) aria-disabled:cursor-not-allowed",
  ],
  {
    variants: {
      variant: {
        primary: "bg-primary text-text-on-primary hover:bg-primary-hover active:bg-primary-strong",
        secondary: "bg-surface-card text-primary border-primary hover:bg-primary-subtle active:bg-primary-soft",
        icon: "size-(--control-height-sm) p-0 border-border-subtle bg-surface-card text-text-primary hover:bg-surface-sunken",
      },
      size: {
        md: "",
        // leading-tight again: tailwind-merge drops a line height that comes before a font size.
        sm: "h-(--control-height-sm) px-4 text-(length:--font-size-small) leading-tight",
      },
      block: { true: "w-full", false: "" },
      state: {
        hover: "",
        pressed: "",
        focus: "outline-none shadow-focus",
        disabled: "opacity-(--opacity-disabled) cursor-not-allowed",
      },
    },
    compoundVariants: [
      { variant: "primary", state: "hover", class: "bg-primary-hover" },
      { variant: "primary", state: "pressed", class: "bg-primary-strong" },
      { variant: "secondary", state: "hover", class: "bg-primary-subtle" },
      { variant: "secondary", state: "pressed", class: "bg-primary-soft" },
      { variant: "icon", state: "hover", class: "bg-surface-sunken" },
      // Touch target on phones for the 40px buttons.
      {
        variant: ["primary", "secondary"],
        size: "sm",
        class: "max-md:relative max-md:after:absolute max-md:after:inset-[calc((var(--control-height-sm)_-_var(--size-touch))_/_2)]",
      },
      {
        variant: "icon",
        class: "max-md:relative max-md:after:absolute max-md:after:inset-[calc((var(--control-height-sm)_-_var(--size-touch))_/_2)]",
      },
    ],
    defaultVariants: { variant: "primary", size: "md", block: false },
  },
);

export type ButtonProps = ComponentProps<"button"> &
  VariantProps<typeof buttonVariants> & {
    /** Render the child (a link) with the button styles. */
    asChild?: boolean;
  };

export function Button({ className, variant, size, block, state, asChild = false, type, disabled, ...props }: ButtonProps) {
  const classes = cn(buttonVariants({ variant, size, block, state }), className);
  if (asChild) {
    // A link cannot be disabled; aria-disabled gives it the disabled look and announces it.
    return <Slot.Root className={classes} aria-disabled={disabled || undefined} {...props} />;
  }
  return <button type={type ?? "button"} className={classes} disabled={disabled} {...props} />;
}
