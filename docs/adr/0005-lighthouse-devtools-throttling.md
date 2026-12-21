# ADR-0005: Lighthouse budgets measured with DevTools throttling

- Status: Accepted
- Date: 2026-12-16
- Requirement IDs: NFR-01, NFR-09

## Context

NFR-01 sets the budgets for the website on mobile: LCP under 2.5 s, CLS under 0.05 and a Lighthouse
Performance score of 90 or more. Lighthouse CI checks them on every PR against four pages (`/`, a pillar,
a sub-service and `/contact`), taking the median of three runs (`apps/web/lighthouserc.cjs`).

Lighthouse's default `simulate` throttling loads the page at full speed and then estimates the throttled
timings with its Lantern model. When the LCP element is an image, Lantern counts every request made
before the image painted, except low-priority images, including all script. When the LCP is text, it
counts only render-blocking requests.

On a phone the homepage's LCP element is the hero image. Every Next.js page loads React DOM and the
router (about 117 KB gzipped), and these are requested before that first paint. So the simulated
homepage LCP was 3.2–3.7 s in CI. In a real browser the image painted at about 0.46 s, and with real Slow
4G and a 4× slower CPU it painted at about 2.1–2.4 s. The other three budget pages have a text LCP and
scored about 1.06 s. `main` and every PR since #7 failed this one assertion.

## Decision

Run the budgets with `throttlingMethod: "devtools"`. This uses Lighthouse's own mobile profile for real
instead of simulating it: Slow 4G (562.5 ms request latency, about 1.47 Mbps down) and a 4× CPU
slowdown, on the Moto G Power screen (412 × 823 at 1.75×). The budgets and pages are unchanged.

Code that nothing needs before first paint stays out of the first load. The enquiry form's validator,
which is the contract's generated Zod, now loads when the visitor first focuses or points at the form.

## Alternatives considered

- **Keep `simulate` and cut script until the homepage passes.** React DOM and the router can't be
  removed, so the homepage can't get under 2.5 s this way without a redesign. The approved design puts
  the hero image on a phone's first screen, so that is ruled out.
- **Lower or drop the LCP budget for `/`.** That would weaken NFR-01 itself.

## Consequences

- Results depend on the runner's CPU. DevTools applies its 4× slowdown on top of the host, so a slower
  runner measures a slower page. Lighthouse reports a `benchmarkIndex` for each run. On a developer
  machine it ranged from 2,200 to 3,400, and the median of three absorbs most of that spread. If CI
  turns out to be flaky, set `throttling.cpuSlowdownMultiplier` for the CI runners' benchmark.
- Total Blocking Time now reflects the real main-thread work. That makes the Performance score the
  limit to watch on `/contact`, where the enquiry form hydrates.
- The Lighthouse reports are uploaded as a CI artifact (`include-hidden-files`), so a failing run can
  be inspected.
