import { existsSync, readFileSync } from "node:fs";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = resolve(__dirname, "../..");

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

function readJson(file) {
  if (!existsSync(file)) return null;
  try {
    return JSON.parse(readFileSync(file, "utf8"));
  } catch {
    return null;
  }
}

function configuredProviders() {
  return (process.env.SUPABASE_OAUTH_PROVIDERS || "google")
    .split(",")
    .map((provider) => provider.trim().toLowerCase())
    .filter(Boolean);
}

loadEnvFile(join(root, ".env.local"));
loadEnvFile(join(root, ".env"));

const supabaseUrl = process.env.SUPABASE_URL || process.env.NEXT_PUBLIC_SUPABASE_URL || "";
const project = readJson(join(root, ".vercel", "project.json"));
const appUrl = process.argv[2]
  || process.env.APP_BASE_URL
  || (project?.projectName ? `https://${project.projectName}.vercel.app` : "https://your-vercel-app.vercel.app");

let parsedSupabase = null;
try {
  parsedSupabase = supabaseUrl ? new URL(supabaseUrl) : null;
} catch {
  parsedSupabase = null;
}

const callbackUrl = parsedSupabase ? `${parsedSupabase.origin}/auth/v1/callback` : "https://<project-ref>.supabase.co/auth/v1/callback";
const dashboardProject = parsedSupabase?.hostname?.split(".")[0] || "<project-ref>";

console.log("KasiKonnect Supabase Dashboard Setup");
console.log("");
console.log(`Supabase project ref: ${dashboardProject}`);
console.log(`Vercel app URL: ${appUrl}`);
console.log(`OAuth callback URL: ${callbackUrl}`);
console.log("");
console.log("Auth URL Configuration");
console.log(`- Site URL: ${appUrl}`);
console.log("- Redirect URLs:");
console.log(`  - ${appUrl}`);
console.log(`  - ${appUrl}/`);
console.log("  - http://127.0.0.1:4173");
console.log("  - http://127.0.0.1:4173/");
console.log("");
console.log("OAuth Providers");
for (const provider of configuredProviders()) {
  console.log(`- Enable ${provider}`);
  console.log(`  - Use callback URL: ${callbackUrl}`);
}
console.log("");
console.log("Email Auth");
console.log("- Enable email signups.");
console.log("- Require email confirmation.");
console.log("- Configure Resend SMTP and paste the templates from supabase-vercel/emails/AUTH-EMAIL-SETUP.md.");
console.log("");
console.log("Database");
console.log("- Paste and run supabase-vercel/supabase/schema.sql in the Supabase SQL editor.");
console.log("");
console.log("Edge Function Secrets");
for (const name of ["SUPABASE_URL", "SUPABASE_ANON_KEY", "SUPABASE_SERVICE_ROLE_KEY", "RESEND_API_KEY", "ORDER_EMAIL_FROM"]) {
  console.log(`- ${name}`);
}
console.log("");
console.log("Verification");
console.log(`- cmd /c npm run verify:go-live -- ${appUrl}`);
