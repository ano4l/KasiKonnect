import { copyFileSync, existsSync, mkdirSync, readdirSync, readFileSync, rmSync, statSync, writeFileSync } from "node:fs";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = resolve(__dirname, "../..");
const appRoot = resolve(__dirname, "..");
const src = join(appRoot, "src");
const dist = join(appRoot, "dist");

function loadEnvFile(file) {
  if (!existsSync(file)) return;
  for (const line of readFileSync(file, "utf8").split(/\r?\n/)) {
    const trimmed = line.trim();
    if (!trimmed || trimmed.startsWith("#")) continue;
    const index = trimmed.indexOf("=");
    if (index === -1) continue;

    const key = trimmed.slice(0, index).trim();
    let value = trimmed.slice(index + 1).trim();
    if (!key || process.env[key] !== undefined) continue;
    if ((value.startsWith('"') && value.endsWith('"')) || (value.startsWith("'") && value.endsWith("'"))) {
      value = value.slice(1, -1);
    }
    process.env[key] = value;
  }
}

loadEnvFile(join(root, ".env.local"));
loadEnvFile(join(root, ".env"));

rmSync(dist, { recursive: true, force: true });
mkdirSync(dist, { recursive: true });

function copyDir(from, to) {
  mkdirSync(to, { recursive: true });
  for (const item of readdirSync(from)) {
    const source = join(from, item);
    const target = join(to, item);
    if (statSync(source).isDirectory()) {
      copyDir(source, target);
    } else {
      copyFileSync(source, target);
    }
  }
}

copyDir(src, dist);

const assetTarget = join(dist, "assets");
mkdirSync(assetTarget, { recursive: true });
const heroSource = join(root, "assets", "img", "kasikonnect-market-hero.png");
if (existsSync(heroSource)) {
  copyFileSync(heroSource, join(assetTarget, "kasikonnect-market-hero.png"));
}

const supabaseUrl = process.env.SUPABASE_URL || process.env.NEXT_PUBLIC_SUPABASE_URL || "";
const supabaseAnonKey = process.env.SUPABASE_ANON_KEY
  || process.env.NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY
  || process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY
  || "";

function withHttps(url) {
  if (!url) return "";
  return /^https?:\/\//i.test(url) ? url : `https://${url}`;
}

function isLocalAppBaseUrl(url) {
  if (!url) return false;
  try {
    const parsed = new URL(withHttps(url));
    return ["localhost", "127.0.0.1", "::1"].includes(parsed.hostname);
  } catch {
    return false;
  }
}

function resolveAppBaseUrl() {
  const configured = process.env.APP_BASE_URL || "";
  const vercelUrl = withHttps(process.env.VERCEL_PROJECT_PRODUCTION_URL || process.env.VERCEL_URL || "");

  if (process.env.VERCEL && isLocalAppBaseUrl(configured)) {
    return vercelUrl;
  }

  return configured || vercelUrl;
}

const config = {
  supabaseUrl,
  supabaseAnonKey,
  appBaseUrl: resolveAppBaseUrl(),
  oauthProviders: (process.env.SUPABASE_OAUTH_PROVIDERS || "google")
    .split(",")
    .map((provider) => provider.trim())
    .filter(Boolean),
  snapscanMerchantId: process.env.SNAPSCAN_MERCHANT_ID || "",
  snapscanPaymentUrl: process.env.SNAPSCAN_PAYMENT_URL || "",
  eft: {
    bankName: process.env.EFT_BANK_NAME || "",
    accountNumber: process.env.EFT_ACCOUNT_NUMBER || "",
    accountHolder: process.env.EFT_ACCOUNT_HOLDER || "KasiKonnect",
    referencePrefix: process.env.EFT_REFERENCE_PREFIX || "KK"
  }
};

writeFileSync(
  join(dist, "config.js"),
  `window.KASIKONNECT_CONFIG = ${JSON.stringify(config, null, 2)};\n`
);

const indexPath = join(dist, "index.html");
const index = readFileSync(indexPath, "utf8");
writeFileSync(indexPath, index.replace("</head>", '  <script src="/config.js"></script>\n</head>'));

console.log(`Built ${dist}`);
