import type { LegalPage as LegalPageData, Settings } from "@gigastack/api-client";
import { Info } from "lucide-react";
import { Breadcrumbs, Container, Eyebrow, ICON_STROKE, iconSize, Section } from "@/components/ui";
import { cn } from "@/lib/utils";
import { PageToc, PageTocMobile } from "./page-toc";
import { Rule } from "./primitives";

/** Template chrome (contract-gaps section 6): the breadcrumb's first link. */
export const HOME_CRUMB = { label: "Home", href: "/" };

/**
 * Reference .intro: breadcrumb, title and a muted line, above the page's first section. With an eyebrow
 * (the services hub) the rule and eyebrow sit between the breadcrumb and the title.
 */
export function PageIntro({
  crumbs,
  title,
  eyebrow,
  children,
}: {
  crumbs: { label: string; href?: string }[];
  title: string;
  eyebrow?: string | null;
  children?: React.ReactNode;
}) {
  return (
    <section className="pt-12 pb-4 max-md:pt-6 max-md:pb-0">
      <Container>
        <div className="flex flex-col gap-4 max-w-section-head">
          <Breadcrumbs items={crumbs} />
          {eyebrow !== undefined && <Rule />}
          {eyebrow && <Eyebrow>{eyebrow}</Eyebrow>}
          <h1 className="type-h1 max-md:wrap-anywhere">{title}</h1>
          {children}
        </div>
      </Container>
    </section>
  );
}

/** "1 January 2027"; the contract stores the effective date as YYYY-MM-DD. */
function formatDate(date: string): string {
  return new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "long", year: "numeric", timeZone: "UTC" }).format(
    new Date(`${date}T00:00:00Z`),
  );
}

/** Approved text, one paragraph per blank-line-separated block. */
function Body({ text }: { text: string }) {
  return (
    <>
      {text
        .split(/\n\s*\n/)
        .map((p) => p.trim())
        .filter(Boolean)
        .map((p, i) => (
          <p key={i}>{p}</p>
        ))}
    </>
  );
}

/**
 * Privacy Policy and Terms (reference privacy-policy, terms): numbered sections beside the "On this page"
 * list. Until the approved text is supplied the page shows the reference placeholders (contract-gaps T4):
 * "Effective date: [to be supplied]" and, per section, "Approved text will be supplied by <legal name>."
 */
export function LegalArticle({ page, settings }: { page: LegalPageData; settings: Settings }) {
  const toc = page.sections.map((s) => ({ id: `s${s.number}`, label: `${s.number}. ${s.heading}` }));
  return (
    <>
      <PageIntro crumbs={[HOME_CRUMB, { label: page.title }]} title={page.title}>
        <p className="text-text-secondary">
          Effective date: {page.effectiveDate ? formatDate(page.effectiveDate) : "[to be supplied]"}
        </p>
      </PageIntro>
      <Section>
        <Container>
          <div
            className={cn(
              "grid grid-cols-[var(--width-rail)_minmax(0,var(--width-reading))] gap-16 items-start",
              "max-xl:gap-10 max-lg:grid-cols-[minmax(0,1fr)]",
            )}
          >
            <PageTocMobile items={toc} />
            <PageToc items={toc} />
            <div>
              {page.sections.map((s) => (
                <section
                  key={s.number}
                  id={`s${s.number}`}
                  aria-labelledby={`s${s.number}-h`}
                  className={cn(
                    "flex flex-col gap-3 py-6 border-0 border-t-(length:--border-width) border-solid border-border-subtle",
                    "scroll-mt-[calc(var(--header-height)_+_var(--space-6))] focus:outline-none",
                  )}
                >
                  <h2 id={`s${s.number}-h`} className="type-h4">
                    {s.number}. {s.heading}
                  </h2>
                  {s.body ? (
                    <Body text={s.body} />
                  ) : (
                    <p className="flex gap-2 items-center text-text-secondary text-(length:--font-size-small)">
                      <Info className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
                      Approved text will be supplied by {settings.seo.business.legalName}.
                    </p>
                  )}
                </section>
              ))}
            </div>
          </div>
        </Container>
      </Section>
    </>
  );
}
