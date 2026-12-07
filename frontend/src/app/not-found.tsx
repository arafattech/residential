import type { Metadata } from "next";
import Link from "next/link";

export const metadata: Metadata = { title: "Page not found", robots: { index: false } };

export default function NotFound() {
  return (
    <section className="flex min-h-[70vh] flex-col items-center justify-center gap-6 px-[var(--gutter)] pt-[var(--header-h)] text-center">
      <p className="m-0 text-accent text-xl font-medium">404</p>
      <h1 className="m-0 text-4xl font-medium uppercase tracking-wide md:text-6xl">Page not found</h1>
      <p className="m-0 max-w-md opacity-70">The page you are looking for does not exist or has moved.</p>
      <Link href="/" className="border border-current px-8 py-3 text-sm font-medium uppercase tracking-widest transition-colors hover:bg-foreground hover:text-background">
        Back to home
      </Link>
    </section>
  );
}
