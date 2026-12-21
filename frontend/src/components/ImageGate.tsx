"use client";

import { useLayoutEffect, useRef, useState, useSyncExternalStore } from "react";
import { createPortal } from "react-dom";

/**
 * Keeps the loader cover up until the big picture at the top of a page (its banner / hero) is really on screen, so the visitor
 * does not watch it appear bit by bit. Put it INSIDE the section that holds the picture: it waits for that section's pictures
 * that load at once (`priority` ones; the lazy ones further down are not waited for), and never for longer than MAX_WAIT, so a
 * broken or slow picture cannot hold the page.
 *
 * The cover looks exactly like the one shown while changing pages (RouteLoader), so one replaces the other without a jump. It
 * is drawn straight into <body>: inside the page it would sit under the header, because the page fade makes its own layer.
 * Pictures that are already there when the page appears (cached) never show the cover at all.
 */
const MAX_WAIT = 8000;
const nothing = () => () => {};

export function ImageGate() {
  const marker = useRef<HTMLSpanElement>(null);
  const [done, setDone] = useState(false);
  const client = useSyncExternalStore(nothing, () => true, () => false); // false while the server HTML is being hydrated

  useLayoutEffect(() => {
    const section = marker.current?.parentElement;
    const waiting = [...(section?.querySelectorAll<HTMLImageElement>("img:not([loading='lazy'])") ?? [])].filter((img) => !img.complete);
    let left = waiting.length;
    const finish = () => setDone(true);
    const one = () => {
      if (--left <= 0) finish();
    };
    if (!left) return finish(); // before the first paint: nothing to wait for, so no cover flashes
    waiting.forEach((img) => {
      img.addEventListener("load", one, { once: true });
      img.addEventListener("error", one, { once: true });
    });
    const timer = setTimeout(finish, MAX_WAIT);
    return () => {
      clearTimeout(timer);
      waiting.forEach((img) => {
        img.removeEventListener("load", one);
        img.removeEventListener("error", one);
      });
    };
  }, []);

  return (
    <>
      <span ref={marker} hidden />
      {client && !done && createPortal(<div className="image-gate" role="status" aria-label="Loading" />, document.body)}
    </>
  );
}
