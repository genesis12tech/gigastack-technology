/**
 * The CMS for the W4 e2e runs: forwards every request to the Prism mock (the contract fixtures) except
 *
 *   POST /enquiries            answers by body.company: "status-422" → 422 on email, "status-500" → 500,
 *                              "status-429" → the 429 fixture, anything else → 201 LD-0149; records the body
 *   GET  /__enquiries          the bodies recorded so far (specs look for their own message marker)
 *   POST /turnstile/siteverify success only for the token "e2e-pass" (TURNSTILE_VERIFY_URL points here)
 *
 * With --empty, GET /case-studies and GET /insights publish nothing (the designed empty states).
 *
 *   node e2e/support/cms-stub.ts <port> <mock url> [--empty]
 */
import { readFileSync } from "node:fs";
import { createServer, type IncomingMessage, type ServerResponse } from "node:http";
import path from "node:path";

const args = process.argv.slice(2);
const empty = args.includes("--empty");
const [port = "4012", mock = "http://localhost:4010"] = args.filter((a) => !a.startsWith("--"));

const FIXTURES = path.join(import.meta.dirname, "..", "..", "..", "..", "packages", "contracts", "fixtures");
const fixture = (file: string): unknown => JSON.parse(readFileSync(path.join(FIXTURES, file), "utf8"));

const CHECK_AGAIN = "Some information needs another check.";
const recorded: unknown[] = [];

async function readBody(req: IncomingMessage): Promise<Buffer> {
  const chunks: Buffer[] = [];
  for await (const chunk of req) chunks.push(chunk as Buffer);
  return Buffer.concat(chunks);
}

function send(res: ServerResponse, status: number, body: unknown, type = "application/json") {
  res.writeHead(status, { "content-type": type });
  res.end(JSON.stringify(body));
}

function enquiry(body: Buffer, res: ServerResponse) {
  let parsed: { company?: unknown } = {};
  try {
    parsed = JSON.parse(body.toString("utf8"));
  } catch {}
  recorded.push(parsed);
  switch (parsed.company) {
    case "status-422":
      return send(
        res,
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
      return send(res, 500, { type: "about:blank", title: "Server error", status: 500 }, "application/problem+json");
    case "status-429":
      return send(res, 429, fixture("createEnquiry/429.json"), "application/problem+json");
    default:
      return send(res, 201, fixture("createEnquiry/201.json"));
  }
}

createServer(async (req, res) => {
  const url = new URL(req.url ?? "/", "http://stub");
  const body = await readBody(req);

  if (req.method === "POST" && url.pathname === "/enquiries") return enquiry(body, res);
  if (req.method === "GET" && url.pathname === "/__enquiries") return send(res, 200, recorded);
  if (req.method === "POST" && url.pathname === "/turnstile/siteverify") {
    const token = new URLSearchParams(body.toString("utf8")).get("response");
    return send(res, 200, { success: token === "e2e-pass" });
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
  res.writeHead(upstream.status, { "content-type": upstream.headers.get("content-type") ?? "application/json" });
  res.end(out);
}).listen(Number(port), () => console.log(`e2e CMS stub on :${port} → ${mock}${empty ? " (empty lists)" : ""}`));
