import { existsSync, readFileSync } from "node:fs";
import { spawnSync } from "node:child_process";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = resolve(__dirname, "../..");
const appRoot = resolve(__dirname, "..");
const failures = [];
const warnings = [];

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

function ok(message) {
  console.log(`ok: ${message}`);
}

function warn(message) {
  warnings.push(message);
  console.warn(`warn: ${message}`);
}

function fail(message) {
  failures.push(message);
  console.error(`fail: ${message}`);
}

function readJson(file) {
  if (!existsSync(file)) return null;
  try {
    return JSON.parse(readFileSync(file, "utf8"));
  } catch {
    return null;
  }
}

function npmBin(name) {
  const extension = process.platform === "win32" ? ".cmd" : "";
  return join(root, "node_modules", ".bin", `${name}${extension}`);
}

function run(label, command, args, options = {}) {
  console.log(`\n== ${label} ==`);
  const useShell = process.platform === "win32" && /\.cmd$/i.test(command);
  const result = spawnSync(command, args, {
    cwd: options.cwd || root,
    stdio: "inherit",
    shell: useShell,
    env: process.env
  });

  if (result.status === 0) {
    ok(label);
    return true;
  }

  fail(`${label} failed with exit code ${result.status ?? "unknown"}.`);
  return false;
}

function firstArgUrl() {
  return process.argv.find((arg) => !arg.startsWith("--") && arg !== process.argv[0] && arg !== process.argv[1]) || "";
}

function defaultVercelUrl() {
  const project = readJson(join(root, ".vercel", "project.json"));
  if (project?.projectName) return `https://${project.projectName}.vercel.app`;
  return "";
}

function checkVercelLink() {
  const project = readJson(join(root, ".vercel", "project.json"));
  if (!project?.projectName || !project?.projectId || !project?.orgId) {
    fail("Vercel project is not linked. Run `cmd /c vercel link --yes --project <lowercase-project-name>`.");
    return;
  }
  ok(`Vercel project linked: ${project.projectName}`);
}

function checkSupabaseCli() {
  const supabase = npmBin("supabase");
  if (!existsSync(supabase)) {
    fail("Local Supabase CLI is missing. Run `cmd /c npm install`.");
    return;
  }
  if (process.platform === "win32") {
    run("Supabase CLI is installed", "cmd.exe", ["/c", "npx", "supabase", "--version"]);
    return;
  }
  run("Supabase CLI is installed", supabase, ["--version"]);
}

function checkSecrets() {
  const required = [
    ["NEXT_PUBLIC_SUPABASE_URL", "browser Supabase URL"],
    ["NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY", "browser Supabase publishable key"]
  ];
  const deploymentSecrets = [
    ["SUPABASE_ACCESS_TOKEN", "Supabase CLI access token or interactive login"],
    ["SUPABASE_SERVICE_ROLE_KEY", "Supabase service role key for Edge Function"],
    ["RESEND_API_KEY", "Resend API key for order emails"],
    ["ORDER_EMAIL_FROM", "verified order email sender"]
  ];

  for (const [name, label] of required) {
    if (process.env[name]) ok(`${label} is configured`);
    else fail(`${label} is missing: ${name}`);
  }

  for (const [name, label] of deploymentSecrets) {
    if (process.env[name]) ok(`${label} is configured`);
    else warn(`${label} is not set in this shell: ${name}`);
  }
}

loadEnvFile(join(root, ".env.local"));
loadEnvFile(join(root, ".env"));

const hostedUrl = firstArgUrl() || process.env.VERCEL_DEPLOYMENT_URL || defaultVercelUrl();

console.log("KasiKonnect go-live audit");
console.log(`Repository: ${root}`);
console.log(`Hosted URL: ${hostedUrl || "not detected"}`);

checkSecrets();
checkVercelLink();
checkSupabaseCli();

run("Local strict app verification", process.execPath, [join(appRoot, "scripts", "verify.mjs"), "--strict-browser"]);

if (hostedUrl) {
  run("Hosted Vercel browser verification", process.execPath, [
    join(appRoot, "scripts", "verify-vercel.mjs"),
    hostedUrl,
    "--strict-browser"
  ]);
} else {
  fail("Hosted Vercel URL is not available. Pass it as the first argument or set VERCEL_DEPLOYMENT_URL.");
}

run("Live Supabase verification", process.execPath, [join(appRoot, "scripts", "verify-live.mjs")]);

if (warnings.length) {
  console.warn(`\n${warnings.length} warning${warnings.length === 1 ? "" : "s"} emitted:`);
  for (const warning of warnings) console.warn(`- ${warning}`);
}

if (failures.length) {
  console.error(`\nGo-live audit failed with ${failures.length} issue${failures.length === 1 ? "" : "s"}:`);
  for (const failure of failures) console.error(`- ${failure}`);
  process.exit(1);
}

console.log("\nGo-live audit passed.");
