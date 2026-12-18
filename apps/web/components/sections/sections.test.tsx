// @vitest-environment jsdom
import { readdirSync, readFileSync } from "node:fs";
import path from "node:path";
import type {
  AboutPage, ContactPage, HomePage, LegalPage, ListServicesResponse, Service, Settings, SubService, SubServiceSection,
} from "@gigastack/api-client";
import spec from "@gigastack/contracts/openapi.json";
import type { ReactElement } from "react";
import { renderToStaticMarkup } from "react-dom/server";
import { describe, expect, it } from "vitest";
import { ENQUIRY_FIELDS, HONEYPOT_FIELD } from "@/lib/enquiry-form";
import { About } from "./about";
import { Home } from "./home";
import { ICON_NODES } from "./icon-nodes";
import { LegalArticle } from "./legal";
import { Pillar } from "./pillar";
import { ServicesHubPage } from "./services-hub";
import { ctaHrefFor, SubServicePage } from "./sub-service";

// W3: every fixture (the mock's content) renders through its page component, from the API shapes only.

const FIXTURES = path.join(import.meta.dirname, "..", "..", "..", "..", "packages", "contracts", "fixtures");
const read = <T,>(dir: string, file: string) => JSON.parse(readFileSync(path.join(FIXTURES, dir, file), "utf8")) as T;
const all = <T,>(dir: string) =>
  readdirSync(path.join(FIXTURES, dir))
    .filter((f) => f.endsWith(".json") && f !== "404.json")
    .map((f) => read<T>(dir, f));

const settings = read<Settings>("getSettings", "default.json");
const contact = read<ContactPage>("getPage", "contact.json");
const services = read<ListServicesResponse>("listServices", "default.json");
const pillars = all<Service>("getService");
const subServices = all<SubService>("getSubService");

const render = (el: ReactElement) => {
  const template = document.createElement("template");
  template.innerHTML = renderToStaticMarkup(el);
  return template.content;
};

/** One <h1>, holding the page's headline; every in-page id unique. */
function expectPage(content: DocumentFragment, headline: string) {
  const h1s = content.querySelectorAll("h1");
  expect(h1s).toHaveLength(1);
  expect(h1s[0]!.textContent).toContain(headline.replace(/\s+/g, " ").trim().slice(0, 20));
  const ids = [...content.querySelectorAll("[id]")].map((el) => el.id);
  expect(new Set(ids).size, `duplicate ids: ${ids.filter((id, i) => ids.indexOf(id) !== i).join(", ")}`).toBe(ids.length);
}

describe("page components render every fixture", () => {
  it("home", () => {
    const page = read<HomePage>("getPage", "home.json");
    expectPage(render(<Home page={page} homepage={settings.homepage} />), page.hero.headline);
  });

  it("about", () => {
    const page = read<AboutPage>("getPage", "about.json");
    expectPage(render(<About page={page} />), page.hero.headline);
  });

  it("the services hub", () => {
    const content = render(<ServicesHubPage hub={services.hub} pillars={services.items} />);
    expectPage(content, services.hub.hero.headline);
  });

  it.each(pillars.map((p) => [p.slug, p] as const))("pillar %s", (_, service) => {
    expectPage(render(<Pillar service={service} />), service.headline);
  });

  it.each(subServices.map((s) => [s.slug, s] as const))("sub-service %s", (_, page) => {
    const content = render(<SubServicePage page={page} contact={contact} settings={settings} />);
    expectPage(content, page.hero.headline);
    // Every section with an anchor is reachable by it.
    for (const section of page.sections) if (section.anchor) expect(content.getElementById(section.anchor), section.type).not.toBeNull();
  });

  it.each(["privacy-policy", "terms"])("legal %s", (slug) => {
    const page = read<LegalPage>("getLegalPage", `${slug}.json`);
    expectPage(render(<LegalArticle page={page} settings={settings} />), page.title);
  });
});

