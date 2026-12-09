/**
 * The CMS for the W4 e2e runs: forwards every request to the Prism mock (the contract fixtures) except
 *
 *   POST /enquiries            answers by body.company: "status-422" → 422 on email, "status-500" → 500,
 *                              "status-429" → the 429 fixture, anything else → 201 LD-0149; records the body.
 *                              A repeated Idempotency-Key gets the key's first answer, as the contract says
 *   POST /turnstile/siteverify success once per token starting "e2e-pass" (tokens are single-use, as at
 *                              Cloudflare; TURNSTILE_VERIFY_URL points here)
 *   GET  /__enquiries          the bodies recorded so far (specs look for their own message marker)
 *
 *   POST /__override           W5: { path: "/pages/about", field: "hero.headline", value } changes that field
 *                              of the forwarded answer for that path until DELETE /__override
 *   GET  /preview/{type}/{id}  W5 draft preview: the draft of an item in e2e/support/preview-items.ts when
 *                              signature is "e2e-valid" and expires is still ahead, else 403
 *
 * With --empty, GET /case-studies and GET /insights publish nothing (the designed empty states).
 *
 *   node e2e/support/cms-stub.ts <port> <mock url> [--empty]
 */
import { readFileSync } from "node:fs";
import { createServer, type IncomingMessage, type ServerResponse } from "node:http";
import path from "node:path";
import { DRAFT_PREFIX, PREVIEW_ITEMS, VALID_SIGNATURE } from "./preview-items.ts";

const args = process.argv.slice(2);
const empty = args.includes("--empty");
const [port = "4012", mock = "http://localhost:4010"] = args.filter((a) => !a.startsWith("--"));

const FIXTURES = path.join(import.meta.dirname, "..", "..", "..", "..", "packages", "contracts", "fixtures");
const fixture = (file: string): unknown => JSON.parse(readFileSync(path.join(FIXTURES, file), "utf8"));

const CHECK_AGAIN = "Some information needs another check.";
const recorded: unknown[] = [];
const spentTokens = new Set<string>();
const answers = new Map<string, { status: number; body: unknown; type: string }>();
const overrides = new Map<string, { field: string; value: unknown }[]>();

/** Sets a dotted field ("footer.copyright") in a parsed answer. */
function setField(target: Record<string, unknown>, field: string, value: unknown) {
  const parts = field.split(".");
  const last = parts.pop()!;
  let node = target;
  for (const part of parts) node = node[part] as Record<string, unknown>;
  node[last] = value;
}

async function readBody(req: IncomingMessage): Promise<Buffer> {
  const chunks: Buffer[] = [];
  for await (const chunk of req) chunks.push(chunk as Buffer);
  return Buffer.concat(chunks);
}

function send(res: ServerResponse, status: number, body: unknown, type = "application/json") {
  res.writeHead(status, { "content-type": type });
  res.end(JSON.stringify(body));
}

/** A draft for the CMS Preview button: the item's fixture with its heading marked "DRAFT ". */
function preview(url: URL, res: ServerResponse) {
  const [, , type, id] = url.pathname.split("/");
  const item = PREVIEW_ITEMS[id as keyof typeof PREVIEW_ITEMS];
  const expires = Number(url.searchParams.get("expires"));
  const valid = item && item.type === type && url.searchParams.get("signature") === VALID_SIGNATURE && expires > Date.now() / 1000;
  if (!valid) return send(res, 403, { type: "about:blank", title: "Invalid signature", status: 403, errors: {} }, "application/problem+json");
  const draft = fixture(item.fixture) as Record<string, unknown>;
  const [first, second] = item.heading.split(".") as [string, string | undefined];
  if (second) {
    const part = draft[first] as Record<string, unknown>;
    part[second] = DRAFT_PREFIX + String(part[second]);
  } else draft[first] = DRAFT_PREFIX + String(draft[first]);
  return send(res, 200, draft);
}

