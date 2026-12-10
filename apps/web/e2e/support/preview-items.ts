/**
 * The drafts the e2e CMS stub serves on GET /preview/{type}/{id} (W5): each ULID names one fixture,
 * whose heading the stub prefixes with "DRAFT ". A link is valid when its signature is VALID_SIGNATURE
 * and `expires` is still ahead, as the CMS's signed URLs are.
 */
export const VALID_SIGNATURE = "e2e-valid";
export const DRAFT_PREFIX = "DRAFT ";

export const PREVIEW_ITEMS = {
  "01J9ZQ3X8K4M2N5P7R9T1V3W5Y": { type: "insight", fixture: "getInsight/enquiry-form-fixes.json", heading: "title" },
  "01J9ZQ3X8K4M2N5P7R9T1V3W5Z": { type: "page", fixture: "getPage/about.json", heading: "hero.headline" },
} as const;
