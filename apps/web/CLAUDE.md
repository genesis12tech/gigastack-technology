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
- "use client" only for theme toggle, menus, drawer, cookie banner, filters, form, and the article
  layout's "On this page" rail (components/sections/page-toc.tsx, approved in W3).
- Keep every aria attribute, label, skip link and focus style from reference/website.
- Tests: Vitest units, Playwright e2e + visual diff (<1%) at 1440/768/390, light and dark, axe clean.