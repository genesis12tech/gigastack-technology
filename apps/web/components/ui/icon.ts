/**
 * Reference icon sizes (.icon-sm, .icon, .icon-lg, .icon-xl) and stroke. The reference icons are lucide
 * paths drawn at stroke-width 1.75; lucide-react adds aria-hidden when no label is given.
 */
export const ICON_STROKE = 1.75;

export const iconSize = {
  sm: "size-(--icon-sm) flex-none",
  md: "size-(--icon-md) flex-none",
  lg: "size-(--icon-lg) flex-none",
  xl: "size-(--icon-xl) flex-none",
} as const;
