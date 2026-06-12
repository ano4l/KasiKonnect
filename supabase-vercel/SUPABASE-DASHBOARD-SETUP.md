# Supabase Dashboard Setup

Use this guide when deploying through the Supabase Dashboard instead of the CLI helper.

## Project Values

For the current hosted project:

- Supabase project URL: `https://zmvpuylbcxefrdjxxbvh.supabase.co`
- Supabase project ref: `zmvpuylbcxefrdjxxbvh`
- Production Vercel URL: `https://kasikonnect-c2c.vercel.app`
- OAuth callback URL: `https://zmvpuylbcxefrdjxxbvh.supabase.co/auth/v1/callback`

You can print these values from the current workspace:

```powershell
cmd /c npm run setup:supabase-dashboard -- https://kasikonnect-c2c.vercel.app
```

## Database

1. Open the Supabase Dashboard for project `zmvpuylbcxefrdjxxbvh`.
2. Open SQL Editor.
3. Paste the full contents of `supabase-vercel/supabase/schema.sql`.
4. Run the script.
5. Wait for the PostgREST schema cache to refresh.
6. Run:

```powershell
cmd /c npm run verify:live
```

The live verifier must report the `sa_universities`, `profiles`, `public_profiles`, marketplace tables, `checkout_cart`, and storage policies as reachable.

## Auth URL Configuration

In Supabase Auth URL Configuration:

- Site URL: `https://kasikonnect-c2c.vercel.app`
- Redirect URLs:
  - `https://kasikonnect-c2c.vercel.app`
  - `https://kasikonnect-c2c.vercel.app/`
  - `http://127.0.0.1:4173`
  - `http://127.0.0.1:4173/`

## Email Auth

Enable email signups and require email confirmation. In the public Auth settings endpoint this should appear as:

- `external.email: true`
- `disable_signup: false`
- `mailer_autoconfirm: false`

For Resend SMTP and Supabase Auth templates, use:

- `supabase-vercel/emails/AUTH-EMAIL-SETUP.md`
- `supabase-vercel/emails/auth-confirm-signup.html`
- `supabase-vercel/emails/auth-magic-link.html`
- `supabase-vercel/emails/auth-recovery.html`

## OAuth

Enable every provider listed in `SUPABASE_OAUTH_PROVIDERS`. The default project setting is:

```text
google
```

For each provider, configure the provider app with this callback URL:

```text
https://zmvpuylbcxefrdjxxbvh.supabase.co/auth/v1/callback
```

After enabling providers, run:

```powershell
cmd /c npm run verify:live
```

The verifier must report `Configured OAuth providers are enabled`.

## Edge Function And Resend

Deploy `supabase-vercel/supabase/functions/send-order-email`.

Set these Edge Function secrets:

- `SUPABASE_URL`
- `SUPABASE_ANON_KEY`
- `SUPABASE_SERVICE_ROLE_KEY`
- `RESEND_API_KEY`
- `ORDER_EMAIL_FROM`

Use a verified Resend sender for `ORDER_EMAIL_FROM`, for example:

```text
KasiKonnect <orders@your-domain.example>
```

The Edge Function must require authentication for anonymous calls. The live verifier checks this without sending real email.

## Vercel Environment

In Vercel, configure the browser-safe values from `.env.example`:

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

Deploy after any Vercel environment change:

```powershell
cmd /c npm run deploy:vercel
```

## Final Verification

Run the full launch gate:

```powershell
cmd /c npm run verify:go-live -- https://kasikonnect-c2c.vercel.app
```

The goal is not complete until this audit passes.
