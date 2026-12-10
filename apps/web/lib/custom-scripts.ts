/**
 * Custom head and body scripts from Settings.integrations.scripts (FR-W08, FR-W12; W5 decision 3).
 * The CMS stores them as HTML. A <script data-consent="analytics"> or "marketing" waits until the
 * visitor grants that category (an unknown value counts as marketing, the stricter one); everything
 * else loads on every page. The gate follows lib/consent.ts: it is off when Settings turns it off or the
 * cookie notice is off, since then no one could ever grant consent.
 *
 * The root layout renders one installer in <head> and one at the end of <body>. Each parses its HTML
 * with createContextualFragment, so the scripts in it run when inserted (innerHTML would not run them).
 */
import { CONSENT_COOKIE, CONSENT_EVENT } from "./consent";

export type ScriptGate = { consentGate: boolean; noticeEnabled: boolean };

/** Runs in the browser, serialised by scriptsInstaller: it must not use anything from outside. */
function installScripts(html: string, place: "head" | "body", gated: boolean, cookieName: string, eventName: string) {
  const anchor = document.currentScript;
  const target = place === "head" ? document.head : document.body;
  let nodes: Node[];
  try {
    nodes = Array.from(document.createRange().createContextualFragment(html).childNodes);
  } catch {
    return;
  }
  const insert = (node: Node, here: boolean) => {
    if (here && anchor && anchor.parentNode) anchor.parentNode.insertBefore(node, anchor);
    else target.appendChild(node);
  };
  const granted = (category: string) => {
    for (const part of document.cookie.split(";")) {
      const [name, ...rest] = part.trim().split("=");
      if (name !== cookieName) continue;
      const m = /^analytics:([01])\|marketing:([01])$/.exec(decodeURIComponent(rest.join("=")));
      return !!m && (category === "analytics" ? m[1] === "1" : m[2] === "1");
    }
    return false;
  };

  const held: { node: Node; category: string }[] = [];
  for (const node of nodes) {
    const marked = node instanceof Element && node.tagName === "SCRIPT" && node.hasAttribute("data-consent");
    if (!marked || !gated) {
      insert(node, true);
      continue;
    }
    const category = (node as Element).getAttribute("data-consent") === "analytics" ? "analytics" : "marketing";
    if (granted(category)) insert(node, true);
    else held.push({ node, category });
  }
  if (held.length === 0) return;

  const release = () => {
    const ready = held.filter((item) => granted(item.category));
    for (const item of ready) {
      held.splice(held.indexOf(item), 1);
      insert(item.node, false);
    }
    if (held.length === 0) document.removeEventListener(eventName, release);
  };
  document.addEventListener(eventName, release);
}

/** The inline script that installs one place's custom scripts, or null when there are none. */
export function scriptsInstaller(html: string | null, place: "head" | "body", gate: ScriptGate): string | null {
  if (!html || !html.trim()) return null;
  const gated = gate.consentGate && gate.noticeEnabled;
  const args = [html, place, gated, CONSENT_COOKIE, CONSENT_EVENT].map((v) => JSON.stringify(v).replace(/</g, "\\u003c")).join(",");
  return `(${installScripts.toString()})(${args});`;
}
