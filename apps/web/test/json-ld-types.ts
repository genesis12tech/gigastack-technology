import { isValidElement, type ReactNode } from "react";
import { JsonLd } from "@/components/seo/json-ld";

/** The @types of the <JsonLd> blocks a route returns (walks the element tree; components are not rendered). */
export function jsonLdTypes(node: ReactNode): string[] {
  if (Array.isArray(node)) return node.flatMap(jsonLdTypes);
  if (!isValidElement(node)) return [];
  const props = node.props as { data?: { "@type"?: string } | null; children?: ReactNode };
  if (node.type === JsonLd) return props.data?.["@type"] ? [props.data["@type"]] : [];
  return jsonLdTypes(props.children);
}
