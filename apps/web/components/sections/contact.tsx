import type { ContactPage, Settings } from "@gigastack/api-client";
import { CircleCheck } from "lucide-react";
import Link from "next/link";
import { Breadcrumbs, Button, Card, Container, Eyebrow, ICON_STROKE, iconSize, Section } from "@/components/ui";
import { cn } from "@/lib/utils";
import { channels, DirectChannels, EnquiryForm, NextSteps } from "./enquiry";
import { HOME_CRUMB } from "./legal";
import { Highlighted, Rule, TextLink } from "./primitives";
import { ThankYouDetails } from "./thank-you-details";

/**
 * Reference contact (.contact-grid): breadcrumb, intro, "What happens next" and the direct channels
 * beside the enquiry form. Below 900px the form moves up under the lead and the steps and channels
 * follow it, as the reference orders them.
 */
export function ContactPageView({ page, settings }: { page: ContactPage; settings: Settings }) {
  const list = channels(page.directContact, settings);
  return (
    <Section>
      <Container
        className={cn(
          "grid grid-cols-[1fr_1.15fr] gap-16 items-start max-xl:gap-10",
          "max-lg:flex max-lg:flex-col max-lg:items-stretch max-lg:gap-4",
        )}
      >
        <div className="flex flex-col gap-3 max-lg:contents">
          <Breadcrumbs items={[HOME_CRUMB, { label: page.title }]} className="max-lg:order-1" />
          <Rule className="max-lg:order-1" />
          {page.hero.eyebrow && <Eyebrow className="max-lg:order-1">{page.hero.eyebrow}</Eyebrow>}
          <h1 className="type-display max-lg:order-1">
            <Highlighted text={page.hero.headline} highlight={page.hero.highlight} />
          </h1>
          {page.hero.lead && <p className="m-0 text-body-lg text-text-secondary max-lg:order-1">{page.hero.lead}</p>}
          <h2 className="type-h4 max-lg:order-3">{page.nextSteps.heading}</h2>
          <NextSteps steps={page.nextSteps.steps} className="max-lg:order-3 max-lg:mb-4" />
          {list.length > 0 && (
            <>
              <h2 className="type-h4 max-lg:order-3">{page.directContact.heading}</h2>
              <DirectChannels list={list} className="max-lg:order-3" />
            </>
          )}
        </div>
        <div className="max-lg:order-2 max-lg:mt-4 max-lg:mb-6">
          <EnquiryForm copy={page.form} service="" sourcePage="/contact" />
        </div>
      </Container>
    </Section>
  );
}

/**
 * Reference thank-you (.ty): the success icon, heading, the thanks line and reference the browser fills
 * in, the next steps, and the way back to services and case studies. The page is noindex (its Seo).
 */
export function ThankYou({ copy }: { copy: ContactPage["thankYou"] }) {
  return (
    <section className="bg-gradient-wash pt-10 pb-12 md:py-20">
      <Container>
        <Card className="flex flex-col gap-5 text-left p-6 md:max-w-section-head md:mx-auto md:p-10">
          <div
            className={cn(
              "flex items-center justify-center size-(--size-success-icon) rounded-pill",
              "bg-success-tint text-success-text border-(length:--border-width) border-solid border-success-border",
            )}
          >
            <CircleCheck className={iconSize.xl} strokeWidth={ICON_STROKE} aria-hidden="true" />
          </div>
          <h1 className="type-h2">{copy.heading}</h1>
          <ThankYouDetails thanks={copy.thanks} thanksNamed={copy.thanksNamed} referenceTemplate={copy.referenceTemplate} />
          <h2 className="type-h4">{copy.nextSteps.heading}</h2>
          <NextSteps steps={copy.nextSteps.steps} />
          <div className="flex flex-col gap-4 items-stretch md:flex-row md:items-center md:gap-6">
            <Button asChild variant="secondary" className="max-md:w-full">
              <Link href={copy.button.href}>{copy.button.label}</Link>
            </Button>
            <TextLink href={copy.link.href}>{copy.link.label}</TextLink>
          </div>
        </Card>
      </Container>
    </section>
  );
}
