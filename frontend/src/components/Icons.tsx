import type { SVGProps } from "react";

type P = SVGProps<SVGSVGElement>;

const base = { viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: 1.6, strokeLinecap: "round", strokeLinejoin: "round", "aria-hidden": true } as const;

export function FacebookIcon(p: P) {
  return (
    <svg {...base} {...p}>
      <path d="M14.5 8H16V5h-2.2c-2 0-3.3 1.3-3.3 3.4V11H8v3h2.5v6h3v-6h2.3l.5-3h-2.8V8.6c0-.4.2-.6.7-.6Z" />
    </svg>
  );
}
export function InstagramIcon(p: P) {
  return (
    <svg {...base} {...p}>
      <rect x="4" y="4" width="16" height="16" rx="4.5" />
      <circle cx="12" cy="12" r="3.6" />
      <circle cx="16.8" cy="7.2" r="0.6" fill="currentColor" />
    </svg>
  );
}
export function YoutubeIcon(p: P) {
  return (
    <svg {...base} {...p}>
      <rect x="3" y="6" width="18" height="12" rx="3.5" />
      <path d="m10.5 9.5 4 2.5-4 2.5Z" fill="currentColor" />
    </svg>
  );
}
export function LinkedinIcon(p: P) {
  return (
    <svg {...base} {...p}>
      <path d="M7 10v7M7 7v.01M11 17v-7M11 13c0-1.7 1-3 2.7-3S16.5 11 16.5 13v4" />
    </svg>
  );
}
export function TiktokIcon(p: P) {
  return (
    <svg {...base} {...p}>
      <path d="M14 5v9.2a3.2 3.2 0 1 1-3.2-3.2M14 5c.4 2 1.8 3.4 4 3.6" />
    </svg>
  );
}
export function PhoneChatIcon(p: P) {
  return (
    <svg {...base} {...p}>
      <path d="M12 3.5a8.5 8.5 0 0 0-7.3 12.8L3.5 20.5l4.3-1.1A8.5 8.5 0 1 0 12 3.5Z" />
      <path d="M9.2 8.6c-.3.4-.5 1-.2 1.8.5 1.3 1.6 2.6 3 3.4.9.5 1.5.5 2 .2.4-.2.6-.7.5-1l-1.4-.8-.7.6c-.7-.3-1.7-1.2-2-2l.6-.7-.8-1.4c-.3-.1-.7 0-1 .2Z" />
    </svg>
  );
}
export function ArrowUpIcon(p: P) {
  return (
    <svg {...base} {...p}>
      <path d="M12 19V5M6 11l6-6 6 6" />
    </svg>
  );
}
export function SearchIcon(p: P) {
  return (
    <svg {...base} {...p}>
      <circle cx="11" cy="11" r="6.5" />
      <path d="m16 16 4 4" />
    </svg>
  );
}
export function ChevronRight(p: P) {
  return (
    <svg {...base} {...p}>
      <path d="m9 6 6 6-6 6" />
    </svg>
  );
}
export function ChevronLeft(p: P) {
  return (
    <svg {...base} {...p}>
      <path d="m15 6-6 6 6 6" />
    </svg>
  );
}
export function CloseIcon(p: P) {
  return (
    <svg {...base} {...p}>
      <path d="M6 6l12 12M18 6 6 18" />
    </svg>
  );
}

export const SOCIAL_ICONS = {
  facebook: FacebookIcon,
  instagram: InstagramIcon,
  youtube: YoutubeIcon,
  linkedin: LinkedinIcon,
  tiktok: TiktokIcon,
} as const;

export type SocialKey = keyof typeof SOCIAL_ICONS;
