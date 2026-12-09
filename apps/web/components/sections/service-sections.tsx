import type {
  FaqItem,
  NavLink,
  SectionHead as SectionHeadData,
  SubServiceSectionEngagement,
  SubServiceSectionFeatures,
  SubServiceSectionProcess,
  SubServiceSectionRelated,
  SubServiceSectionTechnology,
  SubServiceSectionTools,
} from "@gigastack/api-client";
import { ArrowRight } from "lucide-react";
import Link from "next/link";
import type { ComponentProps, ReactNode } from "react";
import { Button, Card, Container, Eyebrow, ICON_STROKE, iconSize, Section, Stat, Tag } from "@/components/ui";
import { CONTACT_PATH } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { Faq } from "./faq";
import { CheckList, Grid3, IconBadge, ProcessSteps, SectionHead, TextLink } from "./primitives";
import { SectionIcon } from "./section-icon";

/** A section's heading fields as SectionHead (sub-service sections carry them inline). */
export type HeadFields = { eyebrow: string | null; heading: string; intro: string | null; link?: NavLink | null };
export const asHead = (s: HeadFields): SectionHeadData => ({
  eyebrow: s.eyebrow,
  heading: s.heading,
  intro: s.intro,
  link: s.link ?? null,
});

/** Reference .section.svc-section: an anchored section labelled by its heading (`<anchor>-h` by default). */
export function SvcSection({
  anchor,
  labelledBy,
  className,
  children,
}: {
  anchor: string | null;
  labelledBy?: string;
  className?: string;
  children: ReactNode;
}) {
  return (
    <Section
      id={anchor ?? undefined}
      aria-labelledby={labelledBy ?? `${anchor}-h`}
      className={cn("scroll-mt-[calc(var(--header-height)_+_var(--space-4))]", className)}
    >
      <Container>{children}</Container>
    </Section>
  );
}

/** A section with the reference .section-head above its body. */
export function HeadedSection({ anchor, head, children }: { anchor: string; head: SectionHeadData; children: ReactNode }) {
  return (
    <SvcSection anchor={anchor}>
      <SectionHead head={head} id={`${anchor}-h`} />
      {children}
    </SvcSection>
  );
}

/** Reference .grid-4: four columns, two below 1100px, one below 480px. */
export function Grid4({ className, ...props }: ComponentProps<"div">) {
  return (
    <div
      className={cn(
        "grid grid-cols-[repeat(4,minmax(0,1fr))] gap-6",
        "max-xl:grid-cols-[repeat(2,minmax(0,1fr))] max-sm:grid-cols-[minmax(0,1fr)]",
        className,
      )}
      {...props}
    />
  );
}

/**
 * Reference card grids for n cards: .grid-3.one-col.five for five (three then two wide), .grid-3.one-col
 * for three or six, .grid-4 otherwise. `oddLast` adds .odd-3 to a three-card grid (the last card full
 * width at two columns), as the pillar template and engagement models do.
 */
export function CardGrid({ count, oddLast = true, children }: { count: number; oddLast?: boolean; children: ReactNode }) {
  if (count === 5) {
    return (
      <div
        className={cn(
          "grid gap-6 grid-cols-[minmax(0,1fr)] md:grid-cols-[repeat(2,minmax(0,1fr))] lg:grid-cols-[repeat(6,minmax(0,1fr))]",
          "md:max-lg:*:last:col-span-full lg:*:col-span-2 lg:*:nth-[n+4]:col-span-3",
        )}
      >
        {children}
      </div>
    );
  }
  if (count === 3 || count === 6) {
    return (
      <Grid3 className={cn("max-md:grid-cols-[minmax(0,1fr)]", count === 3 && oddLast && "md:max-lg:*:last:col-span-full")}>
        {children}
      </Grid3>
    );
  }
  return <Grid4>{children}</Grid4>;
}

/** Reference .card.card-pad.card-stack.lift: badge, title, line, then a link or button pinned to the bottom. */
export function StackCard({
  icon,
  title,
  text,
  children,
  className,
}: {
  icon: string | null;
  title: string;
  text: string;
  children?: ReactNode;
  className?: string;
}) {
  return (
    <Card pad lift asChild>
      <article className={cn("flex flex-col gap-4 min-w-0 [&>a:last-child]:mt-auto", className)}>
        {icon && (
          <IconBadge>
            <SectionIcon name={icon} className={iconSize.xl} />
          </IconBadge>
        )}
        <h3 className="type-h4">{title}</h3>
        <p className="text-text-secondary">{text}</p>
        {children}
      </article>
    </Card>
  );
}

