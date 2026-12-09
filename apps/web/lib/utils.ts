import { clsx, type ClassValue } from "clsx";
import { extendTailwindMerge } from "tailwind-merge";

/**
 * tailwind-merge with the theme names from app/styles/theme.css. Without them it reads text-small as a
 * colour and drops it next to text-primary, or merges shadow-focus with a shadow colour.
 */
const twMerge = extendTailwindMerge({
  extend: {
    theme: {
      text: [
        "display", "display-mobile", "h1", "h1-mobile", "h2", "h2-mobile", "h3", "h3-mobile",
        "h4", "h4-mobile", "body-lg", "body", "small", "caption", "stat",
      ],
      font: ["display", "body"],
      leading: ["body", "small", "tight"],
      tracking: ["eyebrow"],
      radius: ["pill"],
      shadow: ["card", "raised", "frame", "focus"],
      container: ["content", "section-head", "reading"],
    },
  },
});

export function cn(...inputs: ClassValue[]): string {
  return twMerge(clsx(inputs));
}