function enquiry(body: Buffer, res: ServerResponse, key: string | undefined) {
  const replay = key ? answers.get(key) : undefined;
  if (replay) return send(res, replay.status, replay.body, replay.type);
  const remember = (status: number, out: unknown, type = "application/json") => {
    if (key) answers.set(key, { status, body: out, type });
    send(res, status, out, type);
  };
  let parsed: { company?: unknown } = {};
  try {
    parsed = JSON.parse(body.toString("utf8"));
  } catch {}
  recorded.push(parsed);
  switch (parsed.company) {
    case "status-422":
      return remember(
        422,
        {
          type: "https://gigastacktechnology.in/problems/validation",
          title: CHECK_AGAIN,
          status: 422,
          errors: { email: [CHECK_AGAIN] },
        },
        "application/problem+json",
      );
    case "status-500":
      return remember(500, { type: "about:blank", title: "Server error", status: 500 }, "application/problem+json");
    case "status-429":
      return remember(429, fixture("createEnquiry/429.json"), "application/problem+json");
    default:
      return remember(201, fixture("createEnquiry/201.json"));
  }
}

createServer(async (req, res) => {
  const url = new URL(req.url ?? "/", "http://stub");
  const body = await readBody(req);

  if (req.method === "POST" && url.pathname === "/enquiries") {
    const key = req.headers["idempotency-key"];
    return enquiry(body, res, typeof key === "string" ? key : undefined);
  }
  if (req.method === "GET" && url.pathname === "/__enquiries") return send(res, 200, recorded);
  if (req.method === "GET" && url.pathname.startsWith("/preview/")) return preview(url, res);
  if (req.method === "POST" && url.pathname === "/__override") {
    const { path: target, field, value } = JSON.parse(body.toString("utf8")) as { path: string; field: string; value: unknown };
    overrides.set(target, [...(overrides.get(target) ?? []), { field, value }]);
    return send(res, 200, { ok: true });
  }
  if (req.method === "DELETE" && url.pathname === "/__override") {
    overrides.clear();
    return send(res, 200, { ok: true });
  }
  if (req.method === "POST" && url.pathname === "/turnstile/siteverify") {
    const token = new URLSearchParams(body.toString("utf8")).get("response") ?? "";
    const ok = token.startsWith("e2e-pass") && !spentTokens.has(token);
    spentTokens.add(token);
    return send(res, 200, ok ? { success: true } : { success: false, "error-codes": ["timeout-or-duplicate"] });
  }

  const headers = new Headers();
  for (const [name, value] of Object.entries(req.headers)) {
    if (typeof value === "string" && !["host", "accept-encoding", "connection", "content-length"].includes(name)) {
      headers.set(name, value);
    }
  }
  let upstream: Response;
  try {
    upstream = await fetch(new URL(req.url ?? "/", mock), {
      method: req.method,
      headers,
      body: ["GET", "HEAD"].includes(req.method ?? "GET") ? undefined : new Uint8Array(body),
    });
  } catch {
    // The mock is not up yet (or went away): answer like an unreachable upstream rather than crash.
    return send(res, 502, { type: "about:blank", title: "Mock unavailable", status: 502 }, "application/problem+json");
  }
  let out = Buffer.from(await upstream.arrayBuffer());
  if (empty && upstream.ok && req.method === "GET" && ["/case-studies", "/insights"].includes(url.pathname)) {
    const list = JSON.parse(out.toString("utf8"));
    list.items = [];
    if (Array.isArray(list.filters)) list.filters = [];
    if (Array.isArray(list.topics)) list.topics = [];
    out = Buffer.from(JSON.stringify(list));
  }
  const changes = upstream.ok && req.method === "GET" ? overrides.get(url.pathname) : undefined;
  if (changes) {
    const data = JSON.parse(out.toString("utf8")) as Record<string, unknown>;
    for (const c of changes) setField(data, c.field, c.value);
    out = Buffer.from(JSON.stringify(data));
  }
  res.writeHead(upstream.status, { "content-type": upstream.headers.get("content-type") ?? "application/json" });
  res.end(out);
}).listen(Number(port), "127.0.0.1", () => console.log(`e2e CMS stub on :${port} → ${mock}${empty ? " (empty lists)" : ""}`));
