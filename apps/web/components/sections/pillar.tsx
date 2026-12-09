import type { Service } from "@gigastack/api-client";
import { CircleX, Quote } from "lucide-react";
import { Card, Chip, Chips, ICON_STROKE, iconSize } from "@/components/ui";
import { CONTACT_PATH } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { CaseRow } from "./cards";
import { PageHero, TextLink } from "./primitives";
import {
  ArrowButton,
  CardGrid,
  EngagementSection,
  FaqSplit,
  FeaturesSection,
  Grid4,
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

/** "What you get": four to six icon cards. */
function WhatYouGet({ service }: { service: Service }) {
  return (
    <HeadedSection anchor="what-you-get" head={service.sectionHeads.whatYouGet}>
      <Grid4>
        {service.whatYouGet.map((item) => (
          <StackCard key={item.title} icon={item.icon} title={item.title} text={item.line} />
        ))}
      </Grid4>
    </HeadedSection>
  );
}

/**
 * The pillar's sub-service cards, with the "not sure" help as a strip below them or as the grid's last
 * card (servicesHelp.style). The help card's speech-bubble icon is template chrome (W3 gate flag).
 */
function SubServiceCards({ service }: { service: Service }) {
  const help = service.servicesHelp;
  const helpCard = help?.style === "card";
  return (
    <HeadedSection anchor="services" head={service.sectionHeads.services}>
      <CardGrid count={service.subServiceCards.length + (helpCard ? 1 : 0)}>
        {service.subServiceCards.map((card) => (
          <StackCard key={card.href} icon={card.icon} title={card.name} text={card.line}>
            <TextLink href={card.href}>{card.linkLabel}</TextLink>
          </StackCard>
        ))}
        {help && helpCard && (
          <StackCard icon="message" title={help.heading} text={help.text ?? ""}>
            <TextLink href={help.button.href}>{help.button.label}</TextLink>
          </StackCard>
        )}
      </CardGrid>
      {help && !helpCard && <StripBox heading={help.heading} text={help.text} button={help.button} className="mt-8" />}
    </HeadedSection>
  );
}

/** "Sound familiar?": the heading beside a card of pain-point chips. */
function SoundFamiliar({ service }: { service: Service }) {
  return (
    <SvcSection anchor="sound-familiar">
      <Split>
        <SplitHead anchor="sound-familiar" head={service.sectionHeads.soundFamiliar} />
        <Card pad>
          <Chips>
            {service.painPoints.map((point) => (
              <Chip key={point}>
                <CircleX strokeWidth={ICON_STROKE} aria-hidden="true" />
                {point}
              </Chip>
            ))}
          </Chips>
        </Card>
      </Split>
    </SvcSection>
  );
}

/** The offer heading and its button beside the offer card (anchor #matching-offer, the hero's second button). */
function MatchingOffer({ service }: { service: Service }) {
  const head = service.sectionHeads.offer;
  const { offerCard } = service;
  return (
    <SvcSection anchor="matching-offer">
      <Split>
        <SplitHead anchor="matching-offer" head={head}>
          {head.link && <ArrowButton link={head.link} />}
        </SplitHead>
        <OfferCard
          card={{ ...offerCard, includes: service.includes, timeline: service.timeline, pricing: service.pricing }}
          button={{ label: offerCard.buttonLabel, href: CONTACT_PATH }}
        />
      </Split>
    </SvcSection>
  );
}

/** Handover: paragraphs beside the gradient-topped pull quote. */
function Handover({ service }: { service: Service }) {
  const paragraphs = (service.handover ?? "")
    .split(/\n\s*\n/)
    .map((p) => p.trim())
    .filter(Boolean);
  return (
    <SvcSection anchor="handover">
      <Split top>
        <SplitHead anchor="handover" head={service.sectionHeads.handover}>
          {paragraphs.map((p, i) => (
            <p key={i} className="text-text-secondary">
              {p}
            </p>
          ))}
        </SplitHead>
        {service.handoverQuote && (
          <blockquote
            className={cn(
              "relative overflow-hidden flex flex-col gap-3 my-4 mx-0 p-8 rounded-lg bg-primary-subtle",
              "font-display font-semibold text-(length:--font-size-h4) leading-(--line-height-h4)",
              "before:content-[''] before:absolute before:inset-x-0 before:top-0 before:h-(--rule-height) before:bg-gradient-brand",
              "max-md:p-5 max-md:text-(length:--font-size-h4-mobile)",
            )}
          >
            <Quote className={cn(iconSize.lg, "text-accent")} strokeWidth={ICON_STROKE} aria-hidden="true" />
            <span>{service.handoverQuote}</span>
          </blockquote>
        )}
      </Split>
    </SvcSection>
  );
}

/** reference/website service-<pillar>: the pillar page, sections in the reference's fixed order. */
export function Pillar({ service }: { service: Service }) {
  const hero = {
    eyebrow: service.eyebrow,
    headline: service.headline,
    highlight: service.highlight,
    lead: service.lead,
    buttons: service.buttons,
    notes: service.notes,
    image: service.featuredImage,
  };
  return (
    <>
      <PageHero
        hero={hero}
        crumbs={[...service.breadcrumb, { label: service.name }]}
        crumbsClassName="mb-2"
        display
        mediaClassName="aspect-[5/4]"
      />
      <WhatYouGet service={service} />
      <SubServiceCards service={service} />
      <SoundFamiliar service={service} />
      <ProcessSection section={service.process} />
      <MatchingOffer service={service} />
      <EngagementSection section={service.engagement} />
      <TechnologySection section={service.stack} />
      <FeaturesSection section={service.core} />
      <StandardsCard anchor="measuring-results" head={service.sectionHeads.results} stats={service.stats} />
      <Handover service={service} />
      {service.work && (
        <HeadedSection anchor="work" head={service.work.head}>
          <CaseRow card={service.work.caseStudy} flipped={service.work.flipped} />
        </HeadedSection>
      )}
      <FaqSplit anchor="faq" head={service.sectionHeads.faq} button={service.sectionHeads.faq.link} items={service.faqs} />
      <RelatedSection section={service.related} />
      <MobileStickyCta button={service.buttons[0]} />
    </>
  );
}