describe("home Why Gigastack band (FR-W14)", () => {
  const page = read<HomePage>("getPage", "home.json");
  const order = (content: DocumentFragment) => [...content.querySelectorAll("section[id]")].map((s) => s.id);

  it("sits between Services and How we work, with its head and the 4 points as h3 cards", () => {
    const content = render(<Home page={page} homepage={settings.homepage} />);
    expect(order(content)).toEqual(["services", "why-gigastack", "how-we-work", "work", "insights"]);
    const band = content.getElementById("why-gigastack")!;
    expect(band.getAttribute("aria-labelledby")).toBe("why-gigastack-h");
    expect(band.querySelector("#why-gigastack-h")!.textContent).toBe("Built for results, not just a better-looking website");
    expect(band.textContent).toContain("Why Gigastack");
    expect(band.textContent).toContain("Everything we do is aimed at that.");
    expect([...band.querySelectorAll("article h3")].map((h) => h.textContent)).toEqual([
      "Clarity first", "One accountable team", "Fixed scope, no surprises", "Yours to own",
    ]);
    expect(band.querySelector("article p")!.textContent).toBe(page.whyPoints[0]!.line);
  });

  it("is left out when Settings hide it or there are no points", () => {
    const hidden = { ...settings.homepage, sections: settings.homepage.sections.map((s) => (s.key === "why" ? { ...s, visible: false } : s)) };
    expect(render(<Home page={page} homepage={hidden} />).getElementById("why-gigastack")).toBeNull();
    expect(render(<Home page={{ ...page, whyPoints: [] }} homepage={settings.homepage} />).getElementById("why-gigastack")).toBeNull();
  });
});

describe("about Team and Who we work with (FR-W15)", () => {
  const page = read<AboutPage>("getPage", "about.json");
  const photo = { url: "/media/founder.webp", width: 640, height: 640, alt: "The founder at the studio", srcset: [] };
  const note = { quote: "Why we started.", name: "A. Founder", role: "Founder, Gigastack Technology", photo };

  it("follow Commitments, with their heads, cards and the fit check, and no founder note while it is null", () => {
    const content = render(<About page={page} />);
    const heads = [...content.querySelectorAll("h2")].map((h) => h.textContent);
    expect(heads.slice(heads.indexOf("Three commitments"))).toEqual(["Three commitments", "The team behind your project", "Who we work with"]);
    const team = content.getElementById("team")!;
    expect(team.getAttribute("aria-labelledby")).toBe("team-h");
    expect([...team.querySelectorAll("article h3")].map((h) => h.textContent)).toEqual([
      "Strategy and UX", "Design and brand", "Development", "Digital marketing",
    ]);
    expect(team.querySelector("figure")).toBeNull();
    const audience = content.getElementById("who-we-work-with")!;
    expect(audience.getAttribute("aria-labelledby")).toBe("audience-h");
    expect(audience.querySelectorAll("article")).toHaveLength(6);
    const [good, poor] = [...audience.querySelectorAll("ul")];
    expect(good!.previousElementSibling!.textContent).toBe("We’re a great fit if");
    expect([...poor!.querySelectorAll("li")].map((li) => li.textContent)).toEqual(page.fitCheck.poorFit.items);
    expect(good!.querySelector("svg")!.getAttribute("class")).toContain("lucide-check");
    expect(poor!.querySelector("svg")!.getAttribute("class")).toContain("lucide-x");
  });

  it("shows the founder note with its photo once it is set", () => {
    const content = render(<About page={{ ...page, founderNote: note }} />);
    const figure = content.querySelector("#team figure")!;
    expect(figure.querySelector("blockquote")!.textContent).toBe("Why we started.");
    expect(figure.querySelector("figcaption")!.textContent).toBe("A. Founder, Founder, Gigastack Technology");
    expect(figure.querySelector("img")!.getAttribute("alt")).toBe("The founder at the studio");
  });
});

