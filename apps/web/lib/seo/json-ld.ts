/**
 * JSON-LD (FR-W12, NFR-09), typed with schema-dts. The business node is on every page; the others
 * point to it by @id. Every value comes from Settings or the page's own content, made absolute
 * against the site URL (lib/site.ts).
 */
import type { FaqItem, Insight, Service, Settings, SubService } from "@gigastack/api-client";
import type {
  Article, BreadcrumbList, FAQPage, LocalBusiness, Organization, ProfessionalService, Service as ServiceLd, WithContext,
} from "schema-dts";

const CONTEXT = "https://schema.org" as const;

const abs = (path: string, site: URL) => new URL(path, site).href;
const orgId = (site: URL) => abs("/#organization", site);

export type BusinessNode = WithContext<Organization | ProfessionalService | LocalBusiness>;

export function businessNode(settings: Settings, site: URL): BusinessNode {
  const { brand, contact, seo } = settings;
  const sameAs = Object.values(contact.social).filter((url): url is string => !!url);
  return {
    "@context": CONTEXT,
    "@type": seo.business.type,
    "@id": orgId(site),
    name: brand.name,
    legalName: seo.business.legalName,
    url: abs("/", site),
    ...(brand.logos.main ? { logo: abs(brand.logos.main.url, site) } : {}),
    ...(contact.channels.email ? { email: contact.channels.email } : {}),
    ...(contact.channels.phone ? { telephone: contact.channels.phone } : {}),
    ...(contact.company.address ? { address: contact.company.address } : {}),
    ...(sameAs.length ? { sameAs } : {}),
  } as BusinessNode;
}

/** A pillar service or a sub-service. */
export function serviceNode(item: Service | SubService, site: URL): WithContext<ServiceLd> {
  const lead = "hero" in item ? item.hero.lead : item.lead;
  const description = item.seo.metaDescription ?? lead;
  return {
    "@context": CONTEXT,
    "@type": "Service",
    name: item.name,
    ...(description ? { description } : {}),
    url: abs(item.href, site),
    provider: { "@id": orgId(site) },
  };
}

export function articleNode(insight: Insight, site: URL): WithContext<Article> {
  return {
    "@context": CONTEXT,
    "@type": "Article",
    headline: insight.title,
    datePublished: insight.publishedOn,
    ...(insight.author ? { author: { "@type": "Organization", name: insight.author } } : {}),
    publisher: { "@id": orgId(site) },
    url: abs(insight.href, site),
    ...(insight.featuredImage ? { image: abs(insight.featuredImage.url, site) } : {}),
  };
}

type Crumb = { label: string; href: string };

/** The contract's breadcrumb (the ancestors) and the current page. */
export function breadcrumbNode(trail: Crumb[], current: { name: string; path: string }, site: URL): WithContext<BreadcrumbList> {
  const items = [...trail.map((c) => ({ name: c.label, path: c.href })), current];
  return {
    "@context": CONTEXT,
    "@type": "BreadcrumbList",
    itemListElement: items.map((c, i) => ({ "@type": "ListItem", position: i + 1, name: c.name, item: abs(c.path, site) })),
  };
}

export function faqNode(faqs: FaqItem[]): WithContext<FAQPage> | null {
  if (faqs.length === 0) return null;
  return {
    "@context": CONTEXT,
    "@type": "FAQPage",
    mainEntity: faqs.map((f) => ({ "@type": "Question", name: f.question, acceptedAnswer: { "@type": "Answer", text: f.answer } })),
  };
}

/** A sub-service's questions: the items of its FAQ section, if it has one. */
export function subServiceFaqs(page: SubService): FaqItem[] {
  for (const section of page.sections) if (section.type === "faq") return section.items;
  return [];
}
