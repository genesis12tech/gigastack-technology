import type { ServicesHub, ServiceSummary } from "@gigastack/api-client";
import Link from "next/link";
import { PILLAR_ICON_COMPONENTS } from "@/components/shell/icons";
import { Card, Container, iconSize, Section, Tag } from "@/components/ui";
import { pillarIcon } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { PageIntro } from "./legal";
import { CheckList, CmsImage, Grid3, IconBadge, SectionHead, TextLink } from "./primitives";
import { StripBox } from "./service-sections";

type Featured = ServicesHub["featured"][number];
type Category = ServicesHub["catalogue"]["categories"][number];

/** Reference .service-card: whole card is the link's hit area, raised on hover, ring on focus-within. */
const LINKED_CARD = [
  "relative hover:shadow-raised hover:border-primary-border",
  "focus-within:shadow-[var(--shadow-raised),var(--focus-ring)]",
].join(" ");
const STRETCHED_LINK = "after:content-[''] after:absolute after:inset-0 after:rounded-[inherit] focus-visible:shadow-none";

function PillarBadge({ href }: { href: string }) {
  const key = pillarIcon(href);
  const Icon = key ? PILLAR_ICON_COMPONENTS[key] : null;
  return Icon ? (
    <IconBadge>
      <Icon className={iconSize.xl} />
    </IconBadge>
  ) : null;
}

/** Reference .service-card-lg: image, icon, name, summary, ticks, matching offers and the link. */
function FeaturedCard({ card }: { card: Featured }) {
  return (
    <Card asChild className={cn(LINKED_CARD, "overflow-hidden flex flex-col")}>
      <article>
        <CmsImage
          media={card.image}
          sizes="(max-width: 899.98px) 50vw, 384px"
          className="aspect-[16/10] rounded-b-none"
        />
        <div className="flex flex-col gap-4 flex-1 p-8 max-md:p-5">
          <PillarBadge href={card.link.href} />
          <h2 className="type-h3">{card.name}</h2>
          <p className="text-text-secondary">{card.summary}</p>
          {card.points.length > 0 && <CheckList items={card.points} />}
          {card.offers.length > 0 && (
            <div
              className={cn(
                "flex items-center gap-2 mt-auto pt-4 text-(length:--font-size-small) text-text-secondary",
                "border-0 border-t-(length:--border-width) border-solid border-border-subtle",
              )}
            >
              {card.offerLabel}
              {card.offers.map((offer) => (
                <Tag key={offer} variant="offer">
                  {offer}
                </Tag>
              ))}
            </div>
          )}
          <TextLink href={card.link.href} className={STRETCHED_LINK}>
            {card.link.label}
          </TextLink>
        </div>
      </article>
    </Card>
  );
}

/**
 * The catalogue's items are names only; each links to its pillar's sub-service at the same position
 * when the counts agree (the reference links every item; W3 gate flag), otherwise it is plain text.
 */
function itemLinks(category: Category, pillars: ServiceSummary[]): (string | null)[] {
  const subs = pillars.find((p) => p.slug === category.slug)?.subServices ?? [];
  return category.items.map((_, i) => (subs.length === category.items.length ? (subs[i]?.href ?? null) : null));
}

/** Reference .svc-cat: icon and count, name, description, the linked services and "Explore …". */
function CategoryCard({ category, pillars }: { category: Category; pillars: ServiceSummary[] }) {
  const links = itemLinks(category, pillars);
  const headingId = `${category.slug}-h`;
  return (
    <Card pad asChild>
      <article
        id={category.slug}
        aria-labelledby={headingId}
        className={cn(
          "flex flex-col gap-4 min-w-0 scroll-mt-[calc(var(--header-height)_+_var(--space-6))]",
          "transition-[border-color,box-shadow,transform] hover:border-primary hover:shadow-raised hover:[transform:translateY(-2px)]",
          "motion-reduce:transition-none motion-reduce:hover:transform-none",
        )}
      >
        <div className="flex items-start justify-between gap-4">
          <PillarBadge href={category.link.href} />
          <Tag className="flex-none">{category.countLabel}</Tag>
        </div>
        <h3 id={headingId} className="type-h3">
          {category.name}
        </h3>
        <p className="text-text-secondary">{category.description}</p>
        <CheckList
          className={cn(
            "grid grid-cols-[repeat(2,minmax(0,1fr))] gap-x-6 gap-y-3 pt-4 max-sm:grid-cols-[minmax(0,1fr)]",
            "border-0 border-t-(length:--border-width) border-solid border-border-subtle",
          )}
          items={category.items.map((item, i) => {
            const href = links[i];
            return href ? (
              <Link
                href={href}
                className={cn(
                  "text-primary font-semibold underline decoration-primary-border underline-offset-[3px]",
                  "hover:decoration-current focus-visible:outline-none focus-visible:shadow-focus focus-visible:rounded-sm",
                )}
              >
                {item}
              </Link>
            ) : (
              item
            );
          })}
        />
        <TextLink href={category.link.href} className="mt-auto pt-2">
          {category.link.label}
        </TextLink>
      </article>
    </Card>
  );
}

/** Reference .strip: "Not sure which?" beside a primary button. */
export function Strip({ strip }: { strip: ServicesHub["strip"] }) {
  return (
    <Section>
      <Container>
        <StripBox as="h2" heading={strip.heading} text={strip.text} button={strip.button} />
      </Container>
    </Section>
  );
}

/** reference/website services: intro, featured pillars, the full catalogue and the strip. */
export function ServicesHubPage({ hub, pillars }: { hub: ServicesHub; pillars: ServiceSummary[] }) {
  return (
    <>
      <PageIntro crumbs={[...hub.breadcrumb, { label: hub.title }]} title={hub.hero.headline} eyebrow={hub.hero.eyebrow}>
        {hub.hero.lead && <p className="text-body-lg text-text-secondary">{hub.hero.lead}</p>}
      </PageIntro>
      {hub.featured.length > 0 && (
        <Section>
          <Container>
            <Grid3>
              {hub.featured.map((card) => (
                <FeaturedCard key={card.link.href} card={card} />
              ))}
            </Grid3>
          </Container>
        </Section>
      )}
      <Section aria-labelledby="all-services-h">
        <Container>
          <SectionHead head={hub.catalogue.head} id="all-services-h" />
          <div className="grid grid-cols-[repeat(2,minmax(0,1fr))] gap-6 max-lg:grid-cols-[minmax(0,1fr)]">
            {hub.catalogue.categories.map((category) => (
              <CategoryCard key={category.slug} category={category} pillars={pillars} />
            ))}
          </div>
        </Container>
      </Section>
      <Strip strip={hub.strip} />
    </>
  );
}
