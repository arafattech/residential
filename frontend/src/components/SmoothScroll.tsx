"use client";

import Lenis from "lenis";
import { usePathname } from "next/navigation";
import { useEffect, useRef } from "react";

/** Inertia scrolling like the reference site. Skipped for users who prefer reduced motion. */
export function SmoothScroll() {
  const lenis = useRef<Lenis | null>(null);
  const pathname = usePathname();
  const backForward = useRef(false);

  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const instance = new Lenis({ autoRaf: true });
    lenis.current = instance;
    // Back / forward keep the browser's own scroll position; only a clicked link starts at the top.
    const onPop = () => {
      backForward.current = true;
    };
    window.addEventListener("popstate", onPop);
    return () => {
      window.removeEventListener("popstate", onPop);
      instance.destroy();
      lenis.current = null;
    };
  }, []);

  // A new page must open at the top. Next.js scrolls with window.scrollTo, but Lenis ignores that while it is still gliding
  // from the last wheel / touch move and then pulls the page back to where the visitor clicked (e.g. a project far down the
  // list). Moving Lenis itself, without animation, resets its target too.
  useEffect(() => {
    if (backForward.current) {
      backForward.current = false;
      return;
    }
    if (window.location.hash) return; // an anchor link scrolls to its own place
    lenis.current?.scrollTo(0, { immediate: true, force: true });
  }, [pathname]);

  return null;
}
