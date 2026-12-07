"use client";

/** Last-resort page if the layout itself fails (for example the API is down while the shell is built). */
export default function GlobalError({ reset }: { error: Error & { digest?: string }; reset: () => void }) {
  return (
    <html lang="en">
      <head>
        <title>Something went wrong</title>
        <meta name="robots" content="noindex" />
      </head>
      <body style={{ margin: 0, fontFamily: "system-ui, sans-serif", background: "#fffaf4", color: "#222", display: "grid", minHeight: "100vh", placeItems: "center", textAlign: "center" }}>
        <div style={{ padding: 24 }}>
          <p style={{ margin: 0, color: "#8e8a1f", fontSize: 20 }}>500</p>
          <h1 style={{ fontWeight: 500, textTransform: "uppercase", letterSpacing: "0.05em" }}>Something went wrong</h1>
          <p style={{ opacity: 0.7 }}>Please try again in a moment.</p>
          <button type="button" onClick={() => reset()} style={{ border: "1px solid currentColor", background: "none", padding: "12px 32px", textTransform: "uppercase", letterSpacing: "0.1em", cursor: "pointer" }}>
            Try again
          </button>
        </div>
      </body>
    </html>
  );
}
