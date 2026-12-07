import type { Metadata } from "next";
import localFont from "next/font/local";
import "./globals.css";

const avenir = localFont({
  src: [
    { path: "./fonts/Avenir-Roman.woff2", weight: "400", style: "normal" },
    { path: "./fonts/Avenir-Medium.woff2", weight: "500", style: "normal" },
    { path: "./fonts/Avenir-Black.woff2", weight: "900", style: "normal" },
  ],
  variable: "--font-avenir",
  display: "swap",
  fallback: ["sans-serif"],
});

export const metadata: Metadata = {
  title: "Residential",
  description: "Residential and commercial developments.",
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="en" className={`${avenir.variable} h-full antialiased`}>
      <body className="min-h-full flex flex-col">{children}</body>
    </html>
  );
}
