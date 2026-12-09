import { Container, Section } from "@/components/ui";
import { CtaBand } from "@/components/shell/cta-band";
import { getSettings } from "@/lib/api";
import { ctaBand } from "@/lib/shell";

// Placeholder until W3 ports the home page from reference/website. The CTA band is the home page's
// (section#contact), shown here so the shell gate can compare it.
export default async function Home() {
  const settings = await getSettings();
  const band = ctaBand(settings.footer.cta, { path: "/" });
  return (
    <>
      <Section>
        <Container>
          <h1 className="type-h1">Gigastack Technology</h1>
        </Container>
      </Section>
      {band && <CtaBand copy={band} id="contact" />}
    </>
  );
}
