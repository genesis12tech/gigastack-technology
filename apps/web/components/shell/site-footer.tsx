import type { Navigation, Settings } from "@gigastack/api-client";
import { cacheLife } from "next/cache";
import Link from "next/link";
import { Fragment, type ReactNode } from "react";
import { Container, iconSize } from "@/components/ui";
import { copyright, legalLinks, phoneHref, siteYear, splitHighlight, whatsappHref, type NavLink } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { CookieReopen } from "./cookie-banner";
import { MailIcon, PhoneIcon, SOCIAL_ICONS, SOCIAL_LABELS, WhatsAppIcon, type SocialNetwork } from "./icons";
import { Logo } from "./logo";

/**
 * Reference .site-footer (768px and up) and .m-footer (phones) (FR-W02): brand block, the Navigation
 * footer columns, "Talk to us", legal links, "Cookie settings" and the {year} copyright.
 *
 * Settings.footer.layout simple (one row of links) and the light and brand backgrounds have no website
 * design; they follow the CMS preview (.pv-foot): simple shows the first six column links beside the
 * brand block; light and brand recolour the same footer with theme colours.
 */
type Props = { settings: Settings; navigation: Navigation };

type Tone = {
  footer: string;
  strong: string;
  accent: string;
  link: string;
  rule: string;
  chip: string;
};

const TONES: Record<Settings["footer"]["background"], Tone> = {
  dark: {
    footer: "bg-surface-inverse text-text-inverse-muted shadow-[inset_0_var(--border-width)_0_var(--color-band-edge)]",
    strong: "text-text-inverse",
    accent: "text-accent",
    link: "hover:text-text-inverse",
    rule: "border-border-strong",
    chip: "",
  },
  light: {
    footer: "bg-surface-sunken text-text-secondary shadow-[inset_0_var(--border-width)_0_var(--color-border-subtle)]",
    strong: "text-text-primary",
    accent: "text-primary",
    link: "hover:text-text-primary",
    rule: "border-border-subtle",
    chip: "",
  },
  brand: {
    footer: "bg-primary text-text-on-primary",
    strong: "text-text-on-primary",
    accent: "text-text-on-primary underline underline-offset-4",
    link: "hover:underline underline-offset-2",
    rule: "border-text-on-primary/30",
    // The CMS preview sets the lockup on a white chip over a coloured footer.
    chip: "bg-logo-chip rounded-lg py-2 px-3",
  },
};

const LIST = "list-none p-0 m-0 flex flex-col gap-3";
const FOCUS = "focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-sm";

/** The current year where the business is: cached for a day so pages stay static. */
async function currentYear(timeZone: string) {
  "use cache";
  cacheLife("days");
  return siteYear(timeZone);
}

function Tagline({ settings, tone }: { settings: Settings; tone: Tone }) {
  if (!settings.brand.tagline) return null;
  const [before, highlight, after] = splitHighlight(settings.brand.tagline, settings.brand.taglineHighlight);
  return (
    <p className={cn("font-display font-semibold mt-4", tone.strong)}>
      {before}
      {highlight && <span className={cn("font-semibold", tone.accent)}>{highlight}</span>}
      {after}
    </p>
  );
}

function contacts(settings: Settings) {
  const { email, phone, whatsapp } = settings.contact.channels;
  return [
    email && { href: `mailto:${email}`, label: email, Icon: MailIcon, external: false },
    phone && { href: phoneHref(phone), label: phone, Icon: PhoneIcon, external: false },
    whatsapp && { href: whatsappHref(whatsapp), label: "WhatsApp us", Icon: WhatsAppIcon, external: true },
  ].filter((c) => !!c);
}

/** " · "-separated inline links (.footer-base and .m-footer-links). */
function Dotted({ items }: { items: ReactNode[] }) {
  return items.map((item, i) => (
    <Fragment key={i}>
      {i > 0 && " · "}
      {item}
    </Fragment>
  ));
}

