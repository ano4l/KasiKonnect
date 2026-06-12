# Supabase Auth Email Templates

These templates are designed for Supabase Auth email screens and can be pasted into the Supabase dashboard.

## Templates

| Supabase email type | Subject | Template file |
| --- | --- | --- |
| Confirm signup | Confirm your KasiKonnect account | `supabase-vercel/emails/auth-confirm-signup.html` |
| Magic link | Your KasiKonnect sign-in link | `supabase-vercel/emails/auth-magic-link.html` |
| Recovery | Reset your KasiKonnect password | `supabase-vercel/emails/auth-recovery.html` |

## Resend SMTP For Supabase Auth

For hosted Supabase, configure SMTP in the Supabase Dashboard under Auth email settings.

| Field | Value |
| --- | --- |
| Host | `smtp.resend.com` |
| Port | `465` for SSL, or `587` for STARTTLS |
| Username | `resend` |
| Password | Your Resend API key |
| Sender name | `KasiKonnect` |
| Sender email | A verified sender/domain email in Resend |

Supabase Auth templates use Go-template variables such as `{{ .ConfirmationURL }}`, `{{ .Token }}`, `{{ .SiteURL }}`, `{{ .RedirectTo }}`, `{{ .Email }}`, and `{{ .Data }}`.

## Verification

- Register with password and confirm the confirm-signup template arrives.
- Request a magic link and confirm the magic-link template arrives with both button and OTP code.
- Trigger password recovery and confirm the recovery template arrives.
- Confirm each auth link redirects to the deployed Vercel URL and lands inside the app.
