import type { Navigation, Settings } from "@gigastack/api-client";
import { ArrowRight } from "lucide-react";
import Link from "next/link";
import { Button, Container, ICON_STROKE, iconSize } from "@/components/ui";
import { headerButton } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { Logo } from "./logo";
import { MainNav } from "./main-nav";
import { MobileMenu } from "./mobile-menu";
import { ThemeToggle } from "./theme-toggle";

/**
 * Reference .site-header (FR-W02): logo, main menu, theme toggle, header button and, below 1100px, the
 * menu button. Settings.header chooses the layout (left: the reference; center; minimal: logo, button
 * and menu button only), whether it sticks, and the button style.
 */
type Props = { settings: Settings; navigation: Navigation };

/** .site-header .btn-icon: transparent on the dark header. */
const HEADER_ICON = "bg-transparent border-header-border text-header-text hover:bg-header-hover";

/**
 * Settings.header.button.style. solid is the reference .btn-primary. gradient and outline have no website
 * design; they follow the CMS preview (gradient fill; transparent with a coloured border), using the
 * header's own active colour so the outline stays readable on the dark header.
 */
const BUTTON_STYLE: Record<Settings["header"]["button"]["style"], string> = {
  solid: "",
  gradient: "bg-gradient-brand hover:brightness-92 active:brightness-92",
  outline: "bg-transparent text-header-active border-header-active hover:bg-header-hover active:bg-header-hover",
};

export function SiteHeader({ settings, navigation }: Props) {
  const { header, brand } = settings;
  const logo = brand.logos.main;
  const homeLabel = `${brand.name} home`;
  const minimal = header.layout === "minimal";
  const toggle = brand.darkMode === "toggle";
  const button = headerButton(header.button);

  return (
    <header
      className={cn(
        "h-(--header-height) max-md:h-(--header-height-mobile) z-20",
        "bg-header-bg text-header-text border-0 border-b-(length:--border-width) border-solid border-header-border",
        "motion-safe:transition-[background-color,border-color] duration-fast",
        header.sticky ? "sticky top-0" : "relative",
      )}
    >
      <Container className="h-full flex items-center gap-8 max-md:gap-2">
        <Link href="/" aria-label={homeLabel} className="flex-none">
          {logo && <Logo logo={logo} preload />}
        </Link>
        <MainNav items={navigation.header.items} megaMenu={navigation.megaMenu} button={button} layout={header.layout} />
        <div className="flex gap-2 items-center ml-auto">
          {toggle && !minimal && <ThemeToggle className={cn(HEADER_ICON, "max-xl:hidden")} />}
          {button && (
            <Button asChild size="sm" className={cn(BUTTON_STYLE[header.button.style], "max-md:[&_svg]:hidden")}>
              <Link href={button.href}>
                {button.label}
                <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
              </Link>
            </Button>
          )}
          <MobileMenu
            items={navigation.header.items}
            megaMenu={navigation.megaMenu}
            button={button}
            mobileMenu={header.mobileMenu}
            channels={settings.contact.channels}
            everyWidth={minimal}
            themeSwitch={toggle}
            logo={logo && <Logo logo={logo} size="compact" />}
            homeLabel={homeLabel}
            triggerClassName={HEADER_ICON}
          />
        </div>
      </Container>
    </header>
  );
}
