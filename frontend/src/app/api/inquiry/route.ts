import { API_URL } from "@/lib/api";

/** Browser -> Next -> Laravel. Keeps the API address private to the server and avoids CORS. */
export async function POST(request: Request) {
  const body = (await request.json().catch(() => null)) as Record<string, unknown> | null;
  const slug = typeof body?.project === "string" ? body.project : "";
  if (!body || !/^[a-z0-9-]{1,120}$/i.test(slug)) {
    return Response.json({ message: "Invalid request." }, { status: 422 });
  }
  const { project: _project, ...fields } = body;
  void _project;
  try {
    const res = await fetch(`${API_URL}/projects/${slug}/inquiry`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-Forwarded-For": request.headers.get("x-forwarded-for") ?? "",
      },
      body: JSON.stringify(fields),
      cache: "no-store",
    });
    const data = await res.json().catch(() => ({}));
    return Response.json(data, { status: res.status });
  } catch {
    return Response.json({ message: "Service unavailable. Please try again." }, { status: 503 });
  }
}
