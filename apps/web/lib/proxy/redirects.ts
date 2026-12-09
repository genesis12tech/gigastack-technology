/**
 * CMS redirects (FR-W11): GET /redirects, applied in proxy.ts before routing, 301 or 302.
 */
import type { Redirect } from "@gigastack/api-client";

/** "/Blog/" and "/blog" match the same rule; "/" stays "/". */
export function normalizePath(path: string): string {
  const trimmed = path.length > 1 ? path.replace(/\/+$/, "") : path;
  return trimmed.toLowerCase();
}

/** The visitor's query on the target, before any #fragment; a target with its own query keeps it. */
function withSearch(to: string, search: string): string {
  const hash = to.indexOf("#");
  const [base, fragment] = hash < 0 ? [to, ""] : [to.slice(0, hash), to.slice(hash)];
  return search && !base.includes("?") ? `${base}${search}${fragment}` : to;
}

export type RedirectMatch = { to: string; status: 301 | 302 };

/**
 * The rule for pathname, if any. Paths compare without a trailing slash and case-insensitively; a rule
 * that points at itself is ignored. The visitor's query string is kept unless the target has its own.
 */
export function matchRedirect(rules: readonly Redirect[], pathname: string, search: string): RedirectMatch | null {
  const path = normalizePath(pathname);
  for (const rule of rules) {
    if (normalizePath(rule.from) !== path) continue;
    if (normalizePath(rule.to.split(/[?#]/)[0]!) === path) continue;
    return { to: withSearch(rule.to, search), status: rule.type };
  }
  return null;
}
