/**
 * The drafts the e2e CMS stub serves on GET /preview/{type}/{id} (W5): each ULID names one fixture,
 * whose heading the stub prefixes with "DRAFT ". A link is valid when its signature is VALID_SIGNATURE
 * and `expires` is still ahead, as the CMS's signed URLs are.
 */
export const VALID_SIGNATURE = "e2e-valid";
export const DRAFT_PREFIX = "DRAFT ";

export const PREVIEW_ITEMS = {
  "01j9zq3x8k4m2n5p7r9t1v3w5y": { type: "insight", fixture: "getInsight/enquiry-form-fixes.json", heading: "title" },
  "01j9zq3x8k4m2n5p7r9t1v3w5z": { type: "page", fixture: "getPage/about.json", heading: "hero.headline" },
} as const;
