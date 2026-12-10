import { cookies, draftMode } from "next/headers";
import { PREVIEW_ITEM_COOKIE } from "@/lib/api/preview";

/** GET /api/draft/disable (contract: website.yaml disableDraft): back to the published site. */
export async function GET() {
  (await draftMode()).disable();
  (await cookies()).delete(PREVIEW_ITEM_COOKIE);
  return new Response(null, { status: 307, headers: { location: "/" } });
}
