import { NextResponse, type NextRequest } from "next/server";
import { isPreview, PREVIEW_COOKIE, previewModeId } from "@/lib/proxy/preview";
import { matchRedirect } from "@/lib/proxy/redirects";
import { proxyState } from "@/lib/proxy/state";

/** The page proxy.ts shows, with status 503, while maintenance mode is on. */
const MAINTENANCE_PATH = "/maintenance";

/**
 * Before routing (docs/prd.md W2, step 5):
 * - Maintenance mode (FR-W10): every page answers 503 with the configured message, except for CMS users
 *   previewing in draft mode (lib/proxy/preview.ts). /maintenance itself is only reachable this way.
 * - Redirects from GET /redirects (FR-W11), 301 or 302.
 * /api (the CMS revalidate webhook), Next's assets and files with an extension never come here.
 */
export async function proxy(request: NextRequest) {
  const { pathname, search } = request.nextUrl;
  const { maintenance, redirects } = await proxyState();

  if (maintenance && !isPreview(request.cookies.get(PREVIEW_COOKIE)?.value, previewModeId())) {
    return NextResponse.rewrite(new URL(MAINTENANCE_PATH, request.url), {
      status: 503,
      headers: { "Cache-Control": "no-store", "Retry-After": "3600" },
    });
  }
  if (pathname === MAINTENANCE_PATH) {
    // Not in maintenance: the page does not exist.
    return NextResponse.rewrite(new URL("/_not-found", request.url));
  }

  const match = matchRedirect(redirects, pathname, search);
  if (match) return NextResponse.redirect(new URL(match.to, request.url), match.status);

  return NextResponse.next();
}

export const config = {
  matcher: ["/((?!api/|_next/|images/|favicon\\.ico$|.*\\.[a-zA-Z0-9]+$).*)"],
};
