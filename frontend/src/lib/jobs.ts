import { cached } from "./projects";

export type Job = {
  slug: string;
  position: string;
  department: { name: string; slug: string } | null;
  type: string | null;
  level: string | null;
  location: string | null;
  deadline: string | null;
  published_at: string | null;
};
export type JobDetail = Job & { description: string; seo: { title: string; description: string | null }; updated_at: string };
export type JobList = { departments: { name: string; slug: string }[]; data: Job[] };

export async function getJobs(department = ""): Promise<JobList> {
  const q = department ? `?department=${encodeURIComponent(department)}` : "";
  return (await cached<JobList>(`/jobs${q}`, "jobs")) ?? { departments: [], data: [] };
}
export const getJob = (slug: string) => cached<JobDetail>(`/jobs/${encodeURIComponent(slug)}`, "jobs");
export const getJobSlugs = () => cached<{ slug: string; updated_at: string }[]>("/jobs-slugs", "jobs");
