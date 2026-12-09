import { cva } from "class-variance-authority";
import { ChevronDown, CircleAlert } from "lucide-react";
import type { ComponentProps, ReactNode } from "react";
import { cn } from "@/lib/utils";
import { ICON_STROKE, iconSize } from "./icon";

/**
 * Reference .input: the bordered box around a native control, with .is-error, .is-readonly, .is-disabled
 * and the styleguide's .is-focus. Rules the reference writes later win, as there: hover and focus-within
 * set the border over the error border, and an invalid control keeps its error-tint focus ring.
 */
const boxVariants = cva(
  [
    "flex items-center justify-between h-(--control-height) px-4 rounded-md bg-surface-card",
    "border-(length:--border-width-control) border-solid border-border-control",
    "text-(length:--font-size-body) text-text-primary [&_svg]:text-text-secondary",
    "transition-[border-color,box-shadow,background-color]",
    "hover:border-border-strong focus-within:border-primary focus-within:shadow-focus",
  ],
  {
    variants: {
      kind: {
        input: "",
        select: "relative pr-3 gap-2 min-w-(--width-select-min)",
        textarea: "h-auto min-h-(--textarea-min) py-3 items-start",
      },
      invalid: {
        true: "border-error-text bg-error-tint [&_svg]:text-error-text focus-within:shadow-[0_0_0_3px_var(--color-error-tint)]",
        false: "",
      },
      readOnly: { true: "bg-surface-sunken border-border-subtle", false: "" },
      disabled: { true: "bg-surface-sunken border-border-subtle text-text-secondary cursor-not-allowed", false: "" },
      state: { focus: "border-primary shadow-focus" },
    },
    defaultVariants: { kind: "input", invalid: false, readOnly: false, disabled: false },
  },
);

/** Reference .input input/select/textarea: the native control fills the box and draws nothing itself. */
const control = (readOnly?: boolean) =>
  cn(
    "flex-1 min-w-0 w-full h-full m-0 p-0 border-0 outline-none bg-transparent [font:inherit] text-text-primary",
    "placeholder:text-text-secondary placeholder:opacity-100",
    readOnly && "text-text-secondary cursor-default",
  );

type BoxProps = {
  /** Shows the error look and sets aria-invalid; Field passes it. */
  invalid?: boolean;
  /** The styleguide's static focus look (.is-focus). */
  state?: "focus";
  /** Classes for the bordered box; other props go to the native control. */
  className?: string;
};

/** The error icon the reference shows inside an invalid box (.field-ic). */
function ErrorIcon({ invalid }: { invalid?: boolean }) {
  return (
    <span className={cn("flex-none", invalid ? "inline-flex" : "hidden")} aria-hidden="true">
      <CircleAlert className={iconSize.md} strokeWidth={ICON_STROKE} />
    </span>
  );
}

export type InputProps = Omit<ComponentProps<"input">, "className"> & BoxProps;

export function Input({ invalid, state, className, readOnly, disabled, ...props }: InputProps) {
  return (
    <div className={cn(boxVariants({ invalid, readOnly, disabled, state }), className)}>
      <input
        className={control(readOnly)}
        readOnly={readOnly}
        disabled={disabled}
        aria-invalid={invalid || undefined}
        {...props}
      />
      <ErrorIcon invalid={invalid} />
    </div>
  );
}

export type SelectProps = Omit<ComponentProps<"select">, "className"> &
  BoxProps & {
    /** First option, disabled with an empty value, shown in the secondary colour while required and empty. */
    placeholder?: string;
    children: ReactNode;
  };

export function Select({ invalid, state, className, disabled, placeholder, children, ...props }: SelectProps) {
  return (
    <div className={cn(boxVariants({ kind: "select", invalid, disabled, state }), className)}>
      <select
        className={cn(
          control(),
          "appearance-none cursor-pointer pr-8 invalid:text-text-secondary",
          "[&_option]:text-text-primary [&_option]:bg-surface-card",
        )}
        disabled={disabled}
        aria-invalid={invalid || undefined}
        {...props}
      >
        {placeholder !== undefined && (
          <option value="" disabled>
            {placeholder}
          </option>
        )}
        {children}
      </select>
      <ChevronDown className={cn(iconSize.md, "absolute right-4 pointer-events-none")} strokeWidth={ICON_STROKE} />
    </div>
  );
}

export type TextareaProps = Omit<ComponentProps<"textarea">, "className"> & BoxProps;

export function Textarea({ invalid, state, className, readOnly, disabled, ...props }: TextareaProps) {
  return (
    <div className={cn(boxVariants({ kind: "textarea", invalid, readOnly, disabled, state }), className)}>
      <textarea
        className={cn(control(readOnly), "resize-y min-h-[calc(var(--textarea-min)_-_var(--space-6))] leading-body")}
        readOnly={readOnly}
        disabled={disabled}
        aria-invalid={invalid || undefined}
        {...props}
      />
      <ErrorIcon invalid={invalid} />
    </div>
  );
}
