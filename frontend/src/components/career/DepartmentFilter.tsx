"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";

/** "Filter by Department" dropdown. Each option is a normal link (?department=slug), so it also works without JavaScript. */
export function DepartmentFilter({ departments, current }: { departments: { name: string; slug: string }[]; current: string }) {
  const [open, setOpen] = useState(false);
  const box = useRef<HTMLDivElement>(null);
  const label = departments.find((d) => d.slug === current)?.name ?? "Filter by Department";

  useEffect(() => {
    if (!open) return;
    const close = (e: MouseEvent | KeyboardEvent) => {
      if (e instanceof KeyboardEvent ? e.key === "Escape" : !box.current?.contains(e.target as Node)) setOpen(false);
    };
    document.addEventListener("mousedown", close);
    document.addEventListener("keydown", close);
    return () => {
      document.removeEventListener("mousedown", close);
      document.removeEventListener("keydown", close);
    };
  }, [open]);

  return (
    <div className="cj-filter" ref={box}>
      <button type="button" aria-expanded={open} aria-haspopup="listbox" onClick={() => setOpen((o) => !o)}>
        <span>{label}</span>
        <svg width="10" height="6" viewBox="0 0 10 6" fill="none" stroke="currentColor" aria-hidden style={{ transform: open ? "rotate(180deg)" : undefined }}><path d="m1 1 4 4 4-4" /></svg>
      </button>
      {open && (
        <ul role="listbox">
          <li>
            <Link href="/career" scroll={false} onClick={() => setOpen(false)} aria-selected={!current}>
              All
            </Link>
          </li>
          {departments.map((d) => (
            <li key={d.slug}>
              <Link href={`/career?department=${d.slug}`} scroll={false} onClick={() => setOpen(false)} aria-selected={current === d.slug}>
                {d.name}
              </Link>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
