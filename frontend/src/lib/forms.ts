import { cacheLife, cacheTag } from "next/cache";
import { API_URL } from "./api";

export type FormField = {
  key: string;
  label: string;
  type: "text" | "email" | "tel" | "textarea";
  required: boolean;
  placeholder?: string | null;
  hint?: string | null;
  column?: "left" | "right";
};

export type FormDef = {
  key: string;
  style: "underline" | "box";
  submit_label: string;
  success_message: string;
  fields: FormField[];
};

async function fetchForm(key: string): Promise<FormDef | null> {
  "use cache";
  cacheLife({ stale: 300, revalidate: 60, expire: 3600 });
  cacheTag("forms");
  const res = await fetch(`${API_URL}/forms/${encodeURIComponent(key)}`);
  if (!res.ok) return null;
  return (await res.json()) as FormDef;
}

/** A form made in the admin (Forms). Null if it does not exist or is switched off. */
export const getForm = (key: string) => fetchForm(key).catch(() => null);
