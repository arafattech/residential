"use client";

import { useEffect, useRef, useState } from "react";

/**
 * Muted looping video that only loads and plays while it is on screen.
 * `src` is a local mp4; `vimeo` (a Vimeo id) is the fallback when there is no file.
 */
export function LazyVideo({ src, vimeo, poster, className = "" }: { src?: string | null; vimeo?: string | null; poster?: string | null; className?: string }) {
  const box = useRef<HTMLDivElement>(null);
  const video = useRef<HTMLVideoElement>(null);
  const [near, setNear] = useState(false);

  useEffect(() => {
    const el = box.current;
    if (!el) return;
    const io = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) setNear(true);
        const v = video.current;
        if (v) {
          if (entry.isIntersecting) v.play().catch(() => {});
          else v.pause();
        }
      },
      { rootMargin: "200px" },
    );
    io.observe(el);
    return () => io.disconnect();
  }, []);

  return (
    <div ref={box} className={`lazyvideo ${className}`} style={poster ? { backgroundImage: `url(${poster})` } : undefined}>
      {near && src && <video ref={video} src={src} poster={poster ?? undefined} muted loop playsInline autoPlay preload="auto" aria-hidden />}
      {near && !src && vimeo && (
        <iframe
          src={`https://player.vimeo.com/video/${encodeURIComponent(vimeo)}?background=1&autoplay=1&loop=1&muted=1&byline=0&title=0`}
          allow="autoplay; fullscreen; picture-in-picture"
          title="Video"
          loading="lazy"
          aria-hidden
          tabIndex={-1}
        />
      )}
    </div>
  );
}
