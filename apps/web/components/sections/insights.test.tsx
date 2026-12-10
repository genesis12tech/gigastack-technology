// @vitest-environment jsdom
import type { Insight, InsightList } from "@gigastack/api-client";
import listFixture from "@gigastack/contracts/fixtures/listInsights/default.json";
import articleFixture from "@gigastack/contracts/fixtures/getInsight/enquiry-form-fixes.json";
import { cleanup, fireEvent, render as rtl, screen } from "@testing-library/react";
import type { ReactElement } from "react";
import { renderToStaticMarkup } from "react-dom/server";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { TOPIC_LABELS } from "@/lib/insight-topics";
import { InsightFilter } from "./insight-filter";
import { InsightArticle, InsightsHubPage } from "./insights";

// FR-W05, FR-W06: the insights list with its URL-held topic filter and empty state, and the article.

let search = "";
vi.mock("next/navigation", () => ({
  useSearchParams: () => new URLSearchParams(search),
  usePathname: () => "/insights",
}));

const list = listFixture as unknown as InsightList;
const article = articleFixture as unknown as Insight;
const render = (el: ReactElement) => {
  const template = document.createElement("template");
  template.innerHTML = renderToStaticMarkup(el);
  return template.content;
};
const filter = (items = list.items, topics = list.topics) => (
  <InsightFilter
    items={items}
    topics={topics}
    labels={TOPIC_LABELS}
    filterLabel={list.hub.filterLabel}
    allTopicsLabel={list.hub.allTopicsLabel}
  />
);
const visibleCards = () => [...document.querySelectorAll("#insight-list article")].filter((a) => !(a as HTMLElement).hidden);

beforeEach(() => {
  search = "";
  vi.spyOn(window.history, "replaceState");
});
afterEach(() => {
  cleanup();
  vi.restoreAllMocks();
});

describe("InsightFilter", () => {
  it("shows only the topic named in ?topic=, marks its chip and announces the count", () => {
    search = "topic=marketing";
    rtl(filter());
    expect(visibleCards()).toHaveLength(list.items.filter((i) => i.topic === "marketing").length);
    expect(screen.getByRole("link", { name: "Marketing" }).getAttribute("aria-current")).toBe("true");
    expect(document.getElementById("filter-status")?.textContent).toBe("1 article in Marketing");
  });

  it("shows every article for an unknown ?topic=", () => {
    search = "topic=nope";
    rtl(filter());
    expect(visibleCards()).toHaveLength(3);
    expect(screen.getByRole("link", { name: "All" }).getAttribute("aria-current")).toBe("true");
  });

  it("filters on a chip click without navigating, and writes the topic to the URL", () => {
    rtl(filter());
    fireEvent.click(screen.getByRole("link", { name: "Development" }));
    expect(visibleCards()).toHaveLength(1);
    expect(window.history.replaceState).toHaveBeenLastCalledWith(null, "", "?topic=development");
    fireEvent.click(screen.getByRole("link", { name: "All" }));
    expect(visibleCards()).toHaveLength(3);
    expect(window.history.replaceState).toHaveBeenLastCalledWith(null, "", "/insights");
  });

  it("offers Show all insights when a topic has no article, which resets and focuses the first chip", () => {
    search = "topic=development";
    rtl(filter(list.items.filter((i) => i.topic !== "development")));
    expect(visibleCards()).toHaveLength(0);
    fireEvent.click(screen.getByRole("link", { name: "Show all insights" }));
    expect(visibleCards()).toHaveLength(2);
    expect(document.activeElement).toBe(screen.getByRole("link", { name: "All" }));
  });

  it("labels the chip group", () => {
    rtl(filter());
    expect(screen.getByRole("group", { name: list.hub.filterLabel })).toBeTruthy();
  });
});

describe("InsightsHubPage", () => {
  it("renders every card with the chips when articles are published", () => {
    const out = render(<InsightsHubPage list={list} labels={TOPIC_LABELS} />);
    expect(out.querySelectorAll("#insight-list article")).toHaveLength(3);
    expect(out.querySelector("[role=group]")).not.toBeNull();
    expect(out.querySelector("#insight-empty")).toBeNull();
  });

  it("shows the designed empty state and no chips when nothing is published", () => {
    const out = render(<InsightsHubPage list={{ ...list, items: [], topics: [] }} labels={TOPIC_LABELS} />);
    expect(out.querySelector("#insight-empty h2")?.textContent).toBe("No articles yet");
    expect(out.querySelector("#insight-empty a")?.getAttribute("href")).toBe("/services");
    expect(out.querySelector("[role=group]")).toBeNull();
    expect(out.querySelector("#insight-list")).toBeNull();
  });
});

describe("InsightArticle", () => {
  it("renders the topic eyebrow, meta line, the body and an On this page link per section", () => {
    const out = render(<InsightArticle insight={article} labels={TOPIC_LABELS} />);
    expect(out.querySelector("h1")?.textContent).toBe(article.title);
    expect(out.textContent).toContain("Web design");
    expect(out.textContent).toContain(`14 Oct 2026 · ${article.readTimeMinutes} min read · ${article.author}`);
    expect(out.querySelectorAll(`nav[aria-label="${article.labels.onThisPage}"] a`)).toHaveLength(5);
    expect(out.textContent).toContain(article.relatedService!.name);
  });

  it("drops the author and the related service when they are not set", () => {
    const out = render(<InsightArticle insight={{ ...article, author: null, relatedService: null }} labels={TOPIC_LABELS} />);
    expect(out.textContent).toContain(`14 Oct 2026 · ${article.readTimeMinutes} min read`);
    expect(out.textContent).not.toContain(`min read · `);
    expect(out.textContent).not.toContain(article.labels.relatedService);
  });
});
