import type { Media, NavLink, ProcessStep, SectionHead as SectionHeadData, SectionHero } from "@gigastack/api-client";
import { ArrowRight, Check, X } from "lucide-react";
import Link from "next/link";
import type { ComponentProps, ReactNode } from "react";
import { Breadcrumbs, Button, Card, type Crumb, Eyebrow, ICON_STROKE, iconSize } from "@/components/ui";
import { splitHighlight } from "@/lib/shell";
import { cn } from "@/lib/utils";

/** Reference .link: primary, semibold, with a trailing arrow. */
export function TextLink({
  href,
  children,
  className,
  ariaLabel,
}: {
  href: string;
  children: ReactNode;
  className?: string;
  ariaLabel?: string;
}) {
  return (
    <Link
      href={href}
      aria-label={ariaLabel}
      className={cn(
        "inline-flex items-center gap-1 text-primary font-semibold hover:underline",
        "focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-sm",
        className,
      )}
    >
      {children}
      <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
    </Link>
  );
}

/**
 * A CMS image (Media): the API's own srcset, so next/image's optimiser is not used. `wide` is the
 * reference .media-wide 16:10 crop.
 */
export function CmsImage({
  media,
  sizes,
  className,
  priority = false,
}: {
  media: Media;
  sizes?: string;
  className?: string;
  priority?: boolean;
}) {
  const srcSet = media.srcset.length ? media.srcset.map((s) => `${s.url} ${s.width}w`).join(", ") : undefined;
  return (
    // eslint-disable-next-line @next/next/no-img-element -- the CMS serves the resized variants (srcset).
    <img
      src={media.url}
      srcSet={srcSet}
      sizes={srcSet ? sizes : undefined}
      width={media.width}
      height={media.height}
      alt={media.alt}
      loading={priority ? "eager" : "lazy"}
      fetchPriority={priority ? "high" : undefined}
      decoding="async"
      className={cn("block w-full h-auto object-cover rounded-lg bg-surface-sunken", className)}
    />
  );
}

/** A headline with its highlighted phrase in the brand gradient (reference .gradient-text). */
export function Highlighted({ text, highlight }: { text: string; highlight: string | null }) {
  const [before, match, after] = splitHighlight(text, highlight);
  return (
    <>
      {before}
      {match && <span className="gradient-text">{match}</span>}
      {after}
    </>
  );
}

/** Reference .rule: the short gradient bar above a hero eyebrow. */
export function Rule({ className }: { className?: string }) {
  return <div className={cn("h-(--rule-height) w-16 rounded-pill bg-gradient-brand", className)} />;
}

/** Reference .section-head: eyebrow, h2 and intro on the left, an optional "All …" link on the right. */
export function SectionHead({ head, id, className }: { head: SectionHeadData; id?: string; className?: string }) {
  return (
    <div
      className={cn(
        "flex justify-between items-end gap-8 mb-10",
        "max-md:flex-col max-md:items-start max-md:gap-4 max-md:mb-6",
        className,
      )}
    >
      <div className="flex flex-col gap-3 max-w-section-head">
        {head.eyebrow && <Eyebrow>{head.eyebrow}</Eyebrow>}
        <h2 id={id} className="type-h2">
          {head.heading}
        </h2>
        {head.intro && <p className="text-text-secondary">{head.intro}</p>}
      </div>
      {head.link && <TextLink href={head.link.href}>{head.link.label}</TextLink>}
    </div>
  );
}

/** Reference .icon-badge: the soft primary square behind a card icon. */
export function IconBadge({ children, className }: { children: ReactNode; className?: string }) {
  return (
    <div
      className={cn(
        "flex items-center justify-center size-(--size-icon-badge) rounded-lg bg-primary-soft text-primary",
        className,
      )}
    >
      {children}
    </div>
  );
}

/**
 * Reference .card.empty-state: a centred card with an icon badge, a heading, a muted line and its
 * actions, shown when a list has nothing published.
 */
export function EmptyState({
  icon,
  heading,
  text,
  children,
}: {
  icon: ReactNode;
  heading: string;
  text: string | null;
  children?: ReactNode;
}) {
  return (
    <Card className="flex flex-col items-center text-center gap-4 py-16 px-8 max-md:py-10 max-md:px-4">
      <IconBadge>{icon}</IconBadge>
      <h2 className="type-h3">{heading}</h2>
      {text && <p className="text-text-secondary max-w-section-head">{text}</p>}
      {children}
    </Card>
  );
}

/** Reference .step-dot: the numbered circle (template chrome: the number is the item's position). */
export function StepDot({ children, className }: { children: ReactNode; className?: string }) {
  return (
    <span
      className={cn(
        "flex items-center justify-center size-(--size-step-dot) rounded-pill bg-primary-soft text-primary",
        "font-display font-semibold text-(length:--font-size-small)",
        className,
      )}
    >
      {children}
    </span>
  );
}

/** Reference .grid-3: three columns, two below 900px (phones too: its 899px rule comes after the 767px one). */
export function Grid3({ className, ...props }: ComponentProps<"div">) {
  return (
    <div
      className={cn("grid grid-cols-3 gap-6 max-lg:grid-cols-[repeat(2,minmax(0,1fr))]", className)}
      {...props}
    />
  );
}

