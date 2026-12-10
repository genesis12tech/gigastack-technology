/**
 * A CMS that is in maintenance mode, for playwright.maintenance.config.ts: forwards every request to the
 * Prism mock (the contract fixtures) and turns Settings.status.maintenance on in GET /settings.
 *
 *   node e2e/maintenance/cms-stub.ts <port> <mock url>
 */
import { createServer } from "node:http";

const [port = "4011", mock = "http://localhost:4010"] = process.argv.slice(2);
// e2e/maintenance/maintenance.spec.ts looks for this message.
const MAINTENANCE_MESSAGE = "Maintenance stub: back shortly.";

createServer(async (req, res) => {
  const headers = new Headers();
  for (const [name, value] of Object.entries(req.headers)) {
    if (typeof value === "string" && !["host", "accept-encoding", "connection"].includes(name)) headers.set(name, value);
  }
  const upstream = await fetch(new URL(req.url ?? "/", mock), { method: req.method, headers });
  let body = Buffer.from(await upstream.arrayBuffer());
  const path = new URL(req.url ?? "/", "http://x").pathname;
  if (path === "/settings" && upstream.ok) {
    const settings = JSON.parse(body.toString("utf8"));
    settings.status.maintenance = { ...settings.status.maintenance, enabled: true, message: MAINTENANCE_MESSAGE };
    body = Buffer.from(JSON.stringify(settings));
  }
  res.writeHead(upstream.status, { "content-type": upstream.headers.get("content-type") ?? "application/json" });
  res.end(body);
}).listen(Number(port), () => console.log(`maintenance CMS stub on :${port} → ${mock}`));
