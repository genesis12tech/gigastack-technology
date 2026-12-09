import { createElement, type SVGProps } from "react";
import { ICON_STROKE } from "@/components/ui";
import { ICON_NODES } from "./icon-nodes";

/**
 * A section icon by its CMS key (ServiceIconItem.icon and friends), drawn as reference/website draws it.
 * An unknown key or null draws nothing (the contract: "null shows no icon").
 */
export function SectionIcon({ name, ...props }: { name: string | null | undefined } & Omit<SVGProps<SVGSVGElement>, "name">) {
  const nodes = name ? ICON_NODES[name] : undefined;
  if (!nodes) return null;
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={ICON_STROKE}
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
      {...props}
    >
      {nodes.map(([tag, attrs], i) => createElement(tag, { key: i, ...attrs }))}
    </svg>
  );
}
