import fs from "node:fs";
import path from "node:path";

const frontend = "frontend";
const pkgPath = path.join(frontend, "package.json");
const pkg = JSON.parse(fs.readFileSync(pkgPath, "utf8"));

const isCreateReactApp = Boolean(
  pkg.dependencies?.["react-scripts"] || pkg.devDependencies?.["@craco/craco"]
);

if (!isCreateReactApp) {
  console.log("Create React App migration already applied.");
  process.exit(0);
}

const remove = (object, keys) => keys.forEach((key) => delete object[key]);
remove(pkg.dependencies, ["react-scripts", "cra-template"]);
remove(pkg.devDependencies, [
  "@craco/craco",
  "@babel/plugin-proposal-private-property-in-object",
  "@eslint/js",
  "eslint",
  "eslint-plugin-import",
  "eslint-plugin-jsx-a11y",
  "eslint-plugin-react",
  "globals",
]);
delete pkg.browserslist;
delete pkg.packageManager;

pkg.scripts = {
  start: "vite --host 0.0.0.0",
  dev: "vite --host 0.0.0.0",
  build: "vite build",
  test: "vitest run",
  "test:watch": "vitest",
};
pkg.engines = { ...(pkg.engines || {}), node: ">=22.12.0" };
pkg.devDependencies = {
  ...(pkg.devDependencies || {}),
  "@vitejs/plugin-react": "6.4.0",
  vite: "8.4.6",
  vitest: "5.1.2",
  jsdom: "31.3.0",
};
fs.writeFileSync(pkgPath, JSON.stringify(pkg, null, 2) + "\n");

const publicIndex = path.join(frontend, "public", "index.html");
const rootIndex = path.join(frontend, "index.html");
if (!fs.existsSync(rootIndex)) {
  if (!fs.existsSync(publicIndex)) {
    throw new Error("Cannot migrate: public/index.html is missing.");
  }
  let html = fs.readFileSync(publicIndex, "utf8");
  if (!html.includes('id="root"')) {
    throw new Error("Cannot migrate: React root element is missing.");
  }
  if (!html.includes("/src/index.jsx")) {
    html = html.replace(
      "</body>",
      '    <script type="module" src="/src/index.jsx"></script>\n</body>'
    );
  }
  fs.writeFileSync(rootIndex, html);
}
if (fs.existsSync(publicIndex)) fs.rmSync(publicIndex);
const publicDirectory = path.join(frontend, "public");
if (fs.existsSync(publicDirectory) && fs.readdirSync(publicDirectory).length === 0) {
  fs.rmdirSync(publicDirectory);
}

fs.rmSync(path.join(frontend, "craco.config.js"), { force: true });
fs.rmSync(path.join(frontend, "plugins"), { recursive: true, force: true });

fs.writeFileSync(
  path.join(frontend, ".env.example"),
  [
    "# Vite public build-time settings.",
    "# Set these values in the hosting provider; never commit real .env files.",
    "VITE_API_URL=https://your-api-domain.example/api/v1",
    "VITE_GOOGLE_CLIENT_ID=your-google-oauth-client-id",
    "",
  ].join("\n")
);

const replaceInFile = (file, replacements) => {
  let content = fs.readFileSync(file, "utf8");
  for (const [search, replacement] of replacements) {
    content = content.split(search).join(replacement);
  }
  fs.writeFileSync(file, content);
};

replaceInFile(path.join(frontend, "src/api/apiClient.js"), [
  [
    "// This project is built with Create React App / CRACO, so Vite's import.meta.env is unavailable.",
    "// Vite exposes only explicitly prefixed VITE_* variables to browser code.",
  ],
  [
    "process.env.REACT_APP_API_URL || process.env.REACT_APP_BACKEND_URL",
    "import.meta.env.VITE_API_URL || import.meta.env.VITE_BACKEND_URL",
  ],
]);
replaceInFile(path.join(frontend, "src/config/env.js"), [
  ["process.env.REACT_APP_API_URL", "import.meta.env.VITE_API_URL"],
  ["process.env.REACT_APP_BACKEND_URL", "import.meta.env.VITE_BACKEND_URL"],
]);
replaceInFile(path.join(frontend, "tailwind.config.js"), [
  ['"./public/index.html"', '"./index.html"'],
]);

const viteConfig = [
  'import { fileURLToPath } from "node:url";',
  'import react from "@vitejs/plugin-react";',
  'import { defineConfig } from "vitest/config";',
  "",
  "export default defineConfig({",
  "  plugins: [react()],",
  "  resolve: {",
  "    alias: {",
  '      "@": fileURLToPath(new URL("./src", import.meta.url)),',
  "    },",
  "  },",
  "  server: {",
  '    host: "0.0.0.0",',
  "    port: 3000,",
  "  },",
  "  preview: {",
  '    host: "0.0.0.0",',
  "  },",
  "  build: {",
  '    outDir: "build",',
  "    emptyOutDir: true,",
  "  },",
  "  test: {",
  '    environment: "jsdom",',
  "    globals: true,",
  "    restoreMocks: true,",
  "  },",
  "});",
  "",
].join("\n");
fs.writeFileSync(path.join(frontend, "vite.config.mjs"), viteConfig);

const readmePath = path.join(frontend, "README.md");
const readme = fs.readFileSync(readmePath, "utf8");
const contractMarker = "## Pricing and checkout contract";
const contractStart = readme.indexOf(contractMarker);
if (contractStart < 0) {
  throw new Error("Cannot migrate README: pricing and checkout contract section is missing.");
}
const contract = readme.slice(contractStart);
const readmeHeader = [
  "# Kandura customer frontend",
  "",
  "This customer-facing application uses React, Vite, and Vitest.",
  "",
  "## API configuration",
  "",
  "The frontend expects the Laravel API root, including its version prefix:",
  "",
  "VITE_API_URL=https://your-api-domain.example/api/v1",
  "VITE_GOOGLE_CLIENT_ID=your-google-oauth-client-id",
  "",
  "Copy .env.example to .env for local development. Do not commit .env or any environment-specific file. Configure the same variables in the hosting provider's build environment. VITE_BACKEND_URL is supported as a fallback for older deployment values.",
  "",
  "The browser bundle reads only VITE_* variables through import.meta.env. These values are public and must never contain secrets.",
  "",
  "The production build is written to build/ to match the Cloudflare Wrangler assets directory.",
  "",
  "The cart is stored per authenticated customer (kandura_cart:<customer-id>). The former shared kandura_cart entry is discarded rather than migrated, so private designs from one account cannot appear in another account's cart on a shared browser.",
  "",
  "## Commands",
  "",
  "npm ci --legacy-peer-deps",
  "npm start",
  "npm test",
  "npm run build",
  "",
  "",
].join("\n");
fs.writeFileSync(readmePath, readmeHeader + contract);

console.log("Migrated the customer frontend to Vite/Vitest; application pages and API services were retained.");
