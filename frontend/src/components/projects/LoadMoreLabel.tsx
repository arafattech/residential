"use client";

import { useLinkStatus } from "next/link";

/** Text of the "Load more" link; while the next projects are coming it shows the loader image instead. */
export function LoadMoreLabel({ count }: { count: number }) {
  const { pending } = useLinkStatus();
  return pending ? <span className="loader-img" role="status" aria-label="Loading more" /> : <>Load more ({count})</>;
}