/** Reference .strip: a heading and line beside a primary button. */
export function StripBox({
  heading,
  text,
  button,
  as: Heading = "h3",
  className,
}: {
  heading: string;
  text: string | null;
  button: NavLink;
  as?: "h2" | "h3";
  className?: string;
}) {
  return (
    <div
      className={cn(
        "flex justify-between items-center gap-6 p-8 rounded-xl bg-primary-subtle",
        "border-(length:--border-width) border-solid border-primary-soft",
        "max-md:flex-col max-md:items-start max-md:p-5",
        className,
      )}
    >
      <div className="flex flex-col gap-3">
        <Heading className="type-h4">{heading}</Heading>
        {text && <p className="text-text-secondary">{text}</p>}
      </div>
      <ArrowButton link={button} />
    </div>
  );
}

/** A button link with the reference's trailing arrow (primary) or none (secondary). */
export function ArrowButton({
  link,
  variant = "primary",
  block = false,
  className,
}: {
  link: NavLink;
  variant?: "primary" | "secondary";
  block?: boolean;
  className?: string;
}) {
  return (
    <Button asChild variant={variant} block={block} className={className}>
      <Link href={link.href}>
        {link.label}
        {variant === "primary" && <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />}
      </Link>
    </Button>
  );
}

/** Reference .split: a heading stack beside a panel; `top` aligns them at the top (.split-top). */
export function Split({ top = false, children }: { top?: boolean; children: ReactNode }) {
  return (
    <div
      className={cn(
        "grid grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)] gap-12",
        top ? "items-start" : "items-center",
        "max-lg:grid-cols-[minmax(0,1fr)] max-lg:gap-8",
      )}
    >
      {children}
    </div>
  );
}

/** The heading stack of a .split or .faq-split: eyebrow, h2, intro, then extras (a button, paragraphs). */
export function SplitHead({ anchor, head, children }: { anchor: string; head: HeadFields; children?: ReactNode }) {
  return (
    <div className="flex flex-col gap-3 [&>a]:self-start">
      {head.eyebrow && <Eyebrow>{head.eyebrow}</Eyebrow>}
      <h2 id={`${anchor}-h`} className="type-h2">
        {head.heading}
      </h2>
      {head.intro && <p className="text-text-secondary">{head.intro}</p>}
      {children}
    </div>
  );
}

/** Process steps numbered by position (template chrome: "01"–"06"). */
export function ProcessSection({ section, stepTitle = false }: { section: SubServiceSectionProcess; stepTitle?: boolean }) {
  return (
    <HeadedSection anchor={section.anchor} head={asHead(section)}>
      <ProcessSteps
        steps={section.steps.map((s, i) => ({ number: String(i + 1).padStart(2, "0"), title: s.title, text: s.line }))}
        stepTitle={stepTitle}
      />
    </HeadedSection>
  );
}

/** Reference engagement models: icon cards with ticks and a "Discuss this model" button to Contact. */
export function EngagementSection({ section, ctaHref = CONTACT_PATH }: { section: SubServiceSectionEngagement; ctaHref?: string }) {
  if (!section.items.length) return null;
  return (
    <HeadedSection anchor={section.anchor} head={asHead(section)}>
      <CardGrid count={section.items.length}>
        {section.items.map((item) => (
          <StackCard key={item.title} icon={item.icon} title={item.title} text={item.bestFor}>
            {item.points.length > 0 && <CheckList items={item.points} />}
            <ArrowButton link={{ label: item.buttonLabel, href: ctaHref }} variant="secondary" block className="mt-auto" />
          </StackCard>
        ))}
      </CardGrid>
    </HeadedSection>
  );
}

