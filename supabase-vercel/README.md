# KasiKonnect Supabase + Vercel App

This folder contains a Vercel-ready static marketplace app that uses Supabase for auth, database, storage, and edge functions.

## Setup

1. Create a Supabase project.
2. Run `supabase-vercel/supabase/schema.sql` in the Supabase SQL editor, or use the Supabase CLI workflow below.
3. Enable email confirmations in Supabase Auth.
4. Enable OAuth providers in Supabase Auth.
5. Add your Vercel domain and local preview URL to Supabase Auth URL configuration.
6. Add the browser-safe variables from `.env.example` to Vercel. The static build reads `NEXT_PUBLIC_SUPABASE_URL` and `NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY`, with `SUPABASE_URL` and `SUPABASE_ANON_KEY` kept as aliases.
7. Add `SUPABASE_ANON_KEY`, `SUPABASE_SERVICE_ROLE_KEY`, `RESEND_API_KEY`, and `ORDER_EMAIL_FROM` as Supabase Edge Function secrets.
8. Deploy `supabase-vercel/supabase/functions/send-order-email`.
9. Deploy the repo to Vercel. The root `vercel.json` builds `supabase-vercel/dist`.

Use `supabase-vercel/DEPLOYMENT-CHECKLIST.md` for the full go-live verification list.

For dashboard-first Supabase setup, use `supabase-vercel/SUPABASE-DASHBOARD-SETUP.md` or print the current project values:

```powershell
cmd /c npm run setup:supabase-dashboard -- https://kasikonnect-c2c.vercel.app
```

Run the consolidated go-live audit whenever you want the full local, Vercel, and Supabase status in one pass:

```powershell
cmd /c npm run verify:go-live -- https://your-vercel-app.vercel.app
```

The audit runs strict local verification, hosted Vercel browser verification, live Supabase verification, and deployment credential checks. It is expected to fail until the hosted Supabase schema, RPCs, storage policies, and `send-order-email` Edge Function are deployed.

## Supabase CLI Deployment

The Supabase CLI is installed as a local dev dependency. Authenticate with either a browser login or an access token:

```powershell
cmd /c npx supabase login
# or
$env:SUPABASE_ACCESS_TOKEN="<supabase access token>"
```

Set the required Edge Function secrets in your shell:

```powershell
$env:SUPABASE_URL="https://zmvpuylbcxefrdjxxbvh.supabase.co"
$env:SUPABASE_ANON_KEY="<project anon or publishable key>"
$env:SUPABASE_SERVICE_ROLE_KEY="<service role key>"
$env:RESEND_API_KEY="<resend api key>"
$env:ORDER_EMAIL_FROM="KasiKonnect <orders@your-domain.example>"
```

Deploy the database migration and Edge Function:

```powershell
cmd /c npm run deploy:supabase
```

The helper links project `zmvpuylbcxefrdjxxbvh`, runs `supabase db push` from `supabase-vercel/supabase/migrations`, sets Edge Function secrets from the current shell, deploys `send-order-email`, and runs `cmd /c npm run verify:live`.
Before reading secrets, it loads `.env.local` and `.env` from the repository root and `supabase-vercel/` without overriding values already set in the shell. Keep sensitive values such as `SUPABASE_SERVICE_ROLE_KEY` and `RESEND_API_KEY` out of committed files.
It also preflights Supabase CLI authentication and required Edge Function secrets before linking or pushing, so missing credentials fail early with the exact setup action.

## Vercel Deployment

Link this checkout to a Vercel project:

```powershell
cmd /c vercel link --yes
```

Or pass a project explicitly when deploying:

```powershell
powershell -ExecutionPolicy Bypass -File supabase-vercel/scripts/deploy-vercel.ps1 -Project "<project-name-or-id>" -Scope "<team-or-user>"
```

After the project is linked, deploy production from the repository root:

```powershell
cmd /c npm run deploy:vercel
```

The helper runs strict local verification first, then calls the Vercel `.cmd` shim so Windows PowerShell execution policy does not block deployment. It forwards the browser-safe build variables from `.env.local` or the current shell to Vercel for the static build.

After deployment, verify the hosted app shell and SPA rewrite:

```powershell
cmd /c npm run verify:vercel -- https://your-vercel-app.vercel.app --strict-browser
```

The hosted verifier fetches the deployed files, then opens the production URL in a browser and checks the public overview, marketplace, register, and magic-link surfaces. It also fails when the rendered app exposes missing Supabase tables, RPCs, storage, or Edge Function endpoints.

## Local Preview

```powershell
cmd /c npm run build
$env:PORT=4173; node supabase-vercel/scripts/serve-preview.mjs
```

Then open `http://127.0.0.1:4173`.

## Local Verification

```powershell
cmd /c npm run verify
```

The verifier rebuilds the Vercel output, checks the Supabase schema and Resend email contracts, and runs a browser smoke test when Playwright is available. Use `cmd /c npm run verify:strict-browser` when the browser smoke test must be mandatory.

After running `supabase-vercel/supabase/schema.sql` in the hosted Supabase project and deploying the Edge Function, use:

```powershell
cmd /c npm run verify:live
```

The live verifier uses the public Supabase URL/key from `.env.local` or the shell environment to check hosted Auth reachability, required tables, the university-domain RPC, public marketplace reads, storage bucket access, anonymous checkout blocking, and the `send-order-email` authentication gate. It does not create users, listings, orders, or emails.

It also checks that email signup is enabled, email confirmation is required, and every provider in `SUPABASE_OAUTH_PROVIDERS` is enabled in Supabase Auth.

The app reads the public Supabase Auth settings at startup and only shows OAuth buttons for providers that are enabled in Supabase. If the configured providers are still disabled, the auth page keeps password registration and magic-link sign-in available while showing a setup note instead of broken OAuth buttons.

When the deployed frontend can reach Supabase Auth but the database schema has not been deployed yet, public overview and marketplace pages fall back to demo listings and show a `Supabase database setup pending` notice. The go-live audit still fails through `verify:live` until the real schema and Edge Function are deployed.

## Supabase Packages

The project installs `@supabase/supabase-js` and `@supabase/ssr`. The current KasiKonnect app is a Vercel static SPA, so it does not use Next.js `page.tsx` files or session-refresh middleware. If the app is later migrated to Next.js App Router, the installed `@supabase/ssr` package can support the server/client/middleware helpers from the Supabase guide.

## Resend

The buyer template lives in `supabase-vercel/emails/order-confirmation.html`.
The seller notification template lives in `supabase-vercel/emails/seller-new-order.html`.
The deployed Supabase Edge Function implementation is in `supabase-vercel/supabase/functions/send-order-email/index.ts`.

The checkout flow calls the `checkout_cart` RPC in `supabase-vercel/supabase/schema.sql`. It creates the order, inserts order items, assigns a payment reference, and clears the cart in one database transaction.

## Supabase Auth Emails

Supabase Auth templates live in:

- `supabase-vercel/emails/auth-confirm-signup.html`
- `supabase-vercel/emails/auth-magic-link.html`
- `supabase-vercel/emails/auth-recovery.html`

Use `supabase-vercel/emails/AUTH-EMAIL-SETUP.md` for the Supabase Dashboard subjects, template mapping, and Resend SMTP values.
