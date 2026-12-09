/**
 * The enquiry form's messages, verbatim from the reference form script (reference/website
 * gigastack-technology-contact.html). Template chrome: the contract carries the fields' labels and hints
 * (EnquiryRequest x-*), and Settings.components.messages are for forms without their own text.
 * Client-safe: the form shows these in the browser.
 */
export type EnquiryFieldName = "name" | "email" | "company" | "phone" | "city" | "budget" | "service" | "message";

/** A field's message under the field, and the phrase the error summary links to it with. */
export type FieldMessage = { message: string; phrase: string };

const pair = (message: string, phrase: string): FieldMessage => ({ message, phrase });

export const FIELD_MESSAGES = {
  name: pair("Enter your full name", "enter your full name"),
  emailMissing: pair("Enter your email address", "enter your email address"),
  emailInvalid: pair("Use a valid email, e.g. name@company.com", "use a valid email"),
  phone: pair("Use digits only, with the country code, e.g. +91 98300 00000", "check the number"),
  city: pair("Keep the city name under 60 characters", "shorten the city name"),
  service: pair("Choose a service, or “Not sure yet”", "choose a service"),
  message: pair("Tell us a little about your project", "tell us a little about your project"),
} as const;

export const ENQUIRY_COPY = {
  serverLead: "Some information needs another check.",
  serverPhrase: "check this field",
  separator: " — ",
  verificationFailed: ["The verification check did not pass. Please try again.", "A fresh check has been loaded below."],
  rateLimited: "Too many attempts. Please wait and try again.",
  tryAgainLater: "Try again later",
  failed: ["Your enquiry could not be saved. Please try again.", "Your details are still here."],
  tryAgain: "Try again",
  network: ["We could not confirm the submission. Check your connection.", "If you try again, we won’t create a duplicate."],
  tryAgainSafely: "Try again safely",
  sending: "Sending enquiry…",
  /** sessionStorage key the thank-you page reads (first name and service). */
  storageKey: "gigastack-technology-enquiry",
} as const;

/** The 429 lock on the send button, as the reference holds it. */
export const RATE_LIMIT_LOCK_MS = 60_000;

/** "Check 4 highlighted fields before sending." */
export function summaryLead(count: number): string {
  return `Check ${count} highlighted field${count === 1 ? "" : "s"} before sending.`;
}