/** Reference .tech-grid of .tech-tile: a two-letter mark, the tool and its role. */
export function TechnologySection({ section }: { section: SubServiceSectionTechnology | SubServiceSectionTools }) {
  return (
    <HeadedSection anchor={section.anchor} head={asHead(section)}>
      <ul
        role="list"
        className={cn(
          "grid grid-cols-[repeat(4,minmax(0,1fr))] gap-4 list-none m-0 p-0",
          "max-xl:grid-cols-[repeat(3,minmax(0,1fr))] max-md:grid-cols-[repeat(2,minmax(0,1fr))] max-md:gap-3",
        )}
      >
        {section.items.map((item) => (
          <Card key={item.name} lift asChild>
            <li className="flex items-center gap-3 p-4 min-w-0 max-md:p-3">
              <span
                aria-hidden="true"
                className={cn(
                  "flex-none grid place-items-center size-(--size-icon-badge-sm) rounded-md bg-primary-subtle text-primary",
                  "font-display font-bold text-(length:--font-size-small) tracking-[.02em] max-md:size-(--size-step-dot)",
                )}
              >
                {item.code}
              </span>
              <span className="flex flex-col min-w-0">
                <strong className="wrap-anywhere">{item.name}</strong>
                <span className="text-small text-text-secondary">{item.role}</span>
              </span>
            </li>
          </Card>
        ))}
      </ul>
    </HeadedSection>
  );
}

/** Reference .feature-grid of .feature-tile: small badge, title and line. */
export function FeaturesSection({ section }: { section: SubServiceSectionFeatures }) {
  return (
    <HeadedSection anchor={section.anchor} head={asHead(section)}>
      <ul
        role="list"
        className={cn(
          "grid grid-cols-[repeat(4,minmax(0,1fr))] gap-x-6 gap-y-8 list-none m-0 p-0",
          "max-xl:grid-cols-[repeat(2,minmax(0,1fr))] max-sm:grid-cols-[minmax(0,1fr)]",
        )}
      >
        {section.items.map((item) => (
          <li key={item.title} className="flex flex-col gap-3 min-w-0">
            <IconBadge className="size-10">
              <SectionIcon name={item.icon} className={iconSize.md} />
            </IconBadge>
            <span className="flex flex-col gap-1">
              <strong>{item.title}</strong>
              <span className="text-small text-text-secondary">{item.line}</span>
            </span>
          </li>
        ))}
      </ul>
    </HeadedSection>
  );
}

/**
 * Reference related services. Items with a link label are icon cards (the sub-service template names the
 * link for screen readers: "Learn more about <name>"); items without one are whole-tile links (.rel-grid).
 */
export function RelatedSection({ section, oddLast = true, namedLinks = false }: { section: SubServiceSectionRelated; oddLast?: boolean; namedLinks?: boolean }) {
  if (!section.items.length) return null;
  const tiles = section.items.every((item) => item.linkLabel === null);
  return (
    <HeadedSection anchor={section.anchor} head={asHead(section)}>
      {tiles ? (
        <ul
          role="list"
          className={cn(
            "grid gap-4 list-none m-0 p-0",
            // Reference: five tiles sit in one row of five; six sit in two rows of three.
            section.items.length === 5 ? "grid-cols-[repeat(5,minmax(0,1fr))]" : "grid-cols-[repeat(3,minmax(0,1fr))]",
            "max-xl:grid-cols-[repeat(3,minmax(0,1fr))] max-md:grid-cols-[minmax(0,1fr)]",
          )}
        >
          {section.items.map((item) => (
            <li key={item.href} className="flex min-w-0">
              <Card lift asChild>
                <Link
                  href={item.href}
                  className={cn(
                    "flex-1 flex items-start gap-3 p-4 min-w-0 text-inherit no-underline max-md:p-3",
                    "focus-visible:outline-none focus-visible:shadow-focus",
                  )}
                >
                  <IconBadge className="size-10">
                    <SectionIcon name={item.icon} className={iconSize.md} />
                  </IconBadge>
                  <span className="flex flex-col min-w-0">
                    <strong className="wrap-anywhere">{item.name}</strong>
                    <span className="text-small text-text-secondary">{item.line}</span>
                  </span>
                </Link>
              </Card>
            </li>
          ))}
        </ul>
      ) : (
        <CardGrid count={section.items.length} oddLast={oddLast}>
          {section.items.map((item) => (
            <StackCard key={item.href} icon={item.icon} title={item.name} text={item.line}>
              <TextLink href={item.href} ariaLabel={namedLinks ? `${item.linkLabel} about ${item.name}` : undefined}>
                {item.linkLabel}
              </TextLink>
            </StackCard>
          ))}
        </CardGrid>
      )}
    </HeadedSection>
  );
}

