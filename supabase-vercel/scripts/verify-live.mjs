import { existsSync, readFileSync } from "node:fs";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";
import { createClient } from "@supabase/supabase-js";

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = resolve(__dirname, "../..");
const failures = [];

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

function fail(message) {
  failures.push(message);
  console.error(`fail: ${message}`);
}

function formatError(error) {
  if (!error) return "";
  const parts = [
    error.message,
    error.details,
    error.hint,
    error.code,
    error.status ? `status ${error.status}` : ""
  ].filter(Boolean);
  return parts.join(" | ") || String(error);
}

async function check(label, fn) {
  try {
    await fn();
    ok(label);
  } catch (error) {
    fail(`${label}: ${formatError(error)}`);
  }
}

async function parseFunctionError(error) {
  if (!error?.context) return "";
  try {
    const clone = error.context.clone ? error.context.clone() : error.context;
    const body = await clone.json();
    return body?.error || body?.message || JSON.stringify(body);
  } catch {
    try {
      const clone = error.context.clone ? error.context.clone() : error.context;
      return await clone.text();
    } catch {
      return "";
    }
  }
}

function printNextActions() {
  const combined = failures.join("\n").toLowerCase();
  const actions = [];

  if (/fetch failed|eacces|enotfound|econnrefused|network/i.test(combined)) {
    actions.push("Allow outbound network access and rerun `cmd /c npm run verify:live`.");
  }

  if (/could not find the table|could not find the function|pgrst20[25]/i.test(combined)) {
    actions.push("Run `supabase-vercel/supabase/schema.sql` in the Supabase SQL editor, then wait a moment for PostgREST schema cache refresh and rerun the live verifier.");
  }

  if (/requested function was not found|function not found|send-order-email/i.test(combined)) {
    actions.push("Deploy `supabase-vercel/supabase/functions/send-order-email` and set `SUPABASE_URL`, `SUPABASE_ANON_KEY`, `SUPABASE_SERVICE_ROLE_KEY`, `RESEND_API_KEY`, and `ORDER_EMAIL_FROM` as Edge Function secrets.");
  }

  if (/listing-images|bucket|storage/i.test(combined)) {
    actions.push("Confirm the `listing-images` storage bucket and storage policies were created by the schema script.");
  }

  if (/oauth|provider|google|github|external/i.test(combined)) {
    actions.push("Enable the configured OAuth providers in Supabase Auth, or update `SUPABASE_OAUTH_PROVIDERS` to match the enabled providers.");
  }

  if (/email signup|email confirmation|mailer_autoconfirm|disable_signup|email provider/i.test(combined)) {
    actions.push("Enable Supabase email signups and require email confirmation before marketplace actions.");
  }

  if (!actions.length) return;

  console.error("\nSuggested next actions:");
  for (const action of [...new Set(actions)]) console.error(`- ${action}`);
}

loadEnvFile(join(root, ".env.local"));
loadEnvFile(join(root, ".env"));

const supabaseUrl = process.env.SUPABASE_URL || process.env.NEXT_PUBLIC_SUPABASE_URL || "";
const supabaseKey = process.env.SUPABASE_ANON_KEY
  || process.env.NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY
  || process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY
  || "";

if (!supabaseUrl || !supabaseKey) {
  fail("Set NEXT_PUBLIC_SUPABASE_URL and NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY in .env.local before running live verification.");
}

let parsedUrl = null;
try {
  parsedUrl = supabaseUrl ? new URL(supabaseUrl) : null;
} catch {
  fail("Supabase URL is not a valid URL.");
}

const client = supabaseUrl && supabaseKey
  ? createClient(supabaseUrl, supabaseKey, {
    auth: {
      autoRefreshToken: false,
      detectSessionInUrl: false,
      persistSession: false
    }
  })
  : null;

