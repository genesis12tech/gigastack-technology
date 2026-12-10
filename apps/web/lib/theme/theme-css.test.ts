import fixture from "@gigastack/contracts/fixtures/getSettings/default.json";
import { describe, expect, it } from "vitest";
import { buildThemeCss, type SettingsTheme } from "./theme-css";

const fonts = { display: "'Sora', 'Sora Fallback', Arial, sans-serif", body: "'Manrope', 'Manrope Fallback', Arial, sans-serif" };
const base = () => structuredClone(fixture.theme) as SettingsTheme;

describe("buildThemeCss", () => {
  it("writes only the next/font families when the API is down (tokens.css holds the defaults)", () => {
    expect(buildThemeCss(null, fonts)).toBe(`:root{--font-family-display:${fonts.display};--font-family-body:${fonts.body}}`);
  });

  it("writes nothing but fonts when published tokens equal packages/tokens", () => {
    expect(buildThemeCss(base(), fonts)).toBe(buildThemeCss(null, fonts));
  });

  it("writes changed light and scale tokens to :root and changed dark tokens to [data-theme=dark]", () => {
    const theme = base();
    theme.tokens.light["--color-primary"] = "#123456";
    theme.tokens.scale["--radius-lg"] = "4px";
    theme.tokens.dark["--color-primary"] = "#ABCDEF";
    const css = buildThemeCss(theme, fonts);
    expect(css).toContain("--color-primary:#123456");
    expect(css).toContain("--radius-lg:4px");
    expect(css).toContain('[data-theme="dark"]{--color-primary:#ABCDEF}');
  });

  it("writes a dark token that only light defines when it differs from the light default", () => {
    const theme = base();
    theme.tokens.dark["--color-accent"] = "#FB049B"; // same as the light default: inherited, not written
    theme.tokens.dark["--color-secondary"] = "#000000";
    const css = buildThemeCss(theme, fonts);
    expect(css).toContain('[data-theme="dark"]{--color-secondary:#000000}');
    expect(css).not.toContain("--color-accent");
  });

  it("never lets published font tokens replace the next/font families", () => {
    const theme = base();
    theme.tokens.scale["--font-family-display"] = "'Comic Sans MS'";
    expect(buildThemeCss(theme, fonts)).not.toContain("Comic Sans");
  });

  it("maps component overrides to their own variables and skips nulls", () => {
    const theme = base();
    theme.overrides.footerBackground = "#000000";
    theme.overrides.cardBorder = "#DDDDDD";
    const css = buildThemeCss(theme, fonts);
    expect(css).toContain("--override-footer-bg:#000000");
    expect(css).toContain("--override-card-border:#DDDDDD");
    expect(css).not.toContain("--override-header-bg");
    expect(css).not.toContain("--override-link-text");
  });

  it("drops names and values that could escape a declaration or the style element", () => {
    const theme = base();
    Object.assign(theme.tokens.light, {
      "--color-primary": "red;}body{display:none",
      "--color-accent": "</style><script>alert(1)</script>",
      "--color-secondary": "#fff/* x */",
      "--color-canvas": " ",
      "bad name": "#000000",
      "--ok-token": "#010203",
    });
    const css = buildThemeCss(theme, fonts);
    expect(css).not.toMatch(/display:none|<script|\/\*|bad name|--color-canvas/);
    expect(css).toContain("--ok-token:#010203");
  });

  it("appends custom CSS last and neutralises </style>", () => {
    const theme = base();
    theme.tokens.dark["--color-primary"] = "#ABCDEF";
    theme.customCss = ".x{color:red}</STYLE><script>alert(1)</script>";
    const css = buildThemeCss(theme, fonts);
    expect(css.endsWith(".x{color:red}<\\/STYLE><script>alert(1)</script>")).toBe(true);
    expect(css).not.toMatch(/<\/style/i);
    expect(css.indexOf("[data-theme")).toBeLessThan(css.indexOf(".x{"));
  });
});
