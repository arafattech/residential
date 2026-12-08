/**
 * Analytics events. Safe to call anywhere on the client: if GTM / GA4 / Meta Pixel are not set up in
 * admin (Site settings > Analytics & SEO) nothing is sent.
 */
type Win = Window & { dataLayer?: unknown[]; gtag?: (...a: unknown[]) => void; fbq?: (...a: unknown[]) => void };

export function track(event: string, params: Record<string, string | number | boolean | undefined> = {}) {
  if (typeof window === "undefined") return;
  const w = window as Win;
  try {
    w.dataLayer?.push({ event, ...params });
    // with GA4 loaded directly (no GTM) gtag also needs the call
    if (typeof w.gtag === "function") w.gtag("event", event, params);
    if (typeof w.fbq === "function" && event === "form_submit") w.fbq("track", "Lead");
  } catch {
    // tracking must never break the page
  }
}
