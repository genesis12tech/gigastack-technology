import settings from "@gigastack/contracts/fixtures/getSettings/default.json";
import webDesign from "@gigastack/contracts/fixtures/getService/web-design.json";
import landing from "@gigastack/contracts/fixtures/getSubService/landing-page-design.json";
import formFixes from "@gigastack/contracts/fixtures/getInsight/enquiry-form-fixes.json";
import { renderToStaticMarkup } from "react-dom/server";
import { describe, expect, it } from "vitest";
import { JsonLd } from "@/components/seo/json-ld";
import { articleNode, breadcrumbNode, businessNode, faqNode, serviceNode, subServiceFaqs } from "./json-ld";

// JSON-LD (FR-W12, NFR-09): every value from Settings and the page's own content.

const site = new URL("https://gigastacktechnology.in");
const ORG = "https://gigastacktechnology.in/#organization";

describe("businessNode", () => {
  it("describes the business as Settings.seo.business says, with contact details and profiles", () => {
    expect(businessNode(settings as never, site)).toEqual({
      "@context": "https://schema.org",
      "@type": "ProfessionalService",
      "@id": ORG,
      name: "Gigastack Technology",
      legalName: settings.seo.business.legalName,
      url: "https://gigastacktechnology.in/",
      logo: `https://gigastacktechnology.in${settings.brand.logos.main!.url}`,
      email: "hello@gigastacktechnology.in",
      telephone: "+91 98300 00000",
      address: "Salt Lake Sector V, Kolkata, West Bengal 700091",
      sameAs: ["https://www.linkedin.com/company/gigastacktechnology", "https://www.instagram.com/gigastacktechnology"],
    });
  });

  it("follows the business type and leaves out what is not set", () => {
    const local = {
      ...settings,
      seo: { ...settings.seo, business: { ...settings.seo.business, type: "LocalBusiness" } },
      contact: { ...settings.contact, company: { ...settings.contact.company, address: null } },
    };
    const node = businessNode(local as never, site) as unknown as Record<string, unknown>;
    expect(node["@type"]).toBe("LocalBusiness");
    expect(node).not.toHaveProperty("address");
  });
});

describe("serviceNode", () => {
  it("names the pillar and points to the business as provider", () => {
    expect(serviceNode(webDesign as never, site)).toEqual({
      "@context": "https://schema.org",
      "@type": "Service",
      name: "Web Design",
      description: webDesign.seo.metaDescription ?? webDesign.lead,
      url: "https://gigastacktechnology.in/services/web-design",
      provider: { "@id": ORG },
    });
  });

  it("describes a sub-service from its hero lead when it has no meta description", () => {
    const node = serviceNode({ ...landing, seo: { ...landing.seo, metaDescription: null } } as never, site);
    expect(node).toMatchObject({ name: landing.name, description: landing.hero.lead, url: `https://gigastacktechnology.in${landing.href}` });
  });
});

describe("articleNode", () => {
  it("has the headline, date, author, publisher and image", () => {
    expect(articleNode(formFixes as never, site)).toEqual({
      "@context": "https://schema.org",
      "@type": "Article",
      headline: formFixes.title,
      datePublished: formFixes.publishedOn,
      author: { "@type": "Organization", name: formFixes.author },
      publisher: { "@id": ORG },
      url: `https://gigastacktechnology.in${formFixes.href}`,
      image: `https://gigastacktechnology.in${formFixes.featuredImage.url}`,
    });
  });
});

describe("breadcrumbNode", () => {
  it("lists the trail and the current page with absolute URLs", () => {
    expect(breadcrumbNode(webDesign.breadcrumb, { name: "Web Design", path: "/services/web-design" }, site)).toEqual({
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      itemListElement: [
        { "@type": "ListItem", position: 1, name: "Home", item: "https://gigastacktechnology.in/" },
        { "@type": "ListItem", position: 2, name: "Services", item: "https://gigastacktechnology.in/services" },
        { "@type": "ListItem", position: 3, name: "Web Design", item: "https://gigastacktechnology.in/services/web-design" },
      ],
    });
  });
});

describe("faqNode", () => {
  it("is a FAQPage of the questions, or null for none", () => {
    const node = faqNode(webDesign.faqs);
    expect(node?.["@type"]).toBe("FAQPage");
    expect(node?.mainEntity).toHaveLength(webDesign.faqs.length);
    expect((node?.mainEntity as unknown[])[0]).toEqual({
      "@type": "Question",
      name: webDesign.faqs[0]!.question,
      acceptedAnswer: { "@type": "Answer", text: webDesign.faqs[0]!.answer },
    });
    expect(faqNode([])).toBeNull();
  });

  it("finds a sub-service's questions in its FAQ section", () => {
    const faq = landing.sections.find((s) => s.type === "faq") as { items: unknown[] };
    expect(subServiceFaqs(landing as never)).toEqual(faq.items);
    expect(subServiceFaqs({ ...landing, sections: [] } as never)).toEqual([]);
  });
});

describe("<JsonLd>", () => {
  it("escapes markup so content cannot close the script", () => {
    const html = renderToStaticMarkup(<JsonLd data={{ "@context": "https://schema.org", "@type": "Thing", name: "</script><!-- x" } as never} />);
    expect(html.startsWith('<script type="application/ld+json">')).toBe(true);
    expect(html.slice(1).toLowerCase()).not.toContain("</script><");
    expect(html).not.toContain("<!--");
    const json = html.replace(/^<script[^>]*>/, "").replace(/<\/script>$/, "");
    expect(JSON.parse(json).name).toBe("</script><!-- x");
  });
});
