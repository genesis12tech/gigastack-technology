// @vitest-environment jsdom
import type { ReactElement } from "react";
import { renderToStaticMarkup } from "react-dom/server";
import { beforeAll, describe, expect, it } from "vitest";
import { compileGlobals } from "@/test/tailwind";
import {
  Alert, Badge, Breadcrumbs, Button, Card, Chip, Chips, Container, Eyebrow, Field, Input, Section, Select,
  Stat, Stats, Tag, Textarea,
} from "./index";

const html = (el: ReactElement) => renderToStaticMarkup(el);
const doc = (el: ReactElement) => {
  const template = document.createElement("template");
  template.innerHTML = html(el);
  return template.content;
};
const classes = (el: Element | null) => (el?.getAttribute("class") ?? "").split(/\s+/).filter(Boolean);

/** Every variant of every component, to check that each class the components use compiles. */
const everything = (
  <>
    <Container><Section aria-label="s"><Eyebrow>e</Eyebrow></Section></Container>
    {(["primary", "secondary", "icon"] as const).flatMap((variant) =>
      (["md", "sm"] as const).flatMap((size) =>
        ([undefined, "hover", "pressed", "focus", "disabled"] as const).map((state) => (
          <Button key={`${variant}${size}${state}`} variant={variant} size={size} state={state} block>b</Button>
        )),
      ),
    )}
    <Button asChild><a href="/x">link</a></Button>
    <Tag>t</Tag><Tag variant="sample">t</Tag><Tag variant="offer">t</Tag>
    <Chips><Chip>c</Chip><Chip selected>c</Chip><Chip href="/x">c</Chip></Chips>
    <Card pad lift state="hover">c</Card>
    <Field id="a" label="A" required hint="h" error="e" full>{(p) => <Input {...p} state="focus" />}</Field>
    <Field id="b" label="B" optional>{(p) => <Input {...p} readOnly />}</Field>
    <Input id="c" disabled />
    <Select id="d" placeholder="Choose" invalid><option value="x">X</option></Select>
    <Textarea id="e" invalid />
    <Alert variant="error">a</Alert><Alert variant="info">a</Alert>
    <Breadcrumbs items={[{ label: "Home", href: "/" }, { label: "Here" }]} />
    <Badge>b</Badge><Badge size="sm">b</Badge><Badge size="feature">b</Badge>
    <Stats><Stat value="38" label="l" /></Stats>
  </>
);

