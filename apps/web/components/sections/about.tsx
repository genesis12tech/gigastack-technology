import type { AboutPage, SectionCards, SectionStory } from "@gigastack/api-client";
import { Card, Container, Eyebrow, iconSize, Section } from "@/components/ui";
import { cn } from "@/lib/utils";
import { HOME_CRUMB } from "./legal";
import { SectionIcon } from "./section-icon";
import { Grid3, IconBadge, PageHero, ProcessSteps, SectionHead, StepDot } from "./primitives";

/** Reference .split-2: eyebrow and heading beside the muted paragraphs. */
export function Story({ story }: { story: SectionStory }) {
  return (
    <Section aria-labelledby="story-h">
      <Container>
        <div
          className={cn(
            "grid grid-cols-2 gap-16 items-start",
            // The reference 1099px gap rule follows its 767px one, so phones keep the 40px gap.
            "max-xl:gap-10 max-md:grid-cols-[minmax(0,1fr)]",
          )}
        >
          <div className="flex flex-col gap-3">
            {story.eyebrow && <Eyebrow>{story.eyebrow}</Eyebrow>}
            <h2 id="story-h" className="type-h2">
              {story.heading}
            </h2>
          </div>
          <div className="flex flex-col gap-4 text-text-secondary">
            {story.paragraphs.map((p, i) => (
              <p key={i}>{p}</p>
            ))}
          </div>
        </div>
      </Container>
    </Section>
  );
}

function CardBody({ title, text, mark }: { title: string; text: string; mark: React.ReactNode }) {
  return (
    <div className="flex flex-col gap-3">
      {mark}
      <h3 className="type-h4">{title}</h3>
      <p className="text-small text-text-secondary">{text}</p>
    </div>
  );
}

/** Reference .grid-5 of value cards: five columns, three below 1100px, one on phones. */
export function Values({ values }: { values: SectionCards }) {
  return (
    <Section aria-labelledby="values-h">
      <Container>
        <SectionHead head={values.head} id="values-h" />
        <div className="grid grid-cols-5 gap-4 max-xl:grid-cols-3 max-md:grid-cols-[minmax(0,1fr)]">
          {values.items.map((item, i) => {
            return (
              <Card key={i} pad asChild>
                <article>
                  <CardBody
                    title={item.title}
                    text={item.text}
                    mark={
                      item.icon && (
                        <IconBadge>
                          <SectionIcon name={item.icon} className={iconSize.lg} />
                        </IconBadge>
                      )
                    }
                  />
                </article>
              </Card>
            );
          })}
        </div>
      </Container>
    </Section>
  );
}

/** Reference commitments: .grid-3 cards numbered with step dots. */
export function Commitments({ commitments }: { commitments: SectionCards }) {
  return (
    <Section aria-labelledby="commitments-h">
      <Container>
        <SectionHead head={commitments.head} id="commitments-h" />
        <Grid3>
          {commitments.items.map((item, i) => (
            <Card key={i} pad asChild>
              <article>
                <CardBody title={item.title} text={item.text} mark={<StepDot>{i + 1}</StepDot>} />
              </article>
            </Card>
          ))}
        </Grid3>
      </Container>
    </Section>
  );
}

/** reference/website about: hero, story, values, process and commitments (the CTA band is the page's). */
export function About({ page }: { page: AboutPage }) {
  return (
    <>
      <PageHero hero={page.hero} crumbs={[HOME_CRUMB, { label: page.title }]} />
      <Story story={page.story} />
      <Values values={page.values} />
      <Section aria-labelledby="process-h">
        <Container>
          <SectionHead head={page.process.head} id="process-h" />
          <ProcessSteps steps={page.process.steps} />
        </Container>
      </Section>
      <Commitments commitments={page.commitments} />
    </>
  );
}
