import { API_URL } from "@/lib/api";

/** Browser -> Next -> Laravel for the job application form (multipart, CV file). */
export async function POST(request: Request) {
  const form = await request.formData().catch(() => null);
  const job = form?.get("job");
  if (!form || typeof job !== "string" || !/^[a-z0-9_-]{1,190}$/i.test(job)) {
    return Response.json({ message: "Invalid request." }, { status: 422 });
  }
  form.delete("job");
  try {
    const res = await fetch(`${API_URL}/jobs/${job}/apply`, {
      method: "POST",
      headers: { Accept: "application/json", "X-Forwarded-For": request.headers.get("x-forwarded-for") ?? "" },
      body: form,
      cache: "no-store",
    });
    const data = await res.json().catch(() => ({}));
    return Response.json(data, { status: res.status });
  } catch {
    return Response.json({ message: "Service unavailable. Please try again." }, { status: 503 });
  }
}