describe("components/ui CSS", () => {
  let build: (candidates: string[]) => string;
  beforeAll(async () => {
    build = await compileGlobals();
  });

  it("uses only classes that compile to a rule (no typos, no unknown theme keys)", () => {
    const root = doc(everything);
    const used = new Set([...root.querySelectorAll("[class]")].flatMap(classes));
    // build() keeps every class it has seen, so a class that adds nothing to the output is unknown.
    let previous = build([]);
    const unknown = [...used].filter((c) => {
      if (c.startsWith("lucide")) return false; // lucide-react's own marker classes
      const next = build([c]);
      const same = next === previous;
      previous = next;
      return same;
    });
    expect(unknown).toEqual([]);
  });

  it("hard-codes no colours", () => {
    const used = [...doc(everything).querySelectorAll("[class]")].flatMap(classes);
    expect(used.filter((c) => /#[0-9a-f]{3,8}\b|rgba?\(|hsla?\(|oklch\(/i.test(c))).toEqual([]);
  });

  /** The CSS for exactly the classes in `el`, from a fresh compiler (build() accumulates). */
  const css = async (el: ReactElement) => {
    const used = new Set([...doc(el).querySelectorAll("[class]")].flatMap(classes));
    return (await compileGlobals())([...used]);
  };

  it("Button: reference .btn, .btn-primary/.btn-secondary/.btn-icon, .btn-sm, states", async () => {
    const out = await css(<><Button>p</Button><Button variant="secondary">s</Button><Button variant="icon">i</Button><Button size="sm">sm</Button></>);
    for (const d of [
      "height: var(--control-height)", "border-radius: var(--radius-md)", "font-family: var(--font-family-body)",
      "background-color: var(--color-primary)", "background-color: var(--color-primary-hover)",
      "background-color: var(--color-primary-strong)", "background-color: var(--color-primary-subtle)",
      "background-color: var(--color-primary-soft)", "background-color: var(--color-surface-sunken)",
      "--tw-shadow: var(--focus-ring)", "opacity: var(--opacity-disabled)", "cursor: not-allowed",
      "height: var(--control-height-sm)", "inset: calc((var(--control-height-sm) - var(--size-touch)) / 2)",
    ]) expect(out).toContain(d);
    expect(out).toContain("transition-property: color,background-color,border-color,box-shadow");
  });

  it("Input: hover, focus-within and the error focus ring from the reference", async () => {
    const out = await css(<Input id="x" invalid />);
    expect(out).toContain("border-color: var(--color-border-strong)");
    expect(out).toContain("border-color: var(--color-primary)");
    expect(out).toContain("--tw-shadow: 0 0 0 3px var(--tw-shadow-color, var(--color-error-tint))");
    // The error ring replaces the focus ring rather than both being written.
    expect(out).not.toContain("--tw-shadow: var(--focus-ring)");
    expect(out).toContain("background-color: var(--color-error-tint)");
  });

  it("Card lift: raised shadow and the 2px rise, none under reduced motion", async () => {
    const out = await css(<Card lift>c</Card>);
    expect(out).toContain("--tw-shadow: var(--shadow-raised)");
    expect(out).toContain("transform: translateY(-2px)");
    expect(out).toContain("prefers-reduced-motion: reduce");
  });
});

describe("components/ui markup", () => {
  it("Button renders a button, or its child with asChild, and keeps disabled accessible", () => {
    expect(doc(<Button>Send</Button>).querySelector("button")?.getAttribute("type")).toBe("button");
    const link = doc(<Button asChild variant="secondary"><a href="/contact">Contact</a></Button>).querySelector("a");
    expect(link?.getAttribute("href")).toBe("/contact");
    expect(classes(link)).toContain("border-primary");
    const disabledLink = doc(<Button asChild disabled><a href="/x">x</a></Button>).querySelector("a");
    expect(disabledLink?.getAttribute("aria-disabled")).toBe("true");
    expect(doc(<Button disabled>x</Button>).querySelector("button")?.hasAttribute("disabled")).toBe(true);
  });

  it("Button keeps the reference's zero block padding and tight line height at every size", () => {
    for (const size of ["md", "sm"] as const) {
      const button = doc(<Button size={size}>x</Button>).querySelector("button");
      expect(classes(button), size).toEqual(expect.arrayContaining(["py-0", "leading-tight"]));
    }
  });

  it("Field wires label, required marker, error and hint like the reference form", () => {
    const root = doc(
      <Field id="f-message" label="Project message" required hint="Two or three sentences is plenty." error="Add a message">
        {(control) => <Textarea {...control} />}
      </Field>,
    );
    expect(root.querySelector("label")?.getAttribute("for")).toBe("f-message");
    expect(root.querySelector("label span")?.getAttribute("aria-hidden")).toBe("true");
    const textarea = root.querySelector("textarea");
    expect(textarea?.id).toBe("f-message");
    expect(textarea?.getAttribute("aria-describedby")).toBe("f-message-hint f-message-err");
    expect(textarea?.getAttribute("aria-required")).toBe("true");
    expect(textarea?.getAttribute("aria-invalid")).toBe("true");
    expect(root.getElementById("f-message-err")?.textContent).toBe("Add a message");
    expect(root.getElementById("f-message-err")?.hasAttribute("hidden")).toBe(false);
    const order = [...root.firstElementChild!.children].map((c) => c.tagName + (c.id ? `#${c.id}` : ""));
    expect(order).toEqual(["LABEL", "DIV", "SPAN#f-message-err", "SPAN#f-message-hint"]);
  });

  it("Field keeps a hidden error slot when valid, and marks optional fields", () => {
    const root = doc(<Field id="f-city" label="City" optional>{(c) => <Input {...c} />}</Field>);
    expect(root.getElementById("f-city-err")?.hasAttribute("hidden")).toBe(true);
    expect(root.querySelector("input")?.getAttribute("aria-describedby")).toBe("f-city-err");
    expect(root.querySelector("input")?.hasAttribute("aria-invalid")).toBe(false);
    expect(root.querySelector("label")?.textContent).toBe("City (optional)");
  });

  it("Select shows a disabled placeholder option and the chevron", () => {
    const root = doc(<Select id="s" placeholder="Choose a service" required defaultValue=""><option value="a">A</option></Select>);
    const first = root.querySelector("option");
    expect(first?.textContent).toBe("Choose a service");
    expect(first?.hasAttribute("disabled")).toBe(true);
    expect(first?.getAttribute("value")).toBe("");
    expect(root.querySelector("svg")?.getAttribute("aria-hidden")).toBe("true");
  });

  it("Alert uses role alert for errors and status for info", () => {
    expect(doc(<Alert variant="error">x</Alert>).firstElementChild?.getAttribute("role")).toBe("alert");
    expect(doc(<Alert variant="info">x</Alert>).firstElementChild?.getAttribute("role")).toBe("status");
  });

  it("Breadcrumbs is a labelled nav with the current page last", () => {
    const root = doc(<Breadcrumbs items={[{ label: "Home", href: "/" }, { label: "Services", href: "/services" }, { label: "CMS" }]} />);
    const nav = root.querySelector("nav");
    expect(nav?.getAttribute("aria-label")).toBe("Breadcrumb");
    expect([...root.querySelectorAll("a")].map((a) => a.getAttribute("href"))).toEqual(["/", "/services"]);
    expect(root.querySelector('[aria-current="page"]')?.textContent).toBe("CMS");
    expect(root.querySelectorAll('svg[aria-hidden="true"]')).toHaveLength(2);
  });

  it("Stat renders the reference number and label pair", () => {
    const root = doc(<Stats><Stat value="2.1×" label="enquiries per month" /></Stats>);
    expect(root.firstElementChild?.firstElementChild?.children).toHaveLength(2);
    expect(root.textContent).toBe("2.1×enquiries per month");
  });

  it("merges a caller's className over the defaults", () => {
    expect(classes(doc(<Card className="p-4" pad>c</Card>).firstElementChild)).toContain("p-4");
    expect(classes(doc(<Card className="p-4" pad>c</Card>).firstElementChild)).not.toContain("p-8");
  });
});
