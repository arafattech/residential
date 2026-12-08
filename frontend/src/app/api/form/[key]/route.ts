import { API_URL } from "@/lib/api";

/** Browser -> Next -> Laravel for the admin-built forms (contact, landowners, clients, ...). */
export async function POST(request: Request, ctx: RouteContext<"/api/form/[key]">) {
  const { key } = await ctx.params;
  const body = await request.json().catch(() => null);
  if (!/^[a-z0-9_-]{1,60}$/i.test(key) || !body || typeof body !== "object") {
    return Response.json({ message: "Invalid request." }, { status: 422 });
  }
  try {
    const res = await fetch(`${API_URL}/forms/${key}/submit`, {
      method: "POST",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        "X-Forwarded-For": request.headers.get("x-forwarded-for") ?? "",
        "User-Agent": request.headers.get("user-agent") ?? "",
      },
      body: JSON.stringify(body),
      cache: "no-store",
    });
    const data = await res.json().catch(() => ({}));
    return Response.json(data, { status: res.status });
  } catch {
    return Response.json({ message: "Service unavailable. Please try again." }, { status: 503 });
  }
}