/** Reference .faq-split: the sticky heading stack (with its button) beside the questions. */
export function FaqSplit({ anchor, head, button, items }: { anchor: string; head: HeadFields; button: NavLink | null; items: FaqItem[] }) {
  return (
    <SvcSection anchor={anchor}>
      <div
        className={cn(
          "grid grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)] gap-12 items-start",
          "max-lg:grid-cols-[minmax(0,1fr)] max-lg:gap-8",
        )}
      >
        <div className="lg:sticky lg:top-[calc(var(--header-height)_+_var(--space-6))]">
          <SplitHead anchor={anchor} head={head}>
            {button && <ArrowButton link={button} variant="secondary" />}
          </SplitHead>
        </div>
        <Faq items={items.map((item, i) => ({ id: `faq-${i + 1}`, question: item.question, answer: item.answer }))} />
      </div>
    </SvcSection>
  );
}

/** Reference .card.standards: heading stack beside four figures. */
export function StandardsCard({
  anchor,
  head,
  stats,
}: {
  anchor: string | null;
  head: HeadFields;
  stats: { value: string; label: string }[];
}) {
  // The sub-service standards card has no anchor; its heading is #standards-h.
  const headingId = anchor ? `${anchor}-h` : "standards-h";
  const card = (
    <Card pad className="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-8 items-center max-xl:grid-cols-[minmax(0,1fr)]">
      <div className="flex flex-col gap-3">
        {head.eyebrow && <Eyebrow>{head.eyebrow}</Eyebrow>}
        <h2 id={headingId} className="type-h3">
          {head.heading}
        </h2>
        {head.intro && <p className="text-small text-text-secondary">{head.intro}</p>}
      </div>
      <div className="grid grid-cols-[repeat(4,minmax(0,1fr))] gap-6 max-lg:grid-cols-[repeat(2,minmax(0,1fr))]">
        {stats.map((s, i) => (
          <Stat key={i} value={<span className="whitespace-nowrap">{s.value}</span>} label={s.label} />
        ))}
      </div>
    </Card>
  );
  return (
    <SvcSection anchor={anchor} labelledBy={headingId}>
      {card}
    </SvcSection>
  );
}

/** Reference .m-sticky-cta: the hero's primary button pinned to the bottom on phones (CSS only). */
export function MobileStickyCta({ button }: { button: NavLink | undefined }) {
  if (!button) return null;
  return (
    <div
      className={cn(
        "hidden max-md:block sticky bottom-0 z-30 py-3 px-(--gutter-mobile) bg-surface-card",
        "border-0 border-t-(length:--border-width) border-solid border-border-subtle shadow-raised",
      )}
    >
      <ArrowButton link={button} block />
    </div>
  );
}

export type OfferCardData = {
  tag: string;
  heading: string;
  bestFor: string | null;
  includes: string | null;
  timeline: string | null;
  pricing: string | null;
  labels: { includes: string | null; timeline: string | null; pricing: string | null };
};

/** Reference .offer-card: tag, heading and fit in the tinted head; key facts and a secondary button below. */
export function OfferCard({ card, button }: { card: OfferCardData; button: NavLink }) {
  const facts = [
    { label: card.labels.includes, value: card.includes },
    { label: card.labels.timeline, value: card.timeline },
    { label: card.labels.pricing, value: card.pricing },
  ].filter((f): f is { label: string; value: string } => Boolean(f.label && f.value));
  return (
    <article
      className={cn(
        "overflow-hidden rounded-xl bg-surface-card",
        "border-(length:--border-width-control) border-solid border-primary-border",
      )}
    >
      <div className="px-5 pt-5 pb-4 bg-primary-subtle border-0 border-b-(length:--border-width) border-solid border-primary-soft">
        <Tag>{card.tag}</Tag>
        <h3 className="type-h3">{card.heading}</h3>
        {card.bestFor && <p className="text-small text-text-secondary">{card.bestFor}</p>}
      </div>
      <div className="flex flex-col gap-4 p-5">
        {facts.length > 0 && (
          // The reference .kv keeps the browser's default dl margins (1em above and below).
          <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 mx-0 my-[1em] text-(length:--font-size-small)">
            {facts.map((f) => (
              <div key={f.label} className="contents">
                <dt className="text-text-secondary">{f.label}</dt>
                <dd className="m-0 font-semibold">{f.value}</dd>
              </div>
            ))}
          </dl>
        )}
        <ArrowButton link={button} variant="secondary" block />
      </div>
    </article>
  );
}
