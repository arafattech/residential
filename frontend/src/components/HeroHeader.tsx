"use client";

import { useEffect } from "react";

/** Marks the page as starting with a dark photo hero, so the header is drawn in white until the visitor scrolls. */
export function HeroHeader() {
  useEffect(() => {
    document.documentElement.setAttribute("data-hero", "");
    return () => document.documentElement.removeAttribute("data-hero");
  }, []);
  return null;
}
