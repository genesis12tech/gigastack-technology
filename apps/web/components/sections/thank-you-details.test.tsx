// @vitest-environment jsdom
import contact from "@gigastack/contracts/fixtures/getPage/contact.json";
import { render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import { REFERENCE_PATTERN, ThankYouDetails } from "./thank-you-details";

// Reference thank-you inline script: the name from sessionStorage fills #ty-thanks, a valid ?ref= fills
// and shows #ty-ref (with " · service" when one was chosen); anything else leaves the static copy.

const { thanks, thanksNamed, referenceTemplate } = contact.thankYou;
const KEY = "gigastack-technology-enquiry";

function visit(search: string, stored?: object) {
  window.history.replaceState(null, "", `/contact/thank-you${search}`);
  if (stored) sessionStorage.setItem(KEY, JSON.stringify(stored));
  const { container } = render(
    <ThankYouDetails thanks={thanks} thanksNamed={thanksNamed} referenceTemplate={referenceTemplate} />,
  );
  return { thanksLine: container.querySelector("#ty-thanks")!, ref: container.querySelector<HTMLElement>("#ty-ref")! };
}

afterEach(() => sessionStorage.clear());

describe("ThankYouDetails", () => {
  it("fills the name, reference and service", () => {
    const { thanksLine, ref } = visit("?ref=LD-0149", { name: "Alex", service: "Web Design" });
    expect(thanksLine.textContent).toBe("Thanks, Alex. Your project details are saved with us.");
    expect(ref.hidden).toBe(false);
    expect(ref.textContent).toBe("Reference: LD-0149 · Web Design");
  });

  it("keeps the static thanks and a hidden reference for a script in ?ref=", () => {
    const { thanksLine, ref } = visit("?ref=%3Cscript%3E");
    expect(screen.getByText(thanks)).toBe(thanksLine);
    expect(ref.hidden).toBe(true);
    expect(ref.textContent).toBe("");
  });

  it("hides a reference that is not LD-digits", () => {
    const { ref } = visit("?ref=hello");
    expect(ref.hidden).toBe(true);
  });

  it("shows the reference without a service when none was stored", () => {
    const { ref } = visit("?ref=LD-0150", { name: "Alex", service: "" });
    expect(ref.textContent).toBe("Reference: LD-0150");
  });

  it("matches LD- and four or more digits only", () => {
    expect(REFERENCE_PATTERN.test("LD-0149")).toBe(true);
    expect(REFERENCE_PATTERN.test("LD-149")).toBe(false);
    expect(REFERENCE_PATTERN.test("LD-0149x")).toBe(false);
  });
});
