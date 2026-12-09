import type { CaseStudy, CaseStudyList } from "@gigastack/api-client";
import { ArrowRight, Briefcase } from "lucide-react";
import Link from "next/link";
import type { ReactNode } from "react";
import { BlockRenderer } from "@/components/blocks/block-renderer";
import {
  Breadcrumbs, Button, Card, Chip, Chips, Container, Eyebrow, ICON_STROKE, iconSize, Section, Stat, Stats, Tag,
} from "@/components/ui";
import { cn } from "@/lib/utils";
import { CaseRow } from "./cards";
import { PageIntro } from "./legal";
import { CmsImage, EmptyState } from "./primitives";

/** Reference .split-2: two equal columns, one below 768px. */
const SPLIT_2 = "grid grid-cols-2 gap-16 items-start max-xl:gap-10 max-md:grid-cols-[minmax(0,1fr)]";
// The reference's phone gap (space-8) loses to its later 1099px rule (space-10), so phones keep gap-10.

/**
 * reference/website case-studies: the intro, one row per published case study (alternating sides), or
 * the designed empty state (#case-empty) when nothing is published. The list has no filter UI: the
 * reference has none (W4 decision 2).
 */
export function CaseStudiesHubPage({ list }: { list: CaseStudyList }) {
  const { hub, items } = list;
  return (
    <>
      <PageIntro crumbs={[...hub.breadcrumb, { label: hub.title }]} title={hub.headline} eyebrow={hub.eyebrow}>
        {hub.lead && <p className="m-0 text-body-lg text-text-secondary">{hub.lead}</p>}
      </PageIntro>
      {items.length > 0 ? (
        <Section id="case-list">
          <Container>
            {items.map((item, i) => (
              <CaseRow key={item.slug} card={item} flipped={i % 2 === 1} anchor={item.slug} priority={i === 0} />
            ))}
          </Container>
        </Section>
      ) : (
        <Section id="case-empty">
          <Container>
            <EmptyState
              icon={<Briefcase className={iconSize.xl} strokeWidth={ICON_STROKE} aria-hidden="true" />}
              heading={hub.empty.heading}
              text={hub.empty.text}
            >
              {hub.empty.buttons.length > 0 && (
                <div className="flex justify-center gap-3 mt-3 max-md:flex-col">
                  {hub.empty.buttons.map((button, i, all) => {
                    // Reference: the last button is the primary one, with the arrow.
                    const primary = i === all.length - 1;
                    return (
                      <Button key={button.href} asChild variant={primary ? "primary" : "secondary"} className="max-md:w-full">
                        <Link href={button.href}>
                          {button.label}
                          {primary && <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />}
                        </Link>
                      </Button>
                    );
                  })}
                </div>
              )}
            </EmptyState>
          </Container>
        </Section>
      )}
    </>
  );
}

function Meta({ label, value }: { label: string; value: string }) {
  return (
    <div data-meta className="flex flex-col gap-1">
      <span className="text-(length:--font-size-caption) text-text-secondary">{label}</span>
      <span className="font-semibold text-(length:--font-size-small)">{value}</span>
    </div>
  );
}

function Stack({ children, className }: { children: ReactNode; className?: string }) {
  return <div className={cn("flex flex-col gap-3", className)}>{children}</div>;
}

/**
 * reference/website case-study-<slug>: intro with the sample tag and meta row, the featured image, the
 * story (context, challenge, solution), verified results, gallery, body blocks, services used and the
 * next case study.
 */
