import type { ContactPage, Settings, SubServiceSectionEnquiry } from "@gigastack/api-client";

type ContactNextStep = { title: string; text: string | null };
import type { ReactNode } from "react";
import { MailIcon, PhoneIcon, WhatsAppIcon } from "@/components/shell/icons";
import { Eyebrow, iconSize } from "@/components/ui";
import { ENQUIRY_FIELDS, HONEYPOT_FIELD } from "@/lib/enquiry-form";
import { phoneHref, whatsappHref } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { EnquiryFormClient } from "./enquiry-form-client";
import { IconBadge, Rule, StepDot } from "./primitives";
import { SvcSection } from "./service-sections";

/**
 * Reference form#enquiry (.form-card): the fields from the contract's EnquiryRequest, read here on the
 * server and handed to the client form, which validates, runs the spam check and sends (FR-W07).
 */
export function EnquiryForm({
  copy,
  service,
  sourcePage,
}: {
  copy: ContactPage["form"];
  service: string;
  sourcePage: string;
}) {
  return (
    <EnquiryFormClient
      copy={copy}
      fields={ENQUIRY_FIELDS}
      honeypot={HONEYPOT_FIELD}
      service={service}
      sourcePage={sourcePage}
      siteKey={process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY ?? ""}
    />
  );
}

export type Channel = { href: string; Icon: (props: React.SVGProps<SVGSVGElement>) => ReactNode; label: string; value: string; external?: boolean };

/** "Prefer to talk directly?": Settings contact channels with the Contact page's labels. */
export function channels(contact: ContactPage["directContact"], settings: Settings): Channel[] {
  const { email, phone, whatsapp } = settings.contact.channels;
  return contact.channels.flatMap((c): Channel[] => {
    if (c.kind === "email" && email) return [{ href: `mailto:${email}`, Icon: MailIcon, label: c.label, value: c.text ?? email }];
    if (c.kind === "phone" && phone) return [{ href: phoneHref(phone), Icon: PhoneIcon, label: c.label, value: c.text ?? phone }];
    if (c.kind === "whatsapp" && whatsapp) {
      return [{ href: whatsappHref(whatsapp), Icon: WhatsAppIcon, label: c.label, value: c.text ?? whatsapp, external: true }];
    }
    return [];
  });
}

/** Reference .steps: numbered dots beside each step's title and, when it has one, its muted line. */
export function NextSteps({ steps, className }: { steps: ContactNextStep[]; className?: string }) {
  return (
    <ol className={cn("flex flex-col gap-5 list-none m-0 p-0", className)}>
      {steps.map((step, i) => (
        <li key={i} className="grid grid-cols-[var(--size-step-dot)_1fr] gap-4">
          <StepDot>{i + 1}</StepDot>
          <span>
            <strong>{step.title}</strong>
            {step.text && (
              <>
                <br />
                <span className="text-text-secondary text-small">{step.text}</span>
              </>
            )}
          </span>
        </li>
      ))}
    </ol>
  );
}

/** Reference .channels: one .channel card per direct contact route. */
export function DirectChannels({ list, className }: { list: Channel[]; className?: string }) {
  return (
    <div className={cn("flex flex-col gap-3", className)}>
      {list.map(({ href, Icon, label, value, external }) => (
        <a
          key={href}
          href={href}
          {...(external ? { target: "_blank", rel: "noopener" } : {})}
          className={cn(
            "flex items-center gap-4 p-4 rounded-lg bg-surface-card text-inherit no-underline",
            "border-(length:--border-width) border-solid border-border-subtle",
            "transition-[border-color,box-shadow] hover:border-primary-border hover:shadow-raised",
            "focus-visible:outline-none focus-visible:shadow-focus",
          )}
        >
          <IconBadge className="size-(--size-icon-badge-sm)">
            <Icon className={iconSize.md} />
          </IconBadge>
          <span>
            <span className="text-(length:--font-size-caption) text-text-secondary">{label}</span>
            <br />
            <span className="font-semibold">{value}</span>
          </span>
        </a>
      ))}
    </div>
  );
}

/**
 * Reference #enquiry-section (.contact-grid): the section's heading and lead, the Contact page's
 * "What happens next" steps and direct channels, beside the enquiry form. Below 900px the form moves
 * up under the lead and the steps and channels follow it, as the reference orders them.
 */
export function EnquirySection({
  section,
  contact,
  settings,
  sourcePage,
}: {
  section: SubServiceSectionEnquiry;
  contact: ContactPage;
  settings: Settings;
  sourcePage: string;
}) {
  const list = channels(contact.directContact, settings);
  return (
    <SvcSection anchor={section.anchor} labelledBy="enquiry-h">
      <div
        className={cn(
          "grid grid-cols-[1fr_1.15fr] gap-16 items-start max-xl:gap-10",
          "max-lg:flex max-lg:flex-col max-lg:items-stretch max-lg:gap-4",
        )}
      >
        <div className="flex flex-col gap-3 max-lg:contents">
          <Rule className="max-lg:order-1" />
          {section.eyebrow && <Eyebrow className="max-lg:order-1">{section.eyebrow}</Eyebrow>}
          <h2 id="enquiry-h" className="type-h2 max-lg:order-1">
            {section.heading}
          </h2>
          {section.intro && <p className="m-0 text-body-lg text-text-secondary max-lg:order-1">{section.intro}</p>}
          <h3 className="type-h4 max-lg:order-3">{contact.nextSteps.heading}</h3>
          <NextSteps steps={contact.nextSteps.steps} className="max-lg:order-3 max-lg:mb-4" />
          {list.length > 0 && (
            <>
              <h3 className="type-h4 max-lg:order-3">{contact.directContact.heading}</h3>
              <DirectChannels list={list} className="max-lg:order-3" />
            </>
          )}
        </div>
        <div className="max-lg:order-2 max-lg:mt-4 max-lg:mb-6">
          <EnquiryForm copy={contact.form} service={section.service} sourcePage={sourcePage} />
        </div>
      </div>
    </SvcSection>
  );
}
