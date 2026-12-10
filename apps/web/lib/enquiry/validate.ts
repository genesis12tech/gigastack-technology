import { type EnquiryRequest, zEnquiryRequest } from "@gigastack/api-client";
import type { FieldErrors as RhfFieldErrors, Resolver } from "react-hook-form";
import { FIELD_MESSAGES, type EnquiryFieldName, type FieldMessage } from "./messages";

/**
 * FR-W07: the enquiry form's rules are the contract's EnquiryRequest (the generated Zod), plus the
 * reference form's stricter email check; each failing field gets the reference message. Client-safe.
 */
export type { EnquiryFieldName, FieldMessage };
export type EnquiryFormValues = Record<EnquiryFieldName, string>;
export type FieldErrors = Partial<Record<EnquiryFieldName, FieldMessage>>;

const FIELDS: EnquiryFieldName[] = ["name", "email", "company", "phone", "city", "budget", "service", "message"];
const OPTIONAL = new Set<EnquiryFieldName>(["company", "phone", "city", "budget"]);
/** The reference script's email rule: something@domain.tld with a 2+ letter TLD. */
const EMAIL = /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i;
/** The phone field's placeholder prefix, sent as no phone (reference data()). */
const PHONE_PREFIX = "+91";

const clean = (value: string | undefined) => (value ?? "").trim();

/** The request body: trimmed values, blank optional fields and a bare +91 as null, no honeypot. */
export function normaliseEnquiry(values: EnquiryFormValues, sourcePage: string): EnquiryRequest {
  const body: Record<string, string | null> = {};
  for (const field of FIELDS) {
    let value = clean(values[field]);
    if (field === "phone") value = value.replace(/\s+/g, " ");
    if (field === "phone" && value === PHONE_PREFIX) value = "";
    body[field] = OPTIONAL.has(field) && value === "" ? null : value;
  }
  return { ...body, sourcePage } as EnquiryRequest;
}

function messageFor(field: EnquiryFieldName, values: EnquiryFormValues): FieldMessage | null {
  if (field === "email") return clean(values.email) ? FIELD_MESSAGES.emailInvalid : FIELD_MESSAGES.emailMissing;
  if (field in FIELD_MESSAGES) return FIELD_MESSAGES[field as keyof typeof FIELD_MESSAGES];
  return null;
}

/** Each invalid field with its reference message, in form order; {} when the form can be sent. */
export function validateEnquiry(values: EnquiryFormValues): FieldErrors {
  const result = zEnquiryRequest.safeParse(normaliseEnquiry(values, "/"));
  const invalid = new Set<string>(result.success ? [] : result.error.issues.map((issue) => String(issue.path[0])));
  if (!EMAIL.test(clean(values.email))) invalid.add("email");
  const errors: FieldErrors = {};
  for (const field of FIELDS) {
    if (!invalid.has(field)) continue;
    const message = messageFor(field, values);
    if (message) errors[field] = message;
  }
  return errors;
}

/** react-hook-form's resolver over validateEnquiry: the message under the field is `message`. */
export const enquiryResolver: Resolver<EnquiryFormValues> = (values) => {
  const errors = validateEnquiry(values);
  const entries = Object.entries(errors) as [EnquiryFieldName, FieldMessage][];
  if (!entries.length) return { values, errors: {} };
  const rhf: RhfFieldErrors<EnquiryFormValues> = {};
  for (const [field, { message }] of entries) rhf[field] = { type: "validate", message };
  return { values: {}, errors: rhf };
};
