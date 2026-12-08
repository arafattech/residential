"use client";

import { useRouter } from "next/navigation";
import { useEffect, useRef, useState, useTransition } from "react";
import type { Named } from "@/lib/projects";

type Props = {
  statuses: Named[];
  locations: Named[];
  types: Named[];
  /** status "all" means the visitor cleared the status filter */
  current: { status: string; location: string; type: string; q: string };
  /** status shown when the URL has none (the landing page's own status) */
  defaultStatus: string;
  clearHref: string;
};

function Dropdown({
  label,
  value,
  options,
  onChange,
  clearable,
}: {
  label: string;
  value: string;
  options: { value: string; label: string }[];
  onChange: (v: string) => void;
  clearable: boolean;
}) {
  const [open, setOpen] = useState(false);
  const box = useRef<HTMLDivElement>(null);
  const selected = options.find((o) => o.value === value);

  useEffect(() => {
    if (!open) return;
    const close = (e: Event) => {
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
    <div className="pf-dropdown" ref={box} data-open={open}>
      <button type="button" className="pf-trigger" aria-haspopup="listbox" aria-expanded={open} onClick={() => setOpen((o) => !o)}>
        <span>{selected ? selected.label : label}</span>
        <svg width="12" height="7" viewBox="0 0 12 7" fill="none" stroke="currentColor" strokeWidth="1.4" aria-hidden><path d="m1 1 5 5 5-5" /></svg>
      </button>
      {selected && clearable && (
        <button type="button" className="pf-x" aria-label={`Clear ${label}`} onClick={() => onChange("")}>
          ×
        </button>
      )}
      {open && (
        <ul className="pf-menu" role="listbox" data-lenis-prevent aria-label={label}>
          {options.map((o) => (
            <li key={o.value} role="option" aria-selected={o.value === value}>
              <button
                type="button"
                data-active={o.value === value}
                onClick={() => {
                  onChange(o.value);
                  setOpen(false);
                }}
              >
                {o.label}
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

export function ProjectFilters({ statuses, locations, types, current, defaultStatus, clearHref }: Props) {
  const router = useRouter();
  const [pending, startTransition] = useTransition();
  const [q, setQ] = useState(current.q);
  const timer = useRef<ReturnType<typeof setTimeout>>(undefined);

  // keep the input in step when the URL changes from outside (Clear, back button)
  const [seenQ, setSeenQ] = useState(current.q);
  if (seenQ !== current.q) {
    setSeenQ(current.q);
    setQ(current.q);
  }
  useEffect(() => {
    document.documentElement.toggleAttribute("data-filtering", pending);
  }, [pending]);

  const navigate = (next: Partial<typeof current>) => {
    const merged = { ...current, ...next };
    const params = new URLSearchParams();
    // /projects shows Ongoing when no status is in the URL, so only that one can be left out
    if (merged.status && merged.status !== "ongoing") params.set("status", merged.status);
    if (merged.location) params.set("location", merged.location);
    if (merged.type) params.set("type", merged.type);
    if (merged.q.trim()) params.set("q", merged.q.trim());
    const qs = params.toString();
    startTransition(() => router.replace(qs ? `/projects?${qs}` : "/projects", { scroll: false }));
  };

  const onSearch = (value: string) => {
    setQ(value);
    clearTimeout(timer.current);
    timer.current = setTimeout(() => navigate({ q: value }), 350);
  };

  // clearing the status shows every status; picking the default status is the same as no filter
  const statusValue = current.status === "all" ? "" : current.status;
  const dirty = current.status !== defaultStatus || !!current.location || !!current.type || !!current.q;

  return (
    <form className="pf-bar" role="search" aria-label="Filter projects" onSubmit={(e) => { e.preventDefault(); clearTimeout(timer.current); navigate({ q }); }}>
      <div className="pf-fields">
        <Dropdown label="All Location" value={current.location} clearable options={locations.map((l) => ({ value: l.slug, label: l.name }))} onChange={(v) => navigate({ location: v })} />
        <Dropdown label="All Status" value={statusValue} clearable options={statuses.map((s) => ({ value: s.slug, label: s.name }))} onChange={(v) => navigate({ status: v || "all" })} />
        <Dropdown label="Project Type" value={current.type} clearable options={types.map((t) => ({ value: t.slug, label: t.name }))} onChange={(v) => navigate({ type: v })} />
      </div>
      <div className="pf-search">
        <input type="search" name="q" value={q} onChange={(e) => onSearch(e.target.value)} placeholder="Search Projects" aria-label="Search projects" autoComplete="off" />
        {dirty && (
          <button type="button" className="pf-clear" onClick={() => { setQ(""); startTransition(() => router.replace(clearHref, { scroll: false })); }}>
            Clear
          </button>
        )}
      </div>
    </form>
  );
}
