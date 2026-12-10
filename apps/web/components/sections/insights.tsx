import type { Insight, InsightList } from "@gigastack/api-client";
import { Calendar, Newspaper } from "lucide-react";
import { Suspense } from "react";
import { BlockRenderer, tocFromBlocks } from "@/components/blocks/block-renderer";
import { Breadcrumbs, Container, Eyebrow, ICON_STROKE, iconSize, Section } from "@/components/ui";
import type { TopicLabels } from "@/lib/insight-filter";
import { cn } from "@/lib/utils";
import { ServicePillarCard, shortDate } from "./cards";
import { InsightFilter, InsightFilterView } from "./insight-filter";
import { PageIntro } from "./legal";
import { PageToc } from "./page-toc";
import { CmsImage, EmptyState, Grid3, TextLink } from "./primitives";

/**
 * reference/website insights: the intro, the topic chips and the cards, or the designed empty state
 * (#insight-empty, no chips) when nothing is published. The prerendered page shows every card; the
 * chips filter by ?topic= in the browser (FR-W05, NFR-02).
 */
export function InsightsHubPage({ list, labels }: { list: InsightList; labels: TopicLabels }) {
  const { hub, items, topics } = list;
  const props = { items, topics, labels, filterLabel: hub.filterLabel, allTopicsLabel: hub.allTopicsLabel };
  return (
    <>
      <PageIntro crumbs={[...hub.breadcrumb, { label: hub.title }]} title={hub.headline} eyebrow={hub.eyebrow}>
        {hub.lead && <p className="m-0 text-body-lg text-text-secondary">{hub.lead}</p>}
      </PageIntro>
      {items.length > 0 ? (
        <Suspense fallback={<InsightFilterView {...props} choice="all" />}>
          <InsightFilter {...props} />
        </Suspense>
      ) : (
        <Section id="insight-empty">
          <Container>
            <EmptyState
              icon={<Newspaper className={iconSize.xl} strokeWidth={ICON_STROKE} aria-hidden="true" />}
              heading={hub.empty.heading}
              text={hub.empty.text}
            >
              {hub.empty.link && <TextLink href={hub.empty.link.href}>{hub.empty.link.label}</TextLink>}
            </EmptyState>
          </Container>
        </Section>
      )}
    </>
  );
}

/**
 * reference/website insight-<slug>: intro with the topic eyebrow and meta line, the featured image, the
 * body beside the "On this page" rail (from the heading blocks), and the related service.
 */
export function InsightArticle({ insight, labels }: { insight: Insight; labels: TopicLabels }) {
  const toc = tocFromBlocks(insight.blocks);
  const meta = [shortDate(insight.publishedOn), `${insight.readTimeMinutes} min read`, insight.author].filter(Boolean);
  return (
    <>
      <section className="pt-12 pb-4 max-md:pt-6 max-md:pb-0">
        <Container>
          <div className="flex flex-col gap-4 max-w-section-head">
            <Breadcrumbs items={[...insight.breadcrumb, { label: insight.name }]} />
            <Eyebrow>{labels[insight.topic]}</Eyebrow>
            <h1 className="type-h1 max-md:wrap-anywhere">{insight.title}</h1>
            <div className="flex gap-2 items-center text-(length:--font-size-caption) text-text-secondary">
              <Calendar className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
              {meta.join(" · ")}
            </div>
          </div>
        </Container>
      </section>
      <Section>
        <Container>
          <CmsImage
            media={insight.featuredImage}
            priority
            sizes="(max-width: 1279.98px) 100vw, 1200px"
            className="aspect-[16/9]"
          />
        </Container>
      </Section>
      <Section>
        <Container>
          <div
            className={cn(
              "grid grid-cols-[minmax(0,var(--width-reading))_var(--width-rail)] gap-16 justify-between items-start",
              "max-xl:gap-10 max-lg:grid-cols-[minmax(0,1fr)]",
            )}
          >
            <BlockRenderer blocks={insight.blocks} />
            {toc.length > 0 && <PageToc items={toc} />}
          </div>
        </Container>
      </Section>
      {insight.relatedService && (
        <Section>
          <Container>
            <div className="flex flex-col gap-3">
              <Eyebrow>{insight.labels.relatedService}</Eyebrow>
              <Grid3>
                <ServicePillarCard card={insight.relatedService} />
              </Grid3>
            </div>
          </Container>
        </Section>
      )}
    </>
  );
}
