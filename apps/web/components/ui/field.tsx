import { CircleAlert } from "lucide-react";
import type { ReactNode } from "react";
import { cn } from "@/lib/utils";
import { ICON_STROKE, iconSize } from "./icon";

/** Props a Field hands to its control, wiring it to the label, hint and error as the reference form does. */
export type FieldControlProps = {
  id: string;
  required?: boolean;
  "aria-required"?: true;
  "aria-describedby": string;
  invalid: boolean;
};

export type FieldProps = {
  /** The control's id; the error is `${id}-err` and the hint `${id}-hint`. */
  id: string;
  label: ReactNode;
  required?: boolean;
  /** Shows "(optional)" after the label. */
  optional?: boolean;
  hint?: ReactNode;
  /** The error message; the slot stays in the page, hidden, while there is none. */
  error?: ReactNode;
  /** Spans both columns of the reference .form-grid. */
  full?: boolean;
  className?: string;
  children: (control: FieldControlProps) => ReactNode;
};

/** Reference .field with .label, .req, .optional, .error-text and .hint. */
export function Field({ id, label, required, optional, hint, error, full, className, children }: FieldProps) {
  const errorId = `${id}-err`;
  const hintId = `${id}-hint`;
  const invalid = error != null && error !== false && error !== "";

  return (
    <div className={cn("flex flex-col gap-2", full && "col-span-full", className)}>
      <label className="text-(length:--font-size-small) font-semibold" htmlFor={id}>
        {/* One text node, as in the reference, so the marker sits at the same sub-pixel offset. */}
        {typeof label === "string" ? `${label} ` : <>{label} </>}
        {required && (
          <span className="text-error-text" aria-hidden="true">
            *
          </span>
        )}
        {optional && <span className="text-text-secondary font-regular">(optional)</span>}
      </label>
      {children({
        id,
        required: required || undefined,
        "aria-required": required ? true : undefined,
        "aria-describedby": hint ? `${hintId} ${errorId}` : errorId,
        invalid,
      })}
      <span
        className="flex gap-2 items-center text-(length:--font-size-small) font-medium text-error-text [&[hidden]]:hidden"
        id={errorId}
        hidden={!invalid}
      >
        <CircleAlert className={iconSize.sm} strokeWidth={ICON_STROKE} />
        <span>{invalid ? error : null}</span>
      </span>
      {hint && (
        <span className="text-(length:--font-size-caption) text-text-secondary" id={hintId}>
          {hint}
        </span>
      )}
    </div>
  );
}
