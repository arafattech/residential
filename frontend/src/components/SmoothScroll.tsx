"use client";

import Lenis from "lenis";
import { usePathname } from "next/navigation";
import { useEffect, useRef } from "react";

let active: Lenis | null = null;

/** Smooth scroll to the top of the page. Lenis owns the scrolling, so a plain window.scrollTo({ behavior: "smooth" }) gets
 *  pulled back by it and stops half way (a second click was needed); use Lenis itself when it is running. */
export function scrollToTop() {
  if (active) active.scrollTo(0, { duration: 1.2 });
  else window.scrollTo({ top: 0, behavior: "smooth" });
}

/** Inertia scrolling like the reference site. Skipped for users who prefer reduced motion. */
export function SmoothScroll() {
  const lenis = useRef<Lenis | null>(null);
  const pathname = usePathname();
  const backForward = useRef(false);

  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const instance = new Lenis({ autoRaf: true });
    lenis.current = instance;
    active = instance;
    // Back / forward keep the browser's own scroll position; only a clicked link starts at the top.
    const onPop = () => {
      backForward.current = true;
    };
    window.addEventListener("popstate", onPop);
    return () => {
      window.removeEventListener("popstate", onPop);
      instance.destroy();
      lenis.current = null;
      active = null;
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
