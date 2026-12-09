"use client";

import { useSyncExternalStore } from "react";
import { ENQUIRY_COPY } from "@/lib/enquiry/messages";

/** A lead reference the CMS issues (LD- and at least four digits); anything else in ?ref= is ignored. */
export const REFERENCE_PATTERN = /^LD-\d{4,}$/;

type Stored = { name?: unknown; service?: unknown };
type Details = { name: string; reference: string | null; service: string };

const NONE: Details = { name: "", reference: null, service: "" };

function readStored(): Stored {
  try {
    const value: unknown = JSON.parse(sessionStorage.getItem(ENQUIRY_COPY.storageKey) ?? "{}");
    return value && typeof value === "object" ? (value as Stored) : {};
  } catch {
    return {};
  }
}

let cacheKey = "";
let cached: Details = NONE;

/** What the reference's inline script reads: the stored name and service, and ?ref= when it is valid. */
function snapshot(): Details {
  const stored = sessionStorage.getItem(ENQUIRY_COPY.storageKey) ?? "";
  const key = `${window.location.search}\n${stored}`;
  if (key === cacheKey) return cached;
  const { name, service } = readStored();
  const ref = new URLSearchParams(window.location.search).get("ref");
  cacheKey = key;
  cached = {
    name: typeof name === "string" ? name.trim() : "",
    reference: ref && REFERENCE_PATTERN.test(ref) ? ref : null,
    service: typeof service === "string" ? service.trim() : "",
  };
  return cached;
}

const subscribe = () => () => {};

/**
 * Reference #ty-thanks and #ty-ref: the static thanks line and a hidden reference on the server; in the
 * browser, the enquirer's first name from sessionStorage and the LD- reference from ?ref= fill them in.
 */
export function ThankYouDetails({
  thanks,
  thanksNamed,
  referenceTemplate,
}: {
  thanks: string;
  thanksNamed: string;
  referenceTemplate: string;
}) {
  const { name, reference, service } = useSyncExternalStore(subscribe, snapshot, () => NONE);
  const line = reference ? referenceTemplate.replace("{reference}", reference) + (service ? ` · ${service}` : "") : "";
  return (
    <>
      <p id="ty-thanks" className="m-0 text-text-secondary">
        {name ? thanksNamed.replace("{name}", name) : thanks}
      </p>
      <p
        id="ty-ref"
        hidden={!reference}
        className="m-0 text-small text-text-secondary bg-surface-sunken rounded-md px-4 py-3"
      >
        {line}
      </p>
    </>
  );
}
