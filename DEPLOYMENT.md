# Deployment & hardening (Nyumba MVP)

Target: **Laravel 13 on PHP 8.4**, **MySQL 8 / Postgres 15**, **Redis** (cache + queue + session),
**S3-compatible** storage, **SSR Node** process, a **queue worker**, and the **scheduler**.
The app is **stateless** â€” no local disk state, no sticky sessions.

## 1. Build

```bash
composer install --no-interaction --optimize-autoloader --no-dev
npm ci && npm run build:ssr          # client + SSR bundles -> public/build + bootstrap/ssr

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan optimize
php artisan filament:assets   # publish Filament CSS/JS

php artisan migrate --force          # run once per release
php artisan db:seed --force          # first deploy only
```

Secrets are **never** committed. `.env.example` lists every key; production values live in the
platform secret store. `APP_KEY` is generated once (`php artisan key:generate`) and kept secret;
losing it makes encrypted fields (e.g. `users.national_id`) unreadable.

## 2. Run (three processes + scheduler)

```bash
# web
php artisan serve                    # or nginx -> php-fpm; see below

# SSR (Inertia) â€” separate Node process on 127.0.0.1:13714
php artisan inertia:start-ssr

# queue worker(s)
php artisan queue:work redis --sleep=1 --tries=3 --timeout=120 --queue=default

# scheduler (cron: * * * * * php artisan schedule:run)
```

Scheduled jobs (`routes/console.php`, `withoutOverlapping`):
- `verifications:expire` daily â€” lapse Verified badges past `verified_until`, notify.
- `verifications:remind-renewals` daily â€” renewal reminders N days before expiry.

### nginx (web root `public/`, SPA + SSR handled by Laravel)
```nginx
server {
    listen 443 ssl;
    root /var/www/app/public;
    index index.php;
    client_max_body_size 512m;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ { fastcgi_pass unix:/run/php/php8.4-fpm.sock; include fastcgi_params; fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name; }
    location ~ /\.(?!well-known).* { deny all; }     # never serve dotfiles (.env, .git)
}
```
HSTS, TLS, and a CDN in front. `/storage` serves only **public** photos; private docs are **not** symlinked.
Keep PHP upload limits aligned with `public/.user.ini` (`upload_max_filesize=50M`, `post_max_size=512M`). The `php artisan serve` development server uses the active CLI `php.ini` instead of `.user.ini`; set the same values in that CLI configuration and restart the server.

## 3. Stateless checklist

- [ ] `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis` (no `database`/file in prod).
- [ ] No `storage/` persistence needed for correctness; photos + docs on S3 (`FILESYSTEM_DISK=s3`).
- [ ] Public photos -> **public** S3 bucket; ID + ownership docs -> **separate private** bucket, signed URLs only.
- [ ] `APP_KEY` from secret store; DB credentials from secret store; nothing in repo.
- [ ] Multiple web nodes + workers share Redis + DB; no in-memory-only state.
- [ ] `config:cache`/`route:cache` after deploy; `queue:restart` after deploy.

## 4. Storage layout

- `listings/{id}/â€¦.webp` + `-thumb.webp` (public bucket; EXIF-stripped, WebP; originals deleted).
- `verification-documents/{request}/â€¦` (**private** bucket; served only via `URL::temporarySignedRoute`, 10 min;
  `VERIFICATION_DOCUMENT_DISK`; admin/verifier/owner only).
- Add an S3 lifecycle rule expiring any `tmp/` and enforce bucket-block-public-access on the private bucket.

## 5. Payments

- Real **MTN MoMo / Airtel Money** are reached via a licensed aggregator (e.g. Lipila / DPO Pay / Flutterwave).
  Implement `App\Services\Payments\PaymentGateway` and bind it in `AppServiceProvider`; the current
  `FakePaymentGateway` (`PAYMENTS_PROVIDER=fake`) is a sandbox.
- Webhook `POST /webhooks/payments/{provider}`: **HMAC-SHA256** `X-Payment-Signature`, `PAYMENTS_WEBHOOK_SECRET`;
  **idempotent** (unique `provider_reference`, `lockForUpdate`, replay-safe). CSRF-exempt for this route only.
- Register the production webhook URL with the provider over HTTPS. All payments are auditable (`payments`, `audit_logs`).
- **Compliance:** confirm Bank of Zambia payment-system rules; don't hold tenant funds; tax/VAT on the verification fee;
  refund policy; KYC. Real provider keys never logged.

## 6. Auth & security

- Fortify (email/password, remember, 2FA, passkeys) + **Socialite Google**; **phone OTP** before contact reveal.
- Suspended users can't log in or reach Filament. `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`,
  `Permissions-Policy`, CSRF, **rate limiting**, RBAC policies. OTP codes stored **hashed** in Redis, short TTL, attempt caps.
- `SENTRY_LARAVEL_DSN` + `SENTRY_ENVIRONMENT` + `SENTRY_RELEASE`; PII disabled; no secrets in logs; log rotation.
- Google: set `GOOGLE_CLIENT_ID/SECRET`, `GOOGLE_REDIRECT_URI=https://<domain>/auth/google/callback`.
- SMS (Africa's Talking): `SMS_DRIVER=africastalking`, `AT_*`; **never** `SMS_DRIVER=log` in prod (OTP would hit logs).

## 7. Legal / compliance (flag before launch â€” not legal advice)

- **Data protection (Zambia DPA 2021):** register with the **Data Protection Commissioner**; lawful basis; privacy
  notice at signup; **consent** recorded (`users.consented_at`); DSAR export; **user data deletion**; retention policy
  + automated purge; processor agreements; breach notification; encrypt at rest + in transit; minimise PII.
- **Sensitive data:** landlord **national ID + ownership docs** â€” private encrypted storage, access logging, retention
  limits, no logging; consider NOT retaining ID after checks. Verification documents scrubbed from audit payloads.
- **Estate agency:** review the **Estate Agents Act** â€” verification-fee + **no deal commission** model; verifier
  scope, liability and insurance; clear "unverified = not checked" labelling; no guarantees on tenancies.
- **Payments:** aggregator licensing; AML/KYC; no commission on tenancy; refunds; no holding of funds.
- **Content:** terms, scam warnings, deposit guidance ("always visit before paying"), report + takedown.
- **Mobile money:** users' phone numbers are PII; mask in logs/UI; OTP rate limits; SIM-swap risk awareness.

## 8. Verification specifics

- Verified badge = `status=verified AND verified_until > now`; **90-day** validity; renewal; scheduled expiry.
- Fee **K150** + renewal **K150**; **configurable** (`settings`, Filament); **refund on failed verification**.
- Checklist: ownership proof, ID match, geotagged photos, property match, no duplicate. Rejection requires reason.
- **Fraud:** duplicate-listing detection; image-reuse checks (SHA-256); limit on live unverified listings; rate limits.
