"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useRef, useState, type CSSProperties, type FormEvent } from "react";
import type { Layout, MenuNode } from "@/lib/api";
import { ChevronLeft, ChevronRight, CloseIcon, SearchIcon, type SocialKey } from "./Icons";
import { SocialIcons } from "./SocialIcons";
import { ThemeToggle } from "./ThemeToggle";

type Props = {
  siteName: string;
  logoLight: string | null;
  logoDark: string | null;
  menu: MenuNode[];
  social: { key: SocialKey; url: string }[];
  brochure: Layout["brochure"];
};

function isInternal(url: string) {
  return url.startsWith("/") && !url.startsWith("//");
}

function MenuLink({ node, onNavigate }: { node: MenuNode; onNavigate: () => void }) {
  const url = node.url ?? "#";
  if (isInternal(url)) {
    return (
      <Link href={url} onClick={onNavigate}>
        {node.label}
      </Link>
    );
  }
  return (
    <a href={url} onClick={onNavigate} {...(node.new_tab ? { target: "_blank", rel: "noopener noreferrer" } : {})}>
      {node.label}
    </a>
  );
}

export function SiteHeader({ siteName, logoLight, logoDark, menu, social, brochure }: Props) {
  const router = useRouter();
  const [open, setOpen] = useState(false);
  const [view, setView] = useState<number | null>(null); // id of the open sub-menu, null = top level
  const [scrolled, setScrolled] = useState(false);
  const [hidden, setHidden] = useState(false);
  const [query, setQuery] = useState("");
  const closeRef = useRef<HTMLButtonElement>(null);
  const menuButtonRef = useRef<HTMLButtonElement>(null);

  // Header hides while scrolling down and returns on scroll up, like the reference site.
  useEffect(() => {
    let last = window.scrollY;
    const onScroll = () => {
      const y = window.scrollY;
      setScrolled(y > 10);
      if (Math.abs(y - last) > 6) {
        setHidden(y > last && y > 120);
        last = y;
      }
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  // While the menu is open: lock page scroll, Escape closes, focus moves into the panel.
  useEffect(() => {
    if (!open) return;
    const html = document.documentElement;
    const previous = html.style.overflow;
    html.style.overflow = "hidden";
    closeRef.current?.focus();
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") {
        setOpen(false);
        setView(null);
        menuButtonRef.current?.focus();
      }
    };
    window.addEventListener("keydown", onKey);
    return () => {
      html.style.overflow = previous;
      window.removeEventListener("keydown", onKey);
    };
  }, [open]);

  const close = () => {
    setOpen(false);
    setView(null);
  };

  function onSearch(e: FormEvent) {
    e.preventDefault();
    const q = query.trim();
    close();
    router.push(q ? `/projects?q=${encodeURIComponent(q)}` : "/projects");
  }

  const parents = menu.filter((n) => n.children.length > 0);

  return (
    <>
      <header className="site-header" data-scrolled={scrolled} data-hidden={hidden && !open} data-brochure={brochure?.in_header ? "true" : undefined}>
        <Link href="/" className="brand" aria-label={`${siteName} home`}>
          {logoLight ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img className="logo-light" src={logoLight} alt={siteName} width={190} height={46} />
          ) : (
            <span className="text-xl font-medium">{siteName}</span>
          )}
          {logoDark && (
            // eslint-disable-next-line @next/next/no-img-element
            <img className="logo-dark" src={logoDark} alt="" aria-hidden width={190} height={46} />
          )}
        </Link>

        <div className="header-actions">
          {brochure?.in_header && (
            <Link href="/brochure" className="brochure-button">
              {brochure.label}
            </Link>
          )}
          <ThemeToggle />
          <button
            ref={menuButtonRef}
            type="button"
            className="menu-button"
            onClick={() => setOpen(true)}
            aria-expanded={open}
            aria-controls="site-menu"
          >
            <span className="menu-label">Menu</span>
            <span className="burger" aria-hidden>
              <i />
              <i />
            </span>
          </button>
        </div>
      </header>

      <div className="menu-overlay" data-open={open} onClick={close} aria-hidden data-lenis-prevent />

      <aside id="site-menu" className="menu-panel" data-open={open} inert={!open} role="dialog" aria-modal="true" aria-label="Site menu" data-lenis-prevent>
        <div className="menu-top">
          {view !== null ? (
            <button type="button" onClick={() => setView(null)}>
              <ChevronLeft width={6} height={15} />
              Back
            </button>
          ) : (
            <span />
          )}
          <button ref={closeRef} type="button" onClick={close}>
            Close
            <CloseIcon width={16} height={16} />
          </button>
        </div>

        <nav className="menu-views" aria-label="Main">
          {/* Top level: every link is a real <a href>, so crawlers can follow the whole menu */}
          <div className="menu-view menu-view--main" data-active={view === null} inert={view !== null}>
            <form className="menu-search" role="search" action="/projects" onSubmit={onSearch} style={{ "--i": 0 } as CSSProperties}>
              <SearchIcon width={20} height={20} />
              <input type="search" name="q" value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Search Projects" aria-label="Search projects" />
            </form>
            <ul className="menu-list">
              {menu.map((node, i) => (
                <li key={node.id} style={{ "--i": i + 1 } as CSSProperties}>
                  {node.children.length ? (
                    <button type="button" onClick={() => setView(node.id)} aria-haspopup="true">
                      {node.label}
                      <ChevronRight width={16} height={16} />
                    </button>
                  ) : (
                    <MenuLink node={node} onNavigate={close} />
                  )}
                </li>
              ))}
              {brochure?.in_menu && (
                <li style={{ "--i": menu.length + 1 } as CSSProperties}>
                  <Link href="/brochure" onClick={close}>
                    {brochure.label}
                  </Link>
                </li>
              )}
            </ul>
          </div>

          {parents.map((parent) => (
            <div key={parent.id} className="menu-view" data-active={view === parent.id} inert={view !== parent.id}>
              <h2 className="menu-view-title">{parent.url ? <MenuLink node={parent} onNavigate={close} /> : parent.label}</h2>
              <ul className="menu-list is-sub">
                {parent.children.map((child, i) => (
                  <li key={child.id} style={{ "--i": i } as CSSProperties}>
                    <MenuLink node={child} onNavigate={close} />
                  </li>
                ))}
              </ul>
            </div>
          ))}
        </nav>

        {social.length > 0 && (
          <div className="menu-social">
            <h2>Follow Us</h2>
            <SocialIcons items={social} />
          </div>
        )}
      </aside>
    </>
  );
}
