"use client";

import Lenis from "lenis";
import { useEffect } from "react";

/** Inertia scrolling like the reference site. Skipped for users who prefer reduced motion. */
export function SmoothScroll() {
  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const lenis = new Lenis({ autoRaf: true });
    return () => lenis.destroy();
  }, []);
  return null;
}
