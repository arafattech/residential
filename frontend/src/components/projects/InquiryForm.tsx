"use client";

import { track } from "@/lib/track";
import { useState, type FormEvent } from "react";
import { TurnstileBox, useTurnstile } from "@/components/forms/useTurnstile";

type State = { kind: "idle" } | { kind: "sending" } | { kind: "done" } | { kind: "error"; message: string; fields?: Record<string, string[]> };

export function InquiryForm({ project, pageUrl }: { project: string; pageUrl: string }) {
  const [state, setState] = useState<State>({ kind: "idle" });
  const captcha = useTurnstile();

  async function onSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = e.currentTarget;
    const data = Object.fromEntries(new FormData(form).entries());
    const stop = captcha.blocker();
    if (stop) return setState({ kind: "error", message: stop });
    setState({ kind: "sending" });
    try {
      const res = await fetch("/api/inquiry", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ ...data, project, page_url: pageUrl, ...(captcha.enabled && { captcha: captcha.token }) }),
      });
      if (res.ok) {
        form.reset();
        track("form_submit", { form: "project_inquiry", project });
        setState({ kind: "done" });
        return;
      }
      const json = (await res.json().catch(() => ({}))) as { message?: string; errors?: Record<string, string[]> };
      captcha.reset();
      setState({ kind: "error", message: res.status === 429 ? "Too many attempts. Please try again in a minute." : json.errors?.captcha?.[0] ?? (json.message || "Something went wrong."), fields: json.errors?.captcha ? undefined : json.errors });
    } catch {
      captcha.reset();
      setState({ kind: "error", message: "Network problem. Please try again." });
    }
  }

  if (state.kind === "done") {
    return (
      <p className="inq-thanks" role="status">
        Thank you. Our team will contact you shortly.
      </p>
    );
  }
  const err = (name: string) => (state.kind === "error" ? state.fields?.[name]?.[0] : undefined);

  return (
    <form className="inq-form" onSubmit={onSubmit} noValidate>
      <div className="inq-row">
        <label>
          <span className="sr-only-text">Name</span>
          <input name="name" placeholder="Name" required maxLength={120} autoComplete="name" aria-invalid={!!err("name")} />
          {err("name") && <em>{err("name")}</em>}
        </label>
        <label>
          <span className="sr-only-text">Contact Number</span>
          <input name="phone" type="tel" placeholder="Contact Number" required maxLength={30} autoComplete="tel" aria-invalid={!!err("phone")} />
          {err("phone") && <em>{err("phone")}</em>}
        </label>
      </div>
      <div className="inq-row">
        <label>
          <span className="sr-only-text">Email</span>
          <input name="email" type="email" placeholder="Email" maxLength={160} autoComplete="email" aria-invalid={!!err("email")} />
          {err("email") && <em>{err("email")}</em>}
        </label>
        <label>
          <span className="sr-only-text">Message</span>
          <input name="message" placeholder="Message" maxLength={2000} />
        </label>
      </div>
      {/* honeypot: real visitors never see or fill this */}
      <input name="website" tabIndex={-1} autoComplete="off" aria-hidden className="inq-hp" />
      <TurnstileBox enabled={captcha.enabled} boxRef={captcha.box} />
      {state.kind === "error" && !state.fields && (
        <p className="inq-error" role="alert">
          {state.message}
        </p>
      )}
      <button type="submit" className="inq-submit" disabled={state.kind === "sending"}>
        {state.kind === "sending" ? <span className="loader-img" role="status" aria-label="Sending" /> : "Submit"}
      </button>
    </form>
  );
}