export function CaseStudyArticle({ study }: { study: CaseStudy }) {
  const { labels } = study;
  return (
    <>
      <section className="pt-12 pb-4 max-md:pt-6 max-md:pb-0">
        <Container>
          <div className="flex flex-col gap-4 max-w-section-head">
            <Breadcrumbs items={[...study.breadcrumb, { label: study.name }]} />
            {study.sample && study.sampleLabel && (
              <Tag variant="sample">
                {study.sampleLabel}
              </Tag>
            )}
            <Eyebrow>{study.industry}</Eyebrow>
            <h1 className="type-h1 max-md:wrap-anywhere">{study.title}</h1>
            <div
              className={cn(
                "flex gap-10 pt-5 border-0 border-t-(length:--border-width) border-solid border-border-subtle",
                "max-md:flex-col max-md:gap-3",
              )}
            >
              <Meta label={labels.industry} value={study.industry} />
              <Meta label={labels.services} value={study.services.map((s) => s.name).join(" + ")} />
              {study.timeline && <Meta label={labels.timeline} value={study.timeline} />}
            </div>
          </div>
        </Container>
      </section>
      <Section>
        <Container>
          <CmsImage media={study.featuredImage} priority sizes="(max-width: 1279.98px) 100vw, 1200px" className="aspect-[16/9]" />
        </Container>
      </Section>
      <Section>
        <Container>
          <Stack className="max-w-(--width-reading)">
            <Eyebrow>{labels.context}</Eyebrow>
            <p className="m-0 text-body-lg text-text-secondary">{study.context}</p>
          </Stack>
        </Container>
      </Section>
      <Section>
        <Container>
          <div className={SPLIT_2}>
            {[
              [labels.challenge, study.challenge],
              [labels.solution, study.solution],
            ].map(([label, part]) => {
              const story = part as CaseStudy["challenge"];
              return (
                <Stack key={label as string}>
                  <Eyebrow>{label as string}</Eyebrow>
                  <h2 className="type-h3">{story.heading}</h2>
                  <p className="text-text-secondary">{story.text}</p>
                </Stack>
              );
            })}
          </div>
        </Container>
      </Section>
      <Section>
        <Container>
          <Stack>
            <Eyebrow>{labels.results}</Eyebrow>
            <h2 className="type-h2">{study.resultsHeading}</h2>
            <Stats>
              {study.results.map((r, i) => (
                <Stat key={i} value={r.value} label={r.label} />
              ))}
            </Stats>
          </Stack>
        </Container>
      </Section>
      {study.gallery.length > 0 && (
        <Section>
          <Container>
            <div className="grid grid-cols-2 gap-6 max-md:grid-cols-[minmax(0,1fr)]">
              {study.gallery.map((m, i) => (
                <CmsImage key={i} media={m} sizes="(max-width: 767.98px) 100vw, 588px" className="aspect-[4/3]" />
              ))}
            </div>
          </Container>
        </Section>
      )}
      {study.blocks.length > 0 && (
        <Section>
          <Container>
            <BlockRenderer blocks={study.blocks} className="max-w-(--width-reading)" />
          </Container>
        </Section>
      )}
      <Section>
        <Container>
          <Stack>
            <Eyebrow>{labels.servicesUsed}</Eyebrow>
            <Chips data-services-used>
              {study.services.map((s) => (
                <Chip key={s.slug} href={s.href}>
                  {s.name}
                  <ArrowRight strokeWidth={ICON_STROKE} aria-hidden="true" />
                </Chip>
              ))}
            </Chips>
          </Stack>
        </Container>
      </Section>
      {study.next && (
        <Section>
          <Container>
            <Card asChild lift>
              <Link
                href={study.next.href}
                className={cn(
                  "flex justify-between items-center gap-6 p-6 text-inherit no-underline",
                  "focus-visible:outline-none focus-visible:shadow-focus",
                  "max-md:flex-col max-md:items-start max-md:p-5",
                )}
              >
                <span className="flex flex-col gap-3">
                  <Eyebrow>{labels.nextCaseStudy}</Eyebrow>
                  <span className="type-h4">{study.next.title}</span>
                </span>
                <span className="inline-flex items-center gap-1 text-primary font-semibold">
                  {labels.readNext}
                  <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
                </span>
              </Link>
            </Card>
          </Container>
        </Section>
      )}
    </>
  );
}
