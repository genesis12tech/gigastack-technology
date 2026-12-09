/**
 * Cache tags per read, as docs/prd.md and the contract's x-cache-tags define them. The CMS revalidates
 * these tags on publish (FR-A05, FR-W13); every read also carries `all`, which "Clear cache" sends.
 * tags.test.ts checks this table against packages/contracts.
 */
export const ALL = "all";

export const tagsFor = {
  getSettings: () => ["settings", ALL],
  getNavigation: () => ["navigation", ALL],
  getPage: (key: string) => [`page:${key}`, ALL],
  getLegalPage: (slug: string) => [`legal:${slug}`, ALL],
  listServices: () => ["services", ALL],
  getService: (pillar: string) => [`service:${pillar}`, ALL],
  getSubService: (slug: string) => [`sub-service:${slug}`, ALL],
  listCaseStudies: () => ["case-studies", ALL],
  getCaseStudy: (slug: string) => [`case-study:${slug}`, ALL],
  listInsights: () => ["insights", ALL],
  getInsight: (slug: string) => [`insight:${slug}`, ALL],
  listRedirects: () => ["redirects", ALL],
  getSitemap: () => ["sitemap", ALL],
} as const;
