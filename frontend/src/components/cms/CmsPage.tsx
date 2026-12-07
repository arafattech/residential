import type { CmsBlock } from "@/lib/cms";
import { Banner, Columns, FullImage, GridText, Intro, LogoRationale, Logos, RichText, Statement, TextFloat, TextImage, VisionMission } from "./blocks";
import { ContactHero, FindUs, FormSection } from "@/components/forms/blocks";
import { AnimatedHeading, Cards, Firsts, Story, Team, Testimonials, Tiles, Values } from "./interactive";

function Block({ block }: { block: CmsBlock }) {
  switch (block.type) {
    case "banner":
      return <Banner data={block.data} />;
    case "story":
      return <Story data={block.data} />;
    case "columns":
      return <Columns data={block.data} />;
    case "logo_rationale":
      return <LogoRationale data={block.data} />;
    case "vision_mission":
      return <VisionMission data={block.data} />;
    case "values":
      return <Values data={block.data} />;
    case "intro":
      return <Intro data={block.data} />;
    case "cards":
      return <Cards data={block.data} />;
    case "firsts":
      return <Firsts data={block.data} />;
    case "tiles":
      return <Tiles data={block.data} />;
    case "logos":
      return <Logos data={block.data} />;
    case "statement":
      return <Statement data={block.data} />;
    case "testimonials":
      return <Testimonials data={block.data} />;
    case "grid_text":
      return <GridText data={block.data} />;
    case "text_image":
      return <TextImage data={block.data} />;
    case "text_float":
      return <TextFloat data={block.data} />;
    case "richtext":
      return <RichText data={block.data} />;
    case "heading":
      return <AnimatedHeading data={block.data} />;
    case "team":
      return <Team data={block.data} />;
    case "full_image":
      return <FullImage data={block.data} />;
    case "contact_hero":
      return <ContactHero data={block.data} />;
    case "form":
      return <FormSection data={block.data} />;
    case "map":
      return <FindUs data={block.data} />;
    default:
      return null;
  }
}

export function CmsPage({ blocks }: { blocks: CmsBlock[] }) {
  return (
    <article className="cms">
      {blocks.map((b) => (
        <Block key={b.id} block={b} />
      ))}
    </article>
  );
}
