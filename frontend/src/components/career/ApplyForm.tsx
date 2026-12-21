"use client";

import { track } from "@/lib/track";
import { useState, type FormEvent } from "react";
import { TurnstileBox, useTurnstile } from "@/components/forms/useTurnstile";

type State = { kind: "idle" } | { kind: "sending" } | { kind: "done" } | { kind: "error"; message: string; fields?: Record<string, string[]> };

const MAX = 5 * 1024 * 1024;

export function ApplyForm({ job }: { job: string }) {
  const [state, setState] = useState<State>({ kind: "idle" });
  const captcha = useTurnstile();

  async function onSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = e.currentTarget;
    const data = new FormData(form);
    const cv = data.get("cv");
    if (!(cv instanceof File) || cv.size === 0) return setState({ kind: "error", message: "Please attach your CV.", fields: { cv: ["Please attach your CV (PDF or Word)."] } });
    if (cv.size > MAX) return setState({ kind: "error", message: "The CV is too large.", fields: { cv: ["The CV must be 5 MB or smaller."] } });
    if (!/\.(pdf|docx?)$/i.test(cv.name)) return setState({ kind: "error", message: "Wrong file type.", fields: { cv: ["Use a PDF or Word file."] } });
    const stop = captcha.blocker();
    if (stop) return setState({ kind: "error", message: stop });
    data.set("job", job);
    if (captcha.enabled) data.set("captcha", captcha.token);
    setState({ kind: "sending" });
    try {
      const res = await fetch("/api/job-application", { method: "POST", body: data });
      if (res.ok) {
        form.reset();
        track("form_submit", { form: "job_application", job });
        return setState({ kind: "done" });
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
        Thank you. We received your application and will be in touch if your profile matches.
      </p>
    );
  }
  const err = (name: string) => (state.kind === "error" ? state.fields?.[name]?.[0] : undefined);

  return (
    <form className="inq-form" onSubmit={onSubmit} noValidate>
      <div className="inq-row">
        <label>
          <span className="sr-only-text">Name</span>
          <input name="name" placeholder="Full name" required maxLength={120} autoComplete="name" aria-invalid={!!err("name")} />
          {err("name") && <em>{err("name")}</em>}
        </label>
        <label>
          <span className="sr-only-text">Email</span>
          <input name="email" type="email" placeholder="Email" required maxLength={160} autoComplete="email" aria-invalid={!!err("email")} />
          {err("email") && <em>{err("email")}</em>}
        </label>
      </div>
      <div className="inq-row">
        <label>
          <span className="sr-only-text">Phone</span>
          <input name="phone" type="tel" placeholder="Phone number" required maxLength={40} autoComplete="tel" aria-invalid={!!err("phone")} />
          {err("phone") && <em>{err("phone")}</em>}
        </label>
        <label>
          <span className="sr-only-text">Message</span>
          <input name="message" placeholder="Short note (optional)" maxLength={3000} />
        </label>
      </div>
      <label className="ap-file">
        <span>Your CV (PDF or Word, up to 5 MB)</span>
        <input name="cv" type="file" accept=".pdf,.doc,.docx,application/pdf" required aria-invalid={!!err("cv")} />
        {err("cv") && <em>{err("cv")}</em>}
      </label>
      <input name="website" className="inq-hp" tabIndex={-1} autoComplete="off" aria-hidden />
      <TurnstileBox enabled={captcha.enabled} boxRef={captcha.box} />
      {state.kind === "error" && !state.fields && <p className="inq-error" role="alert">{state.message}</p>}
      <button className="inq-submit" type="submit" disabled={state.kind === "sending"}>
        {state.kind === "sending" ? <span className="loader-img" role="status" aria-label="Sending" /> : "Apply now"}
      </button>
    </form>
  );
}