export async function SiteFooter({ settings, navigation }: Props) {
  const { footer, brand } = settings;
  const tone = TONES[footer.background];
  const logo = brand.logos.footer ?? brand.logos.main;
  const year = await currentYear(settings.region.timeZone);
  const legal = legalLinks(navigation.legal, footer.legalLinks);
  const talk = footer.contactColumn ? contacts(settings) : [];
  const social = footer.showSocial
    ? (Object.entries(settings.contact.social) as [SocialNetwork, string | null][]).filter(([, url]) => !!url)
    : [];
  const simple = footer.layout === "simple";
  const linkClass = cn("transition-[color,background-color,border-color,box-shadow]", tone.link, FOCUS);

  const legalItems = [
    ...legal.map((l: NavLink) => (
      <Link key={l.href} href={l.href} className={linkClass}>{l.label}</Link>
    )),
    ...(footer.backToTop ? [<a key="top" href="#top" className={linkClass}>Back to top ↑</a>] : []),
    ...(settings.cookies.enabled
      ? [<CookieReopen key="cookies" className={cn("opacity-[inherit] hover:underline underline-offset-2", tone.link, FOCUS)} />]
      : []),
  ];

  const logoChip = logo && (
    <span className={cn("inline-block", tone.chip)}>
      <Logo logo={logo} size="footer" />
    </span>
  );

  return (
    <>
      <footer className={cn("pt-16 pb-8 text-(length:--font-size-small) max-md:hidden", tone.footer)}>
        <Container>
          <div
            className={cn(
              simple
                ? "flex items-center justify-between flex-wrap gap-6"
                : "grid grid-cols-[1.4fr_1fr_1fr_1.2fr] gap-10 max-xl:grid-cols-[1fr_1fr] max-xl:gap-y-8",
            )}
          >
            <div>
              {logoChip}
              <Tagline settings={settings} tone={tone} />
              <p>{footer.description}</p>
              {social.length > 0 && (
                <ul className="list-none p-0 m-0 mt-4 flex gap-2">
                  {social.map(([network, url]) => {
                    const Icon = SOCIAL_ICONS[network];
                    return (
                      <li key={network}>
                        <a
                          href={url!}
                          target="_blank"
                          rel="noopener"
                          aria-label={SOCIAL_LABELS[network]}
                          className={cn(
                            "flex items-center justify-center size-(--control-height-sm) rounded-pill",
                            "border-(length:--border-width) border-solid",
                            tone.rule,
                            linkClass,
                          )}
                        >
                          <Icon className={iconSize.sm} />
                        </a>
                      </li>
                    );
                  })}
                </ul>
              )}
            </div>
            {simple ? (
              <nav aria-label="Footer" className="flex flex-wrap gap-6 font-semibold">
                {navigation.footer.columns.flatMap((c) => c.links).slice(0, 6).map((link) => (
                  <Link key={link.href} href={link.href} className={linkClass}>{link.label}</Link>
                ))}
              </nav>
            ) : (
              <>
                {navigation.footer.columns.map((column) => (
                  <div key={column.heading}>
                    <h4 className={cn("font-display text-(length:--font-size-small) font-semibold mb-4", tone.strong)}>
                      {column.heading}
                    </h4>
                    <ul className={LIST}>
                      {column.links.map((link) => (
                        <li key={link.href} className="flex gap-2 items-center">
                          <Link href={link.href} className={cn("inline-flex items-center gap-[inherit]", linkClass)}>
                            {link.label}
                          </Link>
                        </li>
                      ))}
                    </ul>
                  </div>
                ))}
                {talk.length > 0 && (
                  <div>
                    <h4 className={cn("font-display text-(length:--font-size-small) font-semibold mb-4", tone.strong)}>
                      Talk to us
                    </h4>
                    <ul className={LIST}>
                      {talk.map(({ href, label, Icon, external }) => (
                        <li key={href} className="flex gap-2 items-center">
                          <a
                            href={href}
                            className={cn("inline-flex items-center gap-[inherit]", linkClass)}
                            {...(external ? { target: "_blank", rel: "noopener" } : {})}
                          >
                            <Icon className={iconSize.sm} /> {label}
                          </a>
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </>
            )}
          </div>
          <div className={cn("flex justify-between mt-12 pt-6 border-0 border-t-(length:--border-width) border-solid", tone.rule)}>
            <span>{copyright(footer.copyright, year)}</span>
            <span>
              <Dotted items={legalItems} />
            </span>
          </div>
        </Container>
      </footer>
      <footer className={cn("hidden max-md:block py-10 text-(length:--font-size-small)", tone.footer)}>
        <Container>
          {logoChip}
          <Tagline settings={settings} tone={tone} />
          {talk.length > 0 && (
            <ul className="list-none p-0 mt-4 mb-0 mx-0 flex flex-col gap-3">
              {talk.map(({ href, label, Icon, external }) => (
                <li key={href} className="flex gap-2 items-center">
                  <a
                    href={href}
                    className={cn("inline-flex gap-2 items-center min-h-(--size-touch)", linkClass)}
                    {...(external ? { target: "_blank", rel: "noopener" } : {})}
                  >
                    <Icon className={iconSize.sm} /> {label}
                  </a>
                </li>
              ))}
            </ul>
          )}
          <ul className="list-none p-0 mt-4 mb-0 mx-0 flex flex-col gap-3">
            <li className="flex flex-wrap items-center gap-y-1 gap-x-2 leading-[2]">
              <Dotted
                items={navigation.header.items.map((item) => (
                  <Link key={item.href} href={item.href} className={linkClass}>{item.label}</Link>
                ))}
              />
            </li>
            {legalItems.length > 0 && (
              <li className="flex flex-wrap items-center gap-y-1 gap-x-2 leading-[2]">
                <Dotted items={legalItems} />
              </li>
            )}
            <li className="flex gap-2 items-center">{copyright(footer.copyright, year)}</li>
          </ul>
        </Container>
      </footer>
    </>
  );
}
