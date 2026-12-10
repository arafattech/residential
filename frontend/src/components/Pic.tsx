import Image from "next/image";
import type { Img } from "@/lib/projects";

/**
 * Image that keeps its natural proportions (no layout shift). With `cover` it fills its parent box instead.
 * Alt text comes from the CMS; decorative images pass alt="".
 */
export function Pic({ img, alt, sizes = "100vw", cover = false, priority = false, className }: { img: Img; alt?: string; sizes?: string; cover?: boolean; priority?: boolean; className?: string }) {
  const text = alt ?? img.alt ?? "";
  if (cover || !img.width || !img.height) {
    return <Image src={img.url} alt={text} fill sizes={sizes} quality={85} priority={priority} className={className} style={{ objectFit: "cover" }} />;
  }
  return <Image src={img.url} alt={text} width={img.width} height={img.height} sizes={sizes} quality={85} priority={priority} className={className} style={{ width: "100%", height: "auto" }} />;
}
