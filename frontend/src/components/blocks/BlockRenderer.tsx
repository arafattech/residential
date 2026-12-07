import type { ComponentType } from "react";

/**
 * Pages built from CMS "blocks" (hero, text, gallery, stats ...) are rendered here.
 * Each block is { type: string, value: object }. A component is registered per type in later phases;
 * unknown types are skipped (and logged in development) so a new block never breaks a page.
 */
export type Block = { type: string; value: Record<string, unknown> };

// eslint-disable-next-line @typescript-eslint/no-explicit-any
const registry: Record<string, ComponentType<{ value: any }>> = {};

export function registerBlock(type: string, component: ComponentType<{ value: never }>) {
  registry[type] = component as ComponentType<{ value: unknown }>;
}

export function BlockRenderer({ blocks }: { blocks: Block[] }) {
  return (
    <>
      {blocks.map((block, i) => {
        const Component = registry[block.type];
        if (!Component) {
          if (process.env.NODE_ENV !== "production") console.warn(`No component registered for block "${block.type}"`);
          return null;
        }
        return <Component key={i} value={block.value} />;
      })}
    </>
  );
}
