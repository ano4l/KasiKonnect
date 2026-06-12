# Supabase + Vercel Go-Live Checklist

Use this checklist after creating the Supabase project and connecting the Vercel project.

Before marking the app live, run `cmd /c npm run verify:go-live -- https://your-vercel-app.vercel.app`. The audit must pass after the Supabase database, Edge Function, Vercel app, and Resend-backed email settings are all configured.

## Supabase Database

- For a dashboard-first path, follow `supabase-vercel/SUPABASE-DASHBOARD-SETUP.md` or run `cmd /c npm run setup:supabase-dashboard -- https://kasikonnect-c2c.vercel.app`.
- Run `supabase-vercel/supabase/schema.sql` in the Supabase SQL editor, or run `cmd /c npm run deploy:supabase` after `cmd /c npx supabase login` or setting `SUPABASE_ACCESS_TOKEN`.
- Confirm the `profiles`, `listings`, `listing_comments`, `listing_upvotes`, `cart_items`, `orders`, and `order_items` tables exist.
- Confirm the `checkout_cart` RPC exists and is executable by authenticated users.
- Confirm the public `listing-images` storage bucket exists.
- Confirm RLS is enabled on all public tables.
- Confirm RLS blocks marketplace writes until the user has a confirmed email and a student email matching the selected university domain.
- Confirm public seller cards read from `public_profiles` while full `profiles` rows only return to the signed-in owner.
- Run `cmd /c npm run verify:live` after schema deployment to confirm hosted tables, RPC, storage, and the Edge Function auth gate are reachable.

## Supabase Auth

- Enable email confirmations.
- Configure Supabase Auth SMTP with Resend or another verified sender.
- Paste the auth templates from `supabase-vercel/emails/AUTH-EMAIL-SETUP.md` into Supabase Auth email templates.
- Add the local URL `http://127.0.0.1:4173` to allowed redirect URLs.
- Add the Vercel production URL to allowed redirect URLs.
- Enable the selected OAuth providers. The default production setup uses Google.
- Configure each OAuth provider with the callback URL shown in Supabase Auth.
- Confirm `cmd /c npm run verify:live` reports email signup, email confirmation, and configured OAuth providers as enabled.
- Open the deployed auth page and confirm disabled OAuth providers show the setup note until the matching Supabase providers are enabled.
- Register with password and confirm the account-confirmation template is delivered.
- Sign in before confirming email and verify selling, commenting, carting, and checkout show the email-verification prompt and resend button.
- Request a magic link and confirm the magic-link template is delivered.
- Request password recovery and confirm the recovery template is delivered.
- Test an OAuth login with a non-student email and confirm the app asks for a complete student profile before selling, commenting, carting, or checkout.
- Save a student email that matches the selected institution and confirm protected marketplace actions unlock.

## Supabase Edge Functions + Resend

- Deploy `supabase-vercel/supabase/functions/send-order-email`, or let `cmd /c npm run deploy:supabase` deploy it.
- Add these Edge Function secrets:
  - `SUPABASE_URL`
  - `SUPABASE_ANON_KEY`
  - `SUPABASE_SERVICE_ROLE_KEY`
  - `RESEND_API_KEY`
  - `ORDER_EMAIL_FROM`
- Re-run `cmd /c npm run verify:live` after deployment and confirm the Edge Function reports an authentication-required response for anonymous requests.
- Place a real order and confirm the buyer receives the order confirmation email.
- Confirm every seller in a mixed-seller cart receives a seller notification email.

## Vercel

- Link the checkout with `cmd /c vercel link --yes`, or deploy with `powershell -ExecutionPolicy Bypass -File supabase-vercel/scripts/deploy-vercel.ps1 -Project "<project-name-or-id>" -Scope "<team-or-user>"`.
- Add browser-safe environment variables from `.env.example`:
  - `NEXT_PUBLIC_SUPABASE_URL`
  - `NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY`
  - `SUPABASE_URL`
  - `SUPABASE_ANON_KEY`
  - `APP_BASE_URL`
  - `SUPABASE_OAUTH_PROVIDERS`
  - `SNAPSCAN_MERCHANT_ID`
  - `SNAPSCAN_PAYMENT_URL`
  - `EFT_BANK_NAME`
  - `EFT_ACCOUNT_NUMBER`
  - `EFT_ACCOUNT_HOLDER`
  - `EFT_REFERENCE_PREFIX`
- Deploy from the repository root with `cmd /c npm run deploy:vercel`. `vercel.json` builds `supabase-vercel/dist`.
- Run `cmd /c npm run verify:vercel -- https://your-vercel-app.vercel.app --strict-browser` after deployment to confirm the app shell, runtime config, static bundle, styling, SPA rewrites, and anonymous rendered routes are live without backend errors.
- If the hosted app shows `Supabase database setup pending`, finish the Supabase schema/Edge Function deployment before treating the app as live.
- Re-run `cmd /c npm run verify:go-live -- https://your-vercel-app.vercel.app` and treat any failed section as a launch blocker.
- Open the deployed URL and verify overview, marketplace, auth, listing image upload, comments, upvotes, cart, checkout, order confirmation, and orders history.
- Create a listing, edit it, mark it sold, restore it, and delete it from the `My Listings` seller dashboard.
- Confirm sold and deleted listings are hidden from the public marketplace while still visible to the owner.
- Create a listing with images, edit it, remove one existing image, add a new image, and confirm the detail page shows the retained/uploaded images only.
