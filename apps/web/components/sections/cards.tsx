import type { CaseStudyCard, InsightCard, ServiceCard, WhyPoint } from "@gigastack/api-client";
import { Calendar } from "lucide-react";
import { PILLAR_ICON_COMPONENTS } from "@/components/shell/icons";
import { Card, ICON_STROKE, iconSize, Stat, Stats, Tag } from "@/components/ui";
import { pillarIcon } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { CmsImage, IconBadge, TextLink } from "./primitives";

/**
 * Reference .service-card and .insight-card: the whole card is the link's hit area (the link's ::after
 * covers it), raised on hover, with the focus ring on the card.
 */
const LINKED_CARD = [
  "relative hover:shadow-raised hover:border-primary-border",
  "focus-within:shadow-[var(--shadow-raised),var(--focus-ring)]",
].join(" ");
const STRETCHED_LINK = "after:content-[''] after:absolute after:inset-0 after:rounded-[inherit] focus-visible:shadow-none";

/** Months as the reference prints them ("21 Sep 2026"; Intl's en-GB "Sept" would differ). */
const MONTHS = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

/** "14 Oct 2026" from YYYY-MM-DD (template chrome: the insight meta line). */
export function shortDate(date: string): string {
  const [y = 0, m = 1, d = 0] = date.split("-").map(Number);
  return `${d} ${MONTHS[m - 1]} ${y}`;
}

/** Reference home .svc5: a pillar card with its icon, summary and "Explore service" link. */
export function ServicePillarCard({ card }: { card: ServiceCard }) {
  const key = pillarIcon(card.href);
  const Icon = key ? PILLAR_ICON_COMPONENTS[key] : null;
  return (
    <Card pad asChild className={LINKED_CARD}>
      <article>
        <div className="flex flex-col gap-4">
          {Icon && (
            <IconBadge>
              <Icon className={iconSize.xl} />
            </IconBadge>
          )}
          <h3 className="type-h4">{card.name}</h3>
          <p className="text-text-secondary">{card.summary}</p>
          <TextLink href={card.href} className={STRETCHED_LINK}>
            {card.linkLabel}
          </TextLink>
        </div>
      </article>
    </Card>
  );
}

/**
 * Reference home .grid-3.svc5: three cards then two wide ones from 900px, two columns with the last
 * full width from 768px, one column on phones.
 */
export function ServicePillarGrid({ cards }: { cards: ServiceCard[] }) {
  return (
    <div
      className={cn(
        "grid gap-6 grid-cols-[minmax(0,1fr)] md:grid-cols-[repeat(2,minmax(0,1fr))] lg:grid-cols-[repeat(6,minmax(0,1fr))]",
        "md:max-lg:*:last:col-span-full lg:*:col-span-2 lg:*:nth-[n+4]:col-span-3",
      )}
    >
      {cards.map((card) => (
        <ServicePillarCard key={card.href} card={card} />
      ))}
    </div>
  );
}

/**
 * Reference home #why-gigastack .grid-4: the "Why Gigastack" points as plain cards (no link), four columns,
 * two below 1100px, one on phones.
 */
export function WhyPointGrid({ points }: { points: WhyPoint[] }) {
  return (
    <div className="grid gap-6 grid-cols-4 max-xl:grid-cols-[repeat(2,minmax(0,1fr))] max-md:grid-cols-[minmax(0,1fr)]">
      {points.map((point, i) => (
        <Card key={i} pad asChild>
          <article>
            <div className="flex flex-col gap-3">
              <h3 className="type-h4">{point.title}</h3>
              <p className="text-text-secondary">{point.line}</p>
            </div>
          </article>
        </Card>
      ))}
    </div>
  );
}

/** Reference .case-row: image beside the story, alternate rows flipped from 900px. */
export function CaseRow({
  card,
  flipped = false,
  anchor,
  priority = false,
}: {
  card: CaseStudyCard;
  flipped?: boolean;
  /** The case-study list's article id (reference article.case-row#<slug>, labelled by its title). */
  anchor?: string;
  priority?: boolean;
}) {
  const Root = anchor ? "article" : "div";
  return (
    <Root
      id={anchor}
      aria-labelledby={anchor ? `${anchor}-t` : undefined}
      className={cn(
        "grid grid-cols-2 gap-16 items-center py-10 border-0 border-t-(length:--border-width) border-solid border-border-subtle",
        "max-lg:grid-cols-[minmax(0,1fr)] max-lg:gap-6 max-md:py-8",
        anchor && "scroll-mt-[calc(var(--header-height)_+_var(--space-6))]",
      )}
    >
      <CmsImage
        media={card.image}
        priority={priority}
        sizes="(max-width: 899.98px) 100vw, 568px"
        className={cn("aspect-[16/10]", flipped && "lg:order-2")}
      />
      <div className="flex flex-col gap-3">
        {card.sampleLabel && <Tag variant="sample">{card.sampleLabel}</Tag>}
        {card.eyebrow && (
          <span className="text-(length:--font-size-caption) font-semibold tracking-eyebrow uppercase text-primary-hover">
            {card.eyebrow}
          </span>
        )}
        <h3 id={anchor ? `${anchor}-t` : undefined} className="type-h3">
          {card.title}
        </h3>
        <p className="text-text-secondary">{card.summary}</p>
        {card.stats.length > 0 && (
          <Stats>
            {card.stats.map((stat, i) => (
              <Stat key={i} value={stat.value} label={stat.label} />
            ))}
          </Stats>
        )}
        <TextLink href={card.href}>{card.linkLabel}</TextLink>
      </div>
    </Root>
  );
}

/** Reference .insight-card: 16:9 image, date and read time, title and "Read article". */
export function InsightSummaryCard({
  card,
  topic,
  hidden,
}: {
  card: InsightCard;
  /** The list page's data-topic (the topic filter shows and hides cards by it). */
  topic?: string;
  hidden?: boolean;
}) {
  return (
    <Card asChild className={cn(LINKED_CARD, "[&[hidden]]:hidden")}>
      <article data-topic={topic} hidden={hidden}>
        <CmsImage
          media={card.image}
          sizes="(max-width: 767.98px) 100vw, (max-width: 899.98px) 50vw, 384px"
          className="aspect-[16/9] rounded-b-none"
        />
        <div className="flex flex-col gap-3 p-6">
          <div className="flex gap-2 items-center text-(length:--font-size-caption) text-text-secondary">
            <Calendar className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
            {shortDate(card.publishedOn)} · {card.readTimeMinutes} min read
          </div>
          <h3 className="type-h4">{card.title}</h3>
          <TextLink href={card.href} className={STRETCHED_LINK}>
            {card.linkLabel}
          </TextLink>
        </div>
      </article>
    </Card>
  );
}
