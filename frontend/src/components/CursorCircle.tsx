"use client";

import { useEffect, useRef } from "react";

/**
 * The round olive "View Project" label that follows the mouse over project cards (like the original).
 * Put `data-cursor="View Project"` on any element: the circle shows that text while the mouse is over it.
 * Mouse only: nothing is shown on touch screens. One circle for the whole site, moved without re-rendering.
 */
export function CursorCircle() {
  const box = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const el = box.current;
    if (!el || !window.matchMedia("(hover: hover) and (pointer: fine)").matches) return;
    const calm = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    let tx = 0;
    let ty = 0;
    let x = 0;
    let y = 0;
    let moved = false;
    let raf = 0;

    const frame = () => {
      raf = 0;
      // the circle trails the mouse a little (eases toward it)
      const k = calm ? 1 : 0.2;
      x += (tx - x) * k;
      y += (ty - y) * k;
      el.style.left = `${x}px`;
      el.style.top = `${y}px`;
      if (Math.abs(tx - x) > 0.3 || Math.abs(ty - y) > 0.3) raf = requestAnimationFrame(frame);
    };
    const kick = () => {
      if (!raf) raf = requestAnimationFrame(frame);
    };
    const show = (label: string | null) => {
      if (label) el.textContent = label;
      el.classList.toggle("is-on", !!label);
    };

    const onMove = (e: PointerEvent) => {
      if (e.pointerType !== "mouse") return;
      tx = e.clientX;
      ty = e.clientY;
      if (!moved) {
        moved = true;
        x = tx;
        y = ty;
      }
      const hit = (e.target as Element | null)?.closest?.("[data-cursor]");
      show(hit ? hit.getAttribute("data-cursor") : null);
      kick();
    };
    const onLeave = () => show(null);

    document.addEventListener("pointermove", onMove, { passive: true });
    document.documentElement.addEventListener("pointerleave", onLeave);
    window.addEventListener("blur", onLeave);
    return () => {
      document.removeEventListener("pointermove", onMove);
      document.documentElement.removeEventListener("pointerleave", onLeave);
      window.removeEventListener("blur", onLeave);
      if (raf) cancelAnimationFrame(raf);
    };
  }, []);

  return <div ref={box} className="cursor-circle" aria-hidden />;
}
