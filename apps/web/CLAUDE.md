# apps/web (Next.js 16.5)

- App Router, React 19, TypeScript strict, Turbopack, output standalone.
- Data: only through lib/api (wrapping @gigastack/api-client). Server Components fetch with cache tags
  from docs/prd.md; never call the API from the browser. Responses are parsed with the generated Zod.
- Until FR-A endpoints are live, CMS_API_URL points to the Prism mock. Set CMS_API_MOCK=1 with it: reads of
  paths with parameters then send `Prefer: example=<slug>` so Prism answers with that slug's fixture.
- Styling: Tailwind v4 over CSS variables. Defaults from packages/tokens, overridden at runtime by
  /settings tokens injected in the root layout. Never hard-code colours, sizes, radii or shadows.
- Fonts via next/font (Sora, Manrope by default; settings may switch fonts from the allowed list).
- Theme: next-themes, attribute data-theme, storageKey gigastack-technology-theme. Exception (approved):
  when Settings.brand.darkMode is device, the provider reads gigastack-technology-theme-device, a key
  nothing writes, so a choice stored while the toggle was offered cannot stick (lib/theme/dark-mode.ts).
- Interactive primitives: radix-ui only. Icons: lucide-react.
- "use client" only for theme toggle, menus, drawer, cookie banner, filters, form, the article
  layout's "On this page" rail (components/sections/page-toc.tsx, approved in W3), and the thank-you
  name and reference (components/sections/thank-you-details.tsx, W4).
- Enquiries (W4): CMS_API_ENQUIRY_TOKEN (server-only, POST /enquiries), NEXT_PUBLIC_TURNSTILE_SITE_KEY
  (widget; unset shows no widget), TURNSTILE_SECRET_KEY (server-only), TURNSTILE_VERIFY_URL (optional,
  defaults to Cloudflare siteverify; e2e points it at the stub).
- Keep every aria attribute, label, skip link and focus style from reference/website.
- Tests: Vitest units, Playwright e2e + visual diff (<1%) at 1440/768/390, light and dark, axe clean.
- SEO, preview and performance (W5): SITE_URL (canonical origin, default https://gigastacktechnology.in),
  SITE_ENV (production allows indexing and sends HSTS; anything else is noindex), REVALIDATE_SECRET
  (server-only, x-revalidate-secret on POST /api/revalidate). The CMS previews through GET /api/draft with
  its signed URL; draft mode reaches only the previewed item (gs_preview cookie). Read cookies() or
  headers() only behind draftMode().isEnabled, so pages stay prerendered.
- app/(site)/layout.tsx exports instant = false: without it a revalidated settings, navigation or all tag
  makes every route with params bail out (NEXT_STATIC_GEN_BAILOUT) and render empty. Keep it.
- Custom scripts from Settings.integrations.scripts run as written; a script marked data-consent="analytics"
  or "marketing" waits for that consent. The CSP is built per request in proxy.ts from those origins.
- Budgets (NFR-01, NFR-09): pnpm lighthouse checks /, a pillar, a sub-service and /contact (mobile, DevTools
  throttling, median of 3; ADR-0005); pnpm analyze opens the bundle analyzer. Keep code that is not needed
  for first paint out of the first load (next/dynamic or import() on intent), as the GA4/GTM loaders, the
  mobile drawer and the enquiry form's Zod validator are.
