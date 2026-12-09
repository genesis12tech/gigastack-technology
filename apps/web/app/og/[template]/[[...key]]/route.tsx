import { readFile } from "node:fs/promises";
import path from "node:path";
import { ImageResponse } from "next/og";
import { getSettings } from "@/lib/api";
import type { OgTemplate } from "@/lib/seo/og";
import { ogCardFor } from "@/lib/seo/og-text";

/**
 * Open Graph card for one page (W5 decision 5): 1200×630 on the page surface, the brand gradient bar,
 * the main logo, the eyebrow (brand name · template label) and the page's h1. Colours come from
 * Settings.brand.colors; fonts are the site's Sora and Manrope (assets/og, OFL). Rendered per request
 * (about 0.1 s) from cached, tagged reads, so a card follows the CMS's revalidation.
 */

type Ctx = { params: Promise<{ template: string; key?: string[] }> };

const TEMPLATES = new Set<string>(["home", "service", "sub-service", "case-study", "insight"]);

const font = (file: string) => readFile(path.join(process.cwd(), "assets", "og", file));

/** A site-relative image (public/) as a data URI; ImageResponse cannot fetch relative URLs. */
async function imageSrc(url: string): Promise<string> {
  if (/^https?:\/\//.test(url)) return url;
  const data = await readFile(path.join(process.cwd(), "public", url));
  const type = url.endsWith(".svg") ? "image/svg+xml" : url.endsWith(".png") ? "image/png" : "image/jpeg";
  return `data:${type};base64,${data.toString("base64")}`;
}

const notFound = () => new Response("Not found", { status: 404 });

export async function GET(_request: Request, { params }: Ctx) {
  const { template, key = [] } = await params;
  if (!TEMPLATES.has(template)) return notFound();
  const [text, settings] = await Promise.all([ogCardFor(template as OgTemplate, key), getSettings()]);
  if (!text) return notFound();

  const { colors, name, logos } = settings.brand;
  const [sora, manrope, logo] = await Promise.all([
    font("Sora-Bold.ttf"),
    font("Manrope-Medium.ttf"),
    logos.main ? imageSrc(logos.main.url) : Promise.resolve(null),
  ]);
  const eyebrow = text.label ? `${name} · ${text.label}` : name;
  const logoHeight = 56;

  return new ImageResponse(
    (
      <div style={{ width: "100%", height: "100%", display: "flex", flexDirection: "column", background: colors.pageBackground }}>
        <div
          style={{
            height: 12,
            width: "100%",
            backgroundImage: `linear-gradient(90deg, ${colors.accent}, ${colors.primary}, ${colors.secondary})`,
          }}
        />
        <div style={{ flex: 1, display: "flex", flexDirection: "column", justifyContent: "space-between", padding: "64px 80px" }}>
          {logo && logos.main ? (
            // eslint-disable-next-line @next/next/no-img-element -- ImageResponse renders plain <img>
            <img src={logo} alt="" height={logoHeight} width={Math.round((logos.main.width / logos.main.height) * logoHeight)} />
          ) : (
            <div style={{ display: "flex" }} />
          )}
          <div style={{ display: "flex", flexDirection: "column", gap: 24 }}>
            <div
              style={{
                fontFamily: "Manrope",
                fontSize: 26,
                letterSpacing: "0.08em",
                textTransform: "uppercase",
                color: colors.primary,
              }}
            >
              {eyebrow}
            </div>
            <div style={{ fontFamily: "Sora", fontSize: 64, lineHeight: 1.15, color: colors.text, maxWidth: 1000 }}>{text.title}</div>
          </div>
        </div>
      </div>
    ),
    {
      width: 1200,
      height: 630,
      fonts: [
        { name: "Sora", data: sora, weight: 700, style: "normal" },
        { name: "Manrope", data: manrope, weight: 500, style: "normal" },
      ],
    },
  );
}
