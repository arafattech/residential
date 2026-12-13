"use client";

import { track } from "@/lib/track";
import { useEffect, useRef, useState, type FormEvent } from "react";
import type { FormDef, FormField } from "@/lib/forms";

type State =
  | { kind: "idle" }
  | { kind: "sending" }
  | { kind: "done"; message: string }
  | { kind: "error"; message: string; fields?: Record<string, string[]> };

const SITE_KEY = process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY;

type Turnstile = { render: (el: HTMLElement, o: { sitekey: string; callback: (t: string) => void; "expired-callback": () => void }) => string; reset: (id?: string) => void };

/** The form fields come from the admin (Forms). Two looks: underline (Contact Us) and box (Landowners, Clients). */
export function DynamicForm({ form }: { form: FormDef }) {
  const [state, setState] = useState<State>({ kind: "idle" });
  const [token, setToken] = useState("");
  const widget = useRef<HTMLDivElement>(null);
  const widgetId = useRef<string | undefined>(undefined);

  useEffect(() => {
    if (!SITE_KEY || !widget.current) return;
    const w = window as unknown as { turnstile?: Turnstile };
    const mount = () => {
      if (!w.turnstile || !widget.current || widgetId.current) return;
      widgetId.current = w.turnstile.render(widget.current, { sitekey: SITE_KEY, callback: setToken, "expired-callback": () => setToken("") });
    };
    if (w.turnstile) return mount();
    const s = document.createElement("script");
    s.src = "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit";
    s.async = true;
    s.onload = mount;
    document.head.appendChild(s);
  }, []);

  async function onSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const el = e.currentTarget;
    const data = new FormData(el);
    // the hidden trap is sent as "website" (what the server checks); its input has a neutral name so autofill does not match it
    const payload: Record<string, unknown> = { website: data.get("hp_check") ?? "", page_url: window.location.href };
    const missing: Record<string, string[]> = {};
    for (const f of form.fields) {
      const v = String(data.get(f.key) ?? "").trim();
      payload[f.key] = v;
      if (f.required && !v) missing[f.key] = [`${f.label.replace(/\*$/, "")} is required.`];
    }
    if (Object.keys(missing).length) return setState({ kind: "error", message: "Please fill the required fields.", fields: missing });
    if (SITE_KEY) payload.captcha = token;
    const q = new URLSearchParams(window.location.search);
    const utm = Object.fromEntries(["utm_source", "utm_medium", "utm_campaign", "utm_term", "utm_content"].flatMap((k) => (q.get(k) ? [[k, q.get(k)]] : [])));
    if (Object.keys(utm).length) payload.utm = utm;

    setState({ kind: "sending" });
    try {
      const res = await fetch(`/api/form/${form.key}`, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(payload) });
      const json = (await res.json().catch(() => ({}))) as { message?: string; errors?: Record<string, string[]> };
      if (res.ok) {
        el.reset();
        track("form_submit", { form: form.key });
        return setState({ kind: "done", message: json.message || form.success_message });
      }
      if (SITE_KEY) (window as unknown as { turnstile?: Turnstile }).turnstile?.reset(widgetId.current);
      setToken("");
      setState({
        kind: "error",
        message: res.status === 429 ? "Too many attempts. Please try again in a minute." : res.status === 422 ? "Please check the highlighted fields." : json.message || "Something went wrong. Please try again.",
        fields: res.status === 422 ? json.errors : undefined,
      });
    } catch {
      setState({ kind: "error", message: "Network problem. Please try again." });
    }
  }

  if (state.kind === "done") {
    return (
      <p className="fm-thanks" role="status">
        {state.message}
      </p>
    );
  }
  const err = (key: string) => (state.kind === "error" ? state.fields?.[key]?.[0] : undefined);

  const control = (f: FormField) => {
    const common = {
      id: `f-${form.key}-${f.key}`,
      name: f.key,
      placeholder: f.placeholder || undefined,
      required: f.required,
      "aria-invalid": !!err(f.key),
      "aria-describedby": err(f.key) ? `e-${form.key}-${f.key}` : undefined,
    };
    return f.type === "textarea" ? <textarea {...common} rows={form.style === "underline" ? 2 : 5} maxLength={3000} /> : <input {...common} type={f.type} maxLength={f.type === "email" ? 160 : 190} autoComplete={f.type === "email" ? "email" : f.type === "tel" ? "tel" : f.key === "name" ? "name" : "off"} />;
  };

  const field = (f: FormField) => (
    <div className={`fm-f fm-f--${f.type}`} key={f.key}>
      <label htmlFor={`f-${form.key}-${f.key}`}>
        {f.label}
        {f.required && <i aria-hidden> *</i>}
        {f.hint && <small>{f.hint}</small>}
      </label>
      {control(f)}
      {err(f.key) && (
        <em id={`e-${form.key}-${f.key}`} role="alert">
          {err(f.key)}
        </em>
      )}
    </div>
  );

  const left = form.fields.filter((f) => f.column !== "right");
  const right = form.fields.filter((f) => f.column === "right");

  return (
    <form className={`fm fm--${form.style}`} onSubmit={onSubmit} noValidate>
      {form.style === "box" ? (
        <div className="fm-cols">
          <div className="fm-col">{left.map(field)}</div>
          <div className="fm-col">{right.length ? right.map(field) : null}</div>
        </div>
      ) : (
        <div className="fm-stack">{form.fields.map(field)}</div>
      )}
      <input name="hp_check" className="fm-hp" tabIndex={-1} autoComplete="off" aria-hidden />
      {SITE_KEY && <div ref={widget} className="fm-captcha" />}
      {state.kind === "error" && (
        <p className="fm-error" role="alert">
          {state.message}
        </p>
      )}
      <button className="fm-submit" type="submit" disabled={state.kind === "sending"}>
        <span className="fm-arrow" aria-hidden>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
        </span>
        {state.kind === "sending" ? <span className="loader-img" role="status" aria-label="Sending" /> : form.submit_label}
      </button>
    </form>
  );
}
