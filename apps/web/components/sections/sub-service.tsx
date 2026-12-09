import type { ContactPage, Settings, SubService, SubServiceSection } from "@gigastack/api-client";
import { Card, Container, Section, Stat, Stats } from "@/components/ui";
import { CONTACT_PATH } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { CaseRow } from "./cards";
import { EnquiryForm, EnquirySection } from "./enquiry";
import { Faq } from "./faq";
import { PageToc, PageTocMobile } from "./page-toc";
import { CheckList, PageHero, StepDot, TextLink } from "./primitives";
import {
  ArrowButton,
  asHead,
  CardGrid,
  EngagementSection,
  FaqSplit,
  FeaturesSection,
  HeadedSection,
  MobileStickyCta,
  OfferCard,
  ProcessSection,
  RelatedSection,
  Split,
  SplitHead,
  StackCard,
  StandardsCard,
  StripBox,
  SvcSection,
  TechnologySection,
} from "./service-sections";

type Context = {
  page: SubService;
  /** Where the page's calls to action lead: its own enquiry form, else the Contact page. */
  ctaHref: string;
  contact: ContactPage | null;
  settings: Settings;
};

/** Where the in-page buttons point: #<enquiry anchor> on the sections + form layout, else /contact. */
export function ctaHrefFor(page: SubService): string {
  const enquiry = page.sections.find((s) => s.type === "enquiry");
  return enquiry ? `#${enquiry.anchor}` : CONTACT_PATH;
}

/** One sub-service section in the sections layouts, by its type. */
export function SubServiceSectionView({ section, ctx }: { section: SubServiceSection; ctx: Context }) {
  switch (section.type) {
    case "capabilities":
      return (
        <HeadedSection anchor={section.anchor} head={asHead(section)}>
          <CardGrid count={section.items.length}>
            {section.items.map((item) => (
              <StackCard key={item.title} icon={item.icon} title={item.title} text={item.line} />
            ))}
          </CardGrid>
          {section.band && <StripBox {...section.band} className="mt-8" />}
        </HeadedSection>
      );
    case "technology":
    case "tools":
      return <TechnologySection section={section} />;
    case "process":
      return <ProcessSection section={section} stepTitle />;
    case "features":
      return <FeaturesSection section={section} />;
    case "standards":
      return (
        <StandardsCard
          anchor={section.anchor}
          head={section}
          stats={section.items.map((i) => ({ value: i.figure, label: i.label }))}
        />
      );
    case "engagement":
      return <EngagementSection section={section} ctaHref={ctx.ctaHref} />;
    case "work":
      return (
        <HeadedSection anchor={section.anchor} head={asHead(section)}>
          <CaseRow card={section.caseStudy} flipped={section.flipped} />
        </HeadedSection>
      );
    case "faq":
      return (
        <FaqSplit
          anchor={section.anchor}
          head={section}
          button={section.buttonLabel ? { label: section.buttonLabel, href: ctx.ctaHref } : null}
          items={section.items}
        />
      );
    case "related":
      return <RelatedSection section={section} oddLast={false} namedLinks />;
    case "outcomes": {
      // Template chrome (contract-gaps section 6): the outcomes button is the hero's primary button.
      const button = ctx.page.hero.buttons[0];
      return (
        <SvcSection anchor={section.anchor}>
          <Split>
            <SplitHead anchor={section.anchor} head={section}>
              {button && <ArrowButton link={button} />}
            </SplitHead>
            <Card pad>
              <CheckList items={section.items} />
            </Card>
          </Split>
        </SvcSection>
      );
    }
    case "offer":
      return (
        <SvcSection anchor={section.anchor}>
          <Split>
            <SplitHead anchor={section.anchor} head={section}>
              {section.points.length > 0 && <CheckList items={section.points} />}
            </SplitHead>
            <OfferCard card={section.card} button={{ label: section.buttonLabel, href: ctx.ctaHref }} />
          </Split>
        </SvcSection>
      );
    case "enquiry":
      return ctx.contact ? (
        <EnquirySection section={section} contact={ctx.contact} settings={ctx.settings} sourcePage={ctx.page.href} />
      ) : null;
  }
}

