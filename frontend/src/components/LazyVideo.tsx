"use client";

import { useEffect, useRef, useState } from "react";

/**
 * Muted looping video that only loads and plays while it is on screen.
 * `src` is a local mp4; `vimeo` (a Vimeo id) is the fallback when there is no file.
 * `sound` adds the round mute / unmute button (the home video block).
 */
export function LazyVideo({ src, vimeo, poster, className = "", sound = false }: { src?: string | null; vimeo?: string | null; poster?: string | null; className?: string; sound?: boolean }) {
  const box = useRef<HTMLDivElement>(null);
  const video = useRef<HTMLVideoElement>(null);
  const frame = useRef<HTMLIFrameElement>(null);
  const [near, setNear] = useState(false);
  const [muted, setMuted] = useState(true);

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

  function toggle() {
    const next = !muted;
    setMuted(next);
    if (video.current) {
      video.current.muted = next;
      if (!next) video.current.play().catch(() => {});
    } else if (frame.current?.contentWindow) {
      const post = (m: object) => frame.current?.contentWindow?.postMessage(JSON.stringify(m), "https://player.vimeo.com");
      post({ method: "setMuted", value: next });
      post({ method: "setVolume", value: next ? 0 : 1 });
    }
  }

  const vimeoQuery = sound ? "autoplay=1&loop=1&muted=1&controls=0&byline=0&title=0&portrait=0" : "background=1&autoplay=1&loop=1&muted=1&byline=0&title=0";

  return (
    <div ref={box} className={`lazyvideo ${className}`} style={poster ? { backgroundImage: `url(${poster})` } : undefined}>
      {near && src && <video ref={video} src={src} poster={poster ?? undefined} muted loop playsInline autoPlay preload="auto" aria-hidden />}
      {near && !src && vimeo && (
        <iframe
          ref={frame}
          src={`https://player.vimeo.com/video/${encodeURIComponent(vimeo)}?${vimeoQuery}`}
          allow="autoplay; fullscreen; picture-in-picture"
          title="Video"
          loading="lazy"
          aria-hidden
          tabIndex={-1}
        />
      )}
      {sound && near && (src || vimeo) && (
        <button type="button" className="lv-sound" onClick={toggle} aria-label={muted ? "Turn sound on" : "Turn sound off"} aria-pressed={!muted}>
          <svg width="64" height="64" viewBox="0 0 64 64" fill="none" aria-hidden>
            <path d="M27.26 26.73H22.5V38.16H27.26V26.73Z" stroke="currentColor" strokeMiterlimit="10" />
            <path d="M38.77 36.42C39.27 36.446 39.77 36.37 40.24 36.197C40.71 36.023 41.14 35.756 41.5 35.411C41.87 35.066 42.15 34.651 42.35 34.191C42.55 33.731 42.65 33.236 42.65 32.735C42.65 32.234 42.55 31.739 42.35 31.279C42.15 30.819 41.87 30.403 41.5 30.059C41.14 29.714 40.71 29.447 40.24 29.273C39.77 29.1 39.27 29.024 38.77 29.05" stroke="currentColor" strokeMiterlimit="10" />
            <path d="M27.26 26.73V38.17L36.13 42.64V21.85L27.26 26.73Z" stroke="currentColor" strokeMiterlimit="10" />
            {muted && <path d="M43 21L22 43" stroke="currentColor" strokeWidth="1.05" />}
            <rect x="0.5" y="0.5" width="63" height="63" rx="31.5" stroke="currentColor" />
          </svg>
        </button>
      )}
    </div>
  );
}
