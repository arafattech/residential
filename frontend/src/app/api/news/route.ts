import { API_URL } from "@/lib/api";

/** Browser -> Next -> Laravel: next page of news for the "load more on scroll" list. */
export async function GET(request: Request) {
  const sp = new URL(request.url).searchParams;
  const kind = sp.get("kind") ?? "";
  const page = Math.min(100, Math.max(1, parseInt(sp.get("page") ?? "1", 10) || 1));
  const q = new URLSearchParams({ page: String(page), per_page: "12" });
  if (kind === "news" || kind === "event") q.set("kind", kind);
  try {
    const res = await fetch(`${API_URL}/news?${q}`, { next: { revalidate: 60, tags: ["news"] } });
    return Response.json(await res.json(), { status: res.status });
  } catch {
    return Response.json({ message: "Service unavailable." }, { status: 503 });
  }
}
