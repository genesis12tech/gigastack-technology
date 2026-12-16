"use client";

import type { ContactPage } from "@gigastack/api-client";
import { Turnstile, type TurnstileInstance } from "@marsidev/react-turnstile";
import { ArrowRight, LoaderCircle, RotateCw, ShieldCheck } from "lucide-react";
import Link from "next/link";
import { useEffect, useLayoutEffect, useRef, useState, type FormEvent, type MouseEvent, type ReactNode } from "react";
import { useForm, type Resolver, type UseFormRegister } from "react-hook-form";
import { sendEnquiry, type EnquiryActionResult } from "@/app/(site)/contact/actions";
import { Alert, Button, Card, Field, ICON_STROKE, iconSize, Input, Select, Textarea } from "@/components/ui";
import type { EnquiryField } from "@/lib/enquiry-form";
import { ENQUIRY_COPY, RATE_LIMIT_LOCK_MS, summaryLead, type EnquiryFieldName } from "@/lib/enquiry/messages";
import type { EnquiryFormValues, FieldErrors } from "@/lib/enquiry/validate";
import { cn } from "@/lib/utils";

const PRIVACY_PATH = "/privacy-policy";
const FIELD_NAMES: EnquiryFieldName[] = ["name", "email", "company", "phone", "city", "budget", "service", "message"];

/**
 * The rules (the contract's generated Zod) load when the visitor first reaches for the form, not with
 * the page: Zod is most of the form's script and nothing needs it before a field is touched (NFR-01).
 */
const loadValidator = () => import("@/lib/enquiry/validate");
const enquiryResolver: Resolver<EnquiryFormValues> = async (values, context, options) =>
  (await loadValidator()).enquiryResolver(values, context, options);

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

