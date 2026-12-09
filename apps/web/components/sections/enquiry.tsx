import type { ContactPage, Settings, SubServiceSectionEnquiry } from "@gigastack/api-client";
import { ArrowRight, ShieldCheck } from "lucide-react";
import Link from "next/link";
import type { ReactNode } from "react";
import { MailIcon, PhoneIcon, WhatsAppIcon } from "@/components/shell/icons";
import { Button, Card, Eyebrow, Field, ICON_STROKE, iconSize, Input, Select, Textarea } from "@/components/ui";
import { ENQUIRY_FIELDS, HONEYPOT_FIELD, type EnquiryField } from "@/lib/enquiry-form";
import { phoneHref, whatsappHref } from "@/lib/shell";
import { cn } from "@/lib/utils";
import { IconBadge, Rule, StepDot } from "./primitives";
import { SvcSection } from "./service-sections";

const PRIVACY_PATH = "/privacy-policy";

/** "Fields marked * are required.": the asterisk as the reference marks it (template chrome, section 6). */
function FormIntro({ text }: { text: string }) {
  const at = text.indexOf("*");
  if (at < 0) return <>{text}</>;
  return (
    <>
      {text.slice(0, at)}
      <span className="text-error-text" aria-hidden="true">
        *
      </span>
      <span className="sr-only">with an asterisk</span>
      {text.slice(at + 1)}
    </>
  );
}

/** The privacy notice with its link label linked to the Privacy Policy. */
function PrivacyNotice({ text, linkLabel }: { text: string; linkLabel: string | null }) {
  const at = linkLabel ? text.indexOf(linkLabel) : -1;
  if (!linkLabel || at < 0) return <>{text}</>;
  return (
    <>
      {text.slice(0, at)}
      <Link href={PRIVACY_PATH} className="text-primary font-semibold">
        {linkLabel}
      </Link>
      {text.slice(at + linkLabel.length)}
    </>
  );
}

function FormField({ field, service }: { field: EnquiryField; service: string }) {
  const id = `f-${field.name}`;
  const full = field.name === "service" || field.name === "message";
  return (
    <Field id={id} label={field.label} required={field.required} optional={field.optional} hint={field.hint} full={full}>
      {({ invalid, ...control }) => {
        const common = { ...control, name: field.name, invalid };
        if (field.options.length) {
          return (
            <Select {...common} placeholder={field.placeholder ?? undefined} defaultValue={field.name === "service" ? service : ""}>
              {field.options.map((o) => (
                <option key={o.value} value={o.value}>
                  {o.label}
                </option>
              ))}
            </Select>
          );
        }
        if (field.name === "message") {
          return <Textarea {...common} placeholder={field.placeholder ?? undefined} rows={5} maxLength={field.maxLength ?? undefined} />;
        }
        return (
          <>
            <Input
              {...common}
              type={field.email ? "email" : field.name === "phone" ? "tel" : "text"}
              autoComplete={field.autocomplete ?? undefined}
              placeholder={field.placeholder ?? undefined}
              list={field.suggestions.length ? `${field.name}-list` : undefined}
              maxLength={field.maxLength ?? undefined}
            />
            {field.suggestions.length > 0 && (
              <datalist id={`${field.name}-list`}>
                {field.suggestions.map((s) => (
                  <option key={s} value={s} />
                ))}
              </datalist>
            )}
          </>
        );
      }}
    </Field>
  );
}

