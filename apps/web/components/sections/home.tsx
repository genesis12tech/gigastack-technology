import type { HomePage, Settings } from "@gigastack/api-client";
import type { ReactNode } from "react";
import { Container, Section } from "@/components/ui";
import { cn } from "@/lib/utils";
import { CaseRow, InsightSummaryCard, ServicePillarGrid, WhyPointGrid } from "./cards";
import { CmsImage, Grid3, PageHero, ProcessSteps, SectionHead } from "./primitives";

type HomeSettings = Settings["homepage"];
type SectionKey = keyof HomePage["sectionHeads"];
type Background = HomeSettings["sections"][number]["background"];

/** The reference's section ids; the hero's "See how we work" button links to #how-we-work. */
export const HOME_SECTION_IDS: Record<SectionKey, string> = {
  services: "services",
  why: "why-gigastack",
  process: "how-we-work",
  work: "work",
  insights: "insights",
};

/** Settings.homepage.sections[].background. */
export const SECTION_BACKGROUNDS: Record<Background, string> = {
  default: "",
  sunken: "bg-surface-sunken",
  brand: "bg-gradient-wash",
  dark: "bg-surface-inverse text-text-inverse",
};

/**
 * The hero media from Settings.homepage.hero: `image` shows the image beside the text (the reference),
 * `video` a muted loop in its place, `wash` and `dark` no media (`dark` on the inverse surface).
 */
function heroMedia(hero: HomeSettings["hero"], fallback: HomePage["hero"]["image"]): ReactNode {
  const className = "aspect-[5/4]";
  if (hero.background === "video" && hero.video) {
    return (
      <video
        className={cn("block w-full object-cover rounded-lg bg-surface-sunken", className)}
        src={hero.video}
        poster={hero.image?.url}
        autoPlay
        muted
        loop
        playsInline
        aria-hidden="true"
      />
    );
  }
  if (hero.background !== "image" && hero.background !== "video") return null;
  const image = hero.image ?? fallback;
  return image ? (
    <CmsImage media={image} priority sizes="(max-width: 899.98px) 100vw, 560px" className={className} />
  ) : null;
}

function HomeSection({
  sectionKey,
  background,
  page,
}: {
  sectionKey: SectionKey;
  background: Background;
  page: HomePage;
}) {
  const id = HOME_SECTION_IDS[sectionKey];
  const head = page.sectionHeads[sectionKey];
  let body: ReactNode;
  switch (sectionKey) {
    case "services":
      if (!page.services.length) return null;
      body = <ServicePillarGrid cards={page.services} />;
      break;
    case "why":
      if (!page.whyPoints.length) return null;
      body = <WhyPointGrid points={page.whyPoints} />;
      break;
    case "process":
      if (!page.processSteps.length) return null;
      body = <ProcessSteps steps={page.processSteps} />;
      break;
    case "work":
      if (!page.featuredCaseStudies.length) return null;
      body = page.featuredCaseStudies.map((card, i) => <CaseRow key={card.slug} card={card} flipped={i % 2 === 1} />);
      break;
    case "insights":
      body = (
        <Grid3>
          {page.insights.map((card) => (
            <InsightSummaryCard key={card.slug} card={card} />
          ))}
        </Grid3>
      );
      break;
  }
  return (
    <Section id={id} aria-labelledby={`${id}-h`} className={SECTION_BACKGROUNDS[background]}>
      <Container>
        <SectionHead head={head} id={`${id}-h`} />
        {body}
      </Container>
    </Section>
  );
}

/** reference/website home: the hero, then the sections in Settings.homepage order and visibility. */
export function Home({ page, homepage }: { page: HomePage; homepage: HomeSettings }) {
  return (
    <>
      <PageHero
        hero={page.hero}
        display
        media={heroMedia(homepage.hero, page.hero.image)}
        className={homepage.hero.background === "dark" ? "bg-surface-inverse text-text-inverse" : undefined}
      />
      {homepage.sections
        .filter((s): s is typeof s & { key: SectionKey } => s.visible && s.key in HOME_SECTION_IDS)
        .map((s) => (
          <HomeSection key={s.key} sectionKey={s.key} background={s.background} page={page} />
        ))}
    </>
  );
}