/** A section in the article layout: a numbered-free heading, its intro and a reading-width body. */
function ArticleSection({ section, ctx }: { section: SubServiceSection; ctx: Context }) {
  const id = section.anchor ?? `section-${section.type}`;
  const body = (() => {
    switch (section.type) {
      case "capabilities":
      case "features":
        return (
          <CheckList
            items={section.items.map((i) => (
              <>
                <strong>{i.title}</strong> — {i.line}
              </>
            ))}
          />
        );
      case "technology":
      case "tools":
        return (
          <CheckList
            items={section.items.map((i) => (
              <>
                <strong>{i.name}</strong> — {i.role}
              </>
            ))}
          />
        );
      case "process":
        return (
          <ol className="flex flex-col gap-5 list-none m-0 p-0">
            {section.steps.map((step, i) => (
              <li key={i} className="grid grid-cols-[var(--size-step-dot)_1fr] gap-4">
                <StepDot>{i + 1}</StepDot>
                <span>
                  <strong>{step.title}</strong>
                  <br />
                  <span className="text-text-secondary text-small">{step.line}</span>
                </span>
              </li>
            ))}
          </ol>
        );
      case "standards":
        return (
          <Stats>
            {section.items.map((s, i) => (
              <Stat key={i} value={s.figure} label={s.label} />
            ))}
          </Stats>
        );
      case "engagement":
        return section.items.map((item) => (
          <div key={item.title} className="flex flex-col gap-3">
            <h3 className="type-h4">{item.title}</h3>
            <p className="text-text-secondary">{item.bestFor}</p>
            <CheckList items={item.points} />
          </div>
        ));
      case "work":
        return <TextLink href={section.caseStudy.href}>{section.caseStudy.title}</TextLink>;
      case "faq":
        return <Faq items={section.items.map((item, i) => ({ id: `faq-${i + 1}`, question: item.question, answer: item.answer }))} />;
      case "related":
        return <CheckList items={section.items.map((item) => <TextLink key={item.href} href={item.href}>{item.name}</TextLink>)} />;
      case "outcomes":
        return <CheckList items={section.items} />;
      case "offer":
        return (
          <>
            {section.points.length > 0 && <CheckList items={section.points} />}
            <OfferCard card={section.card} button={{ label: section.buttonLabel, href: ctx.ctaHref }} />
          </>
        );
      case "enquiry":
        return ctx.contact ? <EnquiryForm copy={ctx.contact.form} service={section.service} sourcePage={ctx.page.href} /> : null;
    }
  })();
  return (
    <section
      id={id}
      aria-labelledby={`${id}-h`}
      className={cn(
        "flex flex-col gap-4 py-6 border-0 border-t-(length:--border-width) border-solid border-border-subtle",
        "scroll-mt-[calc(var(--header-height)_+_var(--space-6))] focus:outline-none",
      )}
    >
      <h2 id={`${id}-h`} className="type-h3">
        {section.heading}
      </h2>
      {section.intro && <p className="text-text-secondary">{section.intro}</p>}
      {body}
    </section>
  );
}

/**
 * The article layout (CMS "Article with On this page rail"): no reference page uses it, so it follows the
 * legal and insight "On this page" design (W3 plan): the rail lists the sections; each section is a
 * heading, its intro and a reading-width body.
 */
function ArticleLayout({ ctx }: { ctx: Context }) {
  const items = ctx.page.sections.map((s) => ({ id: s.anchor ?? `section-${s.type}`, label: s.heading }));
  return (
    <Section>
      <Container>
        <div
          className={cn(
            "grid grid-cols-[var(--width-rail)_minmax(0,var(--width-reading))] gap-16 items-start",
            "max-xl:gap-10 max-lg:grid-cols-[minmax(0,1fr)]",
          )}
        >
          <PageTocMobile items={items} />
          <PageToc items={items} />
          <div>
            {ctx.page.sections.map((section, i) => (
              <ArticleSection key={i} section={section} ctx={ctx} />
            ))}
          </div>
        </div>
      </Container>
    </Section>
  );
}

/** reference/website service-<sub-service>: the hero, then the sections by layout, then the phone CTA. */
export function SubServicePage({
  page,
  contact,
  settings,
}: {
  page: SubService;
  contact: ContactPage | null;
  settings: Settings;
}) {
  const ctx: Context = { page, ctaHref: ctaHrefFor(page), contact, settings };
  return (
    <>
      <PageHero
        hero={{ ...page.hero, image: page.featuredImage }}
        crumbs={[...page.breadcrumb, { label: page.name }]}
        crumbsClassName="mb-2"
        display
        mediaClassName="aspect-[5/4]"
      />
      {page.layout === "article" ? (
        <ArticleLayout ctx={ctx} />
      ) : (
        page.sections.map((section, i) => <SubServiceSectionView key={i} section={section} ctx={ctx} />)
      )}
      <MobileStickyCta button={page.hero.buttons[0]} />
    </>
  );
}
