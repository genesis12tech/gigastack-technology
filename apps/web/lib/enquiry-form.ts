import "server-only";
import spec from "@gigastack/contracts/openapi.json";

/**
 * The enquiry form's fields as the contract describes them: EnquiryRequest carries the labels, hints,
 * placeholders, options and city suggestions as `x-` extensions copied from the reference form
 * (SectionEnquiryForm). Read on the server from the bundled spec; nothing here reaches the browser
 * beyond the rendered markup.
 */
type RawProperty = {
  type?: string;
  enum?: (string | null)[];
  maxLength?: number;
  format?: string;
  "x-label"?: string;
  "x-optional"?: boolean;
  "x-placeholder"?: string;
  "x-hint"?: string;
  "x-autocomplete"?: string;
  "x-suggestions"?: string[];
  "x-enum-labels"?: Record<string, string>;
  "x-honeypot"?: boolean;
};

export type EnquiryField = {
  name: string;
  label: string;
  required: boolean;
  optional: boolean;
  placeholder: string | null;
  hint: string | null;
  autocomplete: string | null;
  suggestions: string[];
  /** Select options in contract order (value, label); empty for text fields. */
  options: { value: string; label: string }[];
  maxLength: number | null;
  email: boolean;
};

const schema = (spec as unknown as {
  components: { schemas: { EnquiryRequest: { required: string[]; properties: Record<string, RawProperty> } } };
}).components.schemas.EnquiryRequest;

function field(name: string): EnquiryField {
  const p = schema.properties[name];
  if (!p?.["x-label"]) throw new Error(`EnquiryRequest.${name} has no x-label`);
  const labels = p["x-enum-labels"] ?? {};
  return {
    name,
    label: p["x-label"],
    required: schema.required.includes(name),
    optional: p["x-optional"] === true,
    placeholder: p["x-placeholder"] ?? null,
    hint: p["x-hint"] ?? null,
    autocomplete: p["x-autocomplete"] ?? null,
    suggestions: p["x-suggestions"] ?? [],
    options: (p.enum ?? [])
      .filter((v): v is string => typeof v === "string" && v !== "")
      .map((value) => ({ value, label: labels[value] ?? value })),
    maxLength: p.maxLength ?? null,
    email: p.format === "email",
  };
}

/** The visible fields in the reference order; `service` and `message` span both columns. */
export const ENQUIRY_FIELDS = ["name", "email", "company", "phone", "city", "budget", "service", "message"].map(field);

/** The honeypot field's name (hidden from people; must stay empty). */
export const HONEYPOT_FIELD =
  Object.entries(schema.properties).find(([, p]) => p["x-honeypot"])?.[0] ?? "website";
