// @vitest-environment jsdom
import type { CaseStudy, CaseStudyList } from "@gigastack/api-client";
import listFixture from "@gigastack/contracts/fixtures/listCaseStudies/default.json";
import accountingFixture from "@gigastack/contracts/fixtures/getCaseStudy/accounting-firm.json";
import type { ReactElement } from "react";
import { renderToStaticMarkup } from "react-dom/server";
import { describe, expect, it } from "vitest";
import { CaseStudiesHubPage, CaseStudyArticle } from "./case-studies";

// FR-W05, FR-W06: the case-study list with its designed empty state, and the case-study page.

const list = listFixture as unknown as CaseStudyList;
const accounting = accountingFixture as unknown as CaseStudy;
const render = (el: ReactElement) => {
  const template = document.createElement("template");
  template.innerHTML = renderToStaticMarkup(el);
  return template.content;
};

describe("CaseStudiesHubPage", () => {
  it("lists every case study as a row with its sample tag", () => {
    const out = render(<CaseStudiesHubPage list={list} />);
    const rows = out.querySelectorAll("#case-list article");
    expect(rows).toHaveLength(3);
    for (const row of rows) expect(row.textContent).toContain("Sample case study");
    expect(out.querySelector("#case-empty")).toBeNull();
    expect(out.querySelector("h1")?.textContent).toBe(list.hub.headline);
  });

  it("shows the designed empty state, and no list, when nothing is published", () => {
    const out = render(<CaseStudiesHubPage list={{ ...list, items: [] }} />);
    expect(out.querySelector("#case-list")).toBeNull();
    const empty = out.querySelector("#case-empty");
    expect(empty?.querySelector("h2")?.textContent).toBe("Case studies are on their way");
    expect([...(empty?.querySelectorAll("a") ?? [])].map((a) => a.getAttribute("href"))).toEqual(["/services", "/contact"]);
  });
});

describe("CaseStudyArticle", () => {
  it("shows the sample tag, the joined services meta and the next case study", () => {
    const out = render(<CaseStudyArticle study={accounting} />);
    expect(out.textContent).toContain(accounting.sampleLabel!);
    const metas = [...out.querySelectorAll("[data-meta]")].map((m) => m.textContent);
    expect(metas).toContain(`${accounting.labels.services}${accounting.services.map((s) => s.name).join(" + ")}`);
    expect(out.textContent).toContain(accounting.next!.title);
    expect(out.querySelector("h1")?.textContent).toBe(accounting.title);
  });

  it("shows every result and links each service used", () => {
    const out = render(<CaseStudyArticle study={accounting} />);
    for (const r of accounting.results) expect(out.textContent).toContain(r.value);
    const chips = [...out.querySelectorAll("[data-services-used] a")].map((a) => a.getAttribute("href"));
    expect(chips).toEqual(accounting.services.map((s) => s.href));
  });

  it("drops the sample tag, timeline and next card when they are not set", () => {
    const out = render(
      <CaseStudyArticle study={{ ...accounting, sample: false, sampleLabel: null, timeline: null, next: null }} />,
    );
    expect(out.textContent).not.toContain(accounting.sampleLabel!);
    expect(out.textContent).not.toContain(accounting.labels.timeline);
    expect(out.textContent).not.toContain(accounting.labels.nextCaseStudy);
  });
});
