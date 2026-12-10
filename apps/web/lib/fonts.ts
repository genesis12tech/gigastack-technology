/**
 * Self-hosted fonts via next/font (FR-W04). Sora and Manrope are the defaults and are preloaded;
 * the other fonts Settings may choose are declared too (next/font needs every call at build time)
 * but not preloaded, so a visitor only downloads the faces the published settings use.
 */
import { DM_Sans, Inter, Manrope, Outfit, Plus_Jakarta_Sans, Poppins, Sora } from "next/font/google";
import type { FontStacks, SettingsTheme } from "@/lib/theme/theme-css";

export type FontName = SettingsTheme["fonts"]["heading"];

const sora = Sora({ subsets: ["latin"], weight: ["600", "700", "800"], display: "swap" });
const manrope = Manrope({ subsets: ["latin"], weight: ["400", "500", "600", "700"], display: "swap" });
const inter = Inter({ subsets: ["latin"], weight: ["400", "500", "600", "700", "800"], display: "swap", preload: false });
const poppins = Poppins({ subsets: ["latin"], weight: ["400", "500", "600", "700", "800"], display: "swap", preload: false });
const dmSans = DM_Sans({ subsets: ["latin"], weight: ["400", "500", "600", "700", "800"], display: "swap", preload: false });
const plusJakartaSans = Plus_Jakarta_Sans({ subsets: ["latin"], weight: ["400", "500", "600", "700", "800"], display: "swap", preload: false });
const outfit = Outfit({ subsets: ["latin"], weight: ["400", "500", "600", "700", "800"], display: "swap", preload: false });

/** Every font the CMS allows (Settings.theme.fonts enum). A new enum value fails typecheck here. */
export const FONTS = {
  Sora: sora,
  Manrope: manrope,
  Inter: inter,
  Poppins: poppins,
  "DM Sans": dmSans,
  "Plus Jakarta Sans": plusJakartaSans,
  Outfit: outfit,
} satisfies Record<FontName, { style: { fontFamily: string } }>;

/** The reference stacks ('Sora',Arial,sans-serif) with the next/font family in front. */
const stack = (name: FontName) => `${FONTS[name].style.fontFamily}, Arial, sans-serif`;

export function fontStacks(fonts?: Pick<SettingsTheme["fonts"], "heading" | "body"> | null): FontStacks {
  return { display: stack(fonts?.heading ?? "Sora"), body: stack(fonts?.body ?? "Manrope") };
}
