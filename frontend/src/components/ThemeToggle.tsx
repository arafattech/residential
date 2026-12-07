"use client";

import { useSyncExternalStore } from "react";

type Mode = "light" | "dark";

function subscribe(cb: () => void) {
  const observer = new MutationObserver(cb);
  observer.observe(document.documentElement, { attributes: true, attributeFilter: ["data-theme"] });
  return () => observer.disconnect();
}
const getSnapshot = (): Mode => (document.documentElement.dataset.theme === "dark" ? "dark" : "light");
const getServerSnapshot = (): Mode => "light";

/** LIGHT / DARK pill. The choice is stored in localStorage and applied before first paint (see layout.tsx). */
export function ThemeToggle() {
  const mode = useSyncExternalStore(subscribe, getSnapshot, getServerSnapshot);

  function toggle() {
    const next: Mode = mode === "dark" ? "light" : "dark";
    document.documentElement.dataset.theme = next;
    try {
      localStorage.setItem("site-theme", next);
    } catch {}
  }

  return (
    <button type="button" className="theme-toggle" onClick={toggle} aria-pressed={mode === "dark"} aria-label="Switch between light and dark mode">
      <span suppressHydrationWarning>{mode}</span>
      <span className="toggle-track" aria-hidden>
        <span className="toggle-knob" />
      </span>
    </button>
  );
}
