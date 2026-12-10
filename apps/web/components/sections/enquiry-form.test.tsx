// @vitest-environment jsdom
import type { ContactPage } from "@gigastack/api-client";
import contactFixture from "@gigastack/contracts/fixtures/getPage/contact.json";
import request from "@gigastack/contracts/fixtures/createEnquiry/request.json";
import { act, cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { forwardRef, useEffect, useImperativeHandle, useRef } from "react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { ENQUIRY_FIELDS, HONEYPOT_FIELD } from "@/lib/enquiry-form";

// FR-W07: the enquiry form's behaviour, as the reference form script runs it.

const sendEnquiry = vi.fn();
vi.mock("@/app/(site)/contact/actions", () => ({ sendEnquiry: (...args: unknown[]) => sendEnquiry(...args) }));

const turnstileReset = vi.fn();
// Like Cloudflare: a token is single-use, and reset() makes the widget issue a fresh one shortly after.
let latestOnSuccess: ((token: string) => void) | undefined;
let issued = 0;
vi.mock("@marsidev/react-turnstile", () => ({
  Turnstile: forwardRef(function FakeTurnstile({ onSuccess }: { onSuccess?: (token: string) => void }, ref) {
    latestOnSuccess = onSuccess;
    useImperativeHandle(ref, () => ({ reset: turnstileReset, remove: vi.fn(), getResponse: () => "tok" }));
    // Like the widget: one success when it has rendered, not on every re-render.
    const done = useRef(false);
    useEffect(() => {
      if (done.current) return;
      done.current = true;
      onSuccess?.("tok");
    });
    return null;
  }),
}));

const { EnquiryFormClient } = await import("./enquiry-form-client");

const copy = (contactFixture as unknown as ContactPage).form;
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/;

function mount() {
  return render(
    <EnquiryFormClient
      copy={copy}
      fields={ENQUIRY_FIELDS}
      honeypot={HONEYPOT_FIELD}
      service=""
      sourcePage="/contact"
      siteKey="site-key"
    />,
  );
}
const control = (name: string) => document.getElementById(`f-${name}`) as HTMLInputElement;
const alertBox = () => document.getElementById("form-alert") as HTMLElement;
const submitButton = () => document.querySelector("#enquiry button[type=submit]") as HTMLButtonElement;
function fillValid() {
  fireEvent.change(control("name"), { target: { value: request.name } });
  fireEvent.change(control("email"), { target: { value: request.email } });
  fireEvent.change(control("company"), { target: { value: request.company } });
  fireEvent.change(control("service"), { target: { value: request.service } });
  fireEvent.change(control("message"), { target: { value: request.message } });
}
const submit = () => fireEvent.click(submitButton());

beforeEach(() => {
  sendEnquiry.mockReset();
  turnstileReset.mockReset();
  issued = 0;
  turnstileReset.mockImplementation(() => {
    setTimeout(() => latestOnSuccess?.(`tok-${++issued}`), 10);
  });
  sessionStorage.clear();
});
afterEach(() => {
  cleanup();
  vi.useRealTimers();
});

describe("EnquiryFormClient: validation", () => {
  it("on an empty submit, summarises the four missing fields in the focused alert and does not send", async () => {
    mount();
    submit();
    await waitFor(() => expect(alertBox().hidden).toBe(false));
    expect(alertBox().textContent).toContain("Check 4 highlighted fields before sending.");
    const links = [...alertBox().querySelectorAll("a")];
    expect(links.map((a) => a.textContent)).toEqual([
      "Full name — enter your full name",
      "Email address — enter your email address",
      "Service interest — choose a service",
      "Project message — tell us a little about your project",
    ]);
    expect(links[0]!.getAttribute("href")).toBe("#f-name");
    expect(document.activeElement).toBe(alertBox());
    expect(control("email").getAttribute("aria-invalid")).toBe("true");
    expect(document.getElementById("f-email-err")?.textContent).toBe("Enter your email address");
    expect(sendEnquiry).not.toHaveBeenCalled();
  });

  it("explains an email without a full domain", async () => {
    mount();
    fillValid();
    fireEvent.change(control("email"), { target: { value: "a@b" } });
    submit();
    await waitFor(() => expect(document.getElementById("f-email-err")?.textContent).toBe("Use a valid email, e.g. name@company.com"));
    expect(alertBox().textContent).toContain("Check 1 highlighted field before sending.");
  });

  it("re-checks a field as it is corrected after the first try", async () => {
    mount();
    submit();
    await waitFor(() => expect(document.getElementById("f-name-err")?.hidden).toBe(false));
    fireEvent.change(control("name"), { target: { value: "Alex" } });
    await waitFor(() => expect(document.getElementById("f-name-err")?.hidden).toBe(true));
  });

  it("moves focus to a field from its summary link", async () => {
    mount();
    submit();
    await waitFor(() => expect(alertBox().hidden).toBe(false));
    fireEvent.click(alertBox().querySelector('a[href="#f-message"]')!);
    expect(document.activeElement).toBe(control("message"));
  });
});

describe("EnquiryFormClient: sending", () => {
  it("sends once for a double click, with the token, source page, key and normalisable values", async () => {
    sendEnquiry.mockReturnValue(new Promise(() => {}));
    mount();
    fillValid();
    submit();
    submit();
    await waitFor(() => expect(sendEnquiry).toHaveBeenCalled());
    await new Promise((r) => setTimeout(r, 20));
    expect(sendEnquiry).toHaveBeenCalledTimes(1);
    const input = sendEnquiry.mock.calls[0]![0];
    expect(input).toMatchObject({ turnstileToken: "tok", sourcePage: "/contact", website: "" });
    expect(input.idempotencyKey).toMatch(UUID);
    expect(input.values).toMatchObject({ name: request.name, email: request.email, service: request.service });
  });

  it("makes the idempotency key when sending, never while rendering (prerender-safe)", async () => {
    const uuid = vi.spyOn(crypto, "randomUUID");
    sendEnquiry.mockReturnValue(new Promise(() => {}));
    mount();
    expect(uuid).not.toHaveBeenCalled();
    fillValid();
    submit();
    await waitFor(() => expect(sendEnquiry).toHaveBeenCalled());
    expect(uuid).toHaveBeenCalledTimes(1);
    uuid.mockRestore();
  });

  it("locks the form while sending and keeps the page-open notice visible", async () => {
    sendEnquiry.mockReturnValue(new Promise(() => {}));
    mount();
    fillValid();
    submit();
    await waitFor(() => expect(submitButton().disabled).toBe(true));
    expect(document.getElementById("enquiry")?.getAttribute("aria-busy")).toBe("true");
    expect(submitButton().textContent).toContain("Sending enquiry…");
    expect(control("name").readOnly).toBe(true);
    expect(control("service").disabled).toBe(true);
    expect(screen.getByText(copy.keepOpenText).hidden).toBe(false);
  });

  it("remembers the first name and service label for the thank-you page", async () => {
    sendEnquiry.mockReturnValue(new Promise(() => {}));
    mount();
    fillValid();
    submit();
    await waitFor(() => expect(sendEnquiry).toHaveBeenCalled());
    expect(JSON.parse(sessionStorage.getItem("gigastack-technology-enquiry")!)).toEqual({ name: "Alex", service: "Web Design" });
  });

  it("sends the honeypot's value", async () => {
    sendEnquiry.mockReturnValue(new Promise(() => {}));
    mount();
    fillValid();
    fireEvent.change(document.querySelector(`input[name=${HONEYPOT_FIELD}]`)!, { target: { value: "http://spam" } });
    submit();
    await waitFor(() => expect(sendEnquiry).toHaveBeenCalled());
    expect(sendEnquiry.mock.calls[0]![0].website).toBe("http://spam");
  });
});

describe("EnquiryFormClient: answers", () => {
  it("marks the fields the CMS rejected and ignores keys that are not on the form", async () => {
    sendEnquiry.mockResolvedValue({
      status: "invalid",
      errors: { email: ["Some information needs another check."], sourcePage: ["Bad path"] },
    });
    mount();
    fillValid();
    submit();
    await waitFor(() => expect(alertBox().textContent).toContain("Some information needs another check."));
    expect([...alertBox().querySelectorAll("a")].map((a) => a.textContent)).toEqual(["Email address — check this field"]);
    expect(control("email").getAttribute("aria-invalid")).toBe("true");
    expect(document.getElementById("f-email-err")?.textContent).toBe("Some information needs another check.");
    expect(document.activeElement).toBe(alertBox());
    expect(submitButton().disabled).toBe(false);
  });

  it("offers a retry after a failure that resends with the same key, keeping what was typed", async () => {
    sendEnquiry.mockResolvedValueOnce({ status: "failed" }).mockReturnValueOnce(new Promise(() => {}));
    mount();
    fillValid();
    submit();
    await waitFor(() => expect(alertBox().textContent).toContain("Your enquiry could not be saved. Please try again."));
    expect(alertBox().textContent).toContain("Your details are still here.");
    expect(control("name").value).toBe(request.name);
    fireEvent.click(screen.getByRole("button", { name: "Try again" }));
    await waitFor(() => expect(sendEnquiry).toHaveBeenCalledTimes(2));
    expect(sendEnquiry.mock.calls[1]![0].idempotencyKey).toBe(sendEnquiry.mock.calls[0]![0].idempotencyKey);
  });

  it("retries with a fresh spam-check token, never the one the server already spent", async () => {
    sendEnquiry.mockResolvedValueOnce({ status: "failed" }).mockReturnValueOnce(new Promise(() => {}));
    mount();
    fillValid();
    submit();
    await waitFor(() => expect(alertBox().textContent).toContain("Your enquiry could not be saved. Please try again."));
    expect(turnstileReset).toHaveBeenCalled();
    fireEvent.click(screen.getByRole("button", { name: "Try again" }));
    await waitFor(() => expect(sendEnquiry).toHaveBeenCalledTimes(2));
    expect(sendEnquiry.mock.calls[0]![0].turnstileToken).toBe("tok");
    expect(sendEnquiry.mock.calls[1]![0].turnstileToken).toBe("tok-1");
  });

  it("sends a corrected enquiry after a 422 with a new key and a fresh token (nothing was saved)", async () => {
    sendEnquiry
      .mockResolvedValueOnce({ status: "invalid", errors: { email: ["Some information needs another check."] } })
      .mockReturnValueOnce(new Promise(() => {}));
    mount();
    fillValid();
    submit();
    await waitFor(() => expect(alertBox().textContent).toContain("Some information needs another check."));
    fireEvent.change(control("email"), { target: { value: "alex@harbourline.co.in" } });
    submit();
    await waitFor(() => expect(sendEnquiry).toHaveBeenCalledTimes(2));
    const [first, second] = sendEnquiry.mock.calls.map((c) => c[0]);
    expect(second.idempotencyKey).toMatch(UUID);
    expect(second.idempotencyKey).not.toBe(first.idempotencyKey);
    expect(second.turnstileToken).toBe("tok-1");
  });

  it("holds the send button for a minute after too many attempts", async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true });
    sendEnquiry.mockResolvedValue({ status: "rate-limited" });
    mount();
    fillValid();
    submit();
    await waitFor(() => expect(alertBox().textContent).toContain("Too many attempts. Please wait and try again."));
    expect(submitButton().disabled).toBe(true);
    expect(submitButton().textContent).toBe("Try again later");
    await act(async () => {
      vi.advanceTimersByTime(60_000);
    });
    expect(submitButton().disabled).toBe(false);
    expect(submitButton().textContent).toContain(copy.submitLabel);
  });

  it("asks for a fresh spam check when the check did not pass", async () => {
    sendEnquiry.mockResolvedValue({ status: "verification-failed" });
    // Hold the fresh token, so the failed state is checked before the new check passes (no timing race).
    turnstileReset.mockImplementation(() => {});
    mount();
    fillValid();
    submit();
    await waitFor(() => expect(alertBox().textContent).toContain("The verification check did not pass. Please try again."));
    expect(alertBox().textContent).toContain("A fresh check has been loaded below.");
    expect(turnstileReset).toHaveBeenCalled();
    const captcha = () => document.getElementById("captcha")?.getAttribute("data-failed");
    expect(captcha()).toBe("true");

    // The fresh check passing clears the failed state.
    act(() => latestOnSuccess?.("tok-fresh"));
    expect(captcha()).toBeNull();
  });

  it("explains a lost connection as a status, with a safe retry", async () => {
    sendEnquiry.mockRejectedValueOnce(new TypeError("Failed to fetch"));
    mount();
    fillValid();
    submit();
    await waitFor(() => expect(alertBox().textContent).toContain("We could not confirm the submission. Check your connection."));
    expect(alertBox().getAttribute("role")).toBe("status");
    expect(screen.getByRole("button", { name: "Try again safely" })).toBeTruthy();
    expect(document.activeElement).toBe(alertBox());
  });
});
