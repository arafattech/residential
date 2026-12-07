import { Suspense } from "react";

type Ping = { status: string; app: string; time: string };

async function getPing(): Promise<{ data?: Ping; error?: string }> {
  try {
    const res = await fetch(`${process.env.API_URL}/ping`, { cache: "no-store" });
    if (!res.ok) return { error: `HTTP ${res.status}` };
    return { data: (await res.json()) as Ping };
  } catch (e) {
    return { error: (e as Error).message };
  }
}

async function ApiStatus() {
  const { data, error } = await getPing();
  if (!data) {
    return (
      <p className="text-2xl font-medium text-red-700">
        API not reachable: {error}
      </p>
    );
  }
  return (
    <p className="text-accent text-2xl font-medium">
      API connected: {data.app} ({data.status})
    </p>
  );
}

export default function Home() {
  return (
    <main className="flex flex-1 flex-col items-center justify-center gap-6 p-8">
      <h1 className="text-4xl font-medium uppercase tracking-[0.3em]">
        Residential
      </h1>
      <Suspense fallback={<p>Checking API…</p>}>
        <ApiStatus />
      </Suspense>
      <p className="text-sm opacity-60">Phase 0: setup</p>
    </main>
  );
}
