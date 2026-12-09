import type { BrowserContext } from "@playwright/test";

/** A sub-service page with the enquiry section (fixture brand-identity, pillar branding). */
export const SUB_SERVICE = "/services/branding/brand-identity";

/**
 * Stands in for Cloudflare's Turnstile script: window.turnstile renders nothing and hands `token` to the
 * widget's callback at once, so the server action checks that token against the stub's siteverify.
 */
export async function fakeTurnstile(context: BrowserContext, token = "e2e-pass"): Promise<void> {
  await context.route("https://challenges.cloudflare.com/turnstile/**", async (route) => {
    const onload = new URL(route.request().url()).searchParams.get("onload");
    const script = `(() => {
      let next = 0;
      const widgets = new Map();
      window.turnstile = {
        render(el, options) {
          const id = "e2e-" + ++next;
          widgets.set(id, options);
          setTimeout(() => options.callback && options.callback(${JSON.stringify(token)}), 0);
          return id;
        },
        reset(id) {
          const options = widgets.get(id);
          if (options) setTimeout(() => options.callback && options.callback(${JSON.stringify(token)}), 0);
        },
        remove(id) { widgets.delete(id); },
        getResponse() { return ${JSON.stringify(token)}; },
        isExpired() { return false; },
        execute() {},
        ready(fn) { fn(); },
      };
      ${onload ? `window[${JSON.stringify(onload)}] && window[${JSON.stringify(onload)}]();` : ""}
    })();`;
    await route.fulfill({ status: 200, contentType: "application/javascript", body: script });
  });
}
