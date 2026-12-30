/* Copies texts and styles 1:1 from the demo into the plugin. Run from the repo root:
     node wordpress/tools/port-demo.mjs
   Writes languages/ui-de.php, ui-en.php, defaults.php, icons.php and assets/clarity.css. */
import { readFileSync, writeFileSync } from "node:fs";
import ts from "typescript";

const OUT = "wordpress/clarity-mirror/";
const load = async (file) => {
  const js = ts.transpileModule(readFileSync(file, "utf8"), { compilerOptions: { module: "ESNext", target: "ES2022" } }).outputText;
  return import("data:text/javascript;base64," + Buffer.from(js).toString("base64"));
};
const { UI } = await load("lib/clarity-ui.ts");
const { DEFAULTS } = await load("lib/clarity-demo.ts");

/* Texts that only make sense in the demo, or name what is not part of this build */
const SKIP = ["demoNote", "version", "viewClient", "viewAlina", "loginDemo", "loginDemo2", "unlock", "twoDemo", "simEnd"];
const php = (v) =>
  Array.isArray(v) ? `[${v.map(php).join(", ")}]`
  : v && typeof v === "object" ? `[${Object.entries(v).map(([k, x]) => `${php(k)} => ${php(x)}`).join(", ")}]`
  : typeof v === "number" ? String(v)
  : `'${String(v).replace(/\\/g, "\\\\").replace(/'/g, "\\'")}'`;
const convert = (v) => {
  if (typeof v !== "function") return v;
  const other = v("{1}", "{2}");
  const one = v(1, "{2}");
  return one === other.replace("{1}", "1") ? other : { one, other };
};
const head = "<?php\n/* Generated from the demo by wordpress/tools/port-demo.mjs. Do not edit by hand. */\ndefined( 'ABSPATH' ) || exit;\n\nreturn ";
for (const lang of ["de", "en"]) {
  const rows = Object.entries(UI[lang]).filter(([k]) => !SKIP.includes(k)).map(([k, v]) => `\t${php(k)} => ${php(convert(v))},`);
  writeFileSync(`${OUT}languages/ui-${lang}.php`, `${head}[\n${rows.join("\n")}\n];\n`);
}
writeFileSync(`${OUT}languages/defaults.php`, `${head}${php({ welcome: DEFAULTS.welcome, guidelines: DEFAULTS.guidelines, deleteAfterDays: DEFAULTS.deleteAfterDays })};\n`);

/* Icons */
const tsx = readFileSync("components/clarity/ClarityMirror.tsx", "utf8");
const src = tsx.slice(tsx.indexOf("const ICONS = {") + 15, tsx.indexOf("type IconName"));
const icons = {};
let key = null;
for (const line of src.split("\n")) {
  const m = line.match(/^  (\w+): (.*)$/);
  if (m) { key = m[1]; icons[key] = ""; }
  if (key) icons[key] += (line.match(/<(?:path|circle|rect)[^>]*\/>/g) ?? []).join("");
}
writeFileSync(`${OUT}languages/icons.php`, `${head}${php(icons)};\n`);

/* Styles: base values from globals.css, Tailwind's reset, then clarity.css. The plugin uses links
   where the demo used buttons, so "x button" selectors also match "x a". */
const globals = readFileSync("app/globals.css", "utf8");
const colours = globals.match(/--color-[\w-]+: #[0-9a-f]+;/g).join("\n  ");
const face = (f, file, w, s = "normal") =>
  `@font-face { font-family: "${f}"; src: url("fonts/${file}") format("${file.endsWith("woff2") ? "woff2" : "truetype"}"); font-weight: ${w}; font-style: ${s}; font-display: swap; }`;
const reset = readFileSync("node_modules/tailwindcss/preflight.css", "utf8")
  .replace(/\/\*[\s\S]*?\*\//g, "")
  .replace(/--theme\(\s*--default-font-family,[\s\S]*?\);/g, "var(--font-sans);")
  .replace(/--theme\(\s*--default-mono-font-family,[\s\S]*?\);/g, "monospace;")
  .replace(/--theme\([^,()]+,\s*([^()]+)\)/g, "$1")
  .replace(/\n\s*\n/g, "\n");
if (reset.includes("--theme(")) throw new Error("unresolved --theme() in preflight");
const base = `/* Generated from the demo by wordpress/tools/port-demo.mjs. Own additions belong in app.css. */
${face("Manrope", "Manrope.ttf", "200 800")}
${face("Bodoni Moda", "BodoniModa.ttf", "400 900")}
${face("Bodoni Moda", "BodoniModa-Italic.ttf", "400 900", "italic")}
${face("Caviar Dreams", "CaviarDreams-Regular.woff2", "400")}
${face("Caviar Dreams", "CaviarDreams-Bold.woff2", "700")}
${face("Pinyon Script", "PinyonScript.ttf", "400")}
@layer base {
${reset}
}
:root {
  ${colours}
  --font-sans: "Manrope", system-ui, sans-serif;
  --font-display: "Bodoni Moda", Georgia, serif;
  --font-caviar: "Caviar Dreams", sans-serif;
  --font-pinyon: "Pinyon Script", cursive;
  --ease-out: cubic-bezier(0.22, 0.61, 0.36, 1);
  --ease-soft: cubic-bezier(0.2, 0.6, 0.2, 1);
  color-scheme: light;
}
html { scroll-behavior: smooth; }
body { background: var(--color-cream); color: var(--color-brown); font-family: var(--font-sans); font-weight: 400; -webkit-font-smoothing: antialiased; text-rendering: optimizeLegibility; }
::selection { background: var(--color-gold); color: var(--color-brown); }
`;
const css = readFileSync("app/clarity-mirror/clarity.css", "utf8").replace(/(\.cmx-[\w-]+(?:\.[\w-]+)? )button(?=[\s:[{,>])/g, "$1:is(button, a)");
writeFileSync(`${OUT}assets/clarity.css`, base + css);
console.log("ok", Object.keys(icons).length, "icons");
