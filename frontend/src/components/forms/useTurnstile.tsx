"use client";

import { useCallback, useEffect, useState } from "react";

/**
 * Cloudflare Turnstile for the public forms (contact forms, project inquiry, job application): tells a visitor from a script.
 * Switched on by NEXT_PUBLIC_TURNSTILE_SITE_KEY (the secret is TURNSTILE_SECRET on the Laravel side); without the key every
 * form works as before. Usage in a form:
 *
 *   const captcha = useTurnstile();
 *   ...  <TurnstileBox enabled={captcha.enabled} boxRef={captcha.box} />   (where the widget is drawn, above the submit button)
 *   ...  on submit:  const stop = captcha.blocker(); if (stop) return setState({ kind: "error", message: stop });
 *        send  captcha.token  as the field `captcha`;  after every answer that is not a success call captcha.reset()
 *        (a token works only once, and the server checks it before anything else).
 *
 * The widget is shown on every page load ("always"): a visitor sees it check them (the Cloudflare box, then "Success!"), and a
 * doubtful one gets a tick box to press. Change `appearance` below to "interaction-only" to hide it from everyone who is not doubtful.
 */
const SITE_KEY = process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY;

type Api = {
  render: (el: HTMLElement, o: Record<string, unknown>) => string;
  reset: (id?: string) => void;
  remove: (id?: string) => void;
};
const api = () => (window as unknown as { turnstile?: Api }).turnstile;

/** what the codes Cloudflare sends back to `error-callback` mean for whoever sets the site up */
const HINTS: Record<string, string> = {
  "110200": "110200: this domain is not in the widget's hostname list in Cloudflare (add localhost for local work)",
  "110100": "110100: the site key is not valid",
  "110110": "110110: the site key is not valid",
  "110000": "110000: the site key is missing or wrong",
};

/** the id Cloudflare gave to the widget drawn in each box */
const widgets = new WeakMap<HTMLElement, string>();

let loading: Promise<Api> | null = null;
function load(): Promise<Api> {
  const ready = api();
  if (ready) return Promise.resolve(ready);
  loading ??= new Promise<Api>((resolve, reject) => {
    const s = document.createElement("script");
    s.src = "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit";
    s.async = true;
    s.onload = () => {
      const t = api();
      if (t) resolve(t);
      else reject(new Error("Turnstile did not start"));
    };
    s.onerror = () => {
      loading = null; // blocked or offline: let the next form try again
      reject(new Error("Turnstile did not load"));
    };
    document.head.appendChild(s);
  });
  return loading;
}

export function useTurnstile() {
  const [box, setBox] = useState<HTMLDivElement | null>(null); // a callback ref: the widget is drawn when the div exists
  const [token, setToken] = useState("");
  const [failed, setFailed] = useState(false);
  const [code, setCode] = useState(""); // Cloudflare's own error code, shown only while developing

  useEffect(() => {
    const el = box;
    if (!SITE_KEY || !el) return;
    let gone = false;
    load()
      .then((t) => {
        if (gone || widgets.has(el)) return;
        widgets.set(el, t.render(el, {
          sitekey: SITE_KEY,
          appearance: "always",
          theme: document.documentElement.dataset.theme === "dark" ? "dark" : "light",
          callback: (value: string) => {
            setToken(value);
            setFailed(false);
            setCode("");
          },
          "expired-callback": () => setToken(""),
          "error-callback": (errorCode: unknown) => {
            setToken("");
            setFailed(true);
            setCode(String(errorCode ?? ""));
          },
        }));
      })
      .catch(() => {
        if (!gone) setFailed(true);
      });
    return () => {
      gone = true;
      const id = widgets.get(el);
      if (id) api()?.remove(id);
      widgets.delete(el);
    };
  }, [box]);

  /** Gets a fresh token. Call it after every answer from the server that is not a success. */
  const reset = useCallback(() => {
    setToken("");
    const id = box && widgets.get(box);
    if (id) api()?.reset(id);
  }, [box]);

  /** null = go ahead and send; otherwise the sentence to show the visitor. */
  const blocker = useCallback((): string | null => {
    if (!SITE_KEY || token) return null;
    if (!failed) return "Please wait a moment while we check that you are not a robot, then press Submit again.";
    const base = "The security check could not load. Please reload the page and try again.";
    // visitors get the plain sentence; whoever builds the site also gets the reason
    return process.env.NODE_ENV === "production" ? base : `${base} (${HINTS[code] ?? (code ? `Cloudflare error ${code}` : "script blocked or offline")})`;
  }, [token, failed, code]);

  return { enabled: Boolean(SITE_KEY), box: setBox, token, reset, blocker };
}

/** The spot where the widget is drawn. Nothing at all when Turnstile is off. */
export function TurnstileBox({ enabled, boxRef }: { enabled: boolean; boxRef: (el: HTMLDivElement | null) => void }) {
  return enabled ? <div ref={boxRef} className="fm-captcha" /> : null;
}
