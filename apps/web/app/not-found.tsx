import { ArrowRight } from "lucide-react";
import Link from "next/link";
import { SiteShell } from "@/components/shell/site-shell";
import { Button, Container, ICON_STROKE, iconSize } from "@/components/ui";
import { getNavigation, getSettings } from "@/lib/api";
import { cn } from "@/lib/utils";

/**
 * Reference 404 (FR-W01) with Settings.seo.notFound: heading, text, two buttons and a link. The root
 * not-found replaces the (site) layout, so it draws the shell itself; it has no CTA band.
 */
export default async function NotFound() {
  const [settings, navigation] = await Promise.all([getSettings(), getNavigation()]);
  const { heading, text, buttons, link } = settings.seo.notFound;

  return (
    <SiteShell settings={settings} navigation={navigation}>
      <section className="bg-gradient-wash py-20">
        <Container>
          <div className="py-24 text-center flex flex-col items-center gap-5 max-md:py-16">
            <span
              aria-hidden="true"
              className={cn(
                "gradient-text font-display font-bold",
                "text-[length:calc(var(--font-size-display)*2.5)] max-md:text-[length:calc(var(--font-size-display)*1.75)] leading-tight",
              )}
            >
              404
            </span>
            <h1 className="type-h1 max-md:wrap-anywhere">{heading}</h1>
            <p className="text-(length:--font-size-body-lg) text-text-secondary">{text}</p>
            <div className="flex gap-3 mt-3 justify-center max-md:flex-col">
              {buttons.map((b, i) => (
                <Button key={b.href} asChild variant={i === 0 ? "primary" : "secondary"} className="max-md:w-full">
                  <Link href={b.href}>{b.label}</Link>
                </Button>
              ))}
            </div>
            {link && (
              <Link
                href={link.href}
                className={cn(
                  "inline-flex items-center gap-1 text-primary font-semibold hover:underline",
                  "transition-[color,background-color,border-color,box-shadow]",
                  "focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-sm",
                )}
              >
                {link.label}
                <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
              </Link>
            )}
          </div>
        </Container>
      </section>
    </SiteShell>
  );
}