function FormField({
  field,
  error,
  busy,
  register,
}: {
  field: EnquiryField;
  error: string | undefined;
  busy: boolean;
  register: UseFormRegister<EnquiryFormValues>;
}) {
  const id = `f-${field.name}`;
  const name = field.name as EnquiryFieldName;
  const full = name === "service" || name === "message";
  return (
    <Field id={id} label={field.label} required={field.required} optional={field.optional} hint={field.hint} full={full} error={error}>
      {({ invalid, ...control }) => {
        const common = { ...control, ...register(name), invalid };
        if (field.options.length) {
          return (
            <Select {...common} placeholder={field.placeholder ?? undefined} disabled={busy}>
              {field.options.map((o) => (
                <option key={o.value} value={o.value}>
                  {o.label}
                </option>
              ))}
            </Select>
          );
        }
        if (name === "message") {
          return (
            <Textarea
              {...common}
              placeholder={field.placeholder ?? undefined}
              rows={5}
              maxLength={field.maxLength ?? undefined}
              readOnly={busy}
            />
          );
        }
        return (
          <>
            <Input
              {...common}
              type={field.email ? "email" : name === "phone" ? "tel" : "text"}
              autoComplete={field.autocomplete ?? undefined}
              placeholder={field.placeholder ?? undefined}
              list={field.suggestions.length ? `${field.name}-list` : undefined}
              maxLength={field.maxLength ?? undefined}
              readOnly={busy}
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

/** What #form-alert shows; null hides it. */
type Notice =
  | { kind: "summary"; lead: string; items: { field: EnquiryFieldName; text: string }[] }
  | { kind: "verification-failed" }
  | { kind: "rate-limited" }
  | { kind: "failed" }
  | { kind: "network" };

/** The field errors in form order, as the summary lists them. */
function summaryItems(errors: FieldErrors, labels: Record<string, string>) {
  return FIELD_NAMES.flatMap((field) => {
    const e = errors[field];
    return e ? [{ field, text: `${labels[field]}${ENQUIRY_COPY.separator}${e.phrase}` }] : [];
  });
}

/** How long a send waits for the spam check's next token before going without (the server then refuses). */
const TOKEN_WAIT_MS = 15_000;

function newKey(): string {
  return typeof crypto !== "undefined" && "randomUUID" in crypto
    ? crypto.randomUUID()
    : `${Date.now()}${Math.random().toString(16).slice(2)}`;
}

/**
 * The enquiry form's behaviour (FR-W07), as the reference form script runs it: validation with the
 * reference messages and a focused error summary, the Turnstile check in the #captcha box, the form
 * locked while sending, and an alert for each answer the Server Action gives. Success redirects (the
 * action), so the form never shows it.
 */
export function EnquiryFormClient({
  copy,
  fields,
  honeypot,
  service,
  sourcePage,
  siteKey,
}: {
  copy: ContactPage["form"];
  fields: EnquiryField[];
  honeypot: string;
  service: string;
  sourcePage: string;
  siteKey: string;
}) {
  const labels = Object.fromEntries(fields.map((f) => [f.name, f.label]));
  const defaults = Object.fromEntries(FIELD_NAMES.map((n) => [n, n === "service" ? service : ""])) as EnquiryFormValues;
  const { register, handleSubmit, setError, getValues, formState } = useForm<EnquiryFormValues>({
    resolver: enquiryResolver,
    defaultValues: defaults,
    mode: "onSubmit",
    reValidateMode: "onChange",
    // The reference focuses the error summary, not the first field.
    shouldFocusError: false,
  });

  // One key for every attempt from this form, made on the first send: a render-time UUID would be
  // fixed into the prerendered page.
  const key = useRef<string | null>(null);
  const [busy, setBusy] = useState(false);
  const busyRef = useRef(false);
  const [notice, setNotice] = useState<Notice | null>(null);
  const [locked, setLocked] = useState(false);
  const [captchaFailed, setCaptchaFailed] = useState(false);
  const [widgetReady, setWidgetReady] = useState(false);
  const token = useRef<string | null>(null);
  const turnstile = useRef<TurnstileInstance | undefined>(undefined);
  // Sends waiting for the widget's next token (a Turnstile token is single-use).
  const tokenWaiters = useRef<((token: string) => void)[]>([]);
  const honeypotRef = useRef<HTMLInputElement>(null);
  const alertRef = useRef<HTMLDivElement>(null);
  const [focusAlert, setFocusAlert] = useState(0);

  // Every new alert takes focus, as the reference's alertBox.focus(), in the same commit that shows it.
  useLayoutEffect(() => {
    if (focusAlert) alertRef.current?.focus();
  }, [focusAlert]);

  // The 429 lock on the send button; cleared if the form goes away first.
  const lockTimer = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);
  useEffect(() => () => clearTimeout(lockTimer.current), []);

  const show = (next: Notice) => {
    setNotice(next);
    setFocusAlert((n) => n + 1);
  };

  const showFieldErrors = (errors: FieldErrors, lead?: string) => {
    for (const [field, e] of Object.entries(errors)) setError(field as EnquiryFieldName, { type: "server", message: e.message });
    show({ kind: "summary", lead: lead ?? summaryLead(Object.keys(errors).length), items: summaryItems(errors, labels) });
  };

  /**
   * The widget's current token, or the next one it issues (up to TOKEN_WAIT_MS) after a reset. Without a
   * site key there is no widget, and the server's check fails as it should.
   */
  const freshToken = (): Promise<string | null> => {
    if (token.current || !siteKey) return Promise.resolve(token.current);
    return new Promise((resolve) => {
      const timer = setTimeout(() => resolve(null), TOKEN_WAIT_MS);
      tokenWaiters.current.push((t) => {
        clearTimeout(timer);
        resolve(t);
      });
    });
  };
  /** Cloudflare accepts a token once: after any answer from the server, ask the widget for a new one. */
  const spendToken = () => {
    token.current = null;
    turnstile.current?.reset();
  };

  const send = async (values: EnquiryFormValues) => {
    if (busyRef.current) return;
    busyRef.current = true;
    setBusy(true);
    setNotice(null);
    setCaptchaFailed(false);
    try {
      const serviceLabel = fields.find((f) => f.name === "service")?.options.find((o) => o.value === values.service)?.label ?? "";
      sessionStorage.setItem(ENQUIRY_COPY.storageKey, JSON.stringify({ name: values.name.trim().split(/\s+/)[0], service: serviceLabel }));
    } catch {
      // Storage off: the thank-you page shows its plain thanks line.
    }
    const turnstileToken = await freshToken();
    let result: EnquiryActionResult | undefined;
    try {
      result = await sendEnquiry({
        values,
        website: honeypotRef.current?.value ?? "",
        turnstileToken,
        idempotencyKey: (key.current ??= newKey()),
        sourcePage,
      });
    } catch (error) {
      // A redirect (success) is not a failure: it navigates away.
      if (error && typeof error === "object" && "digest" in error && String(error.digest).startsWith("NEXT_REDIRECT")) throw error;
      busyRef.current = false;
      setBusy(false);
      spendToken();
      show({ kind: "network" });
      return;
    }
    busyRef.current = false;
    setBusy(false);
    if (!result) return;
    spendToken();
    // Nothing was saved after a 422 or a 429, so the next send is a new request with a new key (the CMS
    // replays a key's first answer). After a 500 or a lost connection a lead may exist: keep the key.
    if (result.status === "invalid" || result.status === "rate-limited") key.current = null;
    if (result.status === "invalid") {
      const errors: FieldErrors = {};
      for (const [field, messages] of Object.entries(result.errors)) {
        if (FIELD_NAMES.includes(field as EnquiryFieldName) && messages[0]) {
          errors[field as EnquiryFieldName] = { message: messages[0], phrase: ENQUIRY_COPY.serverPhrase };
        }
      }
      showFieldErrors(errors, ENQUIRY_COPY.serverLead);
    } else if (result.status === "verification-failed") {
      setCaptchaFailed(true);
      show({ kind: "verification-failed" });
    } else if (result.status === "rate-limited") {
      setLocked(true);
      clearTimeout(lockTimer.current);
      lockTimer.current = setTimeout(() => setLocked(false), RATE_LIMIT_LOCK_MS);
      show({ kind: "rate-limited" });
    } else {
      show({ kind: "failed" });
    }
  };

  const onInvalid = async () => showFieldErrors((await loadValidator()).validateEnquiry(getValues()));
  // Built per event: send reads refs, which must not be touched during render.
  const submit = (event?: FormEvent<HTMLFormElement>) => handleSubmit(send, onInvalid)(event);
  const retry = () => {
    setNotice(null);
    void submit();
  };

  const onAlertClick = (event: MouseEvent<HTMLDivElement>) => {
    const link = (event.target as HTMLElement).closest<HTMLAnchorElement>("a[href^='#']");
    if (!link) return;
    event.preventDefault();
    const target = document.getElementById(link.getAttribute("href")!.slice(1));
    target?.focus();
    target?.scrollIntoView?.({ block: "center", behavior: "smooth" });
  };

  // Field errors shown under each control: the resolver's (re-checked as the visitor types after the
  // first try) or the CMS's.
  const fieldError = (name: EnquiryFieldName) => formState.errors[name]?.message;

  let alertBody: ReactNode = null;
  if (notice?.kind === "summary") {
    alertBody = (
      <>
        <strong>{notice.lead}</strong>
        {notice.items.length > 0 && (
          <ul className="mt-1 mb-0 pl-5">
            {notice.items.map((item) => (
              <li key={item.field}>
                <a href={`#f-${item.field}`} className="text-inherit font-semibold underline underline-offset-2">
                  {item.text}
                </a>
              </li>
            ))}
          </ul>
        )}
      </>
    );
  } else if (notice?.kind === "verification-failed") {
    alertBody = (
      <>
        <strong>{ENQUIRY_COPY.verificationFailed[0]}</strong>
        <span>{ENQUIRY_COPY.verificationFailed[1]}</span>
      </>
    );
  } else if (notice?.kind === "rate-limited") {
    alertBody = <strong>{ENQUIRY_COPY.rateLimited}</strong>;
  } else if (notice?.kind === "failed" || notice?.kind === "network") {
    const [lead, line] = notice.kind === "failed" ? ENQUIRY_COPY.failed : ENQUIRY_COPY.network;
    alertBody = (
      <>
        <strong>{lead}</strong>
        <span>{line}</span>
        <Button variant="secondary" size="sm" className="mt-2 self-start" onClick={retry}>
          <RotateCw className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
          {notice.kind === "failed" ? ENQUIRY_COPY.tryAgain : ENQUIRY_COPY.tryAgainSafely}
        </Button>
      </>
    );
  }

  const sendDisabled = busy || locked;
  return (
    <Card asChild>
      <form
        id="enquiry"
        noValidate
        aria-labelledby="enq-title"
        aria-busy={busy ? "true" : "false"}
        onSubmit={submit}
        onFocus={() => void loadValidator()}
        onPointerEnter={() => void loadValidator()}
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
        <Alert
          id="form-alert"
          ref={alertRef}
          tabIndex={-1}
          hidden={!notice}
          variant={notice?.kind === "network" ? "info" : "error"}
          onClick={onAlertClick}
          className="focus:outline-none focus:shadow-focus"
        >
          {alertBody}
        </Alert>
        <div className="grid grid-cols-2 gap-5 max-md:grid-cols-[minmax(0,1fr)]">
          {fields.map((field) => (
            <FormField
              key={field.name}
              field={field}
              error={fieldError(field.name as EnquiryFieldName)}
              busy={busy}
              register={register}
            />
          ))}
        </div>
        {copy.spamCheckLabel !== null && (
          <div
            id="captcha"
            data-failed={captchaFailed ? "true" : undefined}
            className={cn(
              "flex items-center gap-3 h-(--height-captcha) px-4 rounded-md text-(length:--font-size-small) text-text-secondary",
              "border-(length:--border-width) border-dashed border-border-strong",
              captchaFailed && "border-error-text text-error-text bg-error-tint",
            )}
          >
            {!widgetReady && (
              <>
                <span
                  className={cn(
                    "flex-none inline-flex size-(--size-checkbox) rounded-sm bg-surface-card",
                    "border-(length:--border-width-control) border-solid border-border-control",
                  )}
                />
                {copy.spamCheckLabel}
              </>
            )}
            {siteKey && (
              <Turnstile
                ref={turnstile}
                siteKey={siteKey}
                options={{ size: "flexible" }}
                onWidgetLoad={() => setWidgetReady(true)}
                onSuccess={(t) => {
                  token.current = t;
                  setCaptchaFailed(false);
                  for (const resolve of tokenWaiters.current.splice(0)) resolve(t);
                }}
                onExpire={() => {
                  token.current = null;
                }}
                onError={() => {
                  token.current = null;
                }}
              />
            )}
          </div>
        )}
        <input type="hidden" name="sourcePage" value={sourcePage} />
        <input
          ref={honeypotRef}
          type="text"
          name={honeypot}
          id="f-website"
          tabIndex={-1}
          autoComplete="off"
          aria-hidden="true"
          defaultValue=""
          className="absolute! -left-[9999px] size-px opacity-0"
        />
        <p className="flex gap-2 text-(length:--font-size-small) text-text-secondary">
          <ShieldCheck className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
          <span>
            <PrivacyNotice text={copy.privacyNotice} linkLabel={copy.privacyLinkLabel} />
          </span>
        </p>
        <Button type="submit" block disabled={sendDisabled} aria-disabled={sendDisabled ? "true" : "false"}>
          {busy ? (
            <>
              <LoaderCircle className={cn(iconSize.md, "animate-spin motion-reduce:animate-none")} strokeWidth={ICON_STROKE} aria-hidden="true" />
              <span>{ENQUIRY_COPY.sending}</span>
            </>
          ) : locked ? (
            <span>{ENQUIRY_COPY.tryAgainLater}</span>
          ) : (
            <>
              <span>{copy.submitLabel}</span>
              <ArrowRight className={iconSize.sm} strokeWidth={ICON_STROKE} aria-hidden="true" />
            </>
          )}
        </Button>
        <p role="status" aria-live="polite" hidden={!busy} className="m-0 text-center text-small text-text-secondary">
          {copy.keepOpenText}
        </p>
      </form>
    </Card>
  );
}
