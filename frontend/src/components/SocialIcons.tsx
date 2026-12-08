import type { Layout } from "@/lib/api";
import { SOCIAL_ICONS, type SocialKey } from "./Icons";

const LABEL: Record<SocialKey, string> = {
  facebook: "Facebook",
  instagram: "Instagram",
  youtube: "YouTube",
  linkedin: "LinkedIn",
  tiktok: "TikTok",
};

export function socialList(social: Layout["social"]) {
  return (Object.keys(SOCIAL_ICONS) as SocialKey[])
    .filter((k) => social[k])
    .map((k) => ({ key: k, url: social[k] }));
}

export function SocialIcons({
  items,
  className = "",
}: {
  items: { key: SocialKey; url: string }[];
  className?: string;
}) {
  if (!items.length) return null;
  return (
    <ul className={`social-icons ${className}`}>
      {items.map(({ key, url }) => {
        const Icon = SOCIAL_ICONS[key];
        return (
          <li key={key}>
            <a href={url} target="_blank" rel="noopener noreferrer" aria-label={LABEL[key]}>
              <Icon />
            </a>
          </li>
        );
      })}
    </ul>
  );
}