if (client && parsedUrl) {
  console.log(`Live Supabase target: ${parsedUrl.origin}`);
  let authSettings = null;

  await check("Auth service is reachable", async () => {
    const response = await fetch(`${parsedUrl.origin}/auth/v1/settings`, {
      headers: {
        apikey: supabaseKey,
        Authorization: `Bearer ${supabaseKey}`
      }
    });
    if (!response.ok) throw new Error(`Auth settings returned HTTP ${response.status}`);
    authSettings = await response.json();
  });

  await check("Email signup is enabled and confirmation is required", async () => {
    if (!authSettings) throw new Error("Auth settings were not loaded.");
    if (authSettings.external?.email !== true) throw new Error("Email provider is disabled.");
    if (authSettings.disable_signup === true) throw new Error("Email signup is disabled.");
    if (authSettings.mailer_autoconfirm === true) throw new Error("Email confirmation is not required; mailer_autoconfirm is enabled.");
  });

  await check("Configured OAuth providers are enabled", async () => {
    if (!authSettings) throw new Error("Auth settings were not loaded.");
    const providers = (process.env.SUPABASE_OAUTH_PROVIDERS || "google")
      .split(",")
      .map((provider) => provider.trim().toLowerCase())
      .filter(Boolean);
    if (!providers.length) throw new Error("No OAuth providers configured in SUPABASE_OAUTH_PROVIDERS.");

    const disabled = providers.filter((provider) => authSettings.external?.[provider] !== true);
    if (disabled.length) throw new Error(`OAuth provider(s) disabled in Supabase Auth: ${disabled.join(", ")}`);
  });

  await check("sa_universities table is deployed and seeded", async () => {
    const { data, error, count } = await client
      .from("sa_universities")
      .select("name", { count: "exact" })
      .order("name")
      .limit(1);
    if (error) throw error;
    if ((count ?? data?.length ?? 0) < 26) throw new Error(`Expected at least 26 universities, found ${count ?? data?.length ?? 0}`);
  });

  await check("student email domain RPC works", async () => {
    const { data, error } = await client.rpc("student_email_matches_institution", {
      p_email: "student@uj.ac.za",
      p_institution: "University of Johannesburg"
    });
    if (error) throw error;
    if (data !== true) throw new Error("Expected UJ email/domain sample to return true.");
  });

  await check("public marketplace tables are readable", async () => {
    const tables = ["public_profiles", "listings", "listing_comments", "listing_upvotes"];
    for (const table of tables) {
      const { error } = await client.from(table).select("*").limit(1);
      if (error) throw new Error(`${table}: ${formatError(error)}`);
    }
  });

  await check("anonymous profiles query returns no private rows", async () => {
    const { data, error } = await client.from("profiles").select("student_email,phone").limit(1);
    if (!error) {
      if ((data || []).length) throw new Error("Anonymous client can read profile email/phone rows.");
      return;
    }
    const message = formatError(error);
    if (!/permission|policy|rls|jwt|auth|violates/i.test(message)) throw error;
  });

  await check("anonymous checkout RPC is blocked", async () => {
    const { error } = await client.rpc("checkout_cart", {
      p_delivery_method: "Campus meetup",
      p_delivery_notes: "",
      p_buyer_phone: "",
      p_payment_method: "COD"
    });
    if (!error) throw new Error("Anonymous checkout_cart call succeeded; it should require authentication.");
    const message = formatError(error);
    if (!/permission|auth|jwt|role/i.test(message)) throw error;
  });

  await check("listing-images storage bucket is reachable", async () => {
    const { error } = await client.storage.from("listing-images").list("", { limit: 1 });
    if (error) throw error;
  });

  await check("send-order-email Edge Function is deployed and requires authentication", async () => {
    const { data, error } = await client.functions.invoke("send-order-email", {
      body: { order_id: "00000000-0000-0000-0000-000000000000" }
    });

    if (error) {
      const bodyError = await parseFunctionError(error);
      const message = `${formatError(error)} ${bodyError}`;
      if (/authentication required|invalid jwt|missing authorization/i.test(message)) return;
      throw new Error(message || "Unexpected function error");
    }

    if (data?.ok === false && /authentication required|invalid jwt|missing authorization/i.test(String(data.error || ""))) return;
    if (data?.ok === true) throw new Error("Function sent email for an unauthenticated request.");
    throw new Error(`Unexpected function response: ${JSON.stringify(data)}`);
  });
}

if (failures.length) {
  console.error("\nLive verification failed:");
  for (const failure of failures) console.error(`- ${failure}`);
  printNextActions();
  process.exit(1);
}

console.log("\nLive verification passed.");
