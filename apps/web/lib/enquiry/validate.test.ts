import request from "@gigastack/contracts/fixtures/createEnquiry/request.json";
import { describe, expect, it } from "vitest";
import { summaryLead } from "./messages";
import { enquiryResolver, normaliseEnquiry, validateEnquiry, type EnquiryFormValues } from "./validate";

// FR-W07: the enquiry form's rules are the generated EnquiryRequest schema; the messages are the
// reference form's (gigastack-technology-contact.html, inline script).

const blank: EnquiryFormValues = { name: "", email: "", company: "", phone: "", city: "", budget: "", service: "", message: "" };
const valid: EnquiryFormValues = {
  name: request.name,
  email: request.email,
  company: request.company ?? "",
  phone: "",
  city: "",
  budget: "",
  service: request.service,
  message: request.message,
};

describe("validateEnquiry", () => {
  it("flags the four required fields of an empty form with the reference messages", () => {
    expect(validateEnquiry(blank)).toEqual({
      name: { message: "Enter your full name", phrase: "enter your full name" },
      email: { message: "Enter your email address", phrase: "enter your email address" },
      service: { message: "Choose a service, or “Not sure yet”", phrase: "choose a service" },
      message: { message: "Tell us a little about your project", phrase: "tell us a little about your project" },
    });
  });

  it("accepts the contract's request fixture", () => {
    expect(validateEnquiry(valid)).toEqual({});
  });

  it("rejects an email without a full domain", () => {
    expect(validateEnquiry({ ...valid, email: "a@b" }).email).toEqual({
      message: "Use a valid email, e.g. name@company.com",
      phrase: "use a valid email",
    });
    expect(validateEnquiry({ ...valid, email: "name@company.c" }).email?.phrase).toBe("use a valid email");
  });

  it("treats a name of spaces as empty", () => {
    expect(validateEnquiry({ ...valid, name: "   " }).name?.message).toBe("Enter your full name");
  });

  it("accepts the bare +91 phone prefix as no phone, and rejects letters", () => {
    expect(validateEnquiry({ ...valid, phone: "+91" })).toEqual({});
    expect(validateEnquiry({ ...valid, phone: "+91 98300 00000" })).toEqual({});
    expect(validateEnquiry({ ...valid, phone: "12ab" }).phone).toEqual({
      message: "Use digits only, with the country code, e.g. +91 98300 00000",
      phrase: "check the number",
    });
  });

  it("limits the city to 60 characters", () => {
    expect(validateEnquiry({ ...valid, city: "x".repeat(60) })).toEqual({});
    expect(validateEnquiry({ ...valid, city: "x".repeat(61) }).city).toEqual({
      message: "Keep the city name under 60 characters",
      phrase: "shorten the city name",
    });
  });

  it("needs at least 10 characters of message, not counting spaces around it", () => {
    expect(validateEnquiry({ ...valid, message: "too short" }).message?.phrase).toBe("tell us a little about your project");
    expect(validateEnquiry({ ...valid, message: "   too short   " }).message).toBeDefined();
    expect(validateEnquiry({ ...valid, message: "ten chars!" })).toEqual({});
  });
});

describe("normaliseEnquiry", () => {
  it("sends blank optional fields and the bare +91 prefix as null, trimmed values, and the source page", () => {
    expect(normaliseEnquiry({ ...valid, name: `  ${valid.name} `, company: "  ", phone: "+91", budget: "" }, "/contact")).toEqual({
      name: valid.name,
      email: valid.email,
      company: null,
      phone: null,
      city: null,
      budget: null,
      service: valid.service,
      message: valid.message,
      sourcePage: "/contact",
    });
  });

  it("collapses runs of spaces in the phone number", () => {
    expect(normaliseEnquiry({ ...valid, phone: "+91  98300   00000" }, "/").phone).toBe("+91 98300 00000");
  });

  it("never carries the honeypot", () => {
    expect(normaliseEnquiry({ ...valid, website: "spam" } as EnquiryFormValues, "/")).not.toHaveProperty("website");
  });
});

describe("enquiryResolver", () => {
  it("puts each field's message on react-hook-form's errors", async () => {
    const result = await enquiryResolver(blank, undefined, { fields: {}, shouldUseNativeValidation: false });
    expect(Object.keys(result.errors)).toEqual(["name", "email", "service", "message"]);
    expect(result.errors.email?.message).toBe("Enter your email address");
  });

  it("passes the values through when they are valid", async () => {
    const result = await enquiryResolver(valid, undefined, { fields: {}, shouldUseNativeValidation: false });
    expect(result.errors).toEqual({});
    expect(result.values).toEqual(valid);
  });
});

describe("summaryLead", () => {
  it("counts the highlighted fields", () => {
    expect(summaryLead(1)).toBe("Check 1 highlighted field before sending.");
    expect(summaryLead(4)).toBe("Check 4 highlighted fields before sending.");
  });
});