/**
 * Reference form#enquiry (.form-card): the fields from the contract's EnquiryRequest, the spam-check
 * placeholder, the privacy notice and the submit button. W3 renders it; validation, the spam check and
 * the Server Action arrive in W4 (FR-W07).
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
    <Card asChild>
      <form
        id="enquiry"
        aria-labelledby="enq-title"
        className="relative overflow-hidden flex flex-col gap-3 p-10 max-md:p-5"
      >
        <div
          className={cn(
            "relative flex flex-col gap-2 -mx-10 -mt-10 px-10 pt-8 pb-6 bg-primary-subtle",
            "border-0 border-b-(length:--border-width) border-solid border-primary-border",
            "before:content-[''] before:absolute before:inset-x-0 before:top-0 before:h-(--rule-height) before:bg-gradient-brand",
            "max-md:-mx-5 max-md:-mt-5 max-md:px-5 max-md:pt-6 max-md:pb-5",
          )}
        >
          <h2 id="enq-title" className="type-h3">
            {copy.heading}
          </h2>
          <p className="m-0 text-(length:--font-size-small) text-text-secondary">
            <FormIntro text={copy.intro} />
          </p>
        </div>
        <div className="grid grid-cols-2 gap-5 max-md:grid-cols-[minmax(0,1fr)]">
          {ENQUIRY_FIELDS.map((field) => (
            <FormField key={field.name} field={field} service={service} />
          ))}
        </div>
        {copy.spamCheckLabel && (
          <div
            className={cn(
              "flex items-center gap-3 h-(--height-captcha) px-4 rounded-md text-(length:--font-size-small) text-text-secondary",
              "border-(length:--border-width) border-dashed border-border-strong",
            )}
          >
            <span
              className={cn(
                "flex-none inline-flex size-(--size-checkbox) rounded-sm bg-surface-card",
                "border-(length:--border-width-control) border-solid border-border-control",
              )}
            />
            {copy.spamCheckLabel}
          </div>
        )}
        <input type="hidden" name="sourcePage" value={sourcePage} />
        <input
          type="text"
          name={HONEYPOT_FIELD}
          tabIndex={-1}
          autoComplete="off"
          aria-hidden="true"
          className="absolute! -left-[9999px] size-px opacity-0"
        />
        <p className="flex gap-2 text-(length:--font-size-small) text-text-secondary">
          <ShieldCheck className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
          <span>
            <PrivacyNotice text={copy.privacyNotice} linkLabel={copy.privacyLinkLabel} />
          </span>
        </p>
        <Button type="submit" block>
          <span>{copy.submitLabel}</span>
          <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
        </Button>
        <p role="status" hidden className="m-0 text-center text-small text-text-secondary">
          {copy.keepOpenText}
        </p>
      </form>
    </Card>
  );
}

type Channel = { href: string; Icon: (props: React.SVGProps<SVGSVGElement>) => ReactNode; label: string; value: string };

/** "Prefer to talk directly?": Settings contact channels with the Contact page's labels. */
function channels(contact: ContactPage["directContact"], settings: Settings): Channel[] {
  const { email, phone, whatsapp } = settings.contact.channels;
  return contact.channels.flatMap((c): Channel[] => {
    if (c.kind === "email" && email) return [{ href: `mailto:${email}`, Icon: MailIcon, label: c.label, value: c.text ?? email }];
    if (c.kind === "phone" && phone) return [{ href: phoneHref(phone), Icon: PhoneIcon, label: c.label, value: c.text ?? phone }];
    if (c.kind === "whatsapp" && whatsapp) {
      return [{ href: whatsappHref(whatsapp), Icon: WhatsAppIcon, label: c.label, value: c.text ?? whatsapp }];
    }
    return [];
  });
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
          <ol className="flex flex-col gap-5 list-none m-0 p-0 max-lg:order-3 max-lg:mb-4">
            {contact.nextSteps.steps.map((step, i) => (
              <li key={i} className="grid grid-cols-[var(--size-step-dot)_1fr] gap-4">
                <StepDot>{i + 1}</StepDot>
                <span>
                  <strong>{step.title}</strong>
                  <br />
                  <span className="text-text-secondary text-small">{step.text}</span>
                </span>
              </li>
            ))}
          </ol>
          {list.length > 0 && (
            <>
              <h3 className="type-h4 max-lg:order-3">{contact.directContact.heading}</h3>
              <div className="flex flex-col gap-3 max-lg:order-3">
                {list.map(({ href, Icon, label, value }) => (
                  <a
                    key={href}
                    href={href}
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
