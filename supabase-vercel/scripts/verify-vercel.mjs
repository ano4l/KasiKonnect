import { existsSync, readFileSync } from "node:fs";
import { createRequire } from "node:module";
import { readdirSync } from "node:fs";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = resolve(__dirname, "../..");
const strictBrowser = process.argv.includes("--strict-browser");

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

const target = process.argv.find((arg) => !arg.startsWith("--") && arg !== process.argv[0] && arg !== process.argv[1])
  || process.env.VERCEL_DEPLOYMENT_URL
  || process.env.APP_BASE_URL
  || "";
if (!target) {
  console.error("Set VERCEL_DEPLOYMENT_URL, APP_BASE_URL, or pass a deployed app URL as the first argument.");
  process.exit(1);
}

const baseUrl = new URL(/^https?:\/\//i.test(target) ? target : `https://${target}`);
const failures = [];
const warnings = [];

function ok(message) {
  console.log(`ok: ${message}`);
}

function warn(message) {
  warnings.push(message);
  console.warn(`warn: ${message}`);
}

function assert(condition, message) {
  if (condition) ok(message);
  else failures.push(message);
}

function firstExisting(paths) {
  return paths.find((path) => path && existsSync(path));
}

function findPlaywright() {
  const userHome = process.env.USERPROFILE || process.env.HOME || "";
  const roots = [
    join(root, "node_modules"),
    process.env.NODE_PATH,
    userHome ? join(userHome, ".cache", "codex-runtimes", "codex-primary-runtime", "dependencies", "node", "node_modules") : "",
    userHome ? join(userHome, ".cache", "codex-runtimes", "codex-primary-runtime", "dependencies", "node", "node_modules", ".pnpm", "node_modules") : ""
  ]
    .filter(Boolean)
    .flatMap((item) => String(item).split(process.platform === "win32" ? ";" : ":"))
    .filter(Boolean);

  for (const moduleRoot of [...roots]) {
    const pnpmRoot = join(moduleRoot, ".pnpm");
    if (!existsSync(pnpmRoot)) continue;
    for (const name of readdirSync(pnpmRoot)) {
      if (name.startsWith("playwright@")) roots.push(join(pnpmRoot, name, "node_modules"));
    }
  }

  for (const moduleRoot of roots) {
    const packagePath = join(moduleRoot, "playwright", "package.json");
    if (!existsSync(packagePath)) continue;
    try {
      return createRequire(join(moduleRoot, "package.json"))("playwright");
    } catch {
      continue;
    }
  }

  return null;
}

function findChromiumExecutable() {
  if (process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH && existsSync(process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH)) {
    return process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH;
  }

  if (process.platform !== "win32") return "";

  const cacheRoot = join(process.env.LOCALAPPDATA || "", "ms-playwright");
  if (!existsSync(cacheRoot)) return "";

  const headless = readdirSync(cacheRoot)
    .filter((name) => name.startsWith("chromium_headless_shell-"))
    .sort()
    .reverse()
    .map((name) => join(cacheRoot, name, "chrome-headless-shell-win64", "chrome-headless-shell.exe"));

  const chromium = readdirSync(cacheRoot)
    .filter((name) => name.startsWith("chromium-"))
    .sort()
    .reverse()
    .flatMap((name) => [
      join(cacheRoot, name, "chrome-win64", "chrome.exe"),
      join(cacheRoot, name, "chrome-win", "chrome.exe")
    ]);

  return firstExisting([...headless, ...chromium]) || "";
}

async function fetchText(pathname) {
  const url = new URL(pathname, baseUrl);
  const response = await fetch(url, { redirect: "follow" });
  if (!response.ok) {
    throw new Error(`${url.href} returned ${response.status} ${response.statusText}`);
  }
  return response.text();
}

async function fetchOk(pathname) {
  const url = new URL(pathname, baseUrl);
  const response = await fetch(url, { redirect: "follow" });
  assert(response.ok, `hosted asset is served: ${pathname}`);
  return response;
}

async function runHostedBrowserSmoke() {
  const playwright = findPlaywright();
  if (!playwright) {
    const message = "Playwright package not found; hosted browser smoke skipped.";
    if (strictBrowser) failures.push(message);
    else warn(message);
    return;
  }

  const executablePath = findChromiumExecutable();
  const launchOptions = { headless: true };
  if (executablePath) launchOptions.executablePath = executablePath;

  const browser = await playwright.chromium.launch(launchOptions);
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const pageProblems = [];
  const backendResponses = [];

  page.on("pageerror", (error) => pageProblems.push(`pageerror: ${error.message}`));
  page.on("console", (message) => {
    if (message.type() === "error" && !message.text().includes("Failed to load resource")) {
      pageProblems.push(`console error: ${message.text()}`);
    }
  });
  page.on("response", (response) => {
    const status = response.status();
    const url = response.url();
    if (status >= 400 && /supabase\.co\/(rest|functions|storage)\//i.test(url)) {
      backendResponses.push(`backend response ${status}: ${url}`);
    }
  });

  async function expectBody(path, text, label) {
    const url = new URL(path, baseUrl);
    await page.goto(url.href, { waitUntil: "domcontentloaded" });
    await page.waitForFunction((needle) => document.body.innerText.includes(needle), text, { timeout: 10000 });
    ok(label);
  }

  try {
    await expectBody("/", "Create your account", "hosted marketing landing renders register CTA");
    await expectBody("/#marketplace", "Create account to enter marketplace", "hosted marketplace is auth gated");
    await expectBody("/#auth", "Create account", "hosted register form renders");
    await expectBody("/#auth", "Continue with magic email", "hosted magic email form renders");
    const authBodyText = await page.locator("body").innerText();
    await expectBody(
      "/?previewAuth=complete#marketplace",
      "Create account to enter marketplace",
      "hosted preview auth remains disabled outside localhost"
    );

    const bodyText = `${authBodyText}\n${await page.locator("body").innerText()}`;
    const hasDatabaseFallback = bodyText.includes("Supabase database setup pending");
    assert(
      bodyText.includes("OAuth providers are not enabled in Supabase Auth yet.")
        || bodyText.includes("Google")
        || bodyText.includes("Github")
        || bodyText.includes("Checking OAuth provider availability"),
      "hosted OAuth availability state renders"
    );

    const backendErrorPatterns = [
      "Could not find the table",
      "Could not find the function",
      "PGRST202",
      "PGRST205",
      "Requested function was not found"
    ];
    for (const pattern of backendErrorPatterns) {
      assert(!bodyText.includes(pattern), `hosted app has no visible backend error: ${pattern}`);
    }

    if (backendResponses.length && hasDatabaseFallback) {
      ok("hosted database fallback handles backend setup errors");
    } else if (backendResponses.length) {
      failures.push(...new Set(backendResponses));
    } else {
      ok("hosted app completed without backend HTTP errors");
    }
  } finally {
    await browser.close().catch(() => null);
  }

  if (pageProblems.length) failures.push(...new Set(pageProblems));
  else ok("hosted browser smoke completed without page errors");
}

async function check() {
  console.log(`Hosted Vercel target: ${baseUrl.href}`);

  const [index, routedIndex, config, app, styles] = await Promise.all([
    fetchText("/"),
    fetchText("/marketplace"),
    fetchText("/config.js"),
    fetchText("/app.js"),
    fetchText("/styles.css")
  ]);

  assert(index.includes('id="app"'), "root app shell is served");
  assert(index.includes("/config.js"), "root includes runtime config");
  assert(routedIndex.includes('id="app"'), "Vercel rewrite serves SPA routes");
  assert(config.includes("window.KASIKONNECT_CONFIG"), "runtime config is served");
  assert(app.includes("Featured Listings"), "overview bundle is deployed");
  assert(app.includes("Popular Vendors"), "vendor panel bundle is deployed");
  assert(app.includes("Create account to enter marketplace"), "auth gate bundle is deployed");
  assert(app.includes("Seller dashboard"), "dashboard bundle is deployed");
  assert(app.includes("Buyer chats"), "messaging bundle is deployed");
  assert(app.includes("checkout_cart"), "checkout RPC client code is deployed");
  assert(app.includes("send-order-email"), "order email function invocation is deployed");
  assert(styles.includes(".hero-panel"), "overview styling is deployed");
  assert(styles.includes(".full-bleed-landing"), "smooth full-bleed redesign styling is deployed");

  const supabaseUrl = process.env.NEXT_PUBLIC_SUPABASE_URL || process.env.SUPABASE_URL || "";
  if (supabaseUrl) {
    assert(config.includes(supabaseUrl), "runtime config points at the expected Supabase URL");
  }

  await runHostedBrowserSmoke();

  if (warnings.length) {
    console.warn(`\n${warnings.length} warning${warnings.length === 1 ? "" : "s"} emitted.`);
  }

  if (failures.length) {
    console.error("\nHosted Vercel verification failed:");
    for (const failure of failures) console.error(`- ${failure}`);
    process.exit(1);
  }

  console.log("\nHosted Vercel verification passed.");
}

check().catch((error) => {
  console.error(error.stack || error.message);
  process.exit(1);
});
