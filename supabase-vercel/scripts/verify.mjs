import { spawnSync } from "node:child_process";
import { createReadStream, existsSync, readdirSync, readFileSync, statSync } from "node:fs";
import { createServer } from "node:http";
import { createRequire } from "node:module";
import { dirname, extname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = resolve(__dirname, "../..");
const appRoot = resolve(__dirname, "..");
const srcRoot = join(appRoot, "src");
const distRoot = join(appRoot, "dist");
const strictBrowser = process.argv.includes("--strict-browser");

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

function read(path) {
  return readFileSync(path, "utf8");
}

function run(command, args, message) {
  const result = spawnSync(command, args, {
    cwd: root,
    stdio: "inherit",
    shell: false
  });
  assert(result.status === 0, message);
}

function includesAll(text, values, label) {
  for (const value of values) {
    assert(text.includes(value), `${label}: ${value}`);
  }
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

async function runBrowserSmoke() {
  const playwright = findPlaywright();
  if (!playwright) {
    const message = "Playwright package not found; browser smoke skipped.";
    if (strictBrowser) failures.push(message);
    else warn(message);
    return;
  }

  const executablePath = findChromiumExecutable();
  const launchOptions = { headless: true };
  if (executablePath) launchOptions.executablePath = executablePath;

  const contentTypes = {
    ".html": "text/html; charset=utf-8",
    ".js": "text/javascript; charset=utf-8",
    ".css": "text/css; charset=utf-8",
    ".png": "image/png"
  };

  const server = createServer((req, res) => {
    const pathname = decodeURIComponent((req.url || "/").split("?")[0]);
    let file = pathname === "/" ? join(distRoot, "index.html") : join(distRoot, pathname);
    if (!file.startsWith(distRoot) || !existsSync(file) || statSync(file).isDirectory()) {
      file = join(distRoot, "index.html");
    }
    res.writeHead(200, { "Content-Type": contentTypes[extname(file)] || "application/octet-stream" });
    createReadStream(file).pipe(res);
  });

  const listen = () => new Promise((resolve) => server.listen(0, "127.0.0.1", () => resolve(server.address().port)));
  const closeServer = () => new Promise((resolve) => server.close(resolve));

  const port = await listen();
  const base = `http://127.0.0.1:${port}`;
  const browser = await playwright.chromium.launch(launchOptions);
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const pageProblems = [];

  page.on("pageerror", (error) => pageProblems.push(`pageerror: ${error.message}`));
  page.on("console", (message) => {
    if (message.type() === "error") pageProblems.push(`console error: ${message.text()}`);
  });
  page.on("dialog", (dialog) => dialog.accept());

  async function expectBody(text, label) {
    await page.waitForFunction((needle) => document.body.innerText.includes(needle), text, { timeout: 5000 });
    ok(label);
  }

  try {
    const smokeImage = {
      name: "listing-smoke.png",
      mimeType: "image/png",
      buffer: Buffer.from(
        "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAAEklEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==",
        "base64"
      )
    };

    await page.goto(base, { waitUntil: "domcontentloaded" });
    await expectBody("Create your account", "public landing shows register CTA");
    await page.goto(`${base}/#marketplace`, { waitUntil: "domcontentloaded" });
    await expectBody("Create account to enter marketplace", "anonymous marketplace route is auth gated");

    await page.goto(`${base}/?previewAuth=complete#overview`, { waitUntil: "domcontentloaded" });
    await expectBody("Featured Listings", "overview shows featured listings");
    await expectBody("Popular Vendors", "overview shows popular vendors");
    await page.goto(`${base}/?previewAuth=complete#marketplace`, { waitUntil: "domcontentloaded" });
    await expectBody("Facebook Marketplace style browsing", "marketplace renders");
    await page.waitForSelector(".filter-panel", { timeout: 5000 });
    ok("marketplace renders filters");

    await page.evaluate(() => localStorage.clear());
    await page.goto(`${base}/?previewAuth=complete#sell`, { waitUntil: "domcontentloaded" });
    await expectBody("Post something useful", "verified preview user can open sell form");
    await page.locator('input[name="title"]').fill("Verification smoke listing");
    await page.locator('textarea[name="description"]').fill("Created by the verifier to confirm listing and ownership flows.");
    await page.locator('input[name="price"]').fill("135");
    await page.locator('input[name="location"]').fill("University of Johannesburg");
    await page.locator('input[name="images"]').setInputFiles(smokeImage);
    await page.locator('form[data-form="listing"] button[type="submit"]').click();
    await expectBody("Listing created", "preview listing creation succeeds");

    const createdListing = await page.evaluate(() => {
      const listings = JSON.parse(localStorage.getItem("kk_listings") || "[]");
      return listings.find((item) => item.title === "Verification smoke listing") || null;
    });
    const createdId = createdListing?.id || "";
    assert(Boolean(createdId), "preview listing persisted to localStorage");
    assert(createdListing?.image_urls?.[0]?.startsWith("data:image/png"), "preview listing image upload persisted to localStorage");

    await page.goto(`${base}/?previewAuth=complete#listing/${createdId}`, { waitUntil: "domcontentloaded" });
    assert(await page.locator("img.detail-image").count() === 1, "preview listing image renders on detail page");
    assert(await page.locator('button[data-action="add-cart"]').isDisabled(), "owner listing add-to-cart is disabled");

    await page.goto(`${base}/?previewAuth=complete#edit/${createdId}`, { waitUntil: "domcontentloaded" });
    await expectBody("Tune your listing", "owner can open edit listing form");
    assert(await page.locator('input[name="keep_image_indexes"]').first().isChecked(), "existing listing image is selected to keep during edit");
    await page.locator('input[name="title"]').fill("Verification smoke listing edited");
    await page.locator('form[data-form="listing"] button[type="submit"]').click();
    await expectBody("Listing updated", "preview listing edit succeeds");
    const editedListing = await page.evaluate((id) => {
      const listings = JSON.parse(localStorage.getItem("kk_listings") || "[]");
      return listings.find((item) => item.id === id) || null;
    }, createdId);
    assert(editedListing?.title === "Verification smoke listing edited", "preview listing edit persisted to localStorage");
    assert(editedListing?.image_urls?.length === 1, "preview listing image is retained through edit");

    await page.goto(`${base}/?previewAuth=complete#edit/${createdId}`, { waitUntil: "domcontentloaded" });
    await page.locator('input[name="keep_image_indexes"]').first().uncheck();
    await page.locator('form[data-form="listing"] button[type="submit"]').click();
    await expectBody("Listing updated", "preview listing image removal edit succeeds");
    const imageRemoved = await page.evaluate((id) => {
      const listings = JSON.parse(localStorage.getItem("kk_listings") || "[]");
      return (listings.find((item) => item.id === id)?.image_urls || []).length === 0;
    }, createdId);
    assert(imageRemoved, "preview listing image removal persisted to localStorage");

    await page.goto(`${base}/?previewAuth=complete#listing/${createdId}`, { waitUntil: "domcontentloaded" });
    await page.locator(`button[data-action="listing-status"][data-status="sold"][data-id="${createdId}"]`).click();
    await expectBody("Listing marked as sold.", "owner can mark listing sold");
    await page.locator(`button[data-action="listing-status"][data-status="active"][data-id="${createdId}"]`).click();
    await expectBody("Listing restored to the marketplace.", "owner can restore listing");
    await page.locator(`button[data-action="listing-status"][data-status="deleted"][data-id="${createdId}"]`).click();
    await expectBody("Listing hidden from buyers.", "owner can delete listing");

    await page.goto(`${base}/?previewAuth=complete#listing/demo-1`, { waitUntil: "domcontentloaded" });
    await expectBody("Engineering Graphics Kit", "buyer can open another seller listing");
    await page.locator('button[data-action="save-listing"]').first().click();
    await expectBody("Saved to your dashboard.", "verified preview user can save listing");
    await page.locator('form[data-form="message"] textarea[name="body"]').fill("Verifier private message for campus pickup.");
    await page.locator('form[data-form="message"] button[type="submit"]').click();
    await page.waitForFunction(() => location.hash.includes("messages"), null, { timeout: 5000 });
    await page.waitForSelector(".messages-layout", { timeout: 5000 });
    ok("message send routes to inbox");
    await page.goto(`${base}/?previewAuth=complete#listing/demo-1`, { waitUntil: "domcontentloaded" });
    await page.locator('form[data-form="comment"] textarea[name="body"]').fill("Verifier comment about pickup near the library.");
    await page.locator('form[data-form="comment"] button[type="submit"]').click();
    await expectBody("Verifier comment about pickup near the library.", "verified preview user can comment");
    await page.locator('button[data-action="toggle-upvote"]').click();
    await page.waitForFunction(() => document.querySelector('button[data-action="toggle-upvote"]')?.classList.contains("is-active"), null, { timeout: 5000 });
    ok("verified preview user can upvote");
    await page.locator('button[data-action="add-cart"]').click();
    await expectBody("Added to cart", "verified preview user can add item to cart");
    await page.goto(`${base}/?previewAuth=complete#cart`, { waitUntil: "domcontentloaded" });
    await expectBody("Your checkout list", "cart page renders");
    await expectBody("Engineering Graphics Kit", "cart includes selected listing");
    await page.goto(`${base}/?previewAuth=complete#checkout`, { waitUntil: "domcontentloaded" });
    await expectBody("Confirm order", "checkout page renders");
    const paymentOptions = await page.locator('select[name="payment_method"] option').allTextContents();
    assert(["COD", "MANUAL_EFT", "SNAPSCAN"].every((method) => paymentOptions.includes(method)), "checkout exposes COD, manual EFT, and SnapScan");
    await page.locator('select[name="payment_method"]').selectOption("SNAPSCAN");
    await page.locator('textarea[name="delivery_notes"]').fill("Verifier delivery note for campus meetup.");
    await page.locator('form[data-form="checkout"] button[type="submit"]').click();
    await expectBody("Demo order placed.", "preview checkout places order");
    const demoOrder = await page.evaluate(() => {
      const orders = JSON.parse(localStorage.getItem("kk_orders") || "[]");
      return orders[0] || null;
    });
    assert(demoOrder?.payment_method === "SNAPSCAN", "preview order stores selected payment method");
    assert((demoOrder?.order_items || []).length === 1, "preview order stores order item");
    await page.evaluate((orderId) => {
      location.hash = `#order/${orderId}`;
      window.dispatchEvent(new HashChangeEvent("hashchange"));
    }, demoOrder.id);
    await expectBody("ORDER CONFIRMATION", "order detail renders after checkout");
    await page.goto(`${base}/?previewAuth=complete#account`, { waitUntil: "domcontentloaded" });
    await expectBody("Seller dashboard", "dashboard renders");
    await expectBody("Conversion rate", "dashboard renders seller analytics");
    await page.waitForSelector(".saved-grid", { timeout: 5000 });
    ok("dashboard renders saved items");

    await page.goto(`${base}/?previewAuth=unverified#sell`, { waitUntil: "domcontentloaded" });
    await expectBody("Verify your email", "unverified user is blocked from selling");
    await page.getByRole("button", { name: "Resend verification" }).click();
    await expectBody("Verification email sent. Check your inbox.", "resend verification action works in preview");

    await page.goto(`${base}/?previewAuth=unverified#marketplace`, { waitUntil: "domcontentloaded" });
    await page.locator('button[data-action="toggle-upvote"]').first().click();
    await expectBody("Confirm your email before upvoting.", "unverified user is blocked from upvoting");
    await expectBody("Email verification pending", "upvote gate routes to account verification state");

    await page.goto(`${base}/?previewAuth=complete#reset`, { waitUntil: "domcontentloaded" });
    await expectBody("Choose a new password", "reset route renders");
  } finally {
    await browser.close().catch(() => null);
    await closeServer().catch(() => null);
  }

  if (pageProblems.length) failures.push(...pageProblems);
  else ok("browser smoke completed without page errors");
}

function contractChecks() {
  const app = read(join(srcRoot, "app.js"));
  const schema = read(join(appRoot, "supabase", "schema.sql"));
  const migrationPath = join(appRoot, "supabase", "migrations", "20260604120000_kasikonnect_schema.sql");
  const migration = existsSync(migrationPath) ? read(migrationPath) : "";
  const edge = read(join(appRoot, "supabase", "functions", "send-order-email", "index.ts"));
  const checklist = read(join(appRoot, "DEPLOYMENT-CHECKLIST.md"));
  const readme = read(join(appRoot, "README.md"));
  const dashboardSetup = read(join(appRoot, "SUPABASE-DASHBOARD-SETUP.md"));
  const packageJson = read(join(root, "package.json"));
  const envExample = read(join(root, ".env.example"));
  const supabaseDeploy = read(join(appRoot, "scripts", "deploy-supabase.ps1"));

  const universities = [
    "Cape Peninsula University of Technology",
    "Central University of Technology",
    "Durban University of Technology",
    "Mangosuthu University of Technology",
    "Nelson Mandela University",
    "North-West University",
    "Rhodes University",
    "Sefako Makgatho Health Sciences University",
    "Sol Plaatje University",
    "Stellenbosch University",
    "Tshwane University of Technology",
    "University of Cape Town",
    "University of Fort Hare",
    "University of Johannesburg",
    "University of KwaZulu-Natal",
    "University of Limpopo",
    "University of Mpumalanga",
    "University of Pretoria",
    "University of South Africa",
    "University of the Free State",
    "University of the Western Cape",
    "University of the Witwatersrand",
    "University of Venda",
    "University of Zululand",
    "Vaal University of Technology",
    "Walter Sisulu University"
  ];

  includesAll(app, universities, "client university list");
  includesAll(schema, universities, "database university list");

  includesAll(app, [
    'data-form="register"',
    'data-form="login"',
    'data-form="recovery"',
    'data-form="magic-link"',
    'data-form="reset-password"',
    "signInWithOAuth",
    "loadAuthSettings",
    "authProvidersForDisplay",
    "OAuth providers are not enabled in Supabase Auth yet.",
    "Supabase database setup pending",
    "isBackendSetupError",
    "loadDemoMarketplaceState",
    "signUp",
    "signInWithOtp",
    "resetPasswordForEmail",
    "resendVerificationEmail",
    "Create account to enter marketplace",
    "Create your account",
    "Featured Listings",
    "Popular Vendors",
    "Facebook Marketplace style browsing",
    "Refine results",
    "Seller dashboard",
    "Active listings",
    "Sold items",
    "Saved items",
    "Reviews",
    "Analytics",
    "Views",
    "Clicks",
    "Messages",
    "Conversion rate",
    "Buyer chats",
    "Message seller",
    "sellerTrustScore",
    "listing-images",
    "checkout_cart",
    "send-order-email",
    "COD",
    "MANUAL_EFT",
    "SNAPSCAN",
    "You cannot add your own listing to cart.",
    "Confirm your email before upvoting.",
    "Complete your student profile before upvoting.",
    "public_profiles",
    "attachCartListingSellers",
    "attachOrderItemSellers"
  ], "client feature contract");

  includesAll(schema, [
    "create table if not exists public.profiles",
    "create or replace view public.public_profiles",
    "Users read own profile",
    "create table if not exists public.listings",
    "create table if not exists public.listing_comments",
    "create table if not exists public.listing_upvotes",
    "create table if not exists public.cart_items",
    "create table if not exists public.orders",
    "create table if not exists public.order_items",
    "create table if not exists public.sa_universities",
    "student_email_matches_institution",
    "current_user_email_verified",
    "current_user_profile_complete",
    "current_user_marketplace_ready",
    "create or replace function public.checkout_cart",
    "Verified email and complete student profile are required",
    "listing-images",
    "public.current_user_marketplace_ready()"
  ], "schema contract");

  includesAll(edge, [
    "Resend",
    "SUPABASE_ANON_KEY",
    "SUPABASE_SERVICE_ROLE_KEY",
    "auth.getUser",
    "order.buyer_id !== authData.user.id",
    "renderOrderConfirmation",
    "renderSellerNotification"
  ], "edge function contract");

  includesAll(checklist, [
    "RLS blocks marketplace writes",
    "email-verification prompt",
    "SUPABASE-DASHBOARD-SETUP",
    "configured OAuth providers as enabled",
    "deploy:supabase",
    "NEXT_PUBLIC_SUPABASE_URL",
    "NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY",
    "SUPABASE_URL",
    "SUPABASE_ANON_KEY",
    "verify:go-live",
    "deploy:vercel",
    "verify:vercel",
    "listing image upload",
    "seller notification email"
  ], "deployment checklist contract");

  includesAll(readme, [
    "Supabase",
    "Vercel",
    "Resend",
    "NEXT_PUBLIC_SUPABASE_URL",
    "NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY",
    "SUPABASE_ANON_KEY",
    "@supabase/ssr",
    "@supabase/supabase-js",
    "npx supabase login",
    "SUPABASE-DASHBOARD-SETUP",
    "setup:supabase-dashboard",
    "verify:go-live",
    "deploy:supabase",
    "deploy:vercel",
    "verify:vercel",
    "email confirmation is required",
    "AUTH-EMAIL-SETUP"
  ], "readme contract");

  includesAll(supabaseDeploy, [
    "Import-EnvFile",
    "Test-SupabaseLoginAvailable",
    "Missing Edge Function secret values before deployment",
    ".env.local",
    "SetEnvironmentVariable",
    "SUPABASE_SERVICE_ROLE_KEY",
    "RESEND_API_KEY",
    "ORDER_EMAIL_FROM"
  ], "Supabase deploy helper contract");

  includesAll(packageJson, [
    '"@supabase/supabase-js"',
    '"@supabase/ssr"',
    '"supabase"',
    '"verify"',
    '"verify:live"',
    '"verify:go-live"',
    '"verify:vercel"',
    '"setup:supabase-dashboard"',
    '"deploy:supabase"',
    '"deploy:vercel"'
  ], "package contract");

  includesAll(dashboardSetup, [
    "https://zmvpuylbcxefrdjxxbvh.supabase.co/auth/v1/callback",
    "https://kasikonnect-c2c.vercel.app",
    "supabase-vercel/supabase/schema.sql",
    "AUTH-EMAIL-SETUP",
    "SUPABASE_SERVICE_ROLE_KEY",
    "RESEND_API_KEY",
    "ORDER_EMAIL_FROM",
    "verify:go-live"
  ], "dashboard setup contract");

  includesAll(envExample, [
    "NEXT_PUBLIC_SUPABASE_URL",
    "NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY",
    "SUPABASE_URL",
    "SUPABASE_ANON_KEY"
  ], "env example contract");

  const emailContracts = [
    ["auth-confirm-signup.html", ["{{ .ConfirmationURL }}", "{{ .Email }}"]],
    ["auth-magic-link.html", ["{{ .ConfirmationURL }}", "{{ .Token }}"]],
    ["auth-recovery.html", ["{{ .ConfirmationURL }}", "{{ .Email }}"]],
    ["order-confirmation.html", ["{{BUYER_NAME}}", "{{ORDER_ID}}", "{{PAYMENT_REFERENCE}}", "{{ORDER_ITEMS}}"]],
    ["seller-new-order.html", ["{{BUYER_NAME}}", "{{ORDER_ID}}", "{{PAYMENT_REFERENCE}}", "{{ORDER_ITEMS}}"]]
  ];

  for (const [file, markers] of emailContracts) {
    const fullPath = join(appRoot, "emails", file);
    assert(existsSync(fullPath), `email template exists: ${file}`);
    if (existsSync(fullPath)) includesAll(read(fullPath), markers, `email template contract ${file}`);
  }

  assert(existsSync(join(distRoot, "index.html")), "dist index exists after build");
  assert(existsSync(join(distRoot, "app.js")), "dist app exists after build");
  assert(existsSync(join(distRoot, "config.js")), "dist config exists after build");
  assert(existsSync(join(distRoot, "assets", "kasikonnect-market-hero.png")), "hero asset copied to dist");
  assert(read(join(distRoot, "config.js")).includes("window.KASIKONNECT_CONFIG"), "dist config exposes browser config");
  assert(existsSync(join(appRoot, "supabase", "config.toml")), "Supabase CLI config exists");
  assert(existsSync(migrationPath), "Supabase schema migration exists");
  assert(migration === schema, "Supabase migration matches schema.sql");
  assert(existsSync(join(appRoot, "scripts", "deploy-supabase.ps1")), "Supabase deploy helper exists");
  assert(existsSync(join(appRoot, "scripts", "deploy-vercel.ps1")), "Vercel deploy helper exists");
  assert(existsSync(join(appRoot, "scripts", "verify-vercel.mjs")), "Vercel hosted verifier exists");
  assert(existsSync(join(appRoot, "scripts", "verify-go-live.mjs")), "Go-live verifier exists");
  assert(existsSync(join(appRoot, "scripts", "print-supabase-dashboard-setup.mjs")), "Supabase dashboard setup printer exists");
}

async function main() {
  run(process.execPath, ["--check", join("supabase-vercel", "src", "app.js")], "app.js syntax check");
  run(process.execPath, [join("supabase-vercel", "scripts", "build.mjs")], "build completes");
  contractChecks();
  await runBrowserSmoke();

  if (warnings.length) {
    console.warn(`\n${warnings.length} warning${warnings.length === 1 ? "" : "s"} emitted.`);
  }

  if (failures.length) {
    console.error("\nVerification failed:");
    for (const failure of failures) console.error(`- ${failure}`);
    process.exit(1);
  }

  console.log("\nVerification passed.");
}

main().catch((error) => {
  console.error(error.stack || error.message);
  process.exit(1);
});
