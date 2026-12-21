"use client";

import { useEffect, useState } from "react";
import { track } from "@/lib/track";
import { ArrowUpIcon, PhoneChatIcon } from "./Icons";
import { scrollToTop } from "./SmoothScroll";

/** WhatsApp chat button (bottom right on every page) and a scroll-to-top button that appears after scrolling. */
export function FloatingButtons({ whatsapp }: { whatsapp: string }) {
  const [showTop, setShowTop] = useState(false);

  useEffect(() => {
    const onScroll = () => setShowTop(window.scrollY > 400);
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  const digits = whatsapp.replace(/\D/g, "");

  return (
    <>
      {digits && (
        <a className="fab fab-whatsapp" data-raised={showTop} href={`https://wa.me/${digits}`} target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp" onClick={() => track("whatsapp_click", { page: window.location.pathname })}>
          <PhoneChatIcon />
        </a>
      )}
      <button type="button" className="fab fab-top" data-show={showTop} onClick={scrollToTop} aria-label="Scroll to top" tabIndex={showTop ? 0 : -1}>
        <ArrowUpIcon />
      </button>
    </>
  );
}
