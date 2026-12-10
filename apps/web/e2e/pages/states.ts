import valid from "@gigastack/contracts/fixtures/createEnquiry/request.json" with { type: "json" };
import type { Page } from "@playwright/test";

/**
 * W4 state shots: each pairs an app route with the reference page and the same actions on both sides.
 * The reference simulates the CMS answer with ?simulate=; the app gets it from the e2e CMS stub, which
 * answers POST /enquiries by the company typed (e2e/support/cms-stub.ts). `emptyRun` states need the
 * stub's --empty lists (playwright.empty.config.ts), which the reference shows with ?empty=1.
 */
export type Side = "app" | "reference";
export type State = {
  name: string;
  route: string;
  reference: string;
  emptyRun?: boolean;
  act(page: Page, side: Side): Promise<void>;
};

const ref = (name: string) => `gigastack-technology-${name}.html`;

async function fill(page: Page, company: string) {
  await page.locator("#f-name").fill(valid.name);
  await page.locator("#f-email").fill(valid.email);
  await page.locator("#f-company").fill(company);
  await page.locator("#f-service").selectOption(valid.service);
  await page.locator("#f-message").fill(valid.message);
}

async function submitAndWait(page: Page) {
  await page.locator("#enquiry button[type=submit]").click();
  await page.locator("#form-alert").waitFor({ state: "visible", timeout: 15_000 });
  // The alert takes focus; let its focus ring and the field states settle.
  await page.waitForTimeout(300);
}

/** A form answer: the stub's company on the app side, ?simulate= on the reference side. */
function answer(name: string, company: string, simulate: string): State {
  return {
    name,
    route: "/contact",
    reference: `${ref("contact")}?simulate=${simulate}`,
    async act(page) {
      await fill(page, company);
      await submitAndWait(page);
    },
  };
}

const none = async () => {};

export const STATES: State[] = [
  { name: "contact-empty", route: "/contact", reference: ref("contact"), act: submitAndWait },
  answer("contact-422", "status-422", "server"),
  answer("contact-500", "status-500", "storage"),
  answer("contact-429", "status-429", "rate-limit"),
  { name: "insights-marketing", route: "/insights?topic=marketing", reference: `${ref("insights")}?topic=marketing`, act: none },
  { name: "case-studies-empty", route: "/case-studies", reference: `${ref("case-studies")}?empty=1`, emptyRun: true, act: none },
  { name: "insights-empty", route: "/insights", reference: `${ref("insights")}?empty=1`, emptyRun: true, act: none },
];

export const stateShot = (state: State, width: number, scheme: string) => `state-${state.name}-${width}-${scheme}.png`;
