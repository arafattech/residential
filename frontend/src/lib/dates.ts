/** Date parts for the big day number on cards (UTC, so the server and browser always agree). */
export function dateParts(iso: string | null) {
  if (!iso) return { day: "", month: "", full: "" };
  const d = new Date(iso);
  const month = d.toLocaleString("en-GB", { month: "short", timeZone: "UTC" }).replace("Sept", "Sep");
  return {
    day: String(d.getUTCDate()).padStart(2, "0"),
    month: `${month} ${d.getUTCFullYear()}`,
    full: `${d.getUTCDate()} ${month} ${d.getUTCFullYear()}`,
  };
}
