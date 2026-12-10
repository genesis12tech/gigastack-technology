// @vitest-environment jsdom
import type { ContentBlock, Insight } from "@gigastack/api-client";
import fixture from "@gigastack/contracts/fixtures/getInsight/enquiry-form-fixes.json";
import type { ReactElement } from "react";
import { renderToStaticMarkup } from "react-dom/server";
import { describe, expect, it } from "vitest";
import { BlockRenderer, headingId, tocFromBlocks } from "./block-renderer";

// FR-W06: one renderer for the ContentBlock[] bodies of insights and case studies.

const insight = fixture as unknown as Insight;
const render = (el: ReactElement) => {
  const template = document.createElement("template");
  template.innerHTML = renderToStaticMarkup(el);
  return template.content;
};
const media = { url: "/images/x.webp", width: 800, height: 450, alt: "A phone with a short form", srcset: [] };

describe("BlockRenderer", () => {
  it("renders the article's level-2 headings in order with art-<n> ids", () => {
    const out = render(<BlockRenderer blocks={insight.blocks} />);
    const expected = insight.blocks.flatMap((b) => (b.type === "heading" && b.level === 2 ? [b.text] : []));
    const h2 = [...out.querySelectorAll("h2")];
    expect(h2.map((h) => h.textContent)).toEqual(expected);
    expect(h2.map((h) => h.id)).toEqual(["art-1", "art-2", "art-3", "art-4", "art-5"]);
  });

  it("renders every paragraph and the pull quote", () => {
    const out = render(<BlockRenderer blocks={insight.blocks} />);
    expect(out.querySelectorAll("p")).toHaveLength(insight.blocks.filter((b) => b.type === "paragraph").length);
    expect(out.querySelector("blockquote")?.textContent).toContain("Save first, confirm second.");
  });

  it("renders a quote without a cite when it has no attribution, and with one when it has", () => {
    expect(render(<BlockRenderer blocks={[{ type: "quote", text: "Q", attribution: null }]} />).querySelector("cite")).toBeNull();
    const cited = render(<BlockRenderer blocks={[{ type: "quote", text: "Q", attribution: "A. Client" }]} />);
    expect(cited.querySelector("cite")?.textContent).toBe("A. Client");
  });

  it("renders an image block with its alt text and caption", () => {
    const out = render(<BlockRenderer blocks={[{ type: "image", media, caption: "The form" }]} />);
    expect(out.querySelector("img")?.getAttribute("alt")).toBe("A phone with a short form");
    expect(out.querySelector("figcaption")?.textContent).toBe("The form");
  });

  it("renders a stat block's value and label", () => {
    const out = render(<BlockRenderer blocks={[{ type: "stat", value: "2.1×", label: "more enquiries" }]} />);
    expect(out.textContent).toContain("2.1×");
    expect(out.textContent).toContain("more enquiries");
  });

  it("renders a level-3 heading as h3 without taking a toc number", () => {
    const blocks: ContentBlock[] = [
      { type: "heading", level: 3, text: "Aside" },
      { type: "heading", level: 2, text: "First" },
    ];
    const out = render(<BlockRenderer blocks={blocks} />);
    expect(out.querySelector("h3")?.textContent).toBe("Aside");
    expect(out.querySelector("h2")?.id).toBe("art-1");
  });

  it("renders nothing for an empty body", () => {
    expect(renderToStaticMarkup(<BlockRenderer blocks={[]} />)).toBe("");
  });
});

describe("tocFromBlocks", () => {
  it("lists the level-2 headings with their ids", () => {
    const toc = tocFromBlocks(insight.blocks);
    expect(toc).toHaveLength(5);
    expect(toc[0]).toEqual({ id: "art-1", label: "1. Ask only what you need" });
    expect(toc.map((t) => t.id)).toEqual([1, 2, 3, 4, 5].map(headingId));
  });
});
