import { NextResponse, type NextRequest } from "next/server";
import { isInternal, MAINTENANCE_PATH, maintenanceResponse } from "@/lib/proxy/maintenance";
import { isPreview, PREVIEW_COOKIE, previewModeId } from "@/lib/proxy/preview";
import { matchRedirect } from "@/lib/proxy/redirects";
import { proxyState } from "@/lib/proxy/state";

/** A path no route serves: rewriting to it gets Next's own 404 (the prerendered /_not-found answers 200). */
const NOT_A_PAGE = "/_gigastack-technology/not-a-page";

/**
 * Before routing (docs/prd.md W2, step 5):
 * - Maintenance mode (FR-W10): every page answers 503 with the maintenance page (lib/proxy/maintenance),
 *   except for CMS users previewing in draft mode (lib/proxy/preview). /maintenance is otherwise a 404.
 * - Redirects from GET /redirects (FR-W11), 301 or 302.
 * /api (the CMS revalidate webhook), Next's assets and the site's images never come here (see config).
 */
export async function proxy(request: NextRequest) {
  const { pathname, search } = request.nextUrl;
  if (pathname === MAINTENANCE_PATH && isInternal(request)) return NextResponse.next();

  const { maintenance, redirects } = await proxyState();

  if (maintenance.enabled && !isPreview(request.cookies.get(PREVIEW_COOKIE)?.value, previewModeId())) {
    return maintenanceResponse(request, maintenance.message);
  }
  if (pathname === MAINTENANCE_PATH) return NextResponse.rewrite(new URL(NOT_A_PAGE, request.url));

  const match = matchRedirect(redirects, pathname, search);
  if (match) return NextResponse.redirect(new URL(match.to, request.url), match.status);

  return NextResponse.next();
}

export const config = {
  // Everything but the revalidate webhook, Next's assets, the site's images (public/images) and the
  // icons at the root of public/. Other dotted paths (/about.html, /insights/next-16.5, /brochure.pdf)
  // come here, so old URLs can be redirected and nothing escapes maintenance mode.
  matcher: ["/((?!api/|_next/|images/|favicon\\.ico$|[^/]+\\.(?:svg|png|jpe?g|webp|avif|gif|ico|webmanifest)$).*)"],
};
