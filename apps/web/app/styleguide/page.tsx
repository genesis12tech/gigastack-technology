import { ArrowRight, CircleX, Network, X } from "lucide-react";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import type { ReactNode } from "react";
import {
  Alert, Badge, Breadcrumbs, Button, Card, Chip, Chips, Container, Eyebrow, Field, ICON_STROKE, iconSize, Input,
  Section, Select, Stat, Stats, Tag, Textarea,
} from "@/components/ui";
import { ThemeSwitch } from "./theme-switch";

/**
 * Dev-only styleguide (W1 step 7): every components/ui specimen in the active theme. e2e/styleguide
 * compares <main> with the same specimens built from reference/website CSS and markup.
 */
export const metadata: Metadata = { title: "Styleguide", robots: { index: false, follow: false } };

const icon = { strokeWidth: ICON_STROKE };

function Specimen({ id, title, children }: { id: string; title: string; children: ReactNode }) {
  return (
    <Section aria-labelledby={id}>
      <Container>
        <div className="flex flex-col gap-3">
          <h2 className="type-h2" id={id}>
            {title}
          </h2>
          {children}
        </div>
      </Container>
    </Section>
  );
}

const Row = ({ children }: { children: ReactNode }) => <div className="flex flex-wrap items-center gap-4">{children}</div>;

export default function StyleguidePage() {
  if (process.env.NODE_ENV !== "development") notFound();

  return (
    <>
      <header className="site-container py-4">
        <ThemeSwitch />
      </header>
      <main id="main">
        <Section aria-labelledby="sg-title">
          <Container>
            <div className="flex flex-col gap-3">
              <Eyebrow>Styleguide</Eyebrow>
              <h1 className="type-h1 max-md:wrap-anywhere" id="sg-title">
                Components
              </h1>
              <p className="text-(length:--font-size-body-lg) text-text-secondary">
                Every component in components/ui, in the active theme.
              </p>
            </div>
          </Container>
        </Section>

        <Specimen id="sg-buttons" title="Buttons">
          <Row>
            <Button>Primary</Button>
            <Button state="hover">Hover</Button>
            <Button state="pressed">Pressed</Button>
            <Button state="focus">Focus</Button>
            <Button state="disabled" disabled>
              Disabled
            </Button>
          </Row>
          <Row>
            <Button variant="secondary">Secondary</Button>
            <Button variant="secondary" state="hover">
              Hover
            </Button>
            <Button variant="secondary" state="pressed">
              Pressed
            </Button>
            <Button variant="secondary" state="focus">
              Focus
            </Button>
            <Button variant="secondary" state="disabled" disabled>
              Disabled
            </Button>
          </Row>
          <Row>
            <Button size="sm">Small</Button>
            <Button size="sm" variant="secondary">
              Small
            </Button>
            <Button variant="icon" aria-label="Close">
              <X className={iconSize.md} {...icon} />
            </Button>
            <Button variant="icon" state="hover" aria-label="Close">
              <X className={iconSize.md} {...icon} />
            </Button>
            <Button>
              Send enquiry <ArrowRight className={iconSize.sm} {...icon} />
            </Button>
          </Row>
        </Specimen>

        <Specimen id="sg-tags" title="Tags and chips">
          <Row>
            <Tag>Grow</Tag>
            <Tag variant="sample">Sample case study</Tag>
            <Tag variant="offer">Most popular</Tag>
          </Row>
          <Chips>
            <Chip>
              <CircleX {...icon} />
              Service pages written in jargon
            </Chip>
            <Chip href="/styleguide" selected aria-current="true">
              All
            </Chip>
            <Chip href="/styleguide">
              Web Design <ArrowRight {...icon} />
            </Chip>
          </Chips>
        </Specimen>

        <Specimen id="sg-cards" title="Cards and badges">
          <div className="grid grid-cols-3 gap-5 max-md:grid-cols-[minmax(0,1fr)]">
            <Card pad>
              <div className="flex flex-col gap-3">
                <Badge>
                  <Network {...icon} />
                </Badge>
                <h3 className="type-h4">Card</h3>
                <p className="text-text-secondary">Padded card with an icon badge.</p>
              </div>
            </Card>
            <Card pad state="hover">
              <div className="flex flex-col gap-3">
                <Badge size="feature">
                  <Network {...icon} />
                </Badge>
                <h3 className="type-h4">Hover</h3>
                <p className="text-text-secondary">Raised shadow and primary border.</p>
              </div>
            </Card>
            <Card pad lift>
              <div className="flex flex-col gap-3">
                <Badge size="sm">
                  <Network {...icon} />
                </Badge>
                <h3 className="type-h4">Lift</h3>
                <p className="text-text-secondary">Rises 2px on hover.</p>
              </div>
            </Card>
          </div>
          <Stats>
            <Stat value="2.1×" label="enquiries per month, first quarter after launch" />
            <Stat value="1.4 s" label="mobile load time, down from 5.8 s" />
          </Stats>
          <Breadcrumbs
            items={[
              { label: "Home", href: "/" },
              { label: "Services", href: "/services" },
              { label: "Web Development", href: "/services/web-development" },
              { label: "CMS" },
            ]}
          />
        </Specimen>

        <Specimen id="sg-alerts" title="Alerts">
          <Alert variant="error">
            <strong>Your enquiry could not be saved. Please try again.</strong>
            <span>Your details are still here.</span>
          </Alert>
          <Alert variant="info">
            <strong>We could not confirm the submission. Check your connection.</strong>
            <span>If you try again, we won’t create a duplicate.</span>
          </Alert>
        </Specimen>

        <Specimen id="sg-form" title="Form fields">
          <div className="grid grid-cols-[1fr_1fr] gap-5 max-md:grid-cols-[minmax(0,1fr)]">
            <Field id="sg-name" label="Full name" required>
              {(control) => <Input {...control} type="text" autoComplete="off" />}
            </Field>
            <Field id="sg-email" label="Email address" required>
              {(control) => <Input {...control} type="email" state="focus" defaultValue="hello@example.com" />}
            </Field>
            <Field id="sg-phone" label="Phone" optional error="Enter a 10-digit phone number">
              {(control) => <Input {...control} type="tel" defaultValue="12345" />}
            </Field>
            <Field id="sg-company" label="Company" optional>
              {(control) => <Input {...control} type="text" readOnly defaultValue="Gigastack" />}
            </Field>
            <Field id="sg-city" label="City" optional>
              {(control) => <Input {...control} type="text" disabled defaultValue="Pune" />}
            </Field>
            <Field id="sg-budget" label="Budget" optional hint="A rough range helps us suggest the right scope.">
              {(control) => (
                <Select {...control} placeholder="Choose a range" defaultValue="">
                  <option value="small">Under ₹1 lakh</option>
                </Select>
              )}
            </Field>
            <Field id="sg-service" label="Service interest" required full>
              {(control) => (
                <Select {...control} placeholder="Choose a service" defaultValue="">
                  <option value="web-design">Web Design</option>
                </Select>
              )}
            </Field>
            <Field id="sg-message" label="Project message" required full hint="Two or three sentences is plenty.">
              {(control) => <Textarea {...control} rows={5} placeholder="What do you want to build or improve?" />}
            </Field>
          </div>
        </Specimen>
      </main>
    </>
  );
}
