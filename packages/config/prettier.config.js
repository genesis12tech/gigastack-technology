/** @type {import("prettier").Config} */
export default {
  semi: true,
  singleQuote: false,
  trailingComma: "all",
  printWidth: 100,
  plugins: ["prettier-plugin-tailwindcss"],
  // apps/web keeps its Tailwind entry here; tailwind v4 reads @theme from it.
  tailwindStylesheet: "./apps/web/app/globals.css",
  tailwindFunctions: ["cn", "cva", "clsx"],
};
