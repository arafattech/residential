"use client";

import Link from "next/link";

/** Shown when something breaks on a page (500). The header and footer stay; the visitor can retry or go home. */
export default function ErrorPage({ reset }: { error: Error & { digest?: string }; reset: () => void }) {
  return (
    <section className="flex min-h-[70vh] flex-col items-center justify-center gap-6 px-[var(--gutter)] pt-[var(--header-h)] text-center">
      <p className="m-0 text-accent text-xl font-medium">500</p>
      <h1 className="m-0 text-4xl font-medium uppercase tracking-wide md:text-6xl">Something went wrong</h1>
      <p className="m-0 max-w-md opacity-70">We could not load this page. Please try again in a moment.</p>
      <div className="flex flex-wrap justify-center gap-4">
        <button type="button" onClick={() => reset()} className="border border-current px-8 py-3 text-sm font-medium uppercase tracking-widest transition-colors hover:bg-foreground hover:text-background">
          Try again
        </button>
        <Link href="/" className="border border-current px-8 py-3 text-sm font-medium uppercase tracking-widest transition-colors hover:bg-foreground hover:text-background">
          Back to home
        </Link>
      </div>
    </section>
  );
}