describe("sub-service sections", () => {
  const schemas = (spec as unknown as { components: { schemas: Record<string, { oneOf?: { $ref: string }[] }> } }).components.schemas;
  const types = schemas.SubServiceSection!.oneOf!.map((ref) => {
    const name = ref.$ref.split("/").pop()!;
    const type = (schemas[name] as unknown as { properties: { type: { enum: string[] } } }).properties.type.enum;
    return type[0]!;
  });

  it("every section type in the contract appears in a fixture and renders a section", () => {
    const seen = new Set(subServices.flatMap((s) => s.sections.map((x) => x.type)));
    expect([...seen].sort()).toEqual([...types].sort());
    for (const type of types) {
      const page = subServices.find((s) => s.sections.some((x) => x.type === type))!;
      const only: SubService = { ...page, sections: page.sections.filter((x) => x.type === type) as SubServiceSection[] };
      const content = render(<SubServicePage page={only} contact={contact} settings={settings} />);
      expect(content.querySelectorAll("main section, section").length, type).toBeGreaterThan(1);
    }
  });

  it("buttons lead to the page's own enquiry form when it has one, else to /contact", () => {
    for (const page of subServices) {
      const enquiry = page.sections.find((s) => s.type === "enquiry");
      expect(ctaHrefFor(page)).toBe(enquiry ? `#${enquiry.anchor}` : "/contact");
    }
  });

  it("the article layout lists every section in the On this page rail (no reference page; adapted fixture)", () => {
    const base = subServices.find((s) => s.slug === "cms")!;
    const page: SubService = { ...base, layout: "article" };
    const content = render(<SubServicePage page={page} contact={contact} settings={settings} />);
    const rail = content.querySelector('nav[aria-label="On this page"]');
    expect(rail).not.toBeNull();
    expect([...rail!.querySelectorAll("a")].map((a) => a.textContent)).toEqual(page.sections.map((s) => s.heading));
    for (const a of rail!.querySelectorAll("a")) expect(content.querySelector(a.getAttribute("href")!)).not.toBeNull();
  });

  it("the enquiry form carries the contract's fields, the honeypot and the hidden source page", () => {
    const page = subServices.find((s) => s.sections.some((x) => x.type === "enquiry"))!;
    const content = render(<SubServicePage page={page} contact={contact} settings={settings} />);
    const form = content.querySelector("form#enquiry")!;
    expect(form).not.toBeNull();
    const names = [...form.querySelectorAll("input[name],select[name],textarea[name]")].map((el) => el.getAttribute("name"));
    for (const field of ENQUIRY_FIELDS) expect(names, field.name).toContain(field.name);
    expect(names).toContain(HONEYPOT_FIELD);
    expect(form.querySelector<HTMLInputElement>('input[type="hidden"][name="sourcePage"]')?.value).toBe(page.href);
    for (const field of ENQUIRY_FIELDS.filter((f) => f.required)) {
      expect(form.querySelector(`[name="${field.name}"]`)?.hasAttribute("required"), field.name).toBe(true);
    }
  });
});

describe("icons", () => {
  /** Every `icon` value anywhere in the fixtures. */
  function icons(value: unknown, out = new Set<string>()): Set<string> {
    if (Array.isArray(value)) for (const v of value) icons(v, out);
    else if (value && typeof value === "object") {
      for (const [key, v] of Object.entries(value)) {
        if (key === "icon" && typeof v === "string") out.add(v);
        else icons(v, out);
      }
    }
    return out;
  }

  it("every fixture icon key has a drawing", () => {
    const keys = new Set<string>();
    for (const dir of readdirSync(FIXTURES).filter((d) => !d.startsWith("."))) {
      for (const file of readdirSync(path.join(FIXTURES, dir)).filter((f) => f.endsWith(".json"))) {
        icons(read(dir, file), keys);
      }
    }
    expect(keys.size).toBeGreaterThan(0);
    expect([...keys].filter((key) => !(key in ICON_NODES))).toEqual([]);
  });
});
