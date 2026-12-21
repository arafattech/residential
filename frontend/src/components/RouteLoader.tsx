"use client";

import { usePathname } from "next/navigation";
import { useEffect, useState } from "react";

/**
 * Full screen "loading" cover shown while the next page is being fetched (like the original):
 * the page background with the loader image (set in Admin > Site settings > Theme > Loader image) in the middle.
 * It appears the moment a visitor clicks an internal link and goes away when the new page is there.
 */
export function RouteLoader({ src }: { src: string }) {
  const path = usePathname();
  const [target, setTarget] = useState<string | null>(null);
  const loading = target !== null && target !== path;

  // Any page change ends the loading, whichever page it lands on. Without this the clicked address stayed in `target`, so
  // after opening a project the browser Back button (a different path, never a clicked link) looked like "still loading"
  // and the cover stayed up for 12 seconds over a page that was ready.
  const [shownPath, setShownPath] = useState(path);
  if (shownPath !== path) {
    setShownPath(path);
    setTarget(null);
  }

  useEffect(() => {
    const onClick = (e: MouseEvent) => {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const a = (e.target as Element | null)?.closest?.("a");
      if (!a || (a.target && a.target !== "_self") || a.hasAttribute("download")) return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin || url.pathname === location.pathname) return;
      setTarget(url.pathname);
    };
    // capture phase: runs before the Link component calls preventDefault
    document.addEventListener("click", onClick, true);
    return () => document.removeEventListener("click", onClick, true);
  }, []);

  // never leave the cover up for ever (failed navigation)
  useEffect(() => {
    if (!loading) return;
    const t = setTimeout(() => setTarget(null), 12000);
    return () => clearTimeout(t);
  }, [loading]);

  if (!loading) return null;
  return (
    <div className="route-loader" role="status" aria-label="Loading">
      {/* eslint-disable-next-line @next/next/no-img-element */}
      <img src={src} alt="" width={100} height={100} />
    </div>
  );
}
