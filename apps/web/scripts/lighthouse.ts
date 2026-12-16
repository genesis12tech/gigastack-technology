/**
 * W5 gate (NFR-01, NFR-09): Lighthouse on the four budget pages against a production build.
 * Starts the Prism mock (unless it is already up), builds with SITE_ENV=production, serves on :3100,
 * runs lhci collect, upload (filesystem) and assert with lighthouserc.cjs, prints a Markdown table and
 * exits non-zero when a budget fails. Set SKIP_BUILD=1 to reuse the last build.
 * Usage: pnpm lighthouse
 */
import { spawn, spawnSync, type ChildProcess } from "node:child_process";
import { appendFileSync, existsSync, readFileSync, rmSync } from "node:fs";
import path from "node:path";

const ROOT = path.join(import.meta.dirname, "..");
const MOCK = "http://localhost:4010";
const PORT = 3100;
const shell = process.platform === "win32";

const env: NodeJS.ProcessEnv = {
  ...process.env,
  CMS_API_URL: MOCK,
  CMS_API_READ_TOKEN: "mock",
  CMS_API_MOCK: "1",
  SITE_ENV: "production",
  SITE_URL: `http://localhost:${PORT}`,
};

const children: ChildProcess[] = [];
function start(cmd: string, args: string[], cwd = ROOT) {
  const child = spawn(cmd, args, { cwd, env, shell, stdio: "ignore" });
  children.push(child);
  return child;
}
function stopAll() {
  for (const c of children) {
    if (c.pid === undefined) continue;
    if (shell) spawnSync("taskkill", ["/PID", String(c.pid), "/T", "/F"], { stdio: "ignore" });
    else c.kill("SIGTERM");
  }
}
function run(cmd: string, args: string[]) {
  return spawnSync(cmd, args, { cwd: ROOT, env, shell, stdio: "inherit" }).status ?? 1;
}
async function up(url: string, timeoutMs: number) {
  const until = Date.now() + timeoutMs;
  while (Date.now() < until) {
    try {
      await fetch(url);
      return true;
    } catch {
      await new Promise((r) => setTimeout(r, 1000));
    }
  }
  return false;
}

async function main(): Promise<number> {
  if (!(await up(`${MOCK}/health`, 1000))) {
    start("pnpm", ["--dir", "../..", "contracts:mock"]);
    if (!(await up(`${MOCK}/health`, 120_000))) throw new Error("The Prism mock did not start");
  }
  if (process.env.SKIP_BUILD !== "1") {
    // A build reuses CMS answers from the fetch cache: drop them so the pages show the current fixtures.
    rmSync(path.join(ROOT, ".next", "cache", "fetch-cache"), { recursive: true, force: true });
    if (run("pnpm", ["exec", "next", "build"]) !== 0) throw new Error("next build failed");
  }
  start("pnpm", ["exec", "next", "start", "--port", String(PORT)]);
  if (!(await up(`http://localhost:${PORT}/favicon.ico`, 60_000))) throw new Error("next start did not start");

  rmSync(path.join(ROOT, ".lighthouseci"), { recursive: true, force: true });
  if (run("pnpm", ["exec", "lhci", "collect"]) !== 0) throw new Error("lhci collect failed");
  run("pnpm", ["exec", "lhci", "upload"]);
  const assertStatus = run("pnpm", ["exec", "lhci", "assert"]);
  const summary = table();
  console.log("\n" + summary);
  // In GitHub Actions the table also goes on the job summary.
  if (process.env.GITHUB_STEP_SUMMARY) appendFileSync(process.env.GITHUB_STEP_SUMMARY, `## Lighthouse\n\n${summary}\n`);
  return assertStatus;
}

type Entry = { url: string; isRepresentativeRun: boolean; jsonPath: string; summary: { performance: number; accessibility: number; seo: number } };

/** One row per page from the representative (median) run lhci uploaded. */
function table(): string {
  const manifestPath = path.join(ROOT, ".lighthouseci", "report", "manifest.json");
  if (!existsSync(manifestPath)) return "(no Lighthouse report)";
  const entries = (JSON.parse(readFileSync(manifestPath, "utf8")) as Entry[]).filter((e) => e.isRepresentativeRun);
  const rows = entries.map((e) => {
    const lhr = JSON.parse(readFileSync(e.jsonPath, "utf8")) as { audits: Record<string, { numericValue?: number }> };
    const lcp = lhr.audits["largest-contentful-paint"]?.numericValue ?? NaN;
    const cls = lhr.audits["cumulative-layout-shift"]?.numericValue ?? NaN;
    const perf = Math.round(e.summary.performance * 100);
    const a11y = Math.round(e.summary.accessibility * 100);
    const seo = Math.round(e.summary.seo * 100);
    const pass = perf >= 90 && a11y === 100 && seo === 100 && lcp < 2500 && cls < 0.05;
    return `| ${new URL(e.url).pathname} | ${perf} | ${a11y} | ${seo} | ${(lcp / 1000).toFixed(2)} s | ${cls.toFixed(3)} | ${pass ? "pass" : "FAIL"} |`;
  });
  return [
    "| Page | Performance | Accessibility | SEO | LCP | CLS | Budget |",
    "|---|---|---|---|---|---|---|",
    ...rows,
    "",
    "Budgets: Performance ≥ 90, Accessibility 100, SEO 100, LCP < 2.5 s, CLS < 0.05 (mobile, Slow 4G + 4x CPU applied by DevTools, median of 3).",
  ].join("\n");
}

main()
  .then((code) => {
    stopAll();
    process.exit(code);
  })
  .catch((error: unknown) => {
    console.error(error instanceof Error ? error.message : error);
    stopAll();
    process.exit(1);
  });