/**
 * Reference .process: six steps in a row; three below 1100px, two on phones. Four steps (.process-4) sit
 * in four columns, two from 768px to 1099px, one on phones. The first step has a primary rule. Home,
 * About and the pillar pages title steps with the plain h4 look; sub-service pages use .h4.step-title.
 */
export function ProcessSteps({ steps, stepTitle = false }: { steps: ProcessStep[]; stepTitle?: boolean }) {
  const four = steps.length === 4;
  return (
    <ol
      className={cn(
        "grid gap-4 list-none m-0 p-0 max-xl:gap-y-6",
        four
          ? "grid-cols-4 max-xl:grid-cols-2 max-md:grid-cols-[minmax(0,1fr)]"
          : "grid-cols-6 max-xl:grid-cols-3 max-md:grid-cols-2",
      )}
    >
      {steps.map((step, i) => (
        <li
          key={step.number}
          className={cn(
            "relative pt-6 border-0 border-t-(length:--rule-height) border-solid",
            i === 0 ? "border-primary" : "border-border-subtle",
          )}
        >
          <span className="font-display font-semibold text-(length:--font-size-small) text-primary">{step.number}</span>
          <h3
            className={stepTitle ? "type-h4 mt-2 mb-1" : "font-display font-semibold text-(length:--font-size-body-lg) my-2"}
          >
            {step.title}
          </h3>
          <p className="text-small text-text-secondary">{step.text}</p>
        </li>
      ))}
    </ol>
  );
}

/** Reference .hero-actions: the first button primary with an arrow, the rest secondary; full width on phones. */
export function HeroButtons({ buttons }: { buttons: NavLink[] }) {
  if (!buttons.length) return null;
  return (
    <div className="flex gap-3 mt-3 max-md:flex-col">
      {buttons.map((button, i) => (
        <Button key={`${i}-${button.href}`} asChild variant={i === 0 ? "primary" : "secondary"} className="max-md:w-full">
          <Link href={button.href}>
            {button.label}
            {i === 0 && <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />}
          </Link>
        </Button>
      ))}
    </div>
  );
}

/** Reference .hero-note: short reassurances with success ticks. */
export function HeroNotes({ notes, className }: { notes: string[]; className?: string }) {
  if (!notes.length) return null;
  return (
    <div className={cn("flex gap-6 mt-4 text-(length:--font-size-small) text-text-secondary max-md:flex-col max-md:gap-2", className)}>
      {notes.map((note, i) => (
        <span key={i} className="inline-flex items-center gap-2">
          <Check className={cn(iconSize.sm, "text-success-text")} strokeWidth={ICON_STROKE} aria-hidden="true" />
          {note}
        </span>
      ))}
    </div>
  );
}

/**
 * Reference .hero with .hero-grid: breadcrumb, rule, eyebrow, h1 (.display on home, .h1 elsewhere),
 * lead, buttons and notes beside the media (the image, or `media` when given; `media={null}` shows none).
 */
export function PageHero({
  hero,
  crumbs,
  crumbsClassName,
  display = false,
  media,
  mediaClassName = "aspect-[16/10]",
  className,
  children,
}: {
  hero: SectionHero;
  crumbs?: Crumb[];
  /** The service heroes (.svc-hero) add space below the breadcrumb. */
  crumbsClassName?: string;
  display?: boolean;
  media?: ReactNode;
  mediaClassName?: string;
  className?: string;
  children?: ReactNode;
}) {
  const shown =
    media !== undefined
      ? media
      : hero.image && (
          <CmsImage media={hero.image} priority sizes="(max-width: 899.98px) 100vw, 560px" className={mediaClassName} />
        );
  return (
    <section className={cn("bg-gradient-wash py-20", className)}>
      <div
        className={cn(
          "site-container grid grid-cols-[1.1fr_1fr] gap-16 items-center",
          "max-xl:gap-10 max-lg:grid-cols-[minmax(0,1fr)]",
        )}
      >
        <div className="flex flex-col gap-5">
          {crumbs && <Breadcrumbs items={crumbs} className={crumbsClassName} />}
          <Rule />
          {hero.eyebrow && <Eyebrow>{hero.eyebrow}</Eyebrow>}
          <h1 className={display ? "type-display" : "type-h1"}>
            <Highlighted text={hero.headline} highlight={hero.highlight} />
          </h1>
          {hero.lead && <p className="text-body-lg text-text-secondary">{hero.lead}</p>}
          <HeroButtons buttons={hero.buttons} />
          <HeroNotes notes={hero.notes} />
          {children}
        </div>
        {shown}
      </div>
    </section>
  );
}

/**
 * Reference .check-list: primary ticks beside each point; `crossed` is the about fit check's .is-no list,
 * with secondary crosses.
 */
export function CheckList({
  items,
  className,
  crossed = false,
}: {
  items: ReactNode[];
  className?: string;
  crossed?: boolean;
}) {
  const Mark = crossed ? X : Check;
  return (
    <ul className={cn("flex flex-col gap-4 list-none m-0 p-0", className)}>
      {items.map((item, i) => (
        <li key={i} className="flex gap-3 items-start min-w-0">
          <Mark
            className={cn(iconSize.md, crossed ? "text-text-secondary" : "text-primary", "mt-1")}
            strokeWidth={ICON_STROKE}
            aria-hidden="true"
          />
          <span>{item}</span>
        </li>
      ))}
    </ul>
  );
}
